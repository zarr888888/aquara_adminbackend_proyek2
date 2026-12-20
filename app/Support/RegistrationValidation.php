<?php

namespace App\Support;

use Illuminate\Http\Exceptions\HttpResponseException;

final class RegistrationValidation
{
    public static function reject(array $fields): never
    {
        $errors = [];
        $codes = [];
        foreach ($fields as $field => [$code, $message]) {
            $errors[$field] = [$message];
            $codes[$field] = $code;
        }

        throw new HttpResponseException(response()->json([
            'message' => 'Periksa kembali data yang dimasukkan.',
            'errors' => $errors,
            'error_codes' => $codes,
        ], 422));
    }

    public static function conflicts(?string $email, ?string $phone): array
    {
        $fields = [];
        if ($email !== null && AuthContact::matches($email)->exists()) {
            $fields['email'] = ['email_registered', 'Email sudah terdaftar.'];
        }
        if ($phone !== null && AuthContact::matches($phone)->exists()) {
            $fields['phone'] = ['phone_registered', 'Nomor WhatsApp sudah terdaftar.'];
        }

        return $fields;
    }
}
