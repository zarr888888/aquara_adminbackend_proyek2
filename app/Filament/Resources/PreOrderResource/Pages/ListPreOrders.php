<?php

namespace App\Filament\Resources\PreOrderResource\Pages;

use App\Filament\Resources\PreOrderResource;
use Filament\Resources\Pages\ListRecords;

class ListPreOrders extends ListRecords
{
    protected static string $resource = PreOrderResource::class;

    public function hydrate(): void
    {
        // Deny updates from tabs that still have a previously mounted component.
        static::authorizeResourceAccess();
    }
}