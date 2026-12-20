<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PostResource\Pages;
use App\Filament\Resources\PostResource\RelationManagers;
use App\Filament\Support\PanelAdminRole;
use App\Models\Post;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static ?string $navigationIcon = 'heroicon-o-newspaper';
    protected static ?string $modelLabel = 'Berita & Informasi';
    protected static ?string $pluralModelLabel = 'Berita & Informasi';
    protected static ?string $navigationGroup = 'LAYANAN & OPERASIONAL';
    protected static ?int $navigationSort = 6;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')->label('Judul')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Textarea::make('content')->label('Isi berita')
                    ->required()
                    ->columnSpanFull(),
                \App\Support\CloudinaryFileUpload::make('image')->label('Foto berita')
                    ->image(),
                Forms\Components\TextInput::make('category')->label('Kategori')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Placeholder::make('author_label')
                    ->label('Penulis')
                    ->content(fn (?Post $record): string => $record ? $record->author : PanelAdminRole::label()),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')->label('Judul')
                    ->searchable(),
                Tables\Columns\ImageColumn::make('image')->label('Foto'),
                Tables\Columns\TextColumn::make('category')->label('Kategori')
                    ->searchable(),
                Tables\Columns\TextColumn::make('author')->label('Penulis')
                    ->searchable(),
                Tables\Columns\TextColumn::make('created_at')->label('Dibuat')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')->label('Diperbarui')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()->databaseTransaction(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPosts::route('/'),
            'create' => Pages\CreatePost::route('/create'),
            'edit' => Pages\EditPost::route('/{record}/edit'),
        ];
    }
}
