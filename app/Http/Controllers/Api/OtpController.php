<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\MobilePassword;
use App\Support\AuthContact;
use App\Support\FonnteDemo;
use App\Support\OtpService;
use App\Support\RegistrationValidation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class OtpController extends Controller
{
    public function __construct(private OtpService $otp) {}

    private function account(Request $request): ?User
    {
        $request->validate(['login_id' => 'required|string|max:255']);

        return AuthContact::account($request->login_id);
    }

    private function code(Request $request): string
    {
        return $request->validate(['otp' => ['required', 'string', 'regex:/^[0-9]{6}$/']])['otp'];
    }

    private function send(Request $request, User $user, string $purpose)
    {
        $request->validate(['method' => 'required|in:email,wa']);
        $target = $request->method === 'email' ? $user->email : AuthContact::phone((string) $user->phone);
        if ($purpose === 'register' && ($target === null || ($request->method === 'email'
            && (! filter_var($target, FILTER_VALIDATE_EMAIL) || str_ends_with(strtolower($target), '.invalid'))))) {
            RegistrationValidation::reject(['method' => ['otp_contact_missing', 'Tidak ada kontak yang dapat dipakai untuk kanal OTP ini.']]);
        }
        $this->otp->issue($user, $purpose, $request->method, $target ?? '', $request->ip());

        return response()->json(['success' => true, 'message' => 'OTP dikirim. Berlaku 5 menit.']);
    }

    private function token(User $user)
    {
        return response()->json(['success' => true, 'data' => $user,
            'token' => $user->createToken('auth_token')->plainTextToken]);
    }

    public function sendRegistrationOtp(Request $request)
    {
        $user = $this->registrationAccount($request);

        return $this->send($request, $user, 'register');
    }

    private function registrationAccount(Request $request): User
    {
        $request->validate(['login_id' => 'required|string|max:255', 'password' => 'required|string']);
        $user = $this->account($request);
        abort_unless($user && Hash::check($request->password, $user->password), 401, 'Kredensial pendaftaran tidak valid.');
        abort_if($user->email_verified_at || $user->phone_verified_at || $user->google_id, 409, 'Akun sudah aktif. Silakan masuk.');

        return $user;
    }

    public function verifyRegistrationOtp(Request $request)
    {
        $request->validate(['login_id' => 'required|string|max:255', 'method' => 'sometimes|required|in:email,wa']);
        $code = $this->code($request);

        return $this->otp->consume($this->registrationAccount($request), 'register', $code, function (User $user, object $challenge) {
            abort_if($user->email_verified_at || $user->phone_verified_at || $user->google_id, 409);
            if ($challenge->channel === 'wa') {
                $user->phone_verified_at = now();
            } else {
                $user->email_verified_at = $user->otp_email_verified_at = now();
            }
            $user->save();

            return $this->token($user);
        }, channel: $request->input('method'));
    }

    public function sendOtpWhatsapp(Request $request)
    {
        $phone = $this->phone($request);
        $user = AuthContact::account($phone);
        abort_unless($user && AuthContact::verified($user, 'wa'), 403, 'Nomor belum dapat digunakan untuk login WhatsApp.');
        $this->otp->issue($user, 'login', 'wa', $phone, $request->ip());

        return response()->json(['success' => true, 'message' => 'OTP login dikirim.']);
    }

    public function verifyOtpWhatsapp(Request $request)
    {
        $phone = $this->phone($request);
        $code = $this->code($request);
        $user = AuthContact::account($phone);
        abort_unless($user && AuthContact::verified($user, 'wa'), 401);

        return $this->otp->consume($user, 'login', $code, fn (User $user) => $this->token($user), $phone, 'wa');
    }

    private function phone(Request $request): string
    {
        $request->validate(['phone' => 'required|string|max:32']);

        return AuthContact::whatsapp($request->phone)
            ?? throw ValidationException::withMessages(['phone' => 'Masukkan nomor HP yang valid.']);
    }

    public function sendResetOtp(Request $request)
    {
        $input = $request->validate(['login_id' => 'required|string|max:255', 'method' => 'required|in:email,wa']);
        $local = app()->environment('local');
        if ($local) {
            Log::info('password_reset_otp_requested', ['channel' => $input['method']]);
        }
        // Keep transport latency and provider failures out of the public response.
        $ip = $request->ip();
        \Illuminate\Support\defer(function () use ($input, $ip, $local): void {
            $method = $input['method'];
            $outcome = 'internal_failure';
            try {
                $user = AuthContact::account($input['login_id']);
                if (! $user || ! AuthContact::verified($user, $method)) {
                    $outcome = 'no_eligible_verified_contact';

                    return;
                }
                $this->otp->issue($user, 'reset', $method, $method === 'email' ? $user->email : AuthContact::phone($user->phone), $ip);
                $outcome = 'delivery_accepted';
            } catch (HttpExceptionInterface $exception) {
                if (! $local && ! in_array($exception->getStatusCode(), [401, 404, 429, 503], true)) {
                    throw $exception;
                }
                $outcome = match ($exception->getStatusCode()) {
                    401, 404 => 'no_eligible_verified_contact',
                    429 => 'rate_limited',
                    503 => 'delivery_or_policy_unavailable',
                    default => 'internal_failure',
                };
            } catch (\Throwable $exception) {
                // Do not report a deferred exception that may contain contacts or credentials.
                if (! $local) {
                    throw $exception;
                }
            } finally {
                if ($local) {
                    Log::info('password_reset_otp_outcome', ['channel' => $method, 'outcome' => $outcome]);
                }
            }
        });

        return response()->json(['success' => true, 'message' => 'Jika kontak tersimpan sudah terverifikasi, kode dapat dikirim.'], 200, ['Cache-Control' => 'no-store']);
    }

    public function resetPasswordWithOtp(Request $request)
    {
        $request->validate(['new_password' => ['bail', 'required', 'string', new MobilePassword]]);
        $code = $this->code($request);
        $user = $this->account($request);
        $id = $user ? 'user:'.$user->id : (AuthContact::phone($request->login_id) ?? strtolower($request->login_id));
        $key = 'reset-attempt:'.hash_hmac('sha256', $id, config('app.key'));
        abort_if(RateLimiter::increment($key, 900) > 5, 429, 'Tunggu sebelum mencoba lagi.');
        abort_unless($user, 401, 'OTP tidak valid, kedaluwarsa, atau batas percobaan tercapai.');

        try {
            return $this->otp->consume($user, 'reset', $code, function (User $user) use ($request) {
                $user->password = Hash::make($request->new_password);
                $user->setRememberToken(Str::random(60));
                $user->save();
                $user->tokens()->delete();
                if (config('session.driver') === 'database') {
                    DB::connection(config('session.connection'))->table(config('session.table'))->where('user_id', $user->id)->delete();
                }

                return response()->json(['success' => true, 'message' => 'Password diperbarui. Silakan login kembali.']);
            });
        } catch (HttpExceptionInterface $exception) {
            if (in_array($exception->getStatusCode(), [401, 429], true)) {
                abort(401, 'OTP tidak valid, kedaluwarsa, atau batas percobaan tercapai.');
            }
            throw $exception;
        }
    }

    private function newContact(Request $request, string $column): string
    {
        $value = $column === 'email' ? strtolower($request->target_contact) : AuthContact::whatsapp($request->target_contact);
        if (! $value || ($column === 'email' && (! filter_var($value, FILTER_VALIDATE_EMAIL) || str_ends_with($value, '.invalid')))
            || AuthContact::matches($value)->whereKeyNot($request->user()->id)->exists()) {
            throw ValidationException::withMessages(['target_contact' => 'Kontak tidak valid atau sudah digunakan.']);
        }

        return $value;
    }

    public function sendUbahKontakOtp(Request $request)
    {
        $request->validate(['method' => 'required|in:email,wa', 'target_contact' => 'required|string|max:255']);
        $user = $request->user();
        if ($request->method === 'wa' && FonnteDemo::localSelfService()) {
            $credentials = $request->validate(['old_password' => 'required|string|max:4096']);
            $key = 'wa-contact-reauth:'.$user->getAuthIdentifier();
            abort_if(RateLimiter::tooManyAttempts($key, 5), 429, 'Tunggu sebelum mencoba lagi.', [
                'Retry-After' => (string) RateLimiter::availableIn($key),
            ]);
            if (! Hash::check($credentials['old_password'], $user->password)) {
                RateLimiter::hit($key, 900);
                throw ValidationException::withMessages(['old_password' => 'Kata sandi akun tidak cocok.']);
            }
        }
        $column = $request->method === 'email' ? 'email' : 'phone';
        $target = $this->newContact($request, $column);
        $this->otp->issue($user, 'contact', $request->method, $target, $request->ip());

        return response()->json(['success' => true, 'message' => 'OTP dikirim ke kontak baru.']);
    }

    public function ubahKontak(Request $request)
    {
        $request->validate(['method' => 'required|in:email,wa', 'target_contact' => 'required|string|max:255',
            'email' => 'missing', 'phone' => 'missing']);
        $column = $request->method === 'email' ? 'email' : 'phone';
        $target = $this->newContact($request, $column);

        return $this->otp->consume($request->user(), 'contact', $this->code($request), function (User $user) use ($target, $column) {
            $user->{$column} = $target;
            if ($column === 'email') {
                $user->email_verified_at = $user->otp_email_verified_at = now();
            } else {
                $user->phone_verified_at = now();
            }
            $user->save();
            $user->tokens()->delete();

            return response()->json(['success' => true, 'message' => 'Kontak terverifikasi diperbarui. Silakan login kembali.']);
        }, $target, $request->method);
    }

    public function sendHapusAkunOtp(Request $request)
    {
        $request->validate(['target_contact' => 'missing', 'phone' => 'missing', 'target' => 'missing']);
        if ($request->input('method') === 'wa' && ! AuthContact::verified($request->user(), 'wa')) {
            throw ValidationException::withMessages(['method' => 'Nomor WhatsApp tersimpan harus terverifikasi.']);
        }

        return $this->send($request, $request->user(), 'delete');
    }

    public function hapusAkun(Request $request)
    {
        $request->validate(['target_contact' => 'missing', 'phone' => 'missing', 'target' => 'missing']);

        return $this->otp->consume($request->user(), 'delete', $this->code($request), function (User $user) {
            $user->tokens()->delete();
            $user->delete();

            return response()->json(['success' => true, 'message' => 'Akun dihapus.']);
        });
    }
}
