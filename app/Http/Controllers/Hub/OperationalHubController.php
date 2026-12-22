<?php

namespace App\Http\Controllers\Hub;

use App\Http\Controllers\Controller;
use App\Models\CompanyProfile;
use App\Models\ConnectRevision;
use App\Models\Project;
use App\Models\ProjectMessage;
use App\Models\ProjectTask;
use App\Models\UserLinkedinPost;
use App\Services\AIService;
use App\Services\LinkedInService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class OperationalHubController extends Controller
{
    public function __construct(
        protected LinkedInService $linkedIn,
        protected AIService $aiService,
    ) {}

    public function index(Request $request): View
    {
        $user = Auth::user();
        $userId = $user->id;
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
            ->take(20)
            ->get();

        $myTasks = ProjectTask::where('assigned_to', $userId)
            ->with('project:id,name')
            ->latest()
            ->take(25)
            ->get(['id', 'project_id', 'title', 'status']);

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

        $postsQuery = UserLinkedinPost::where('user_id', $userId)
            ->with(['project:id,name', 'task:id,title'])
            ->latest();

        if ($request->filled('post_status')) {
            $postsQuery->where('status', $request->string('post_status'));
        }

        $linkedinPosts = $postsQuery->take(20)->get();

        $postStats = [
            'total' => UserLinkedinPost::where('user_id', $userId)->count(),
            'published' => UserLinkedinPost::where('user_id', $userId)->where('status', 'published')->count(),
            'scheduled' => UserLinkedinPost::where('user_id', $userId)->where('status', 'scheduled')->count(),
            'draft' => UserLinkedinPost::where('user_id', $userId)->where('status', 'draft')->count(),
        ];

        return view('hub.operational', compact(
            'projects',
            'myTasks',
            'managedCompanies',
            'unreadChatCount',
            'connectPendingCount',
            'linkedinAccount',
            'linkedinPosts',
            'postStats'
        ));
    }

    public function publishLinkedIn(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mode' => ['required', 'in:quick_share,direct_api'],
            'action_type' => ['nullable', 'in:now,schedule,draft'],
            'scheduled_at' => ['nullable', 'date'],
            'category' => ['nullable', 'string', 'max:80'],
            'custom_category' => ['nullable', 'string', 'max:80'],
            'raw_input' => ['nullable', 'string', 'max:3000'],
            'content' => ['required', 'string', 'max:3000'],
            'share_url' => ['nullable', 'url', 'max:500'],
            'visibility' => ['nullable', 'in:PUBLIC,CONNECTIONS'],
            'project_id' => ['nullable', 'exists:projects,id'],
            'project_task_id' => ['nullable', 'exists:project_tasks,id'],
            'media' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $user = $request->user();
        $actionType = $validated['action_type'] ?? 'now';

        $category = trim((string) ($validated['custom_category'] ?? ''));
        if ($category === '') {
            $category = trim((string) ($validated['category'] ?? '')) ?: 'Update Project';
        }

        $mediaPath = null;
        if ($request->hasFile('media')) {
            $mediaPath = $request->file('media')->store('linkedin-media', 'public');
        }

        // Scheduled or Draft Post
        if ($actionType === 'schedule' || $actionType === 'draft') {
            $isScheduled = $actionType === 'schedule' && ! empty($validated['scheduled_at']);
            UserLinkedinPost::create([
                'user_id' => $user->id,
                'project_id' => $validated['project_id'] ?? null,
                'project_task_id' => $validated['project_task_id'] ?? null,
                'mode' => $validated['mode'],
                'category' => $category,
                'raw_input' => $validated['raw_input'] ?? null,
                'content' => $validated['content'],
                'share_url' => $validated['share_url'] ?? null,
                'media_path' => $mediaPath,
                'visibility' => $validated['visibility'] ?? 'PUBLIC',
                'status' => $isScheduled ? 'scheduled' : 'draft',
                'scheduled_at' => $isScheduled ? $validated['scheduled_at'] : null,
            ]);

            return back()->with('success', $isScheduled
                ? 'Postingan LinkedIn berhasil dijadwalkan & tercatat di Post Tracker!'
                : 'Draft postingan LinkedIn berhasil disimpan ke Post Tracker.');
        }

        // Publish Now — Mode 1: Quick Share
        if ($validated['mode'] === 'quick_share') {
            UserLinkedinPost::create([
                'user_id' => $user->id,
                'project_id' => $validated['project_id'] ?? null,
                'project_task_id' => $validated['project_task_id'] ?? null,
                'mode' => 'quick_share',
                'category' => $category,
                'raw_input' => $validated['raw_input'] ?? null,
                'content' => $validated['content'],
                'share_url' => $validated['share_url'] ?? null,
                'media_path' => $mediaPath,
                'visibility' => $validated['visibility'] ?? 'PUBLIC',
                'status' => 'published',
                'published_at' => now(),
            ]);

            $shareLink = $this->linkedIn->buildQuickShareUrl(
                $validated['content'],
                $validated['share_url'] ?? null
            );

            return back()
                ->with('success', 'Draft siap dibagikan! Klik tombol LinkedIn di sebelah kanan untuk mempublikasikan.')
                ->with('linkedin_quick_share_url', $shareLink);
        }

        // Publish Now — Mode 2: Direct API
        $post = UserLinkedinPost::create([
            'user_id' => $user->id,
            'project_id' => $validated['project_id'] ?? null,
            'project_task_id' => $validated['project_task_id'] ?? null,
            'mode' => 'direct_api',
            'category' => $category,
            'raw_input' => $validated['raw_input'] ?? null,
            'content' => $validated['content'],
            'share_url' => $validated['share_url'] ?? null,
            'media_path' => $mediaPath,
            'visibility' => $validated['visibility'] ?? 'PUBLIC',
            'status' => 'draft',
        ]);

        $post = $this->linkedIn->publishExistingPost($post);

        if ($post->status === 'failed') {
            return back()->withInput()->with('error', 'Gagal posting langsung ke LinkedIn: '.($post->error_message ?: 'Periksa koneksi akun LinkedIn di Hub Konfigurasi.'));
        }

        return back()->with('success', 'Berhasil diposting langsung ke akun LinkedIn Anda!');
    }

    public function publishNow(Request $request, UserLinkedinPost $post): RedirectResponse
    {
        if ($post->user_id !== $request->user()->id) {
            abort(403);
        }

        if ($post->mode === 'quick_share') {
            $post->update([
                'status' => 'published',
                'published_at' => now(),
            ]);

            return back()
                ->with('success', 'Postingan ditandai tayang! Buka tautan LinkedIn di sebelah kanan.')
                ->with('linkedin_quick_share_url', $this->linkedIn->buildQuickShareUrl($post->content, $post->share_url));
        }

        $post = $this->linkedIn->publishExistingPost($post);

        if ($post->status === 'failed') {
            return back()->with('error', 'Gagal mempublikasikan: '.$post->error_message);
        }

        return back()->with('success', 'Postingan berhasil tayang langsung ke LinkedIn!');
    }

    public function destroyLinkedInPost(Request $request, UserLinkedinPost $post): RedirectResponse
    {
        if ($post->user_id !== $request->user()->id) {
            abort(403);
        }

        if ($post->media_path) {
            Storage::disk('public')->delete($post->media_path);
        }

        $post->delete();

        return back()->with('success', 'Postingan berhasil dihapus dari tracker.');
    }

    public function generateLinkedInDraft(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'topic' => ['required', 'string', 'max:2500'],
            'project_id' => ['nullable', 'exists:projects,id'],
            'project_task_id' => ['nullable', 'exists:project_tasks,id'],
            'category' => ['nullable', 'string', 'max:80'],
        ]);

        $contextLines = [];
        if (! empty($validated['category'])) {
            $contextLines[] = 'Kategori Postingan: '.$validated['category'];
        }
        if (! empty($validated['project_id'])) {
            $project = Project::find($validated['project_id']);
            if ($project) {
                $contextLines[] = "Project YOIMO: {$project->name} (Klien: ".($project->client_name ?: 'Internal').", Progres: {$project->progress_percentage}%)";
            }
        }
        if (! empty($validated['project_task_id'])) {
            $task = ProjectTask::find($validated['project_task_id']);
            if ($task) {
                $contextLines[] = "Pekerjaan/Tugas Terkait: {$task->title} (Status: {$task->status})";
            }
        }

        $extraContext = ! empty($contextLines) ? "\n\nKonteks Tambahan:\n- ".implode("\n- ", $contextLines) : '';

        try {
            $res = $this->aiService->chat([
                'user_id' => $request->user()->id,
                'system' => 'Kamu adalah editor konten LinkedIn profesional berbahasa Indonesia. Tugasmu merapikan cerita bebas / transkrip suara pengguna menjadi postingan LinkedIn yang terstruktur, natural, autentik, dan siap tayang.',
                'message' => "Rapikan dan petakan cerita/input pengguna berikut menjadi 1 postingan LinkedIn siap terbit:\n\n\"{$validated['topic']}\"{$extraContext}\n\nFormat: Hook pembuka menarik, inti cerita/pencapaian dalam paragraf atau poin ringkas, ajakan diskusi singkat, dan 3-5 hashtag relevan. Langsung tulis isi postingannya saja tanpa kata pengantar.",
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
