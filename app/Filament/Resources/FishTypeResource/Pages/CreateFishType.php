<?php

namespace App\Filament\Resources\FishTypeResource\Pages;

use App\Filament\Resources\FishTypeResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateFishType extends CreateRecord
{
    protected static string $resource = FishTypeResource::class;
    protected ?bool $hasDatabaseTransactions = true;
}
