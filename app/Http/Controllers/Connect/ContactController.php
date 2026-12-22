<?php

namespace App\Http\Controllers\Connect;

use App\Http\Controllers\Controller;
use App\Models\ConnectActivityLog;
use App\Models\ConnectContact;
use App\Models\ConnectTemplate;
use App\Models\ConnectWorkspace;
use App\Services\Connect\ConnectNotificationService;
use App\Services\Connect\ConnectTemplateSeederService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function __construct(
        protected ConnectNotificationService $notifications,
    ) {}

    public function index(Request $request): View
    {
        ConnectTemplateSeederService::ensureDefaults();

        $query = ConnectContact::with('workspace')->latest();

        if ($request->filled('workspace_id')) {
            $query->where('workspace_id', $request->integer('workspace_id'));
        }
        if ($request->filled('search')) {
            $term = '%'.$request->string('search').'%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('role_label', 'like', $term);
            });
        }

        $contacts = $query->paginate(25)->withQueryString();
        $workspaces = ConnectWorkspace::where('status', 'active')->orderBy('name')->get();
        $templates = ConnectTemplate::where('is_active', true)->orderBy('channel')->orderBy('name')->get(['id', 'name', 'channel', 'subject', 'body', 'event_type']);

        return view('connect.contacts.index', compact('contacts', 'workspaces', 'templates'));
    }

    public function sendChat(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'channel' => ['required', 'in:whatsapp,email,both'],
            'recipient_name' => ['required', 'string', 'max:150'],
            'recipient_phone' => ['nullable', 'string', 'max:30'],
            'recipient_email' => ['nullable', 'email', 'max:150'],
            'subject' => ['nullable', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:4000'],
            'contact_id' => ['nullable', 'exists:connect_contacts,id'],
            'workspace_id' => ['nullable', 'exists:connect_workspaces,id'],
            'revision_id' => ['nullable', 'exists:connect_revisions,id'],
        ]);

        $sentChannels = [];

        if (in_array($validated['channel'], ['whatsapp', 'both'], true)) {
            $phone = ConnectContact::normalizePhone($validated['recipient_phone'] ?? '');
            if ($phone === '') {
                return back()->with('error', 'Nomor WhatsApp penerima wajib diisi untuk mengirim via WhatsApp.');
            }
            $msg = $this->notifications->queueMessage(
                channel: 'whatsapp',
                recipient: $phone,
                content: $validated['message'],
                subject: $validated['subject'] ?? null,
                workspaceId: $validated['workspace_id'] ?? null,
                revisionId: $validated['revision_id'] ?? null,
                contactId: $validated['contact_id'] ?? null,
                sync: true,
            );
            if ($msg->delivery_status === 'failed') {
                return back()->with('error', 'Gagal kirim WhatsApp: '.($msg->error_message ?: 'Cek token Fonnte di Pengaturan.'));
            }
            $sentChannels[] = 'WhatsApp';
        }

        if (in_array($validated['channel'], ['email', 'both'], true)) {
            $email = trim((string) ($validated['recipient_email'] ?? ''));
            if ($email === '') {
                return back()->with('error', 'Alamat Email penerima wajib diisi untuk mengirim via Email.');
            }
            $msg = $this->notifications->queueMessage(
                channel: 'email',
                recipient: $email,
                content: $validated['message'],
                subject: $validated['subject'] ?: '[YOIN Connect] Pesan dari Tim YOIN',
                workspaceId: $validated['workspace_id'] ?? null,
                revisionId: $validated['revision_id'] ?? null,
                contactId: $validated['contact_id'] ?? null,
                sync: true,
            );
            if ($msg->delivery_status === 'failed') {
                return back()->with('error', 'Gagal kirim Email: '.($msg->error_message ?: 'Cek konfigurasi SMTP.'));
            }
            $sentChannels[] = 'Email';
        }

        ConnectActivityLog::record(
            action: 'direct_chat_sent',
            description: 'Pesan langsung ('.implode(' & ', $sentChannels).") dikirim ke {$validated['recipient_name']}.",
            workspaceId: $validated['workspace_id'] ?? null,
            entityType: ! empty($validated['revision_id']) ? 'ConnectRevision' : 'ConnectContact',
            entityId: $validated['revision_id'] ?? $validated['contact_id'] ?? null,
            actor: $request->user(),
        );

        return back()->with('success', 'Pesan berhasil dikirim ke '.$validated['recipient_name'].' via '.implode(' & ', $sentChannels).'.');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'workspace_id' => ['nullable', 'exists:connect_workspaces,id'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'role_label' => ['nullable', 'string', 'max:60'],
            'prefer_whatsapp' => ['nullable', 'boolean'],
            'prefer_email' => ['nullable', 'boolean'],
            'quiet_hours_start' => ['nullable', 'string', 'max:10'],
            'quiet_hours_end' => ['nullable', 'string', 'max:10'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $contact = ConnectContact::create([
            'workspace_id' => $validated['workspace_id'] ?? null,
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'role_label' => $validated['role_label'] ?? null,
            'is_active' => true,
            'prefer_whatsapp' => $request->boolean('prefer_whatsapp', true),
            'prefer_email' => $request->boolean('prefer_email', false),
            'quiet_hours_start' => $validated['quiet_hours_start'] ?? null,
            'quiet_hours_end' => $validated['quiet_hours_end'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        ConnectActivityLog::record(
            action: 'contact_created',
            description: "Kontak '{$contact->name}' ({$contact->phone}) ditambahkan.",
            workspaceId: $contact->workspace_id,
            entityType: 'ConnectContact',
            entityId: $contact->id,
            actor: $request->user(),
        );

        return back()->with('success', "Kontak '{$contact->name}' berhasil ditambahkan.");
    }

    public function update(Request $request, ConnectContact $contact): RedirectResponse
    {
        $validated = $request->validate([
            'workspace_id' => ['nullable', 'exists:connect_workspaces,id'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'role_label' => ['nullable', 'string', 'max:60'],
            'is_active' => ['nullable', 'boolean'],
            'prefer_whatsapp' => ['nullable', 'boolean'],
            'prefer_email' => ['nullable', 'boolean'],
            'quiet_hours_start' => ['nullable', 'string', 'max:10'],
            'quiet_hours_end' => ['nullable', 'string', 'max:10'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $contact->update([
            'workspace_id' => $validated['workspace_id'] ?? null,
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'role_label' => $validated['role_label'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'prefer_whatsapp' => $request->boolean('prefer_whatsapp', true),
            'prefer_email' => $request->boolean('prefer_email', false),
            'quiet_hours_start' => $validated['quiet_hours_start'] ?? null,
            'quiet_hours_end' => $validated['quiet_hours_end'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', "Kontak '{$contact->name}' berhasil diperbarui.");
    }

    public function destroy(Request $request, ConnectContact $contact): RedirectResponse
    {
        $name = $contact->name;
        $contact->delete();

        ConnectActivityLog::record(
            action: 'contact_deleted',
            description: "Kontak '{$name}' dihapus.",
            actor: $request->user(),
        );

        return back()->with('success', "Kontak '{$name}' berhasil dihapus.");
    }
}
