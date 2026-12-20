<?php
namespace App\Filament\Resources\TpiVerificationResource\Pages;
use App\Filament\Resources\TpiVerificationResource;
use App\Filament\Support\TpiWork;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Livewire\Attributes\Url;
class ManageVerifications extends ManageRecords
{
    protected static string $resource = TpiVerificationResource::class;
    #[Url(as: 'antrean')]
    public string $queue = '';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Catat verifikasi / cabut pin')->databaseTransaction()
            ->fillForm(fn () => $this->queue === 'menunggu' ? ['facility' => array_key_first(TpiWork::waiting())] : [])];
    }

    public function getHeader(): ?\Illuminate\Contracts\View\View
    {
        return $this->queue === 'menunggu' ? view('filament.pages.tpi-queue', ['waiting' => TpiWork::waiting()]) : null;
    }
}