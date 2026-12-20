<?php

namespace App\Filament\Pages;

use App\Filament\Widgets;
use Filament\Pages\Dashboard;

class OperationsDashboard extends Dashboard
{
    protected static ?string $title = 'Dasbor';
    protected static ?string $slug = 'dashboard';
    protected static ?string $navigationIcon = 'heroicon-o-home';

    public function getWidgets(): array
    {
        return [Widgets\AdminWelcome::class, Widgets\OverviewStats::class, Widgets\PendaftarChart::class,
            Widgets\AiConsultationChart::class, Widgets\LatestPasars::class, Widgets\LatestAiConsultations::class,
            Widgets\InfoKkpWidget::class, Widgets\InfoCuacaWidget::class, Widgets\PetaTpiWidget::class,
            Widgets\SystemInfoWidget::class];
    }
}