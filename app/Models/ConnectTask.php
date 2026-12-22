<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConnectTask extends Model
{
    public const STATUSES = [
        'To Do',
        'In Progress',
        'Blocked',
        'Completed',
        'Cancelled',
    ];

    protected $fillable = [
        'workspace_id',
        'revision_id',
        'assigned_to',
        'assignee_name',
        'title',
        'description',
        'status',
        'priority',
        'deadline',
        'last_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'date',
            'last_updated_at' => 'datetime',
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

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
