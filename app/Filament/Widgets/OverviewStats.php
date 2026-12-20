<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\LaporDaruratResource;
use App\Filament\Resources\TpiVerificationResource;
use App\Filament\Support\AccountStatistics;
use App\Filament\Support\TpiWork;
use App\Models\AiConsultation;
use App\Models\LaporDarurat;
use App\Models\Pasar;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OverviewStats extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $accounts = AccountStatistics::totals();

        return [
            Stat::make('SOS Bahari belum ditangani', LaporDarurat::where('status_laporan', 'Pending')->count())
                ->description('Buka laporan berstatus Menunggu')->descriptionIcon('heroicon-m-arrow-right')
                ->color('warning')->url(LaporDaruratResource::canViewAny() ? LaporDaruratResource::getUrl('index', ['tableFilters' => ['status_laporan' => ['value' => 'Pending']]]) : null),

            Stat::make('TPI menunggu verifikasi', count(TpiWork::waiting()))
                ->description('Buka fasilitas yang belum memiliki keputusan')->descriptionIcon('heroicon-m-arrow-right')
                ->color('primary')->url(TpiVerificationResource::canViewAny() ? TpiVerificationResource::getUrl('index', ['antrean' => 'menunggu']) : null),

            Stat::make(AccountStatistics::MEMBERS, $accounts['users'])
                ->description('Semua akun non-admin yang masih tercatat')
                ->descriptionIcon('heroicon-m-users')
                ->color('primary'),

            Stat::make(AccountStatistics::ADMINS, $accounts['admins'])
                ->description('Admin Dinas dan Super Admin yang masih tercatat')
                ->descriptionIcon('heroicon-m-shield-check')
                ->color('primary'),

            Stat::make('Penawaran Pasar', Pasar::count())
                ->description('Penawaran yang tampil di menu Pasar Mobile saat ini')
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->color('success'),
            Stat::make('Konsultasi AI tersimpan', AiConsultation::count())
                ->description('Seluruh hasil analisis foto yang masih tercatat')
                ->descriptionIcon('heroicon-m-cpu-chip')->color('primary'),
        ];
    }
}