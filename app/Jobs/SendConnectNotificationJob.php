<?php

namespace App\Jobs;

use App\Mail\ConnectNotificationMail;
use App\Models\ConnectIntegration;
use App\Models\ConnectMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendConnectNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(public int $connectMessageId) {}

    public function handle(): void
    {
        $message = ConnectMessage::find($this->connectMessageId);

        if (! $message || $message->direction !== 'outbound') {
            return;
        }

        if ($message->channel === 'whatsapp') {
            $this->sendWhatsApp($message);

            return;
        }

        if ($message->channel === 'email') {
            $this->sendEmail($message);
        }
    }

    protected function sendWhatsApp(ConnectMessage $message): void
    {
        $integration = ConnectIntegration::fonnte();
        $token = $integration->api_token ?: config('services.fonnte.token', '');

        if (empty($token)) {
            $message->update([
                'delivery_status' => 'failed',
                'error_message' => 'Token Fonnte belum dikonfigurasi.',
                'retry_count' => $message->retry_count + 1,
            ]);

            return;
        }

        try {
            $trigger = $integration->bot_trigger ?: '/digiservice';
            $outgoingText = trim($message->content);
            if (! str_contains(strtolower($outgoingText), strtolower($trigger))) {
                $outgoingText .= "\n\n_Untuk menu lainnya, silakan ketik {$trigger}_";
            }

            $response = Http::withHeaders([
                'Authorization' => $token,
            ])->withoutVerifying()->timeout(15)->asForm()->post('https://api.fonnte.com/send', [
                'target' => $message->recipient,
                'message' => $outgoingText,
            ]);

            $json = $response->json();

            if ($response->successful() && ($json['status'] ?? false) == true) {
                $providerId = is_array($json['id'] ?? null) ? ($json['id'][0] ?? null) : ($json['id'] ?? null);
                $message->update([
                    'delivery_status' => 'sent',
                    'provider_id' => $providerId ? (string) $providerId : null,
                    'error_message' => null,
                    'sent_at' => now(),
                ]);

                return;
            }

            $message->update([
                'delivery_status' => 'failed',
                'error_message' => is_array($json) ? json_encode($json) : $response->body(),
                'retry_count' => $message->retry_count + 1,
            ]);
        } catch (\Throwable $e) {
            Log::error('Connect WhatsApp delivery failed: '.$e->getMessage());
            $message->update([
                'delivery_status' => 'failed',
                'error_message' => $e->getMessage(),
                'retry_count' => $message->retry_count + 1,
            ]);
        }
    }

    protected function sendEmail(ConnectMessage $message): void
    {
        try {
            Mail::to($message->recipient)->send(new ConnectNotificationMail(
                subjectLine: $message->subject ?: 'YOIN Connect Notification',
                bodyText: $message->content,
            ));

            $message->update([
                'delivery_status' => 'sent',
                'error_message' => null,
                'sent_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Connect Email delivery failed: '.$e->getMessage());
            $message->update([
                'delivery_status' => 'failed',
                'error_message' => $e->getMessage(),
                'retry_count' => $message->retry_count + 1,
            ]);
        }
    }
}
