<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

final class AdminPortalController
{
    public function __invoke(): View
    {
        return view('admin-portal', [
            'loginUrl' => route('filament.admin.auth.login'),
            'downloads' => [
                'Android' => $this->downloadUrl(config('admin_portal.android_url')),
                'iOS' => $this->downloadUrl(config('admin_portal.ios_url')),
            ],
        ]);
    }

    private function downloadUrl(mixed $value): ?string
    {
        if (! is_string($value) || ! filter_var($value, FILTER_VALIDATE_URL)) {
            return null;
        }

        $parts = parse_url($value);

        return ($parts['scheme'] ?? null) === 'https' && isset($parts['host'])
            && ! isset($parts['user']) && ! isset($parts['pass'])
            ? $value
            : null;
    }
}