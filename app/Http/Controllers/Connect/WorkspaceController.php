<?php

namespace App\Http\Controllers\Connect;

use App\Http\Controllers\Controller;
use App\Models\ConnectActivityLog;
use App\Models\ConnectContact;
use App\Models\ConnectWorkspace;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkspaceController extends Controller
{
    public function index(): View
    {
        $workspaces = ConnectWorkspace::with(['externalProject', 'owner'])
            ->withCount(['revisions', 'tasks', 'contacts'])
            ->latest()
            ->get();

        $activeProjects = Project::where('is_archived', false)
            ->orderBy('name')
            ->get(['id', 'name', 'client_name', 'status']);

        return view('connect.workspaces.index', compact('workspaces', 'activeProjects'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'source_type' => ['required', 'in:yoin_project,independent'],
            'external_project_id' => ['nullable', 'exists:projects,id'],
            'name' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'notify_whatsapp' => ['nullable', 'string', 'max:30'],
            'notify_email' => ['nullable', 'email', 'max:150'],
            'recipients_raw' => ['nullable', 'string'],
        ]);

        $project = null;
        if ($validated['source_type'] === 'yoin_project' && ! empty($validated['external_project_id'])) {
            $project = Project::find($validated['external_project_id']);
        }

        $name = trim((string) ($validated['name'] ?? ''));
        if ($name === '' && $project) {
            $name = $project->name;
        }
        if ($name === '') {
            return back()->withInput()->with('error', 'Nama workspace wajib diisi atau pilih project aktif YOIN.');
        }

        $recipients = $this->parseRecipients($validated['recipients_raw'] ?? '');

        $workspace = ConnectWorkspace::create([
            'owner_id' => $request->user()->id,
            'name' => $name,
            'source_type' => $validated['source_type'],
            'external_project_id' => $project?->id,
            'description' => $validated['description'] ?? null,
            'status' => 'active',
            'notify_whatsapp' => ! empty($validated['notify_whatsapp']) ? ConnectContact::normalizePhone($validated['notify_whatsapp']) : null,
            'notify_email' => $validated['notify_email'] ?? null,
            'notification_recipients' => $recipients,
        ]);

        ConnectActivityLog::record(
            action: 'workspace_created',
            description: "Workspace komunikasi '{$workspace->name}' dibuat.",
            workspaceId: $workspace->id,
            entityType: 'ConnectWorkspace',
            entityId: $workspace->id,
            actor: $request->user(),
        );

        return back()->with('success', "Workspace '{$workspace->name}' berhasil dibuat.");
    }

    public function update(Request $request, ConnectWorkspace $workspace): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', 'in:active,archived'],
            'notify_whatsapp' => ['nullable', 'string', 'max:30'],
            'notify_email' => ['nullable', 'email', 'max:150'],
            'recipients_raw' => ['nullable', 'string'],
        ]);

        $workspace->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'],
            'notify_whatsapp' => ! empty($validated['notify_whatsapp']) ? ConnectContact::normalizePhone($validated['notify_whatsapp']) : null,
            'notify_email' => $validated['notify_email'] ?? null,
            'notification_recipients' => $this->parseRecipients($validated['recipients_raw'] ?? ''),
        ]);

        ConnectActivityLog::record(
            action: 'workspace_updated',
            description: "Workspace '{$workspace->name}' diperbarui.",
            workspaceId: $workspace->id,
            entityType: 'ConnectWorkspace',
            entityId: $workspace->id,
            actor: $request->user(),
        );

        return back()->with('success', "Workspace '{$workspace->name}' berhasil diperbarui.");
    }

    public function destroy(Request $request, ConnectWorkspace $workspace): RedirectResponse
    {
        $name = $workspace->name;
        $workspace->delete();

        ConnectActivityLog::record(
            action: 'workspace_deleted',
            description: "Workspace '{$name}' dihapus.",
            actor: $request->user(),
        );

        return back()->with('success', "Workspace '{$name}' berhasil dihapus.");
    }

    /**
     * Parse lines of "Name, Phone, Email" into structured recipient entries.
     *
     * @return array<int, array{name: string, phone: ?string, email: ?string}>
     */
    protected function parseRecipients(string $raw): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($raw)) ?: [];
        $result = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode(',', $line));
            $result[] = [
                'name' => $parts[0] ?? 'Penerima',
                'phone' => ! empty($parts[1]) ? ConnectContact::normalizePhone($parts[1]) : null,
                'email' => $parts[2] ?? null,
            ];
        }

        return $result;
    }
}
