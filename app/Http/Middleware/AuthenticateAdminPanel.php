<?php

namespace App\Http\Middleware;

use Filament\Http\Middleware\Authenticate;

final class AuthenticateAdminPanel extends Authenticate
{
    protected function redirectTo($request): ?string
    {
        return $request->routeIs('filament.admin.pages.dashboard')
            ? route('admin.portal')
            : parent::redirectTo($request);
    }
}