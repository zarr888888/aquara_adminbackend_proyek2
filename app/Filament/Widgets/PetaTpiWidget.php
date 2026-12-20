<?php

namespace App\Filament\Widgets;

use App\Filament\Support\DashboardOfficialLink;
use App\Filament\Support\TpiWork;
use App\Support\ExternalInfo;
use App\Traits\AuthorizesExternalInfoWidget;
use Filament\Widgets\Widget;

class PetaTpiWidget extends Widget
{
    use AuthorizesExternalInfoWidget;

    protected static ?int $sort = 12;

    protected static bool $isLazy = false;

    protected static string $view = 'filament.widgets.peta-tpi';
    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        abort_unless(static::canView(), 403);

        $items = app(ExternalInfo::class)->get('tpi')['data']['items'];
        $latest = TpiWork::latest();

        return ['items' => array_map(function (array $item) use ($latest): array {
            $status = TpiWork::status($latest->get($item['id']));
            $source = DashboardOfficialLink::url($item['coordinate_source_url'] ?? null);
            $lat = $item['lat'] ?? null;
            $lng = $item['lng'] ?? null;
            $hasPin = $status === 'published' && $source && is_numeric($lat) && is_numeric($lng)
                && abs((float) $lat) <= 90 && abs((float) $lng) <= 180;

            return $item + [
                'status' => $hasPin ? 'Titik terverifikasi' : ($status === 'withdrawn' ? 'Pin dicabut' : 'Titik belum terverifikasi'),
                'status_color' => $hasPin ? 'success' : ($status === 'withdrawn' ? 'warning' : 'gray'),
                'official_url' => $hasPin ? $source : null,
                'map_url' => $hasPin ? 'https://www.openstreetmap.org/?'.http_build_query(['mlat' => $lat, 'mlon' => $lng]).'#map=16/'.$lat.'/'.$lng : null,
            ];
        }, $items)];
    }
}