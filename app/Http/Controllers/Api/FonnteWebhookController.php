<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ConnectContact;
use App\Models\ConnectIntegration;
use App\Models\ConnectWebhookEvent;
use App\Services\Connect\ConnectNotificationService;
use App\Services\Connect\DigiServiceBotEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FonnteWebhookController extends Controller
{
    public function __construct(
        protected DigiServiceBotEngine $botEngine,
        protected ConnectNotificationService $notifications,
    ) {}

    /**
     * Handle both GET (Fonnte endpoint verification) and POST (incoming WhatsApp messages).
     */
    public function handle(Request $request): JsonResponse
    {
        if ($request->isMethod('get')) {
            return response()->json([
                'status' => true,
                'service' => 'YOIN Connect Fonnte Webhook',
                'ready' => true,
            ]);
        }

        $payload = $request->all();
        if (empty($payload['sender']) && empty($payload['pengirim'])) {
            $rawDecoded = json_decode($request->getContent(), true);
            if (is_array($rawDecoded)) {
                $payload = array_merge($payload, $rawDecoded);
            }
        }

        $sender = (string) ($payload['sender'] ?? $payload['pengirim'] ?? '');
        $message = (string) ($payload['message'] ?? $payload['text'] ?? $payload['pesan'] ?? '');
        $senderName = $payload['name'] ?? $payload['nama'] ?? null;
        $providerMessageId = isset($payload['id']) ? (string) $payload['id'] : (isset($payload['inboxid']) ? (string) $payload['inboxid'] : null);

        // Idempotency check: prevent duplicate processing on Fonnte webhook retries
        if ($providerMessageId && ConnectWebhookEvent::where('provider_message_id', $providerMessageId)->exists()) {
            return response()->json([
                'status' => true,
                'duplicate' => true,
            ]);
        }

        $event = ConnectWebhookEvent::create([
            'provider' => 'fonnte',
            'provider_message_id' => $providerMessageId,
            'sender' => ConnectContact::normalizePhone($sender),
            'payload' => $payload,
            'status' => 'received',
        ]);

        $integration = ConnectIntegration::fonnte();
        if (! $integration->is_active || empty($sender) || trim($message) === '') {
            $event->update(['status' => 'ignored']);

            return response()->json([
                'status' => true,
                'ignored' => true,
            ]);
        }

        // Ignore group messages if sender contains @g.us
        if (str_contains($sender, '@g.us')) {
            $event->update(['status' => 'ignored']);

            return response()->json([
                'status' => true,
                'ignored' => true,
            ]);
        }

        try {
            $result = $this->botEngine->handleIncoming(
                rawPhone: $sender,
                rawMessage: $message,
                senderName: is_string($senderName) ? $senderName : null,
                providerMessageId: $providerMessageId,
                isSimulation: false,
            );

            if (! empty($result['reply'])) {
                $this->notifications->queueMessage(
                    channel: 'whatsapp',
                    recipient: ConnectContact::normalizePhone($sender),
                    content: $result['reply'],
                    revisionId: $result['revision']?->id,
                    workspaceId: $result['revision']?->workspace_id,
                    sync: true,
                );
            }

            $event->update(['status' => 'processed']);

            return response()->json([
                'status' => true,
                'step' => $result['step'],
                'replied' => ! empty($result['reply']),
            ]);
        } catch (\Throwable $e) {
            Log::error('Fonnte webhook processing error: '.$e->getMessage());
            $event->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            // Fonnte requires HTTP 200 to prevent infinite webhook retry storm
            return response()->json([
                'status' => false,
                'message' => 'Recorded error safely',
            ]);
        }
    }
}
