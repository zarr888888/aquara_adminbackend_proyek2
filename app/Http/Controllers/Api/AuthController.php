<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\MobilePassword;
use App\Support\AuthContact;
use App\Support\GoogleIdToken;
use App\Support\RegistrationValidation;
use App\Traits\UploadsToCloudinary;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class AuthController extends Controller
{
    use UploadsToCloudinary;

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:32',
            'method' => 'sometimes|required|in:email,wa',
            'password' => ['bail', 'required', 'string', new MobilePassword],
        ]);
        $method = $request->input('method', 'wa'); // Legacy clients omit method and still require phone.
        $phone = $request->phone === null ? null : AuthContact::whatsapp($request->phone);
        $email = $request->email === null ? null : strtolower($request->email);
        $errors = [];
        if ($phone === null && ($request->phone !== null || $method === 'wa')) {
            $errors['phone'] = $request->phone === null
                ? ['phone_required', 'Isi nomor WhatsApp untuk menerima OTP.']
                : ['phone_format', 'Masukkan nomor WhatsApp yang valid.'];
        }
        if ($email === null && $method === 'email') {
            $errors['email'] = ['email_required', 'Isi email untuk menerima OTP.'];
        } elseif ($email !== null && (! filter_var($email, FILTER_VALIDATE_EMAIL) || str_ends_with($email, '.invalid'))) {
            $errors['email'] = ['email_format', 'Masukkan alamat email yang valid.'];
        }
        if ($errors !== []) {
            RegistrationValidation::reject($errors);
        }
        if ($conflicts = RegistrationValidation::conflicts($email, $phone)) {
            RegistrationValidation::reject($conflicts);
        }

        try {
            $user = User::create([
                'name' => $request->name,
                'email' => $email,
                'phone' => $phone,
                'password' => Hash::make($request->password),
                // email_verified_at otomatis null, menandakan belum verifikasi
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            if ($conflicts = RegistrationValidation::conflicts($email, $phone)) {
                RegistrationValidation::reject($conflicts);
            }
            throw $exception;
        }

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mendaftar! Silakan lakukan verifikasi OTP.',
            'data' => $user,
        ], 201);
    }

    public function login(Request $request)
    {
        $request->validate([
            'login_id' => 'required|string|max:255',
            'password' => 'required|string',
        ]);

        return DB::transaction(function () use ($request) {
            $user = AuthContact::account($request->login_id, lock: true, exactLegacy: true);
            if (! $user || ! Hash::check($request->password, $user->password)) {
                return response()->json(['success' => false, 'message' => 'Email/No HP atau Password salah!'], 401);
            }
            if (! $user->email_verified_at && ! $user->phone_verified_at && ! $user->google_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun Anda belum diverifikasi OTP. Silakan verifikasi terlebih dahulu.',
                ], 403);
            }

            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Login Berhasil!',
                'data' => $user,
                'token' => $token,
            ], 200);
        });
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil Logout',
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'name' => 'required|string|max:255',
            'fokus_budidaya' => 'nullable|string|max:255',
            'foto_profil' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $user->name = $request->name;
        if ($request->filled('fokus_budidaya')) {
            $user->fokus_budidaya = $request->fokus_budidaya;
        }

        if ($request->hasFile('foto_profil')) {
            $fotoPath = $this->uploadFotoToCloudinary($request->file('foto_profil'), 'samudera/profil-fotos');
            abort_unless($fotoPath, 503, 'Upload foto gagal.');
            $user->foto_profil = $fotoPath;
        }

        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui!',
            'data' => $user,
        ]);
    }

    public function ubahPassword(Request $request)
    {
        $request->validate([
            'old_password' => 'required|string',
            'password' => ['bail', 'required', 'string', 'confirmed', new MobilePassword],
        ]);

        $user = $request->user();

        if (! Hash::check($request->old_password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Kata sandi lama yang Anda masukkan salah.',
            ], 400);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi berhasil diperbarui!',
        ], 200);
    }

    private function googleClaims(Request $request): array
    {
        $request->validate([
            'id_token' => 'required|string|max:10000',
        ]);

        $audience = config('services.google.client_id');
        abort_unless(is_string($audience) && trim($audience) !== '', 503, 'Login Google belum dikonfigurasi.');
        try {
            $claims = app(GoogleIdToken::class)->verify($request->id_token, ['audience' => $audience]);
        } catch (HttpExceptionInterface $exception) {
            throw $exception;
        } catch (ConnectionException) {
            abort(503, 'Verifikasi Google tidak tersedia.');
        } catch (\Throwable) {
            abort(401, 'Verifikasi Google gagal.');
        }
        abort_unless(is_array($claims) && in_array($claims['iss'] ?? null, ['accounts.google.com', 'https://accounts.google.com'], true)
            && ($claims['aud'] ?? null) === $audience
            && is_int($claims['exp'] ?? null) && $claims['exp'] > time()
            && is_string($claims['sub'] ?? null) && $claims['sub'] !== '' && strlen($claims['sub']) <= 255
            && ($claims['email_verified'] ?? null) === true
            && filter_var($claims['email'] ?? '', FILTER_VALIDATE_EMAIL), 401, 'Verifikasi Google gagal.');

        return $claims;
    }

    public function googleLogin(Request $request)
    {
        $claims = $this->googleClaims($request);
        $email = strtolower($claims['email']);
        try {
            return DB::transaction(function () use ($claims, $email) {
                $user = User::where('google_id', $claims['sub'])->lockForUpdate()->first();
                if (! $user) {
                    abort_if(AuthContact::matches($email)->exists(), 409, 'Masuk dengan metode lama sebelum menautkan Google.');
                    $user = User::create([
                        'name' => is_string($claims['name'] ?? null) ? mb_substr($claims['name'], 0, 255) : 'Pengguna Google',
                        'email' => $email,
                        'google_id' => $claims['sub'],
                        'password' => Hash::make(Str::random(64)),
                    ]);
                }

                return $this->googleSession($user);
            });
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Masuk dengan metode lama sebelum menautkan Google.');
        }
    }

    public function linkGoogle(Request $request)
    {
        $request->validate(['login_id' => 'required|string|max:255', 'password' => 'required|string']);
        $claims = $this->googleClaims($request);
        try {
            return DB::transaction(function () use ($request, $claims) {
                $user = AuthContact::account($request->login_id, lock: true);
                abort_unless($user && ($user->email_verified_at || $user->phone_verified_at)
                    && Hash::check($request->password, $user->password), 401, 'Kredensial akun lama tidak valid.');
                abort_unless(strtolower((string) $user->email) === strtolower($claims['email'])
                    && ($user->google_id === null || $user->google_id === $claims['sub']), 409, 'Akun Google tidak dapat ditautkan.');
                $user->google_id = $claims['sub'];
                $user->save();

                return $this->googleSession($user);
            });
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Akun Google tidak dapat ditautkan.');
        }
    }

    private function googleSession(User $user)
    {
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login Google Berhasil!',
            'data' => $user,
            'token' => $token,
        ], 200);
    }
}
