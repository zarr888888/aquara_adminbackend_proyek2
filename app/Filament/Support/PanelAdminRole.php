<?php

namespace App\Filament\Support;

use App\Models\User;
use Filament\Facades\Filament;

final class PanelAdminRole
{
    public static function allows(): bool
    {
        $panel = Filament::getCurrentPanel();
        $admin = Filament::auth()->user();

        return $panel?->getId() === 'admin' && $admin instanceof User && $admin->canAccessPanel($panel);
    }

    public static function label(): string
    {
        $admin = Filament::auth()->user();
        abort_unless($admin instanceof User, 403);

        return self::forUser($admin);
    }

    public static function forUser(User $admin): string
    {
        return match (true) {
            $admin->hasRole('super_admin') => 'Super Admin',
            $admin->hasRole('Admin Dinas') => 'Admin Dinas',
            default => abort(403),
        };
    }
}