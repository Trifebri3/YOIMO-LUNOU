<?php

use App\Models\AISetting;
use App\Models\User;
use App\Models\UserLinkedinAccount;
use App\Models\UserLinkedinPost;
use Illuminate\Support\Facades\Http;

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
            ->assertSee('LinkedIn Publisher Studio');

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
