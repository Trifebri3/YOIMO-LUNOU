<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'company_profile_id',
        'name',
        'slug',
        'email',
        'password',
        'role',
        'avatar',
        'phone',
        'position',
        'bio',
        'last_seen_at',
    ];

    protected static function booted(): void
    {
        static::saving(function (User $user) {
            if (empty($user->slug) && ! empty($user->name)) {
                $baseSlug = Str::slug($user->name) ?: 'user-'.($user->id ?? uniqid());
                $slug = $baseSlug;
                $counter = 1;
                while (static::where('slug', $slug)->where('id', '!=', $user->id ?? 0)->exists()) {
                    $counter++;
                    $slug = $baseSlug.'-'.$counter;
                }
                $user->slug = $slug;
            }
        });
    }

    public function getPortfolioUrlAttribute(): string
    {
        return route('public.portfolio.show', $this->slug ?: $this->id);
    }

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_seen_at' => 'datetime',
        ];
    }

    // Helper Role
    public function isSuperAdmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isManagement(): bool
    {
        return $this->role === 'management';
    }

    public function isFinance(): bool
    {
        return $this->role === 'finance';
    }

    public function isUser(): bool
    {
        return $this->role === 'user';
    }

    // Mutator Format Nomor WhatsApp Standar Fonnte (628xxx)
    public function setPhoneAttribute($value): void
    {
        if (! empty($value)) {
            $cleanNumber = preg_replace('/[^0-9]/', '', $value);
            if (str_starts_with($cleanNumber, '0')) {
                $cleanNumber = '62'.substr($cleanNumber, 1);
            } elseif (str_starts_with($cleanNumber, '8')) {
                $cleanNumber = '62'.$cleanNumber;
            }
            $this->attributes['phone'] = $cleanNumber;
        } else {
            $this->attributes['phone'] = null;
        }
    }

    // Tambahkan di dalam class User
    public function managedCompanies()
    {
        return $this->hasMany(CompanyProfile::class, 'manager_id');
    }

    public function company()
    {
        return $this->belongsTo(CompanyProfile::class, 'company_profile_id');
    }

    public function companies()
    {
        return $this->belongsToMany(CompanyProfile::class, 'company_profile_user')->withPivot('role')->withTimestamps();
    }

    public function allCompanies()
    {
        $companies = $this->companies()->get();
        if ($this->company) {
            $companies = $companies->push($this->company);
        }
        $managed = $this->managedCompanies()->get();
        if ($managed->isNotEmpty()) {
            $companies = $companies->concat($managed);
        }

        return $companies->unique('id')->values();
    }

    public function userPoint()
    {
        return $this->hasOne(UserPoint::class, 'user_id');
    }

    public function pointLogs()
    {
        return $this->hasMany(UserPointLog::class, 'user_id')->latest();
    }

    public function awards()
    {
        return $this->hasMany(UserAward::class, 'user_id')->latest();
    }

    public function tasks()
    {
        return $this->hasMany(ProjectTask::class, 'assigned_to');
    }

    public function personalAgendas()
    {
        return $this->hasMany(PersonalAgenda::class, 'user_id');
    }

    public function personalReminders()
    {
        return $this->hasMany(PersonalReminder::class, 'user_id');
    }

    public function personalNotes()
    {
        return $this->hasMany(PersonalNote::class, 'user_id');
    }

    public function personalTasks()
    {
        return $this->hasMany(PersonalTask::class, 'user_id');
    }

    public function personalTrips()
    {
        return $this->hasMany(PersonalTrip::class, 'user_id');
    }

    public function personalExpenses()
    {
        return $this->hasMany(PersonalExpense::class, 'user_id');
    }

    public function connectAccess()
    {
        return $this->hasOne(ConnectFeatureAccess::class, 'user_id');
    }

    public function canAccessConnect(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return (bool) $this->connectAccess?->is_enabled;
    }

    public function isConnectAdmin(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return (bool) $this->connectAccess?->isFeatureAdmin();
    }

    public function linkedinAccount()
    {
        return $this->hasOne(UserLinkedinAccount::class, 'user_id');
    }

    public function linkedinPosts()
    {
        return $this->hasMany(UserLinkedinPost::class, 'user_id')->latest();
    }

    public function aiSettings()
    {
        return $this->hasMany(AISetting::class, 'user_id');
    }
}
