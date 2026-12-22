<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConnectTemplate extends Model
{
    public const EVENT_TYPES = [
        'new_submission_admin' => 'Notifikasi Laporan Baru (Admin/PIC)',
        'submission_confirmed' => 'Konfirmasi Laporan Diterima (Pelapor)',
        'status_reviewed' => 'Status: Reviewed',
        'status_in_progress' => 'Status: In Progress',
        'status_revision_requested' => 'Status: Revision Requested',
        'status_completed' => 'Status: Completed',
        'status_rejected' => 'Status: Rejected',
        'reminder_deadline' => 'Reminder Deadline Mendekat / Hari Ini',
        'reminder_stale' => 'Reminder Revisi / Task Tertunda',
    ];

    protected $fillable = [
        'workspace_id',
        'event_type',
        'name',
        'channel',
        'subject',
        'body',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(ConnectWorkspace::class, 'workspace_id');
    }

    /**
     * Render template placeholders such as {{name}}, {{project}}, {{status}}, etc.
     *
     * @param  array<string, string|int|null>  $variables
     */
    public function render(array $variables): string
    {
        $text = $this->body;

        foreach ($variables as $key => $value) {
            $text = str_replace('{{'.$key.'}}', (string) ($value ?? '-'), $text);
        }

        return $text;
    }

    /**
     * @param  array<string, string|int|null>  $variables
     */
    public function renderSubject(array $variables): string
    {
        $text = $this->subject ?: $this->name;

        foreach ($variables as $key => $value) {
            $text = str_replace('{{'.$key.'}}', (string) ($value ?? '-'), $text);
        }

        return $text;
    }
}
