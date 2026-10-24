<?php

namespace App\Http\Controllers\PrivateArea;

use App\Http\Controllers\Controller;
use App\Models\PersonalAgenda;
use App\Models\PersonalTask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TaskController extends Controller
{
    /**
     * Tampilkan Daftar Tugas Pribadi (Di Luar Proyek)
     */
    public function index(Request $request): View
    {
        $userId = Auth::id();
        $status = $request->input('status');
        $priority = $request->input('priority');

        $query = PersonalTask::where('user_id', $userId)
            ->with('agenda');

        if ($request->filled('status')) {
            $query->where('status', $status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $priority);
        }

        $tasks = $query->orderByRaw("CASE 
                WHEN status = 'In Progress' THEN 1 
                WHEN status = 'Todo' THEN 2 
                WHEN status = 'Completed' THEN 3 
                ELSE 4 END")
            ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END, due_date ASC')
            ->get();

        $myAgendas = PersonalAgenda::where('user_id', $userId)
            ->whereDate('start_date', '>=', now()->toDateString())
            ->orderBy('start_date', 'asc')
            ->get();

        $stats = [
            'total' => PersonalTask::where('user_id', $userId)->count(),
            'todo' => PersonalTask::where('user_id', $userId)->where('status', 'Todo')->count(),
            'in_progress' => PersonalTask::where('user_id', $userId)->where('status', 'In Progress')->count(),
            'completed' => PersonalTask::where('user_id', $userId)->where('status', 'Completed')->count(),
        ];

        return view('private.tasks.index', compact('tasks', 'myAgendas', 'stats', 'status', 'priority'));
    }

    /**
     * Simpan Tugas Pribadi Baru
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:Todo,In Progress,Completed',
            'priority' => 'required|in:Low,Medium,High,Urgent',
            'due_date' => 'nullable|date',
            'due_time' => 'nullable|date_format:H:i',
            'personal_agenda_id' => 'nullable|exists:personal_agendas,id',
        ]);

        PersonalTask::create([
            'user_id' => Auth::id(),
            'personal_agenda_id' => $validated['personal_agenda_id'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'],
            'priority' => $validated['priority'],
            'due_date' => $validated['due_date'] ?? null,
            'due_time' => $validated['due_time'] ?? null,
            'completed_at' => $validated['status'] === 'Completed' ? now() : null,
        ]);

        return redirect()->back()->with('success', 'Tugas pribadi berhasil dibuat.');
    }

    /**
     * Toggle Selesai
     */
    public function toggle(PersonalTask $task): RedirectResponse
    {
        $this->authorizeOwner($task);

        $isDone = $task->status === 'Completed';
        $newStatus = $isDone ? 'Todo' : 'Completed';

        $task->update([
            'status' => $newStatus,
            'completed_at' => $newStatus === 'Completed' ? now() : null,
        ]);

        return redirect()->back()->with('success', $newStatus === 'Completed' ? 'Tugas ditandai selesai!' : 'Tugas dibuka kembali.');
    }

    /**
     * Update Tugas
     */
    public function update(Request $request, PersonalTask $task): RedirectResponse
    {
        $this->authorizeOwner($task);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:Todo,In Progress,Completed',
            'priority' => 'required|in:Low,Medium,High,Urgent',
            'due_date' => 'nullable|date',
            'due_time' => 'nullable|date_format:H:i',
            'personal_agenda_id' => 'nullable|exists:personal_agendas,id',
        ]);

        $task->update([
            'personal_agenda_id' => $validated['personal_agenda_id'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'],
            'priority' => $validated['priority'],
            'due_date' => $validated['due_date'] ?? null,
            'due_time' => $validated['due_time'] ?? null,
            'completed_at' => $validated['status'] === 'Completed' ? ($task->completed_at ?? now()) : null,
        ]);

        return redirect()->back()->with('success', 'Tugas berhasil diperbarui.');
    }

    /**
     * Hapus Tugas
     */
    public function destroy(PersonalTask $task): RedirectResponse
    {
        $this->authorizeOwner($task);

        $task->delete();

        return redirect()->back()->with('success', 'Tugas berhasil dihapus.');
    }

    protected function authorizeOwner(PersonalTask $task): void
    {
        if ($task->user_id !== Auth::id()) {
            abort(403, 'Akses data privat tidak diizinkan.');
        }
    }
}
