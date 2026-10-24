@extends('user.layouts.app')

@section('title', 'Pengaturan Privat & Integrasi — Area Privat')

@section('content')
<div class="space-y-6 sm:space-y-8 font-sans pb-16">

    <!-- Flash Message -->
    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-2xl text-xs font-semibold flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-slate-400 hover:text-slate-600 font-bold">&times;</button>
        </div>
    @endif

    <!-- Header Section -->
    <div>
        <div class="flex items-center gap-2 mb-1">
            <a href="{{ route('private.overview') }}" class="text-xs font-bold text-slate-400 hover:text-indigo-600">Area Privat</a>
            <span class="text-xs text-slate-300">/</span>
            <span class="text-xs font-bold text-indigo-600">Pengaturan Privat</span>
        </div>
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Pengaturan & Privasi Data</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">Kelola integrasi kalender, izin sinkronisasi email, perlindungan privasi data pribadi, dan ekspor cadangan.</p>
    </div>

    <!-- 1. Prinsip Keamanan & Isolasi Data -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-sm space-y-4">
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
            </span>
            <div>
                <h2 class="text-base font-black text-slate-900">Jaminan Privasi & Perlindungan Data</h2>
                <p class="text-xs text-slate-500">Standar isolasi keamanan yang diterapkan pada Area Privat Anda.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-1">
                <span class="text-xs font-black text-slate-900 flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                    Isolasi Total dari Proyek
                </span>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Seluruh agenda, catatan, biaya, dan tugas pribadi Anda dienkapsulasi dan tidak pernah dibagikan ke workspace proyek perusahaan.
                </p>
            </div>

            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-1">
                <span class="text-xs font-black text-slate-900 flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                    Akses Tunggal Pemilik Akun
                </span>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Data privat hanya dapat dibaca dan dimodifikasi oleh akun Anda (ID: {{ Auth::id() }}), rekan satu tim atau manajer tidak dapat melihatnya.
                </p>
            </div>
        </div>
    </div>

    <!-- 2. Integrasi Layanan Eksternal (Google & Microsoft) -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-sm space-y-5">
        <div>
            <h2 class="text-base font-black text-slate-900">Integrasi Eksternal (Gmail & Google Calendar)</h2>
            <p class="text-xs text-slate-500">Hubungkan akun Google Anda untuk sinkronisasi agenda dan deteksi otomatis undangan acara.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <!-- Google Integration Card -->
            <div class="p-5 rounded-2xl border border-slate-200 bg-slate-50/50 space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-6 h-6" viewBox="0 0 24 24">
                            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                        </svg>
                        <span class="font-bold text-sm text-slate-900">Google Workspace</span>
                    </div>
                    <span class="text-[10px] font-bold text-slate-400 bg-white px-2 py-0.5 rounded-md border border-slate-200">Belum Terhubung</span>
                </div>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Sinkronkan jadwal di Google Calendar dan izinkan asisten AI mendeteksi undangan rapat dari inbox Gmail Anda.
                </p>
                <div class="pt-2">
                    <button type="button" onclick="alert('Untuk mengaktifkan integrasi Google, tambahkan GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET pada file konfigurasi .env.')" 
                            class="px-4 py-2 bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold transition-all shadow-xs">
                        Hubungkan Akun Google
                    </button>
                </div>
            </div>

            <!-- Microsoft Outlook Integration Card -->
            <div class="p-5 rounded-2xl border border-slate-200 bg-slate-50/50 space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-6 h-6 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                        <span class="font-bold text-sm text-slate-900">Microsoft Outlook / 365</span>
                    </div>
                    <span class="text-[10px] font-bold text-slate-400 bg-white px-2 py-0.5 rounded-md border border-slate-200">Tersedia</span>
                </div>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Hubungkan akun kantor atau kampus untuk mengimpor jadwal kalender meeting secara aman.
                </p>
                <div class="pt-2">
                    <button type="button" onclick="alert('Dukungan Microsoft Graph API siap diintegrasikan pada Tahap 3.')" 
                            class="px-4 py-2 bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold transition-all shadow-xs">
                        Hubungkan Akun Outlook
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Backup & Ekspor Data Pribadi -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-sm space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-base font-black text-slate-900">Cadangan & Ekspor Seluruh Data Pribadi</h2>
                <p class="text-xs text-slate-500">Unduh seluruh catatan, jadwal agenda, to-do list, pengingat, dan riwayat perjalanan Anda dalam format JSON.</p>
            </div>
        </div>

        <div class="p-4 rounded-2xl bg-indigo-50/60 border border-indigo-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <span class="text-xs font-bold text-indigo-900">Cadangan Data Pribadi (JSON Standar)</span>
                <p class="text-[11px] text-slate-500">Mencakup tabel agenda, reminder, notes, tasks, trips, dan expenses milik Anda.</p>
            </div>

            <a href="{{ route('private.settings.export') }}" 
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-md transition-all active:scale-95 shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                <span>Unduh Cadangan JSON</span>
            </a>
        </div>
    </div>

</div>
@endsection
