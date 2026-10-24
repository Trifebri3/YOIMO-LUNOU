<?php

namespace App\Http\Controllers\PrivateArea;

use App\Http\Controllers\Controller;
use App\Models\PersonalAgenda;
use App\Models\PersonalExpense;
use App\Models\PersonalNote;
use App\Models\PersonalReminder;
use App\Models\PersonalTask;
use App\Models\PersonalTrip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettingsController extends Controller
{
    /**
     * Tampilkan Pengaturan Area Privat
     */
    public function index(Request $request): View
    {
        $user = Auth::user();

        return view('private.settings.index', compact('user'));
    }

    /**
     * Ekspor Data Pribadi (JSON Backup)
     */
    public function exportData(): StreamedResponse
    {
        $userId = Auth::id();
        $user = Auth::user();

        $data = [
            'exported_at' => now()->toIso8601String(),
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
            ],
            'agendas' => PersonalAgenda::where('user_id', $userId)->get(),
            'reminders' => PersonalReminder::where('user_id', $userId)->get(),
            'notes' => PersonalNote::where('user_id', $userId)->get(),
            'tasks' => PersonalTask::where('user_id', $userId)->get(),
            'trips' => PersonalTrip::where('user_id', $userId)->with('expenses')->get(),
            'expenses' => PersonalExpense::where('user_id', $userId)->get(),
        ];

        $filename = 'yoimo_private_backup_'.now()->format('Ymd_His').'.json';

        return response()->streamDownload(function () use ($data) {
            echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }, $filename, [
            'Content-Type' => 'application/json',
        ]);
    }
}
