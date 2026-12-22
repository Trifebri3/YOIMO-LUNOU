<?php

namespace App\Services\Connect;

use App\Jobs\SendConnectNotificationJob;
use App\Models\ConnectContact;
use App\Models\ConnectIntegration;
use App\Models\ConnectMessage;
use App\Models\ConnectRevision;
use App\Models\ConnectTemplate;
use Illuminate\Support\Str;

class ConnectNotificationService
{
    public function notifyAdminsOfNewSubmission(ConnectRevision $revision): void
    {
        ConnectTemplateSeederService::ensureDefaults();

        $variables = $this->buildVariables($revision);
        $integration = ConnectIntegration::fonnte();
        $workspace = $revision->workspace;

        $whatsappTargets = collect();
        $emailTargets = collect();

        if ($workspace?->notify_whatsapp) {
            $whatsappTargets->push(ConnectContact::normalizePhone($workspace->notify_whatsapp));
        }
        if ($workspace?->notify_email) {
            $emailTargets->push(trim($workspace->notify_email));
        }

        if (is_array($workspace?->notification_recipients)) {
            foreach ($workspace->notification_recipients as $recipient) {
                if (! empty($recipient['phone'])) {
                    $whatsappTargets->push(ConnectContact::normalizePhone($recipient['phone']));
                }
                if (! empty($recipient['email'])) {
                    $emailTargets->push(trim($recipient['email']));
                }
            }
        }

        if ($whatsappTargets->isEmpty() && ! empty($integration->default_admin_whatsapp)) {
            $whatsappTargets->push(ConnectContact::normalizePhone($integration->default_admin_whatsapp));
        }
        if ($emailTargets->isEmpty() && ! empty($integration->default_admin_email)) {
            $emailTargets->push(trim($integration->default_admin_email));
        }

        $waTemplate = $this->resolveTemplate('new_submission_admin', 'whatsapp', $revision->workspace_id);
        $emailTemplate = $this->resolveTemplate('new_submission_admin', 'email', $revision->workspace_id);

        if ($waTemplate) {
            $waBody = $waTemplate->render($variables);
            foreach ($whatsappTargets->filter()->unique() as $phone) {
                $this->queueMessage(
                    channel: 'whatsapp',
                    recipient: $phone,
                    content: $waBody,
                    subject: $waTemplate->renderSubject($variables),
                    workspaceId: $revision->workspace_id,
                    revisionId: $revision->id,
                    sync: true,
                );
            }
        }

        if ($emailTemplate) {
            $emailBody = $emailTemplate->render($variables);
            $emailSubject = $emailTemplate->renderSubject($variables);
            foreach ($emailTargets->filter()->unique() as $email) {
                $this->queueMessage(
                    channel: 'email',
                    recipient: $email,
                    content: $emailBody,
                    subject: $emailSubject,
                    workspaceId: $revision->workspace_id,
                    revisionId: $revision->id,
                    sync: true,
                );
            }
        }
    }

    public function notifySenderOfStatusUpdate(ConnectRevision $revision, ?string $notes = null): void
    {
        ConnectTemplateSeederService::ensureDefaults();

        $eventType = 'status_'.Str::snake(strtolower($revision->status));
        $variables = $this->buildVariables($revision, $notes);

        $contact = $revision->contact;
        $phone = $revision->sender_phone ?: $contact?->phone;
        $email = $revision->sender_email ?: $contact?->email;

        $preferWa = $contact ? $contact->prefer_whatsapp : true;
        $preferEmail = $contact ? $contact->prefer_email : ! empty($email);

        if ($preferWa && ! empty($phone)) {
            $waTemplate = $this->resolveTemplate($eventType, 'whatsapp', $revision->workspace_id);
            $content = $waTemplate
                ? $waTemplate->render($variables)
                : "Halo {$revision->sender_name}, status laporan {$revision->ticket_code} pada project {$variables['project']} telah diperbarui menjadi *{$revision->status}*.\n\nCatatan: {$variables['notes']}";

            $this->queueMessage(
                channel: 'whatsapp',
                recipient: ConnectContact::normalizePhone($phone),
                content: $content,
                subject: $waTemplate?->renderSubject($variables),
                workspaceId: $revision->workspace_id,
                revisionId: $revision->id,
                contactId: $contact?->id,
                sync: true,
            );
        }

        if ($preferEmail && ! empty($email)) {
            $emailTemplate = $this->resolveTemplate($eventType, 'email', $revision->workspace_id);
            $content = $emailTemplate
                ? $emailTemplate->render($variables)
                : "Halo {$revision->sender_name},\n\nStatus laporan {$revision->ticket_code} pada project {$variables['project']} telah diperbarui menjadi {$revision->status}.\n\nCatatan:\n{$variables['notes']}";
            $subject = $emailTemplate
                ? $emailTemplate->renderSubject($variables)
                : "[YOIN Connect] Status {$revision->ticket_code}: {$revision->status}";

            $this->queueMessage(
                channel: 'email',
                recipient: $email,
                content: $content,
                subject: $subject,
                workspaceId: $revision->workspace_id,
                revisionId: $revision->id,
                contactId: $contact?->id,
                sync: true,
            );
        }
    }

    public function queueMessage(
        string $channel,
        string $recipient,
        string $content,
        ?string $subject = null,
        ?int $workspaceId = null,
        ?int $revisionId = null,
        ?int $contactId = null,
        bool $sync = false,
    ): ConnectMessage {
        $message = ConnectMessage::create([
            'workspace_id' => $workspaceId,
            'revision_id' => $revisionId,
            'contact_id' => $contactId,
            'direction' => 'outbound',
            'channel' => $channel,
            'recipient' => $recipient,
            'subject' => $subject,
            'content' => $content,
            'delivery_status' => 'queued',
        ]);

        if ($sync && ! app()->runningUnitTests()) {
            SendConnectNotificationJob::dispatchSync($message->id);
        } else {
            SendConnectNotificationJob::dispatch($message->id);
        }

        return $message->fresh() ?? $message;
    }

    public function retryMessage(ConnectMessage $message): void
    {
        $message->update([
            'delivery_status' => 'queued',
            'error_message' => null,
        ]);

        if (! app()->runningUnitTests()) {
            SendConnectNotificationJob::dispatchSync($message->id);
        } else {
            SendConnectNotificationJob::dispatch($message->id);
        }
    }

    public function resolveTemplate(string $eventType, string $channel, ?int $workspaceId = null): ?ConnectTemplate
    {
        if ($workspaceId) {
            $workspaceTemplate = ConnectTemplate::where('workspace_id', $workspaceId)
                ->where('event_type', $eventType)
                ->where('channel', $channel)
                ->where('is_active', true)
                ->first();

            if ($workspaceTemplate) {
                return $workspaceTemplate;
            }
        }

        return ConnectTemplate::whereNull('workspace_id')
            ->where('event_type', $eventType)
            ->where('channel', $channel)
            ->where('is_active', true)
            ->first();
    }

    /**
     * @return array<string, string>
     */
    public function buildVariables(ConnectRevision $revision, ?string $notes = null): array
    {
        $projectLabel = $revision->workspace?->name ?: ($revision->project_name ?: 'Umum');
        $deadlineLabel = $revision->consultation_schedule
            ?: ($revision->deadline ? $revision->deadline->translatedFormat('d F Y') : '-');

        return [
            'ticket_code' => $revision->ticket_code,
            'name' => $revision->sender_name,
            'phone' => $revision->sender_phone ?: '-',
            'project' => $projectLabel,
            'type' => $revision->type_label,
            'section' => $revision->work_section ?: '-',
            'description' => $revision->description,
            'priority' => $revision->priority,
            'status' => $revision->status,
            'deadline' => $deadlineLabel,
            'schedule' => $revision->consultation_schedule ?: '-',
            'format' => $revision->consultation_format ?: '-',
            'notes' => $notes ?: '-',
        ];
    }
}
