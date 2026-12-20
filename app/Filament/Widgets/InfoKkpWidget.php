<?php

namespace App\Filament\Widgets;

use App\Support\ExternalInfo;
use App\Traits\AuthorizesExternalInfoWidget;
use Filament\Widgets\Widget;

class InfoKkpWidget extends Widget
{
    use AuthorizesExternalInfoWidget;

    protected static ?int $sort = 10;

    protected static bool $isLazy = false;

    protected static string $view = 'filament.widgets.info-kkp';
    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        abort_unless(static::canView(), 403);

        return ['items' => app(ExternalInfo::class)->get('kkp')['data']['items']];
    }
}