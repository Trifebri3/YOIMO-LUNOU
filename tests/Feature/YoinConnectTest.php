<?php

use App\Jobs\SendConnectNotificationJob;
use App\Models\ConnectContact;
use App\Models\ConnectFeatureAccess;
use App\Models\ConnectIntegration;
use App\Models\ConnectMessage;
use App\Models\ConnectReminder;
use App\Models\ConnectRevision;
use App\Models\ConnectTask;
use App\Models\ConnectWorkspace;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->withoutVite();

    $this->superAdmin = User::factory()->create([
        'role' => 'superadmin',
        'email_verified_at' => now(),
    ]);

    $this->regularUser = User::factory()->create([
        'role' => 'user',
        'email_verified_at' => now(),
    ]);
});

test('regular user without feature access is blocked from yoin connect', function () {
    $this->actingAs($this->regularUser)
        ->get(route('connect.dashboard'))
        ->assertForbidden();
});

test('super admin can access yoin connect and grant access to another user', function () {
    $this->actingAs($this->superAdmin)
        ->get(route('connect.dashboard'))
        ->assertSuccessful()
        ->assertSee('Overview YOIN Connect');

    $this->actingAs($this->superAdmin)
        ->post(route('connect.settings.access.update', $this->regularUser), [
            'is_enabled' => true,
            'role' => 'project_officer',
            'can_create_reports' => true,
            'can_update_status' => true,
            'can_manage_contacts' => true,
            'can_view_reports' => true,
        ])
        ->assertRedirect();

    expect(ConnectFeatureAccess::where('user_id', $this->regularUser->id)->first()?->is_enabled)->toBeTrue();

    $this->actingAs($this->regularUser->fresh())
        ->get(route('connect.dashboard'))
        ->assertSuccessful();
});

test('fonnte webhook supports get verification and interactive digiservice consultation flow', function () {
    Queue::fake();

    ConnectIntegration::fonnte()->update([
        'default_admin_whatsapp' => '6285862319524',
        'default_admin_email' => 'admin@yoin.id',
        'bot_trigger' => '/digiservice',
        'is_active' => true,
    ]);

    // GET verification
    $this->getJson('/api/webhook/fonnte')
        ->assertSuccessful()
        ->assertJson(['status' => true, 'ready' => true]);

    // Step 1: /digiservice trigger
    $this->postJson('/api/webhook/fonnte', [
        'id' => 'msg-1',
        'sender' => '081234567890',
        'message' => '/digiservice',
        'name' => 'Shandy',
    ])->assertSuccessful()->assertJson(['step' => 'awaiting_menu', 'replied' => true]);

    // Duplicate message ID should be ignored (idempotency)
    $this->postJson('/api/webhook/fonnte', [
        'id' => 'msg-1',
        'sender' => '081234567890',
        'message' => '/digiservice',
    ])->assertSuccessful()->assertJson(['duplicate' => true]);

    // Step 2: Choose 1 (Konsultasi Langsung)
    $this->postJson('/api/webhook/fonnte', [
        'id' => 'msg-2',
        'sender' => '081234567890',
        'message' => '1',
    ])->assertSuccessful()->assertJson(['step' => 'awaiting_name']);

    // Step 3: Name
    $this->postJson('/api/webhook/fonnte', [
        'id' => 'msg-3',
        'sender' => '081234567890',
        'message' => 'Shandy M. Yusuf',
    ])->assertSuccessful()->assertJson(['step' => 'awaiting_project']);

    // Step 4: Project
    $this->postJson('/api/webhook/fonnte', [
        'id' => 'msg-4',
        'sender' => '081234567890',
        'message' => 'AGRONEX',
    ])->assertSuccessful()->assertJson(['step' => 'awaiting_section']);

    // Step 5: Consultation topic
    $this->postJson('/api/webhook/fonnte', [
        'id' => 'msg-5',
        'sender' => '081234567890',
        'message' => 'Roadmap Sensor IoT',
    ])->assertSuccessful()->assertJson(['step' => 'awaiting_consultation_schedule']);

    // Step 6: Schedule
    $this->postJson('/api/webhook/fonnte', [
        'id' => 'msg-6',
        'sender' => '081234567890',
        'message' => '28 Desember 2026, 14:00 WIB',
    ])->assertSuccessful()->assertJson(['step' => 'awaiting_consultation_format']);

    // Step 7: Format (1 = Online)
    $this->postJson('/api/webhook/fonnte', [
        'id' => 'msg-7',
        'sender' => '081234567890',
        'message' => '1',
    ])->assertSuccessful()->assertJson(['step' => 'awaiting_description']);

    // Step 8: Description -> completes consultation submission
    $this->postJson('/api/webhook/fonnte', [
        'id' => 'msg-8',
        'sender' => '081234567890',
        'message' => 'Diskusi integrasi kalibrasi sensor lapangan.',
    ])->assertSuccessful()->assertJson(['step' => 'idle', 'replied' => true]);

    $revision = ConnectRevision::first();
    expect($revision)->not->toBeNull();
    expect($revision->type)->toBe('consultation');
    expect($revision->sender_name)->toBe('Shandy M. Yusuf');
    expect($revision->sender_phone)->toBe('6281234567890');
    expect($revision->project_name)->toBe('AGRONEX');
    expect($revision->consultation_schedule)->toBe('28 Desember 2026, 14:00 WIB');
    expect($revision->consultation_format)->toBe('Online (Zoom / Google Meet)');
    expect($revision->source)->toBe('whatsapp_bot');

    // Contact auto-registered & notifications queued
    expect(ConnectContact::where('phone', '6281234567890')->exists())->toBeTrue();
    Queue::assertPushed(SendConnectNotificationJob::class);
});

test('bot simulator handles revision flow and cancel command', function () {
    Queue::fake();

    $this->actingAs($this->superAdmin)
        ->postJson(route('connect.settings.simulate-bot'), [
            'phone' => '089911223344',
            'sender_name' => 'Budi',
            'message' => '/digiservice',
        ])
        ->assertSuccessful()
        ->assertJson(['step' => 'awaiting_menu']);

    $this->actingAs($this->superAdmin)
        ->postJson(route('connect.settings.simulate-bot'), [
            'phone' => '089911223344',
            'message' => 'BATAL',
        ])
        ->assertSuccessful()
        ->assertJson(['step' => 'idle']);
});

test('updating revision status records history and queues automatic notification to sender', function () {
    Queue::fake();

    $workspace = ConnectWorkspace::create([
        'owner_id' => $this->superAdmin->id,
        'name' => 'AGRONEX',
        'source_type' => 'independent',
        'status' => 'active',
    ]);

    $revision = ConnectRevision::create([
        'workspace_id' => $workspace->id,
        'sender_name' => 'Shandy',
        'sender_phone' => '6281234567890',
        'sender_email' => 'shandy@example.com',
        'project_name' => 'AGRONEX',
        'type' => 'revision',
        'work_section' => 'Dashboard Monitoring',
        'description' => 'Penyesuaian grafik sensor.',
        'priority' => 'Medium',
        'status' => 'Pending Review',
        'source' => 'whatsapp_bot',
    ]);

    $this->actingAs($this->superAdmin)
        ->patch(route('connect.revisions.update-status', $revision), [
            'status' => 'Completed',
            'notes' => 'Grafik sensor sudah diperbarui.',
            'notify_sender' => true,
        ])
        ->assertRedirect();

    $revision->refresh();
    expect($revision->status)->toBe('Completed');
    expect($revision->completed_at)->not->toBeNull();
    expect($revision->updates)->toHaveCount(1);
    expect($revision->updates->first()->new_status)->toBe('Completed');

    $waMsg = ConnectMessage::where('revision_id', $revision->id)->where('channel', 'whatsapp')->first();
    expect($waMsg)->not->toBeNull();
    expect($waMsg->recipient)->toBe('6281234567890');
    expect($waMsg->content)->toContain('AGRONEX');
    expect($waMsg->content)->toContain('Completed');

    Queue::assertPushed(SendConnectNotificationJob::class);
});

test('hybrid workspace links active yoin project and independent tasks work cleanly', function () {
    $project = Project::create([
        'created_by' => $this->superAdmin->id,
        'name' => 'AGRONEX IoT',
        'client_name' => 'PT Agronex',
        'status' => 'In Progress',
        'priority' => 'High',
        'is_archived' => false,
    ]);

    $this->actingAs($this->superAdmin)
        ->post(route('connect.workspaces.store'), [
            'source_type' => 'yoin_project',
            'external_project_id' => $project->id,
            'notify_whatsapp' => '085862319524',
            'notify_email' => 'tri@yoin.id',
        ])
        ->assertRedirect();

    $workspace = ConnectWorkspace::where('external_project_id', $project->id)->first();
    expect($workspace)->not->toBeNull();
    expect($workspace->name)->toBe('AGRONEX IoT');
    expect($workspace->notify_whatsapp)->toBe('6285862319524');

    $this->actingAs($this->superAdmin)
        ->post(route('connect.tasks.store'), [
            'workspace_id' => $workspace->id,
            'title' => 'Perbaiki filter tanggal',
            'priority' => 'High',
        ])
        ->assertRedirect();

    $task = ConnectTask::first();
    expect($task)->not->toBeNull();
    expect($task->status)->toBe('To Do');

    $this->actingAs($this->superAdmin)
        ->patch(route('connect.tasks.update-status', $task), [
            'status' => 'Completed',
        ])
        ->assertRedirect();

    expect($task->fresh()->status)->toBe('Completed');
});

test('smart reminder command queues deadline reminder once per day', function () {
    Queue::fake();

    ConnectIntegration::fonnte()->update([
        'default_admin_whatsapp' => '6285862319524',
        'default_admin_email' => 'admin@yoin.id',
    ]);

    ConnectRevision::create([
        'sender_name' => 'Shandy',
        'sender_phone' => '6281234567890',
        'project_name' => 'AGRONEX',
        'type' => 'revision',
        'work_section' => 'Filter Tanggal',
        'description' => 'Deadline hari ini',
        'priority' => 'High',
        'status' => 'In Progress',
        'deadline' => now()->toDateString(),
        'source' => 'dashboard',
    ]);

    $this->artisan('connect:send-reminders')->assertSuccessful();
    expect(ConnectReminder::count())->toBe(1);

    // Running again on the same day should not duplicate reminder
    $this->artisan('connect:send-reminders')->assertSuccessful();
    expect(ConnectReminder::count())->toBe(1);
});

test('user with connect access can send direct chat to customer via whatsapp and email', function () {
    Queue::fake();

    $contact = ConnectContact::create([
        'name' => 'Pak Hegi',
        'phone' => '081299887766',
        'email' => 'hegi@example.com',
        'is_active' => true,
    ]);

    $this->actingAs($this->superAdmin)
        ->post(route('connect.contacts.send-chat'), [
            'channel' => 'both',
            'contact_id' => $contact->id,
            'recipient_name' => $contact->name,
            'recipient_phone' => $contact->phone,
            'recipient_email' => $contact->email,
            'subject' => '[YOIN Connect] Follow Up',
            'message' => 'Halo Pak Hegi, ini update progres project Bapak.',
        ])
        ->assertRedirect();

    expect(ConnectMessage::where('contact_id', $contact->id)->count())->toBe(2);
    Queue::assertPushed(SendConnectNotificationJob::class, 2);
});

test('fonnte webhook parses raw json body even without application json content type header', function () {
    Queue::fake();

    $rawJson = json_encode([
        'device' => '6285862319524',
        'sender' => '6281299001122',
        'message' => '/digiservice',
        'name' => 'Tester Raw',
        'inboxid' => 'raw-json-1',
    ]);

    $this->call('POST', '/api/webhook/fonnte', [], [], [], ['CONTENT_TYPE' => 'text/plain'], $rawJson)
        ->assertSuccessful()
        ->assertJson(['status' => true, 'step' => 'awaiting_menu', 'replied' => true]);
});
