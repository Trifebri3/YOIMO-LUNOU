<?php

use App\Models\PersonalAgenda;
use App\Models\PersonalNote;
use App\Models\PersonalReminder;
use App\Models\PersonalTask;
use App\Models\PersonalTrip;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->user = User::factory()->create([
        'email_verified_at' => now(),
    ]);
    $this->otherUser = User::factory()->create([
        'email_verified_at' => now(),
    ]);
});

test('user can view private overview dashboard', function () {
    $response = $this->actingAs($this->user)->get(route('private.overview'));

    $response->assertOk();
    $response->assertSee('Area Privat · Personal Life OS');
});

test('user can create a personal agenda with auto reminders', function () {
    $response = $this->actingAs($this->user)->post(route('private.agenda.store'), [
        'title' => 'Meeting di Bandung',
        'category' => 'Meeting',
        'start_date' => now()->addDays(5)->toDateString(),
        'start_time' => '10:00',
        'end_time' => '12:00',
        'location_type' => 'offline',
        'location_name' => 'Bandung',
        'status' => 'Terjadwal',
        'estimated_cost' => 350000,
        'description' => 'Meeting koordinasi kemitraan',
        'attendees_raw' => "Budi Santoso, 08123456789, Koordinator\nSiti Rahma, siti@example.com, Pemateri",
        'prep_notes' => 'Siapkan laptop dan draft proposal',
        'qa_notes' => 'Tanyakan alur registrasi dan timeline',
        'auto_reminders' => ['1_day', '30_min'],
    ]);

    $agenda = PersonalAgenda::where('user_id', $this->user->id)->first();
    expect($agenda)->not->toBeNull();
    expect($agenda->title)->toBe('Meeting di Bandung');
    expect((int) $agenda->estimated_cost)->toBe(350000);
    expect($agenda->attendees)->toHaveCount(2);

    // Auto-reminders created
    $remindersCount = PersonalReminder::where('personal_agenda_id', $agenda->id)->count();
    expect($remindersCount)->toBe(2);

    $response->assertRedirect(route('private.agenda.show', $agenda->id));
});

test('user cannot view another users private agenda', function () {
    $agenda = PersonalAgenda::create([
        'user_id' => $this->otherUser->id,
        'title' => 'Rahasia Lain',
        'category' => 'Personal',
        'start_date' => now()->toDateString(),
        'location_type' => 'offline',
        'status' => 'Terjadwal',
    ]);

    $response = $this->actingAs($this->user)->get(route('private.agenda.show', $agenda->id));
    $response->assertForbidden();
});

test('user can toggle personal reminder completion', function () {
    $reminder = PersonalReminder::create([
        'user_id' => $this->user->id,
        'title' => 'Balas email konfirmasi',
        'type' => 'email',
        'remind_at' => now()->addHour(),
        'priority' => 'high',
        'is_completed' => false,
    ]);

    $response = $this->actingAs($this->user)->post(route('private.reminders.toggle', $reminder->id));
    $response->assertRedirect();

    $reminder->refresh();
    expect($reminder->is_completed)->toBeTrue();
    expect($reminder->completed_at)->not->toBeNull();
});

test('user can create and pin a personal note', function () {
    $response = $this->actingAs($this->user)->post(route('private.notes.store'), [
        'title' => 'Ide Solusi Yoimo Life OS',
        'content' => 'Integrasi email, reminder, dan kalender dalam satu tempat aman.',
        'category' => 'ide_spontan',
        'tags_raw' => 'inovasi, personal, yoimo',
        'is_pinned' => '1',
    ]);

    $response->assertRedirect();

    $note = PersonalNote::where('user_id', $this->user->id)->first();
    expect($note)->not->toBeNull();
    expect($note->title)->toBe('Ide Solusi Yoimo Life OS');
    expect($note->is_pinned)->toBeTrue();
    expect($note->tags)->toContain('inovasi');
});

test('user can create and toggle a personal task', function () {
    $response = $this->actingAs($this->user)->post(route('private.tasks.store'), [
        'title' => 'Perpanjang SIM & Paspor',
        'status' => 'Todo',
        'priority' => 'High',
        'due_date' => now()->addDays(2)->toDateString(),
    ]);

    $response->assertRedirect();

    $task = PersonalTask::where('user_id', $this->user->id)->first();
    expect($task)->not->toBeNull();
    expect($task->status)->toBe('Todo');

    $this->actingAs($this->user)->post(route('private.tasks.toggle', $task->id));
    $task->refresh();
    expect($task->status)->toBe('Completed');
});

test('user can plan a trip and log personal vs sponsored expenses', function () {
    $this->actingAs($this->user)->post(route('private.travel.store'), [
        'destination' => 'Yogyakarta',
        'purpose' => 'Seminar Teknologi & Liburan',
        'start_date' => now()->addDays(10)->toDateString(),
        'end_date' => now()->addDays(13)->toDateString(),
        'duration_days' => 4,
        'duration_nights' => 3,
        'transportation' => 'Kereta Api',
        'accommodation' => 'Hotel Tentrem',
        'status' => 'Planned',
        'total_budget' => 1500000,
    ]);

    $trip = PersonalTrip::where('user_id', $this->user->id)->first();
    expect($trip)->not->toBeNull();
    expect($trip->destination)->toBe('Yogyakarta');

    // Add personal expense
    $this->actingAs($this->user)->post(route('private.travel.expenses.store', $trip->id), [
        'title' => 'Tiket Kereta Pulang Pergi',
        'category' => 'Transportasi',
        'amount' => 600000,
        'coverage_type' => 'personal',
        'expense_date' => now()->addDays(10)->toDateString(),
    ]);

    // Add sponsored expense
    $this->actingAs($this->user)->post(route('private.travel.expenses.store', $trip->id), [
        'title' => 'Penginapan Panitia Seminar',
        'category' => 'Penginapan',
        'amount' => 900000,
        'coverage_type' => 'sponsored',
        'expense_date' => now()->addDays(10)->toDateString(),
    ]);

    expect($trip->expenses()->count())->toBe(2);
    expect((int) $trip->expenses()->where('coverage_type', 'personal')->sum('amount'))->toBe(600000);
});

test('user can export personal data backup as JSON', function () {
    PersonalAgenda::create([
        'user_id' => $this->user->id,
        'title' => 'Agenda Ekspor',
        'category' => 'Personal',
        'start_date' => now()->toDateString(),
        'location_type' => 'offline',
        'status' => 'Terjadwal',
    ]);

    $response = $this->actingAs($this->user)->get(route('private.settings.export'));

    $response->assertOk();
    $response->assertHeader('content-type', 'application/json');
});

test('all roles land on private overview dashboard after login', function () {
    foreach (['superadmin', 'management', 'user'] as $role) {
        $actor = User::factory()->create([
            'role' => $role,
            'email_verified_at' => now(),
        ]);

        $this->post('/login', [
            'email' => $actor->email,
            'password' => 'password',
        ])->assertRedirect(route('private.overview'));

        $this->actingAs($actor)
            ->get(route('dashboard'))
            ->assertRedirect(route('private.overview'));

        $this->post('/logout');
    }
});

test('user can quickly record iphone-style daily todo, meeting agenda with alarm, and daily note from dashboard', function () {
    $member = User::factory()->create([
        'role' => 'user',
        'email_verified_at' => now(),
    ]);

    $this->actingAs($member)
        ->post(route('user.daily.todo.store'), [
            'title' => 'Follow up proposal klien',
            'due_date' => now()->toDateString(),
            'due_time' => '15:00',
            'enable_alarm' => true,
        ])
        ->assertRedirect();

    expect(PersonalTask::where('user_id', $member->id)->where('title', 'Follow up proposal klien')->exists())->toBeTrue();
    expect(PersonalReminder::where('user_id', $member->id)->where('title', 'Follow up proposal klien')->exists())->toBeTrue();

    $this->actingAs($member)
        ->post(route('user.daily.agenda.store'), [
            'title' => 'Meeting Sprint AGRONEX',
            'start_date' => now()->toDateString(),
            'start_time' => '14:00',
            'location_type' => 'online',
            'location_name' => 'Google Meet',
            'enable_alarm' => true,
        ])
        ->assertRedirect();

    expect(PersonalAgenda::where('user_id', $member->id)->where('title', 'Meeting Sprint AGRONEX')->exists())->toBeTrue();
    expect(PersonalReminder::where('user_id', $member->id)->where('title', '30 Menit Lagi: Meeting Sprint AGRONEX')->exists())->toBeTrue();

    $this->actingAs($member)
        ->post(route('user.daily.note.store'), [
            'title' => 'Catatan Rapat Pagi',
            'content' => 'Fokus selesaikan integrasi webhook dan UI kalender.',
        ])
        ->assertRedirect();

    expect(PersonalNote::where('user_id', $member->id)->where('title', 'Catatan Rapat Pagi')->exists())->toBeTrue();
});
