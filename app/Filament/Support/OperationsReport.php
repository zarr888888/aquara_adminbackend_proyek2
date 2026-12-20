<?php

namespace App\Filament\Support;

use App\Models\AiConsultation;
use App\Models\LaporDarurat;
use App\Models\Pasar;
use App\Models\TpiVerification;
use Illuminate\Database\Eloquent\Builder;

final class OperationsReport
{
    public const TYPES = [
        'users' => AccountStatistics::MEMBERS, 'admins' => AccountStatistics::ADMINS, 'market' => 'Penawaran Pasar',
        'ai' => 'Konsultasi AI', 'sos' => 'SOS Bahari', 'tpi' => 'Verifikasi TPI',
    ];

    public const MARKET_NOTE = 'Penawaran yang saat ini terlihat di menu Pasar Mobile dan dibuat dalam periode yang dipilih. Bukan transaksi, volume penjualan, atau produksi.';

    public static function build(ReportPeriod $period, string $type): array
    {
        $groups = [];
        $accounts = in_array($type, ['all', 'users', 'admins'], true) ? AccountStatistics::totals($period) : [];
        foreach (self::TYPES as $key => $title) {
            if ($type !== 'all' && $type !== $key) {
                continue;
            }
            [$unit, $note, $rows] = match ($key) {
                'users' => ['akun', 'Akun non-admin yang dibuat dalam periode, berdasarkan peran saat ini. Bukan jumlah instalasi atau pengguna aktif Mobile. Pengunjung tanpa akun tidak dihitung.', [
                    ['Akun non-admin dalam periode', $accounts['users']],
                ]],
                'admins' => ['akun', 'Akun yang dibuat dalam periode dan saat ini berperan Admin Dinas atau Super Admin. Bukan jumlah penetapan peran dalam periode.', [
                    ['Akun admin dalam periode', $accounts['admins']],
                ]],
                'market' => ['penawaran', self::MARKET_NOTE, self::counts(
                    $period->apply(Pasar::query()), 'kategori', Pasar::KATEGORI_OPTIONS
                )],
                'ai' => ['konsultasi', 'Hasil analisis foto yang tersimpan dalam periode. Bukan diagnosis terkonfirmasi, jumlah pengguna unik, atau percakapan Asisten.', [
                    ['Konsultasi tersimpan', $period->apply(AiConsultation::query())->count()],
                ]],
                'sos' => ['laporan', 'Laporan yang dibuat dalam periode, dikelompokkan menurut status penanganan saat rekap dibuat.', self::counts(
                    $period->apply(LaporDarurat::query()), 'status_laporan', ['Pending' => 'Menunggu', ...array_diff_key(LaporDarurat::STATUS_OPTIONS, ['Pending' => true])]
                )],
                'tpi' => self::tpi($period),
            };
            $groups[$key] = ['title' => $title, 'unit' => $unit, 'note' => $note, 'rows' => $rows, 'total' => array_sum(array_column($rows, 1))];
            if ($key === 'users') {
                $groups[$key]['sheet'] = 'Pengguna Terdaftar';
            }
        }

        return ['period' => $period->label(), 'generated' => now(ReportPeriod::TZ)->format('Y-m-d H:i:s'), 'groups' => $groups];
    }

    private static function counts(Builder $query, string $column, array $labels): array
    {
        $counts = $query->groupBy($column)->select($column)->selectRaw('COUNT(*) AS total')->pluck('total', $column);
        $rows = [];
        foreach ($labels as $key => $label) {
            $rows[] = [$label, (int) $counts->pull($key, 0)];
        }
        if ($counts->sum() > 0) {
            $rows[] = ['Lainnya / tidak tercatat', (int) $counts->sum()];
        }

        return $rows;
    }

    private static function tpi(ReportPeriod $period): array
    {
        // Apply the same latest-decision rule as Mobile, at the end of the selected period.
        $latest = TpiVerification::query()->whereIn('id', TpiVerification::query()->selectRaw('MAX(id)')
            ->where('created_at', '<', $period->end->setTimezone(config('app.timezone')))
            ->whereIn('facility', array_keys(TpiVerification::FACILITIES))->groupBy('facility'))
            ->get(['id', 'facility', 'published'])->keyBy('facility');
        $counts = array_fill_keys(array_keys(TpiWork::STATUS), 0);
        foreach (TpiVerification::FACILITIES as $key => $label) {
            $counts[TpiWork::status($latest->get($key))]++;
        }
        $rows = [];
        foreach (TpiWork::STATUS as $key => $label) {
            $rows[] = [$label, $counts[$key]];
        }

        return ['fasilitas', 'Posisi per akhir periode (atau kondisi yang tercatat saat ini jika akhir periode belum tiba). Awal periode tidak membatasi riwayat keputusan. Belum diverifikasi berarti belum ada keputusan; berbeda dari pin dicabut.', $rows];
    }
}