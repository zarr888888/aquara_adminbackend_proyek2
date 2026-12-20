<?php

namespace App\Filament\Widgets;

use App\Filament\Support\DashboardChartPresentation;
use App\Filament\Support\ReportPeriod;
use App\Models\AiConsultation;
use App\Traits\AuthorizesExternalInfoWidget;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;

class AiConsultationChart extends ChartWidget
{
    use AuthorizesExternalInfoWidget;

    protected static ?string $heading = 'Grafik Penggunaan Konsultasi AI';
    protected static ?string $pollingInterval = null;

    protected static ?int $sort = 3;

    public function getDescription(): string
    {
        return 'Jumlah konsultasi analisis foto yang tersimpan selama 6 bulan terakhir (WIB), mencakup penyakit ikan dan kualitas air kolam. '
            .'Setiap hasil konsultasi tersimpan dihitung satu kali.';
    }

    protected function getOptions(): array
    {
        return DashboardChartPresentation::countOptions('Jumlah Konsultasi');
    }

    protected function getData(): array
    {
        $data = [];
        $months = [];

        $month = CarbonImmutable::now(ReportPeriod::TZ)->startOfMonth();
        for ($i = 5; $i >= 0; $i--) {
            $start = $month->subMonths($i);
            $months[] = DashboardChartPresentation::monthLabel($start);
            $data[] = (new ReportPeriod($start, $start->addMonth()))->apply(AiConsultation::query())->count();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Konsultasi tersimpan',
                    'data' => $data,
                    'backgroundColor' => '#0284c7',
                    'borderColor' => '#0284c7',
                    'borderWidth' => 1,
                ],
            ],
            'labels' => $months,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}