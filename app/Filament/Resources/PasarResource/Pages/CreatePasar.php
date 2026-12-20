<?php

namespace App\Filament\Resources\PasarResource\Pages;

use App\Filament\Resources\PasarResource;
use App\Support\InboxNotifications;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreatePasar extends CreateRecord
{
    protected static string $resource = PasarResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data) {
            $product = parent::handleRecordCreation($data);
            InboxNotifications::publication($product);

            return $product;
        });
    }
}
