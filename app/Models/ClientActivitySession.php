<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClientActivitySession extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'session_title',
        'activity_type',
        'session_date',
        'summary',
        'status',
        'findings',
        'todos',
        'action_plans',
        'approval_requests',
        'client_tasks',
        'client_notes',
        'created_by',
    ];

    protected $casts = [
        'session_date' => 'date',
        'findings' => 'array',
        'todos' => 'array',
        'action_plans' => 'array',
        'approval_requests' => 'array',
        'client_tasks' => 'array',
        'client_notes' => 'array',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
