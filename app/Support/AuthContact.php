<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class AuthContact
{
    public static function phone(string $input): ?string
    {
        $number = preg_replace('/[ ()-]/', '', trim($input));
        if (str_starts_with($number, '0')) {
            $number = '+62'.substr($number, 1);
        } elseif (str_starts_with($number, '62')) {
            $number = '+'.$number;
        }

        return preg_match('/^\+[1-9][0-9]{9,14}$/D', $number) ? $number : null;
    }

    public static function matches(string $identity): Builder
    {
        if (filter_var($identity, FILTER_VALIDATE_EMAIL)) {
            return User::whereRaw('LOWER(email) = ?', [strtolower($identity)]);
        }
        $phone = self::phone($identity);
        if ($phone === null) {
            return User::where('phone', $identity); // Legacy identifiers, password only.
        }
        $variants = [$phone, $identity, substr($phone, 1)];
        if (str_starts_with($phone, '+62')) {
            $variants[] = '0'.substr($phone, 3);
        }

        // Earlier clients may have stored the display form, including separators.
        return User::where(fn (Builder $query) => $query->whereIn('phone', $variants)
            ->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '(', ''), ')', '') in (?, ?, ?)",
                [$phone, substr($phone, 1), str_starts_with($phone, '+62') ? '0'.substr($phone, 3) : $phone]));
    }

    public static function whatsapp(string $input): ?string
    {
        $number = self::phone($input);

        return $number !== null && (! str_starts_with($number, '+62') || preg_match('/^\+628[1-9][0-9]{6,9}$/D', $number))
            ? $number : null;
    }

    public static function account(string $identity, bool $lock = false, bool $exactLegacy = false): ?User
    {
        $matches = self::matches($identity)->when($lock, fn ($query) => $query->lockForUpdate())->limit(2)->get();
        if ($matches->count() === 1) {
            return $matches->first();
        }

        // Do not route an OTP or merge ambiguous canonical identities.
        return $exactLegacy ? $matches->first(fn (User $user) => $user->phone === $identity || $user->email === $identity) : null;
    }

    public static function verified(User $user, string $channel): bool
    {
        return $channel === 'email'
            ? $user->otp_email_verified_at !== null && filter_var($user->email, FILTER_VALIDATE_EMAIL) && ! str_ends_with(strtolower($user->email), '.invalid')
            : $user->phone_verified_at !== null && self::phone((string) $user->phone) !== null;
    }
}
