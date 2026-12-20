<?php

namespace App\Support;

use App\Models\CommunityPost;
use App\Models\Notification;
use App\Models\Pasar;
use App\Models\PreOrder;
use App\Models\RetailOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class InboxNotifications
{
    public static function publication(Pasar|CommunityPost $post): void
    {
        $isMarket = $post instanceof Pasar;
        $type = $isMarket ? 'pasar' : 'forum';
        $price = $isMarket ? number_format($post->harga, 0, ',', '.') : null;
        $row = self::event($type, $post->id, 'published',
            $isMarket ? 'Info Pasar SAMUDERA Terbaru!' : 'Diskusi Baru di Forum SAMUDERA',
            $isMarket ? "Produk baru: {$post->nama_ikan} (Rp {$price})."
                : $post->author_name.': '.Str::limit($post->content, 120));

        // The existing detail endpoints allow all signed-in accounts to view active content.
        User::query()->where('id', '!=', $post->user_id)->select('id')
            ->chunkById(500, function ($recipients) use ($row) {
                Notification::query()->upsert($recipients->map(fn ($user) => [
                    ...$row, 'user_id' => $user->id,
                ])->all(), ['user_id', 'event_key'], ['event_key']);
            });
    }

    private static function event(string $type, int $id, string $event, string $title, string $message): array
    {
        return ['type' => $type, 'reference_id' => $id, 'event_key' => "$type:$id:$event", 'title' => $title, 'message' => $message, 'is_read' => false];
    }

    public static function send(int $user, string $type, int $id, string $event, string $title, string $message): void
    {
        $row = self::event($type, $id, $event, $title, $message);
        Notification::query()->firstOrCreate(['user_id' => $user, 'event_key' => $row['event_key']], $row);
    }

    public static function order(PreOrder|RetailOrder $order, int $recipient, string $event, string $message): void
    {
        $retail = $order instanceof RetailOrder;
        $label = $retail ? 'Pesanan Eceran' : 'Pesanan Grosir';
        self::send($recipient, $retail ? 'pesanan_eceran' : 'pesanan_grosir', $order->id, $event,
            $event === 'placed' ? "$label Masuk" : $label, "$label #{$order->id}: $message");
    }

    public static function buyer(PreOrder|RetailOrder $order): int
    {
        return $order instanceof RetailOrder ? $order->buyer_id : $order->user_id;
    }

    public static function confirmOrder(Builder $sellerOrder): Model
    {
        return DB::transaction(function () use ($sellerOrder) {
            $changed = (clone $sellerOrder)->whereNull('confirmed_at')->update(['confirmed_at' => now()]);
            $order = $sellerOrder->firstOrFail();
            if ($changed) {
                self::order($order, self::buyer($order), 'confirmed', 'Penjual mengonfirmasi pesanan Anda.');
            }

            return $order;
        });
    }
}