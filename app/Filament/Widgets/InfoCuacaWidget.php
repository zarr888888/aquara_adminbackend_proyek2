<?php

namespace App\Filament\Widgets;

use App\Support\BmkgForecast;
use App\Support\MaritimeForecast;
use App\Traits\AuthorizesExternalInfoWidget;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Cache;

class InfoCuacaWidget extends Widget
{
    use AuthorizesExternalInfoWidget;

    protected static ?int $sort = 11;

    protected static string $view = 'filament.widgets.info-cuaca';
    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        abort_unless(static::canView(), 403);
        $ports = [];
        foreach (BmkgForecast::PORTS as $code => $name) {
            $forecast = $this->forecast($code);
            $data = $forecast['data'];
            $now = now()->timestamp;
            $slot = null;
            if ($forecast['success'] && $now < strtotime($data['valid_to'])) {
                $slots = collect($data['items'])->filter(fn (array $item): bool => strtotime($item['valid_at']) < strtotime($data['valid_to']));
                $slot = $now < strtotime($data['valid_from'])
                    ? ($data['status'] === 'upcoming' ? $slots->first() : null)
                    : $slots->last(fn (array $item): bool => strtotime($item['valid_at']) <= $now);
            }

            $ports[] = ['name' => $name, 'code' => $code, 'data' => $data, 'slot' => $slot];
        }

        return ['ports' => $ports];
    }

    private function forecast(string $code): array
    {
        // Providers already cache valid data. Briefly suppress dashboard retries when
        // no provider can supply data, or when the shared service is using fallback.
        $key = 'samudera:dashboard:weather:'.(int) config('maritime_weather.open_meteo_fallback').':'.$code;
        if (($cached = Cache::get($key)) !== null) {
            return $cached;
        }

        $result = app(MaritimeForecast::class)->get($code);
        $data = $result['data'];
        $ttl = match (true) {
            ! $result['success'] => 30,
            $data['source'] === 'Open-Meteo' && $data['status'] === 'available' => min(30, strtotime($data['valid_to']) - now()->timestamp),
            default => 0,
        };
        if ($ttl > 0) {
            Cache::put($key, $result, $ttl);
        }

        return $result;
    }
}