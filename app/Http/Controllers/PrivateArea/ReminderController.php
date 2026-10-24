<?php

namespace App\Http\Controllers\PrivateArea;

use App\Http\Controllers\Controller;
use App\Models\PersonalAgenda;
use App\Models\PersonalReminder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReminderController extends Controller
{
    /**
     * Tampilkan Daftar Actionable Reminders
     */
    public function index(Request $request): View
    {
        $userId = Auth::id();
        $tab = $request->input('tab', 'pending');
        $type = $request->input('type');

        $query = PersonalReminder::where('user_id', $userId)
            ->with('agenda');

        if ($tab === 'completed') {
            $query->where('is_completed', true)->latest('completed_at');
        } elseif ($tab === 'snoozed') {
            $query->where('is_completed', false)
                ->where('is_snoozed', true)
                ->orderBy('snoozed_until', 'asc');
        } else {
            // Default pending
            $query->where('is_completed', false)
                ->where(function ($q) {
                    $q->where('is_snoozed', false)
                        ->orWhereNull('snoozed_until')
                        ->orWhere('snoozed_until', '<=', now());
                })
                ->orderBy('remind_at', 'asc');
        }

        if ($request->filled('type')) {
            $query->where('type', $type);
        }

        $reminders = $query->paginate(15)->withQueryString();

        // Agendas untuk dropdown relasi
        $myAgendas = PersonalAgenda::where('user_id', $userId)
            ->whereDate('start_date', '>=', now()->toDateString())
            ->orderBy('start_date', 'asc')
            ->get();

        $stats = [
            'pending_count' => PersonalReminder::where('user_id', $userId)->where('is_completed', false)->count(),
            'due_today_count' => PersonalReminder::where('user_id', $userId)->where('is_completed', false)->whereDate('remind_at', now()->toDateString())->count(),
            'snoozed_count' => PersonalReminder::where('user_id', $userId)->where('is_completed', false)->where('is_snoozed', true)->count(),
            'completed_count' => PersonalReminder::where('user_id', $userId)->where('is_completed', true)->count(),
        ];

        return view('private.reminders.index', compact('reminders', 'myAgendas', 'stats', 'tab'));
    }

    /**
     * Simpan Reminder Baru
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:meeting,email,event,travel,note,qa,general',
            'remind_at' => 'required|date',
            'priority' => 'required|in:low,normal,high,urgent',
            'personal_agenda_id' => 'nullable|exists:personal_agendas,id',
            'action_url' => 'nullable|url|max:255',
        ]);

        PersonalReminder::create([
            'user_id' => Auth::id(),
            'personal_agenda_id' => $validated['personal_agenda_id'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'type' => $validated['type'],
            'remind_at' => $validated['remind_at'],
            'priority' => $validated['priority'],
            'action_url' => $validated['action_url'] ?? null,
        ]);

        return redirect()->back()->with('success', 'Reminder berhasil dibuat.');
    }

    /**
     * Toggle status selesai
     */
    public function toggle(PersonalReminder $reminder): RedirectResponse
    {
        $this->authorizeOwner($reminder);

        $newStatus = ! $reminder->is_completed;
        $reminder->update([
            'is_completed' => $newStatus,
            'completed_at' => $newStatus ? now() : null,
            'is_snoozed' => false,
        ]);

        return redirect()->back()->with('success', $newStatus ? 'Reminder ditandai selesai.' : 'Reminder diaktifkan kembali.');
    }

    /**
     * Tunda (Snooze) reminder
     */
    public function snooze(Request $request, PersonalReminder $reminder): RedirectResponse
    {
        $this->authorizeOwner($reminder);

        $minutes = (int) $request->input('minutes', 60);
        $snoozeTime = now()->addMinutes($minutes);

        $reminder->update([
            'is_snoozed' => true,
            'snoozed_until' => $snoozeTime,
            'remind_at' => $snoozeTime,
        ]);

        return redirect()->back()->with('success', "Reminder ditunda selama {$minutes} menit.");
    }

    /**
     * Hapus reminder
     */
    public function destroy(PersonalReminder $reminder): RedirectResponse
    {
        $this->authorizeOwner($reminder);

        $reminder->delete();

        return redirect()->back()->with('success', 'Reminder berhasil dihapus.');
    }

    protected function authorizeOwner(PersonalReminder $reminder): void
    {
        if ($reminder->user_id !== Auth::id()) {
            abort(403, 'Akses data privat tidak diizinkan.');
        }
    }
}
