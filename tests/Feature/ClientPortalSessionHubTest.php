<?php

use App\Models\ClientActivitySession;
use App\Models\CompanyProfile;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->manager = User::where('role', 'management')->first();
    $this->manager->update(['email_verified_at' => now()]);
    $this->company = CompanyProfile::first() ?? CompanyProfile::create([
        'company_name' => 'PT Test Agency',
        'manager_id' => $this->manager->id,
    ]);
    $this->company->update(['manager_id' => $this->manager->id]);

    $this->project = Project::create([
        'company_profile_id' => $this->company->id,
        'created_by' => $this->manager->id,
        'name' => 'POS Kasir MOFE Test',
        'category' => 'Web & Mobile App',
        'status' => 'Active',
        'share_token' => 'test-token-session-12345',
        'client_name' => 'Toko MOFE Sentosa',
    ]);
});

test('client portal auto-initializes activity session hub with kendala, action plans, and approval', function () {
    $response = $this->get(route('client.portal.show', $this->project->share_token));

    $response->assertStatus(200);
    $response->assertSee('Sesi Aktivitas');
    $response->assertSee('Uji Coba Sistem');
    $response->assertSee('Evaluasi Kendala');
    $response->assertSee('Kendala A: Perbaikan sinkronisasi background worker');
    $response->assertSee('Rekomendasi Nasha Academy');
    $response->assertSee('Persetujuan Klien (ACC)');
    $response->assertSee('Tugas Khusus Klien');

    $this->assertDatabaseHas('client_activity_sessions', [
        'project_id' => $this->project->id,
        'session_title' => 'Uji Coba Sistem & Evaluasi Kendala Operasional',
    ]);
});

test('user can create a new activity session', function () {
    $response = $this->post(route('client.portal.sessions.store', $this->project->share_token), [
        'session_title' => 'Audit Keamanan & Penetrasi Testing',
        'activity_type' => 'Audit & Review',
        'session_date' => '2026-10-24',
        'summary' => 'Pemeriksaan keamanan endpoint dan token otentikasi kasir.',
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('client_activity_sessions', [
        'project_id' => $this->project->id,
        'session_title' => 'Audit Keamanan & Penetrasi Testing',
        'activity_type' => 'Audit & Review',
    ]);
});

test('user can add findings, to-dos, action plans, and client tasks to a session', function () {
    $session = ClientActivitySession::create([
        'project_id' => $this->project->id,
        'session_title' => 'Sesi Evaluasi Testing',
        'activity_type' => 'Pengujian Sistem / UAT',
        'session_date' => '2026-10-23',
    ]);

    // 1. Add Finding
    $this->post(route('client.portal.sessions.findings.store', [
        'token' => $this->project->share_token,
        'session' => $session->id,
    ]), [
        'title' => 'Struk printer thermal terpotong',
        'severity' => 'tinggi',
        'document_name' => 'Foto Bukti Struk',
        'document_link' => 'https://example.com/struk.pdf',
        'note' => 'Font margin kiri terlalu mepet.',
    ])->assertRedirect();

    // 2. Add Todo
    $this->post(route('client.portal.sessions.todos.store', [
        'token' => $this->project->share_token,
        'session' => $session->id,
    ]), [
        'task' => 'Kendala E: Kalibrasi padding struk thermal 58mm',
        'status' => 'pending',
    ])->assertRedirect();

    // 3. Add Action Plan
    $this->post(route('client.portal.sessions.action-plans.store', [
        'token' => $this->project->share_token,
        'session' => $session->id,
    ]), [
        'title' => 'Implementasi Driver ESC/POS Baru',
        'target_phase' => 'Tahap 1',
        'description' => 'Gunakan library printing ESC/POS standar.',
    ])->assertRedirect();

    // 4. Add Client Task
    $this->post(route('client.portal.sessions.client-tasks.store', [
        'token' => $this->project->share_token,
        'session' => $session->id,
    ]), [
        'title' => 'Uji Cetak Struk di Printer Cabang',
        'instruction' => 'Silakan coba print transaksi demo dari tablet kasir toko.',
        'action_link' => 'https://example.com/demo-print',
        'link_label' => 'Buka Modul Test Print',
        'deadline' => '25 Okt 2026',
    ])->assertRedirect();

    $session->refresh();
    expect($session->findings)->toHaveCount(1)
        ->and($session->findings[0]['title'])->toBe('Struk printer thermal terpotong')
        ->and($session->todos)->toHaveCount(1)
        ->and($session->todos[0]['task'])->toBe('Kendala E: Kalibrasi padding struk thermal 58mm')
        ->and($session->action_plans)->toHaveCount(1)
        ->and($session->action_plans[0]['title'])->toBe('Implementasi Driver ESC/POS Baru')
        ->and($session->client_tasks)->toHaveCount(1)
        ->and($session->client_tasks[0]['title'])->toBe('Uji Cetak Struk di Printer Cabang');
});

test('user can toggle to-do status', function () {
    $session = ClientActivitySession::create([
        'project_id' => $this->project->id,
        'session_title' => 'Sesi Testing To-Do',
        'todos' => [
            [
                'id' => 'todo_abc',
                'task' => 'Kendala X: Uji Coba Transaksi QRIS',
                'status' => 'pending',
                'completed_at' => null,
                'completed_by' => null,
            ],
        ],
    ]);

    $this->post(route('client.portal.sessions.todos.toggle', [
        'token' => $this->project->share_token,
        'session' => $session->id,
        'todoId' => 'todo_abc',
    ]), ['status' => 'completed'])->assertRedirect();

    $session->refresh();
    expect($session->todos[0]['status'])->toBe('completed')
        ->and($session->todos[0]['completed_at'])->not->toBeNull();
});

test('client can approve / ACC approval request', function () {
    $session = ClientActivitySession::create([
        'project_id' => $this->project->id,
        'session_title' => 'Sesi Approval',
        'approval_requests' => [
            [
                'id' => 'appr_123',
                'title' => 'Persetujuan Nasha Academy',
                'description' => 'Apakah kurikulum Nasha Academy di-ACC?',
                'requested_by' => 'Tim Yoimo',
                'status' => 'pending',
                'client_feedback' => null,
                'responded_at' => null,
                'responded_by' => null,
            ],
        ],
    ]);

    $this->post(route('client.portal.sessions.approvals.respond', [
        'token' => $this->project->share_token,
        'session' => $session->id,
        'approvalId' => 'appr_123',
    ]), [
        'status' => 'approved',
        'client_name' => 'Pak Budi (Owner Toko)',
        'client_feedback' => 'Sudah kami review dan sangat setuju untuk dieksekusi.',
    ])->assertRedirect();

    $session->refresh();
    expect($session->approval_requests[0]['status'])->toBe('approved')
        ->and($session->approval_requests[0]['responded_by'])->toBe('Pak Budi (Owner Toko)')
        ->and($session->approval_requests[0]['client_feedback'])->toBe('Sudah kami review dan sangat setuju untuk dieksekusi.')
        ->and($session->approval_requests[0]['responded_at'])->not->toBeNull();
});

test('client can complete assigned task and post session note', function () {
    $session = ClientActivitySession::create([
        'project_id' => $this->project->id,
        'session_title' => 'Sesi Task & Note',
        'client_tasks' => [
            [
                'id' => 'ctask_123',
                'title' => 'Verifikasi Akun',
                'instruction' => 'Buka akun Anda',
                'action_link' => null,
                'status' => 'pending',
                'completed_at' => null,
                'client_note' => null,
            ],
        ],
        'client_notes' => [],
    ]);

    // Complete task
    $this->post(route('client.portal.sessions.client-tasks.complete', [
        'token' => $this->project->share_token,
        'session' => $session->id,
        'taskId' => 'ctask_123',
    ]), [
        'client_note' => 'Sudah saya verifikasi akunnya, berhasil login.',
    ])->assertRedirect();

    // Post session note outside chat
    $this->post(route('client.portal.sessions.notes.store', [
        'token' => $this->project->share_token,
        'session' => $session->id,
    ]), [
        'content' => 'Tolong prioritaskan bagian struk kasir dulu ya sebelum lanjut.',
        'author_name' => 'Ibu Rina (Client)',
    ])->assertRedirect();

    $session->refresh();
    expect($session->client_tasks[0]['status'])->toBe('completed')
        ->and($session->client_tasks[0]['client_note'])->toBe('Sudah saya verifikasi akunnya, berhasil login.')
        ->and($session->client_notes)->toHaveCount(1)
        ->and($session->client_notes[0]['content'])->toBe('Tolong prioritaskan bagian struk kasir dulu ya sebelum lanjut.')
        ->and($session->client_notes[0]['author_name'])->toBe('Ibu Rina (Client)');
});

test('user can update and delete session items (full CRUD)', function () {
    $session = ClientActivitySession::create([
        'project_id' => $this->project->id,
        'session_title' => 'Sesi CRUD Test',
        'activity_type' => 'Pengujian Sistem / UAT',
        'findings' => [
            ['id' => 'f1', 'title' => 'Finding 1', 'severity' => 'sedang', 'document_name' => '', 'document_link' => '', 'note' => ''],
        ],
        'todos' => [
            ['id' => 't1', 'task' => 'Todo 1', 'status' => 'pending'],
        ],
        'action_plans' => [
            ['id' => 'p1', 'title' => 'Plan 1', 'target_phase' => 'Tahap 1', 'description' => '', 'status' => 'planned'],
        ],
        'approval_requests' => [
            ['id' => 'a1', 'title' => 'Appr 1', 'description' => 'Desc 1', 'status' => 'pending'],
        ],
        'client_tasks' => [
            ['id' => 'c1', 'title' => 'Client Task 1', 'instruction' => 'Inst 1', 'action_link' => '', 'link_label' => '', 'deadline' => '', 'status' => 'pending'],
        ],
        'client_notes' => [
            ['id' => 'n1', 'author_name' => 'Author', 'role' => 'client', 'content' => 'Note 1', 'created_at' => '2026-10-23'],
        ],
    ]);

    // 1. Update & Delete Finding
    $this->put(route('client.portal.sessions.findings.update', [
        'token' => $this->project->share_token,
        'session' => $session->id,
        'findingId' => 'f1',
    ]), [
        'title' => 'Finding 1 Updated',
        'severity' => 'kritis',
        'document_name' => 'Doc Updated',
        'document_link' => 'https://example.com/updated',
        'note' => 'Catatan updated',
    ])->assertRedirect();

    $session->refresh();
    expect($session->findings[0]['title'])->toBe('Finding 1 Updated')
        ->and($session->findings[0]['severity'])->toBe('kritis');

    $this->delete(route('client.portal.sessions.findings.delete', [
        'token' => $this->project->share_token,
        'session' => $session->id,
        'findingId' => 'f1',
    ]))->assertRedirect();
    $session->refresh();
    expect($session->findings)->toBeEmpty();

    // 2. Update & Delete Todo
    $this->put(route('client.portal.sessions.todos.update', [
        'token' => $this->project->share_token,
        'session' => $session->id,
        'todoId' => 't1',
    ]), [
        'task' => 'Todo 1 Updated',
        'status' => 'completed',
    ])->assertRedirect();

    $session->refresh();
    expect($session->todos[0]['task'])->toBe('Todo 1 Updated')
        ->and($session->todos[0]['status'])->toBe('completed');

    $this->delete(route('client.portal.sessions.todos.delete', [
        'token' => $this->project->share_token,
        'session' => $session->id,
        'todoId' => 't1',
    ]))->assertRedirect();
    $session->refresh();
    expect($session->todos)->toBeEmpty();

    // 3. Update & Delete Action Plan
    $this->put(route('client.portal.sessions.action-plans.update', [
        'token' => $this->project->share_token,
        'session' => $session->id,
        'planId' => 'p1',
    ]), [
        'title' => 'Plan 1 Updated',
        'target_phase' => 'Tahap 2',
        'description' => 'Deskripsi updated',
        'status' => 'in_progress',
    ])->assertRedirect();

    $session->refresh();
    expect($session->action_plans[0]['title'])->toBe('Plan 1 Updated')
        ->and($session->action_plans[0]['status'])->toBe('in_progress');

    $this->delete(route('client.portal.sessions.action-plans.delete', [
        'token' => $this->project->share_token,
        'session' => $session->id,
        'planId' => 'p1',
    ]))->assertRedirect();
    $session->refresh();
    expect($session->action_plans)->toBeEmpty();

    // 4. Update & Delete Approval Request
    $this->put(route('client.portal.sessions.approvals.update', [
        'token' => $this->project->share_token,
        'session' => $session->id,
        'approvalId' => 'a1',
    ]), [
        'title' => 'Appr 1 Updated',
        'description' => 'Desc 1 Updated',
        'status' => 'pending',
    ])->assertRedirect();

    $session->refresh();
    expect($session->approval_requests[0]['title'])->toBe('Appr 1 Updated');

    $this->delete(route('client.portal.sessions.approvals.delete', [
        'token' => $this->project->share_token,
        'session' => $session->id,
        'approvalId' => 'a1',
    ]))->assertRedirect();
    $session->refresh();
    expect($session->approval_requests)->toBeEmpty();

    // 5. Update & Delete Client Task
    $this->put(route('client.portal.sessions.client-tasks.update', [
        'token' => $this->project->share_token,
        'session' => $session->id,
        'taskId' => 'c1',
    ]), [
        'title' => 'Client Task 1 Updated',
        'instruction' => 'Inst 1 Updated',
        'action_link' => 'https://example.com',
        'link_label' => 'Buka',
        'deadline' => 'Besok',
        'status' => 'completed',
    ])->assertRedirect();

    $session->refresh();
    expect($session->client_tasks[0]['title'])->toBe('Client Task 1 Updated')
        ->and($session->client_tasks[0]['status'])->toBe('completed');

    $this->delete(route('client.portal.sessions.client-tasks.delete', [
        'token' => $this->project->share_token,
        'session' => $session->id,
        'taskId' => 'c1',
    ]))->assertRedirect();
    $session->refresh();
    expect($session->client_tasks)->toBeEmpty();

    // 6. Update & Delete Note
    $this->put(route('client.portal.sessions.notes.update', [
        'token' => $this->project->share_token,
        'session' => $session->id,
        'noteId' => 'n1',
    ]), [
        'content' => 'Note 1 Updated',
    ])->assertRedirect();

    $session->refresh();
    expect($session->client_notes[0]['content'])->toBe('Note 1 Updated');

    $this->delete(route('client.portal.sessions.notes.delete', [
        'token' => $this->project->share_token,
        'session' => $session->id,
        'noteId' => 'n1',
    ]))->assertRedirect();
    $session->refresh();
    expect($session->client_notes)->toBeEmpty();

    // 7. Update & Delete Session itself
    $this->put(route('client.portal.sessions.update', [
        'token' => $this->project->share_token,
        'session' => $session->id,
    ]), [
        'session_title' => 'Sesi Renamed',
        'activity_type' => 'Review Fitur & UI/UX',
        'session_date' => '2026-10-25',
        'status' => 'completed',
        'summary' => 'Summary updated',
    ])->assertRedirect();

    $session->refresh();
    expect($session->session_title)->toBe('Sesi Renamed')
        ->and($session->activity_type)->toBe('Review Fitur & UI/UX')
        ->and($session->status)->toBe('completed');

    $this->delete(route('client.portal.sessions.delete', [
        'token' => $this->project->share_token,
        'session' => $session->id,
    ]))->assertRedirect();

    expect(ClientActivitySession::find($session->id))->toBeNull();
});
