<?php

namespace App\Filament\Support;

use Carbon\CarbonImmutable;

final class DashboardChartPresentation
{
    private const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public static function monthLabel(CarbonImmutable $month): string
    {
        return self::MONTHS[$month->month - 1].' '.$month->year;
    }

    public static function countOptions(string $axisTitle): array
    {
        return [
            'locale' => 'id-ID',
            // Show each series' count for the hovered month, even at zero.
            'interaction' => ['mode' => 'index', 'intersect' => false],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'suggestedMax' => 1,
                    'ticks' => ['precision' => 0, 'maxTicksLimit' => 7],
                    'title' => ['display' => true, 'text' => $axisTitle],
                ],
            ],
        ];
    }
}