<?php

namespace App\Http\Controllers\PrivateArea;

use App\Http\Controllers\Controller;
use App\Models\PersonalAgenda;
use App\Models\PersonalNote;
use App\Models\PersonalReminder;
use App\Models\PersonalTask;
use App\Models\PersonalTrip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OverviewController extends Controller
{
    /**
     * Tampilkan Personal Dashboard Overview
     */
    public function index(Request $request): View
    {
        $userId = Auth::id();
        $todayStr = now()->toDateString();

        // 1. Agendas Hari Ini & Mendatang
        $todayAgendas = PersonalAgenda::where('user_id', $userId)
            ->whereDate('start_date', $todayStr)
            ->orderBy('start_time', 'asc')
            ->get();

        $upcomingAgendas = PersonalAgenda::where('user_id', $userId)
            ->whereDate('start_date', '>', $todayStr)
            ->orderBy('start_date', 'asc')
            ->orderBy('start_time', 'asc')
            ->take(5)
            ->get();

        // 2. Actionable Reminders yang Aktif
        $activeReminders = PersonalReminder::where('user_id', $userId)
            ->where('is_completed', false)
            ->with('agenda')
            ->orderBy('remind_at', 'asc')
            ->take(6)
            ->get();

        // 3. Tugas Pribadi Aktif
        $pendingTasks = PersonalTask::where('user_id', $userId)
            ->where('status', '!=', 'Completed')
            ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END, due_date ASC')
            ->take(6)
            ->get();

        // 4. Catatan & Meeting Journal Terbaru
        $recentNotes = PersonalNote::where('user_id', $userId)
            ->with('agenda')
            ->orderBy('is_pinned', 'desc')
            ->latest()
            ->take(4)
            ->get();

        // 5. Trip / Travel Terdekat
        $activeTrip = PersonalTrip::where('user_id', $userId)
            ->whereIn('status', ['Planned', 'Ongoing'])
            ->orderBy('start_date', 'asc')
            ->with('expenses')
            ->first();

        // 6. Ringkasan Metrik
        $stats = [
            'today_agendas_count' => $todayAgendas->count(),
            'upcoming_reminders_count' => $activeReminders->count(),
            'pending_tasks_count' => PersonalTask::where('user_id', $userId)->where('status', '!=', 'Completed')->count(),
            'total_notes_count' => PersonalNote::where('user_id', $userId)->count(),
            'active_trips_count' => PersonalTrip::where('user_id', $userId)->whereIn('status', ['Planned', 'Ongoing'])->count(),
        ];

        return view('private.overview', compact(
            'todayAgendas',
            'upcomingAgendas',
            'activeReminders',
            'pendingTasks',
            'recentNotes',
            'activeTrip',
            'stats'
        ));
    }
}
