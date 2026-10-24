<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PersonalAgenda extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'title',
        'category',
        'start_date',
        'end_date',
        'start_time',
        'end_time',
        'duration_minutes',
        'location_type',
        'location_name',
        'location_address',
        'meeting_link',
        'status',
        'description',
        'attendees',
        'prep_notes',
        'qa_notes',
        'outcome_notes',
        'estimated_cost',
        'actual_cost',
        'attachments',
        'is_recurring',
        'recurrence_pattern',
        'color_tag',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'attendees' => 'array',
        'attachments' => 'array',
        'is_recurring' => 'boolean',
        'estimated_cost' => 'decimal:2',
        'actual_cost' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(PersonalReminder::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(PersonalNote::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(PersonalTask::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(PersonalExpense::class);
    }

    /**
     * Scope agenda untuk hari ini
     */
    public function scopeToday($query)
    {
        return $query->whereDate('start_date', now()->toDateString());
    }

    /**
     * Scope agenda mendatang
     */
    public function scopeUpcoming($query)
    {
        return $query->whereDate('start_date', '>=', now()->toDateString())
            ->orderBy('start_date', 'asc')
            ->orderBy('start_time', 'asc');
    }
}
