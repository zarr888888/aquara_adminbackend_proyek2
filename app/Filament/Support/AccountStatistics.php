<?php

namespace App\Filament\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class AccountStatistics
{
    public const MEMBERS = 'Total Pengguna Terdaftar (non-admin)';

    public const ADMINS = 'Total Akun Admin';

    public static function totals(?ReportPeriod $period = null): array
    {
        $accounts = User::query();
        $period?->apply($accounts);

        // An existence check counts the account once even if it has both admin roles.
        $adminRole = fn (Builder $roles) => $roles->whereIn($roles->qualifyColumn('name'), User::ADMIN_PANEL_ROLES);

        return [
            'users' => (clone $accounts)->whereDoesntHave('roles', $adminRole)->count(),
            'admins' => (clone $accounts)->whereHas('roles', $adminRole)->count(),
        ];
    }
}