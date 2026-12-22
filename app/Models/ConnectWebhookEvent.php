<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConnectWebhookEvent extends Model
{
    protected $fillable = [
        'provider',
        'provider_message_id',
        'sender',
        'payload',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }
}
