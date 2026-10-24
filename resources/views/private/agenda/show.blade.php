@extends('user.layouts.app')

@section('title', $agenda->title . ' — Detail Event Area Privat')

@section('content')
<div class="space-y-6 sm:space-y-8 font-sans pb-16" x-data="{ showEditModal: false, showOutcomeModal: false, showAddReminderModal: false }">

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

    <!-- Breadcrumb -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2 text-xs font-bold text-slate-400">
            <a href="{{ route('private.overview') }}" class="hover:text-indigo-600">Area Privat</a>
            <span>/</span>
            <a href="{{ route('private.agenda.index') }}" class="hover:text-indigo-600">Kalender & Agenda</a>
            <span>/</span>
            <span class="text-indigo-600 truncate max-w-xs">{{ $agenda->title }}</span>
        </div>

        <a href="{{ route('private.agenda.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-600 hover:text-indigo-600">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            <span>Kembali ke Kalender</span>
        </a>
    </div>

    <!-- Event Header Card (Rich Hero Banner) -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-sm relative overflow-hidden">
        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-6">
            <div class="space-y-3">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="px-3 py-1 rounded-xl text-[10px] font-black uppercase tracking-wider bg-indigo-50 text-indigo-700 border border-indigo-100">
                        {{ $agenda->category }}
                    </span>
                    <span class="px-3 py-1 rounded-xl text-[10px] font-black uppercase {{ $agenda->status === 'Selesai' ? 'bg-emerald-100 text-emerald-800' : ($agenda->status === 'Batal' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                        Status: {{ $agenda->status }}
                    </span>
                    @if($agenda->location_type === 'online')
                        <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-100">
                            Online Meeting
                        </span>
                    @endif
                </div>

                <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                    {{ $agenda->title }}
                </h1>

                <div class="flex flex-wrap items-center gap-y-2 gap-x-6 text-xs text-slate-600 font-semibold pt-1">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        <span>{{ $agenda->start_date->translatedFormat('l, d F Y') }}</span>
                    </div>

                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span>
                            {{ $agenda->start_time ? substr($agenda->start_time, 0, 5) : 'Waktu Fleksibel' }}
                            @if($agenda->end_time) – {{ substr($agenda->end_time, 0, 5) }} @endif
                            @if($agenda->duration_minutes) ({{ round($agenda->duration_minutes / 60, 1) }} Jam) @endif
                        </span>
                    </div>

                    @if($agenda->location_name)
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                            <span>{{ $agenda->location_name }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                @if($agenda->meeting_link)
                    <a href="{{ $agenda->meeting_link }}" target="_blank" 
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-md transition-all active:scale-95">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                        <span>Buka Link Meeting</span>
                    </a>
                @endif

                <button type="button" @click="showEditModal = true" 
                        class="px-4 py-2.5 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-all">
                    Edit Detail
                </button>

                <!-- Delete Agenda -->
                <form method="POST" action="{{ route('private.agenda.destroy', $agenda->id) }}" onsubmit="return confirm('Hapus agenda ini dari Area Privat Anda?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="p-2.5 rounded-2xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-all" title="Hapus Agenda">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    </button>
                </form>
            </div>
        </div>

        <!-- 4-Pill Quick Summary Stats -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4 mt-6 pt-6 border-t border-slate-100 text-xs">
            <div class="p-3 bg-slate-50 rounded-2xl">
                <span class="text-[10px] font-black uppercase text-slate-400 block">Estimasi Biaya</span>
                <span class="text-sm font-black text-slate-900">Rp{{ number_format($agenda->estimated_cost, 0, ',', '.') }}</span>
            </div>
            <div class="p-3 bg-slate-50 rounded-2xl">
                <span class="text-[10px] font-black uppercase text-slate-400 block">Realisasi Biaya</span>
                <span class="text-sm font-black {{ $agenda->actual_cost > $agenda->estimated_cost && $agenda->estimated_cost > 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                    Rp{{ number_format($agenda->actual_cost, 0, ',', '.') }}
                </span>
            </div>
            <div class="p-3 bg-slate-50 rounded-2xl">
                <span class="text-[10px] font-black uppercase text-slate-400 block">Peserta Tercatat</span>
                <span class="text-sm font-black text-slate-900">{{ count($agenda->attendees ?? []) }} Orang</span>
            </div>
            <div class="p-3 bg-slate-50 rounded-2xl">
                <span class="text-[10px] font-black uppercase text-slate-400 block">Reminder Aktif</span>
                <span class="text-sm font-black text-slate-900">{{ $agenda->reminders->where('is_completed', false)->count() }} Notifikasi</span>
            </div>
        </div>
    </div>

    <!-- 2-Column Detail Sections -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-8 items-start">

        <!-- Kolom Kiri: Agenda, Peserta, Persiapan & Hasil Meeting (7 Kolom) -->
        <div class="lg:col-span-7 space-y-6">

            <!-- 1. Agenda dan Tujuan Meeting -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm space-y-3">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-indigo-600"></span>
                    <h2 class="text-base font-black text-slate-900">Agenda & Tujuan</h2>
                </div>
                <div class="text-xs sm:text-sm text-slate-700 leading-relaxed whitespace-pre-line bg-slate-50/60 p-4 rounded-2xl border border-slate-100">
                    {{ $agenda->description ?: 'Belum ada deskripsi agenda yang dicatat.' }}
                </div>
            </div>

            <!-- 2. Peserta, Kontak, serta Alamat Lokasi -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-indigo-600"></span>
                        <h2 class="text-base font-black text-slate-900">Peserta & Kontak</h2>
                    </div>
                    <span class="text-xs text-slate-400 font-bold">{{ count($agenda->attendees ?? []) }} Orang</span>
                </div>

                @if(!empty($agenda->attendees) && count($agenda->attendees) > 0)
                    <div class="divide-y divide-slate-100">
                        @foreach($agenda->attendees as $att)
                            <div class="py-2.5 flex items-center justify-between gap-3 text-xs">
                                <div>
                                    <div class="font-bold text-slate-900">{{ $att['name'] ?? 'Peserta' }}</div>
                                    @if(!empty($att['role']))
                                        <div class="text-[10px] text-indigo-600 font-semibold">{{ $att['role'] }}</div>
                                    @endif
                                </div>
                                @if(!empty($att['contact']))
                                    <div class="text-right">
                                        <span class="text-xs font-mono font-bold text-slate-600 bg-slate-100 px-2.5 py-1 rounded-lg">
                                            {{ $att['contact'] }}
                                        </span>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-400 italic">Belum ada daftar peserta khusus yang dicatat.</p>
                @endif

                <!-- Alamat Lokasi Lengkap -->
                @if($agenda->location_address)
                    <div class="pt-3 border-t border-slate-100">
                        <span class="text-[10px] font-black uppercase text-slate-400 block mb-1">Alamat Lengkap</span>
                        <p class="text-xs text-slate-700 font-medium">{{ $agenda->location_address }}</p>
                    </div>
                @endif
            </div>

            <!-- 3. Catatan Persiapan & Pertanyaan Q&A -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm space-y-4">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                    <h2 class="text-base font-black text-slate-900">Persiapan & Pertanyaan Q&A</h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">Catatan Persiapan</span>
                        <div class="text-xs text-slate-700 bg-slate-50 p-3.5 rounded-2xl border border-slate-100 min-h-24 whitespace-pre-line leading-relaxed">
                            {{ $agenda->prep_notes ?: 'Tidak ada persiapan khusus.' }}
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">Daftar Pertanyaan Q&A</span>
                        <div class="text-xs text-slate-700 bg-slate-50 p-3.5 rounded-2xl border border-slate-100 min-h-24 whitespace-pre-line leading-relaxed">
                            {{ $agenda->qa_notes ?: 'Belum ada pertanyaan Q&A.' }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. Catatan Hasil Meeting & Tindak Lanjut -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span>
                        <h2 class="text-base font-black text-slate-900">Catatan Hasil & Tindak Lanjut</h2>
                    </div>
                    <button type="button" @click="showOutcomeModal = true" class="text-xs font-bold text-emerald-600 hover:text-emerald-800">
                        {{ $agenda->outcome_notes ? 'Perbarui Hasil' : '+ Catat Hasil Meeting' }}
                    </button>
                </div>

                @if($agenda->outcome_notes)
                    <div class="text-xs sm:text-sm text-slate-800 leading-relaxed whitespace-pre-line bg-emerald-50/50 p-4 rounded-2xl border border-emerald-100">
                        {{ $agenda->outcome_notes }}
                    </div>
                @else
                    <div class="text-center py-6 px-4 bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                        <p class="text-xs text-slate-500">Meeting telah selesai atau sedang berlangsung? Dokumentasikan notulensi & tindak lanjut di sini.</p>
                        <button type="button" @click="showOutcomeModal = true" class="mt-3 px-4 py-2 bg-emerald-600 text-white rounded-xl text-xs font-bold hover:bg-emerald-700">
                            + Tulis Hasil Meeting
                        </button>
                    </div>
                @endif
            </div>

        </div>

        <!-- Kolom Kanan: Reminder, Biaya & Pengeluaran, Catatan Terkait (5 Kolom) -->
        <div class="lg:col-span-5 space-y-6">

            <!-- Reminder Sebelum Keberangkatan / Meeting -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <h2 class="text-base font-black text-slate-900">Pengingat Event</h2>
                    </div>
                    <button type="button" @click="showAddReminderModal = true" class="text-xs font-bold text-indigo-600 hover:text-indigo-800">
                        + Pasang Reminder
                    </button>
                </div>

                @if($agenda->reminders->count() > 0)
                    <div class="space-y-2.5">
                        @foreach($agenda->reminders as $rem)
                            <div class="p-3 rounded-2xl border {{ $rem->is_completed ? 'bg-slate-50 border-slate-200/70 opacity-60' : 'bg-amber-50/40 border-amber-200/70' }} transition-all flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <form method="POST" action="{{ route('private.reminders.toggle', $rem->id) }}">
                                        @csrf
                                        <button type="submit" class="w-4 h-4 rounded-md border {{ $rem->is_completed ? 'bg-emerald-600 border-emerald-600 text-white' : 'border-slate-300 bg-white' }} flex items-center justify-center text-xs">
                                            @if($rem->is_completed)
                                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                            @endif
                                        </button>
                                    </form>
                                    <div class="truncate">
                                        <div class="text-xs font-bold text-slate-900 truncate {{ $rem->is_completed ? 'line-through text-slate-400' : '' }}">{{ $rem->title }}</div>
                                        <div class="text-[10px] text-slate-400">Waktu: {{ $rem->remind_at->format('d M, H:i') }}</div>
                                    </div>
                                </div>
                                <form method="POST" action="{{ route('private.reminders.destroy', $rem->id) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-slate-400 hover:text-rose-600 text-xs p-1">×</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-400 italic">Belum ada reminder otomatis untuk event ini.</p>
                @endif
            </div>

            <!-- Estimasi & Realisasi Biaya -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-black text-slate-900">Biaya & Pengeluaran</h2>
                    <span class="text-xs font-bold text-slate-400">Terpisah dari Proyek</span>
                </div>

                <form method="POST" action="{{ route('private.agenda.update', $agenda->id) }}" class="space-y-3 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="title" value="{{ $agenda->title }}">
                    <input type="hidden" name="category" value="{{ $agenda->category }}">
                    <input type="hidden" name="start_date" value="{{ $agenda->start_date->toDateString() }}">
                    <input type="hidden" name="status" value="{{ $agenda->status }}">
                    <input type="hidden" name="location_type" value="{{ $agenda->location_type }}">

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Estimasi (Rp)</label>
                            <input type="number" name="estimated_cost" value="{{ (int)$agenda->estimated_cost }}" class="w-full px-3 py-2 text-xs font-bold rounded-xl border border-slate-200 bg-white">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-500 mb-1">Realisasi (Rp)</label>
                            <input type="number" name="actual_cost" value="{{ (int)$agenda->actual_cost }}" class="w-full px-3 py-2 text-xs font-bold rounded-xl border border-slate-200 bg-white">
                        </div>
                    </div>

                    <button type="submit" class="w-full py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs rounded-xl transition-all">
                        Simpan Realisasi Biaya
                    </button>
                </form>
            </div>

            <!-- Catatan Tambahan Terkait Agenda Ini -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-black text-slate-900">Catatan Ditautkan</h2>
                    <a href="{{ route('private.notes.index') }}" class="text-xs font-bold text-indigo-600 hover:text-indigo-800">+ Catatan</a>
                </div>

                @if($agenda->notes->count() > 0)
                    <div class="space-y-2">
                        @foreach($agenda->notes as $nt)
                            <div class="p-3 bg-slate-50 rounded-xl text-xs space-y-1">
                                <div class="font-bold text-slate-900">{{ $nt->title }}</div>
                                <div class="text-[11px] text-slate-500 line-clamp-2">{{ $nt->content }}</div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-400 italic">Belum ada catatan tertaut ke agenda ini.</p>
                @endif
            </div>

        </div>

    </div>

    <!-- Modal Catat Hasil Meeting -->
    <div x-show="showOutcomeModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="showOutcomeModal = false" class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-200">
            <h3 class="text-base font-black text-slate-900 mb-2">Catatan Hasil Meeting & Tindak Lanjut</h3>
            <p class="text-xs text-slate-500 mb-4">Simpan poin keputusan dan tindakan yang harus dilakukan selanjutnya.</p>

            <form method="POST" action="{{ route('private.agenda.update', $agenda->id) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="title" value="{{ $agenda->title }}">
                <input type="hidden" name="category" value="{{ $agenda->category }}">
                <input type="hidden" name="start_date" value="{{ $agenda->start_date->toDateString() }}">
                <input type="hidden" name="status" value="Selesai">
                <input type="hidden" name="location_type" value="{{ $agenda->location_type }}">

                <textarea name="outcome_notes" rows="6" placeholder="Hasil diskusi:&#10;1. Keputusan A...&#10;2. Tindak lanjut B..." 
                          class="w-full px-4 py-3 rounded-2xl border border-slate-200 text-xs font-medium text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ $agenda->outcome_notes }}</textarea>

                <div class="flex items-center justify-end gap-3">
                    <button type="button" @click="showOutcomeModal = false" class="px-4 py-2 text-xs font-bold text-slate-600">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 text-white font-bold text-xs hover:bg-emerald-700">
                        Simpan Notulensi & Set Selesai
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Pasang Reminder -->
    <div x-show="showAddReminderModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="showAddReminderModal = false" class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
            <h3 class="text-base font-black text-slate-900 mb-2">Pasang Reminder untuk Event Ini</h3>
            
            <form method="POST" action="{{ route('private.reminders.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="personal_agenda_id" value="{{ $agenda->id }}">
                <input type="hidden" name="type" value="meeting">

                <div>
                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">Judul Pengingat</label>
                    <input type="text" name="title" required value="Pengingat: {{ $agenda->title }}" 
                           class="w-full px-3 py-2 text-xs font-bold rounded-xl border border-slate-200">
                </div>

                <div>
                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">Waktu Diingatkan</label>
                    <input type="datetime-local" name="remind_at" required 
                           value="{{ $agenda->start_date->format('Y-m-d') }}T{{ $agenda->start_time ? substr($agenda->start_time, 0, 5) : '09:00' }}" 
                           class="w-full px-3 py-2 text-xs font-bold rounded-xl border border-slate-200">
                </div>

                <div>
                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">Prioritas</label>
                    <select name="priority" class="w-full px-3 py-2 text-xs font-bold rounded-xl border border-slate-200">
                        <option value="normal">Normal</option>
                        <option value="high">Tinggi (High)</option>
                        <option value="urgent">Mendesak (Urgent)</option>
                    </select>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="showAddReminderModal = false" class="px-4 py-2 text-xs font-bold text-slate-600">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 text-white font-bold text-xs hover:bg-indigo-700">
                        Pasang
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
