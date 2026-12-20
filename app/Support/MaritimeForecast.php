<?php

namespace App\Support;

final class MaritimeForecast
{
    public function __construct(private BmkgForecast $bmkg, private OpenMeteoForecast $fallback) {}

    public function get(string $code): array
    {
        $payload = $this->bmkg->get($code);
        if ($payload['data']['status'] !== 'available' && config('maritime_weather.open_meteo_fallback')) {
            $estimate = $this->fallback->get($code);
            if ($estimate !== null && (! $payload['success'] || $estimate['data']['status'] === 'available')) {
                return $estimate;
            }
        }

        return $payload;
    }
}