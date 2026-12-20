<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class MobilePassword implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || mb_strlen($value, 'UTF-8') < 15) {
            $fail('Kata sandi minimal 15 karakter.');

            return;
        }
        // Keep Laravel/Filament's existing bcrypt-compatible credentials.
        if (strlen($value) > 72 || str_contains($value, "\0")) {
            $fail('Kata sandi maksimal 72 byte dan tidak boleh berisi karakter NUL.');

            return;
        }
        $candidate = mb_strtolower(trim($value), 'UTF-8');
        $deny = file(resource_path('security/mobile-password-blocklist.txt'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (in_array($candidate, $deny, true) || preg_match('/^(.)\1+$/usD', $candidate)) {
            $fail('Kata sandi terlalu umum atau pernah bocor. Pilih frasa sandi yang panjang dan unik.');
        }
    }
}
