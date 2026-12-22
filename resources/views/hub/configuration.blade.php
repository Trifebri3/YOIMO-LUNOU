@extends('user.layouts.app')

@section('title', 'Dashboard Konfigurasi & Pengaturan')

@section('content')
@php
    $persona = $geminiSetting?->settings ?? [];
    $isGeminiConnected = (bool) ($geminiSetting && $geminiSetting->is_active && ! empty($geminiSetting->api_key));
    $isLinkedinConnected = $linkedinAccount->isReadyForDirectPost();
    $hasOAuthReady = (! empty($linkedinAccount->client_id) && ! empty($linkedinAccount->client_secret))
        || (! empty(config('services.linkedin.client_id')) && ! empty(config('services.linkedin.client_secret')));
@endphp
<div class="max-w-5xl mx-auto space-y-6 font-sans" x-data="{ tab: 'gemini' }">
    <!-- Flash Alerts -->
    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 rounded-2xl text-xs font-semibold">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-2xl text-xs font-semibold">
            {{ session('error') }}
        </div>
    @endif

    <!-- Header + Live Connection Status Badges -->
    <div class="bg-white border border-slate-200/80 rounded-2xl p-5 sm:p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="text-[11px] font-bold text-indigo-600 uppercase tracking-wider">Hub Konfigurasi Pribadi</span>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight mt-0.5">Pengaturan AI Gemini, LinkedIn OAuth & Akun</h1>
                <p class="text-xs text-slate-500 mt-1">Setiap akun mengatur sendiri token Gemini (AI Studio), persona pribadi, dan OAuth 2.0 LinkedIn.</p>
            </div>
            <a href="{{ route('hub.linkedin.index') }}" class="px-4 py-2 rounded-full bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700 shrink-0">
                ← Ke Posting LinkedIn
            </a>
        </div>

        <!-- Always-Visible Connection Indicators -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-100">
            <div class="p-3.5 rounded-xl border flex items-center justify-between gap-3 {{ $isGeminiConnected ? 'bg-emerald-50/70 border-emerald-200' : 'bg-slate-50 border-slate-200/80' }}">
                <div class="min-w-0">
                    <div class="text-xs font-bold text-slate-900">Google AI Studio (Gemini)</div>
                    <div class="text-[11px] text-slate-500 truncate">
                        {{ $isGeminiConnected ? ($geminiSetting->model.' · '.($persona['persona_name'] ?? 'Persona Aktif')) : 'API Key pribadi belum dipasang' }}
                    </div>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold shrink-0 {{ $isGeminiConnected ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-600' }}">
                    {{ $isGeminiConnected ? '✓ Terhubung' : 'Belum Terhubung' }}
                </span>
            </div>

            <div class="p-3.5 rounded-xl border flex items-center justify-between gap-3 {{ $isLinkedinConnected ? 'bg-emerald-50/70 border-emerald-200' : 'bg-slate-50 border-slate-200/80' }}">
                <div class="min-w-0">
                    <div class="text-xs font-bold text-slate-900">LinkedIn OAuth 2.0</div>
                    <div class="text-[11px] text-slate-500 truncate">
                        {{ $isLinkedinConnected ? ($linkedinAccount->linkedin_name ?: 'Akun LinkedIn Aktif').($linkedinAccount->connected_at ? ' · '.$linkedinAccount->connected_at->format('d M Y') : '') : 'Belum login OAuth 2.0 LinkedIn' }}
                    </div>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold shrink-0 {{ $isLinkedinConnected ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-600' }}">
                    {{ $isLinkedinConnected ? '✓ Terhubung' : 'Belum Terhubung' }}
                </span>
            </div>
        </div>
    </div>

    <!-- Clean Tabs -->
    <div class="flex flex-wrap gap-2">
        <button type="button" @click="tab = 'gemini'"
                :class="tab === 'gemini' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'"
                class="px-4 py-2 rounded-full text-xs font-bold transition-all cursor-pointer inline-flex items-center gap-1.5">
            <span>✨ Gemini AI Studio & Persona</span>
            @if($isGeminiConnected)<span class="w-2 h-2 rounded-full bg-emerald-400"></span>@endif
        </button>
        <button type="button" @click="tab = 'linkedin'"
                :class="tab === 'linkedin' ? 'bg-blue-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'"
                class="px-4 py-2 rounded-full text-xs font-bold transition-all cursor-pointer inline-flex items-center gap-1.5">
            <span>💼 LinkedIn OAuth 2.0</span>
            @if($isLinkedinConnected)<span class="w-2 h-2 rounded-full bg-emerald-400"></span>@endif
        </button>
        <button type="button" @click="tab = 'profile'"
                :class="tab === 'profile' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'"
                class="px-4 py-2 rounded-full text-xs font-bold transition-all cursor-pointer">
            👤 Profil & Alarm WhatsApp
        </button>
    </div>

    <!-- TAB 1: GEMINI AI STUDIO + PERSONAL PERSONA -->
    <div x-show="tab === 'gemini'" class="bg-white border border-slate-200/80 rounded-2xl p-6 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Token Google AI Studio (Gemini) & Persona Pribadi</h2>
                <p class="text-xs text-slate-400 mt-0.5">
                    Ambil API Key pribadi Anda di
                    <a href="https://aistudio.google.com/app/apikey" target="_blank" class="text-indigo-600 font-semibold underline">aistudio.google.com/app/apikey</a>.
                    Tersimpan terenkripsi khusus akun Anda.
                </p>
            </div>
            @if($isGeminiConnected)
                <span class="px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold">✓ Terhubung ({{ $geminiSetting->model }})</span>
            @else
                <span class="px-3 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold">Belum Terhubung</span>
            @endif
        </div>

        <form action="{{ route('hub.configuration.gemini.save') }}" method="POST" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="text-xs font-semibold text-slate-600">Gemini API Key (AI Studio)</label>
                    <input type="password" name="api_key"
                           placeholder="{{ $isGeminiConnected ? '•••••••• (Tersimpan — kosongkan jika tidak diganti)' : 'AIzaSy...' }}"
                           class="mt-1 w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl font-mono focus:bg-white">
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-600">Model Gemini</label>
                    <select name="model" required class="mt-1 w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold focus:bg-white">
                        @foreach($geminiModels as $mKey => $mLabel)
                            <option value="{{ $mKey }}" @selected(($geminiSetting?->model ?? 'gemini-3.5-flash-lite') === $mKey)>{{ $mLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100">
                <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wider mb-3">Sesuaikan Persona AI dengan Diri Anda</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="text-xs font-semibold text-slate-600">Nama Asisten AI Anda</label>
                        <input type="text" name="persona_name" value="{{ old('persona_name', $persona['persona_name'] ?? 'Asisten '.$user->name) }}"
                               placeholder="Contoh: Partner Kerja Tri" class="mt-1 w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-600">Peran / Profesi Anda</label>
                        <input type="text" name="persona_role" value="{{ old('persona_role', $persona['persona_role'] ?? ($user->position ?: '')) }}"
                               placeholder="Contoh: Project Manager / Developer" class="mt-1 w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-600">Gaya Bahasa AI</label>
                        <select name="persona_tone" class="mt-1 w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                            @foreach($personaTones as $tKey => $tLabel)
                                <option value="{{ $tKey }}" @selected(($persona['persona_tone'] ?? 'Profesional & Ramah') === $tKey)>{{ $tLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="mt-3">
                    <label class="text-xs font-semibold text-slate-600">Instruksi Persona Khusus (Cara AI Menjawab Anda)</label>
                    <textarea name="persona_instructions" rows="3"
                              placeholder="Contoh: Jawab singkat dengan bullet point, panggil saya Mas/Kak, fokus ke solusi praktis dan jadwal kerja."
                              class="mt-1 w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl">{{ old('persona_instructions', $persona['persona_instructions'] ?? '') }}</textarea>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                <button type="submit" class="px-5 py-2.5 rounded-full bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm cursor-pointer">
                    Simpan Token Gemini & Persona
                </button>
            </div>
        </form>

        @if($isGeminiConnected)
            <div class="pt-4 border-t border-slate-100 flex items-center justify-between gap-3">
                <span class="text-xs text-slate-500">Pastikan token Gemini & persona Anda merespons dengan benar:</span>
                <form action="{{ route('hub.configuration.gemini.test') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-full bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700 cursor-pointer">
                        Tes Koneksi Gemini
                    </button>
                </form>
            </div>
        @endif
    </div>

    <!-- TAB 2: LINKEDIN OAUTH 2.0 SETTINGS ONLY (Clean, No Unused Fields!) -->
    <div x-show="tab === 'linkedin'" x-cloak class="bg-white border border-slate-200/80 rounded-2xl p-6 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-sm font-bold text-slate-900">LinkedIn OAuth 2.0 Settings</h2>
                <p class="text-xs text-slate-400 mt-0.5">Masukkan Client ID & Primary Client Secret dari LinkedIn Developer Anda, lalu klik Login LinkedIn untuk menghubungkan akun.</p>
            </div>
            @if($isLinkedinConnected)
                <span class="px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold">✓ Terhubung ({{ $linkedinAccount->linkedin_name ?: 'LinkedIn' }})</span>
            @else
                <span class="px-3 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold">Belum Terhubung</span>
            @endif
        </div>

        @if($isLinkedinConnected)
            <div class="p-4 rounded-2xl bg-emerald-50/70 border border-emerald-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="text-xs font-bold text-emerald-900">✓ Akun LinkedIn Terhubung & Siap Auto-Post</div>
                    <div class="text-[11px] text-emerald-800 mt-0.5">
                        Profil: <strong>{{ $linkedinAccount->linkedin_name ?: 'Akun LinkedIn Anda' }}</strong>
                        @if($linkedinAccount->connected_at) · Terhubung sejak {{ $linkedinAccount->connected_at->translatedFormat('d M Y H:i') }} @endif
                    </div>
                </div>
                <form action="{{ route('hub.configuration.linkedin.disconnect') }}" method="POST" onsubmit="return confirm('Putuskan koneksi akun LinkedIn?')">
                    @csrf
                    <button type="submit" class="px-3.5 py-1.5 rounded-full bg-white border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-bold cursor-pointer">
                        Putuskan Koneksi
                    </button>
                </form>
            </div>
        @endif

        <form action="{{ route('hub.configuration.linkedin.save') }}" method="POST" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="text-xs font-semibold text-slate-600">Client ID *</label>
                    <input type="text" name="client_id" required value="{{ old('client_id', $linkedinAccount->client_id) }}" placeholder="Contoh: 869cbg8q7kf0xa"
                           class="mt-1 w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl font-mono focus:bg-white">
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-600">Primary Client Secret *</label>
                    <input type="password" name="client_secret" placeholder="{{ $linkedinAccount->client_secret ? '•••••••• (Tersimpan — kosongkan jika tetap)' : 'Tempel Primary Client Secret...' }}"
                           class="mt-1 w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl font-mono focus:bg-white">
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-600">Default Visibilitas Post</label>
                    <select name="default_visibility" class="mt-1 w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold focus:bg-white">
                        <option value="PUBLIC" @selected(($linkedinAccount->default_visibility ?? 'PUBLIC') === 'PUBLIC')>Publik (Semua Orang)</option>
                        <option value="CONNECTIONS" @selected(($linkedinAccount->default_visibility ?? 'PUBLIC') === 'CONNECTIONS')>Koneksi Saja</option>
                    </select>
                </div>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 text-xs text-slate-600 space-y-1">
                <div class="font-semibold text-slate-700">Authorized Redirect URL (Salin ke LinkedIn Developer → Auth → OAuth 2.0 settings):</div>
                <code class="block px-3 py-2 bg-white border border-slate-200 rounded-lg font-mono text-[11px] text-slate-800 break-all">{{ route('hub.configuration.linkedin.callback') }}</code>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-1">
                <button type="submit" class="px-5 py-2.5 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm cursor-pointer">
                    1. Simpan OAuth 2.0 Settings
                </button>
                @if($hasOAuthReady)
                    <a href="{{ route('hub.configuration.linkedin.oauth') }}" class="px-5 py-2.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm">
                        {{ $isLinkedinConnected ? '2. Hubungkan Ulang LinkedIn →' : '2. Login & Hubungkan LinkedIn →' }}
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- TAB 3: PROFILE & WHATSAPP ALARM -->
    <div x-show="tab === 'profile'" x-cloak class="bg-white border border-slate-200/80 rounded-2xl p-6 space-y-5">
        <div class="border-b border-slate-100 pb-4">
            <h2 class="text-sm font-bold text-slate-900">Profil & Nomor WhatsApp Alarm Pribadi</h2>
            <p class="text-xs text-slate-400 mt-0.5">Nomor WhatsApp ini digunakan untuk menerima alarm To-Do List, Agenda Meeting, dan notifikasi tugas.</p>
        </div>

        <form action="{{ route('hub.configuration.profile.save') }}" method="POST" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="text-xs font-semibold text-slate-600">Nomor WhatsApp (Alarm & Notifikasi)</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="628xxxxxxxxxx"
                           class="mt-1 w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-mono">
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-600">Posisi / Jabatan</label>
                    <input type="text" name="position" value="{{ old('position', $user->position) }}" placeholder="Product Lead / Engineer"
                           class="mt-1 w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div>
                <label class="text-xs font-semibold text-slate-600">Bio Singkat</label>
                <textarea name="bio" rows="2" class="mt-1 w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">{{ old('bio', $user->bio) }}</textarea>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <button type="submit" class="px-5 py-2.5 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">
                    Simpan Profil & Nomor WA
                </button>
                <div class="flex items-center gap-3 text-xs font-semibold">
                    <a href="{{ route('profile.edit') }}" class="text-indigo-600 hover:underline">Ubah Password & Avatar →</a>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
