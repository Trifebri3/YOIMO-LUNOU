<?php

namespace App\Http\Controllers;

use App\Models\ClientActivitySession;
use App\Models\Project;
use App\Models\ProjectAssetRequirement;
use App\Models\ProjectMessage;
use App\Services\AIService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ClientPortalController extends Controller
{
    /**
     * Tampilkan Portal Klien Publik
     */
    public function show($token)
    {
        $project = Project::where('share_token', $token)->firstOrFail();

        // 1. Get Roadmap Phases
        $roadmaps = DB::table('project_roadmaps')
            ->where('project_id', $project->id)
            ->orderBy('start_date')
            ->get();

        // 2. Get Tasks
        $tasks = DB::table('project_tasks')
            ->where('project_id', $project->id)
            ->orderBy('due_date')
            ->get();

        // 3. Calculate / Determine Progress (Sinkron dengan progres proyek: mode manual atau kalkulasi resmi)
        $totalTasks = count($tasks);
        $completedTasks = $tasks->where('status', 'Completed')->count();
        $taskRate = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100) : 0;

        if (! $project->is_manual_progress && $totalTasks > 0) {
            $project->recalculateProgressAndStage();
            $project->refresh();
        }

        $progress = $project->progress_percentage !== null
            ? intval($project->progress_percentage)
            : $taskRate;

        // 4. Get Project Messages & Discussion (Synchronized with Chat Center)
        $messages = ProjectMessage::with(['sender', 'task.project'])
            ->where('project_id', $project->id)
            ->orderBy('created_at', 'asc')
            ->get();

        // 5. Get Client Questions (Legacy support)
        $questions = DB::table('project_client_questions')
            ->where('project_id', $project->id)
            ->orderBy('created_at', 'desc')
            ->get();

        // 6. Get Project Asset Requirements (Formulir Pengumpulan Aset & Berkas)
        $assetRequirements = collect();
        if (Schema::hasTable('project_asset_requirements')) {
            $assetRequirements = $project->assetRequirements()->orderBy('sort_order')->orderBy('id')->get();
            if ($assetRequirements->isEmpty()) {
                $defaultRequirements = [
                    [
                        'title' => 'Logo Perusahaan / Vektor Asli',
                        'description' => 'File logo berformat AI, EPS, SVG, atau PNG resolusi tinggi transparan.',
                        'category' => 'Branding',
                        'is_mandatory' => true,
                        'sort_order' => 1,
                    ],
                    [
                        'title' => 'Pedoman Visual & Brand Guideline',
                        'description' => 'Dokumen PDF atau file panduan warna korporat (hex codes) dan font resmi jika ada.',
                        'category' => 'Branding',
                        'is_mandatory' => false,
                        'sort_order' => 2,
                    ],
                    [
                        'title' => 'Materi Konten Teks & Gambar Produk',
                        'description' => 'Folder Google Drive, dokumen draft teks halaman (Tentang Kami, Layanan), atau katalog produk.',
                        'category' => 'Konten',
                        'is_mandatory' => true,
                        'sort_order' => 3,
                    ],
                    [
                        'title' => 'Akses Akun Domain & Web Hosting / Server',
                        'description' => 'Detail login cPanel, Cloudflare, Namecheap, atau penyedia hosting untuk deployment.',
                        'category' => 'Teknis',
                        'is_mandatory' => false,
                        'sort_order' => 4,
                    ],
                ];
                foreach ($defaultRequirements as $item) {
                    $project->assetRequirements()->create($item);
                }
                $assetRequirements = $project->assetRequirements()->orderBy('sort_order')->orderBy('id')->get();
            }
        }

        $totalAssets = $assetRequirements->count();
        $submittedAssets = $assetRequirements->whereIn('status', ['submitted', 'approved'])->count();
        $assetProgress = $totalAssets > 0 ? round(($submittedAssets / $totalAssets) * 100) : 0;

        // 7. Get AI Executive Project Report (Cached for 1 hour)
        $aiReport = Cache::remember('client_project_report_'.$project->id, 3600, function () use ($project, $roadmaps, $tasks) {
            return $this->generateProjectAiReport($project, $roadmaps, $tasks);
        });

        // 8. Get Client Activity Sessions & Action Hub
        $activitySessions = $project->clientActivitySessions()->get();
        if ($activitySessions->isEmpty()) {
            $defaultSession = $project->clientActivitySessions()->create([
                'session_title' => 'Uji Coba Sistem & Evaluasi Kendala Operasional',
                'activity_type' => 'Pengujian Sistem / UAT',
                'session_date' => now()->toDateString(),
                'summary' => 'Dokumentasi hasil pengujian sistem, penanganan temuan kendala (A, B, C, D), rencana tindak lanjut pengembangan Nasha Academy, serta persetujuan resmi klien.',
                'status' => 'active',
                'findings' => [
                    [
                        'id' => 'find_1',
                        'title' => 'Kendala sinkronisasi data transaksi offline ke cloud server',
                        'severity' => 'tinggi',
                        'document_link' => 'https://docs.google.com',
                        'document_name' => 'Dokumen Berita Acara Uji Coba v1.2',
                        'note' => 'Terjadi delay response ketika koneksi internet tidak stabil pada saat cetak struk kasir.',
                    ],
                    [
                        'id' => 'find_2',
                        'title' => 'Perlu optimasi flow pencarian menu & kategori produk',
                        'severity' => 'sedang',
                        'document_link' => '',
                        'document_name' => 'Catatan Pengujian UI Kasir',
                        'note' => 'Pencarian barcode scan sudah berjalan cepat, namun filter kategori butuh auto-suggest.',
                    ],
                ],
                'todos' => [
                    [
                        'id' => 'todo_1',
                        'task' => 'Kendala A: Perbaikan sinkronisasi background worker & offline storage',
                        'status' => 'completed',
                        'completed_at' => now()->subHours(4)->format('d M Y H:i'),
                        'completed_by' => 'Tim Pengembang',
                    ],
                    [
                        'id' => 'todo_2',
                        'task' => 'Kendala B: Penyesuaian template cetak struk kasir bluetooth & thermal printer',
                        'status' => 'in_progress',
                        'completed_at' => null,
                        'completed_by' => null,
                    ],
                    [
                        'id' => 'todo_3',
                        'task' => 'Kendala C: Verifikasi laporan rekap kas masuk & keluar harian shift kasir',
                        'status' => 'pending',
                        'completed_at' => null,
                        'completed_by' => null,
                    ],
                    [
                        'id' => 'todo_4',
                        'task' => 'Kendala D: Testing konektivitas payment gateway QRIS dinamis',
                        'status' => 'pending',
                        'completed_at' => null,
                        'completed_by' => null,
                    ],
                ],
                'action_plans' => [
                    [
                        'id' => 'plan_1',
                        'step_number' => 1,
                        'title' => 'Penyelesaian Galat & Bug Fixing Prioritas',
                        'description' => 'Perbaikan kendala sinkronisasi offline dan stabilisasi modul transaksi kasir.',
                        'target_phase' => 'Tahap 1',
                        'status' => 'in_progress',
                    ],
                    [
                        'id' => 'plan_2',
                        'step_number' => 2,
                        'title' => 'Implementasi Rekomendasi Nasha Academy & Integrasi Modul Baru',
                        'description' => 'Penyusunan kurikulum onboarding tim kasir dan penerapan modul analitik transaksi bisnis.',
                        'target_phase' => 'Tahap 2',
                        'status' => 'planned',
                    ],
                    [
                        'id' => 'plan_3',
                        'step_number' => 3,
                        'title' => 'Final UAT Bersama Klien & Peluncuran Resmi (Go-Live)',
                        'description' => 'Pengujian akhir menyeluruh, serah terima akun live merchant, dan aktivasi pemantauan 24/7.',
                        'target_phase' => 'Tahap 3',
                        'status' => 'planned',
                    ],
                ],
                'approval_requests' => [
                    [
                        'id' => 'appr_1',
                        'title' => 'Persetujuan Rencana Implementasi: Modul & Rekomendasi Nasha Academy',
                        'description' => 'Apakah skema program rekomendasi Nasha Academy dan penambahan fitur analitik disetujui (ACC) untuk mulai dikerjakan pada Tahap 2?',
                        'requested_by' => 'Tim Manajemen Yoimo',
                        'status' => 'pending',
                        'client_feedback' => null,
                        'responded_at' => null,
                        'responded_by' => null,
                    ],
                ],
                'client_tasks' => [
                    [
                        'id' => 'task_1',
                        'title' => 'Verifikasi & Lengkapi Data Akun Merchant Pembayaran',
                        'instruction' => 'Silakan buka tautan dashboard merchant berikut dan konfirmasi bahwa credentials QRIS sudah aktif.',
                        'action_link' => 'https://dashboard.midtrans.com',
                        'link_label' => 'Buka Dashboard Merchant',
                        'deadline' => now()->addDays(3)->format('d M Y'),
                        'status' => 'pending',
                        'completed_at' => null,
                        'client_note' => null,
                    ],
                ],
                'client_notes' => [
                    [
                        'id' => 'note_1',
                        'author_name' => 'Tim Yoimo',
                        'role' => 'management',
                        'content' => 'Silakan periksa daftar kendala dan rencana tindak lanjut di atas. Jika program Nasha Academy sudah sesuai, mohon klik tombol ACC agar tim kami dapat langsung mengeksekusi.',
                        'created_at' => now()->subHours(2)->format('d M Y H:i'),
                    ],
                ],
                'created_by' => Auth::id() ?? $project->created_by,
            ]);
            $activitySessions = collect([$defaultSession]);
        }

        $selectedSessionId = request()->query('session_id');
        $activeSession = $activitySessions->firstWhere('id', $selectedSessionId) ?? $activitySessions->first();

        return view('client.portal', compact('project', 'roadmaps', 'tasks', 'progress', 'totalTasks', 'completedTasks', 'questions', 'messages', 'aiReport', 'assetRequirements', 'totalAssets', 'submittedAssets', 'assetProgress', 'activitySessions', 'activeSession'));
    }

    /**
     * Kirim Pesan / Kendala / Dokumen / Screenshot di Portal Klien
     * (100% Sinkron dengan WhatsApp Chat Center Proyek)
     */
    public function sendMessage(Request $request, $token)
    {
        $project = Project::where('share_token', $token)->firstOrFail();

        $request->validate([
            'message' => ['nullable', 'string', 'max:5000'],
            'message_type' => ['nullable', 'string', 'in:chat,kendala,question'],
            'client_name' => [Auth::check() ? 'nullable' : 'required', 'string', 'max:100'],
            'file' => ['nullable', 'file', 'max:20480'], // max 20MB
        ]);

        if (empty($request->message) && ! $request->hasFile('file')) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'error' => 'Pesan atau lampiran tidak boleh kosong.'], 422);
            }

            return back()->with('error', 'Pesan atau lampiran tidak boleh kosong.');
        }

        $attachmentPath = null;
        $attachmentName = null;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $attachmentPath = $file->store('chat_attachments', 'public');
            $attachmentName = $file->getClientOriginalName();
        }

        $senderId = Auth::id();
        $clientName = Auth::check() ? Auth::user()->name : trim($request->client_name);

        $message = ProjectMessage::create([
            'project_id' => $project->id,
            'sender_id' => $senderId,
            'client_name' => $senderId ? null : $clientName,
            'message' => $request->message,
            'message_type' => $request->message_type ?? 'chat',
            'attachment_file' => $attachmentPath,
            'attachment_name' => $attachmentName,
            'is_read' => false,
        ]);

        // Legacy compatibility: simpan ke project_client_questions jika bertipe question
        if ($message->message_type === 'question' && ! empty($request->message)) {
            DB::table('project_client_questions')->insert([
                'project_id' => $project->id,
                'client_name' => $clientName,
                'question' => trim($request->message),
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => [
                    'id' => $message->id,
                    'sender_id' => $message->sender_id,
                    'sender_name' => $message->sender_display_name,
                    'sender_role' => $message->sender_display_role,
                    'sender_avatar' => $message->sender_display_avatar,
                    'is_me' => Auth::check() && $message->sender_id === Auth::id(),
                    'is_team' => (bool) $message->sender_id,
                    'message' => $message->message,
                    'message_type' => $message->message_type,
                    'is_resolved' => (bool) $message->is_resolved,
                    'resolved_at' => $message->resolved_at ? $message->resolved_at->diffForHumans() : null,
                    'resolver_name' => $message->resolver_name,
                    'resolution_note' => $message->resolution_note,
                    'attachment_url' => $message->attachment_file ? asset('storage/'.$message->attachment_file) : null,
                    'attachment_name' => $message->attachment_name,
                    'is_image' => $message->is_image,
                    'created_at' => $message->created_at->diffForHumans(),
                    'created_time' => $message->created_at->format('H:i'),
                ],
            ]);
        }

        return back()->with('success', 'Pesan Anda berhasil dikirim ke tim proyek.');
    }

    /**
     * Ambil Pesan Baru (AJAX Polling Realtime untuk Portal Klien)
     */
    public function fetchMessages(Request $request, $token)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        $lastId = intval($request->query('last_id', 0));

        $newMessages = ProjectMessage::with('sender')
            ->where('project_id', $project->id)
            ->where('id', '>', $lastId)
            ->orderBy('created_at', 'asc')
            ->get();

        $formatted = $newMessages->map(function ($msg) {
            return [
                'id' => $msg->id,
                'sender_id' => $msg->sender_id,
                'sender_name' => $msg->sender_display_name,
                'sender_role' => $msg->sender_display_role,
                'sender_avatar' => $msg->sender_display_avatar,
                'is_me' => Auth::check() && $msg->sender_id === Auth::id(),
                'is_team' => (bool) $msg->sender_id,
                'message' => $msg->message,
                'message_type' => $msg->message_type ?? 'chat',
                'is_resolved' => (bool) $msg->is_resolved,
                'resolved_at' => $msg->resolved_at ? $msg->resolved_at->diffForHumans() : null,
                'resolver_name' => $msg->resolver_name,
                'resolution_note' => $msg->resolution_note,
                'attachment_url' => $msg->attachment_file ? asset('storage/'.$msg->attachment_file) : null,
                'attachment_name' => $msg->attachment_name,
                'is_image' => $msg->is_image,
                'created_at' => $msg->created_at->diffForHumans(),
                'created_time' => $msg->created_at->format('H:i'),
            ];
        });

        return response()->json(['messages' => $formatted]);
    }

    /**
     * Toggle Status Penyelesaian Hambatan / Kendala di Portal Klien
     */
    public function toggleResolution(Request $request, $token, ProjectMessage $message)
    {
        $project = Project::where('share_token', $token)->firstOrFail();

        if ($message->project_id !== $project->id) {
            return response()->json(['success' => false, 'error' => 'Pesan tidak ditemukan pada proyek ini.'], 404);
        }

        $request->validate([
            'is_resolved' => ['required', 'boolean'],
            'resolution_note' => ['nullable', 'string', 'max:1000'],
            'resolver_name' => ['nullable', 'string', 'max:100'],
        ]);

        $isResolved = $request->boolean('is_resolved');

        $resolverName = Auth::check()
            ? Auth::user()->name
            : (trim($request->resolver_name) ?: 'Klien');

        $message->update([
            'is_resolved' => $isResolved,
            'resolved_at' => $isResolved ? Carbon::now() : null,
            'resolved_by' => $isResolved ? Auth::id() : null,
            'resolver_name' => $isResolved ? $resolverName : null,
            'resolution_note' => $isResolved ? trim($request->resolution_note) : null,
        ]);

        return response()->json([
            'success' => true,
            'message' => $isResolved ? 'Hambatan berhasil ditandai sebagai terselesaikan.' : 'Hambatan dibuka kembali.',
            'data' => [
                'id' => $message->id,
                'is_resolved' => (bool) $message->is_resolved,
                'resolved_at' => $message->resolved_at ? $message->resolved_at->diffForHumans() : null,
                'resolver_name' => $message->resolver_name,
                'resolution_note' => $message->resolution_note,
            ],
        ]);
    }

    /**
     * Kirim Pertanyaan Klien (Legacy method tetap ada dan juga sinkron ke project_messages)
     */
    public function submitQuestion(Request $request, $token)
    {
        $project = Project::where('share_token', $token)->firstOrFail();

        $request->validate([
            'client_name' => 'required|string|max:100',
            'question' => 'required|string|max:1000',
        ]);

        DB::table('project_client_questions')->insert([
            'project_id' => $project->id,
            'client_name' => trim($request->client_name),
            'question' => trim($request->question),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        // Sinkronisasi ke project_messages juga
        ProjectMessage::create([
            'project_id' => $project->id,
            'sender_id' => Auth::id(),
            'client_name' => Auth::check() ? null : trim($request->client_name),
            'message' => trim($request->question),
            'message_type' => 'question',
            'is_read' => false,
        ]);

        return back()->with('success', 'Pertanyaan Anda berhasil dikirim ke tim proyek.');
    }

    /**
     * Generate Project Executive Report using LUNOU AI
     */
    private function generateProjectAiReport($project, $roadmaps, $tasks)
    {
        $aiService = app(AIService::class);

        // Format parameters
        $roadmapStr = '';
        foreach ($roadmaps as $idx => $r) {
            $roadmapStr .= '- Fase '.($idx + 1).": {$r->title} ({$r->start_date} s/d {$r->end_date})\n";
        }

        $tasksStr = '';
        foreach ($tasks->take(20) as $t) {
            $tasksStr .= "- [{$t->status}] {$t->title} (PIC: ".($t->assigned_to ? 'Ada' : 'Belum Ada').")\n";
        }

        $prompt = "Anda adalah LUNOU AI, asisten manajemen proyek profesional.
Tolong buatkan ringkasan eksekutif laporan kemajuan proyek (executive summary project report) yang rapi, profesional, santun, dan menenangkan untuk dibaca oleh KLIEN perusahaan kami.

INFORMASI PROYEK:
Nama Proyek: {$project->name}
Deskripsi: {$project->description}

ROADMAP LINIMASA:
{$roadmapStr}

TUGAS AKTIF & STATUS:
{$tasksStr}

ATURAN OUTPUT:
1. Tulis laporan dalam Bahasa Indonesia yang formal namun ramah dan hangat.
2. Jangan menggunakan emotikon atau emoji sama sekali.
3. Fokus pada progres kerja saat ini, fase terdekat yang sedang berjalan, dan kesiapan tim.
4. Buat dalam format HTML ringkas (gunakan paragraf <p> dan poin-poin <ul>/<li> jika diperlukan). Jangan menyertakan tag html/body lengkap, cukup struktur kontennya saja.";

        try {
            $response = $aiService->chat([
                ['role' => 'user', 'content' => $prompt],
            ]);

            return $response['choices'][0]['message']['content'] ?? '<p>Gagal memuat laporan otomatis dari LUNOU AI.</p>';
        } catch (\Exception $e) {
            return '<p>Laporan kemajuan proyek saat ini sedang dalam proses penyusunan.</p>';
        }
    }

    /**
     * Submit Asset / Berkas dari Klien
     */
    public function submitAssetRequirement(Request $request, $token, ProjectAssetRequirement $asset)
    {
        $project = Project::where('share_token', $token)->firstOrFail();

        if ($asset->project_id !== $project->id) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'error' => 'Permintaan aset tidak ditemukan.'], 404);
            }

            return back()->with('error', 'Permintaan aset tidak ditemukan.');
        }

        $request->validate([
            'client_name' => [Auth::check() ? 'nullable' : 'required', 'string', 'max:100'],
            'external_url' => ['nullable', 'url', 'max:1000'],
            'client_notes' => ['nullable', 'string', 'max:3000'],
            'file' => ['nullable', 'file', 'max:51200'], // max 50MB
        ]);

        if (! $request->hasFile('file') && empty($request->external_url) && empty($request->client_notes)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'error' => 'Harap unggah file, masukkan link, atau tulis catatan berkas.'], 422);
            }

            return back()->with('error', 'Harap unggah file, masukkan link, atau tulis catatan berkas.');
        }

        $clientName = Auth::check() ? Auth::user()->name : trim($request->client_name);

        $updateData = [
            'status' => 'submitted',
            'submitted_by_name' => $clientName,
            'submitted_at' => Carbon::now(),
        ];

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $updateData['file_path'] = $file->store('project_assets', 'public');
            $updateData['file_name'] = $file->getClientOriginalName();
            $updateData['file_size'] = $file->getSize();
        }

        if ($request->filled('external_url')) {
            $updateData['external_url'] = trim($request->external_url);
        }

        if ($request->filled('client_notes')) {
            $updateData['client_notes'] = trim($request->client_notes);
        }

        $asset->update($updateData);

        // Kirim notifikasi sinkron ke obrolan proyek
        $msgContent = "📎 [Pengumpulan Aset] {$clientName} mengunggah berkas untuk: *{$asset->title}*";
        if ($asset->external_url) {
            $msgContent .= "\nTautan: {$asset->external_url}";
        }
        if ($asset->client_notes) {
            $msgContent .= "\nCatatan: {$asset->client_notes}";
        }

        ProjectMessage::create([
            'project_id' => $project->id,
            'sender_id' => Auth::id(),
            'client_name' => Auth::check() ? null : $clientName,
            'message' => $msgContent,
            'message_type' => 'chat',
            'attachment_file' => $asset->file_path,
            'attachment_name' => $asset->file_name,
            'is_read' => false,
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            $totalAssets = $project->assetRequirements()->count();
            $submittedAssets = $project->assetRequirements()->whereIn('status', ['submitted', 'approved'])->count();
            $progress = $totalAssets > 0 ? round(($submittedAssets / $totalAssets) * 100) : 0;

            return response()->json([
                'success' => true,
                'message' => "Aset '{$asset->title}' berhasil dikirimkan!",
                'asset' => $asset->fresh(),
                'metrics' => [
                    'total' => $totalAssets,
                    'submitted' => $submittedAssets,
                    'progress' => $progress,
                ],
            ]);
        }

        return back()->with('success', "Aset '{$asset->title}' berhasil dikirimkan!");
    }

    /**
     * Tambah Permintaan Aset Baru (Bisa disesuaikan per kebutuhan proyek)
     */
    public function storeAssetRequirement(Request $request, $token)
    {
        $project = Project::where('share_token', $token)->firstOrFail();

        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'category' => ['nullable', 'string', 'max:100'],
            'is_mandatory' => ['nullable', 'boolean'],
        ]);

        $newAsset = $project->assetRequirements()->create([
            'title' => trim($request->title),
            'description' => trim($request->description),
            'category' => trim($request->category) ?: 'Umum',
            'is_mandatory' => $request->boolean('is_mandatory'),
            'status' => 'pending',
            'sort_order' => ($project->assetRequirements()->max('sort_order') ?? 0) + 1,
            'created_by' => Auth::id(),
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            $totalAssets = $project->assetRequirements()->count();
            $submittedAssets = $project->assetRequirements()->whereIn('status', ['submitted', 'approved'])->count();
            $progress = $totalAssets > 0 ? round(($submittedAssets / $totalAssets) * 100) : 0;

            return response()->json([
                'success' => true,
                'message' => 'Permintaan aset baru berhasil ditambahkan.',
                'asset' => $newAsset,
                'metrics' => [
                    'total' => $totalAssets,
                    'submitted' => $submittedAssets,
                    'progress' => $progress,
                ],
            ]);
        }

        return back()->with('success', 'Permintaan aset baru berhasil ditambahkan.');
    }

    /**
     * Hapus Permintaan Aset
     */
    public function deleteAssetRequirement(Request $request, $token, ProjectAssetRequirement $asset)
    {
        $project = Project::where('share_token', $token)->firstOrFail();

        if ($asset->project_id !== $project->id) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'error' => 'Aset tidak ditemukan.'], 404);
            }

            return back()->with('error', 'Aset tidak ditemukan.');
        }

        $title = $asset->title;
        if ($asset->file_path && Storage::disk('public')->exists($asset->file_path)) {
            Storage::disk('public')->delete($asset->file_path);
        }
        $asset->delete();

        if ($request->expectsJson() || $request->ajax()) {
            $totalAssets = $project->assetRequirements()->count();
            $submittedAssets = $project->assetRequirements()->whereIn('status', ['submitted', 'approved'])->count();
            $progress = $totalAssets > 0 ? round(($submittedAssets / $totalAssets) * 100) : 0;

            return response()->json([
                'success' => true,
                'message' => "Permintaan aset '{$title}' telah dihapus.",
                'metrics' => [
                    'total' => $totalAssets,
                    'submitted' => $submittedAssets,
                    'progress' => $progress,
                ],
            ]);
        }

        return back()->with('success', "Permintaan aset '{$title}' telah dihapus.");
    }

    /**
     * Toggle Approval Aset oleh Tim / Klien
     */
    public function toggleAssetApproval(Request $request, $token, ProjectAssetRequirement $asset)
    {
        $project = Project::where('share_token', $token)->firstOrFail();

        if ($asset->project_id !== $project->id) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'error' => 'Aset tidak ditemukan.'], 404);
            }

            return back()->with('error', 'Aset tidak ditemukan.');
        }

        $isCurrentlyApproved = ($asset->status === 'approved');
        $newStatus = $isCurrentlyApproved
            ? ($asset->file_path || $asset->external_url || $asset->client_notes ? 'submitted' : 'pending')
            : 'approved';

        $asset->update([
            'status' => $newStatus,
            'reviewed_by' => $newStatus === 'approved' ? Auth::id() : null,
            'reviewed_at' => $newStatus === 'approved' ? Carbon::now() : null,
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $newStatus === 'approved' ? 'Aset disetujui!' : 'Status persetujuan dibatalkan.',
                'asset' => $asset->fresh(),
            ]);
        }

        return back()->with('success', $newStatus === 'approved' ? 'Aset disetujui!' : 'Status persetujuan dibatalkan.');
    }

    /**
     * Buat Sesi Aktivitas Baru
     */
    public function storeSession(Request $request, $token)
    {
        $project = Project::where('share_token', $token)->firstOrFail();

        $validated = $request->validate([
            'session_title' => ['required', 'string', 'max:255'],
            'activity_type' => ['required', 'string', 'max:100'],
            'session_date' => ['nullable', 'date'],
            'summary' => ['nullable', 'string', 'max:2000'],
        ]);

        $session = $project->clientActivitySessions()->create([
            'session_title' => $validated['session_title'],
            'activity_type' => $validated['activity_type'],
            'session_date' => $validated['session_date'] ?? now()->toDateString(),
            'summary' => $validated['summary'] ?? null,
            'status' => 'active',
            'findings' => [],
            'todos' => [],
            'action_plans' => [],
            'approval_requests' => [],
            'client_tasks' => [],
            'client_notes' => [],
            'created_by' => Auth::id() ?? $project->created_by,
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Sesi aktivitas berhasil dibuat.',
                'session' => $session,
            ]);
        }

        return redirect()->route('client.portal.show', ['token' => $token, 'session_id' => $session->id])
            ->with('success', 'Sesi aktivitas baru berhasil dibuat!');
    }

    /**
     * Perbarui Status Sesi (active, completed, archived)
     */
    public function updateSessionStatus(Request $request, $token, ClientActivitySession $session)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        abort_if($session->project_id !== $project->id, 404);

        $status = $request->validate([
            'status' => ['required', 'string', 'in:active,completed,archived'],
        ])['status'];

        $session->update(['status' => $status]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Status sesi diperbarui.', 'session' => $session]);
        }

        return redirect()->route('client.portal.show', ['token' => $token, 'session_id' => $session->id])
            ->with('success', 'Status sesi aktivitas diperbarui!');
    }

    /**
     * Tambah Temuan & Dokumen pada Sesi
     */
    public function storeSessionFinding(Request $request, $token, ClientActivitySession $session)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        abort_if($session->project_id !== $project->id, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'severity' => ['required', 'string', 'in:rendah,sedang,tinggi,kritis'],
            'document_name' => ['nullable', 'string', 'max:255'],
            'document_link' => ['nullable', 'string', 'max:1000'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $findings = $session->findings ?? [];
        $findings[] = [
            'id' => 'find_'.Str::random(8),
            'title' => $validated['title'],
            'severity' => $validated['severity'],
            'document_name' => $validated['document_name'] ?: 'Dokumen Referensi',
            'document_link' => $validated['document_link'] ?? null,
            'note' => $validated['note'] ?? null,
            'created_at' => now()->format('d M Y H:i'),
        ];

        $session->update(['findings' => $findings]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Temuan berhasil dicatat.', 'findings' => $findings]);
        }

        return redirect()->route('client.portal.show', ['token' => $token, 'session_id' => $session->id])
            ->with('success', 'Temuan kendala & dokumen berhasil ditambahkan!');
    }

    /**
     * Tambah To-Do / Kendala pada Sesi
     */
    public function storeSessionTodo(Request $request, $token, ClientActivitySession $session)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        abort_if($session->project_id !== $project->id, 404);

        $validated = $request->validate([
            'task' => ['required', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'in:pending,in_progress,completed'],
        ]);

        $todos = $session->todos ?? [];
        $todos[] = [
            'id' => 'todo_'.Str::random(8),
            'task' => $validated['task'],
            'status' => $validated['status'] ?? 'pending',
            'completed_at' => ($validated['status'] ?? 'pending') === 'completed' ? now()->format('d M Y H:i') : null,
            'completed_by' => ($validated['status'] ?? 'pending') === 'completed' ? (Auth::user()?->name ?? ($project->client_name ?? 'Klien')) : null,
        ];

        $session->update(['todos' => $todos]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'To-do kendala berhasil ditambahkan.', 'todos' => $todos]);
        }

        return redirect()->route('client.portal.show', ['token' => $token, 'session_id' => $session->id])
            ->with('success', 'To-do kendala baru berhasil ditambahkan!');
    }

    /**
     * Toggle / Update Status To-Do
     */
    public function toggleSessionTodo(Request $request, $token, ClientActivitySession $session, $todoId)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        abort_if($session->project_id !== $project->id, 404);

        $todos = $session->todos ?? [];
        $targetStatus = $request->input('status');
        $userName = Auth::user()?->name ?? ($project->client_name ?? 'Klien');

        $updated = false;
        foreach ($todos as &$todo) {
            if ($todo['id'] === $todoId) {
                if ($targetStatus) {
                    $todo['status'] = $targetStatus;
                } else {
                    $todo['status'] = match ($todo['status']) {
                        'pending' => 'in_progress',
                        'in_progress' => 'completed',
                        'completed' => 'pending',
                        default => 'completed',
                    };
                }

                if ($todo['status'] === 'completed') {
                    $todo['completed_at'] = now()->format('d M Y H:i');
                    $todo['completed_by'] = $userName;
                } else {
                    $todo['completed_at'] = null;
                    $todo['completed_by'] = null;
                }
                $updated = true;
                break;
            }
        }
        unset($todo);

        if ($updated) {
            $session->update(['todos' => $todos]);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Status to-do berhasil diperbarui.', 'todos' => $todos]);
        }

        return redirect()->route('client.portal.show', ['token' => $token, 'session_id' => $session->id])
            ->with('success', 'Status kendala / to-do berhasil diperbarui!');
    }

    /**
     * Tambah Rencana Tindak Lanjut (Phased Plan)
     */
    public function storeSessionActionPlan(Request $request, $token, ClientActivitySession $session)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        abort_if($session->project_id !== $project->id, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'target_phase' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', 'string', 'in:planned,in_progress,completed'],
        ]);

        $plans = $session->action_plans ?? [];
        $nextStep = count($plans) + 1;

        $plans[] = [
            'id' => 'plan_'.Str::random(8),
            'step_number' => $nextStep,
            'title' => $validated['title'],
            'target_phase' => $validated['target_phase'] ?: ('Tahap '.$nextStep),
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'] ?? 'planned',
        ];

        $session->update(['action_plans' => $plans]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Rencana tindak lanjut berhasil ditambahkan.', 'action_plans' => $plans]);
        }

        return redirect()->route('client.portal.show', ['token' => $token, 'session_id' => $session->id])
            ->with('success', 'Rencana tindak lanjut berhasil ditambahkan!');
    }

    /**
     * Update Status Rencana Tindak Lanjut
     */
    public function updateSessionActionPlanStatus(Request $request, $token, ClientActivitySession $session, $planId)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        abort_if($session->project_id !== $project->id, 404);

        $status = $request->validate([
            'status' => ['required', 'string', 'in:planned,in_progress,completed'],
        ])['status'];

        $plans = $session->action_plans ?? [];
        foreach ($plans as &$plan) {
            if ($plan['id'] === $planId) {
                $plan['status'] = $status;
                break;
            }
        }
        unset($plan);

        $session->update(['action_plans' => $plans]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Status rencana tindak lanjut diperbarui.', 'action_plans' => $plans]);
        }

        return redirect()->route('client.portal.show', ['token' => $token, 'session_id' => $session->id])
            ->with('success', 'Status tahapan tindak lanjut diperbarui!');
    }

    /**
     * Minta Persetujuan (Embed Approval Request)
     */
    public function storeSessionApprovalRequest(Request $request, $token, ClientActivitySession $session)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        abort_if($session->project_id !== $project->id, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:1500'],
        ]);

        $approvals = $session->approval_requests ?? [];
        $approvals[] = [
            'id' => 'appr_'.Str::random(8),
            'title' => $validated['title'],
            'description' => $validated['description'],
            'requested_by' => Auth::user()?->name ?? 'Tim Yoimo',
            'status' => 'pending',
            'client_feedback' => null,
            'responded_at' => null,
            'responded_by' => null,
        ];

        $session->update(['approval_requests' => $approvals]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Permintaan persetujuan berhasil dibuat.', 'approval_requests' => $approvals]);
        }

        return redirect()->route('client.portal.show', ['token' => $token, 'session_id' => $session->id])
            ->with('success', 'Permintaan persetujuan customer berhasil disematkan!');
    }

    /**
     * Respon Persetujuan oleh Klien (ACC atau Minta Penyesuaian)
     */
    public function respondSessionApproval(Request $request, $token, ClientActivitySession $session, $approvalId)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        abort_if($session->project_id !== $project->id, 404);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:approved,revision'],
            'client_name' => ['nullable', 'string', 'max:100'],
            'client_feedback' => ['nullable', 'string', 'max:1000'],
        ]);

        $clientName = Auth::user()?->name ?? ($validated['client_name'] ?: ($project->client_name ?? 'Klien'));
        $approvals = $session->approval_requests ?? [];
        $targetTitle = 'Persetujuan';

        foreach ($approvals as &$appr) {
            if ($appr['id'] === $approvalId) {
                $appr['status'] = $validated['status'];
                $appr['client_feedback'] = $validated['client_feedback'] ?? null;
                $appr['responded_at'] = now()->format('d M Y H:i');
                $appr['responded_by'] = $clientName;
                $targetTitle = $appr['title'];
                break;
            }
        }
        unset($appr);

        $session->update(['approval_requests' => $approvals]);

        $msg = $validated['status'] === 'approved'
            ? "Berhasil! {$targetTitle} telah Anda SETUJUI (ACC). Tim kami akan segera menindaklanjuti."
            : "Catatan penyesuaian untuk {$targetTitle} telah dikirim ke tim manajemen.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $msg, 'approval_requests' => $approvals]);
        }

        return redirect()->route('client.portal.show', ['token' => $token, 'session_id' => $session->id])
            ->with('success', $msg);
    }

    /**
     * Tugaskan Sesuatu ke Klien
     */
    public function storeSessionClientTask(Request $request, $token, ClientActivitySession $session)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        abort_if($session->project_id !== $project->id, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'instruction' => ['required', 'string', 'max:1500'],
            'action_link' => ['nullable', 'string', 'max:1000'],
            'link_label' => ['nullable', 'string', 'max:100'],
            'deadline' => ['nullable', 'string', 'max:100'],
        ]);

        $tasks = $session->client_tasks ?? [];
        $tasks[] = [
            'id' => 'ctask_'.Str::random(8),
            'title' => $validated['title'],
            'instruction' => $validated['instruction'],
            'action_link' => $validated['action_link'] ?? null,
            'link_label' => $validated['link_label'] ?: 'Buka Tautan / Dokumen',
            'deadline' => $validated['deadline'] ?? null,
            'status' => 'pending',
            'completed_at' => null,
            'client_note' => null,
        ];

        $session->update(['client_tasks' => $tasks]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Tugas untuk klien berhasil dibuat.', 'client_tasks' => $tasks]);
        }

        return redirect()->route('client.portal.show', ['token' => $token, 'session_id' => $session->id])
            ->with('success', 'Tugas khusus untuk klien berhasil ditambahkan!');
    }

    /**
     * Klien Menyelesaikan Tugas
     */
    public function completeSessionClientTask(Request $request, $token, ClientActivitySession $session, $taskId)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        abort_if($session->project_id !== $project->id, 404);

        $validated = $request->validate([
            'client_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $tasks = $session->client_tasks ?? [];
        $taskTitle = 'Tugas';
        foreach ($tasks as &$task) {
            if ($task['id'] === $taskId) {
                $task['status'] = 'completed';
                $task['completed_at'] = now()->format('d M Y H:i');
                $task['client_note'] = $validated['client_note'] ?? null;
                $taskTitle = $task['title'];
                break;
            }
        }
        unset($task);

        $session->update(['client_tasks' => $tasks]);

        $msg = "Terima kasih! {$taskTitle} telah berhasil ditandai selesai.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $msg, 'client_tasks' => $tasks]);
        }

        return redirect()->route('client.portal.show', ['token' => $token, 'session_id' => $session->id])
            ->with('success', $msg);
    }

    /**
     * Tambah Catatan & Panduan pada Sesi (di luar chat)
     */
    public function storeSessionNote(Request $request, $token, ClientActivitySession $session)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        abort_if($session->project_id !== $project->id, 404);

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:2000'],
            'author_name' => ['nullable', 'string', 'max:100'],
        ]);

        $isMgmt = Auth::check();
        $authorName = $isMgmt ? Auth::user()->name : ($validated['author_name'] ?: ($project->client_name ?? 'Klien'));
        $role = $isMgmt ? 'management' : 'client';

        $notes = $session->client_notes ?? [];
        $notes[] = [
            'id' => 'note_'.Str::random(8),
            'author_name' => $authorName,
            'role' => $role,
            'content' => $validated['content'],
            'created_at' => now()->format('d M Y H:i'),
        ];

        $session->update(['client_notes' => $notes]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Catatan berhasil ditambahkan.', 'client_notes' => $notes]);
        }

        return redirect()->route('client.portal.show', ['token' => $token, 'session_id' => $session->id])
            ->with('success', 'Catatan & panduan berhasil ditambahkan ke sesi ini!');
    }

    /**
     * Edit / Update Sesi Aktivitas
     */
    public function updateSession(Request $request, $token, ClientActivitySession $session)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        abort_if($session->project_id !== $project->id, 404);

        $validated = $request->validate([
            'session_title' => ['required', 'string', 'max:255'],
            'activity_type' => ['required', 'string', 'max:100'],
            'session_date' => ['nullable', 'date'],
            'status' => ['nullable', 'string', 'in:active,completed,archived'],
            'summary' => ['nullable', 'string', 'max:2000'],
        ]);

        $session->update($validated);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Sesi aktivitas berhasil diperbarui.', 'session' => $session]);
        }

        return redirect()->route('client.portal.show', ['token' => $token, 'session_id' => $session->id])
            ->with('success', 'Sesi aktivitas berhasil diperbarui!');
    }

    /**
     * Hapus Sesi Aktivitas
     */
    public function deleteSession(Request $request, $token, ClientActivitySession $session)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        abort_if($session->project_id !== $project->id, 404);

        $title = $session->session_title;
        $session->delete();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => "Sesi '{$title}' berhasil dihapus."]);
        }

        return redirect()->route('client.portal.show', ['token' => $token])
            ->with('success', "Sesi '{$title}' telah berhasil dihapus!");
    }

    /**
     * Update Temuan & Dokumen
     */
    public function updateSessionFinding(Request $request, $token, ClientActivitySession $session, $findingId)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        abort_if($session->project_id !== $project->id, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'severity' => ['required', 'string', 'in:rendah,sedang,tinggi,kritis'],
            'document_name' => ['nullable', 'string', 'max:255'],
            'document_link' => ['nullable', 'string', 'max:1000'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $findings = $session->findings ?? [];
        foreach ($findings as &$f) {
            if ($f['id'] === $findingId) {
                $f['title'] = $validated['title'];
                $f['severity'] = $validated['severity'];
                $f['document_name'] = $validated['document_name'] ?: 'Dokumen Referensi';
                $f['document_link'] = $validated['document_link'] ?? null;
                $f['note'] = $validated['note'] ?? null;
                break;
            }
        }
        unset($f);

        $session->update(['findings' => $findings]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Temuan berhasil diperbarui.', 'findings' => $findings]);
        }

        return redirect()->route('client.portal.show', ['token' => $token, 'session_id' => $session->id])
            ->with('success', 'Temuan kendala berhasil diperbarui!');
    }

    /**
     * Hapus Temuan & Dokumen
     */
    public function deleteSessionFinding(Request $request, $token, ClientActivitySession $session, $findingId)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        abort_if($session->project_id !== $project->id, 404);

        $findings = collect($session->findings ?? [])->reject(fn ($item) => $item['id'] === $findingId)->values()->all();
        $session->update(['findings' => $findings]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Temuan berhasil dihapus.', 'findings' => $findings]);
        }

        return redirect()->route('client.portal.show', ['token' => $token, 'session_id' => $session->id])
            ->with('success', 'Temuan kendala berhasil dihapus!');
    }

    /**
     * Update To-Do Kendala
     */
    public function updateSessionTodo(Request $request, $token, ClientActivitySession $session, $todoId)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        abort_if($session->project_id !== $project->id, 404);

        $validated = $request->validate([
            'task' => ['required', 'string', 'max:255'],
            'status' => ['required', 'string', 'in:pending,in_progress,completed'],
        ]);

        $todos = $session->todos ?? [];
        foreach ($todos as &$todo) {
            if ($todo['id'] === $todoId) {
                $todo['task'] = $validated['task'];
                $todo['status'] = $validated['status'];
                if ($validated['status'] === 'completed' && empty($todo['completed_at'])) {
                    $todo['completed_at'] = now()->format('d M Y H:i');
                    $todo['completed_by'] = Auth::user()?->name ?? ($project->client_name ?? 'Klien');
                } elseif ($validated['status'] !== 'completed') {
                    $todo['completed_at'] = null;
                    $todo['completed_by'] = null;
                }
                break;
            }
        }
        unset($todo);

        $session->update(['todos' => $todos]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'To-do berhasil diperbarui.', 'todos' => $todos]);
        }

        return redirect()->route('client.portal.show', ['token' => $token, 'session_id' => $session->id])
            ->with('success', 'To-do kendala berhasil diperbarui!');
    }

    /**
     * Hapus To-Do Kendala
     */
    public function deleteSessionTodo(Request $request, $token, ClientActivitySession $session, $todoId)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        abort_if($session->project_id !== $project->id, 404);

        $todos = collect($session->todos ?? [])->reject(fn ($item) => $item['id'] === $todoId)->values()->all();
        $session->update(['todos' => $todos]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'To-do berhasil dihapus.', 'todos' => $todos]);
        }

        return redirect()->route('client.portal.show', ['token' => $token, 'session_id' => $session->id])
            ->with('success', 'To-do kendala berhasil dihapus!');
    }

    /**
     * Update Rencana Tindak Lanjut (Plan Tahapan)
     */
    public function updateSessionActionPlan(Request $request, $token, ClientActivitySession $session, $planId)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        abort_if($session->project_id !== $project->id, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'target_phase' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', 'string', 'in:planned,in_progress,completed'],
        ]);

        $plans = $session->action_plans ?? [];
        foreach ($plans as &$plan) {
            if ($plan['id'] === $planId) {
                $plan['title'] = $validated['title'];
                $plan['target_phase'] = $validated['target_phase'] ?: $plan['target_phase'];
                $plan['description'] = $validated['description'] ?? null;
                $plan['status'] = $validated['status'];
                break;
            }
        }
        unset($plan);

        $session->update(['action_plans' => $plans]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Tahapan berhasil diperbarui.', 'action_plans' => $plans]);
        }

        return redirect()->route('client.portal.show', ['token' => $token, 'session_id' => $session->id])
            ->with('success', 'Tahapan rencana tindak lanjut berhasil diperbarui!');
    }

    /**
     * Hapus Rencana Tindak Lanjut
     */
    public function deleteSessionActionPlan(Request $request, $token, ClientActivitySession $session, $planId)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        abort_if($session->project_id !== $project->id, 404);

        $plans = collect($session->action_plans ?? [])->reject(fn ($item) => $item['id'] === $planId)->values()->all();
        $session->update(['action_plans' => $plans]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Tahapan berhasil dihapus.', 'action_plans' => $plans]);
        }

        return redirect()->route('client.portal.show', ['token' => $token, 'session_id' => $session->id])
            ->with('success', 'Tahapan rencana berhasil dihapus!');
    }

    /**
     * Update Permintaan Persetujuan (ACC)
     */
    public function updateSessionApprovalRequest(Request $request, $token, ClientActivitySession $session, $approvalId)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        abort_if($session->project_id !== $project->id, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:1500'],
            'status' => ['nullable', 'string', 'in:pending,approved,revision'],
        ]);

        $approvals = $session->approval_requests ?? [];
        foreach ($approvals as &$appr) {
            if ($appr['id'] === $approvalId) {
                $appr['title'] = $validated['title'];
                $appr['description'] = $validated['description'];
                if (isset($validated['status'])) {
                    $appr['status'] = $validated['status'];
                    if ($validated['status'] === 'pending') {
                        $appr['responded_at'] = null;
                        $appr['responded_by'] = null;
                        $appr['client_feedback'] = null;
                    }
                }
                break;
            }
        }
        unset($appr);

        $session->update(['approval_requests' => $approvals]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Persetujuan berhasil diperbarui.', 'approval_requests' => $approvals]);
        }

        return redirect()->route('client.portal.show', ['token' => $token, 'session_id' => $session->id])
            ->with('success', 'Permintaan persetujuan berhasil diperbarui!');
    }

    /**
     * Hapus Permintaan Persetujuan
     */
    public function deleteSessionApprovalRequest(Request $request, $token, ClientActivitySession $session, $approvalId)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        abort_if($session->project_id !== $project->id, 404);

        $approvals = collect($session->approval_requests ?? [])->reject(fn ($item) => $item['id'] === $approvalId)->values()->all();
        $session->update(['approval_requests' => $approvals]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Persetujuan berhasil dihapus.', 'approval_requests' => $approvals]);
        }

        return redirect()->route('client.portal.show', ['token' => $token, 'session_id' => $session->id])
            ->with('success', 'Permintaan persetujuan berhasil dihapus!');
    }

    /**
     * Update Tugas Khusus Klien
     */
    public function updateSessionClientTask(Request $request, $token, ClientActivitySession $session, $taskId)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        abort_if($session->project_id !== $project->id, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'instruction' => ['required', 'string', 'max:1500'],
            'action_link' => ['nullable', 'string', 'max:1000'],
            'link_label' => ['nullable', 'string', 'max:100'],
            'deadline' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'in:pending,completed'],
        ]);

        $tasks = $session->client_tasks ?? [];
        foreach ($tasks as &$task) {
            if ($task['id'] === $taskId) {
                $task['title'] = $validated['title'];
                $task['instruction'] = $validated['instruction'];
                $task['action_link'] = $validated['action_link'] ?? null;
                $task['link_label'] = $validated['link_label'] ?: 'Buka Tautan / Dokumen';
                $task['deadline'] = $validated['deadline'] ?? null;
                if (isset($validated['status'])) {
                    $task['status'] = $validated['status'];
                    if ($validated['status'] === 'pending') {
                        $task['completed_at'] = null;
                        $task['client_note'] = null;
                    }
                }
                break;
            }
        }
        unset($task);

        $session->update(['client_tasks' => $tasks]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Tugas klien berhasil diperbarui.', 'client_tasks' => $tasks]);
        }

        return redirect()->route('client.portal.show', ['token' => $token, 'session_id' => $session->id])
            ->with('success', 'Tugas klien berhasil diperbarui!');
    }

    /**
     * Hapus Tugas Khusus Klien
     */
    public function deleteSessionClientTask(Request $request, $token, ClientActivitySession $session, $taskId)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        abort_if($session->project_id !== $project->id, 404);

        $tasks = collect($session->client_tasks ?? [])->reject(fn ($item) => $item['id'] === $taskId)->values()->all();
        $session->update(['client_tasks' => $tasks]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Tugas berhasil dihapus.', 'client_tasks' => $tasks]);
        }

        return redirect()->route('client.portal.show', ['token' => $token, 'session_id' => $session->id])
            ->with('success', 'Tugas klien berhasil dihapus!');
    }

    /**
     * Update Catatan & Panduan Sesi
     */
    public function updateSessionNote(Request $request, $token, ClientActivitySession $session, $noteId)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        abort_if($session->project_id !== $project->id, 404);

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:2000'],
        ]);

        $notes = $session->client_notes ?? [];
        foreach ($notes as &$note) {
            if ($note['id'] === $noteId) {
                $note['content'] = $validated['content'];
                break;
            }
        }
        unset($note);

        $session->update(['client_notes' => $notes]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Catatan berhasil diperbarui.', 'client_notes' => $notes]);
        }

        return redirect()->route('client.portal.show', ['token' => $token, 'session_id' => $session->id])
            ->with('success', 'Catatan berhasil diperbarui!');
    }

    /**
     * Hapus Catatan & Panduan Sesi
     */
    public function deleteSessionNote(Request $request, $token, ClientActivitySession $session, $noteId)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        abort_if($session->project_id !== $project->id, 404);

        $notes = collect($session->client_notes ?? [])->reject(fn ($item) => $item['id'] === $noteId)->values()->all();
        $session->update(['client_notes' => $notes]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Catatan berhasil dihapus.', 'client_notes' => $notes]);
        }

        return redirect()->route('client.portal.show', ['token' => $token, 'session_id' => $session->id])
            ->with('success', 'Catatan berhasil dihapus!');
    }
}
