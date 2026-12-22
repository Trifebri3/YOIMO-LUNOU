<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ConnectContact extends Model
{
    protected $fillable = [
        'workspace_id',
        'user_id',
        'name',
        'phone',
        'email',
        'role_label',
        'is_active',
        'prefer_whatsapp',
        'prefer_email',
        'quiet_hours_start',
        'quiet_hours_end',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'prefer_whatsapp' => 'boolean',
            'prefer_email' => 'boolean',
        ];
    }

    public static function normalizePhone(?string $phone): string
    {
        if (empty($phone)) {
            return '';
        }

        $clean = preg_replace('/[^0-9]/', '', $phone);
        if (str_starts_with($clean, '0')) {
            return '62'.substr($clean, 1);
        }
        if (str_starts_with($clean, '8')) {
            return '62'.$clean;
        }

        return $clean;
    }

    public function setPhoneAttribute(?string $value): void
    {
        $this->attributes['phone'] = self::normalizePhone($value);
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(ConnectWorkspace::class, 'workspace_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ConnectRevision::class, 'contact_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ConnectMessage::class, 'contact_id');
    }
}
