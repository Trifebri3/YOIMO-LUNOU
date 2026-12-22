<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserLinkedinPost extends Model
{
    public const CATEGORIES = [
        'Update Project',
        'Achievement / Milestone',
        'Event & Kolaborasi',
        'Insight & Edukasi',
        'Behind The Scene',
        'Lainnya',
    ];

    protected $fillable = [
        'user_id',
        'project_id',
        'project_task_id',
        'mode',
        'category',
        'raw_input',
        'content',
        'share_url',
        'media_path',
        'visibility',
        'status',
        'scheduled_at',
        'external_post_id',
        'error_message',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(ProjectTask::class, 'project_task_id');
    }
}
