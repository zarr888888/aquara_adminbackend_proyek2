<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LaporDaruratStatusEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['officer_id', 'status_laporan', 'catatan', 'evidence_id', 'evidence_format', 'changed_at'];

    protected $hidden = ['evidence_id', 'evidence_format', 'officer_id'];

    protected $casts = ['changed_at' => 'datetime'];
}
