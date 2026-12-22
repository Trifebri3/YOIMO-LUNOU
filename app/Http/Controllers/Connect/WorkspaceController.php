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
    public function index(Request $request): View
    {
        $user = $request->user();

        $workspaces = ConnectWorkspace::with(['externalProject', 'owner'])
            ->withCount(['revisions', 'tasks', 'contacts'])
            ->latest()
            ->get();

        $linkedProjectIds = $workspaces->pluck('external_project_id')->filter()->values()->all();

        $projectQuery = Project::with('company:id,company_name')
            ->where('is_archived', false)
            ->orderBy('name');

        if (! $user->isSuperAdmin()) {
            $companyIds = $user->allCompanies()->pluck('id')->all();
            $projectQuery->where(function ($q) use ($user, $companyIds) {
                if (! empty($companyIds)) {
                    $q->whereIn('company_profile_id', $companyIds);
                }
                $q->orWhere('created_by', $user->id)
                    ->orWhere('team_matrix', 'like', '%"user_id":'.$user->id.'%')
                    ->orWhere('team_matrix', 'like', '%"user_id":"'.$user->id.'"%');
            });
        }

        $activeProjects = $projectQuery->get(['id', 'name', 'client_name', 'status', 'company_profile_id']);

        $companies = $activeProjects
            ->map(fn (Project $p) => $p->company)
            ->filter()
            ->unique('id')
            ->sortBy('company_name')
            ->values();

        $projectsForPicker = $activeProjects->map(fn (Project $p) => [
            'id' => $p->id,
            'name' => $p->name,
            'client' => $p->client_name ?: ($p->company?->company_name ?: 'Internal'),
            'company_id' => $p->company_profile_id ? (string) $p->company_profile_id : '',
            'company' => $p->company?->company_name ?: 'Tanpa Unit',
            'status' => $p->status ?: 'Active',
            'linked' => in_array($p->id, $linkedProjectIds, true),
        ])->values();

        return view('connect.workspaces.index', compact('workspaces', 'activeProjects', 'projectsForPicker', 'companies'));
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
            'recipients' => ['nullable', 'array'],
            'recipients.*.name' => ['nullable', 'string', 'max:120'],
            'recipients.*.phone' => ['nullable', 'string', 'max:30'],
            'recipients.*.email' => ['nullable', 'email', 'max:150'],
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

        $recipients = ! empty($validated['recipients'])
            ? $this->normalizeRecipientRows($validated['recipients'])
            : $this->parseRecipients($validated['recipients_raw'] ?? '');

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

    /**
     * @param  array<int, array{name?: ?string, phone?: ?string, email?: ?string}>  $rows
     * @return array<int, array{name: string, phone: ?string, email: ?string}>
     */
    protected function normalizeRecipientRows(array $rows): array
    {
        $result = [];
        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $phone = ! empty($row['phone']) ? ConnectContact::normalizePhone($row['phone']) : null;
            $email = ! empty($row['email']) ? trim((string) $row['email']) : null;

            if ($name === '' && ! $phone && ! $email) {
                continue;
            }

            $result[] = [
                'name' => $name ?: 'Penerima',
                'phone' => $phone,
                'email' => $email,
            ];
        }

        return $result;
    }
}
