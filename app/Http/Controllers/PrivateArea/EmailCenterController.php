<?php

namespace App\Http\Controllers\PrivateArea;

use App\Http\Controllers\Controller;
use App\Models\PersonalAgenda;
use App\Models\PersonalReminder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EmailCenterController extends Controller
{
    /**
     * Tampilkan Email & Follow-up Center
     */
    public function index(Request $request): View
    {
        $userId = Auth::id();

        // Email follow-up reminders
        $emailReminders = PersonalReminder::where('user_id', $userId)
            ->where('type', 'email')
            ->orderBy('is_completed', 'asc')
            ->orderBy('remind_at', 'asc')
            ->get();

        return view('private.email.index', compact('emailReminders'));
    }

    /**
     * Konversi usulan email menjadi agenda / reminder riil
     */
    public function storeProposal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'sender' => 'nullable|string|max:255',
            'action_type' => 'required|in:agenda,reminder',
            'event_date' => 'required|date',
            'start_time' => 'nullable|date_format:H:i',
            'location_name' => 'nullable|string|max:255',
            'meeting_link' => 'nullable|url',
            'description' => 'nullable|string',
        ]);

        $userId = Auth::id();

        if ($validated['action_type'] === 'agenda') {
            $agenda = PersonalAgenda::create([
                'user_id' => $userId,
                'title' => $validated['title'],
                'category' => 'Meeting',
                'start_date' => $validated['event_date'],
                'start_time' => $validated['start_time'] ?? null,
                'location_type' => ! empty($validated['meeting_link']) ? 'online' : 'offline',
                'location_name' => $validated['location_name'] ?? 'Undangan Email',
                'meeting_link' => $validated['meeting_link'] ?? null,
                'description' => ($validated['description'] ?? '')."\n(Sumber: Email dari ".($validated['sender'] ?? 'Pengirim').')',
                'status' => 'Terjadwal',
            ]);

            return redirect()->route('private.agenda.show', $agenda->id)
                ->with('success', 'Email berhasil dikonfirmasi dan dimasukkan ke Kalender!');
        }

        PersonalReminder::create([
            'user_id' => $userId,
            'title' => 'Balas Email: '.$validated['title'],
            'description' => "Pengirim: {$validated['sender']}\nCatatan: {$validated['description']}",
            'type' => 'email',
            'remind_at' => $validated['event_date'].' '.($validated['start_time'] ?? '09:00:00'),
            'priority' => 'high',
        ]);

        return redirect()->route('private.reminders.index')
            ->with('success', 'Reminder tindak lanjut email berhasil dibuat!');
    }
}
