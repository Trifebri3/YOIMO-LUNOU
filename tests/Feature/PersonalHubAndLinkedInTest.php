<?php

use App\Models\AISetting;
use App\Models\PersonalAgenda;
use App\Models\PersonalNote;
use App\Models\PersonalReminder;
use App\Models\PersonalTask;
use App\Models\User;
use App\Models\UserLinkedinAccount;
use App\Models\UserLinkedinPost;
use App\Models\UserPortfolioWork;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->member = User::factory()->create([
        'role' => 'user',
        'email_verified_at' => now(),
    ]);

    $this->manager = User::factory()->create([
        'role' => 'management',
        'email_verified_at' => now(),
    ]);
});

test('both management and regular users can access separated operational and configuration hubs', function () {
    foreach ([$this->member, $this->manager] as $actor) {
        $this->actingAs($actor)
            ->get(route('hub.operational'))
            ->assertSuccessful()
            ->assertSee('LinkedIn AI Studio');

        $this->actingAs($actor)
            ->get(route('hub.configuration'))
            ->assertSuccessful()
            ->assertSee('Token Google AI Studio (Gemini)');
    }
});

test('each user can configure their own gemini ai studio token and personal persona independently', function () {
    $this->actingAs($this->member)
        ->post(route('hub.configuration.gemini.save'), [
            'api_key' => 'AIzaSyMemberPersonalKey123',
            'model' => 'gemini-2.5-flash',
            'persona_name' => 'Asisten Budi',
            'persona_role' => 'Backend Engineer',
            'persona_tone' => 'Ringkas & To-the-Point',
            'persona_instructions' => 'Jawab pakai bullet point singkat.',
        ])
        ->assertRedirect();

    $memberSetting = AISetting::where('user_id', $this->member->id)->where('provider', 'gemini')->first();
    expect($memberSetting)->not->toBeNull();
    expect($memberSetting->is_active)->toBeTrue();
    expect($memberSetting->api_key)->toBe('AIzaSyMemberPersonalKey123');
    expect($memberSetting->settings['persona_name'])->toBe('Asisten Budi');
    expect($memberSetting->settings['persona_instructions'])->toBe('Jawab pakai bullet point singkat.');

    // Manager remains completely isolated
    expect(AISetting::where('user_id', $this->manager->id)->count())->toBe(0);
});

test('user can publish linkedin post via quick share mode and direct connected account mode', function () {
    Http::fake([
        'https://api.linkedin.com/v2/ugcPosts' => Http::response(['id' => 'urn:li:share:999888'], 201, ['x-restli-id' => 'urn:li:share:999888']),
    ]);

    // 1. Quick Share Mode (works without API token)
    $this->actingAs($this->member)
        ->post(route('hub.operational.linkedin.publish'), [
            'mode' => 'quick_share',
            'content' => 'Hari ini selesai merilis modul YOIN Connect!',
            'share_url' => 'https://yoin.id/showcase',
            'visibility' => 'PUBLIC',
        ])
        ->assertRedirect()
        ->assertSessionHas('linkedin_quick_share_url');

    expect(UserLinkedinPost::where('user_id', $this->member->id)->where('mode', 'quick_share')->count())->toBe(1);

    // 2. Configure Connected LinkedIn Account
    $this->actingAs($this->member)
        ->post(route('hub.configuration.linkedin.save'), [
            'linkedin_name' => 'Tri Febriansah',
            'author_urn' => 'urn:li:person:abc12345',
            'access_token' => 'AQV_test_linkedin_token',
            'default_visibility' => 'PUBLIC',
        ])
        ->assertRedirect();

    $account = UserLinkedinAccount::where('user_id', $this->member->id)->first();
    expect($account)->not->toBeNull();
    expect($account->isReadyForDirectPost())->toBeTrue();

    // 3. Direct API Post Mode
    $this->actingAs($this->member->fresh())
        ->post(route('hub.operational.linkedin.publish'), [
            'mode' => 'direct_api',
            'content' => 'Direct post dari Hub Operasional YOIMO!',
            'visibility' => 'PUBLIC',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $directPost = UserLinkedinPost::where('user_id', $this->member->id)->where('mode', 'direct_api')->first();
    expect($directPost)->not->toBeNull();
    expect($directPost->status)->toBe('published');
    expect($directPost->external_post_id)->toBe('urn:li:share:999888');
});

test('user can schedule linkedin post with custom category and uploaded documentation and publish via scheduler', function () {
    Storage::fake('public');
    Http::fake([
        'https://api.linkedin.com/v2/ugcPosts' => Http::response(['id' => 'urn:li:share:sched-1'], 201),
    ]);

    UserLinkedinAccount::create([
        'user_id' => $this->member->id,
        'linkedin_name' => 'Member Test',
        'author_urn' => 'urn:li:person:sched123',
        'access_token' => 'AQV_sched_token',
        'is_connected' => true,
        'connected_at' => now(),
    ]);

    $this->actingAs($this->member)
        ->post(route('hub.operational.linkedin.publish'), [
            'mode' => 'direct_api',
            'action_type' => 'schedule',
            'scheduled_at' => now()->subMinute()->format('Y-m-d H:i:s'),
            'category' => 'Lainnya',
            'custom_category' => 'Launching Produk',
            'raw_input' => 'Hari ini launching fitur baru',
            'content' => 'Resmi merilis fitur LinkedIn AI Studio di YOIMO!',
            'visibility' => 'PUBLIC',
            'media' => UploadedFile::fake()->create('dokumentasi.pdf', 100, 'application/pdf'),
        ])
        ->assertRedirect();

    $post = UserLinkedinPost::where('user_id', $this->member->id)->first();
    expect($post)->not->toBeNull();
    expect($post->status)->toBe('scheduled');
    expect($post->category)->toBe('Launching Produk');
    expect($post->media_path)->not->toBeNull();
    Storage::disk('public')->assertExists($post->media_path);

    // Run scheduler command -> publishes scheduled post
    $this->artisan('linkedin:publish-scheduled')->assertSuccessful();
    expect($post->fresh()->status)->toBe('published');
});

test('ai daily commit saves completed tasks, planned todos, scheduled meeting agendas with alarm, and daily report note', function () {
    $mappedPayload = [
        'completed_items' => [
            ['title' => 'Selesai revisi dashboard AGRONEX'],
        ],
        'planned_todos' => [
            ['title' => 'Follow up Pak Hegi', 'due_date' => now()->addDay()->toDateString(), 'due_time' => '10:00'],
        ],
        'scheduled_agendas' => [
            ['title' => 'Meeting Sprint Tim YOIN', 'start_date' => now()->addDays(7)->toDateString(), 'start_time' => '14:00', 'location_type' => 'online', 'location_name' => 'Zoom'],
        ],
        'daily_report_title' => 'Report Harian 23 Des 2026',
        'daily_report_summary' => 'Selesai revisi AGRONEX, besok follow up Pak Hegi, minggu depan meeting sprint.',
    ];

    $this->actingAs($this->member)
        ->post(route('user.daily.ai-commit'), [
            'payload_json' => json_encode($mappedPayload),
        ])
        ->assertRedirect();

    expect(PersonalTask::where('user_id', $this->member->id)->where('status', 'completed')->count())->toBe(1);
    expect(PersonalTask::where('user_id', $this->member->id)->where('status', 'pending')->count())->toBe(1);
    expect(PersonalAgenda::where('user_id', $this->member->id)->where('title', 'Meeting Sprint Tim YOIN')->exists())->toBeTrue();
    expect(PersonalReminder::where('user_id', $this->member->id)->count())->toBe(2);
    expect(PersonalNote::where('user_id', $this->member->id)->where('title', 'Report Harian 23 Des 2026')->exists())->toBeTrue();
});

test('user can use dedicated posting linkedin studio to add works, view 6 categories, and export csv', function () {
    $this->actingAs($this->member)
        ->get(route('hub.linkedin.index'))
        ->assertSuccessful()
        ->assertSee('Catat Cepat (AI / Suara)')
        ->assertSee('Real Project & Startup');

    $this->actingAs($this->member)
        ->post(route('hub.linkedin.works.store'), [
            'category' => 'real_startup',
            'title' => 'KasirFlow SaaS — Multi-Outlet POS',
            'organization' => 'KasirFlow Startup',
            'role_title' => 'Co-Founder & Tech Lead',
            'description' => 'Mengarsiteki SaaS PWA untuk 18 outlet aktif.',
            'impact_metrics' => '18 outlet aktif | 12.000+ transaksi/bulan',
            'skills' => 'Laravel, Tailwind, AI',
        ])
        ->assertRedirect();

    expect(UserPortfolioWork::where('user_id', $this->member->id)->where('title', 'KasirFlow SaaS — Multi-Outlet POS')->exists())->toBeTrue();

    $this->actingAs($this->member)
        ->get(route('hub.linkedin.works.export-csv'))
        ->assertSuccessful();
});

test('direct linkedin post uploads attached image via registerUpload and publishes IMAGE ugcPost', function () {
    Storage::fake('public');

    Http::fake([
        'https://api.linkedin.com/v2/assets?action=registerUpload' => Http::response([
            'value' => [
                'asset' => 'urn:li:digitalmediaAsset:img-asset-001',
                'uploadMechanism' => [
                    'com.linkedin.digitalmedia.uploading.MediaUploadHttpRequest' => [
                        'uploadUrl' => 'https://api.linkedin.com/mediaUpload/img-asset-001',
                    ],
                ],
            ],
        ], 200),
        'https://api.linkedin.com/mediaUpload/img-asset-001' => Http::response('', 201),
        'https://api.linkedin.com/v2/ugcPosts' => Http::response(['id' => 'urn:li:share:img-post-001'], 201, ['x-restli-id' => 'urn:li:share:img-post-001']),
    ]);

    UserLinkedinAccount::create([
        'user_id' => $this->member->id,
        'linkedin_name' => 'Tri Febriansah',
        'author_urn' => 'urn:li:person:imguser1',
        'access_token' => 'AQV_img_token',
        'is_connected' => true,
        'connected_at' => now(),
    ]);

    $this->actingAs($this->member)
        ->post(route('hub.operational.linkedin.publish'), [
            'mode' => 'direct_api',
            'action_type' => 'now',
            'content' => 'Dokumentasi rilis baru dengan foto!',
            'visibility' => 'PUBLIC',
            'media' => UploadedFile::fake()->image('rilis.jpg', 400, 300),
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    Http::assertSent(fn ($request) => $request->url() === 'https://api.linkedin.com/v2/assets?action=registerUpload');
    Http::assertSent(fn ($request) => $request->url() === 'https://api.linkedin.com/mediaUpload/img-asset-001' && $request->method() === 'PUT');
    Http::assertSent(function ($request) {
        if ($request->url() !== 'https://api.linkedin.com/v2/ugcPosts') {
            return false;
        }
        $body = $request->data();

        return ($body['specificContent']['com.linkedin.ugc.ShareContent']['shareMediaCategory'] ?? null) === 'IMAGE'
            && ($body['specificContent']['com.linkedin.ugc.ShareContent']['media'][0]['media'] ?? null) === 'urn:li:digitalmediaAsset:img-asset-001';
    });
});
