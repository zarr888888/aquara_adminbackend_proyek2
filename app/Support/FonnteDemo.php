<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

final class FonnteDemo
{
    private const PREFIX = 'samudera:fonnte-demo:v1:';

    private const WINDOW = 900;

    private const DAY = 86400;

    private const UNAVAILABLE = 'WhatsApp demo tidak tersedia.';

    public static function testerMode(): bool
    {
        return app()->environment('demo') && config('services.fonnte.demo_testers_enabled') === true;
    }

    public function grant(int $userId, string $target): bool
    {
        return self::testerMode() && Cache::store('database')->put($this->grantKey($userId, $target), true, self::DAY);
    }

    public function revoke(int $userId, string $target): void
    {
        if (app()->environment('demo')) {
            Cache::store('database')->forget($this->grantKey($userId, $target));
        }
    }

    public function prepare(int $userId, string $target, ?string $ip, string $purpose, Closure $challenge): array
    {
        abort_unless(app()->environment('local', 'demo') && config('services.fonnte.enabled') === true
            && filled(config('services.fonnte.token')) && AuthContact::phone($target) === $target
            && filter_var($ip, FILTER_VALIDATE_IP), 503, self::UNAVAILABLE);

        $localSelfService = self::localSelfService()
            && in_array($purpose, ['register', 'login', 'reset', 'contact', 'delete'], true);
        $loopback = ['127.0.0.1', '::1', '::ffff:127.0.0.1'];
        if ($localSelfService && (! in_array($ip, $loopback, true)
            || ! in_array(request()->server('REMOTE_ADDR'), $loopback, true))) {
            Log::notice('whatsapp_otp_local_non_loopback');
            abort(503, self::UNAVAILABLE);
        }

        try {
            $store = Cache::store('database');
            $allowed = $localSelfService || (self::testerMode()
                ? $store->get($this->grantKey($userId, $target)) === true
                : $target === config('services.fonnte.demo_recipient'));
            $lock = $allowed ? $store->lock(self::PREFIX.'budget-lock', 30) : null;
            $acquired = $lock && $lock->get();
        } catch (Throwable) {
            abort(503, self::UNAVAILABLE);
        }

        if (! $allowed) {
            Log::notice('whatsapp_otp_recipient_policy_denied');
            abort(503, self::UNAVAILABLE);
        }
        abort_unless($acquired, 429, 'Pengiriman WhatsApp sedang sibuk.', ['Retry-After' => '1']);

        try {
            $now = now()->timestamp;
            $numberKey = $this->digest('number:'.$target);
            $ipKey = $this->digest('ip:'.bin2hex(inet_pton($ip)));
            try {
                $entries = $store->get(self::PREFIX.'budget', []);
                $entries = array_values(array_filter($entries, fn (array $entry) => $entry['at'] > $now - self::DAY));
            } catch (Throwable) {
                abort(503, self::UNAVAILABLE);
            }

            $recent = array_filter($entries, fn (array $entry) => $entry['at'] > $now - self::WINDOW);
            $number = array_values(array_filter($recent, fn (array $entry) => $entry['number'] === $numberKey));
            $source = array_values(array_filter($recent, fn (array $entry) => $entry['ip'] === $ipKey));
            $retry = max(
                $this->retryAfter($entries, 20, self::DAY, $now),
                $this->retryAfter($number, 3, self::WINDOW, $now),
                $this->retryAfter($source, 6, self::WINDOW, $now),
            );
            abort_if($retry > 0, 429, 'Batas pengiriman WhatsApp demo tercapai.', ['Retry-After' => (string) $retry]);

            $result = $challenge();
            // Charge before contacting Fonnte; a rejection or timeout does not grant a refund.
            $entries[] = ['at' => now()->timestamp, 'number' => $numberKey, 'ip' => $ipKey];
            try {
                $saved = $lock->isOwnedByCurrentProcess() && $store->put(self::PREFIX.'budget', $entries, self::DAY);
            } catch (Throwable) {
                abort(503, self::UNAVAILABLE);
            }
            abort_unless($saved, 503, self::UNAVAILABLE);

            return $result;
        } finally {
            try {
                $lock->release();
            } catch (Throwable) {
                abort(503, self::UNAVAILABLE);
            }
        }
    }

    public static function localSelfService(): bool
    {
        return app()->environment('local') && config('services.fonnte.local_self_service') === true;
    }

    private function retryAfter(array $entries, int $limit, int $window, int $now): int
    {
        $count = count($entries);

        return $count < $limit ? 0 : $entries[$count - $limit]['at'] + $window - $now;
    }

    private function grantKey(int $userId, string $target): string
    {
        return self::PREFIX.'grant:'.$this->digest($userId.':'.$target);
    }

    private function digest(string $value): string
    {
        return hash_hmac('sha256', $value, config('app.key'));
    }
}
