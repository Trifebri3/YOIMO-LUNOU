<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConnectFeatureAccess extends Model
{
    public const ROLES = [
        'feature_admin' => 'Feature Admin',
        'project_officer' => 'Project Officer',
        'team_member' => 'Team Member',
        'viewer' => 'Viewer',
    ];

    protected $fillable = [
        'user_id',
        'is_enabled',
        'role',
        'notify_whatsapp',
        'notify_email',
        'can_create_reports',
        'can_update_status',
        'can_manage_contacts',
        'can_view_reports',
        'granted_by',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'can_create_reports' => 'boolean',
            'can_update_status' => 'boolean',
            'can_manage_contacts' => 'boolean',
            'can_view_reports' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function granter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    public function isFeatureAdmin(): bool
    {
        return $this->is_enabled && $this->role === 'feature_admin';
    }
}
