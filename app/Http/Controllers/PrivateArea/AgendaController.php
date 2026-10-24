<?php

namespace App\Http\Controllers\PrivateArea;

use App\Http\Controllers\Controller;
use App\Models\PersonalAgenda;
use App\Models\PersonalReminder;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AgendaController extends Controller
{
    /**
     * Tampilkan Kalender & Daftar Agenda
     */
    public function index(Request $request): View
    {
        $userId = Auth::id();

        $selectedMonth = $request->input('month', now()->format('Y-m'));
        $categoryFilter = $request->input('category');
        $statusFilter = $request->input('status');

        $query = PersonalAgenda::where('user_id', $userId)
            ->with(['reminders', 'notes', 'tasks', 'expenses']);

        if ($request->filled('category')) {
            $query->where('category', $categoryFilter);
        }

        if ($request->filled('status')) {
            $query->where('status', $statusFilter);
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('location_name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $allAgendas = (clone $query)->orderBy('start_date', 'asc')
            ->orderBy('start_time', 'asc')
            ->get();

        // Agendas for selected month calendar
        $carbonMonth = Carbon::parse($selectedMonth.'-01');
        $startOfMonth = $carbonMonth->copy()->startOfMonth();
        $endOfMonth = $carbonMonth->copy()->endOfMonth();

        $calendarAgendas = PersonalAgenda::where('user_id', $userId)
            ->whereBetween('start_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->orderBy('start_date', 'asc')
            ->orderBy('start_time', 'asc')
            ->get();

        // Rekap ringkas
        $totalUpcoming = PersonalAgenda::where('user_id', $userId)
            ->whereDate('start_date', '>=', now()->toDateString())
            ->where('status', '!=', 'Batal')
            ->count();

        $totalCompleted = PersonalAgenda::where('user_id', $userId)
            ->where('status', 'Selesai')
            ->count();

        return view('private.agenda.index', compact(
            'allAgendas',
            'calendarAgendas',
            'selectedMonth',
            'totalUpcoming',
            'totalCompleted'
        ));
    }

    /**
     * Simpan Event / Agenda Baru
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
            'duration_minutes' => 'nullable|integer|min:0',
            'location_type' => 'required|in:offline,online,hybrid',
            'location_name' => 'nullable|string|max:255',
            'location_address' => 'nullable|string',
            'meeting_link' => 'nullable|url|max:255',
            'status' => 'required|in:Terjadwal,Berlangsung,Selesai,Batal',
            'description' => 'nullable|string',
            'prep_notes' => 'nullable|string',
            'qa_notes' => 'nullable|string',
            'estimated_cost' => 'nullable|numeric|min:0',
            'is_recurring' => 'nullable|boolean',
            'recurrence_pattern' => 'nullable|string|max:50',
            'color_tag' => 'nullable|string|max:30',
            'auto_reminders' => 'nullable|array',
            'attendees_raw' => 'nullable|string',
        ]);

        $userId = Auth::id();

        // Parse attendees if provided as multiline text: Nama, Kontak, Peran
        $attendees = [];
        if (! empty($validated['attendees_raw'])) {
            $lines = explode("\n", str_replace("\r", '', $validated['attendees_raw']));
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed !== '') {
                    $parts = array_map('trim', explode(',', $trimmed));
                    $attendees[] = [
                        'name' => $parts[0] ?? $trimmed,
                        'contact' => $parts[1] ?? '',
                        'role' => $parts[2] ?? '',
                    ];
                }
            }
        }

        // Hitung estimasi durasi otomatis jika start & end time diisi
        $durationMinutes = $validated['duration_minutes'] ?? null;
        if (! $durationMinutes && ! empty($validated['start_time']) && ! empty($validated['end_time'])) {
            $start = Carbon::parse($validated['start_time']);
            $end = Carbon::parse($validated['end_time']);
            if ($end->greaterThan($start)) {
                $durationMinutes = $start->diffInMinutes($end);
            }
        }

        $agenda = PersonalAgenda::create([
            'user_id' => $userId,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'] ?? $validated['start_date'],
            'start_time' => $validated['start_time'] ?? null,
            'end_time' => $validated['end_time'] ?? null,
            'duration_minutes' => $durationMinutes,
            'location_type' => $validated['location_type'],
            'location_name' => $validated['location_name'] ?? null,
            'location_address' => $validated['location_address'] ?? null,
            'meeting_link' => $validated['meeting_link'] ?? null,
            'status' => $validated['status'],
            'description' => $validated['description'] ?? null,
            'attendees' => $attendees,
            'prep_notes' => $validated['prep_notes'] ?? null,
            'qa_notes' => $validated['qa_notes'] ?? null,
            'estimated_cost' => $validated['estimated_cost'] ?? 0,
            'is_recurring' => $request->boolean('is_recurring'),
            'recurrence_pattern' => $validated['recurrence_pattern'] ?? null,
            'color_tag' => $validated['color_tag'] ?? 'indigo',
        ]);

        // Auto-create actionable reminders based on selection
        $autoReminders = $request->input('auto_reminders', []);
        $eventDateTime = Carbon::parse($validated['start_date'].' '.($validated['start_time'] ?? '09:00:00'));

        if (in_array('1_day', $autoReminders)) {
            PersonalReminder::create([
                'user_id' => $userId,
                'personal_agenda_id' => $agenda->id,
                'title' => "Pengingat H-1: {$agenda->title}",
                'description' => "Persiapkan berkas dan konfirmasi meeting di {$agenda->location_name}",
                'type' => 'meeting',
                'remind_at' => $eventDateTime->copy()->subDay(),
                'offset_minutes' => 1440,
                'priority' => 'high',
            ]);
        }

        if (in_array('30_min', $autoReminders)) {
            PersonalReminder::create([
                'user_id' => $userId,
                'personal_agenda_id' => $agenda->id,
                'title' => "30 Menit Menuju: {$agenda->title}",
                'description' => 'Segera bersiap menuju lokasi atau buka tautan meeting.',
                'type' => 'meeting',
                'remind_at' => $eventDateTime->copy()->subMinutes(30),
                'offset_minutes' => 30,
                'priority' => 'urgent',
            ]);
        }

        return redirect()->route('private.agenda.show', $agenda->id)
            ->with('success', 'Agenda pribadi berhasil dijadwalkan!');
    }

    /**
     * Halaman Detail Event Lengkap (Satu Agenda, Semua Kebutuhan)
     */
    public function show(PersonalAgenda $agenda): View
    {
        $this->authorizeOwner($agenda);

        $agenda->load(['reminders', 'notes', 'tasks', 'expenses']);

        return view('private.agenda.show', compact('agenda'));
    }

    /**
     * Update Data Agenda
     */
    public function update(Request $request, PersonalAgenda $agenda): RedirectResponse
    {
        $this->authorizeOwner($agenda);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
            'duration_minutes' => 'nullable|integer|min:0',
            'location_type' => 'required|in:offline,online,hybrid',
            'location_name' => 'nullable|string|max:255',
            'location_address' => 'nullable|string',
            'meeting_link' => 'nullable|url|max:255',
            'status' => 'required|in:Terjadwal,Berlangsung,Selesai,Batal',
            'description' => 'nullable|string',
            'prep_notes' => 'nullable|string',
            'qa_notes' => 'nullable|string',
            'outcome_notes' => 'nullable|string',
            'estimated_cost' => 'nullable|numeric|min:0',
            'actual_cost' => 'nullable|numeric|min:0',
            'color_tag' => 'nullable|string|max:30',
        ]);

        $agenda->update($validated);

        return redirect()->route('private.agenda.show', $agenda->id)
            ->with('success', 'Detail agenda berhasil diperbarui.');
    }

    /**
     * Hapus Agenda (Soft Delete)
     */
    public function destroy(PersonalAgenda $agenda): RedirectResponse
    {
        $this->authorizeOwner($agenda);

        $agenda->delete();

        return redirect()->route('private.agenda.index')
            ->with('success', 'Agenda telah dihapus.');
    }

    /**
     * Validasi kepemilikan data pengguna
     */
    protected function authorizeOwner(PersonalAgenda $agenda): void
    {
        if ($agenda->user_id !== Auth::id()) {
            abort(403, 'Akses data privat tidak diizinkan.');
        }
    }
}
