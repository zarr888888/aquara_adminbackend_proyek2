<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RetailOrder extends Model
{
    protected $casts = ['jumlah'=>'decimal:3','harga_satuan'=>'integer','total_harga'=>'integer','confirmed_at'=>'datetime'];

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function pasar(): BelongsTo
    {
        return $this->belongsTo(Pasar::class)->withoutGlobalScope(Pasar::ACTIVE_POSTS_SCOPE);
    }

    public function scopeForParticipant(Builder $query, User $user): Builder
    {
        return $query->where(fn (Builder $order) => $order
            ->where('buyer_id', $user->id)->orWhere('seller_id', $user->id));
    }

    public function scopeForSeller(Builder $query, User $user): Builder
    {
        return $query->where('seller_id', $user->id)->where('buyer_id', '!=', $user->id);
    }
}
