<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersonalExpense extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'personal_trip_id',
        'personal_agenda_id',
        'title',
        'category',
        'amount',
        'coverage_type',
        'expense_date',
        'receipt_attachment',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'expense_date' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(PersonalTrip::class, 'personal_trip_id');
    }

    public function agenda(): BelongsTo
    {
        return $this->belongsTo(PersonalAgenda::class, 'personal_agenda_id');
    }
}
