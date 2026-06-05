<?php

namespace App\Filament\Widgets;

use App\Enums\TipoMarcacao;
use App\Enums\UserRole;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;

class PresencaDiaWidget extends Widget
{
    protected string $view = 'filament.widgets.presenca-dia';

    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    /**
     * @return array{presentes: Collection<int, array{user: User, entrada: string, status: string}>, ausentes: Collection<int, User>, hoje: string}
     */
    public function getData(): array
    {
        $hoje = now()->timezone('America/Fortaleza')->toDateString();

        $funcionarios = User::where('role', UserRole::Funcionario)
            ->whereNull('deleted_at')
            ->with(['marcacoes' => fn ($q) => $q->where('data_civil', $hoje)->orderBy('data_hora')])
            ->get();

        $presentes = collect();
        $ausentes = collect();

        foreach ($funcionarios as $func) {
            $marcacoesHoje = $func->marcacoes;
            $entrada = $marcacoesHoje->firstWhere('tipo', TipoMarcacao::Entrada);

            if ($entrada) {
                $horaEntrada = $entrada->data_hora->timezone('America/Fortaleza')->format('H:i');

                $hasSaida = $marcacoesHoje->contains('tipo', TipoMarcacao::Saida);
                $hasInicioPausa = $marcacoesHoje->contains('tipo', TipoMarcacao::InicioPausa);
                $hasFimPausa = $marcacoesHoje->contains('tipo', TipoMarcacao::FimPausa);

                if ($hasSaida) {
                    $status = 'Dia concluído';
                } elseif ($hasInicioPausa && ! $hasFimPausa) {
                    $status = 'Em pausa';
                } else {
                    $status = 'A trabalhar';
                }

                $presentes->push([
                    'user' => $func,
                    'entrada' => $horaEntrada,
                    'status' => $status,
                ]);
            } else {
                $ausentes->push($func);
            }
        }

        $presentes = $presentes->sortBy('entrada')->values();
        $ausentes = $ausentes->sortBy('name')->values();

        return [
            'presentes' => $presentes,
            'ausentes' => $ausentes,
            'hoje' => $hoje,
        ];
    }
}
