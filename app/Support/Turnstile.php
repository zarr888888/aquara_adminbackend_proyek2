<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

final class Turnstile
{
    public const MOBILE = ['login', 'register', 'google_login', 'google_link', 'register_otp', 'login_otp', 'reset_otp'];

    public const ADMIN = ['admin_login', 'admin_reset'];

    public static function enabled(string $surface): bool
    {
        return config('services.turnstile.'.$surface.'_enabled') === true;
    }

    public function verify(mixed $token, string $action, string $surface): string
    {
        if (! is_string($token) || ! preg_match('/\A[\x21-\x7E]{1,2048}\z/', $token)) {
            return 'invalid';
        }

        $secret = config('services.turnstile.secret');
        $host = strtolower(trim((string) config('services.turnstile.'.$surface.'_hostname')));
        if (! is_string($secret) || trim($secret) === '' || $host === ''
            || ! in_array($action, $surface === 'mobile' ? self::MOBILE : self::ADMIN, true)) {
            return 'unavailable';
        }

        try {
            // Reserve before contacting Siteverify. The shared database store implements
            // atomic add. Never release the reservation, even on an ambiguous timeout.
            if (! Cache::store('database')->add('turnstile:'.hash('sha256', $token), true, 310)) {
                return 'invalid';
            }
            $response = Http::asForm()->acceptJson()->withoutRedirecting()->connectTimeout(3)->timeout(6)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', ['secret' => $secret, 'response' => $token]);
            $data = $response->json();
            if (! $response->successful() || ! is_array($data) || ! is_bool($data['success'] ?? null)
                || array_intersect(['internal-error', 'missing-input-secret', 'invalid-input-secret'], (array) ($data['error-codes'] ?? []))) {
                return 'unavailable';
            }

            return $data['success'] && ($data['hostname'] ?? null) === $host && ($data['action'] ?? null) === $action
                ? 'ok' : 'invalid';
        } catch (Throwable) {
            return 'unavailable';
        }
    }

    public static function message(string $result): string
    {
        return $result === 'unavailable'
            ? 'Layanan verifikasi keamanan tidak tersedia. Silakan coba lagi.'
            : 'Verifikasi keamanan belum valid, kedaluwarsa, atau sudah digunakan. Silakan verifikasi ulang.';
    }
}