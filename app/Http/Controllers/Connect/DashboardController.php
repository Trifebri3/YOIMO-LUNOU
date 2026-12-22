<?php

namespace App\Http\Controllers\Connect;

use App\Http\Controllers\Controller;
use App\Models\ConnectActivityLog;
use App\Models\ConnectMessage;
use App\Models\ConnectRevision;
use App\Models\ConnectTask;
use App\Models\ConnectWorkspace;
use App\Services\Connect\ConnectTemplateSeederService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        ConnectTemplateSeederService::ensureDefaults();

        $stats = [
            'total_revisions' => ConnectRevision::count(),
            'pending_review' => ConnectRevision::where('status', 'Pending Review')->count(),
            'in_progress' => ConnectRevision::whereIn('status', ['Reviewed', 'In Progress', 'Revision Requested'])->count(),
            'completed' => ConnectRevision::where('status', 'Completed')->count(),
            'overdue' => ConnectRevision::whereNotIn('status', ['Completed', 'Rejected'])
                ->whereNotNull('deadline')
                ->whereDate('deadline', '<', now()->toDateString())
                ->count(),
            'consultations' => ConnectRevision::where('type', 'consultation')
                ->whereNotIn('status', ['Completed', 'Rejected'])
                ->count(),
            'active_tasks' => ConnectTask::whereIn('status', ['To Do', 'In Progress', 'Blocked'])->count(),
            'failed_messages' => ConnectMessage::where('delivery_status', 'failed')->count(),
        ];

        $recentRevisions = ConnectRevision::with('workspace')
            ->latest()
            ->take(8)
            ->get();

        $recentLogs = ConnectActivityLog::with('workspace')
            ->latest()
            ->take(10)
            ->get();

        $workspaces = ConnectWorkspace::withCount(['revisions', 'tasks'])
            ->where('status', 'active')
            ->latest()
            ->take(6)
            ->get();

        return view('connect.dashboard', compact('stats', 'recentRevisions', 'recentLogs', 'workspaces'));
    }

    public function activityLogs(): View
    {
        $logs = ConnectActivityLog::with(['workspace', 'actor'])
            ->latest()
            ->paginate(30);

        return view('connect.activity-logs.index', compact('logs'));
    }
}
