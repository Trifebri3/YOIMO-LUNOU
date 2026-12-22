<?php

namespace App\Http\Controllers\Hub;

use App\Http\Controllers\Controller;
use App\Models\CompanyProfile;
use App\Models\ConnectRevision;
use App\Models\Project;
use App\Models\ProjectMessage;
use App\Models\UserLinkedinPost;
use App\Services\AIService;
use App\Services\LinkedInService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OperationalHubController extends Controller
{
    public function __construct(
        protected LinkedInService $linkedIn,
        protected AIService $aiService,
    ) {}

    public function index(): View
    {
        $user = Auth::user();
        $userId = $user->id;

        // Projects scoped to user (or managed companies for Management)
        $companyIds = $user->allCompanies()->pluck('id')->all();

        $projects = Project::with('company:id,company_name')
            ->where('is_archived', false)
            ->where(function ($q) use ($userId, $companyIds, $user) {
                $q->where('created_by', $userId)
                    ->orWhere('team_matrix', 'like', '%"user_id":'.$userId.'%')
                    ->orWhere('team_matrix', 'like', '%"user_id":"'.$userId.'"%');
                if (($user->isManagement() || $user->isSuperAdmin()) && ! empty($companyIds)) {
                    $q->orWhereIn('company_profile_id', $companyIds);
                }
            })
            ->latest()
            ->take(12)
            ->get();

        $managedCompanies = ($user->isManagement() || $user->isSuperAdmin())
            ? CompanyProfile::where('manager_id', $userId)->withCount('projects')->get()
            : collect();

        $unreadChatCount = ProjectMessage::where('recipient_id', $userId)
            ->where('is_read', false)
            ->count();

        $connectPendingCount = $user->canAccessConnect()
            ? ConnectRevision::where('status', 'Pending Review')->count()
            : 0;

        $linkedinAccount = $user->linkedinAccount;
        $linkedinPosts = UserLinkedinPost::where('user_id', $userId)
            ->with('project:id,name')
            ->latest()
            ->take(10)
            ->get();

        return view('hub.operational', compact(
            'projects',
            'managedCompanies',
            'unreadChatCount',
            'connectPendingCount',
            'linkedinAccount',
            'linkedinPosts'
        ));
    }

    public function publishLinkedIn(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mode' => ['required', 'in:quick_share,direct_api'],
            'content' => ['required', 'string', 'max:3000'],
            'share_url' => ['nullable', 'url', 'max:500'],
            'visibility' => ['nullable', 'in:PUBLIC,CONNECTIONS'],
            'project_id' => ['nullable', 'exists:projects,id'],
        ]);

        $user = $request->user();

        if ($validated['mode'] === 'quick_share') {
            UserLinkedinPost::create([
                'user_id' => $user->id,
                'project_id' => $validated['project_id'] ?? null,
                'mode' => 'quick_share',
                'content' => $validated['content'],
                'share_url' => $validated['share_url'] ?? null,
                'visibility' => $validated['visibility'] ?? 'PUBLIC',
                'status' => 'published',
                'published_at' => now(),
            ]);

            $shareLink = $this->linkedIn->buildQuickShareUrl(
                $validated['content'],
                $validated['share_url'] ?? null
            );

            return back()
                ->with('success', 'Draft siap dibagikan! Klik tombol di bawah jika tab LinkedIn tidak terbuka otomatis.')
                ->with('linkedin_quick_share_url', $shareLink);
        }

        $post = $this->linkedIn->publishDirect(
            user: $user,
            content: $validated['content'],
            shareUrl: $validated['share_url'] ?? null,
            visibility: $validated['visibility'] ?? null,
            projectId: $validated['project_id'] ?? null,
        );

        if ($post->status === 'failed') {
            return back()->withInput()->with('error', 'Gagal posting langsung ke LinkedIn: '.($post->error_message ?: 'Periksa koneksi akun LinkedIn di Hub Konfigurasi.'));
        }

        return back()->with('success', 'Berhasil diposting langsung ke akun LinkedIn Anda!');
    }

    public function generateLinkedInDraft(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'topic' => ['required', 'string', 'max:500'],
            'project_id' => ['nullable', 'exists:projects,id'],
        ]);

        $projectContext = '';
        if (! empty($validated['project_id'])) {
            $project = Project::find($validated['project_id']);
            if ($project) {
                $projectContext = "\nKonteks Project: {$project->name} (Klien: ".($project->client_name ?: 'Internal').", Progres: {$project->progress_percentage}%).";
            }
        }

        try {
            $res = $this->aiService->chat([
                'user_id' => $request->user()->id,
                'system' => 'Kamu adalah penulis konten LinkedIn profesional berbahasa Indonesia yang natural, inspiratif, dan tidak kaku.',
                'message' => "Buatkan 1 draft postingan LinkedIn siap terbit berdasarkan topik berikut:\n{$validated['topic']}{$projectContext}\n\nGunakan struktur hook singkat, 2-3 poin insight utama, dan 3-5 hashtag relevan. Langsung tulis teks postingannya tanpa pembuka.",
                'temperature' => 0.75,
            ]);

            return response()->json([
                'status' => true,
                'draft' => trim($res->content),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
