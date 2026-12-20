<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LaporDaruratReview extends Model
{
    protected $fillable = ['rating', 'komentar'];

    protected $casts = ['rating' => 'integer'];
}
