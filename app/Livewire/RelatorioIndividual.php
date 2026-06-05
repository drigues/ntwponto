<?php

namespace App\Livewire;

use App\Enums\TipoMarcacao;
use App\Enums\UserRole;
use App\Models\Marcacao;
use App\Models\User;
use App\Services\RelatorioIndividualService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class RelatorioIndividual extends Component
{
    use WithFileUploads;

    public ?int $userId = null;

    public string $de;

    public string $ate;

    public ?string $detalhesEditados = null;

    /** @var TemporaryUploadedFile|null */
    public $fotoSubstituta = null;

    public function mount(?int $userId = null, ?string $de = null, ?string $ate = null): void
    {
        /** @var User $authUser */
        $authUser = auth()->user();

        $hoje = CarbonImmutable::now('America/Fortaleza');

        // Read from mount params (Livewire test helper) or query string (HTTP)
        $requestedDe = $de ?? request()->query('de');
        $requestedAte = $ate ?? request()->query('ate');
        $this->de = is_string($requestedDe) ? $requestedDe : $hoje->startOfMonth()->toDateString();
        $this->ate = is_string($requestedAte) ? $requestedAte : $hoje->endOfMonth()->toDateString();

        $requestedUserId = request()->query('userId');
        $resolvedUserId = $userId ?? ($requestedUserId !== null ? (int) $requestedUserId : null);

        if ($resolvedUserId !== null && $resolvedUserId !== $authUser->id) {
            if ($authUser->role === UserRole::Admin) {
                // Admin can view any active user — 404 if not found or soft-deleted
                User::where('id', $resolvedUserId)->whereNull('deleted_at')->firstOrFail();
                $this->userId = $resolvedUserId;
            } else {
                // Funcionario cannot view others — ignore param, show own data
                $this->userId = $authUser->id;
            }
        } else {
            $this->userId = $authUser->id;
        }
    }

    public function filtrar(): void
    {
        // Triggers re-render with updated dates
    }

    public function guardarDetalhes(int $marcacaoId, ?string $detalhes = null): void
    {
        $this->detalhesEditados = $detalhes;

        $validator = Validator::make(
            ['detalhesEditados' => $this->detalhesEditados],
            ['detalhesEditados' => ['nullable', 'string', 'max:2000']],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->toArray() as $field => $errors) {
                foreach ($errors as $error) {
                    $this->addError($field, $error);
                }
            }

            return;
        }

        $marcacao = $this->findOwnSaidaToday($marcacaoId);
        if (! $marcacao) {
            return;
        }

        $marcacao->update(['detalhes' => $this->detalhesEditados]);

        activity()
            ->performedOn($marcacao)
            ->causedBy(auth()->user())
            ->log('detalhes_updated');

        $this->dispatch('notify', type: 'success', message: 'Detalhes actualizados.');
        $this->detalhesEditados = null;
    }

    public function eliminarDetalhes(int $marcacaoId): void
    {
        $marcacao = $this->findOwnSaidaToday($marcacaoId);
        if (! $marcacao) {
            return;
        }

        $marcacao->update(['detalhes' => null]);

        activity()
            ->performedOn($marcacao)
            ->causedBy(auth()->user())
            ->log('detalhes_deleted');

        $this->dispatch('notify', type: 'success', message: 'Detalhes eliminados.');
    }

    public function substituirFoto(int $marcacaoId): void
    {
        $validator = Validator::make(
            ['fotoSubstituta' => $this->fotoSubstituta],
            ['fotoSubstituta' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120']],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->toArray() as $field => $errors) {
                foreach ($errors as $error) {
                    $this->addError($field, $error);
                }
            }

            return;
        }

        // Validate real MIME type
        if ($this->fotoSubstituta) {
            $realMime = $this->fotoSubstituta->getMimeType();
            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];

            if (! in_array($realMime, $allowedMimes, true)) {
                $this->addError('fotoSubstituta', 'Tipo de ficheiro não permitido.');

                return;
            }
        }

        $marcacao = $this->findOwnSaidaToday($marcacaoId);
        if (! $marcacao) {
            return;
        }

        // Delete old foto
        if ($marcacao->foto_path && Storage::exists($marcacao->foto_path)) {
            Storage::delete($marcacao->foto_path);
        }

        // Process new foto
        $manager = new ImageManager(Driver::class);
        $image = $manager->decodePath($this->fotoSubstituta->getRealPath());

        if ($image->width() > 1920) {
            $image->scaleDown(width: 1920);
        }

        $filename = 'marcacoes/fotos/'.uniqid('foto_', true).'.jpg';
        $encoded = $image->encodeUsingMediaType('image/jpeg', quality: 85);

        Storage::put($filename, (string) $encoded);

        $marcacao->update(['foto_path' => $filename]);

        activity()
            ->performedOn($marcacao)
            ->causedBy(auth()->user())
            ->log('foto_replaced');

        $this->dispatch('notify', type: 'success', message: 'Foto substituída.');
        $this->fotoSubstituta = null;
    }

    public function eliminarFoto(int $marcacaoId): void
    {
        $marcacao = $this->findOwnSaidaToday($marcacaoId);
        if (! $marcacao) {
            return;
        }

        if ($marcacao->foto_path && Storage::exists($marcacao->foto_path)) {
            Storage::delete($marcacao->foto_path);
        }

        $marcacao->update(['foto_path' => null]);

        activity()
            ->performedOn($marcacao)
            ->causedBy(auth()->user())
            ->log('foto_deleted');

        $this->dispatch('notify', type: 'success', message: 'Foto eliminada.');
    }

    public function render(): View
    {
        /** @var User $authUser */
        $authUser = auth()->user();

        $targetUser = $this->userId === $authUser->id
            ? $authUser
            : User::findOrFail($this->userId);

        $service = app(RelatorioIndividualService::class);
        $relatorio = $service->gerar(
            $targetUser,
            CarbonImmutable::parse($this->de),
            CarbonImmutable::parse($this->ate),
        );

        $hoje = CarbonImmutable::now('America/Fortaleza')->toDateString();
        $isAdminViewingOther = $authUser->role === UserRole::Admin && $targetUser->id !== $authUser->id;

        return view('livewire.relatorio-individual', [
            'relatorio' => $relatorio,
            'targetUser' => $targetUser,
            'hoje' => $hoje,
            'isAdminViewingOther' => $isAdminViewingOther,
        ]);
    }

    private function findOwnSaidaToday(int $marcacaoId): ?Marcacao
    {
        /** @var User $authUser */
        $authUser = auth()->user();
        $hoje = CarbonImmutable::now('America/Fortaleza')->toDateString();

        $marcacao = Marcacao::find($marcacaoId);

        if (! $marcacao) {
            $this->dispatch('notify', type: 'error', message: 'Marcação não encontrada.');

            return null;
        }

        if ($marcacao->user_id !== $authUser->id) {
            $this->dispatch('notify', type: 'error', message: 'Sem permissão para alterar esta marcação.');

            return null;
        }

        if ($marcacao->tipo !== TipoMarcacao::Saida) {
            $this->dispatch('notify', type: 'error', message: 'Apenas marcações de saída podem ser editadas.');

            return null;
        }

        if ($marcacao->data_civil !== $hoje) {
            $this->dispatch('notify', type: 'error', message: 'Apenas marcações do dia de hoje podem ser editadas.');

            return null;
        }

        return $marcacao;
    }
}
