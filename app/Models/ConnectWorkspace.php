<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ConnectWorkspace extends Model
{
    protected $fillable = [
        'owner_id',
        'name',
        'slug',
        'source_type',
        'external_project_id',
        'description',
        'status',
        'notify_whatsapp',
        'notify_email',
        'notification_recipients',
    ];

    protected function casts(): array
    {
        return [
            'notification_recipients' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ConnectWorkspace $workspace) {
            if (empty($workspace->slug)) {
                $base = Str::slug($workspace->name) ?: 'workspace';
                $slug = $base;
                $counter = 1;
                while (static::where('slug', $slug)->exists()) {
                    $counter++;
                    $slug = $base.'-'.$counter;
                }
                $workspace->slug = $slug;
            }
        });
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function externalProject(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'external_project_id');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(ConnectContact::class, 'workspace_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ConnectRevision::class, 'workspace_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ConnectTask::class, 'workspace_id');
    }
}
