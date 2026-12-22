<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConnectUpdate extends Model
{
    protected $fillable = [
        'revision_id',
        'old_status',
        'new_status',
        'notes',
        'updated_by',
        'updated_by_name',
        'notify_sender',
    ];

    protected function casts(): array
    {
        return [
            'notify_sender' => 'boolean',
        ];
    }

    public function revision(): BelongsTo
    {
        return $this->belongsTo(ConnectRevision::class, 'revision_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
