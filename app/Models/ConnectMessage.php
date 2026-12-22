<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConnectMessage extends Model
{
    protected $fillable = [
        'workspace_id',
        'revision_id',
        'contact_id',
        'direction',
        'channel',
        'recipient',
        'subject',
        'content',
        'provider_id',
        'delivery_status',
        'error_message',
        'retry_count',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(ConnectWorkspace::class, 'workspace_id');
    }

    public function revision(): BelongsTo
    {
        return $this->belongsTo(ConnectRevision::class, 'revision_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(ConnectContact::class, 'contact_id');
    }
}
