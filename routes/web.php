<?php

use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ClientPortalController;
use App\Http\Controllers\Connect\ContactController as ConnectContactController;
use App\Http\Controllers\Connect\DashboardController as ConnectDashboardController;
use App\Http\Controllers\Connect\NotificationLogController as ConnectNotificationLogController;
use App\Http\Controllers\Connect\RevisionController as ConnectRevisionController;
use App\Http\Controllers\Connect\SettingsAndTestingController as ConnectSettingsController;
use App\Http\Controllers\Connect\TaskController as ConnectTaskController;
use App\Http\Controllers\Connect\TemplateController as ConnectTemplateController;
use App\Http\Controllers\Connect\WorkspaceController as ConnectWorkspaceController;
use App\Http\Controllers\Finance\DashboardController as FinanceDashboard;
use App\Http\Controllers\Hub\ConfigurationHubController;
use App\Http\Controllers\Hub\LinkedInStudioController;
use App\Http\Controllers\Hub\OperationalHubController;
use App\Http\Controllers\Management\ActivityLogController as ManagementActivityLogController;
use App\Http\Controllers\Management\AgendaController as ManagementAgendaController;
use App\Http\Controllers\Management\CompanyProfileController as ManagementCompanyController;
use App\Http\Controllers\Management\DashboardController as ManagementDashboard;
use App\Http\Controllers\Management\DocumentController as ManagementDocumentController;
use App\Http\Controllers\Management\ExpenseController as ManagementExpenseController;
use App\Http\Controllers\Management\LocalAIController;
use App\Http\Controllers\Management\ProjectController as ManagementProjectController;
use App\Http\Controllers\Management\RoadmapController as ManagementRoadmapController;
use App\Http\Controllers\Management\TaskController as ManagementTaskController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PrivateArea\AgendaController as PrivateAgendaController;
use App\Http\Controllers\PrivateArea\EmailCenterController as PrivateEmailCenterController;
use App\Http\Controllers\PrivateArea\FinanceController as PrivateFinanceController;
use App\Http\Controllers\PrivateArea\NoteController as PrivateNoteController;
use App\Http\Controllers\PrivateArea\OverviewController as PrivateOverviewController;
use App\Http\Controllers\PrivateArea\ReminderController as PrivateReminderController;
use App\Http\Controllers\PrivateArea\SettingsController as PrivateSettingsController;
use App\Http\Controllers\PrivateArea\TaskController as PrivateTaskController;
use App\Http\Controllers\PrivateArea\TravelController as PrivateTravelController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicAwardController;
use App\Http\Controllers\PublicCompanyController;
use App\Http\Controllers\PublicPortfolioController;
use App\Http\Controllers\PublicProjectShowcaseController;
use App\Http\Controllers\PublicTaskController;
use App\Http\Controllers\Superadmin\AISettingsController;
use App\Http\Controllers\Superadmin\CompanyProfileController as SuperadminCompanyController;
use App\Http\Controllers\Superadmin\DashboardController as SuperadminDashboard;
use App\Http\Controllers\Superadmin\UserController;
use App\Http\Controllers\User\CompanyController as UserCompanyController;
use App\Http\Controllers\User\DashboardController as UserDashboard;
use App\Http\Controllers\User\ProjectController as UserProjectController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('private.overview');
    }

    return redirect()->route('login');
});

Route::middleware(['auth', 'verified'])->get('/dashboard', function () {
    return redirect()->route('private.overview');
})->name('dashboard');

// Portofolio Publik Perusahaan
Route::get('/company/{slug}', [PublicCompanyController::class, 'show'])->name('public.company.show');

// Public User Profile & Personal Portfolio Share Link
Route::get('/u/{user}', [PublicPortfolioController::class, 'show'])->name('public.portfolio.show');

// Public Award Certificate Share Link
Route::get('/award/share/{token}', [PublicAwardController::class, 'show'])->name('public.award.show');

// Public Task Completion Share Link
Route::get('/task/share/{id}', [PublicTaskController::class, 'show'])->name('public.task.show');

// Public Project Showcase Share Link (Aman, Read-Only, Ringkasan Masalah & Solusi untuk LinkedIn / Publik)
Route::get('/showcase/project/{token}', [PublicProjectShowcaseController::class, 'show'])->name('public.project.showcase');

// Session Heartbeat & CSRF Keep-Alive (Prevents session expiry & eliminates 419 Page Expired in PWA)
Route::get('/ping', function () {
    return response()->json([
        'status' => 'ok',
        'csrf_token' => csrf_token(),
        'authenticated' => Auth::check(),
        'user' => Auth::user()?->only(['id', 'name', 'role']),
        'timestamp' => now()->timestamp,
    ]);
})->name('ping');

// Client Shared Portal Links
Route::get('/shared/project/{token}', [ClientPortalController::class, 'show'])->name('client.portal.show');
Route::post('/shared/project/{token}/ask', [ClientPortalController::class, 'submitQuestion'])->name('client.portal.ask');
Route::post('/shared/project/{token}/messages', [ClientPortalController::class, 'sendMessage'])->name('client.portal.messages.send');
Route::get('/shared/project/{token}/messages', [ClientPortalController::class, 'fetchMessages'])->name('client.portal.messages.fetch');
Route::post('/shared/project/{token}/messages/{message}/toggle-resolution', [ClientPortalController::class, 'toggleResolution'])->name('client.portal.messages.toggle-resolution');

// Client Asset Intake Routes (Customizable & Interactive)
Route::post('/shared/project/{token}/assets/{asset}/submit', [ClientPortalController::class, 'submitAssetRequirement'])->name('client.portal.assets.submit');
Route::post('/shared/project/{token}/assets', [ClientPortalController::class, 'storeAssetRequirement'])->name('client.portal.assets.store');
Route::delete('/shared/project/{token}/assets/{asset}', [ClientPortalController::class, 'deleteAssetRequirement'])->name('client.portal.assets.delete');
Route::post('/shared/project/{token}/assets/{asset}/toggle-approval', [ClientPortalController::class, 'toggleAssetApproval'])->name('client.portal.assets.toggle-approval');

// Client Activity Sessions & Collaboration Action Hub (Outside Chat)
Route::post('/shared/project/{token}/sessions', [ClientPortalController::class, 'storeSession'])->name('client.portal.sessions.store');
Route::match(['put', 'patch'], '/shared/project/{token}/sessions/{session}', [ClientPortalController::class, 'updateSession'])->name('client.portal.sessions.update');
Route::delete('/shared/project/{token}/sessions/{session}', [ClientPortalController::class, 'deleteSession'])->name('client.portal.sessions.delete');
Route::patch('/shared/project/{token}/sessions/{session}/status', [ClientPortalController::class, 'updateSessionStatus'])->name('client.portal.sessions.update-status');

Route::post('/shared/project/{token}/sessions/{session}/findings', [ClientPortalController::class, 'storeSessionFinding'])->name('client.portal.sessions.findings.store');
Route::match(['put', 'patch'], '/shared/project/{token}/sessions/{session}/findings/{findingId}', [ClientPortalController::class, 'updateSessionFinding'])->name('client.portal.sessions.findings.update');
Route::delete('/shared/project/{token}/sessions/{session}/findings/{findingId}', [ClientPortalController::class, 'deleteSessionFinding'])->name('client.portal.sessions.findings.delete');

Route::post('/shared/project/{token}/sessions/{session}/todos', [ClientPortalController::class, 'storeSessionTodo'])->name('client.portal.sessions.todos.store');
Route::match(['put', 'patch'], '/shared/project/{token}/sessions/{session}/todos/{todoId}', [ClientPortalController::class, 'updateSessionTodo'])->name('client.portal.sessions.todos.update');
Route::delete('/shared/project/{token}/sessions/{session}/todos/{todoId}', [ClientPortalController::class, 'deleteSessionTodo'])->name('client.portal.sessions.todos.delete');
Route::post('/shared/project/{token}/sessions/{session}/todos/{todoId}/toggle', [ClientPortalController::class, 'toggleSessionTodo'])->name('client.portal.sessions.todos.toggle');

Route::post('/shared/project/{token}/sessions/{session}/action-plans', [ClientPortalController::class, 'storeSessionActionPlan'])->name('client.portal.sessions.action-plans.store');
Route::match(['put', 'patch'], '/shared/project/{token}/sessions/{session}/action-plans/{planId}', [ClientPortalController::class, 'updateSessionActionPlan'])->name('client.portal.sessions.action-plans.update');
Route::delete('/shared/project/{token}/sessions/{session}/action-plans/{planId}', [ClientPortalController::class, 'deleteSessionActionPlan'])->name('client.portal.sessions.action-plans.delete');
Route::post('/shared/project/{token}/sessions/{session}/action-plans/{planId}/status', [ClientPortalController::class, 'updateSessionActionPlanStatus'])->name('client.portal.sessions.action-plans.update-status');

Route::post('/shared/project/{token}/sessions/{session}/approvals', [ClientPortalController::class, 'storeSessionApprovalRequest'])->name('client.portal.sessions.approvals.store');
Route::match(['put', 'patch'], '/shared/project/{token}/sessions/{session}/approvals/{approvalId}', [ClientPortalController::class, 'updateSessionApprovalRequest'])->name('client.portal.sessions.approvals.update');
Route::delete('/shared/project/{token}/sessions/{session}/approvals/{approvalId}', [ClientPortalController::class, 'deleteSessionApprovalRequest'])->name('client.portal.sessions.approvals.delete');
Route::post('/shared/project/{token}/sessions/{session}/approvals/{approvalId}/respond', [ClientPortalController::class, 'respondSessionApproval'])->name('client.portal.sessions.approvals.respond');

Route::post('/shared/project/{token}/sessions/{session}/client-tasks', [ClientPortalController::class, 'storeSessionClientTask'])->name('client.portal.sessions.client-tasks.store');
Route::match(['put', 'patch'], '/shared/project/{token}/sessions/{session}/client-tasks/{taskId}', [ClientPortalController::class, 'updateSessionClientTask'])->name('client.portal.sessions.client-tasks.update');
Route::delete('/shared/project/{token}/sessions/{session}/client-tasks/{taskId}', [ClientPortalController::class, 'deleteSessionClientTask'])->name('client.portal.sessions.client-tasks.delete');
Route::post('/shared/project/{token}/sessions/{session}/client-tasks/{taskId}/complete', [ClientPortalController::class, 'completeSessionClientTask'])->name('client.portal.sessions.client-tasks.complete');

Route::post('/shared/project/{token}/sessions/{session}/notes', [ClientPortalController::class, 'storeSessionNote'])->name('client.portal.sessions.notes.store');
Route::match(['put', 'patch'], '/shared/project/{token}/sessions/{session}/notes/{noteId}', [ClientPortalController::class, 'updateSessionNote'])->name('client.portal.sessions.notes.update');
Route::delete('/shared/project/{token}/sessions/{session}/notes/{noteId}', [ClientPortalController::class, 'deleteSessionNote'])->name('client.portal.sessions.notes.delete');

// 1. Superadmin Area
Route::middleware(['auth', 'verified', 'role:superadmin'])
    ->prefix('superadmin')
    ->name('superadmin.')
    ->group(function () {
        Route::get('/dashboard', [SuperadminDashboard::class, 'index'])->name('dashboard');
        Route::get('/notification-settings', [SuperadminDashboard::class, 'notificationSettings'])->name('notification-settings.index');
        Route::post('/notification-settings', [SuperadminDashboard::class, 'updateNotificationSettings'])->name('notification-settings.update');
        Route::post('/notification-settings/test-email', [SuperadminDashboard::class, 'testEmail'])->name('notification-settings.test-email');
        Route::post('/notification-settings/test-whatsapp', [SuperadminDashboard::class, 'testWhatsapp'])->name('notification-settings.test-whatsapp');
        Route::resource('users', UserController::class);
        Route::resource('company', SuperadminCompanyController::class);
    });

// AI Settings (Scoped to each user account)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/ai-settings', [AISettingsController::class, 'index'])->name('ai-settings.index');
    Route::post('/ai-settings', [AISettingsController::class, 'store'])->name('ai-settings.store');
    Route::put('/ai-settings/{aiSetting}', [AISettingsController::class, 'update'])->name('ai-settings.update');
    Route::delete('/ai-settings/{aiSetting}', [AISettingsController::class, 'destroy'])->name('ai-settings.destroy');
    Route::post('/ai-settings/{aiSetting}/activate', [AISettingsController::class, 'activate'])->name('ai-settings.activate');
    Route::post('/ai-settings/test', [AISettingsController::class, 'test'])->name('ai-settings.test');
});

// 2. Management Area (Workspace, Project, Linimasa, Tasks, & Portfolio Settings)
Route::middleware(['auth', 'verified', 'role:management,superadmin'])
    ->prefix('management')
    ->name('management.')
    ->group(function () {
        Route::get('/dashboard', [ManagementDashboard::class, 'index'])->name('dashboard');
        Route::get('/company/{company}/workspace', [ManagementCompanyController::class, 'workspace'])->name('company.workspace');
        Route::post('/company/{company}/add-user', [ManagementCompanyController::class, 'addUser'])->name('company.add-user');
        Route::delete('/company/{company}/users/{user}', [ManagementCompanyController::class, 'removeUser'])->name('company.remove-user');
        Route::get('/company/{company}/wellbeing', [ManagementCompanyController::class, 'wellbeingReport'])->name('company.wellbeing');
        Route::resource('company', ManagementCompanyController::class)->except(['create', 'store', 'destroy']);
        Route::post('/company/{company}/generate-ai', [ManagementCompanyController::class, 'generateCompanyAi'])->name('company.generate-ai');

        // AI Generator
        Route::post('/projects/generate-ai', [ManagementProjectController::class, 'generateAi'])->name('projects.generate-ai');

        // Quick Assign Team & Portfolio Settings
        Route::post('/projects/{project}/assign-team', [ManagementProjectController::class, 'assignTeam'])->name('projects.assign-team');
        Route::get('/projects/{project}/portfolio', [ManagementProjectController::class, 'editPortfolio'])->name('projects.portfolio.edit');
        Route::put('/projects/{project}/portfolio', [ManagementProjectController::class, 'updatePortfolio'])->name('projects.portfolio.update');
        Route::post('/projects/{project}/portfolio/generate-ai', [ManagementProjectController::class, 'generatePortfolioAi'])->name('projects.portfolio.generate-ai');

        // Sub-Modul Linimasa / Roadmap
        Route::post('/projects/{project}/roadmaps/generate-ai', [ManagementRoadmapController::class, 'generateRoadmapAi'])->name('projects.roadmaps.generate-ai');
        Route::post('/projects/{project}/roadmaps/suggest-objectives-ai', [ManagementRoadmapController::class, 'suggestObjectivesAi'])->name('projects.roadmaps.suggest-objectives-ai');
        Route::post('/projects/{project}/roadmaps/{roadmap}/enhance-ai', [ManagementRoadmapController::class, 'enhanceRoadmapAi'])->name('projects.roadmaps.enhance-ai');
        Route::resource('projects.roadmaps', ManagementRoadmapController::class)->except(['create', 'show', 'edit']);

        // Di dalam Route::prefix('management')->group(...)
        Route::patch('/projects/{project}/agendas/{agenda}/status', [ManagementAgendaController::class, 'updateStatus'])->name('projects.agendas.update-status');
        Route::post('/projects/{project}/agendas/generate-ai', [ManagementAgendaController::class, 'generateAgendaAi'])->name('projects.agendas.generate-ai');
        Route::post('/projects/{project}/agendas/generate-bulk-ai', [ManagementAgendaController::class, 'generateBulkAgendasAi'])->name('projects.agendas.generate-bulk-ai');
        Route::resource('projects.agendas', ManagementAgendaController::class)->except(['create', 'show', 'edit', 'update']);

        Route::post('/projects/{project}/tasks/generate-ai', [ManagementProjectController::class, 'generateTaskAi'])->name('projects.tasks.generate-ai');
        Route::post('/projects/{project}/tasks/generate-roadmap-tasks-ai', [ManagementTaskController::class, 'generateTasksAi'])->name('projects.tasks.generate-roadmap-tasks-ai');
        Route::post('/projects/{project}/tasks/add-single-ai', [ManagementTaskController::class, 'addSingleTaskAi'])->name('projects.tasks.add-single-ai');
        Route::patch('/projects/{project}/tasks/{task}/status', [ManagementTaskController::class, 'updateStatus'])->name('projects.tasks.update-status');
        Route::post('/projects/{project}/tasks/{task}/submit-report', [ManagementTaskController::class, 'submitReport'])->name('projects.tasks.submit-report');
        Route::resource('projects.tasks', ManagementTaskController::class)->except(['create', 'show', 'edit', 'update']);

        // Tasks Import/Export CSV
        Route::get('/projects/{project}/tasks-export', [ManagementTaskController::class, 'exportCsv'])->name('projects.tasks.export');
        Route::post('/projects/{project}/tasks-import', [ManagementTaskController::class, 'importCsv'])->name('projects.tasks.import');
        Route::get('/projects/{project}/tasks-template', [ManagementTaskController::class, 'downloadTemplate'])->name('projects.tasks.template');

        // Projects Import/Export CSV
        Route::get('/projects-export', [ManagementProjectController::class, 'exportCsv'])->name('projects.export');
        Route::post('/projects-import', [ManagementProjectController::class, 'importCsv'])->name('projects.import');
        Route::get('/projects-template', [ManagementProjectController::class, 'downloadTemplate'])->name('projects.template');

        // Client Portal Management
        Route::post('/projects/{project}/share-token', [ManagementProjectController::class, 'generateShareToken'])->name('projects.share-token');
        Route::post('/projects/{project}/disable-share', [ManagementProjectController::class, 'disableShareToken'])->name('projects.disable-share');
        Route::post('/projects/questions/{question}/answer', [ManagementProjectController::class, 'answerQuestion'])->name('projects.questions.answer');

        // Main Project Resource
        Route::resource('projects', ManagementProjectController::class);
        Route::post('/projects/{project}/update-status', [ManagementProjectController::class, 'updateStatus'])->name('projects.update-status');
        Route::post('/projects/{project}/update-progress', [ManagementProjectController::class, 'updateProgress'])->name('projects.update-progress');
        Route::post('/projects/{project}/toggle-archive', [ManagementProjectController::class, 'toggleArchive'])->name('projects.toggle-archive');
        Route::post('/projects/{project}/complete-and-archive', [ManagementProjectController::class, 'completeAndArchive'])->name('projects.complete-and-archive');
        Route::post('/projects/{project}/reopen', [ManagementProjectController::class, 'reopenProject'])->name('projects.reopen');
        Route::post('/ai-generate', [LocalAIController::class, 'generate'])->name('ai-generate');
        // Rute Klaim Tugas Terbuka (Claim Task)
        Route::post('/projects/{project}/tasks/{task}/claim', [ManagementTaskController::class, 'claim'])->name('projects.tasks.claim');
        Route::post('/projects/{project}/tasks/{task}/assign', [ManagementTaskController::class, 'assign'])->name('projects.tasks.assign');

        // Di dalam Route::prefix('management')->group(...)
        Route::patch('/projects/{project}/expenses/toggle-transparency', [ManagementExpenseController::class, 'toggleTransparency'])->name('projects.expenses.toggle-transparency');
        Route::resource('projects.expenses', ManagementExpenseController::class)->except(['create', 'show', 'edit', 'update']);
        Route::resource('projects.documents', ManagementDocumentController::class)->except(['create', 'edit', 'update']);
        Route::get('/projects/{project}/logs', [ManagementActivityLogController::class, 'index'])->name('projects.logs.index');
        Route::post('/projects/{project}/tasks/{task}/review', [ManagementTaskController::class, 'reviewTask'])->name('projects.tasks.review');
    });

// 3. Finance Area
Route::middleware(['auth', 'verified', 'role:finance'])
    ->prefix('finance')
    ->name('finance.')
    ->group(function () {
        Route::get('/dashboard', [FinanceDashboard::class, 'index'])->name('dashboard');
    });

// Profile Routes (Breeze)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Live WhatsApp Chat Center
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::post('/chat/send', [ChatController::class, 'send'])->name('chat.send');
    Route::get('/chat/fetch', [ChatController::class, 'fetchMessages'])->name('chat.fetch');
    Route::post('/chat/toggle-archive', [ChatController::class, 'toggleArchive'])->name('chat.toggle-archive');
    Route::post('/chat/messages/{message}/toggle-resolution', [ChatController::class, 'toggleResolution'])->name('chat.messages.toggle-resolution');

    // Floating Mascot AI Chatbot Companion
    Route::post('/chatbot/query', [ChatbotController::class, 'query'])->name('chatbot.query');

    // Notification Routes
    Route::get('/notifications/unread', [NotificationController::class, 'getUnread'])->name('notifications.unread');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.mark-read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
});

// Import statements moved to the top of the file

// 4. Regular User Area
Route::middleware(['auth', 'verified', 'role:user,finance,management,superadmin'])
    ->prefix('user')
    ->name('user.')
    ->group(function () {
        Route::get('/dashboard', [UserDashboard::class, 'index'])->name('dashboard');
        Route::post('/daily/todo', [UserDashboard::class, 'storeDailyTodo'])->name('daily.todo.store');
        Route::post('/daily/agenda', [UserDashboard::class, 'storeDailyAgenda'])->name('daily.agenda.store');
        Route::post('/daily/note', [UserDashboard::class, 'storeDailyNote'])->name('daily.note.store');
        Route::post('/daily/ai-map', [UserDashboard::class, 'aiMapDaily'])->name('daily.ai-map');
        Route::post('/daily/ai-commit', [UserDashboard::class, 'aiCommitDaily'])->name('daily.ai-commit');
        Route::get('/company/{company}/workspace', [UserCompanyController::class, 'workspace'])->name('company.workspace');

        // Workspace Proyek & Aksi Tugas Lengkap
        Route::get('/projects/{project}', [UserProjectController::class, 'show'])->name('projects.show');
        Route::post('/projects/{project}/update-progress', [UserProjectController::class, 'updateProgress'])->name('projects.update-progress');
        Route::post('/projects/{project}/discuss-ai', [UserProjectController::class, 'discussProjectAI'])->name('projects.discuss-ai');
        Route::post('/projects/{project}/tasks/{task}/claim', [UserProjectController::class, 'claimTask'])->name('projects.tasks.claim');
        Route::post('/projects/{project}/tasks/{task}/start', [UserProjectController::class, 'startTask'])->name('projects.tasks.start');
        Route::post('/projects/{project}/tasks/{task}/partial-log', [UserProjectController::class, 'logPartialProgress'])->name('projects.tasks.partial-log');
        Route::post('/projects/{project}/tasks/{task}/submit-final', [UserProjectController::class, 'submitFinal'])->name('projects.tasks.submit-final');
        Route::post('/tasks/auto-fill', [UserProjectController::class, 'autoFillTask'])->name('tasks.auto-fill');

        // Expenses CRUD for finance role
        Route::post('/projects/{project}/expenses', [UserProjectController::class, 'storeExpense'])->name('projects.expenses.store');
        Route::delete('/projects/{project}/expenses/{expense}', [UserProjectController::class, 'destroyExpense'])->name('projects.expenses.destroy');

        // Wellbeing Workspace Routes
        Route::post('/wellbeing/checkin', [UserDashboard::class, 'checkin'])->name('wellbeing.checkin');
        Route::post('/wellbeing/journal', [UserDashboard::class, 'storeJournal'])->name('wellbeing.journal');
        Route::post('/wellbeing/goal', [UserDashboard::class, 'storeGoal'])->name('wellbeing.goal');
        Route::post('/wellbeing/goal/{goal}/toggle', [UserDashboard::class, 'toggleGoal'])->name('wellbeing.toggle-goal');
        Route::delete('/wellbeing/goal/{goal}', [UserDashboard::class, 'destroyGoal'])->name('wellbeing.destroy-goal');
        Route::post('/wellbeing/left-thought', [UserDashboard::class, 'leftThought'])->name('wellbeing.left-thought');
        Route::post('/wellbeing/reflection', [UserDashboard::class, 'storeReflection'])->name('wellbeing.reflection');
        Route::get('/wellbeing/balance-report', [UserDashboard::class, 'balanceReport'])->name('wellbeing.balance-report');
        Route::post('/wellbeing/discuss', [UserDashboard::class, 'discuss'])->name('wellbeing.discuss');
        Route::post('/wellbeing/checkin-auto-fill', [UserDashboard::class, 'autoFillCheckin'])->name('wellbeing.checkin-auto-fill');
        Route::post('/wellbeing/auto-journal', [UserDashboard::class, 'autoJournal'])->name('wellbeing.auto-journal');
        Route::post('/wellbeing/award-points', [UserDashboard::class, 'awardPoints'])->name('wellbeing.award-points');
        Route::post('/wellbeing/generate-logic-quiz', [UserDashboard::class, 'generateLogicQuiz'])->name('wellbeing.generate-logic-quiz');
    });

// 5. Area Privat (Personal Life Management Workspace)
Route::middleware(['auth', 'verified'])
    ->prefix('private')
    ->name('private.')
    ->group(function () {
        // Overview / Personal Dashboard
        Route::get('/overview', [PrivateOverviewController::class, 'index'])->name('overview');

        // Kalender & Agenda
        Route::get('/agenda', [PrivateAgendaController::class, 'index'])->name('agenda.index');
        Route::post('/agenda', [PrivateAgendaController::class, 'store'])->name('agenda.store');
        Route::get('/agenda/{agenda}', [PrivateAgendaController::class, 'show'])->name('agenda.show');
        Route::put('/agenda/{agenda}', [PrivateAgendaController::class, 'update'])->name('agenda.update');
        Route::delete('/agenda/{agenda}', [PrivateAgendaController::class, 'destroy'])->name('agenda.destroy');

        // Actionable Reminders
        Route::get('/reminders', [PrivateReminderController::class, 'index'])->name('reminders.index');
        Route::post('/reminders', [PrivateReminderController::class, 'store'])->name('reminders.store');
        Route::post('/reminders/{reminder}/toggle', [PrivateReminderController::class, 'toggle'])->name('reminders.toggle');
        Route::post('/reminders/{reminder}/snooze', [PrivateReminderController::class, 'snooze'])->name('reminders.snooze');
        Route::delete('/reminders/{reminder}', [PrivateReminderController::class, 'destroy'])->name('reminders.destroy');

        // Notes & Meeting Journal
        Route::get('/notes', [PrivateNoteController::class, 'index'])->name('notes.index');
        Route::post('/notes', [PrivateNoteController::class, 'store'])->name('notes.store');
        Route::put('/notes/{note}', [PrivateNoteController::class, 'update'])->name('notes.update');
        Route::post('/notes/{note}/toggle-pin', [PrivateNoteController::class, 'togglePin'])->name('notes.toggle-pin');
        Route::delete('/notes/{note}', [PrivateNoteController::class, 'destroy'])->name('notes.destroy');

        // Personal Tasks
        Route::get('/tasks', [PrivateTaskController::class, 'index'])->name('tasks.index');
        Route::post('/tasks', [PrivateTaskController::class, 'store'])->name('tasks.store');
        Route::post('/tasks/{task}/toggle', [PrivateTaskController::class, 'toggle'])->name('tasks.toggle');
        Route::put('/tasks/{task}', [PrivateTaskController::class, 'update'])->name('tasks.update');
        Route::delete('/tasks/{task}', [PrivateTaskController::class, 'destroy'])->name('tasks.destroy');

        // Travel Planner
        Route::get('/travel', [PrivateTravelController::class, 'index'])->name('travel.index');
        Route::post('/travel', [PrivateTravelController::class, 'store'])->name('travel.store');
        Route::get('/travel/{trip}', [PrivateTravelController::class, 'show'])->name('travel.show');
        Route::post('/travel/{trip}/expenses', [PrivateTravelController::class, 'addExpense'])->name('travel.expenses.store');
        Route::delete('/travel/{trip}', [PrivateTravelController::class, 'destroy'])->name('travel.destroy');

        // Personal Finance Tracker
        Route::get('/finance', [PrivateFinanceController::class, 'index'])->name('finance.index');
        Route::post('/finance/expenses', [PrivateFinanceController::class, 'store'])->name('finance.expenses.store');
        Route::delete('/finance/expenses/{expense}', [PrivateFinanceController::class, 'destroy'])->name('finance.expenses.destroy');

        // Email Center
        Route::get('/email', [PrivateEmailCenterController::class, 'index'])->name('email.index');
        Route::post('/email/proposal', [PrivateEmailCenterController::class, 'storeProposal'])->name('email.proposal.store');

        // Pengaturan Privat
        Route::get('/settings', [PrivateSettingsController::class, 'index'])->name('settings.index');
        Route::get('/settings/export', [PrivateSettingsController::class, 'exportData'])->name('settings.export');
    });

// 6. YOIN Connect — Independent Internal Communication & Revision Management Module
Route::middleware(['auth', 'verified', 'connect.access'])
    ->prefix('connect')
    ->name('connect.')
    ->group(function () {
        Route::get('/', [ConnectDashboardController::class, 'index'])->name('dashboard');
        Route::get('/activity-logs', [ConnectDashboardController::class, 'activityLogs'])->name('activity-logs.index');

        // Workspaces & Hybrid Active YOIN Projects
        Route::get('/workspaces', [ConnectWorkspaceController::class, 'index'])->name('workspaces.index');
        Route::post('/workspaces', [ConnectWorkspaceController::class, 'store'])->name('workspaces.store');
        Route::put('/workspaces/{workspace}', [ConnectWorkspaceController::class, 'update'])->name('workspaces.update');
        Route::delete('/workspaces/{workspace}', [ConnectWorkspaceController::class, 'destroy'])->name('workspaces.destroy');

        // Revision & DigiService Inbox
        Route::get('/revisions', [ConnectRevisionController::class, 'index'])->name('revisions.index');
        Route::post('/revisions', [ConnectRevisionController::class, 'store'])->name('revisions.store');
        Route::get('/revisions/{revision}', [ConnectRevisionController::class, 'show'])->name('revisions.show');
        Route::patch('/revisions/{revision}/status', [ConnectRevisionController::class, 'updateStatus'])->name('revisions.update-status');
        Route::delete('/revisions/{revision}', [ConnectRevisionController::class, 'destroy'])->name('revisions.destroy');

        // Task Management (Independent from YOIN Core Project Tasks)
        Route::get('/tasks', [ConnectTaskController::class, 'index'])->name('tasks.index');
        Route::post('/tasks', [ConnectTaskController::class, 'store'])->name('tasks.store');
        Route::patch('/tasks/{task}/status', [ConnectTaskController::class, 'updateStatus'])->name('tasks.update-status');
        Route::delete('/tasks/{task}', [ConnectTaskController::class, 'destroy'])->name('tasks.destroy');

        // Contacts (Manual WA/Email recipients without requiring YOIN account)
        Route::get('/contacts', [ConnectContactController::class, 'index'])->name('contacts.index');
        Route::post('/contacts', [ConnectContactController::class, 'store'])->name('contacts.store');
        Route::post('/contacts/send-chat', [ConnectContactController::class, 'sendChat'])->name('contacts.send-chat');
        Route::put('/contacts/{contact}', [ConnectContactController::class, 'update'])->name('contacts.update');
        Route::delete('/contacts/{contact}', [ConnectContactController::class, 'destroy'])->name('contacts.destroy');

        // Message Templates
        Route::get('/templates', [ConnectTemplateController::class, 'index'])->name('templates.index');
        Route::post('/templates', [ConnectTemplateController::class, 'store'])->name('templates.store');
        Route::put('/templates/{template}', [ConnectTemplateController::class, 'update'])->name('templates.update');
        Route::delete('/templates/{template}', [ConnectTemplateController::class, 'destroy'])->name('templates.destroy');

        // Notification History & Retry
        Route::get('/notifications', [ConnectNotificationLogController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/{message}/retry', [ConnectNotificationLogController::class, 'retry'])->name('notifications.retry');

        // Hidden / Discreet Settings, Bot Simulator & Super Admin Feature Access Control
        Route::get('/settings', [ConnectSettingsController::class, 'index'])->name('settings.index');
        Route::post('/settings/integration', [ConnectSettingsController::class, 'updateIntegration'])->name('settings.integration.update');
        Route::post('/settings/simulate-bot', [ConnectSettingsController::class, 'simulateBot'])->name('settings.simulate-bot');
        Route::post('/settings/reset-simulator', [ConnectSettingsController::class, 'resetSimulator'])->name('settings.reset-simulator');
        Route::post('/settings/test-send', [ConnectSettingsController::class, 'testSend'])->name('settings.test-send');
        Route::post('/settings/access/{user}', [ConnectSettingsController::class, 'updateAccess'])->name('settings.access.update');
    });

// 7. Separated 3-Hub Architecture (Operasional & Konfigurasi — berlaku untuk Management & User)
Route::middleware(['auth', 'verified'])
    ->prefix('hub')
    ->name('hub.')
    ->group(function () {
        // Hub Operasional (Proyek, Komunikasi, & LinkedIn Dual-Mode Publisher)
        Route::get('/operasional', [OperationalHubController::class, 'index'])->name('operational');
        Route::post('/operasional/linkedin/publish', [OperationalHubController::class, 'publishLinkedIn'])->name('operational.linkedin.publish');
        Route::post('/operasional/linkedin/{post}/publish-now', [OperationalHubController::class, 'publishNow'])->name('operational.linkedin.publish-now');
        Route::delete('/operasional/linkedin/{post}', [OperationalHubController::class, 'destroyLinkedInPost'])->name('operational.linkedin.destroy');
        Route::post('/operasional/linkedin/generate-ai', [OperationalHubController::class, 'generateLinkedInDraft'])->name('operational.linkedin.generate-ai');

        // Dedicated Posting LinkedIn Studio (PortoPulse-style Karya, AI Voice, Data & Kanvas, Auto-Post)
        Route::get('/linkedin', [LinkedInStudioController::class, 'index'])->name('linkedin.index');
        Route::post('/linkedin/works', [LinkedInStudioController::class, 'storeWork'])->name('linkedin.works.store');
        Route::delete('/linkedin/works/{work}', [LinkedInStudioController::class, 'destroyWork'])->name('linkedin.works.destroy');
        Route::post('/linkedin/works/ai-map', [LinkedInStudioController::class, 'aiMapWork'])->name('linkedin.works.ai-map');
        Route::post('/linkedin/works/{work}/ai-draft', [LinkedInStudioController::class, 'aiDraftFromWork'])->name('linkedin.works.ai-draft');
        Route::get('/linkedin/works/export-csv', [LinkedInStudioController::class, 'exportCsv'])->name('linkedin.works.export-csv');

        // Hub Konfigurasi (Gemini AI Studio + Persona Pribadi, Akun LinkedIn, & Profil WA Alarm)
        Route::get('/konfigurasi', [ConfigurationHubController::class, 'index'])->name('configuration');
        Route::post('/konfigurasi/gemini', [ConfigurationHubController::class, 'saveGemini'])->name('configuration.gemini.save');
        Route::post('/konfigurasi/gemini/test', [ConfigurationHubController::class, 'testGemini'])->name('configuration.gemini.test');
        Route::post('/konfigurasi/linkedin', [ConfigurationHubController::class, 'saveLinkedin'])->name('configuration.linkedin.save');
        Route::get('/konfigurasi/linkedin/oauth', [ConfigurationHubController::class, 'startLinkedinOAuth'])->name('configuration.linkedin.oauth');
        Route::get('/konfigurasi/linkedin/callback', [ConfigurationHubController::class, 'handleLinkedinCallback'])->name('configuration.linkedin.callback');
        Route::post('/konfigurasi/linkedin/disconnect', [ConfigurationHubController::class, 'disconnectLinkedin'])->name('configuration.linkedin.disconnect');
        Route::post('/konfigurasi/profile', [ConfigurationHubController::class, 'saveProfileQuick'])->name('configuration.profile.save');
    });

require __DIR__.'/auth.php';
