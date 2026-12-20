<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    private function visible(int $user): Builder
    {
        $inbox = Notification::query()->where('type', '!=', 'ai')
            ->where(fn ($q) => $q->where('user_id', $user)->orWhereNull('user_id'));
        foreach (['pasar' => 'pasars', 'forum' => 'community_posts'] as $type => $table) {
            $inbox->where(fn ($q) => $q->whereNotNull('notifications.user_id')
                ->orWhere('notifications.type', '!=', $type)
                ->orWhereNotExists(fn ($post) => $post->select('id')->from($table)
                    ->whereColumn("$table.id", 'notifications.reference_id')
                    ->where("$table.user_id", $type === 'forum' ? (string) $user : $user)));
        }

        return $inbox;
    }

    private function receipts(int $user)
    {
        return DB::table('notification_reads')->where('user_id', $user);
    }

    private function unread(int $user): Builder
    {
        return $this->visible($user)->where(fn ($q) => $q
            ->where(fn ($personal) => $personal->whereNotNull('user_id')->where('is_read', false))
            ->orWhere(fn ($legacy) => $legacy->whereNull('user_id')
                ->whereNotIn('id', $this->receipts($user)->select('notification_id'))));
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate(['page' => 'sometimes|integer|min:1|max:1000000']);
        $user = $request->user()->id;
        $query = $this->visible($user)->latest()->orderByDesc('id');
        $meta = [];
        if ($request->has('page')) {
            $page = $query->simplePaginate(30);
            $items = $page->getCollection();
            $meta = ['has_more' => $page->hasMorePages()];
        } else {
            $items = $query->get();
        }
        $read = $this->receipts($user)->whereIntegerInRaw('notification_id',
            $items->whereNull('user_id')->pluck('id')->all())->pluck('notification_id')->flip();
        foreach ($items as $item) {
            if ($item->user_id === null) {
                $item->is_read = $read->has($item->id);
            }
        }

        return $this->reply(['data' => $items, ...$meta, 'unread_count' => $this->unread($user)->count()]);
    }

    public function countUnread(Request $request): JsonResponse
    {
        return $this->reply(['unread_count' => $this->unread($request->user()->id)->count()]);
    }

    public function markAsRead(Request $request, string $id): JsonResponse
    {
        return $this->mark($request->user()->id, $id);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        return $this->mark($request->user()->id);
    }

    private function mark(int $user, ?string $id = null): JsonResponse
    {
        return DB::transaction(function () use ($user, $id) {
            User::query()->lockForUpdate()->findOrFail($user);
            if ($id !== null && ! $this->visible($user)->whereKey($id)->exists()) {
                return $this->reply([], 404);
            }
            $unread = $this->unread($user)->when($id !== null, fn ($q) => $q->whereKey($id));
            (clone $unread)->whereNotNull('user_id')->update(['is_read' => true]);
            $legacy = (clone $unread)->whereNull('user_id')->toBase()
                ->selectRaw('? as user_id, notifications.id', [$user]);
            DB::table('notification_reads')->insertUsing(['user_id', 'notification_id'], $legacy);

            return $this->reply(['unread_count' => $this->unread($user)->count()]);
        }, 3);
    }

    private function reply(array $data, int $status = 200): JsonResponse
    {
        return response()->json(['success' => $status === 200, ...$data], $status)
            ->header('Cache-Control', 'private, no-store');
    }
}