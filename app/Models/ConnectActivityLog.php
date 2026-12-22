<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConnectActivityLog extends Model
{
    protected $fillable = [
        'workspace_id',
        'actor_id',
        'actor_name',
        'action',
        'entity_type',
        'entity_id',
        'description',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(ConnectWorkspace::class, 'workspace_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public static function record(
        string $action,
        string $description,
        ?int $workspaceId = null,
        ?string $entityType = null,
        ?int $entityId = null,
        ?User $actor = null,
        array $metadata = []
    ): self {
        return static::create([
            'workspace_id' => $workspaceId,
            'actor_id' => $actor?->id,
            'actor_name' => $actor?->name ?? 'System / Bot',
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'description' => $description,
            'metadata' => $metadata,
        ]);
    }
}
