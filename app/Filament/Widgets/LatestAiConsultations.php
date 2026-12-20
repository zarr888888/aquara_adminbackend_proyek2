<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\AiConsultationResource;
use App\Models\AiConsultation;
use App\Traits\AuthorizesExternalInfoWidget;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestAiConsultations extends BaseWidget
{
    use AuthorizesExternalInfoWidget;

    protected static ?int $sort = 5;

    protected static string $view = 'filament.widgets.latest-records';

    protected int|string|array $columnSpan = ['default' => 'full', '2xl' => 1];

    protected function getViewData(): array
    {
        return [
            'allUrl' => AiConsultationResource::canViewAny() ? AiConsultationResource::getUrl('index') : null,
            'allLabel' => 'Lihat Semua Konsultasi AI',
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                AiConsultation::query()->select(['id', 'disease_detected', 'water_quality_status', 'created_at'])
                    ->latest()->orderByDesc('id')->limit(5)
            )
            ->heading('Konsultasi AI terbaru')
            ->description('Estimasi dari foto, bukan diagnosis atau hasil laboratorium terkonfirmasi.')
            ->emptyStateIcon('heroicon-o-cpu-chip')
            ->emptyStateHeading('Belum ada konsultasi AI tersimpan')
            ->columns([
                Tables\Columns\TextColumn::make('disease_detected')
                    ->label('Dugaan Penyakit Ikan')->wrapHeader()
                    ->placeholder('Tidak tersedia')->wrap()->lineClamp(3),

                Tables\Columns\TextColumn::make('water_quality_status')
                    ->label('Kualitas Air Kolam')->wrapHeader()
                    ->placeholder('Tidak tersedia')->wrap()->lineClamp(3),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Waktu Konsultasi (WIB)')->wrapHeader()
                    ->width('27%')->wrap()
                    ->dateTime('d M Y, H:i', 'Asia/Jakarta'),
            ])
            ->defaultKeySort(false)
            ->paginated(false);
    }
}