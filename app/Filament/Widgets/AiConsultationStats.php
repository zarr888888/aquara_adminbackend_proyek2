<?php

namespace App\Filament\Widgets;

use App\Filament\Support\ReportPeriod;
use App\Models\AiConsultation;
use Carbon\CarbonImmutable;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AiConsultationStats extends BaseWidget
{
    protected function getStats(): array
    {
        $day = CarbonImmutable::today(ReportPeriod::TZ);

        return [
            Stat::make('Total Konsultasi AI', AiConsultation::count())
                ->description('Seluruh riwayat penggunaan AI')
                ->descriptionIcon('heroicon-m-camera')
                ->color('success'),

            Stat::make('Konsultasi Hari Ini', (new ReportPeriod($day, $day->addDay()))->apply(AiConsultation::query())->count())
                ->description('Hasil analisis foto tersimpan hari ini (WIB)')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('primary'),
        ];
    }
}