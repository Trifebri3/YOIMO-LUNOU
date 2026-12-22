<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConnectReminder extends Model
{
    protected $fillable = [
        'workspace_id',
        'revision_id',
        'task_id',
        'reminder_type',
        'channel',
        'recipient',
        'scheduled_at',
        'sent_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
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

    public function task(): BelongsTo
    {
        return $this->belongsTo(ConnectTask::class, 'task_id');
    }
}
