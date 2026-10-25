<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\View\View;

class PublicProjectShowcaseController extends Controller
{
    /**
     * Tampilkan Halaman Showcase Publik (Read-Only & Aman)
     * Hanya menyajikan ringkasan umum, masalah (problem), dan solusi (solution).
     * Tanpa membeberkan dokumen rahasia, sesi internal, chat, maupun kesepakatan klien.
     */
    public function show(string $token): View
    {
        $project = Project::where('share_token', $token)
            ->orWhere('slug', $token)
            ->with(['company', 'creator'])
            ->firstOrFail();

        // 1. Ekstrak data aman untuk publik
        $overview = [
            'name' => $project->name,
            'category' => $project->category ?? 'Software & Digital Solution',
            'status' => $project->status ?? 'Active',
            'current_stage' => $project->current_stage ?? 'Review',
            'progress_percentage' => intval($project->progress_percentage ?? 0),
            'short_description' => $project->short_description
                ?: ($project->description ?: 'Proyek inovasi teknologi yang dikembangkan untuk menyajikan solusi digital yang efisien, terstruktur, dan terukur.'),
            'problem_statement' => $project->problem_statement
                ?: 'Tantangan operasional dan kebutuhan transformasi alur kerja manual menjadi ekosistem digital yang efisien, minim kesalahan, serta terintegrasi.',
            'solution_statement' => $project->solution_statement
                ?: 'Pembangunan platform aplikasi modern dengan arsitektur terukur, otomatisasi proses bisnis terintegrasi, dan antarmuka ramah pengguna.',
            'result_statement' => $project->result_statement
                ?: ($project->expected_outputs ?: 'Peningkatan produktivitas operasional, transparansi proses pengerjaan, dan efisiensi waktu kerja tim.'),
            'services_rendered' => is_array($project->services_rendered) && count($project->services_rendered) > 0
                ? $project->services_rendered
                : [$project->category ?? 'Digital Solution', 'System Architecture', 'UI/UX Design'],
            'tech_stacks' => is_array($project->tech_stacks) && count($project->tech_stacks) > 0
                ? $project->tech_stacks
                : ['Modern Web Stack', 'Responsive UI', 'Cloud Infrastructure'],
            'demo_url' => $project->demo_url,
            'cover_image' => $project->project_cover
                ?: ($project->cover_image ?: null),
            'company_name' => $project->company->company_name ?? ($project->company->name ?? 'Agensi Digital'),
            'creator_name' => $project->creator->name ?? 'Tim Pengembang',
            'share_url' => route('public.project.showcase', $project->share_token),
        ];

        return view('public.project_showcase', compact('project', 'overview'));
    }
}
