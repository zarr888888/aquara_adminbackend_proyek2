<?php

namespace App\Support;

use App\Models\CommunityPost;
use App\Models\Notification;
use App\Models\Pasar;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class PostModeration
{
    public const ROLES = ['Admin Dinas', 'super_admin'];
    public const MAX_REASON_LENGTH = 2000;

    public static function subject(Pasar|CommunityPost $post): string
    {
        return $post instanceof Pasar ? $post->nama_ikan : Str::limit(trim($post->content), 120);
    }

    public function remove(User $staff, Pasar|CommunityPost $post, mixed $reason): bool
    {
        Gate::forUser($staff)->authorize('moderate', $post);
        $data = ['reason' => self::validateReason($reason)];

        return DB::transaction(function () use ($staff, $post, $data): bool {
            $locked = $post->newQuery()->withoutGlobalScope($post::ACTIVE_POSTS_SCOPE)
                ->lockForUpdate()->findOrFail($post->getKey());
            if ($locked->moderated_at !== null) {
                return false;
            }

            $owner = $locked->user()->first();
            if ($owner === null) {
                throw ValidationException::withMessages(['reason' => 'Akun pemilik tidak ditemukan. Pemberitahuan tidak dapat disimpan.']);
            }

            $type = $locked instanceof Pasar ? 'pasar' : 'forum';
            $label = $locked instanceof Pasar ? 'Pasar' : 'Forum';
            $time = now();
            $locked->forceFill([
                'moderated_at' => $time,
                'moderation_reason' => $data['reason'],
                'moderated_by' => $staff->getKey(),
                'moderator_name' => $staff->name,
                'moderated_owner_name' => $owner->name,
            ]);
            if (! $locked->save()) {
                throw new RuntimeException('Moderation could not be saved.');
            }

            // Stop showing the original public announcement/preview in the inbox.
            Notification::whereNull('user_id')->where('type', $type)
                ->where('reference_id', $locked->getKey())->delete();

            $notification = new Notification([
                'user_id' => $owner->getKey(),
                'title' => "Postingan {$label} Anda dihapus",
                'message' => self::subject($locked)."\n\nAlasan penghapusan: ".$data['reason'],
                'type' => 'moderasi_'.$type,
                'reference_id' => null,
                'is_read' => false,
            ]);
            $notification->created_at = $time;
            if (! $notification->save()) {
                throw new RuntimeException('Moderation notification could not be saved.');
            }

            \App\Filament\Support\OperationsAudit::record($staff, $locked, $type, 'moderated', 'Tampil', 'Disembunyikan');

            return true;
        });
    }

    public static function validateReason(mixed $reason): string
    {
        return Validator::make([
            'reason' => is_string($reason) ? Str::trim($reason) : $reason,
        ], ['reason' => ['required', 'string', 'max:'.self::MAX_REASON_LENGTH]], [], [
            'reason' => 'alasan penghapusan',
        ])->validate()['reason'];
    }
}