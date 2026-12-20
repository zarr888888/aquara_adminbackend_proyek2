<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AiConsultationResource\Pages\ListAiConsultations;
use App\Filament\Support\PanelAdminRole;
use App\Models\AiConsultation;
use App\Support\AiConsultationModeration;
use App\Support\CloudinaryFileUpload;
use App\Support\PostModeration;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AiConsultationResource extends Resource
{
    protected static ?string $model = AiConsultation::class;

    protected static ?string $navigationIcon = 'heroicon-o-cpu-chip';

    protected static ?string $modelLabel = 'Konsultasi AI';

    protected static ?string $pluralModelLabel = 'Konsultasi AI';

    protected static ?string $navigationGroup = 'LAYANAN & OPERASIONAL';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                CloudinaryFileUpload::make('image_path')
                    ->label('Foto Tambak/Ikan')
                    ->image()
                    ->directory('consultations')
                    ->columnSpanFull(),
                Forms\Components\Textarea::make('disease_detected')
                    ->label('Dugaan dari AI')
                    ->rows(3),
                Forms\Components\Textarea::make('water_quality_status')
                    ->label('Kondisi Kualitas Air')
                    ->rows(3),
                Forms\Components\Textarea::make('solution')
                    ->label('Solusi yang Diberikan AI')
                    ->rows(5)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image_path')
                    ->label('Foto')
                    ->circular(),
                Tables\Columns\TextColumn::make('disease_detected')
                    ->label('Dugaan dari AI')
                    ->searchable()
                    ->limit(30), // Dibatasi 30 huruf biar tabel gak kepanjangan
                Tables\Columns\TextColumn::make('water_quality_status')
                    ->label('Kualitas Air')
                    ->searchable()
                    ->limit(30),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tanggal Laporan')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('delete')->label('Hapus')->color('danger')->icon('heroicon-o-trash')
                    ->visible(fn (AiConsultation $record): bool => PanelAdminRole::allows() && static::canDelete($record))
                    ->requiresConfirmation()->modalHeading('Hapus Konsultasi AI')
                    ->modalDescription(fn (AiConsultation $record): string => '#'.$record->id.' · '.($record->created_at?->format('d/m/Y H:i') ?? 'Tanggal tidak tersedia'))
                    ->modalCancelActionLabel('Batal')->modalSubmitActionLabel('Hapus')
                    ->form([
                        Forms\Components\Textarea::make('reason')->label('Alasan Penghapusan')->required()->rows(4)
                            ->mutateStateForValidationUsing(fn ($state) => is_string($state) ? Str::trim($state) : $state)
                            ->maxLength(PostModeration::MAX_REASON_LENGTH)
                            ->helperText('Alasan akan dibaca pemilik di Pemberitahuan. Jangan sertakan data pribadi atau catatan internal.'),
                    ])
                    ->action(function (AiConsultation $record, array $data): void {
                        abort_unless(PanelAdminRole::allows() && static::canDelete($record), 403);
                        $removed = app(AiConsultationModeration::class)->remove(Filament::auth()->user(), $record, $data['reason'] ?? null);
                        Notification::make()->success()
                            ->title($removed ? 'Konsultasi dihapus.' : 'Konsultasi sudah tidak tersedia.')->send();
                    }),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAiConsultations::route('/'),
        ];
    }
}
