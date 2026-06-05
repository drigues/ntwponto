<?php

namespace App\Filament\Widgets;

use App\Enums\UserRole;
use App\Models\Marcacao;
use App\Models\User;
use App\Services\CalculoHorasService;
use Carbon\CarbonImmutable;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;

class HorasSemanaWidget extends Widget
{
    protected string $view = 'filament.widgets.horas-semana';

    protected static bool $isLazy = false;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    /**
     * @return array{funcionarios: Collection<int, array<string, mixed>>, diasSemana: array<int, array{label: string, date: string}>, semanaLabel: string}
     */
    public function getData(): array
    {
        $service = app(CalculoHorasService::class);

        $hoje = CarbonImmutable::now('America/Fortaleza');
        $monday = $hoje->startOfWeek();
        $sunday = $hoje->endOfWeek();

        $diasSemana = [];
        for ($i = 0; $i < 7; $i++) {
            $dia = $monday->addDays($i);
            $diasSemana[] = [
                'label' => $dia->translatedFormat('D'),
                'date' => $dia->toDateString(),
                'shortDate' => $dia->format('d/m'),
                'isToday' => $dia->toDateString() === $hoje->toDateString(),
            ];
        }

        $funcionarios = User::where('role', UserRole::Funcionario)
            ->whereNull('deleted_at')
            ->get();

        $marcacoesSemana = Marcacao::whereBetween('data_civil', [$monday->toDateString(), $sunday->toDateString()])
            ->whereIn('user_id', $funcionarios->pluck('id'))
            ->get()
            ->groupBy('user_id');

        $rows = collect();

        foreach ($funcionarios as $func) {
            $funcMarcacoes = $marcacoesSemana->get($func->id, collect());
            $totalSeconds = 0;
            $diasData = [];

            foreach ($diasSemana as $diaInfo) {
                $dia = CarbonImmutable::parse($diaInfo['date']);
                $marcacoesDia = $funcMarcacoes->filter(fn ($m) => $m->data_civil === $diaInfo['date']);

                if ($marcacoesDia->isEmpty()) {
                    $diasData[] = null;

                    continue;
                }

                $seconds = $service->horasDoDia($func, $dia);
                $diasData[] = $seconds;

                if ($seconds !== null) {
                    $totalSeconds += $seconds;
                }
            }

            $rows->push([
                'user' => $func,
                'dias' => $diasData,
                'totalSeconds' => $totalSeconds,
            ]);
        }

        $rows = $rows->sortByDesc('totalSeconds')->values();

        $semanaLabel = 'Horas da semana — '.$monday->format('d/m').' a '.$sunday->format('d/m/Y');

        return [
            'funcionarios' => $rows,
            'diasSemana' => $diasSemana,
            'semanaLabel' => $semanaLabel,
        ];
    }

    public static function formatSeconds(?int $seconds): string
    {
        if ($seconds === null) {
            return '…';
        }

        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        return $hours.'h '.str_pad((string) $minutes, 2, '0', STR_PAD_LEFT).'m';
    }
}
