<?php

namespace App\Filament\Widgets;

use App\Enums\TipoMarcacao;
use App\Enums\UserRole;
use App\Models\Marcacao;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ResumoGeralWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $hoje = now()->timezone('America/Fortaleza')->toDateString();

        $totalFuncionarios = User::where('role', UserRole::Funcionario)
            ->whereNull('deleted_at')
            ->count();

        $presentes = Marcacao::where('tipo', TipoMarcacao::Entrada)
            ->where('data_civil', $hoje)
            ->whereHas('user', fn ($q) => $q->where('role', UserRole::Funcionario)->whereNull('deleted_at'))
            ->distinct('user_id')
            ->count('user_id');

        $ausentes = $totalFuncionarios - $presentes;

        return [
            Stat::make('Funcionários', (string) $totalFuncionarios)
                ->description('activos')
                ->color('primary'),

            Stat::make('Presentes', (string) $presentes)
                ->description('deram entrada')
                ->color('success'),

            Stat::make('Ausentes', (string) $ausentes)
                ->description('sem entrada')
                ->color('warning'),
        ];
    }
}
