<?php

namespace App\Http\Controllers\Connect;

use App\Http\Controllers\Controller;
use App\Models\ConnectActivityLog;
use App\Models\ConnectContact;
use App\Models\ConnectConversation;
use App\Models\ConnectFeatureAccess;
use App\Models\ConnectIntegration;
use App\Models\ConnectWebhookEvent;
use App\Models\User;
use App\Services\Connect\ConnectNotificationService;
use App\Services\Connect\DigiServiceBotEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsAndTestingController extends Controller
{
    public function __construct(
        protected DigiServiceBotEngine $botEngine,
        protected ConnectNotificationService $notifications,
    ) {}

    public function index(Request $request): View
    {
        $integration = ConnectIntegration::fonnte();
        $recentWebhooks = ConnectWebhookEvent::latest()->take(15)->get();

        $users = collect();
        if ($request->user()->isSuperAdmin()) {
            $users = User::with('connectAccess')->orderBy('name')->get();
        }

        return view('connect.settings.index', compact('integration', 'recentWebhooks', 'users'));
    }

    public function updateIntegration(Request $request): RedirectResponse
    {
        if (! $request->user()->isConnectAdmin()) {
            abort(403, 'Hanya Super Admin atau Feature Admin yang dapat mengubah konfigurasi integrasi.');
        }

        $validated = $request->validate([
            'device_name' => ['nullable', 'string', 'max:100'],
            'device_number' => ['nullable', 'string', 'max:30'],
            'api_token' => ['nullable', 'string', 'max:255'],
            'bot_trigger' => ['required', 'string', 'max:60'],
            'default_admin_whatsapp' => ['nullable', 'string', 'max:30'],
            'default_admin_email' => ['nullable', 'email', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $integration = ConnectIntegration::fonnte();
        $data = [
            'device_name' => $validated['device_name'] ?? $integration->device_name,
            'device_number' => ! empty($validated['device_number']) ? ConnectContact::normalizePhone($validated['device_number']) : $integration->device_number,
            'bot_trigger' => strtolower(trim($validated['bot_trigger'])),
            'default_admin_whatsapp' => ! empty($validated['default_admin_whatsapp']) ? ConnectContact::normalizePhone($validated['default_admin_whatsapp']) : null,
            'default_admin_email' => $validated['default_admin_email'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ];

        if (! empty($validated['api_token'])) {
            $data['api_token'] = trim($validated['api_token']);
        }

        $integration->update($data);

        ConnectActivityLog::record(
            action: 'integration_updated',
            description: 'Konfigurasi integrasi Fonnte & Bot Trigger diperbarui.',
            actor: $request->user(),
        );

        return back()->with('success', 'Konfigurasi Fonnte & Bot /digiservice berhasil disimpan.');
    }

    public function simulateBot(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'message' => ['required', 'string', 'max:2000'],
            'sender_name' => ['nullable', 'string', 'max:120'],
        ]);

        $result = $this->botEngine->handleIncoming(
            rawPhone: $validated['phone'],
            rawMessage: $validated['message'],
            senderName: $validated['sender_name'] ?? 'Tester Simulator',
            isSimulation: true,
        );

        return response()->json([
            'reply' => $result['reply'],
            'step' => $result['step'],
            'revision_id' => $result['revision']?->id,
            'ticket_code' => $result['revision']?->ticket_code,
        ]);
    }

    public function resetSimulator(Request $request): JsonResponse
    {
        $phone = ConnectContact::normalizePhone($request->string('phone')->toString());
        if ($phone !== '') {
            ConnectConversation::where('phone', $phone)->delete();
        }

        return response()->json(['status' => true]);
    }

    public function testSend(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'channel' => ['required', 'in:whatsapp,email'],
            'recipient' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:1000'],
        ]);

        $recipient = $validated['channel'] === 'whatsapp'
            ? ConnectContact::normalizePhone($validated['recipient'])
            : trim($validated['recipient']);

        $msg = $this->notifications->queueMessage(
            channel: $validated['channel'],
            recipient: $recipient,
            content: $validated['message'],
            subject: '[YOIN Connect] Pesan Uji Coba',
            sync: true,
        );

        if ($msg->delivery_status === 'failed') {
            return back()->with('error', 'Gagal mengirim pesan uji coba: '.($msg->error_message ?: 'Periksa token Fonnte / SMTP.'));
        }

        return back()->with('success', "Pesan uji coba ({$validated['channel']}) berhasil dikirim ke {$recipient}.");
    }

    public function updateAccess(Request $request, User $user): RedirectResponse
    {
        if (! $request->user()->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang dapat mengatur Feature Access Control.');
        }

        $validated = $request->validate([
            'is_enabled' => ['nullable', 'boolean'],
            'role' => ['required', 'in:feature_admin,project_officer,team_member,viewer'],
            'notify_whatsapp' => ['nullable', 'string', 'max:30'],
            'notify_email' => ['nullable', 'email', 'max:150'],
            'can_create_reports' => ['nullable', 'boolean'],
            'can_update_status' => ['nullable', 'boolean'],
            'can_manage_contacts' => ['nullable', 'boolean'],
            'can_view_reports' => ['nullable', 'boolean'],
        ]);

        $access = ConnectFeatureAccess::updateOrCreate(
            ['user_id' => $user->id],
            [
                'is_enabled' => $request->boolean('is_enabled', false),
                'role' => $validated['role'],
                'notify_whatsapp' => ! empty($validated['notify_whatsapp']) ? ConnectContact::normalizePhone($validated['notify_whatsapp']) : null,
                'notify_email' => $validated['notify_email'] ?? null,
                'can_create_reports' => $request->boolean('can_create_reports', false),
                'can_update_status' => $request->boolean('can_update_status', false),
                'can_manage_contacts' => $request->boolean('can_manage_contacts', false),
                'can_view_reports' => $request->boolean('can_view_reports', true),
                'granted_by' => $request->user()->id,
            ]
        );

        ConnectActivityLog::record(
            action: 'feature_access_updated',
            description: "Akses YOIN Connect untuk {$user->name} diatur: ".($access->is_enabled ? 'Enabled' : 'Disabled')." ({$access->role}).",
            entityType: 'User',
            entityId: $user->id,
            actor: $request->user(),
        );

        return back()->with('success', "Hak akses YOIN Connect untuk {$user->name} berhasil diperbarui.");
    }
}
