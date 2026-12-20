<?php

namespace App\Filament\Support;

use App\Models\CommunityPost;
use App\Models\Pasar;
use App\Support\CloudinaryUrl;
use App\Support\PostModeration;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Tables\Actions\Action;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

final class ModerationActions
{
    public static function remove(): Action
    {
        return Action::make('delete')->label('Hapus')->color('danger')->icon('heroicon-m-trash')
            ->visible(fn (Pasar|CommunityPost $record): bool => $record->moderated_at === null)
            ->authorize(fn (Pasar|CommunityPost $record): bool => Gate::allows('moderate', $record))
            ->requiresConfirmation()
            ->modalHeading(fn (Pasar|CommunityPost $record): string => 'Hapus postingan: '.PostModeration::subject($record))
            ->modalDescription('Postingan disembunyikan dari aplikasi dan disimpan di Riwayat Moderasi. Pemilik akan menerima alasan di Notifikasi.')
            ->modalSubmitActionLabel('Hapus')
            ->form([
                Textarea::make('reason')->label('Alasan penghapusan')->required()
                    ->mutateStateForValidationUsing(fn ($state) => is_string($state) ? Str::trim($state) : $state)
                    ->maxLength(PostModeration::MAX_REASON_LENGTH)->rows(4)
                    ->helperText('Jelaskan dengan bahasa yang mudah dipahami pemilik: apa masalahnya dan, bila ada, apa yang perlu diperbaiki. Jangan sertakan data pribadi atau catatan internal.'),
            ])
            ->action(function (Pasar|CommunityPost $record, array $data): void {
                $removed = app(PostModeration::class)->remove(Filament::auth()->user(), $record, $data['reason'] ?? null);
                Notification::make()->success()->title($removed
                    ? 'Postingan dihapus dan pemberitahuan disimpan.'
                    : 'Postingan sudah dimoderasi.')->send();
            });
    }

    public static function history(): Section
    {
        return Section::make('Riwayat Moderasi')
            ->visible(fn (Pasar|CommunityPost $record): bool => $record->moderated_at !== null)
            ->schema([
                TextEntry::make('moderated_owner_name')->label('Pemilik'),
                TextEntry::make('moderation_reason')->label('Alasan penghapusan')->columnSpanFull()
                    ->extraAttributes(['class' => 'whitespace-pre-wrap break-words']),
                TextEntry::make('moderator_name')->label('Petugas yang menghapus'),
                TextEntry::make('moderated_at')->label('Waktu penghapusan')->dateTime(),
            ])->columns(2);
    }

    public static function attachment(string $field): ImageEntry
    {
        return ImageEntry::make($field)->label('Lampiran')->height(240)
            ->getStateUsing(function (Pasar|CommunityPost $record) use ($field): ?string {
                $path = $record->{$field};
                if (CloudinaryUrl::isCloudinaryUrl($path)) {
                    return $path;
                }

                return $path && preg_match('#\A[a-zA-Z0-9_/-]+\.[a-zA-Z0-9]+\z#', $path)
                    ? asset('storage/'.ltrim($path, '/')) : null;
            });
    }
}