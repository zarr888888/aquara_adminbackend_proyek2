<?php

namespace App\Filament\Pages;

use Filament\Facades\Filament;
use ShuvroRoy\FilamentSpatieLaravelBackup\Pages\Backups;

class SystemBackups extends Backups
{
    protected static ?string $slug = 'backups';

    public static function canAccess(): bool
    {
        return Filament::auth()->user()?->hasRole('super_admin') ?? false;
    }

    public static function getNavigationGroup(): ?string
    {
        return 'PENGELOLAAN SISTEM';
    }

    public static function getNavigationLabel(): string
    {
        return 'Cadangan Sistem';
    }

    public function openOptionModal(): void
    {
        abort_unless(static::canAccess(), 403);
        parent::openOptionModal();
    }

    public function create(string $option = ''): void
    {
        abort_unless(static::canAccess(), 403);
        parent::create($option);
    }
}