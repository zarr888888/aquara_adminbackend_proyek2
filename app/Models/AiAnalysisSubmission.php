<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiAnalysisSubmission extends Model
{
    protected $fillable = ['user_id', 'request_id', 'image_hash', 'image_payload', 'status', 'consultation_id'];

    protected $hidden = ['image_hash', 'image_payload', 'user_id'];

    protected $casts = ['image_payload' => 'encrypted'];
}