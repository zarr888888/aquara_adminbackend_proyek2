<?php

namespace App\Support;

use App\Models\User;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OtpService
{
    public const PURPOSES = ['register', 'login', 'reset', 'contact', 'delete'];

    public function issue(User $user, string $purpose, string $channel, string $target, ?string $ip = null): void
    {
        abort_unless(in_array($purpose, self::PURPOSES, true) && in_array($channel, ['email', 'wa'], true), 422);
        validator(['target' => $target], ['target' => $channel === 'email'
            ? 'required|email|max:255' : ['required', 'regex:/^\+?[0-9]{10,15}$/']])->validate();

        $challenge = fn () => DB::transaction(function () use ($user, $purpose, $channel, $target) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if (in_array($purpose, ['login', 'reset'], true) || ($purpose === 'delete' && $channel === 'wa')) {
                abort_unless(AuthContact::verified($locked, $channel), 401);
            }
            if ($purpose !== 'contact') {
                abort_unless($target === ($channel === 'email' ? $locked->email : AuthContact::phone((string) $locked->phone)), 401);
            }
            if ($purpose === 'register') {
                abort_if($locked->email_verified_at || $locked->phone_verified_at || $locked->google_id, 409);
                abort_if($channel === 'email' && str_ends_with(strtolower($target), '.invalid'), 422);
            }
            $old = DB::table('otp_challenges')->where('user_id', $user->id)->first();
            $activeWindow = $old && Carbon::parse($old->window_started_at)->addMinutes(15)->isFuture();
            abort_if($activeWindow && ($old->attempts >= 5 || $old->send_count >= 3), 429, 'Batas OTP akun tercapai. Tunggu 15 menit.');
            abort_if($old && Carbon::parse($old->sent_at)->addMinute()->isFuture(), 429, 'Tunggu sebelum meminta OTP lagi.');
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $hash = Hash::make($this->digest($user->id, $purpose, $channel, $target, $code));
            DB::table('otp_challenges')->updateOrInsert(['user_id' => $user->id], [
                'purpose' => $purpose, 'target' => $target, 'channel' => $channel,
                'code_hash' => $hash, 'expires_at' => now()->addMinutes(5), 'consumed_at' => now(),
                'attempts' => $activeWindow ? $old->attempts : 0,
                'send_count' => $activeWindow ? $old->send_count + 1 : 1,
                'window_started_at' => $activeWindow ? $old->window_started_at : now(),
                'sent_at' => now(), 'created_at' => $old?->created_at ?? now(), 'updated_at' => now(),
            ]);
            // Legacy plaintext challenges are no longer accepted.
            DB::table('users')->where('id', $user->id)->update(['otp' => null, 'otp_expired_at' => null]);

            return [$code, $hash];
        });

        if ($channel === 'wa' && app()->environment('production')) {
            $token = config('services.fonnte.token');
            abort_unless(config('services.fonnte.production_enabled') === true
                && is_string($token) && trim($token) !== ''
                && preg_match('/\A[^\s,]+\z/', $token) === 1,
                503, 'Pengiriman OTP WhatsApp belum tersedia.');
            abort_unless(AuthContact::whatsapp($target) === $target, 422, 'Nomor WhatsApp tidak valid.');
            // Reuse the per-account challenge lock, resend cooldown and attempt window.
            // Demo recipient allowlists and its shared quota never apply to production.
            [$code, $hash] = $challenge();
        } elseif ($channel === 'wa') {
            [$code, $hash] = app(FonnteDemo::class)->prepare($user->id, $target, $ip, $purpose, $challenge);
        } else {
            [$code, $hash] = $challenge();
        }

        try {
            $this->deliver($channel, $target, $code, $purpose);
        } catch (\Throwable) {
            if ($purpose === 'reset' && $channel === 'email' && app()->environment('local')) {
                Log::notice('password_reset_otp_email_transport_failed');
            }
            abort(503, 'Pengiriman OTP gagal. Silakan coba kembali nanti.');
        }
        DB::table('otp_challenges')->where('user_id', $user->id)->where('code_hash', $hash)
            ->update(['consumed_at' => null]);
    }

    private function digest(int $id, string $purpose, string $channel, string $target, string $code): string
    {
        return hash_hmac('sha256', json_encode([$id, $purpose, $channel, $target, $code], JSON_THROW_ON_ERROR), config('app.key'));
    }

    public function consume(User $user, string $purpose, string $code, Closure $action, ?string $target = null, ?string $channel = null): mixed
    {
        $result = DB::transaction(function () use ($user, $purpose, $code, $action, $target, $channel) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->first();
            if (! $lockedUser) {
                return ['error' => 401];
            }
            $otp = DB::table('otp_challenges')->where('user_id', $user->id)->first();
            if (! $otp) {
                return ['error' => 401];
            }
            if ($otp->attempts >= 5 && Carbon::parse($otp->window_started_at)->addMinutes(15)->isFuture()) {
                return ['error' => 429];
            }
            $valid = ! $otp->consumed_at && Carbon::parse($otp->expires_at)->isFuture()
                && $otp->attempts < 5 && $otp->purpose === $purpose
                && ($target === null || $otp->target === $target)
                && ($channel === null || $otp->channel === $channel)
                && Hash::check($this->digest($lockedUser->id, $purpose, $otp->channel, $otp->target, $code), $otp->code_hash);
            // Existing-account operations must still refer to the currently registered contact.
            if ($valid && $purpose !== 'contact') {
                $valid = $otp->target === ($otp->channel === 'email' ? $lockedUser->email : AuthContact::phone((string) $lockedUser->phone));
            }
            if ($valid && (in_array($purpose, ['login', 'reset'], true) || ($purpose === 'delete' && $otp->channel === 'wa'))) {
                $valid = AuthContact::verified($lockedUser, $otp->channel);
            }
            if (! $valid) {
                DB::table('otp_challenges')->where('id', $otp->id)->increment('attempts');

                return ['error' => $otp->attempts + 1 >= 5 ? 429 : 401];
            }
            DB::table('otp_challenges')->where('id', $otp->id)->update(['consumed_at' => now()]);

            return ['value' => $action($lockedUser, $otp)];
        });
        // Throw after commit so failed-attempt counters cannot roll back.
        abort_if(isset($result['error']), $result['error'] ?? 401, 'OTP tidak valid, kedaluwarsa, atau batas percobaan tercapai.');

        return $result['value'];
    }

    protected function deliver(string $channel, string $target, string $code, string $purpose): void
    {
        $text = "SAMUDERA — OTP {$purpose}: {$code}. Berlaku 5 menit, sekali pakai. Jangan bagikan kode ini.";
        if ($channel === 'email') {
            if (in_array(config('mail.default'), ['log', 'failover'], true)) {
                // The default log/failover transports can write the raw OTP to disk.
                throw new \RuntimeException('An OTP-safe mail transport is required.');
            }
            Mail::raw($text, fn ($mail) => $mail->to($target)->subject('OTP SAMUDERA: '.$purpose));

            return;
        }
        try {
            $response = Http::connectTimeout(5)->timeout(15)->withoutRedirecting()
                ->withHeaders(['Authorization' => config('services.fonnte.token')])
                ->asForm()->post('https://api.fonnte.com/send', [
                    'target' => ltrim($target, '+'), 'countryCode' => '0', 'connectOnly' => 'true', 'message' => $text,
                ]);
        } catch (ConnectionException $exception) {
            Log::notice('whatsapp_otp_fonnte_transport_failed');
            throw $exception;
        }
        $status = $response->json('status');
        if (! $response->successful() || $status !== true) {
            $context = ['http_status' => $response->status()];
            // Fonnte also documents an uppercase key on some rejection responses only.
            if ($status === false || ($status === null && $response->json('Status') === false)) {
                $context['failure'] = 'status_false';
                // Never log an upstream string, even when claiming to be a reason.
                $context['reason_category'] = match (is_string($reason = $response->json('reason')) ? strtolower(trim($reason)) : null) {
                    'device disconnected', 'device not connected' => 'device_disconnected',
                    'insufficient quota' => 'insufficient_quota',
                    'token invalid' => 'invalid_token',
                    'target invalid', 'target required' => 'invalid_target',
                    'input invalid', 'json format invalid' => 'invalid_input',
                    'devices must belong to an account' => 'device_account_mismatch',
                    null, '' => 'missing_or_invalid_reason',
                    default => 'unknown_reason',
                };
            } else {
                $context['failure'] = $status !== true ? 'unexpected_response_format' : 'http_error';
            }
            Log::notice('whatsapp_otp_fonnte_rejected', $context);
            throw new \RuntimeException('OTP delivery failed.');
        }
        Log::info('whatsapp_otp_fonnte_accepted');
    }
}
