<?php

namespace App\Filament\Widgets;

use App\Filament\Support\PanelAdminRole;
use Filament\Widgets\Widget;

class AdminWelcome extends Widget
{
    protected static string $view = 'filament.widgets.admin-welcome';
    protected static ?int $sort = -10;
    protected static bool $isLazy = false;
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return PanelAdminRole::allows();
    }
}