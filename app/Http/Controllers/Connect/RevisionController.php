<?php

namespace App\Http\Controllers\Connect;

use App\Http\Controllers\Controller;
use App\Models\ConnectActivityLog;
use App\Models\ConnectContact;
use App\Models\ConnectRevision;
use App\Models\ConnectTemplate;
use App\Models\ConnectUpdate;
use App\Models\ConnectWorkspace;
use App\Models\User;
use App\Services\Connect\ConnectNotificationService;
use App\Services\Connect\ConnectTemplateSeederService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RevisionController extends Controller
{
    public function __construct(
        protected ConnectNotificationService $notifications,
    ) {}

    public function index(Request $request): View
    {
        $query = ConnectRevision::with(['workspace', 'contact'])
            ->withCount('tasks')
            ->latest();

        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('workspace_id')) {
            $query->where('workspace_id', $request->integer('workspace_id'));
        }
        if ($request->filled('search')) {
            $term = '%'.$request->string('search').'%';
            $query->where(function ($q) use ($term) {
                $q->where('ticket_code', 'like', $term)
                    ->orWhere('sender_name', 'like', $term)
                    ->orWhere('project_name', 'like', $term)
                    ->orWhere('work_section', 'like', $term)
                    ->orWhere('description', 'like', $term);
            });
        }

        $revisions = $query->paginate(20)->withQueryString();
        $workspaces = ConnectWorkspace::where('status', 'active')->orderBy('name')->get();
        $contacts = ConnectContact::where('is_active', true)->orderBy('name')->get();

        return view('connect.revisions.index', compact('revisions', 'workspaces', 'contacts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'workspace_id' => ['nullable', 'exists:connect_workspaces,id'],
            'contact_id' => ['nullable', 'exists:connect_contacts,id'],
            'sender_name' => ['required', 'string', 'max:150'],
            'sender_phone' => ['nullable', 'string', 'max:30'],
            'sender_email' => ['nullable', 'email', 'max:150'],
            'project_name' => ['nullable', 'string', 'max:150'],
            'type' => ['required', 'in:consultation,revision,complaint,other'],
            'work_section' => ['nullable', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:4000'],
            'priority' => ['required', 'in:Low,Medium,High,Urgent'],
            'deadline' => ['nullable', 'date'],
            'consultation_schedule' => ['nullable', 'string', 'max:150'],
            'consultation_format' => ['nullable', 'string', 'max:80'],
        ]);

        $workspace = ! empty($validated['workspace_id'])
            ? ConnectWorkspace::find($validated['workspace_id'])
            : null;

        $contact = ! empty($validated['contact_id'])
            ? ConnectContact::find($validated['contact_id'])
            : null;

        $phone = ! empty($validated['sender_phone'])
            ? ConnectContact::normalizePhone($validated['sender_phone'])
            : $contact?->phone;

        $revision = ConnectRevision::create([
            'workspace_id' => $workspace?->id,
            'contact_id' => $contact?->id,
            'created_by' => $request->user()->id,
            'sender_name' => $validated['sender_name'],
            'sender_phone' => $phone,
            'sender_email' => $validated['sender_email'] ?? $contact?->email,
            'project_name' => $workspace?->name ?: ($validated['project_name'] ?: 'Umum'),
            'type' => $validated['type'],
            'work_section' => $validated['work_section'] ?? null,
            'description' => $validated['description'],
            'priority' => $validated['priority'],
            'status' => 'Pending Review',
            'deadline' => $validated['deadline'] ?? null,
            'consultation_schedule' => $validated['consultation_schedule'] ?? null,
            'consultation_format' => $validated['consultation_format'] ?? null,
            'source' => 'dashboard',
        ]);

        ConnectActivityLog::record(
            action: 'revision_created',
            description: "Laporan {$revision->ticket_code} ({$revision->type_label}) dibuat melalui dashboard.",
            workspaceId: $revision->workspace_id,
            entityType: 'ConnectRevision',
            entityId: $revision->id,
            actor: $request->user(),
        );

        $this->notifications->notifyAdminsOfNewSubmission($revision);

        return redirect()->route('connect.revisions.show', $revision)
            ->with('success', "Laporan {$revision->ticket_code} berhasil dicatat dan notifikasi telah diantrekan.");
    }

    public function show(ConnectRevision $revision): View
    {
        ConnectTemplateSeederService::ensureDefaults();

        $revision->load(['workspace', 'contact', 'tasks.assignee', 'updates.updater', 'messages']);
        $users = User::orderBy('name')->get(['id', 'name', 'email']);
        $templates = ConnectTemplate::where('is_active', true)->orderBy('channel')->orderBy('name')->get(['id', 'name', 'channel', 'subject', 'body', 'event_type']);

        return view('connect.revisions.show', compact('revision', 'users', 'templates'));
    }

    public function updateStatus(Request $request, ConnectRevision $revision): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:Pending Review,Reviewed,Revision Requested,In Progress,Completed,Rejected'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'notify_sender' => ['nullable', 'boolean'],
        ]);

        $oldStatus = $revision->status;
        $newStatus = $validated['status'];
        $notifySender = $request->boolean('notify_sender', true);

        $updateData = ['status' => $newStatus];
        if ($newStatus === 'Reviewed' && ! $revision->reviewed_at) {
            $updateData['reviewed_at'] = now();
        }
        if ($newStatus === 'Completed') {
            $updateData['completed_at'] = now();
        }

        $revision->update($updateData);

        ConnectUpdate::create([
            'revision_id' => $revision->id,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'notes' => $validated['notes'] ?? null,
            'updated_by' => $request->user()->id,
            'updated_by_name' => $request->user()->name,
            'notify_sender' => $notifySender,
        ]);

        ConnectActivityLog::record(
            action: 'revision_status_updated',
            description: "Status {$revision->ticket_code} diubah dari {$oldStatus} menjadi {$newStatus}.",
            workspaceId: $revision->workspace_id,
            entityType: 'ConnectRevision',
            entityId: $revision->id,
            actor: $request->user(),
            metadata: ['old_status' => $oldStatus, 'new_status' => $newStatus],
        );

        if ($notifySender) {
            $this->notifications->notifySenderOfStatusUpdate($revision->fresh(['workspace', 'contact']), $validated['notes'] ?? null);
        }

        return back()->with('success', "Status diperbarui menjadi {$newStatus}".($notifySender ? ' & notifikasi otomatis dikirim ke pelapor.' : '.'));
    }

    public function destroy(Request $request, ConnectRevision $revision): RedirectResponse
    {
        $code = $revision->ticket_code;
        $revision->delete();

        ConnectActivityLog::record(
            action: 'revision_deleted',
            description: "Laporan {$code} dihapus.",
            actor: $request->user(),
        );

        return redirect()->route('connect.revisions.index')
            ->with('success', "Laporan {$code} berhasil dihapus.");
    }
}
