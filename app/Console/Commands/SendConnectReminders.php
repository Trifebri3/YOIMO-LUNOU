<?php

namespace App\Console\Commands;

use App\Models\ConnectIntegration;
use App\Models\ConnectReminder;
use App\Models\ConnectRevision;
use App\Models\ConnectTask;
use App\Services\Connect\ConnectNotificationService;
use App\Services\Connect\ConnectTemplateSeederService;
use Illuminate\Console\Command;

class SendConnectReminders extends Command
{
    protected $signature = 'connect:send-reminders';

    protected $description = 'Send automated YOIN Connect deadline and stale-item reminders via WhatsApp & Email';

    public function handle(ConnectNotificationService $notifications): int
    {
        ConnectTemplateSeederService::ensureDefaults();

        $integration = ConnectIntegration::fonnte();
        $defaultWa = $integration->default_admin_whatsapp;
        $defaultEmail = $integration->default_admin_email;

        $sentCount = 0;

        // 1. Revisions with deadline in 2 days or today, or overdue
        $activeRevisions = ConnectRevision::with('workspace')
            ->whereNotIn('status', ['Completed', 'Rejected'])
            ->get();

        foreach ($activeRevisions as $revision) {
            $waTarget = $revision->workspace?->notify_whatsapp ?: $defaultWa;
            $emailTarget = $revision->workspace?->notify_email ?: $defaultEmail;

            if ($revision->deadline) {
                $daysDiff = (int) now()->startOfDay()->diffInDays($revision->deadline->startOfDay(), false);
                $reminderType = match (true) {
                    $daysDiff === 2 => 'deadline_2d',
                    $daysDiff === 0 => 'deadline_today',
                    $daysDiff < 0 => 'overdue',
                    default => null,
                };

                if ($reminderType && ! $this->alreadySentToday($revision->id, null, $reminderType)) {
                    $sentCount += $this->dispatchReminder($notifications, $revision, $reminderType, 'reminder_deadline', $waTarget, $emailTarget);
                }
            }

            // 2. Unreviewed revisions older than 2 days
            if ($revision->status === 'Pending Review' && $revision->created_at->lte(now()->subDays(2))) {
                if (! $this->alreadySentToday($revision->id, null, 'unreviewed_2d')) {
                    $sentCount += $this->dispatchReminder($notifications, $revision, 'unreviewed_2d', 'reminder_stale', $waTarget, $emailTarget);
                }
            }
        }

        // 3. Stale tasks (not updated for 3+ days)
        $staleTasks = ConnectTask::with(['workspace', 'revision'])
            ->whereIn('status', ['To Do', 'In Progress', 'Blocked'])
            ->where('updated_at', '<=', now()->subDays(3))
            ->get();

        foreach ($staleTasks as $task) {
            if ($this->alreadySentToday($task->revision_id, $task->id, 'stale_task_3d')) {
                continue;
            }

            $waTarget = $task->workspace?->notify_whatsapp ?: $defaultWa;
            if (! $waTarget) {
                continue;
            }

            $content = "🔔 *YOIN Connect Task Reminder*\n\nTask *{$task->title}* masih berstatus *{$task->status}* dan belum diperbarui selama lebih dari 3 hari.\nPIC: ".($task->assignee_name ?: 'Belum ditentukan').'.';
            $notifications->queueMessage('whatsapp', $waTarget, $content, '[YOIN Connect] Task Tertunda', $task->workspace_id, $task->revision_id);

            ConnectReminder::create([
                'workspace_id' => $task->workspace_id,
                'revision_id' => $task->revision_id,
                'task_id' => $task->id,
                'reminder_type' => 'stale_task_3d',
                'channel' => 'whatsapp',
                'recipient' => $waTarget,
                'scheduled_at' => now(),
                'sent_at' => now(),
                'status' => 'sent',
            ]);

            $sentCount++;
        }

        $this->info("YOIN Connect reminders queued: {$sentCount}");

        return self::SUCCESS;
    }

    protected function alreadySentToday(?int $revisionId, ?int $taskId, string $reminderType): bool
    {
        return ConnectReminder::where('revision_id', $revisionId)
            ->where('task_id', $taskId)
            ->where('reminder_type', $reminderType)
            ->whereDate('created_at', now()->toDateString())
            ->exists();
    }

    protected function dispatchReminder(
        ConnectNotificationService $notifications,
        ConnectRevision $revision,
        string $reminderType,
        string $templateEvent,
        ?string $waTarget,
        ?string $emailTarget,
    ): int {
        $vars = $notifications->buildVariables($revision);
        $template = $notifications->resolveTemplate($templateEvent, 'whatsapp', $revision->workspace_id);
        $content = $template ? $template->render($vars) : "Pengingat YOIN Connect untuk {$revision->ticket_code} ({$revision->status}).";
        $subject = $template ? $template->renderSubject($vars) : "[YOIN Connect] Pengingat {$revision->ticket_code}";

        $dispatched = 0;

        if (! empty($waTarget)) {
            $notifications->queueMessage('whatsapp', $waTarget, $content, $subject, $revision->workspace_id, $revision->id);
            $dispatched++;
        }

        if (! empty($emailTarget)) {
            $notifications->queueMessage('email', $emailTarget, $content, $subject, $revision->workspace_id, $revision->id);
            $dispatched++;
        }

        if ($dispatched > 0) {
            ConnectReminder::create([
                'workspace_id' => $revision->workspace_id,
                'revision_id' => $revision->id,
                'reminder_type' => $reminderType,
                'channel' => (! empty($waTarget) && ! empty($emailTarget)) ? 'both' : (! empty($waTarget) ? 'whatsapp' : 'email'),
                'recipient' => $waTarget ?: (string) $emailTarget,
                'scheduled_at' => now(),
                'sent_at' => now(),
                'status' => 'sent',
            ]);
        }

        return $dispatched;
    }
}
