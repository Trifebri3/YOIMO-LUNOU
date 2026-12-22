<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserLinkedinAccount extends Model
{
    protected $fillable = [
        'user_id',
        'linkedin_name',
        'linkedin_profile_url',
        'author_urn',
        'access_token',
        'client_id',
        'client_secret',
        'default_visibility',
        'is_connected',
        'connected_at',
    ];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'client_secret' => 'encrypted',
            'is_connected' => 'boolean',
            'connected_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isReadyForDirectPost(): bool
    {
        return $this->is_connected && ! empty($this->access_token) && ! empty($this->author_urn);
    }
}
