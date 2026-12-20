<?php

namespace App\Filament\Resources;

use App\Models\TpiVerification;
use Filament\Forms\Components\{Select, Textarea, TextInput, Toggle};
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TpiVerificationResource extends Resource
{
    protected static ?string $model = TpiVerification::class;
    protected static ?string $navigationLabel = 'Verifikasi Koordinat TPI';
    protected static ?string $modelLabel = 'Verifikasi Koordinat TPI';
    protected static ?string $pluralModelLabel = 'Verifikasi Koordinat TPI';
    protected static ?string $navigationGroup = 'LAYANAN & OPERASIONAL';
    protected static ?string $navigationIcon = 'heroicon-o-map-pin';
    protected static ?int $navigationSort = 7;
    public static function canViewAny(): bool { return auth()->user()?->hasAnyRole(['Admin Dinas','super_admin']) ?? false; }
    public static function canCreate(): bool { return static::canViewAny(); }
    public static function form(Form $form): Form {
        return $form->schema([
            Select::make('facility')->label('Fasilitas')->options(TpiVerification::FACILITIES)->required(),
            Toggle::make('published')->label('Identitas dan titik fasilitas sudah diverifikasi; terbitkan pin')->live(),
            TextInput::make('lat')->label('Lintang')->numeric()->minValue(-90)->maxValue(90)->visible(fn ($get) => $get('published'))->required(),
            TextInput::make('lng')->label('Bujur')->numeric()->minValue(-180)->maxValue(180)->visible(fn ($get) => $get('published'))->required(),
            TextInput::make('source_url')->label('Halaman bukti resmi KKP atau Pemkab Indramayu')->url()->visible(fn ($get) => $get('published'))->required(),
            Textarea::make('evidence')->label('Bukti kecocokan identitas dan titik, atau alasan pencabutan')->minLength(12)->maxLength(2000)->required(),
        ]);
    }
    public static function table(Table $table): Table {
        return $table->defaultSort('id', 'desc')->heading('Riwayat keputusan koordinat')->columns([
            TextColumn::make('facility')->label('Fasilitas')->formatStateUsing(fn ($state) => TpiVerification::FACILITIES[$state] ?? $state),
            TextColumn::make('published')->label('Keputusan')->badge()->formatStateUsing(fn ($state) => $state ? 'Pin terbit' : 'Pin dicabut')->color(fn ($state) => $state ? 'success' : 'gray'),
            TextColumn::make('verified_by')->label('ID Petugas'), TextColumn::make('evidence')->label('Bukti / alasan')->wrap(),
            TextColumn::make('created_at')->label('Dicatat (WIB)')->dateTime('d/m/Y H:i', 'Asia/Jakarta'),
        ]);
    }
    public static function getPages(): array { return ['index'=>TpiVerificationResource\Pages\ManageVerifications::route('/')]; }
}