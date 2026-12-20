<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LaporDarurat extends Model
{
    public const JENIS_SOS_OPTIONS = [
        'Wabah Penyakit' => 'Wabah Penyakit',
        'Pencemaran Limbah' => 'Pencemaran Limbah',
        'Cuaca Ekstrem' => 'Cuaca Ekstrem',
    ];

    public const STATUS_OPTIONS = [
        'Pending' => 'Pending',
        'Diproses' => 'Diproses',
        'Selesai' => 'Selesai',
    ];

    public const ADMIN_ROLES = ['Admin Dinas', 'super_admin'];

    protected $fillable = [
        'user_id', 'jenis_sos', 'deskripsi', 'foto', 'status_laporan', 'admin_id',
        'judul', 'lokasi_manual', 'latitude', 'longitude', 'photo_asset_id', 'photo_asset_format',
    ];

    protected $casts = ['latitude' => 'double', 'longitude' => 'double'];

    protected $hidden = ['photo_asset_id', 'photo_asset_format'];

    protected $appends = ['has_private_photo'];

    public function getHasPrivatePhotoAttribute(): bool
    {
        return $this->photo_asset_id !== null && $this->photo_asset_format !== null;
    }

    protected $attributes = ['status_laporan' => 'Pending'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function statusEvents(): HasMany
    {
        return $this->hasMany(LaporDaruratStatusEvent::class)->orderBy('id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(LaporDaruratReview::class);
    }
}
