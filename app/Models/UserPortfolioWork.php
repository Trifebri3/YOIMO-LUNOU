<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserPortfolioWork extends Model
{
    public const CATEGORIES = [
        'pencapaian' => [
            'label' => 'Pencapaian',
            'short' => 'Pencapaian',
            'desc' => 'Penghargaan, sertifikasi, lomba & prestasi.',
            'badge' => 'bg-amber-50 text-amber-700',
        ],
        'kampus_pro' => [
            'label' => 'Project Kampus (Pro)',
            'short' => 'Kampus → Pro',
            'desc' => 'Project kuliah yang di-branding profesional.',
            'badge' => 'bg-purple-50 text-purple-700',
        ],
        'real_startup' => [
            'label' => 'Real Project & Startup',
            'short' => 'Real & Startup',
            'desc' => 'Produk nyata, klien, freelance & startup.',
            'badge' => 'bg-emerald-50 text-emerald-700',
        ],
        'aktivitas_pro' => [
            'label' => 'Aktivitas Profesional',
            'short' => 'Aktivitas Pro',
            'desc' => 'Speaker, mentoring, komunitas & networking.',
            'badge' => 'bg-blue-50 text-blue-700',
        ],
        'social_impact' => [
            'label' => 'Social Impact',
            'short' => 'Social Impact',
            'desc' => 'Volunteering, pengabdian masyarakat, edukasi & aksi sosial.',
            'badge' => 'bg-rose-50 text-rose-700',
        ],
        'lainnya' => [
            'label' => 'Aktivitas Lainnya',
            'short' => 'Lainnya',
            'desc' => 'Organisasi, kepanitiaan, workshop & pengembangan diri.',
            'badge' => 'bg-slate-100 text-slate-700',
        ],
    ];

    protected $fillable = [
        'user_id',
        'project_id',
        'category',
        'title',
        'organization',
        'role_title',
        'description',
        'impact_metrics',
        'skills',
        'demo_url',
        'evidence_files',
        'is_published_linkedin',
    ];

    protected function casts(): array
    {
        return [
            'evidence_files' => 'array',
            'is_published_linkedin' => 'boolean',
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

    public function getCategoryMetaAttribute(): array
    {
        return self::CATEGORIES[$this->category] ?? self::CATEGORIES['lainnya'];
    }
}
