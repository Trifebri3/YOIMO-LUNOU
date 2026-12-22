@extends('user.layouts.app')

@section('title', 'Overview — Area Privat (Personal Life OS)')

@section('content')
<div class="space-y-6 sm:space-y-8 font-sans pb-12">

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

    <!-- Hero Header Area Privat -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-900 via-indigo-800 to-slate-900 text-white p-6 sm:p-8 shadow-xl border border-indigo-700/40">
        <!-- Background Glow Accent -->
        <div class="absolute -top-24 -right-24 w-80 h-80 bg-indigo-500/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -left-24 w-80 h-80 bg-purple-500/20 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="space-y-2">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider bg-white/10 backdrop-blur-md text-indigo-200 border border-white/10">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        Area Privat · Personal Life OS
                    </span>
                    <span class="text-xs text-indigo-200/80 font-medium">Terisolasi dari Project Workspace</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white">
                    Halo, {{ Auth::user()->name }}
                </h1>
                <p class="text-xs sm:text-sm text-indigo-100/90 max-w-2xl leading-relaxed">
                    Pusat kendali kehidupan sehari-hari: kelola agenda pribadi, follow-up email, pengingat penting, catatan pertemuan, dan perencanaan perjalanan di satu tempat aman.
                </p>
                <div class="text-[11px] font-semibold text-indigo-300 pt-1 flex items-center gap-2">
                    <svg class="w-4 h-4 text-indigo-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    <span>{{ now()->translatedFormat('l, d F Y') }}</span>
                </div>
            </div>

            <!-- Quick Action Buttons -->
            <div class="flex flex-wrap gap-2.5 shrink-0">
                <a href="{{ route('private.agenda.index') }}" 
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-white text-indigo-900 font-bold text-xs hover:bg-indigo-50 transition-all shadow-md active:scale-95">
                    <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    <span>Agenda Baru</span>
                </a>
                <a href="{{ route('private.reminders.index') }}" 
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-indigo-700/60 hover:bg-indigo-700 border border-white/20 text-white font-bold text-xs transition-all active:scale-95">
                    <svg class="w-4 h-4 text-indigo-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>Pasang Reminder</span>
                </a>
                <a href="{{ route('private.notes.index') }}" 
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-indigo-700/60 hover:bg-indigo-700 border border-white/20 text-white font-bold text-xs transition-all active:scale-95">
                    <svg class="w-4 h-4 text-indigo-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                    <span>Tulis Catatan</span>
                </a>
            </div>
        </div>
    </div>

    <!-- VOICE & KOLOM DESKRIPTIF AI HARIAN (Bilang Aja → AI Petakan ke To-Do, Kalender + Alarm WA/Email & Report) -->
    <div class="bg-white border border-indigo-200/80 rounded-3xl p-5 sm:p-6 shadow-sm space-y-3.5"
         x-data="{
            story: '',
            recording: false,
            recognition: null,
            loading: false,
            error: '',
            mapped: null,
            copied: false,
            toggleVoice() {
                const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
                if (!SR) {
                    this.error = 'Browser Anda belum mendukung input suara (gunakan Chrome / Edge).';
                    return;
                }
                if (this.recording && this.recognition) {
                    this.recognition.stop();
                    this.recording = false;
                    return;
                }
                this.error = '';
                this.recognition = new SR();
                this.recognition.lang = 'id-ID';
                this.recognition.continuous = true;
                this.recognition.interimResults = false;
                this.recognition.onresult = (e) => {
                    let t = '';
                    for (let i = e.resultIndex; i < e.results.length; i++) {
                        t += e.results[i][0].transcript + ' ';
                    }
                    this.story = (this.story ? this.story + ' ' : '') + t.trim();
                };
                this.recognition.onerror = () => { this.recording = false; };
                this.recognition.onend = () => { this.recording = false; };
                this.recognition.start();
                this.recording = true;
            },
            async mapWithAI() {
                if (!this.story.trim() || this.loading) return;
                this.loading = true;
                this.error = '';
                try {
                    const res = await fetch('{{ route('user.daily.ai-map') }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        body: JSON.stringify({ story: this.story })
                    });
                    const data = await res.json();
                    if (data.status && data.mapped) {
                        this.mapped = data.mapped;
                    } else {
                        this.error = data.message || 'Gagal memetakan dengan AI. Pastikan API Key Gemini Anda sudah diisi di Hub Konfigurasi.';
                    }
                } catch (e) {
                    this.error = 'Gagal menghubungi server AI.';
                } finally {
                    this.loading = false;
                }
            },
            copyReport() {
                if (!this.mapped) return;
                navigator.clipboard?.writeText(this.mapped.daily_report_summary || '');
                this.copied = true;
                setTimeout(() => this.copied = false, 2000);
            }
         }">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900">🎙️ Ceritakan Harimu — AI Petakan Otomatis</h2>
                <p class="text-xs text-slate-500 mt-0.5">Bicara atau ketik bebas (sudah selesai apa, rencana apa, jadwal meeting minggu depan) → AI langsung rapikan ke To-Do, Agenda + Alarm WA/Email, & Report.</p>
            </div>
            <button type="button" @click="toggleVoice()"
                    :class="recording ? 'bg-rose-600 text-white animate-pulse' : 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100'"
                    class="px-4 py-2 rounded-full text-xs font-bold transition-colors cursor-pointer shrink-0">
                <span x-text="recording ? '⏹ Stop Rekam Suara' : '🎙️ Bicara (Voice)'"></span>
            </button>
        </div>

        <div class="flex flex-col sm:flex-row gap-2.5">
            <textarea x-model="story" rows="2"
                      placeholder='Contoh: "Hari ini saya sudah selesai revisi AGRONEX dan kirim laporan. Besok jam 10 rencana follow up Pak Hegi. Minggu depan Selasa jam 14:00 ada meeting sprint di Zoom."'
                      class="flex-1 px-4 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-2xl focus:bg-white focus:border-indigo-500"></textarea>
            <button type="button" @click="mapWithAI()" :disabled="loading"
                    class="px-5 py-2.5 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold cursor-pointer shrink-0 self-stretch sm:self-center">
                <span x-text="loading ? 'Memetakan...' : '✨ Petakan AI'"></span>
            </button>
        </div>

        <p x-show="error" x-text="error" class="text-xs text-rose-600 font-medium"></p>

        <!-- Structured Preview -->
        <div x-show="mapped" x-cloak class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                <div class="p-3 rounded-xl bg-white border border-slate-100">
                    <div class="font-bold text-emerald-700 mb-1">✅ Sudah Selesai</div>
                    <ul class="space-y-1 text-slate-700">
                        <template x-for="(it, i) in (mapped?.completed_items || [])" :key="i">
                            <li x-text="'• ' + it.title"></li>
                        </template>
                        <li x-show="!mapped?.completed_items?.length" class="text-slate-400 italic">Tidak ada</li>
                    </ul>
                </div>
                <div class="p-3 rounded-xl bg-white border border-slate-100">
                    <div class="font-bold text-indigo-700 mb-1">📝 Rencana To-Do</div>
                    <ul class="space-y-1 text-slate-700">
                        <template x-for="(td, i) in (mapped?.planned_todos || [])" :key="i">
                            <li x-text="'• ' + td.title + (td.due_date ? ' (' + td.due_date + (td.due_time ? ' ' + td.due_time : '') + ')' : '')"></li>
                        </template>
                        <li x-show="!mapped?.planned_todos?.length" class="text-slate-400 italic">Tidak ada</li>
                    </ul>
                </div>
                <div class="p-3 rounded-xl bg-white border border-slate-100">
                    <div class="font-bold text-blue-700 mb-1">📅 Jadwal Meeting (+ Alarm)</div>
                    <ul class="space-y-1 text-slate-700">
                        <template x-for="(ag, i) in (mapped?.scheduled_agendas || [])" :key="i">
                            <li x-text="'• ' + ag.title + ' (' + (ag.start_date || '') + ' ' + (ag.start_time || '') + ')'"></li>
                        </template>
                        <li x-show="!mapped?.scheduled_agendas?.length" class="text-slate-400 italic">Tidak ada</li>
                    </ul>
                </div>
            </div>

            <div class="p-3 rounded-xl bg-amber-50/70 border border-amber-200/70 text-xs">
                <div class="flex items-center justify-between mb-1">
                    <span class="font-bold text-amber-900" x-text="mapped?.daily_report_title || 'Report Harian'"></span>
                    <button type="button" @click="copyReport()" class="text-[11px] font-bold text-amber-800 hover:underline cursor-pointer" x-text="copied ? '✓ Tersalin' : 'Salin Report'"></button>
                </div>
                <p class="text-slate-700 whitespace-pre-line" x-text="mapped?.daily_report_summary"></p>
            </div>

            <form action="{{ route('user.daily.ai-commit') }}" method="POST" class="flex justify-end gap-2">
                @csrf
                <input type="hidden" name="payload_json" :value="JSON.stringify(mapped)">
                <button type="button" @click="mapped = null" class="px-4 py-2 rounded-full bg-white border border-slate-200 text-xs font-semibold text-slate-600 cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">
                    Simpan Semua ke Agenda, To-Do & Catatan
                </button>
            </form>
        </div>
    </div>

    <!-- Quick Stat Cards (Contoh: 3 agenda hari ini · 2 email perlu dibalas · 1 reminder mendatang) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
        <!-- Stat 1: Agenda Hari Ini -->
        <a href="{{ route('private.agenda.index') }}" class="group bg-white rounded-3xl p-5 border border-slate-200/80 hover:border-indigo-300 shadow-sm hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-3">
                <span class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                </span>
                <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 group-hover:text-indigo-600">Hari Ini</span>
            </div>
            <div class="text-2xl font-black text-slate-900">{{ $stats['today_agendas_count'] }}</div>
            <div class="text-xs font-semibold text-slate-500 mt-1">Agenda Terjadwal</div>
        </a>

        <!-- Stat 2: Reminder Aktif Mendatang -->
        <a href="{{ route('private.reminders.index') }}" class="group bg-white rounded-3xl p-5 border border-slate-200/80 hover:border-amber-300 shadow-sm hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-3">
                <span class="w-10 h-10 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </span>
                <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 group-hover:text-amber-600">Perhatian</span>
            </div>
            <div class="text-2xl font-black text-slate-900">{{ $stats['upcoming_reminders_count'] }}</div>
            <div class="text-xs font-semibold text-slate-500 mt-1">Reminder Aktif</div>
        </a>

        <!-- Stat 3: Tugas Pribadi Aktif -->
        <a href="{{ route('private.tasks.index') }}" class="group bg-white rounded-3xl p-5 border border-slate-200/80 hover:border-emerald-300 shadow-sm hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-3">
                <span class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                </span>
                <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 group-hover:text-emerald-600">Aktivitas</span>
            </div>
            <div class="text-2xl font-black text-slate-900">{{ $stats['pending_tasks_count'] }}</div>
            <div class="text-xs font-semibold text-slate-500 mt-1">Personal Tasks Belum Selesai</div>
        </a>

        <!-- Stat 4: Catatan & Ide -->
        <a href="{{ route('private.notes.index') }}" class="group bg-white rounded-3xl p-5 border border-slate-200/80 hover:border-purple-300 shadow-sm hover:shadow-md transition-all">
            <div class="flex items-center justify-between mb-3">
                <span class="w-10 h-10 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                </span>
                <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 group-hover:text-purple-600">Journal</span>
            </div>
            <div class="text-2xl font-black text-slate-900">{{ $stats['total_notes_count'] }}</div>
            <div class="text-xs font-semibold text-slate-500 mt-1">Catatan & Hasil Meeting</div>
        </a>
    </div>

    <!-- 2-Column Main Workspace Layout -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-8 items-start">

        <!-- Kolom Kiri: Agenda Hari Ini & Agenda Mendatang (7 Kolom) -->
        <div class="lg:col-span-7 space-y-6">

            <!-- Agenda Hari Ini -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm">
                <div class="flex items-center justify-between mb-5">
                    <div class="flex items-center gap-2.5">
                        <span class="w-3 h-3 rounded-full bg-indigo-600"></span>
                        <h2 class="text-base font-black text-slate-900">Agenda Hari Ini</h2>
                        <span class="text-xs font-bold text-slate-400 bg-slate-100 px-2.5 py-0.5 rounded-full">{{ $todayAgendas->count() }}</span>
                    </div>
                    <a href="{{ route('private.agenda.index') }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-800">
                        Buka Kalender &rarr;
                    </a>
                </div>

                @if($todayAgendas->count() > 0)
                    <div class="space-y-3">
                        @foreach($todayAgendas as $item)
                            <a href="{{ route('private.agenda.show', $item->id) }}" 
                               class="block p-4 rounded-2xl border border-slate-200/70 hover:border-indigo-400 hover:bg-indigo-50/30 transition-all group">
                                <div class="flex items-start justify-between gap-4">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-2">
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-indigo-50 text-indigo-700 border border-indigo-100">
                                                {{ $item->category }}
                                            </span>
                                            <span class="text-xs font-bold text-slate-500">
                                                {{ $item->start_time ? substr($item->start_time, 0, 5) : 'Sepanjang hari' }}
                                                @if($item->end_time) - {{ substr($item->end_time, 0, 5) }} @endif
                                            </span>
                                        </div>
                                        <h3 class="text-sm font-black text-slate-900 group-hover:text-indigo-600 transition-colors">
                                            {{ $item->title }}
                                        </h3>
                                        @if($item->location_name)
                                            <p class="text-xs text-slate-500 flex items-center gap-1.5">
                                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                                <span>{{ $item->location_name }}</span>
                                            </p>
                                        @endif
                                    </div>
                                    <span class="shrink-0 px-2.5 py-1 rounded-xl text-[10px] font-black uppercase {{ $item->status === 'Selesai' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }}">
                                        {{ $item->status }}
                                    </span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-8 px-4 bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                        <svg class="w-8 h-8 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        <p class="text-xs font-bold text-slate-600">Tidak ada agenda hari ini</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">Waktu luangmu bisa digunakan untuk istirahat atau menyelesaikan tugas pribadi.</p>
                    </div>
                @endif
            </div>

            <!-- Agenda Mendatang -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-base font-black text-slate-900">Agenda Mendatang</h2>
                    <span class="text-xs text-slate-400 font-semibold">7 Hari ke Depan</span>
                </div>

                @if($upcomingAgendas->count() > 0)
                    <div class="divide-y divide-slate-100">
                        @foreach($upcomingAgendas as $item)
                            <a href="{{ route('private.agenda.show', $item->id) }}" class="py-3 flex items-center justify-between gap-3 hover:bg-slate-50 rounded-xl px-2 transition-all">
                                <div class="flex items-center gap-3 truncate">
                                    <div class="w-11 text-center shrink-0">
                                        <div class="text-[10px] font-black uppercase text-indigo-600">{{ $item->start_date->format('M') }}</div>
                                        <div class="text-base font-black text-slate-900 leading-none">{{ $item->start_date->format('d') }}</div>
                                    </div>
                                    <div class="truncate">
                                        <div class="text-xs font-black text-slate-900 truncate">{{ $item->title }}</div>
                                        <div class="text-[11px] text-slate-400 truncate">{{ $item->category }} · {{ $item->location_name ?? 'Personal' }}</div>
                                    </div>
                                </div>
                                <span class="text-[11px] font-semibold text-slate-400 shrink-0">
                                    {{ $item->start_time ? substr($item->start_time, 0, 5) : 'All Day' }}
                                </span>
                            </a>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-400 py-3 italic">Belum ada agenda terjadwal berikutnya.</p>
                @endif
            </div>

            <!-- Perjalanan Aktif / Travel Terdekat -->
            @if($activeTrip)
                <div class="bg-gradient-to-r from-teal-900 to-emerald-900 rounded-3xl p-6 text-white border border-teal-700/50 shadow-md">
                    <div class="flex items-center justify-between mb-3">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-white/20 text-white">
                            Rencana Perjalanan
                        </span>
                        <a href="{{ route('private.travel.show', $activeTrip->id) }}" class="text-xs font-bold text-teal-200 hover:text-white">
                            Lihat Detail &rarr;
                        </a>
                    </div>
                    <h3 class="text-lg font-black">{{ $activeTrip->destination }}</h3>
                    <p class="text-xs text-teal-100/90 mt-1">{{ $activeTrip->purpose ?? 'Perjalanan Pribadi / Dinas' }}</p>
                    <div class="grid grid-cols-3 gap-3 mt-4 pt-4 border-t border-white/10 text-xs">
                        <div>
                            <span class="text-[10px] text-teal-300 block uppercase font-bold">Jadwal</span>
                            <span class="font-bold">{{ $activeTrip->start_date->format('d M') }} ({{ $activeTrip->duration_days }} Hari)</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-teal-300 block uppercase font-bold">Transport</span>
                            <span class="font-bold truncate block">{{ $activeTrip->transportation ?? 'Kendaraan' }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-teal-300 block uppercase font-bold">Anggaran</span>
                            <span class="font-bold">Rp{{ number_format($activeTrip->total_budget, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            @endif

        </div>

        <!-- Kolom Kanan: Reminder Aktif, Tugas Pribadi, & Catatan Terbaru (5 Kolom) -->
        <div class="lg:col-span-5 space-y-6">

            <!-- Actionable Reminders Card -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <h2 class="text-base font-black text-slate-900">Pengingat Penting</h2>
                    </div>
                    <a href="{{ route('private.reminders.index') }}" class="text-xs font-bold text-amber-600 hover:text-amber-800">
                        Kelola ({{ $stats['upcoming_reminders_count'] }})
                    </a>
                </div>

                @if($activeReminders->count() > 0)
                    <div class="space-y-2.5">
                        @foreach($activeReminders as $rem)
                            <div class="p-3 bg-slate-50 hover:bg-amber-50/40 border border-slate-200/70 rounded-2xl transition-all">
                                <div class="flex items-start gap-3">
                                    <form method="POST" action="{{ route('private.reminders.toggle', $rem->id) }}">
                                        @csrf
                                        <button type="submit" class="w-5 h-5 rounded-lg border border-slate-300 bg-white hover:border-emerald-500 flex items-center justify-center text-transparent hover:text-emerald-500 transition-all mt-0.5" title="Tandai Selesai">
                                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                        </button>
                                    </form>
                                    <div class="space-y-0.5 flex-1 min-w-0">
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-bold text-slate-900 truncate">{{ $rem->title }}</span>
                                            @if($rem->priority === 'urgent')
                                                <span class="px-1.5 py-0.2 rounded text-[9px] font-black uppercase bg-rose-100 text-rose-700">Urgent</span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-slate-400 flex items-center gap-1.5">
                                            <span>Waktu: {{ $rem->remind_at->format('d M, H:i') }}</span>
                                            @if($rem->agenda)
                                                <span>· Terkait: {{ $rem->agenda->title }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-400 py-3 text-center italic">Semua reminder telah diselesaikan.</p>
                @endif
            </div>

            <!-- Tugas Pribadi (Di Luar Proyek) -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-base font-black text-slate-900">Personal Tasks</h2>
                    <a href="{{ route('private.tasks.index') }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-800">
                        Lihat Semua
                    </a>
                </div>

                @if($pendingTasks->count() > 0)
                    <div class="space-y-2">
                        @foreach($pendingTasks as $task)
                            <div class="flex items-center justify-between p-2.5 rounded-xl hover:bg-slate-50 transition-all border border-slate-100">
                                <div class="flex items-center gap-3 truncate">
                                    <form method="POST" action="{{ route('private.tasks.toggle', $task->id) }}">
                                        @csrf
                                        <button type="submit" class="w-4 h-4 rounded-md border border-slate-300 bg-white hover:border-emerald-500 hover:bg-emerald-50 text-transparent hover:text-emerald-600 flex items-center justify-center transition-all">
                                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                        </button>
                                    </form>
                                    <span class="text-xs font-bold text-slate-800 truncate">{{ $task->title }}</span>
                                </div>
                                <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded-md {{ $task->priority === 'High' || $task->priority === 'Urgent' ? 'bg-rose-50 text-rose-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $task->priority }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-400 py-3 text-center italic">Tidak ada tugas pribadi pending.</p>
                @endif
            </div>

            <!-- Catatan & Q&A Terbaru -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-base font-black text-slate-900">Catatan & Journal</h2>
                    <a href="{{ route('private.notes.index') }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-800">
                        Buka Notes
                    </a>
                </div>

                @if($recentNotes->count() > 0)
                    <div class="space-y-3">
                        @foreach($recentNotes as $note)
                            <div class="p-3.5 rounded-2xl bg-slate-50/80 border border-slate-200/70 hover:border-indigo-300 transition-all">
                                <div class="flex items-center justify-between gap-2 mb-1">
                                    <span class="text-[10px] font-black uppercase text-indigo-700 tracking-wider">
                                        {{ str_replace('_', ' ', $note->category) }}
                                    </span>
                                    @if($note->is_pinned)
                                        <span class="text-[10px] text-amber-600 font-bold">Disematkan</span>
                                    @endif
                                </div>
                                <h4 class="text-xs font-black text-slate-900 mb-1">{{ $note->title }}</h4>
                                <p class="text-[11px] text-slate-500 line-clamp-2 leading-relaxed">{{ $note->content }}</p>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-400 py-3 text-center italic">Belum ada catatan pribadi.</p>
                @endif
            </div>

        </div>

    </div>

</div>
@endsection
