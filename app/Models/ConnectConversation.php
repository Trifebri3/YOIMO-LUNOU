<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConnectConversation extends Model
{
    protected $fillable = [
        'workspace_id',
        'contact_id',
        'phone',
        'current_step',
        'flow_type',
        'session_data',
        'last_interaction_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'session_data' => 'array',
            'last_interaction_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(ConnectWorkspace::class, 'workspace_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(ConnectContact::class, 'contact_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function resetSession(): void
    {
        $this->update([
            'current_step' => 'idle',
            'flow_type' => null,
            'session_data' => [],
            'expires_at' => null,
            'last_interaction_at' => now(),
        ]);
    }
}
