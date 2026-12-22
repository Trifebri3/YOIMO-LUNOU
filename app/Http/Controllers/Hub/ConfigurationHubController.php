<?php

namespace App\Http\Controllers\Hub;

use App\Http\Controllers\Controller;
use App\Models\AISetting;
use App\Models\UserLinkedinAccount;
use App\Services\AIService;
use App\Services\LinkedInService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ConfigurationHubController extends Controller
{
    public const GEMINI_MODELS = [
        'gemini-3.5-flash-lite' => 'Gemini 3.5 Flash Lite (Cepat & Direkomendasikan)',
        'gemini-3.5-flash' => 'Gemini 3.5 Flash (Seimbang)',
        'gemini-3.5-pro' => 'Gemini 3.5 Pro (Analisis Mendalam)',
        'gemini-2.5-flash' => 'Gemini 2.5 Flash (Legacy)',
        'gemini-2.5-pro' => 'Gemini 2.5 Pro (Legacy)',
    ];

    public const PERSONA_TONES = [
        'Profesional & Ramah' => 'Profesional & Ramah',
        'Santai & Kasual' => 'Santai & Kasual (Seperti Rekan Kerja)',
        'Ringkas & To-the-Point' => 'Ringkas & To-the-Point (Eksekutif)',
        'Analitis & Terstruktur' => 'Analitis & Terstruktur',
        'Suportif & Memotivasi' => 'Suportif & Memotivasi',
    ];

    public function __construct(
        protected AIService $aiService,
        protected LinkedInService $linkedIn,
    ) {}

    public function index(): View
    {
        $user = Auth::user();

        $geminiSetting = AISetting::where('user_id', $user->id)
            ->where('provider', 'gemini')
            ->latest()
            ->first();

        $linkedinAccount = UserLinkedinAccount::firstOrNew(['user_id' => $user->id]);

        $geminiModels = self::GEMINI_MODELS;
        $personaTones = self::PERSONA_TONES;

        return view('hub.configuration', compact(
            'user',
            'geminiSetting',
            'linkedinAccount',
            'geminiModels',
            'personaTones'
        ));
    }

    public function saveGemini(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'api_key' => ['nullable', 'string', 'max:255'],
            'model' => ['required', 'string', 'max:80'],
            'persona_name' => ['nullable', 'string', 'max:80'],
            'persona_role' => ['nullable', 'string', 'max:120'],
            'persona_tone' => ['nullable', 'string', 'max:80'],
            'persona_instructions' => ['nullable', 'string', 'max:1500'],
        ]);

        $user = $request->user();

        $setting = AISetting::where('user_id', $user->id)
            ->where('provider', 'gemini')
            ->first();

        $apiKeyInput = trim((string) ($validated['api_key'] ?? ''));

        if (! $setting && $apiKeyInput === '') {
            return back()->withInput()->with('error', 'Masukkan Gemini API Key dari Google AI Studio terlebih dahulu.');
        }

        $extraSettings = $setting?->settings ?? [];
        $extraSettings['persona_name'] = $validated['persona_name'] ?? 'Asisten '.$user->name;
        $extraSettings['persona_role'] = $validated['persona_role'] ?? ($user->position ?: ucfirst($user->role));
        $extraSettings['persona_tone'] = $validated['persona_tone'] ?? 'Profesional & Ramah';
        $extraSettings['persona_instructions'] = $validated['persona_instructions'] ?? '';

        // Deactivate other AI providers for this user so personal Gemini is active
        AISetting::where('user_id', $user->id)->update(['is_active' => false]);

        if ($setting) {
            $updateData = [
                'name' => 'Gemini AI Studio — '.$user->name,
                'model' => $validated['model'],
                'base_url' => 'https://generativelanguage.googleapis.com',
                'is_active' => true,
                'settings' => $extraSettings,
            ];

            if ($apiKeyInput !== '' && $apiKeyInput !== '••••••••') {
                $updateData['api_key'] = $apiKeyInput;
            }

            $setting->update($updateData);
        } else {
            AISetting::create([
                'user_id' => $user->id,
                'provider' => 'gemini',
                'name' => 'Gemini AI Studio — '.$user->name,
                'api_key' => $apiKeyInput,
                'model' => $validated['model'],
                'base_url' => 'https://generativelanguage.googleapis.com',
                'is_active' => true,
                'settings' => $extraSettings,
            ]);
        }

        return back()->with('success', 'Token Gemini AI Studio & Persona pribadi Anda berhasil disimpan dan diaktifkan!');
    }

    public function testGemini(Request $request): RedirectResponse
    {
        try {
            $res = $this->aiService->chat([
                'user_id' => $request->user()->id,
                'message' => 'Halo! Perkenalkan dirimu dalam 1 kalimat singkat sesuai persona saya.',
                'temperature' => 0.6,
            ]);

            return back()->with('success', 'Koneksi Gemini berhasil! Balasan AI Anda: "'.Str::limit(trim($res->content), 180).'"');
        } catch (\Throwable $e) {
            return back()->with('error', 'Uji koneksi Gemini gagal: '.$e->getMessage());
        }
    }

    public function saveLinkedin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'linkedin_name' => ['nullable', 'string', 'max:120'],
            'linkedin_profile_url' => ['nullable', 'url', 'max:255'],
            'author_urn' => ['nullable', 'string', 'max:150'],
            'access_token' => ['nullable', 'string', 'max:2000'],
            'client_id' => ['nullable', 'string', 'max:150'],
            'client_secret' => ['nullable', 'string', 'max:255'],
            'default_visibility' => ['required', 'in:PUBLIC,CONNECTIONS'],
        ]);

        $user = $request->user();
        $account = UserLinkedinAccount::firstOrNew(['user_id' => $user->id]);

        $account->linkedin_name = $validated['linkedin_name'] ?? $account->linkedin_name;
        $account->linkedin_profile_url = $validated['linkedin_profile_url'] ?? $account->linkedin_profile_url;
        $account->author_urn = ! empty($validated['author_urn']) ? trim($validated['author_urn']) : $account->author_urn;
        $account->client_id = ! empty($validated['client_id']) ? trim($validated['client_id']) : $account->client_id;
        $account->default_visibility = $validated['default_visibility'];

        $tokenInput = trim((string) ($validated['access_token'] ?? ''));
        if ($tokenInput !== '' && $tokenInput !== '••••••••') {
            $account->access_token = $tokenInput;
            // Auto-fetch profile name & URN from LinkedIn if missing
            if (empty($account->author_urn)) {
                $profile = $this->linkedIn->fetchMemberProfile($tokenInput);
                if (! empty($profile['urn'])) {
                    $account->author_urn = $profile['urn'];
                }
                if (! empty($profile['name']) && empty($account->linkedin_name)) {
                    $account->linkedin_name = $profile['name'];
                }
            }
        }

        $secretInput = trim((string) ($validated['client_secret'] ?? ''));
        if ($secretInput !== '' && $secretInput !== '••••••••') {
            $account->client_secret = $secretInput;
        }

        if (! empty($account->access_token) && ! empty($account->author_urn)) {
            $account->is_connected = true;
            $account->connected_at = $account->connected_at ?: now();
        }

        $account->save();

        return back()->with('success', 'Konfigurasi akun LinkedIn berhasil disimpan.');
    }

    public function startLinkedinOAuth(Request $request): RedirectResponse
    {
        $account = UserLinkedinAccount::firstOrCreate(['user_id' => $request->user()->id]);
        $creds = $this->linkedIn->resolveOAuthCredentials($account);

        if ($creds['client_id'] === '' || $creds['client_secret'] === '') {
            return back()->with('error', 'Masukkan Client ID & Client Secret LinkedIn Anda di form lalu klik Simpan terlebih dahulu sebelum login OAuth.');
        }

        $state = Str::random(32);
        $request->session()->put('linkedin_oauth_state', $state);

        $redirectUri = route('hub.configuration.linkedin.callback');

        return redirect()->away($this->linkedIn->buildOAuthUrl($account, $redirectUri, $state));
    }

    public function handleLinkedinCallback(Request $request): RedirectResponse
    {
        $expectedState = $request->session()->pull('linkedin_oauth_state');
        if (! $expectedState || $request->string('state')->toString() !== $expectedState) {
            return redirect()->route('hub.configuration')->with('error', 'Sesi OAuth LinkedIn tidak valid. Silakan coba lagi.');
        }

        $code = $request->string('code')->toString();
        if ($code === '') {
            return redirect()->route('hub.configuration')->with('error', 'Otorisasi LinkedIn dibatalkan atau gagal.');
        }

        $account = UserLinkedinAccount::firstOrCreate(['user_id' => $request->user()->id]);
        $result = $this->linkedIn->completeOAuth($account, $code, route('hub.configuration.linkedin.callback'));

        return redirect()->route('hub.configuration')->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function disconnectLinkedin(Request $request): RedirectResponse
    {
        $account = $request->user()->linkedinAccount;
        if ($account) {
            $account->update([
                'access_token' => null,
                'is_connected' => false,
                'connected_at' => null,
            ]);
        }

        return back()->with('success', 'Koneksi akun LinkedIn telah diputuskan.');
    }

    public function saveProfileQuick(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'phone' => ['nullable', 'string', 'max:30'],
            'position' => ['nullable', 'string', 'max:100'],
            'bio' => ['nullable', 'string', 'max:500'],
        ]);

        $request->user()->update($validated);

        return back()->with('success', 'Profil & nomor WhatsApp alarm pribadi berhasil diperbarui.');
    }
}
