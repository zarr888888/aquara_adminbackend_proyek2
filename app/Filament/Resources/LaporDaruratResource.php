<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LaporDaruratResource\Pages;
use App\Filament\Support\PanelAdminRole;
use App\Models\LaporDarurat;
use App\Models\LaporDaruratStatusEvent;
use App\Support\SosFollowUp;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class LaporDaruratResource extends Resource
{
    protected static ?string $model = LaporDarurat::class;

    protected static ?string $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static ?string $navigationLabel = 'SOS Bahari';
    protected static ?string $navigationGroup = 'LAYANAN & OPERASIONAL';
    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'Laporan Darurat';

    protected static ?string $pluralModelLabel = 'Laporan Darurat';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('status_laporan')
                ->label('Status Laporan')->options(array_replace(LaporDarurat::STATUS_OPTIONS, ['Pending' => 'Menunggu']))->required(),
            Forms\Components\Placeholder::make('admin_role_label')
                ->label('Admin Penanggung Jawab')
                ->content(fn (): string => PanelAdminRole::label()),
            Forms\Components\Textarea::make('catatan')->label('Catatan untuk pelapor')->maxLength(2000),
            Forms\Components\FileUpload::make('bukti')->label('Foto tindak lanjut (opsional)')
                ->image()->acceptedFileTypes(['image/jpeg', 'image/png'])->maxSize(2048)
                ->previewable(false)->storeFiles(false),
        ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\TextEntry::make('user.name')->label('Pelapor'),
            Infolists\Components\TextEntry::make('jenis_sos')->label('Jenis SOS'),
            Infolists\Components\TextEntry::make('judul')->label('Judul Laporan')->visible(fn (LaporDarurat $record): bool => filled($record->judul)),
            Infolists\Components\TextEntry::make('lokasi_manual')->label('Lokasi Kejadian')->visible(fn (LaporDarurat $record): bool => filled($record->lokasi_manual)),
            Infolists\Components\TextEntry::make('koordinat')->label('Koordinat GPS')
                ->visible(fn (LaporDarurat $record): bool => $record->latitude !== null && $record->longitude !== null)
                ->getStateUsing(fn (LaporDarurat $record): string => "$record->latitude, $record->longitude"),
            Infolists\Components\TextEntry::make('deskripsi')->columnSpanFull(),
            Infolists\Components\ImageEntry::make('foto')->label('Foto Bukti')
                ->getStateUsing(fn (LaporDarurat $record): ?string => $record->has_private_photo ? route('admin.sos.photo', ['id' => $record->id]) : $record->foto)
                ->height(320)->columnSpanFull(),
            Infolists\Components\TextEntry::make('status_laporan')->label('Status Laporan')
                ->badge()->color(fn (string $state): string => self::statusColor($state)),
            Infolists\Components\TextEntry::make('admin.name')->label('Penanggung Jawab')->placeholder('Belum ditugaskan'),
            Infolists\Components\TextEntry::make('created_at')->label('Dilaporkan')->dateTime('d M Y H:i'),
            Infolists\Components\RepeatableEntry::make('statusEvents')->label('Riwayat perubahan status')
                ->schema([
                    Infolists\Components\TextEntry::make('status_laporan')->label('Status'),
                    Infolists\Components\TextEntry::make('changed_at')->label('Waktu perubahan')->dateTime('d M Y H:i'),
                    Infolists\Components\TextEntry::make('catatan')->label('Catatan untuk pelapor')->placeholder('Tidak ada catatan'),
                    Infolists\Components\ImageEntry::make('bukti')->label('Foto tindak lanjut')
                        ->getStateUsing(fn (LaporDaruratStatusEvent $record): ?string => $record->evidence_id
                            ? route('admin.sos.evidence', ['id' => $record->lapor_darurat_id, 'event' => $record->id]) : null),
                ])->columnSpanFull(),
            Infolists\Components\Section::make('Ulasan Laporan')
                ->schema([
                    Infolists\Components\TextEntry::make('review.rating')
                        ->hiddenLabel()
                        ->formatStateUsing(fn (int $state): string => "$state dari 5 bintang")
                        ->placeholder('Belum ada ulasan dari pelapor.'),
                    Infolists\Components\TextEntry::make('review.komentar')
                        ->label('Komentar')
                        ->visible(fn (LaporDarurat $record): bool => filled($record->review?->komentar)),
                ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            Tables\Columns\TextColumn::make('user.name')->label('Pelapor')->searchable(),
            Tables\Columns\TextColumn::make('jenis_sos')->label('Jenis SOS')->searchable(),
            Tables\Columns\TextColumn::make('judul')->label('Judul Laporan')->searchable()->limit(40),
            Tables\Columns\ImageColumn::make('foto')->label('Foto Bukti'),
            Tables\Columns\TextColumn::make('status_laporan')->label('Status')->badge()
                ->formatStateUsing(fn (string $state): string => $state === 'Pending' ? 'Menunggu' : $state)
                ->color(fn (string $state): string => self::statusColor($state))->sortable(),
            Tables\Columns\TextColumn::make('admin.name')->label('Penanggung Jawab')->placeholder('Belum ditugaskan'),
            Tables\Columns\TextColumn::make('created_at')->label('Dilaporkan')->dateTime('d M Y H:i')->sortable(),
        ])->filters([
            Tables\Filters\SelectFilter::make('status_laporan')->label('Status')->options(array_replace(LaporDarurat::STATUS_OPTIONS, ['Pending' => 'Menunggu'])),
            Tables\Filters\SelectFilter::make('jenis_sos')->label('Jenis SOS')->options(LaporDarurat::JENIS_SOS_OPTIONS),
        ])->actions([
            Tables\Actions\ViewAction::make()->label('Lihat detail'),
            Tables\Actions\EditAction::make()->label('Perbarui status')
                ->using(fn (LaporDarurat $record, array $data): LaporDarurat => app(SosFollowUp::class)
                    ->update($record, Filament::auth()->user(), $data)),
        ]);
    }

    public static function statusColor(string $status): string
    {
        return match ($status) {
            'Pending' => 'warning',
            'Diproses' => 'info',
            'Selesai' => 'success',
            default => 'gray',
        };
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListLaporDarurats::route('/')];
    }
}
