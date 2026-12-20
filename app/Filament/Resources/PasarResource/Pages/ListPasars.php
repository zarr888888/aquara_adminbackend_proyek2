<?php

namespace App\Filament\Resources\PasarResource\Pages;

use App\Filament\Resources\PasarResource;
use App\Filament\Support\HasModerationTabs;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPasars extends ListRecords
{
    use HasModerationTabs;

    protected static string $resource = PasarResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
