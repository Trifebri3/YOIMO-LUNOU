<?php

namespace App\Http\Controllers\Connect;

use App\Http\Controllers\Controller;
use App\Models\ConnectActivityLog;
use App\Models\ConnectRevision;
use App\Models\ConnectTask;
use App\Models\ConnectWorkspace;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $query = ConnectTask::with(['workspace', 'revision', 'assignee'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('workspace_id')) {
            $query->where('workspace_id', $request->integer('workspace_id'));
        }

        $tasks = $query->paginate(20)->withQueryString();
        $workspaces = ConnectWorkspace::where('status', 'active')->orderBy('name')->get();
        $revisions = ConnectRevision::whereNotIn('status', ['Completed', 'Rejected'])->latest()->take(30)->get();
        $users = User::orderBy('name')->get(['id', 'name', 'email']);

        return view('connect.tasks.index', compact('tasks', 'workspaces', 'revisions', 'users'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'workspace_id' => ['nullable', 'exists:connect_workspaces,id'],
            'revision_id' => ['nullable', 'exists:connect_revisions,id'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'assignee_name' => ['nullable', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'priority' => ['required', 'in:Low,Medium,High,Urgent'],
            'deadline' => ['nullable', 'date'],
        ]);

        $assignee = ! empty($validated['assigned_to']) ? User::find($validated['assigned_to']) : null;
        $revision = ! empty($validated['revision_id']) ? ConnectRevision::find($validated['revision_id']) : null;

        $task = ConnectTask::create([
            'workspace_id' => $validated['workspace_id'] ?? $revision?->workspace_id,
            'revision_id' => $revision?->id,
            'assigned_to' => $assignee?->id,
            'assignee_name' => ($validated['assignee_name'] ?? null) ?: $assignee?->name,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'status' => 'To Do',
            'priority' => $validated['priority'],
            'deadline' => $validated['deadline'] ?? null,
            'last_updated_at' => now(),
        ]);

        ConnectActivityLog::record(
            action: 'task_created',
            description: "Task '{$task->title}' dibuat.",
            workspaceId: $task->workspace_id,
            entityType: 'ConnectTask',
            entityId: $task->id,
            actor: $request->user(),
        );

        return back()->with('success', "Task '{$task->title}' berhasil ditambahkan.");
    }

    public function updateStatus(Request $request, ConnectTask $task): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:To Do,In Progress,Blocked,Completed,Cancelled'],
        ]);

        $old = $task->status;
        $task->update([
            'status' => $validated['status'],
            'last_updated_at' => now(),
        ]);

        ConnectActivityLog::record(
            action: 'task_status_updated',
            description: "Task '{$task->title}' diubah dari {$old} menjadi {$validated['status']}.",
            workspaceId: $task->workspace_id,
            entityType: 'ConnectTask',
            entityId: $task->id,
            actor: $request->user(),
        );

        return back()->with('success', "Status task diperbarui menjadi {$validated['status']}.");
    }

    public function destroy(Request $request, ConnectTask $task): RedirectResponse
    {
        $title = $task->title;
        $task->delete();

        ConnectActivityLog::record(
            action: 'task_deleted',
            description: "Task '{$title}' dihapus.",
            actor: $request->user(),
        );

        return back()->with('success', "Task '{$title}' berhasil dihapus.");
    }
}
