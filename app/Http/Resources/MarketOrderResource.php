<?php

namespace App\Http\Resources;

use App\Models\PreOrder;
use App\Support\MarketPayment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class MarketOrderResource extends JsonResource
{
    private bool $includesReceipt = false;

    public function withReceiptDetails(): self
    {
        $this->includesReceipt = true;

        return $this;
    }

    public function toArray(Request $request): array
    {
        $order = $this->resource;
        $wholesale = $order instanceof PreOrder;
        $buyerId = $wholesale ? $order->user_id : $order->buyer_id;
        $sellerId = $wholesale ? $order->pasar?->user_id : $order->seller_id;
        $viewerId = (int) $request->user()->id;
        $isSeller = $viewerId === (int) $sellerId && $viewerId !== (int) $buyerId;
        $buyer = $isSeller ? ($wholesale ? $order->user : $order->buyer) : null;
        // Google-only and legacy accounts may have placeholders instead of a phone.
        $whatsapp = $buyer?->phone;
        $whatsapp = is_string($whatsapp) && preg_match('/^\+?[0-9]{10,15}$/D', $whatsapp)
            ? $whatsapp : null;

        $receipt = [];
        if ($this->includesReceipt) {
            $product = $order->pasar;
            $seller = $wholesale ? $product?->user : $order->seller;
            // Eceran ownership is the snapshot, not the current listing owner.
            $contact = $product !== null && (int) $product->user_id === (int) $sellerId
                ? $product->nomor_wa : $seller?->phone;
            $receipt = [
                'buyer_name' => ($wholesale ? $order->user : $order->buyer)?->name,
                'seller_name' => $seller?->name,
            ];
            if ($viewerId === (int) $buyerId) {
                $receipt['seller_whatsapp'] = $contact;
            }
        }

        return [
            ...Arr::only($order->attributesToArray(), [
                'id', 'pasar_id', 'status_bayar', 'confirmed_at', 'created_at', 'updated_at',
                ...($wholesale
                    ? ['user_id', 'total_tonase', 'tgl_pengambilan']
                    : ['buyer_id', 'seller_id', 'nama_ikan', 'satuan_jual', 'harga_satuan', 'jumlah', 'total_harga']),
            ]),
            'product_name' => $wholesale ? $order->pasar?->nama_ikan : $order->nama_ikan,
            'viewer_role' => $isSeller ? 'seller' : 'buyer',
            'buyer' => $buyer === null ? null : ['name' => $buyer->name, 'whatsapp' => $whatsapp],
            'can_confirm' => $isSeller && $order->confirmed_at === null,
            'can_mark_paid' => $isSeller && MarketPayment::canMarkPaid($order->status_bayar),
            ...$receipt,
        ];
    }
}
