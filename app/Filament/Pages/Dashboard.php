<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\HorasSemanaWidget;
use App\Filament\Widgets\PresencaDiaWidget;
use App\Filament\Widgets\ResumoGeralWidget;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Painel de controlo';

    protected static ?string $navigationLabel = 'Painel de controlo';

    public function getWidgets(): array
    {
        return [
            ResumoGeralWidget::class,
            PresencaDiaWidget::class,
            HorasSemanaWidget::class,
        ];
    }

    public function getColumns(): int|array
    {
        return 1;
    }
}
