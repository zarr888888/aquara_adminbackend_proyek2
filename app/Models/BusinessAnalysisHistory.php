<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessAnalysisHistory extends Model
{
    protected $fillable = ['user_id', 'request_id', 'calculated_at', 'snapshot'];

    protected $casts = ['calculated_at' => 'immutable_datetime', 'snapshot' => 'array'];
}
