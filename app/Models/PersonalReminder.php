<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersonalReminder extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'personal_agenda_id',
        'title',
        'description',
        'type',
        'remind_at',
        'offset_minutes',
        'is_completed',
        'completed_at',
        'is_snoozed',
        'snoozed_until',
        'priority',
        'action_url',
    ];

    protected $casts = [
        'remind_at' => 'datetime',
        'completed_at' => 'datetime',
        'snoozed_until' => 'datetime',
        'is_completed' => 'boolean',
        'is_snoozed' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function agenda(): BelongsTo
    {
        return $this->belongsTo(PersonalAgenda::class, 'personal_agenda_id');
    }

    public function scopePending($query)
    {
        return $query->where('is_completed', false);
    }

    public function scopeDueSoon($query)
    {
        return $query->where('is_completed', false)
            ->where('remind_at', '<=', now()->addDays(2))
            ->orderBy('remind_at', 'asc');
    }
}
