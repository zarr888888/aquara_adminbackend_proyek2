<?php

namespace App\Filament\Auth;

use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Pages\Auth\Login as BaseLogin;

final class Login extends BaseLogin
{
    use HasTurnstile;

    private const TURNSTILE_ACTION = 'admin_login';

    public function authenticate(): ?LoginResponse
    {
        try {
            return parent::authenticate();
        } finally {
            $this->resetTurnstile();
        }
    }
}