<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PasarResource\Pages;
use App\Filament\Support\ModerationActions;
use App\Models\Pasar;
use Filament\Forms\Form;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PasarResource extends Resource
{
    protected static ?string $model = Pasar::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';
    protected static ?string $navigationLabel = 'Pasar';
    protected static ?string $modelLabel = 'Penawaran Pasar';
    protected static ?string $pluralModelLabel = 'Penawaran Pasar';
    protected static ?string $navigationGroup = 'LAYANAN & OPERASIONAL';
    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                \Filament\Forms\Components\Select::make('user_id')
                    ->relationship('user', 'name')
                    ->label('Nama penjual')
                    ->searchable()
                    ->required(),
                
                // Kolom Nama Ikan
                \Filament\Forms\Components\TextInput::make('nama_ikan')
                    ->label('Nama Ikan / Barang')
                    ->required()
                    ->maxLength(255),
                
                // Kolom Harga
                \Filament\Forms\Components\TextInput::make('harga')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->prefix('Rp')
                    ->suffix('/ Kg'),

                // Kolom Stok (Fase 1 - Katalog Produk)
                \Filament\Forms\Components\TextInput::make('stok')
                    ->label('Stok')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->suffix('Kg'),

                // Kolom Kategori (Fase 1 - Katalog Produk)
                \Filament\Forms\Components\Select::make('kategori')
                    ->label('Kategori Komoditas')
                    ->options(\App\Models\Pasar::KATEGORI_OPTIONS)
                    ->default('tawar')
                    ->required()
                    ->native(false),

                // Kolom Tipe Penjualan (Fase 1 - Katalog Produk)
                \Filament\Forms\Components\Select::make('tipe_penjualan')
                    ->label('Tipe Penjualan')
                    ->options(\App\Models\Pasar::TIPE_PENJUALAN_OPTIONS)
                    ->default('eceran')
                    ->required()
                    ->native(false),

                // Kolom WA
                \Filament\Forms\Components\TextInput::make('nomor_wa')
                    ->label('Nomor WhatsApp Penjual')
                    ->required()
                    ->tel()
                    ->placeholder('Contoh: 081234567890'),
                
                // Kolom Lokasi
                \Filament\Forms\Components\TextInput::make('lokasi')
                    ->label('Lokasi Tambak')
                    ->required()
                    ->maxLength(255)
                    ->placeholder('Contoh: Desa Singajaya'),
                
                // Kolom Deskripsi
                \Filament\Forms\Components\Textarea::make('deskripsi')
                    ->required()
                    ->columnSpanFull(),
                
                // Kolom Foto
                \App\Support\CloudinaryFileUpload::make('foto')
                    ->image()
                    ->directory('pasar-fotos')
                    ->columnSpanFull(),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            TextEntry::make('nama_ikan')->label('Postingan'),
            TextEntry::make('user.name')->label('Penjual'),
            TextEntry::make('created_at')->label('Waktu unggah')->dateTime(),
            TextEntry::make('harga')->money('idr'),
            TextEntry::make('stok')->suffix(' Kg'),
            TextEntry::make('satuan_jual')->label('Satuan jual'),
            TextEntry::make('kategori'),
            TextEntry::make('tipe_penjualan')->label('Tipe jual'),
            TextEntry::make('nomor_wa')->label('Nomor WhatsApp penjual'),
            TextEntry::make('lokasi'),
            TextEntry::make('latitude'),
            TextEntry::make('longitude'),
            TextEntry::make('deskripsi')->columnSpanFull()->extraAttributes(['class' => 'whitespace-pre-wrap break-words']),
            ModerationActions::attachment('foto')->columnSpanFull(),
            ModerationActions::history(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                \Filament\Tables\Columns\TextColumn::make('user.name')
                    ->label('Penjual')
                    ->searchable()
                    ->sortable(),
                \Filament\Tables\Columns\ImageColumn::make('foto')
                    ->circular(),
                \Filament\Tables\Columns\TextColumn::make('nama_ikan')
                    ->searchable(),
                \Filament\Tables\Columns\TextColumn::make('harga')
                    ->money('idr') 
                    ->sortable(),
                \Filament\Tables\Columns\TextColumn::make('stok')
                    ->label('Stok')
                    ->suffix(' Kg')
                    ->sortable(),
                \Filament\Tables\Columns\TextColumn::make('kategori')
                    ->label('Kategori')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => \App\Models\Pasar::KATEGORI_OPTIONS[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'tawar' => 'info',
                        'laut' => 'primary',
                        'olahan' => 'success',
                        default => 'gray',
                    })
                    ->sortable(),
                \Filament\Tables\Columns\TextColumn::make('tipe_penjualan')
                    ->label('Tipe Jual')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => \App\Models\Pasar::TIPE_PENJUALAN_OPTIONS[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'grosir' => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),
                \Filament\Tables\Columns\TextColumn::make('lokasi')
                    ->searchable(),
                Tables\Columns\TextColumn::make('moderated_at')->label('Dihapus pada')->dateTime()->sortable()
                    ->visible(fn ($livewire): bool => $livewire->activeTab === 'riwayat'),
            ])
            ->filters([
                \Filament\Tables\Filters\SelectFilter::make('kategori')
                    ->label('Kategori')
                    ->options(\App\Models\Pasar::KATEGORI_OPTIONS),
                \Filament\Tables\Filters\SelectFilter::make('tipe_penjualan')
                    ->label('Tipe Penjualan')
                    ->options(\App\Models\Pasar::TIPE_PENJUALAN_OPTIONS),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('Lihat detail'),
                ModerationActions::remove(),
            ]);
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

    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPasars::route('/'),
            'create' => Pages\CreatePasar::route('/create'),
            'edit' => Pages\EditPasar::route('/{record}/edit'),
        ];
    }
}
