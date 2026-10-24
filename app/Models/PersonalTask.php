<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersonalTask extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'personal_agenda_id',
        'title',
        'description',
        'status',
        'priority',
        'due_date',
        'due_time',
        'completed_at',
    ];

    protected $casts = [
        'due_date' => 'date',
        'completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function agenda(): BelongsTo
    {
        return $this->belongsTo(PersonalAgenda::class, 'personal_agenda_id');
    }
}
