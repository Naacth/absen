<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappLog extends Model
{
    protected $fillable = [
        'recipient_phone',
        'event_type',
        'message',
        'status',
        'response_json',
    ];

    protected function casts(): array
    {
        return [
            'response_json' => 'array',
        ];
    }
}
