<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ForumResource\Pages\ListForumPosts;
use App\Filament\Support\ModerationActions;
use App\Models\CommunityPost;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ForumResource extends Resource
{
    protected static ?string $model = CommunityPost::class;
    protected static ?string $slug = 'forum';
    protected static ?string $navigationLabel = 'Forum';
    protected static ?string $navigationGroup = 'LAYANAN & OPERASIONAL';
    protected static ?int $navigationSort = 3;
    protected static ?string $modelLabel = 'Postingan Forum';
    protected static ?string $pluralModelLabel = 'Postingan Forum';
    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            TextEntry::make('author_name')->label('Penulis'),
            TextEntry::make('created_at')->label('Waktu unggah')->dateTime(),
            TextEntry::make('content')->label('Isi postingan')->columnSpanFull()
                ->extraAttributes(['class' => 'whitespace-pre-wrap break-words']),
            ModerationActions::attachment('image')->columnSpanFull(),
            ModerationActions::history(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            Tables\Columns\TextColumn::make('content')->label('Ringkasan')->limit(100)->searchable(),
            Tables\Columns\TextColumn::make('author_name')->label('Penulis')->searchable(),
            Tables\Columns\TextColumn::make('created_at')->label('Waktu unggah')->dateTime()->sortable(),
            Tables\Columns\TextColumn::make('moderated_at')->label('Dihapus pada')->dateTime()->sortable()
                ->visible(fn ($livewire): bool => $livewire->activeTab === 'riwayat'),
        ])->actions([
            Tables\Actions\ViewAction::make()->label('Lihat detail'),
            ModerationActions::remove(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListForumPosts::route('/')];
    }
}