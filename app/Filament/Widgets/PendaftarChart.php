<?php

namespace App\Filament\Widgets;

use App\Filament\Support\AccountStatistics;
use App\Filament\Support\DashboardChartPresentation;
use App\Filament\Support\ReportPeriod;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;

class PendaftarChart extends ChartWidget
{
    protected static ?string $heading = 'Grafik Pendaftaran Akun Baru';
    protected static ?string $pollingInterval = null;

    protected static ?int $sort = 2;

    public function getDescription(): string
    {
        return 'Jumlah pendaftaran akun baru selama 6 bulan terakhir (WIB), dipisahkan antara pengguna SAMUDERA dan akun admin. '
            .'Kategori akun mengikuti peran saat ini. Pengguna SAMUDERA tidak mencakup akun admin.';
    }

    protected function getOptions(): array
    {
        return DashboardChartPresentation::countOptions('Jumlah Akun');
    }

    protected function getData(): array
    {
        $users = [];
        $admins = [];
        $months = [];

        $month = CarbonImmutable::now(ReportPeriod::TZ)->startOfMonth();
        for ($i = 5; $i >= 0; $i--) {
            $start = $month->subMonths($i);
            $months[] = DashboardChartPresentation::monthLabel($start);
            $accounts = AccountStatistics::totals(new ReportPeriod($start, $start->addMonth()));
            $users[] = $accounts['users'];
            $admins[] = $accounts['admins'];
        }

        return [
            'datasets' => [
                [
                    'label' => 'Pengguna SAMUDERA',
                    'data' => $users,
                    'borderColor' => '#0284c7',
                    'backgroundColor' => '#0284c7',
                ],
                [
                    'label' => 'Akun Admin',
                    'data' => $admins,
                    'borderColor' => '#a16207',
                    'backgroundColor' => '#a16207',
                    'borderDash' => [5, 4],
                    'pointStyle' => 'rectRot',
                ],
            ],
            'labels' => $months,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}