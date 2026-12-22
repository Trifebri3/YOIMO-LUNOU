<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ConnectRevision extends Model
{
    public const STATUSES = [
        'Pending Review',
        'Reviewed',
        'Revision Requested',
        'In Progress',
        'Completed',
        'Rejected',
    ];

    public const PRIORITIES = [
        'Low',
        'Medium',
        'High',
        'Urgent',
    ];

    public const TYPES = [
        'consultation' => 'Konsultasi Langsung',
        'revision' => 'Perbaikan / Revisi',
        'complaint' => 'Aduan / Kendala',
        'other' => 'Lainnya',
    ];

    protected $fillable = [
        'ticket_code',
        'workspace_id',
        'contact_id',
        'created_by',
        'sender_name',
        'sender_phone',
        'sender_email',
        'project_name',
        'type',
        'work_section',
        'description',
        'priority',
        'status',
        'deadline',
        'consultation_schedule',
        'consultation_format',
        'source',
        'reviewed_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'date',
            'reviewed_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ConnectRevision $revision) {
            if (empty($revision->ticket_code)) {
                $prefix = 'YC-'.now()->format('Ymd').'-';
                $random = strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
                $code = $prefix.$random;
                while (static::where('ticket_code', $code)->exists()) {
                    $random = strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
                    $code = $prefix.$random;
                }
                $revision->ticket_code = $code;
            }
        });
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(ConnectWorkspace::class, 'workspace_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(ConnectContact::class, 'contact_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ConnectTask::class, 'revision_id');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(ConnectUpdate::class, 'revision_id')->latest();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ConnectMessage::class, 'revision_id')->latest();
    }
}
