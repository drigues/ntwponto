<?php

namespace App\Filament\Pages;

use App\DTOs\LinhaRelatorio;
use App\Enums\UserRole;
use App\Models\Marcacao;
use App\Models\User;
use App\Services\RelatorioGeralService;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

class RelatorioGeral extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Relatório geral';

    protected static ?string $title = 'Relatório geral';

    protected static ?string $slug = 'relatorios-geral';

    protected string $view = 'filament.pages.relatorio-geral';

    public ?string $de = null;

    public ?string $ate = null;

    /** @var array<int> */
    public array $userIds = [];

    /** @var array<int, array<string, mixed>> */
    public array $linhas = [];

    public bool $temDados = false;

    public int $totalFuncionarios = 0;

    public int $totalDias = 0;

    public string $totalHorasFormatado = '0h 00m';

    public function mount(): void
    {
        $hoje = CarbonImmutable::now('America/Fortaleza');
        $this->de = $hoje->startOfMonth()->toDateString();
        $this->ate = $hoje->endOfMonth()->toDateString();

        $this->filtrar();
    }

    public function filterForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('de')
                    ->label('Data inicial')
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->required(),

                DatePicker::make('ate')
                    ->label('Data final')
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->required(),

                Select::make('userIds')
                    ->label('Funcionários')
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->options(fn (): array => User::where('role', UserRole::Funcionario)
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->toArray())
                    ->placeholder('Todos os funcionários'),
            ])
            ->columns(3);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                User::query()
                    ->where('role', UserRole::Funcionario)
                    ->when(! empty($this->userIds), fn ($q) => $q->whereIn('id', $this->userIds))
                    ->orderBy('name')
            )
            ->columns([
                TextColumn::make('name')
                    ->label('Funcionário')
                    ->description(fn (User $record): ?string => $record->cargo)
                    ->searchable(),

                TextColumn::make('dias_trabalhados')
                    ->label('Dias trabalhados')
                    ->alignCenter()
                    ->getStateUsing(fn (User $record): string => $this->linhaValue($record->id, 'diasLabel', '0 dias')),

                TextColumn::make('total_horas')
                    ->label('Total horas')
                    ->alignCenter()
                    ->getStateUsing(fn (User $record): string => $this->linhaValue($record->id, 'totalFormatado', '0h 00m')),

                TextColumn::make('media_diaria')
                    ->label('Média diária')
                    ->alignCenter()
                    ->getStateUsing(fn (User $record): string => $this->linhaValue($record->id, 'mediaFormatada', '0h 00m')),

                TextColumn::make('inconsistencias')
                    ->label('Inconsistências')
                    ->badge()
                    ->color(fn (User $record): string => $this->linhaValue($record->id, 'inconsistencias', 0) === 0 ? 'gray' : 'warning')
                    ->alignCenter()
                    ->getStateUsing(fn (User $record): string => $this->linhaValue($record->id, 'inconsistenciasLabel', 'Nenhuma')),
            ])
            ->recordActions([
                Action::make('ver_relatorio')
                    ->label('Ver relatório')
                    ->icon(Heroicon::ArrowRight)
                    ->iconPosition('after')
                    ->url(fn (User $record): string => route('relatorio', [
                        'userId' => $record->id,
                        'de' => $this->de,
                        'ate' => $this->ate,
                    ])),
            ])
            ->emptyStateHeading('Sem funcionários')
            ->emptyStateDescription('Não existem funcionários registados.')
            ->emptyStateIcon(Heroicon::OutlinedUsers)
            ->striped()
            ->paginated(false);
    }

    public function filtrar(): void
    {
        $de = CarbonImmutable::parse($this->de);
        $ate = CarbonImmutable::parse($this->ate);

        $this->temDados = Marcacao::whereBetween('data_civil', [$de->toDateString(), $ate->toDateString()])->exists();

        $service = app(RelatorioGeralService::class);
        $resultado = $service->gerar(
            $de,
            $ate,
            ! empty($this->userIds) ? $this->userIds : null,
        );

        $this->linhas = $resultado->map(fn (LinhaRelatorio $l): array => [
            'userId' => $l->userId,
            'nome' => $l->nome,
            'cargo' => $l->cargo,
            'diasTrabalhados' => $l->diasTrabalhados,
            'diasLabel' => $l->diasLabel(),
            'totalFormatado' => $l->totalFormatado(),
            'mediaFormatada' => $l->mediaFormatada(),
            'inconsistencias' => $l->inconsistencias,
            'inconsistenciasLabel' => $l->inconsistenciasLabel(),
        ])->toArray();

        $this->totalFuncionarios = count($this->linhas);
        $this->totalDias = (int) collect($this->linhas)->sum('diasTrabalhados');

        $totalSegundos = $resultado->sum(fn (LinhaRelatorio $l): int => $l->totalHorasSegundos);
        $horas = intdiv($totalSegundos, 3600);
        $minutos = intdiv($totalSegundos % 3600, 60);
        $this->totalHorasFormatado = sprintf('%dh %02dm', $horas, $minutos);
    }

    private function linhaValue(int $userId, string $key, mixed $default = null): mixed
    {
        foreach ($this->linhas as $linha) {
            if ($linha['userId'] === $userId) {
                return $linha[$key] ?? $default;
            }
        }

        return $default;
    }
}
