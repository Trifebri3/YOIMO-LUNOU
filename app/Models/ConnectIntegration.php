<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConnectIntegration extends Model
{
    protected $fillable = [
        'provider',
        'device_name',
        'device_number',
        'api_token',
        'webhook_secret',
        'bot_trigger',
        'default_admin_whatsapp',
        'default_admin_email',
        'is_active',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'settings' => 'array',
        ];
    }

    public static function fonnte(): self
    {
        return static::firstOrCreate(
            ['provider' => 'fonnte'],
            [
                'device_name' => 'UJI COBA',
                'device_number' => config('services.fonnte.default_target') ?: '6285862319524',
                'api_token' => config('services.fonnte.token') ?: '',
                'bot_trigger' => '/digiservice',
                'default_admin_whatsapp' => config('services.fonnte.default_target') ?: '6285862319524',
                'default_admin_email' => config('mail.from.address') ?: '',
                'is_active' => true,
            ]
        );
    }
}
