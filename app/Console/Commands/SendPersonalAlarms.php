<?php

namespace App\Console\Commands;

use App\Mail\ConnectNotificationMail;
use App\Models\PersonalReminder;
use App\Services\WhatsAppService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendPersonalAlarms extends Command
{
    protected $signature = 'private:send-personal-alarms';

    protected $description = 'Send due personal To-Do and Agenda alarms via WhatsApp and Email';

    public function handle(): int
    {
        $dueReminders = PersonalReminder::with(['user', 'agenda'])
            ->where('is_completed', false)
            ->whereNotNull('remind_at')
            ->where('remind_at', '<=', now())
            ->where(function ($q) {
                $q->whereNull('snoozed_until')
                    ->orWhere('snoozed_until', '<=', now());
            })
            ->get();

        $sent = 0;

        foreach ($dueReminders as $reminder) {
            $user = $reminder->user;
            if (! $user) {
                continue;
            }

            $timeLabel = $reminder->remind_at?->translatedFormat('d M Y, H:i').' WIB';
            $agendaInfo = $reminder->agenda
                ? "\n• Agenda: {$reminder->agenda->title} (".($reminder->agenda->start_time ? substr($reminder->agenda->start_time, 0, 5) : '-').' WIB)'
                : '';

            $body = "⏰ *ALARM PENGINGAT YOIMO*\n\n"
                ."Halo, {$user->name}!\n"
                ."• Pengingat: *{$reminder->title}*"
                .$agendaInfo
                ."\n• Waktu: {$timeLabel}\n"
                .($reminder->description ? "• Catatan: {$reminder->description}\n" : '')
                ."\nBuka dashboard Yoimo Anda untuk menandai selesai.";

            if (! empty($user->phone)) {
                WhatsAppService::send($user->phone, $body);
            }

            if (! empty($user->email)) {
                try {
                    Mail::to($user->email)->send(new ConnectNotificationMail(
                        subjectLine: "[Alarm Yoimo] {$reminder->title}",
                        bodyText: strip_tags(str_replace('*', '', $body)),
                    ));
                } catch (\Throwable $e) {
                    Log::error('Failed to send personal alarm email: '.$e->getMessage());
                }
            }

            $reminder->update([
                'is_completed' => true,
                'completed_at' => now(),
            ]);

            $sent++;
        }

        $this->info("Personal alarms sent: {$sent}");

        return self::SUCCESS;
    }
}
