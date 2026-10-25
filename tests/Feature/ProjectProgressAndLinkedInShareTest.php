<?php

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
        'name' => 'Project Edukasi Inovasi',
        'category' => 'Social Innovation',
        'status' => 'Active',
        'progress_percentage' => 0,
        'current_stage' => 'Planning',
    ]);
});

test('project automatically generates share_token for linkedin sharing and client portal', function () {
    expect($this->project->share_token)->not->toBeNull()
        ->and(strlen($this->project->share_token))->toBeGreaterThanOrEqual(16);
});

test('management can update project progress manually', function () {
    $response = $this->actingAs($this->manager)->post(route('management.projects.update-progress', $this->project->id), [
        'mode' => 'manual',
        'progress_percentage' => 65,
        'current_stage' => 'Development',
    ]);

    $response->assertRedirect();
    $this->project->refresh();

    expect($this->project->is_manual_progress)->toBeTrue()
        ->and($this->project->progress_percentage)->toBe(65)
        ->and($this->project->current_stage)->toBe('Development');
});

test('management can reset project progress to auto calculation', function () {
    // Set manual first
    $this->project->setManualProgress(80, 'Review');
    expect($this->project->is_manual_progress)->toBeTrue();

    // Reset to auto
    $response = $this->actingAs($this->manager)->post(route('management.projects.update-progress', $this->project->id), [
        'mode' => 'auto',
    ]);

    $response->assertRedirect();
    $this->project->refresh();

    expect($this->project->is_manual_progress)->toBeFalse();
});

test('management project show page renders linkedin share button and progress controls', function () {
    $response = $this->actingAs($this->manager)->get(route('management.projects.show', $this->project->id));

    $response->assertStatus(200);
    $response->assertSee('Share LinkedIn');
    $response->assertSee('Atur Progres');
    $response->assertSee('linkedInShareModal', false);
    $response->assertSee('progressAdjustModal', false);
});

test('user project show page renders linkedin share button and progress controls', function () {
    $response = $this->actingAs($this->manager)->get(route('user.projects.show', $this->project->id));

    $response->assertStatus(200);
    $response->assertSee('Share LinkedIn');
    $response->assertSee('Atur Manual');
    $response->assertSee('linkedInShareModal', false);
    $response->assertSee('progressAdjustModal', false);
});

test('public client portal page is viewable with share token and contains open graph linkedin tags', function () {
    $response = $this->get(route('client.portal.show', $this->project->share_token));

    $response->assertStatus(200);
    $response->assertSee('og:url', false);
    $response->assertSee('og:title', false);
    $response->assertSee('Portal Klien: '.$this->project->name);
});

test('client portal reflects updated manual and auto project progress percentage', function () {
    // Initially 0%
    $response = $this->get(route('client.portal.show', $this->project->share_token));
    $response->assertStatus(200);
    $response->assertSee('0%');

    // Set manual progress to 75%
    $this->project->setManualProgress(75, 'Review');
    $this->project->refresh();

    // Client portal should now show 75% and Review stage
    $response = $this->get(route('client.portal.show', $this->project->share_token));
    $response->assertStatus(200);
    $response->assertSee('75%');
    $response->assertSee('Review');
    $response->assertSee('Bagikan ke LinkedIn');
});
