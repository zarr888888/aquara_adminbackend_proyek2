<?php

namespace App\Filament\Auth;

use Filament\Pages\Auth\PasswordReset\RequestPasswordReset as BaseRequest;

final class RequestPasswordReset extends BaseRequest
{
    use HasTurnstile;

    private const TURNSTILE_ACTION = 'admin_reset';

    public function request(): void
    {
        try {
            parent::request();
        } finally {
            $this->resetTurnstile();
        }
    }
}