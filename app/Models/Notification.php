<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasFactory;

    protected $hidden = ['event_key'];

    protected $casts = ['is_read' => 'boolean', 'reference_id' => 'integer'];

    protected $fillable = [
        'user_id',
        'title',
        'message',
        'type',
        'reference_id',
        'is_read',
        'event_key',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}