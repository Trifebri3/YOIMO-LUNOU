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

    $this->activeProject = Project::create([
        'company_profile_id' => $this->company->id,
        'created_by' => $this->manager->id,
        'name' => 'Project Alpha Berjalan',
        'category' => 'Web App',
        'status' => 'Active',
        'is_archived' => false,
    ]);

    $this->uatProject = Project::create([
        'company_profile_id' => $this->company->id,
        'created_by' => $this->manager->id,
        'name' => 'Project Beta UAT',
        'category' => 'Mobile App',
        'status' => 'UAT',
        'is_archived' => true,
    ]);

    $this->completedProject = Project::create([
        'company_profile_id' => $this->company->id,
        'created_by' => $this->manager->id,
        'name' => 'Project Gamma Selesai',
        'category' => 'Cloud System',
        'status' => 'Completed',
        'is_archived' => true,
    ]);
});

test('management project index defaults to active projects only and hides UAT and completed projects', function () {
    $response = $this->actingAs($this->manager)->get(route('management.projects.index'));

    $response->assertStatus(200);
    $response->assertViewHas('projects', function ($projects) {
        return $projects->contains($this->activeProject)
            && ! $projects->contains($this->uatProject)
            && ! $projects->contains($this->completedProject);
    });
    $response->assertSee('Masih Berjalan');
    $response->assertSee('Arsip UAT');
    $response->assertSee('Arsip Selesai');
});

test('management project index can filter to UAT archive', function () {
    $response = $this->actingAs($this->manager)->get(route('management.projects.index', ['filter' => 'uat']));

    $response->assertStatus(200);
    $response->assertViewHas('projects', function ($projects) {
        return $projects->contains($this->uatProject)
            && ! $projects->contains($this->activeProject)
            && ! $projects->contains($this->completedProject);
    });
});

test('management project index can filter to completed archive', function () {
    $response = $this->actingAs($this->manager)->get(route('management.projects.index', ['filter' => 'completed']));

    $response->assertStatus(200);
    $response->assertViewHas('projects', function ($projects) {
        return $projects->contains($this->completedProject)
            && ! $projects->contains($this->activeProject)
            && ! $projects->contains($this->uatProject);
    });
});

test('manager can quickly update status to UAT and project moves to UAT archive', function () {
    $response = $this->actingAs($this->manager)->post(route('management.projects.update-status', $this->activeProject->id), [
        'status' => 'UAT',
    ]);

    $response->assertSessionHas('success');
    $this->activeProject->refresh();
    expect($this->activeProject->status)->toBe('UAT');
    expect($this->activeProject->is_archived)->toBeTrue();
});

test('manager can quickly update status to Completed and project moves to Completed archive', function () {
    $response = $this->actingAs($this->manager)->post(route('management.projects.update-status', $this->activeProject->id), [
        'status' => 'Completed',
    ]);

    $response->assertSessionHas('success');
    $this->activeProject->refresh();
    expect($this->activeProject->status)->toBe('Completed');
    expect($this->activeProject->is_archived)->toBeTrue();
    expect($this->activeProject->progress_percentage)->toBe(100);
});

test('manager can restore UAT or Completed project back to active', function () {
    $response = $this->actingAs($this->manager)->post(route('management.projects.update-status', $this->uatProject->id), [
        'status' => 'Active',
    ]);

    $response->assertSessionHas('success');
    $this->uatProject->refresh();
    expect($this->uatProject->status)->toBe('Active');
    expect($this->uatProject->is_archived)->toBeFalse();
});

test('company workspace dashboard defaults to active projects only and shows folder tabs and counts', function () {
    $response = $this->actingAs($this->manager)->get(route('management.company.workspace', $this->company->id));

    $response->assertStatus(200);
    $response->assertViewHas('projects', function ($projects) {
        return $projects->contains($this->activeProject)
            && ! $projects->contains($this->uatProject)
            && ! $projects->contains($this->completedProject);
    });
    $response->assertSee('Masih Berjalan');
    $response->assertSee('Arsip UAT');
    $response->assertSee('Arsip Selesai');
    $response->assertSee('Semua Proyek');
});

test('company workspace dashboard can filter to UAT archive folder', function () {
    $response = $this->actingAs($this->manager)->get(route('management.company.workspace', [
        'company' => $this->company->id,
        'folder' => 'uat',
    ]));

    $response->assertStatus(200);
    $response->assertViewHas('projects', function ($projects) {
        return $projects->contains($this->uatProject)
            && ! $projects->contains($this->activeProject)
            && ! $projects->contains($this->completedProject);
    });
    $response->assertSee('Folder Arsip UAT');
});

test('company workspace dashboard can filter to completed archive folder', function () {
    $response = $this->actingAs($this->manager)->get(route('management.company.workspace', [
        'company' => $this->company->id,
        'folder' => 'completed',
    ]));

    $response->assertStatus(200);
    $response->assertViewHas('projects', function ($projects) {
        return $projects->contains($this->completedProject)
            && ! $projects->contains($this->activeProject)
            && ! $projects->contains($this->uatProject);
    });
    $response->assertSee('Folder Arsip Selesai');
});

test('company workspace dashboard can filter to all projects folder', function () {
    $response = $this->actingAs($this->manager)->get(route('management.company.workspace', [
        'company' => $this->company->id,
        'folder' => 'all',
    ]));

    $response->assertStatus(200);
    $response->assertViewHas('projects', function ($projects) {
        return $projects->contains($this->activeProject)
            && $projects->contains($this->uatProject)
            && $projects->contains($this->completedProject);
    });
});
