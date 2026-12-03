<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatReadState extends Model
{
    protected $fillable = [
        'user_id',
        'room_type',
        'room_id',
        'last_read_message_id',
        'last_read_at',
    ];

    protected $casts = [
        'last_read_message_id' => 'integer',
        'last_read_at' => 'datetime',
    ];
}
