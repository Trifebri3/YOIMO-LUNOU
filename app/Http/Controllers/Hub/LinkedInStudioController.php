<?php

namespace App\Http\Controllers\Hub;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\UserLinkedinPost;
use App\Models\UserPortfolioWork;
use App\Services\AIService;
use App\Services\LinkedInService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LinkedInStudioController extends Controller
{
    public function __construct(
        protected AIService $aiService,
        protected LinkedInService $linkedIn,
    ) {}

    public function index(Request $request): View
    {
        $user = Auth::user();
        $userId = $user->id;

        $allWorks = UserPortfolioWork::where('user_id', $userId)
            ->with('project:id,name')
            ->latest()
            ->get();

        $categoryCounts = [];
        foreach (array_keys(UserPortfolioWork::CATEGORIES) as $key) {
            $categoryCounts[$key] = $allWorks->where('category', $key)->count();
        }

        $evidenceCount = $allWorks->sum(fn (UserPortfolioWork $w) => is_array($w->evidence_files) ? count($w->evidence_files) : 0);

        $scheduledPosts = UserLinkedinPost::where('user_id', $userId)
            ->where('status', 'scheduled')
            ->orderBy('scheduled_at')
            ->get();

        $publishedCount = UserLinkedinPost::where('user_id', $userId)
            ->where('status', 'published')
            ->count();

        $allPosts = UserLinkedinPost::where('user_id', $userId)
            ->with('project:id,name')
            ->latest()
            ->take(20)
            ->get();

        $projects = Project::where('is_archived', false)
            ->where(function ($q) use ($userId) {
                $q->where('created_by', $userId)
                    ->orWhere('team_matrix', 'like', '%"user_id":'.$userId.'%')
                    ->orWhere('team_matrix', 'like', '%"user_id":"'.$userId.'"%');
            })
            ->orderBy('name')
            ->get(['id', 'name', 'client_name']);

        $linkedinAccount = $user->linkedinAccount;

        return view('hub.linkedin-studio', compact(
            'allWorks',
            'categoryCounts',
            'evidenceCount',
            'scheduledPosts',
            'publishedCount',
            'allPosts',
            'projects',
            'linkedinAccount'
        ));
    }

    public function storeWork(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'in:pencapaian,kampus_pro,real_startup,aktivitas_pro,social_impact,lainnya'],
            'project_id' => ['nullable', 'exists:projects,id'],
            'title' => ['required', 'string', 'max:200'],
            'organization' => ['nullable', 'string', 'max:150'],
            'role_title' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:3000'],
            'impact_metrics' => ['nullable', 'string', 'max:1000'],
            'skills' => ['nullable', 'string', 'max:300'],
            'demo_url' => ['nullable', 'url', 'max:400'],
            'evidence.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $evidenceFiles = [];
        if ($request->hasFile('evidence')) {
            foreach ($request->file('evidence') as $file) {
                if ($file && $file->isValid()) {
                    $evidenceFiles[] = $file->store('portfolio-evidence', 'public');
                }
            }
        }

        UserPortfolioWork::create([
            'user_id' => $request->user()->id,
            'project_id' => $validated['project_id'] ?? null,
            'category' => $validated['category'],
            'title' => $validated['title'],
            'organization' => $validated['organization'] ?? null,
            'role_title' => $validated['role_title'] ?? null,
            'description' => $validated['description'] ?? null,
            'impact_metrics' => $validated['impact_metrics'] ?? null,
            'skills' => $validated['skills'] ?? null,
            'demo_url' => $validated['demo_url'] ?? null,
            'evidence_files' => $evidenceFiles,
        ]);

        return back()->with('success', "Karya '{$validated['title']}' berhasil disimpan!");
    }

    public function destroyWork(Request $request, UserPortfolioWork $work): RedirectResponse
    {
        if ($work->user_id !== $request->user()->id) {
            abort(403);
        }

        foreach ($work->evidence_files ?? [] as $path) {
            Storage::disk('public')->delete($path);
        }

        $work->delete();

        return back()->with('success', 'Karya berhasil dihapus.');
    }

    /**
     * AI Voice/Story Mapper: otomatis pilih kategori, rapikan judul, organisasi, peran, deskripsi, metrik, & skill!
     */
    public function aiMapWork(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'story' => ['required', 'string', 'max:3000'],
        ]);

        try {
            $res = $this->aiService->chat([
                'user_id' => $request->user()->id,
                'system' => 'Kamu adalah career branding specialist & penulis portofolio profesional. Balas HANYA JSON valid tanpa markdown.',
                'message' => "Petakan cerita karya/aktivitas berikut menjadi portofolio profesional siap LinkedIn:\n\"{$validated['story']}\"\n\n"
                    .'Kembalikan JSON dengan struktur persis ini: {"category":"pencapaian|kampus_pro|real_startup|aktivitas_pro|social_impact|lainnya","title":"Judul profesional menarik","organization":"Nama organisasi/kampus/startup/klien","role_title":"Peran pengguna","description":"Deskripsi profesional 2-3 kalimat","impact_metrics":"Hasil/dampak terukur dipisah tanda |","skills":"Skill1, Skill2, Skill3"}',
                'temperature' => 0.4,
            ]);

            $raw = trim($res->content);
            $raw = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $raw) ?: $raw;
            $decoded = json_decode($raw, true);

            if (! is_array($decoded)) {
                return response()->json(['status' => false, 'message' => 'Format AI belum valid. Coba ulangi.'], 422);
            }

            $validCategories = array_keys(UserPortfolioWork::CATEGORIES);
            $cat = in_array($decoded['category'] ?? '', $validCategories, true) ? $decoded['category'] : 'real_startup';

            return response()->json([
                'status' => true,
                'work' => [
                    'category' => $cat,
                    'title' => $decoded['title'] ?? '',
                    'organization' => $decoded['organization'] ?? '',
                    'role_title' => $decoded['role_title'] ?? '',
                    'description' => $decoded['description'] ?? '',
                    'impact_metrics' => $decoded['impact_metrics'] ?? '',
                    'skills' => $decoded['skills'] ?? '',
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Generate a polished LinkedIn post caption directly from a saved Work item.
     */
    public function aiDraftFromWork(Request $request, UserPortfolioWork $work): JsonResponse
    {
        if ($work->user_id !== $request->user()->id) {
            abort(403);
        }

        try {
            $res = $this->aiService->chat([
                'user_id' => $request->user()->id,
                'system' => 'Kamu adalah penulis konten LinkedIn profesional berbahasa Indonesia yang natural, autentik, dan inspiratif.',
                'message' => "Buatkan 1 postingan LinkedIn siap terbit berdasarkan karya berikut:\n"
                    ."Judul: {$work->title}\n"
                    ."Kategori: {$work->category_meta['label']}\n"
                    .'Organisasi/Klien: '.($work->organization ?: '-')."\n"
                    .'Peran: '.($work->role_title ?: '-')."\n"
                    .'Deskripsi: '.($work->description ?: '-')."\n"
                    .'Hasil/Dampak: '.($work->impact_metrics ?: '-')."\n"
                    .'Skill/Teknologi: '.($work->skills ?: '-')."\n\n"
                    .'Buat hook pembuka kuat, ringkasan cerita + angka dampak, ajakan diskusi singkat, dan 3-5 hashtag relevan. Langsung tulis teks postingan saja.',
                'temperature' => 0.75,
            ]);

            return response()->json(['status' => true, 'draft' => trim($res->content)]);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $works = UserPortfolioWork::where('user_id', $request->user()->id)->latest()->get();

        return response()->streamDownload(function () use ($works) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Kategori', 'Judul', 'Organisasi/Startup', 'Peran', 'Hasil/Dampak', 'Skill', 'Link', 'Tanggal']);
            foreach ($works as $w) {
                fputcsv($out, [
                    $w->category_meta['label'],
                    $w->title,
                    $w->organization,
                    $w->role_title,
                    $w->impact_metrics,
                    $w->skills,
                    $w->demo_url,
                    $w->created_at->format('Y-m-d'),
                ]);
            }
            fclose($out);
        }, 'karya-portofolio-linkedin.csv');
    }
}
