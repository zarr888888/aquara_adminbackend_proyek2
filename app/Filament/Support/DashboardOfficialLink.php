<?php

namespace App\Filament\Support;

final class DashboardOfficialLink
{
    public static function url(mixed $value): ?string
    {
        if (! is_string($value) || ! filter_var($value, FILTER_VALIDATE_URL)) {
            return null;
        }

        $url = parse_url($value);

        return ($url['scheme'] ?? null) === 'https'
            && str_ends_with(strtolower($url['host'] ?? ''), '.go.id')
            && ! isset($url['user']) && ! isset($url['pass'])
            && ($url['port'] ?? 443) === 443 ? $value : null;
    }
}