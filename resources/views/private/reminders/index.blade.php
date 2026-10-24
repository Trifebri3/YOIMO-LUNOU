@extends('user.layouts.app')

@section('title', 'Actionable Reminders — Area Privat')

@section('content')
<div class="space-y-6 sm:space-y-8 font-sans pb-12" x-data="{ showCreateModal: false }">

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
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <a href="{{ route('private.overview') }}" class="text-xs font-bold text-slate-400 hover:text-indigo-600">Area Privat</a>
                <span class="text-xs text-slate-300">/</span>
                <span class="text-xs font-bold text-indigo-600">Actionable Reminders</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Pengingat & Tindak Lanjut</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Pengingat terhubung langsung dengan meeting, email follow-up, persiapan acara, tiket, dan pertanyaan Q&A.</p>
        </div>

        <button type="button" 
                @click="showCreateModal = true"
                class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs shadow-lg shadow-amber-500/20 transition-all active:scale-95 shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            <span>Pasang Reminder Baru</span>
        </button>
    </div>

    <!-- Quick Stat Pills -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
        <a href="{{ route('private.reminders.index', ['tab' => 'pending']) }}" class="p-4 rounded-2xl border transition-all {{ $tab === 'pending' ? 'bg-amber-50/80 border-amber-300 text-amber-900 ring-2 ring-amber-200' : 'bg-white border-slate-200 text-slate-700' }}">
            <span class="text-[10px] font-black uppercase tracking-wider block text-slate-400">Aktif (Pending)</span>
            <span class="text-xl font-black">{{ $stats['pending_count'] }}</span>
        </a>

        <div class="p-4 rounded-2xl border bg-white border-slate-200 text-slate-700">
            <span class="text-[10px] font-black uppercase tracking-wider block text-slate-400">Jatuh Tempo Hari Ini</span>
            <span class="text-xl font-black text-rose-600">{{ $stats['due_today_count'] }}</span>
        </div>

        <a href="{{ route('private.reminders.index', ['tab' => 'snoozed']) }}" class="p-4 rounded-2xl border transition-all {{ $tab === 'snoozed' ? 'bg-sky-50 border-sky-300 text-sky-900 ring-2 ring-sky-200' : 'bg-white border-slate-200 text-slate-700' }}">
            <span class="text-[10px] font-black uppercase tracking-wider block text-slate-400">Ditunda (Snoozed)</span>
            <span class="text-xl font-black">{{ $stats['snoozed_count'] }}</span>
        </a>

        <a href="{{ route('private.reminders.index', ['tab' => 'completed']) }}" class="p-4 rounded-2xl border transition-all {{ $tab === 'completed' ? 'bg-emerald-50 border-emerald-300 text-emerald-900 ring-2 ring-emerald-200' : 'bg-white border-slate-200 text-slate-700' }}">
            <span class="text-[10px] font-black uppercase tracking-wider block text-slate-400">Selesai</span>
            <span class="text-xl font-black text-emerald-700">{{ $stats['completed_count'] }}</span>
        </a>
    </div>

    <!-- Filter by Activity Type Pills -->
    <div class="flex flex-wrap items-center gap-2">
        @php
            $types = [
                '' => 'Semua Tipe',
                'meeting' => 'Meeting',
                'email' => 'Follow-up Email',
                'event' => 'Acara & Registrasi',
                'travel' => 'Perjalanan & Tiket',
                'note' => 'Catatan & Ide',
                'qa' => 'Tanya Jawab Q&A',
                'general' => 'Umum',
            ];
        @endphp
        @foreach($types as $key => $label)
            <a href="{{ route('private.reminders.index', array_merge(request()->query(), ['type' => $key])) }}" 
               class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all {{ request('type') === (string)$key ? 'bg-slate-900 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <!-- Reminders List -->
    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm space-y-4">
        @if($reminders->count() > 0)
            <div class="divide-y divide-slate-100">
                @foreach($reminders as $rem)
                    <div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 {{ $rem->is_completed ? 'opacity-50' : '' }}">
                        <div class="flex items-start gap-3.5 min-w-0">
                            <!-- Toggle Button -->
                            <form method="POST" action="{{ route('private.reminders.toggle', $rem->id) }}">
                                @csrf
                                <button type="submit" 
                                        class="w-6 h-6 rounded-lg border {{ $rem->is_completed ? 'bg-emerald-600 border-emerald-600 text-white' : 'border-slate-300 bg-white hover:border-emerald-500' }} flex items-center justify-center transition-all mt-0.5" 
                                        title="{{ $rem->is_completed ? 'Buka Kembali' : 'Tandai Selesai' }}">
                                    @if($rem->is_completed)
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                    @endif
                                </button>
                            </form>

                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-black uppercase px-2 py-0.5 rounded-md bg-slate-100 text-slate-600">
                                        {{ $rem->type }}
                                    </span>
                                    @if($rem->priority === 'urgent')
                                        <span class="text-[9px] font-black uppercase px-2 py-0.5 rounded-md bg-rose-100 text-rose-700">Urgent</span>
                                    @elseif($rem->priority === 'high')
                                        <span class="text-[9px] font-black uppercase px-2 py-0.5 rounded-md bg-amber-100 text-amber-700">High</span>
                                    @endif
                                    <h3 class="text-sm font-bold text-slate-900 {{ $rem->is_completed ? 'line-through text-slate-400' : '' }}">
                                        {{ $rem->title }}
                                    </h3>
                                </div>

                                @if($rem->description)
                                    <p class="text-xs text-slate-500 leading-relaxed">{{ $rem->description }}</p>
                                @endif

                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-slate-400 pt-0.5">
                                    <span>Waktu: {{ $rem->remind_at->format('d M Y, H:i') }}</span>
                                    @if($rem->agenda)
                                        <a href="{{ route('private.agenda.show', $rem->agenda->id) }}" class="text-indigo-600 font-bold hover:underline">
                                            Event: {{ $rem->agenda->title }}
                                        </a>
                                    @endif
                                    @if($rem->is_snoozed)
                                        <span class="text-sky-600 font-semibold">Ditunda hingga {{ $rem->snoozed_until?->format('H:i') }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Actions / Snooze / Delete -->
                        <div class="flex items-center gap-2 self-end sm:self-center shrink-0">
                            @if(!$rem->is_completed)
                                <!-- Snooze dropdown form -->
                                <form method="POST" action="{{ route('private.reminders.snooze', $rem->id) }}" class="inline-flex">
                                    @csrf
                                    <select name="minutes" onchange="this.form.submit()" class="text-xs font-bold bg-slate-100 border-none rounded-xl px-2.5 py-1.5 text-slate-700 focus:ring-2 focus:ring-amber-500">
                                        <option value="" disabled selected>Tunda...</option>
                                        <option value="30">30 Menit</option>
                                        <option value="60">1 Jam</option>
                                        <option value="120">2 Jam</option>
                                        <option value="1440">Besok (24 Jam)</option>
                                    </select>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('private.reminders.destroy', $rem->id) }}" onsubmit="return confirm('Hapus reminder ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-2 text-slate-400 hover:text-rose-600 rounded-lg hover:bg-rose-50" title="Hapus">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="pt-4 border-t border-slate-100">
                {{ $reminders->links() }}
            </div>
        @else
            <div class="text-center py-12">
                <svg class="w-10 h-10 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <p class="text-xs font-bold text-slate-600">Tidak ada pengingat dalam kategori ini.</p>
            </div>
        @endif
    </div>

    <!-- Modal Create Reminder -->
    <div x-show="showCreateModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="showCreateModal = false" class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl border border-slate-200">
            <h3 class="text-lg font-black text-slate-900 mb-1">Pasang Actionable Reminder Baru</h3>
            <p class="text-xs text-slate-500 mb-5">Pengingat dapat dikaitkan dengan agenda tertentu atau berdiri sendiri.</p>

            <form method="POST" action="{{ route('private.reminders.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">Judul Reminder *</label>
                    <input type="text" name="title" required placeholder="Contoh: Balas konfirmasi sponsor seminar" 
                           class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold focus:ring-2 focus:ring-amber-500">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Tipe Tindak Lanjut *</label>
                        <select name="type" required class="w-full px-3 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold focus:ring-2 focus:ring-amber-500">
                            <option value="general">Umum</option>
                            <option value="meeting">Meeting / Janji</option>
                            <option value="email">Follow-up Email</option>
                            <option value="event">Acara & Registrasi</option>
                            <option value="travel">Perjalanan & Tiket</option>
                            <option value="note">Tinjau Catatan</option>
                            <option value="qa">Follow-up Pertanyaan Q&A</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Prioritas *</label>
                        <select name="priority" required class="w-full px-3 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold focus:ring-2 focus:ring-amber-500">
                            <option value="normal">Normal</option>
                            <option value="high">Tinggi (High)</option>
                            <option value="urgent">Mendesak (Urgent)</option>
                            <option value="low">Rendah (Low)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">Waktu & Jam Pengingat *</label>
                    <input type="datetime-local" name="remind_at" required value="{{ now()->addHours(2)->format('Y-m-d\TH:i') }}" 
                           class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold focus:ring-2 focus:ring-amber-500">
                </div>

                <div>
                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">Tautkan ke Agenda (Opsional)</label>
                    <select name="personal_agenda_id" class="w-full px-3 py-2.5 rounded-2xl border border-slate-200 text-xs font-medium focus:ring-2 focus:ring-amber-500">
                        <option value="">-- Tanpa Tautan Agenda --</option>
                        @foreach($myAgendas as $ag)
                            <option value="{{ $ag->id }}">{{ $ag->title }} ({{ $ag->start_date->format('d M') }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">Deskripsi & Catatan Tindakan</label>
                    <textarea name="description" rows="2" placeholder="Detail hal yang harus dilakukan..." 
                              class="w-full px-4 py-2 rounded-2xl border border-slate-200 text-xs font-medium focus:ring-2 focus:ring-amber-500"></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="showCreateModal = false" class="px-4 py-2 text-xs font-bold text-slate-600">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-2xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs shadow-md">
                        Simpan Reminder
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
