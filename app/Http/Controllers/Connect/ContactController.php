<?php

namespace App\Http\Controllers\Connect;

use App\Http\Controllers\Controller;
use App\Models\ConnectActivityLog;
use App\Models\ConnectContact;
use App\Models\ConnectWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function index(Request $request): View
    {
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

        return view('connect.contacts.index', compact('contacts', 'workspaces'));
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
