<?php

namespace App\Services\Connect;

use App\Models\ConnectActivityLog;
use App\Models\ConnectContact;
use App\Models\ConnectConversation;
use App\Models\ConnectIntegration;
use App\Models\ConnectMessage;
use App\Models\ConnectRevision;
use App\Models\ConnectWorkspace;
use App\Models\Project;
use Carbon\Carbon;

class DigiServiceBotEngine
{
    public function __construct(
        protected ConnectNotificationService $notifications,
    ) {}

    /**
     * Process an incoming message from WhatsApp (or the Simulator).
     *
     * @return array{reply: ?string, revision: ?ConnectRevision, step: string}
     */
    public function handleIncoming(
        string $rawPhone,
        string $rawMessage,
        ?string $senderName = null,
        ?string $providerMessageId = null,
        bool $isSimulation = false,
    ): array {
        $phone = ConnectContact::normalizePhone($rawPhone);
        $text = trim($rawMessage);
        $upper = strtoupper($text);
        $lower = strtolower($text);

        $integration = ConnectIntegration::fonnte();
        $trigger = strtolower(trim($integration->bot_trigger ?: '/digiservice'));

        $contact = ConnectContact::where('phone', $phone)->first();

        $conversation = ConnectConversation::firstOrCreate(
            ['phone' => $phone],
            [
                'contact_id' => $contact?->id,
                'current_step' => 'idle',
                'session_data' => [],
                'last_interaction_at' => now(),
            ]
        );

        if ($contact && $conversation->contact_id !== $contact->id) {
            $conversation->update(['contact_id' => $contact->id]);
        }

        // Log inbound message
        if (! $isSimulation) {
            ConnectMessage::create([
                'workspace_id' => $conversation->workspace_id,
                'contact_id' => $contact?->id,
                'direction' => 'inbound',
                'channel' => 'whatsapp',
                'recipient' => $phone,
                'content' => $text,
                'provider_id' => $providerMessageId,
                'delivery_status' => 'received',
                'sent_at' => now(),
            ]);
        }

        // Expire stale session (2 hours)
        if ($conversation->current_step !== 'idle' && $conversation->isExpired()) {
            $conversation->resetSession();
        }

        // Global commands
        if ($upper === 'BATAL' || $upper === 'CANCEL') {
            $conversation->resetSession();

            return [
                'reply' => "Sesi layanan telah dibatalkan. Ketik *{$trigger}* kapan saja untuk memulai kembali.",
                'revision' => null,
                'step' => 'idle',
            ];
        }

        if ($upper === 'BANTUAN' || $upper === 'HELP') {
            return [
                'reply' => $this->helpMessage($trigger),
                'revision' => null,
                'step' => $conversation->current_step,
            ];
        }

        if ($lower === $trigger || $upper === 'MENU' || $upper === 'ULANGI') {
            $conversation->update([
                'current_step' => 'awaiting_menu',
                'flow_type' => null,
                'session_data' => [
                    'sender_name_hint' => $contact?->name ?: $senderName,
                ],
                'last_interaction_at' => now(),
                'expires_at' => now()->addHours(2),
            ]);

            return [
                'reply' => $this->mainMenuMessage(),
                'revision' => null,
                'step' => 'awaiting_menu',
            ];
        }

        // If idle and message is NOT the trigger, ignore politely in real WA (avoid replying to personal chats!)
        if ($conversation->current_step === 'idle') {
            if ($isSimulation) {
                return [
                    'reply' => "Bot sedang idle. Ketik *{$trigger}* untuk memunculkan menu layanan DigiService.",
                    'revision' => null,
                    'step' => 'idle',
                ];
            }

            return [
                'reply' => null,
                'revision' => null,
                'step' => 'idle',
            ];
        }

        // Update interaction timestamp
        $conversation->update([
            'last_interaction_at' => now(),
            'expires_at' => now()->addHours(2),
        ]);

        return match ($conversation->current_step) {
            'awaiting_menu' => $this->handleMenuSelection($conversation, $text),
            'awaiting_name' => $this->handleNameInput($conversation, $text),
            'awaiting_project' => $this->handleProjectSelection($conversation, $text),
            'awaiting_section' => $this->handleSectionInput($conversation, $text),
            'awaiting_description' => $this->handleDescriptionInput($conversation, $text),
            'awaiting_consultation_schedule' => $this->handleConsultationSchedule($conversation, $text),
            'awaiting_consultation_format' => $this->handleConsultationFormat($conversation, $text),
            'awaiting_priority' => $this->handlePriorityInput($conversation, $text),
            'awaiting_deadline' => $this->handleDeadlineInput($conversation, $text),
            default => [
                'reply' => $this->mainMenuMessage(),
                'revision' => null,
                'step' => 'awaiting_menu',
            ],
        };
    }

    protected function handleMenuSelection(ConnectConversation $conversation, string $text): array
    {
        $choice = trim($text);

        if ($choice === '5') {
            $conversation->resetSession();

            return [
                'reply' => $this->statusLookupMessage($conversation->phone),
                'revision' => null,
                'step' => 'idle',
            ];
        }

        $flowMap = [
            '1' => 'consultation',
            '2' => 'revision',
            '3' => 'complaint',
            '4' => 'other',
        ];

        if (! isset($flowMap[$choice])) {
            return [
                'reply' => "Pilihan tidak dikenali. Silakan balas dengan angka *1*, *2*, *3*, *4*, atau *5*.\n\nKetik *BATAL* untuk membatalkan.",
                'revision' => null,
                'step' => 'awaiting_menu',
            ];
        }

        $flow = $flowMap[$choice];
        $data = $conversation->session_data ?? [];
        $data['flow_type'] = $flow;

        // If contact already exists with a name, we can still confirm or ask name cleanly
        $existingName = $conversation->contact?->name;
        if (! empty($existingName)) {
            $data['sender_name'] = $existingName;
            $projectPrompt = $this->buildProjectListPrompt($data);
            $conversation->update([
                'flow_type' => $flow,
                'current_step' => 'awaiting_project',
                'session_data' => $data,
            ]);

            $flowLabel = ConnectRevision::TYPES[$flow];

            return [
                'reply' => "Baik *{$existingName}*, Anda memilih layanan *{$flowLabel}*.\n\n{$projectPrompt}",
                'revision' => null,
                'step' => 'awaiting_project',
            ];
        }

        $conversation->update([
            'flow_type' => $flow,
            'current_step' => 'awaiting_name',
            'session_data' => $data,
        ]);

        $flowLabel = ConnectRevision::TYPES[$flow];

        return [
            'reply' => "Baik! Anda memilih *{$flowLabel}*.\nSilakan masukkan *Nama Lengkap* Anda:",
            'revision' => null,
            'step' => 'awaiting_name',
        ];
    }

    protected function handleNameInput(ConnectConversation $conversation, string $text): array
    {
        if (mb_strlen($text) < 2) {
            return [
                'reply' => 'Nama terlalu singkat. Mohon masukkan *Nama Lengkap* Anda:',
                'revision' => null,
                'step' => 'awaiting_name',
            ];
        }

        $data = $conversation->session_data ?? [];
        $data['sender_name'] = $text;

        $projectPrompt = $this->buildProjectListPrompt($data);

        $conversation->update([
            'current_step' => 'awaiting_project',
            'session_data' => $data,
        ]);

        return [
            'reply' => "Terima kasih, *{$text}*!\n\n{$projectPrompt}",
            'revision' => null,
            'step' => 'awaiting_project',
        ];
    }

    protected function handleProjectSelection(ConnectConversation $conversation, string $text): array
    {
        $data = $conversation->session_data ?? [];
        $options = $data['project_options'] ?? [];
        $selectedWorkspaceId = null;
        $selectedProjectName = $text;

        if (ctype_digit($text) && isset($options[(int) $text])) {
            $opt = $options[(int) $text];
            $selectedWorkspaceId = $opt['workspace_id'] ?? null;
            $selectedProjectName = $opt['name'];
        }

        $data['workspace_id'] = $selectedWorkspaceId;
        $data['project_name'] = $selectedProjectName;

        $flow = $conversation->flow_type ?: ($data['flow_type'] ?? 'revision');

        if ($flow === 'other') {
            $data['work_section'] = 'Umum / Lainnya';
            $conversation->update([
                'workspace_id' => $selectedWorkspaceId,
                'current_step' => 'awaiting_description',
                'session_data' => $data,
            ]);

            return [
                'reply' => "Project: *{$selectedProjectName}*\n\nSilakan tuliskan detail kebutuhan, pertanyaan, atau pesan yang ingin Anda sampaikan:",
                'revision' => null,
                'step' => 'awaiting_description',
            ];
        }

        $conversation->update([
            'workspace_id' => $selectedWorkspaceId,
            'current_step' => 'awaiting_section',
            'session_data' => $data,
        ]);

        $sectionPrompt = match ($flow) {
            'consultation' => "Project: *{$selectedProjectName}*\n\nApa *topik / agenda utama* yang ingin Anda konsultasikan?",
            'complaint' => "Project: *{$selectedProjectName}*\n\nPada *bagian / fitur apa* kendala atau aduan terjadi?",
            default => "Project: *{$selectedProjectName}*\n\n*Bagian pekerjaan apa* yang ingin diajukan perbaikan/revisi? (Contoh: Dashboard Monitoring, Halaman Login)",
        };

        return [
            'reply' => $sectionPrompt,
            'revision' => null,
            'step' => 'awaiting_section',
        ];
    }

    protected function handleSectionInput(ConnectConversation $conversation, string $text): array
    {
        $data = $conversation->session_data ?? [];
        $data['work_section'] = $text;
        $flow = $conversation->flow_type ?: 'revision';

        if ($flow === 'consultation') {
            $conversation->update([
                'current_step' => 'awaiting_consultation_schedule',
                'session_data' => $data,
            ]);

            return [
                'reply' => "Topik tercatat: *{$text}*.\n\nSilakan tentukan *usulan jadwal agenda* (hari, tanggal, dan jam).\nContoh: _Senin, 28 Desember 2026 pukul 14:00 WIB_",
                'revision' => null,
                'step' => 'awaiting_consultation_schedule',
            ];
        }

        $conversation->update([
            'current_step' => 'awaiting_description',
            'session_data' => $data,
        ]);

        $descPrompt = $flow === 'complaint'
            ? 'Silakan jelaskan *detail aduan atau kendala* yang Anda alami:'
            : 'Silakan jelaskan *detail perbaikan / revisi* yang diinginkan:';

        return [
            'reply' => $descPrompt,
            'revision' => null,
            'step' => 'awaiting_description',
        ];
    }

    protected function handleConsultationSchedule(ConnectConversation $conversation, string $text): array
    {
        $data = $conversation->session_data ?? [];
        $data['consultation_schedule'] = $text;

        $conversation->update([
            'current_step' => 'awaiting_consultation_format',
            'session_data' => $data,
        ]);

        return [
            'reply' => "Jadwal diusulkan: *{$text}*.\n\nPilih *format konsultasi* yang diinginkan:\n1️⃣ Online (Zoom / Google Meet)\n2️⃣ Offline (Tatap Muka)\n3️⃣ Chat / Telepon WhatsApp",
            'revision' => null,
            'step' => 'awaiting_consultation_format',
        ];
    }

    protected function handleConsultationFormat(ConnectConversation $conversation, string $text): array
    {
        $formats = [
            '1' => 'Online (Zoom / Google Meet)',
            '2' => 'Offline (Tatap Muka)',
            '3' => 'Chat / Telepon WhatsApp',
        ];

        $format = $formats[trim($text)] ?? trim($text);
        $data = $conversation->session_data ?? [];
        $data['consultation_format'] = $format;

        $conversation->update([
            'current_step' => 'awaiting_description',
            'session_data' => $data,
        ]);

        return [
            'reply' => "Format: *{$format}*.\n\nTerakhir, silakan tuliskan *catatan / gambaran singkat* hal yang ingin dibahas dalam sesi konsultasi:",
            'revision' => null,
            'step' => 'awaiting_description',
        ];
    }

    protected function handleDescriptionInput(ConnectConversation $conversation, string $text): array
    {
        $data = $conversation->session_data ?? [];
        $data['description'] = $text;
        $flow = $conversation->flow_type ?: 'revision';

        // Consultation and Other complete immediately after description
        if (in_array($flow, ['consultation', 'other'], true)) {
            $data['priority'] = 'Medium';

            return $this->finalizeSubmission($conversation, $data);
        }

        // Revision and Complaint ask Priority
        $conversation->update([
            'current_step' => 'awaiting_priority',
            'session_data' => $data,
        ]);

        return [
            'reply' => "Pilih tingkat *Prioritas / Urgensi*:\n1️⃣ Low\n2️⃣ Medium\n3️⃣ High\n4️⃣ Urgent",
            'revision' => null,
            'step' => 'awaiting_priority',
        ];
    }

    protected function handlePriorityInput(ConnectConversation $conversation, string $text): array
    {
        $map = [
            '1' => 'Low',
            '2' => 'Medium',
            '3' => 'High',
            '4' => 'Urgent',
            'low' => 'Low',
            'medium' => 'Medium',
            'high' => 'High',
            'urgent' => 'Urgent',
        ];

        $priority = $map[strtolower(trim($text))] ?? null;
        if (! $priority) {
            return [
                'reply' => 'Mohon pilih prioritas dengan membalas angka *1* (Low), *2* (Medium), *3* (High), atau *4* (Urgent):',
                'revision' => null,
                'step' => 'awaiting_priority',
            ];
        }

        $data = $conversation->session_data ?? [];
        $data['priority'] = $priority;
        $flow = $conversation->flow_type ?: 'revision';

        if ($flow === 'complaint') {
            return $this->finalizeSubmission($conversation, $data);
        }

        $conversation->update([
            'current_step' => 'awaiting_deadline',
            'session_data' => $data,
        ]);

        return [
            'reply' => "Prioritas: *{$priority}*.\n\nApakah ada *target deadline*? Ketik tanggal (contoh: _2026-12-30_ atau _30 Desember 2026_), atau balas *Tidak* jika tidak ada.",
            'revision' => null,
            'step' => 'awaiting_deadline',
        ];
    }

    protected function handleDeadlineInput(ConnectConversation $conversation, string $text): array
    {
        $data = $conversation->session_data ?? [];
        $lower = strtolower(trim($text));

        if (! in_array($lower, ['tidak', 'no', '-', 'ga', 'gak', 'tidak ada'], true)) {
            try {
                $data['deadline'] = Carbon::parse($text)->toDateString();
            } catch (\Throwable) {
                $data['deadline'] = null;
                $data['deadline_note'] = $text;
            }
        }

        return $this->finalizeSubmission($conversation, $data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{reply: string, revision: ConnectRevision, step: string}
     */
    protected function finalizeSubmission(ConnectConversation $conversation, array $data): array
    {
        $flow = $conversation->flow_type ?: ($data['flow_type'] ?? 'revision');
        $senderName = $data['sender_name'] ?? 'Pengguna WhatsApp';

        // Ensure contact exists in connect_contacts
        $contact = $conversation->contact ?: ConnectContact::firstOrCreate(
            ['phone' => $conversation->phone],
            [
                'workspace_id' => $data['workspace_id'] ?? null,
                'name' => $senderName,
                'role_label' => 'WhatsApp User',
                'is_active' => true,
                'prefer_whatsapp' => true,
            ]
        );

        $description = (string) ($data['description'] ?? '-');
        if (! empty($data['deadline_note'])) {
            $description .= "\n\n[Catatan Deadline: {$data['deadline_note']}]";
        }

        $revision = ConnectRevision::create([
            'workspace_id' => $data['workspace_id'] ?? null,
            'contact_id' => $contact->id,
            'sender_name' => $senderName,
            'sender_phone' => $conversation->phone,
            'sender_email' => $contact->email,
            'project_name' => $data['project_name'] ?? 'Umum',
            'type' => $flow,
            'work_section' => $data['work_section'] ?? null,
            'description' => $description,
            'priority' => $data['priority'] ?? 'Medium',
            'status' => 'Pending Review',
            'deadline' => $data['deadline'] ?? null,
            'consultation_schedule' => $data['consultation_schedule'] ?? null,
            'consultation_format' => $data['consultation_format'] ?? null,
            'source' => 'whatsapp_bot',
        ]);

        ConnectActivityLog::record(
            action: 'bot_submission_created',
            description: "Laporan {$revision->ticket_code} ({$revision->type_label}) diterima via WhatsApp Bot dari {$senderName}.",
            workspaceId: $revision->workspace_id,
            entityType: 'ConnectRevision',
            entityId: $revision->id,
            metadata: ['phone' => $conversation->phone, 'type' => $flow],
        );

        // Notify admins/workspace recipients via Queue (WhatsApp + Email)
        $this->notifications->notifyAdminsOfNewSubmission($revision);

        $conversation->resetSession();

        $summaryLines = [
            '✅ *Laporan Berhasil Dicatat di YOIN Connect!*',
            '',
            "• Kode Tiket: *{$revision->ticket_code}*",
            "• Layanan: *{$revision->type_label}*",
            "• Nama: {$revision->sender_name}",
            "• Project: {$revision->project_name}",
        ];

        if ($revision->work_section) {
            $summaryLines[] = "• Bagian/Topik: {$revision->work_section}";
        }
        if ($revision->consultation_schedule) {
            $summaryLines[] = "• Jadwal Agenda: {$revision->consultation_schedule}";
        }
        if ($revision->consultation_format) {
            $summaryLines[] = "• Format: {$revision->consultation_format}";
        }
        if ($revision->deadline) {
            $summaryLines[] = "• Deadline: {$revision->deadline->translatedFormat('d F Y')}";
        }

        $summaryLines[] = "• Prioritas: {$revision->priority}";
        $summaryLines[] = "• Status: *{$revision->status}*";
        $summaryLines[] = '';
        $summaryLines[] = 'Tim kami telah menerima notifikasi dan akan segera meninjau laporan Anda. Anda akan mendapat pembaruan otomatis saat status berubah.';
        $summaryLines[] = '_Ketik /digiservice kapan saja untuk layanan lainnya._';

        return [
            'reply' => implode("\n", $summaryLines),
            'revision' => $revision,
            'step' => 'idle',
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function buildProjectListPrompt(array &$data): string
    {
        $options = [];
        $index = 1;

        $workspaces = ConnectWorkspace::where('status', 'active')->orderBy('name')->take(8)->get();
        foreach ($workspaces as $ws) {
            $options[$index] = [
                'workspace_id' => $ws->id,
                'name' => $ws->name,
            ];
            $index++;
        }

        // Also include active YOIN projects not yet linked to a workspace
        $linkedIds = $workspaces->pluck('external_project_id')->filter()->all();
        $activeProjects = Project::where('is_archived', false)
            ->whereNotIn('id', $linkedIds)
            ->orderBy('name')
            ->take(max(0, 10 - count($options)))
            ->get();

        foreach ($activeProjects as $proj) {
            $options[$index] = [
                'workspace_id' => null,
                'name' => $proj->name,
            ];
            $index++;
        }

        $options[$index] = [
            'workspace_id' => null,
            'name' => 'Umum / Project Lainnya',
        ];

        $data['project_options'] = $options;

        $lines = ['Silakan pilih *Project / Workspace* (balas dengan angka atau ketik nama project):'];
        foreach ($options as $num => $opt) {
            $lines[] = "{$num}. {$opt['name']}";
        }

        return implode("\n", $lines);
    }

    protected function statusLookupMessage(string $phone): string
    {
        $revisions = ConnectRevision::where('sender_phone', $phone)
            ->latest()
            ->take(5)
            ->get();

        if ($revisions->isEmpty()) {
            return "Belum ditemukan riwayat laporan dari nomor Anda.\nKetik */digiservice* untuk membuat laporan baru.";
        }

        $lines = ['📋 *Status Laporan Terakhir Anda:*', ''];
        foreach ($revisions as $rev) {
            $lines[] = "• *{$rev->ticket_code}* — {$rev->type_label}";
            $lines[] = "  Project: {$rev->project_name} | Status: *{$rev->status}*";
        }
        $lines[] = '';
        $lines[] = '_Ketik /digiservice untuk kembali ke menu utama._';

        return implode("\n", $lines);
    }

    protected function mainMenuMessage(): string
    {
        return implode("\n", [
            'Halo! Selamat datang di *YOIN Connect — DigiService* 👋',
            'Ada yang bisa kami bantu hari ini? Balas dengan angka:',
            '',
            '1️⃣ *Konsultasi Langsung* (Jadwal agenda & topik)',
            '2️⃣ *Perbaikan / Revisi* (Pengajuan revisi pekerjaan)',
            '3️⃣ *Aduan atau Kendala* (Laporan hambatan / bug)',
            '4️⃣ *Lainnya* (Pertanyaan atau kebutuhan umum)',
            '5️⃣ *Cek Status Laporan*',
            '',
            '_Perintah cepat: MENU · BATAL · ULANGI · BANTUAN_',
        ]);
    }

    protected function helpMessage(string $trigger): string
    {
        return implode("\n", [
            'ℹ️ *Panduan YOIN Connect Bot*',
            '',
            "• *{$trigger}* — Memulai layanan DigiService",
            '• *MENU* — Menampilkan ulang menu utama',
            '• *ULANGI* — Mengulang sesi dari awal',
            '• *BATAL* — Membatalkan sesi aktif',
            '• *BANTUAN* — Menampilkan panduan ini',
        ]);
    }
}
