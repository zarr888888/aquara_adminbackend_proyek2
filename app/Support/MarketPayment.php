<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

final class MarketPayment
{
    public const PAID = 'Lunas';

    private const UNPAID = ['Belum Bayar', 'DP'];

    public static function canMarkPaid(string $status): bool
    {
        return in_array($status, self::UNPAID, true);
    }

    /**
     * The query must already be restricted to this order and its seller.
     *
     * @template TOrder of Model
     * @param  Builder<TOrder>  $sellerOrder
     * @return TOrder
     */
    public static function markPaid(Builder $sellerOrder): Model
    {
        // Atomic and idempotent: a duplicate request does not update the row again.
        return DB::transaction(function () use ($sellerOrder) {
            $changed = (clone $sellerOrder)->whereIn('status_bayar', self::UNPAID)
                ->update(['status_bayar' => self::PAID]);
            $order = $sellerOrder->firstOrFail();
            abort_unless($order->status_bayar === self::PAID, 409, 'Status pembayaran tidak dapat diubah.');
            if ($changed) {
                InboxNotifications::order($order, InboxNotifications::buyer($order), 'paid', 'Penjual menandai pembayaran Lunas.');
            }

            return $order;
        });
    }
}
