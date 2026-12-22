<?php

namespace App\Http\Controllers\Connect;

use App\Http\Controllers\Controller;
use App\Models\ConnectActivityLog;
use App\Models\ConnectTemplate;
use App\Models\ConnectWorkspace;
use App\Services\Connect\ConnectTemplateSeederService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TemplateController extends Controller
{
    public function index(): View
    {
        ConnectTemplateSeederService::ensureDefaults();

        $templates = ConnectTemplate::with('workspace')->orderBy('event_type')->orderBy('channel')->get();
        $workspaces = ConnectWorkspace::where('status', 'active')->orderBy('name')->get();

        return view('connect.templates.index', compact('templates', 'workspaces'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'workspace_id' => ['nullable', 'exists:connect_workspaces,id'],
            'event_type' => ['required', 'string', 'max:60'],
            'name' => ['required', 'string', 'max:150'],
            'channel' => ['required', 'in:whatsapp,email'],
            'subject' => ['nullable', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:4000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $template = ConnectTemplate::create([
            'workspace_id' => $validated['workspace_id'] ?? null,
            'event_type' => $validated['event_type'],
            'name' => $validated['name'],
            'channel' => $validated['channel'],
            'subject' => $validated['subject'] ?? null,
            'body' => $validated['body'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        ConnectActivityLog::record(
            action: 'template_created',
            description: "Template pesan '{$template->name}' dibuat.",
            workspaceId: $template->workspace_id,
            entityType: 'ConnectTemplate',
            entityId: $template->id,
            actor: $request->user(),
        );

        return back()->with('success', "Template '{$template->name}' berhasil ditambahkan.");
    }

    public function update(Request $request, ConnectTemplate $template): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'subject' => ['nullable', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:4000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $template->update([
            'name' => $validated['name'],
            'subject' => $validated['subject'] ?? null,
            'body' => $validated['body'],
            'is_active' => $request->boolean('is_active', false),
        ]);

        ConnectActivityLog::record(
            action: 'template_updated',
            description: "Template pesan '{$template->name}' diperbarui.",
            workspaceId: $template->workspace_id,
            entityType: 'ConnectTemplate',
            entityId: $template->id,
            actor: $request->user(),
        );

        return back()->with('success', "Template '{$template->name}' berhasil diperbarui.");
    }

    public function destroy(Request $request, ConnectTemplate $template): RedirectResponse
    {
        $name = $template->name;
        $template->delete();

        return back()->with('success', "Template '{$name}' berhasil dihapus.");
    }
}
