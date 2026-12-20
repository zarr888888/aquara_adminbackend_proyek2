<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class OpenMeteoForecast
{
    // RTRW Jawa Barat, Lampiran IV, KPU-PP-03 dan KPU-PP-26 (titik zona pelabuhan).
    private const POINTS = ['XJ021' => [-6.318606, 108.089328], 'XJ022' => [-6.304625, 108.374942]];

    private const MARINE = 'https://marine-api.open-meteo.com/v1/marine';

    private const WEATHER = 'https://api.open-meteo.com/v1/forecast';

    public function get(string $code): ?array
    {
        if (! isset(self::POINTS[$code])) {
            return null;
        }

        // Request at most one fresh model batch per time window and location.
        // Re-evaluate the returned horizon on every request, including cache hits.
        $batch = Cache::remember('samudera:open-meteo:v2:'.$code, 300, function () use ($code) {
            [$latitude, $longitude] = self::POINTS[$code];
            $query = compact('latitude', 'longitude') + ['timezone' => 'GMT', 'forecast_days' => 2];

            return [
                'marine' => $this->series(self::MARINE, $query + ['models' => 'ecmwf_wam025', 'cell_selection' => 'sea'], [
                    'wave_height' => ['m', 'tinggi_gelombang_m'],
                ]),
                'weather' => $this->series(self::WEATHER, $query + ['models' => 'icon_global', 'wind_speed_unit' => 'kmh'], [
                    'temperature_2m' => ['°C', 'suhu_c'], 'weather_code' => ['wmo code', 'kondisi'],
                    'wind_speed_10m' => ['km/h', 'kecepatan_angin_kmh'],
                    'wind_direction_10m' => ['°', 'angin_dari'],
                    'wind_gusts_10m' => ['km/h', 'hembusan_angin_knot'],
                ]),
                'fetched_at' => now('UTC')->toIso8601String(),
            ];
        });
        $marine = $batch['marine'];
        $weather = $batch['weather'];
        $times = array_keys($marine + $weather);
        sort($times, SORT_NUMERIC);
        $now = now('UTC')->timestamp;
        $firstHour = intdiv($now, 3600) * 3600;
        $items = $models = [];
        $last = null;
        foreach ($times as $time) {
            if ($time < $firstHour) {
                continue;
            }
            if ($time > ($last ?? $firstHour) + 3600) {
                break; // Do not hold an old value through a gap in the feed.
            }
            $values = ($marine[$time] ?? []) + ($weather[$time] ?? []);
            if (isset($marine[$time])) {
                $models['marine'] = 'Gelombang: ECMWF WAM';
            }
            if (isset($weather[$time])) {
                $models['weather'] = 'Cuaca dan angin: DWD ICON Global';
            }
            if (isset($values['kecepatan_angin_kmh'])) {
                $values['kecepatan_angin_knot'] = round($values['kecepatan_angin_kmh'] / 1.852, 2);
            }
            $stamp = gmdate(DATE_ATOM, $time);
            $items[] = ['id' => $code.'@'.$stamp, 'wilayah' => BmkgForecast::PORTS[$code], 'valid_at' => $stamp] + $values;
            $last = $time;
        }
        if ($items === []) {
            return null;
        }
        $from = $items[0]['valid_at'];

        return ['success' => true, 'message' => 'Estimasi model Open-Meteo di sekitar pelabuhan', 'data' => [
            'location' => ['code' => $code, 'name' => BmkgForecast::PORTS[$code]],
            'source' => 'Open-Meteo', 'source_url' => 'https://open-meteo.com/', 'models' => array_values($models),
            'is_mock' => false, 'generated_at' => $batch['fetched_at'], 'issued_at' => null,
            'valid_from' => $from, 'valid_to' => gmdate(DATE_ATOM, $last + 3600),
            'status' => strtotime($from) > $now ? 'upcoming' : 'available', 'items' => $items,
        ]];
    }

    private function series(string $url, array $query, array $fields): array
    {
        try {
            $response = Http::acceptJson()->withoutRedirecting()->connectTimeout(2)->timeout(5)
                ->get($url, $query + ['hourly' => implode(',', array_keys($fields))]);
        } catch (ConnectionException) {
            return [];
        }
        if (! $response->successful()) {
            return [];
        }
        $raw = $response->json();
        $hours = $raw['hourly'] ?? null;
        $times = $hours['time'] ?? null;
        if (($raw['utc_offset_seconds'] ?? null) !== 0 || ! is_array($times)
            || ! array_is_list($times) || count($times) > 48) {
            return [];
        }
        $rows = [];
        foreach ($fields as $field => [$unit, $key]) {
            $values = $hours[$field] ?? null;
            if (($raw['hourly_units'][$field] ?? null) !== $unit || ! is_array($values)
                || ! array_is_list($values) || count($values) !== count($times)) {
                continue;
            }
            foreach ($times as $i => $stamp) {
                if (! is_string($stamp)) {
                    continue;
                }
                $format = 'Y-m-d\TH:00';
                $time = DateTimeImmutable::createFromFormat('!'.$format, $stamp, new DateTimeZone('UTC'));
                $value = $values[$i];
                if (! $time || $time->format($format) !== $stamp || ! (is_int($value) || is_float($value))
                    || ! is_finite($value) || ($field !== 'temperature_2m' && $value < 0)) {
                    continue;
                }
                $value = match ($field) {
                    'weather_code' => is_int($value) ? $this->condition($value) : null,
                    'wind_direction_10m' => $value <= 360 ? $this->windFrom($value) : null,
                    'wind_gusts_10m' => round($value / 1.852, 2),
                    default => $value,
                };
                if ($value !== null) {
                    $rows[$time->getTimestamp()][$key] = $value;
                }
            }
        }

        return $rows;
    }

    private function windFrom(float $degrees): string
    {
        // Meteorological direction: where the wind comes from, clockwise from north.
        $directions = ['Utara', 'Timur Laut', 'Timur', 'Tenggara', 'Selatan', 'Barat Daya', 'Barat', 'Barat Laut'];

        return $directions[(int) floor(($degrees + 22.5) / 45) % count($directions)];
    }

    private function condition(int $code): ?string
    {
        return match ($code) {
            0 => 'Cerah', 1 => 'Sebagian besar cerah', 2 => 'Berawan sebagian', 3 => 'Berawan',
            45, 48 => 'Kabut', 51, 53, 55 => 'Gerimis', 56, 57 => 'Gerimis beku',
            61, 63, 65, 80, 81, 82 => 'Hujan', 66, 67 => 'Hujan beku',
            71, 73, 75, 77, 85, 86 => 'Salju', 95, 96, 99 => 'Badai petir',
            default => null,
        };
    }
}