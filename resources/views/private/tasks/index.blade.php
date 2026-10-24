@extends('user.layouts.app')

@section('title', 'Personal Tasks — Area Privat')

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
                <span class="text-xs font-bold text-indigo-600">Personal Tasks</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Tugas Pribadi (Di Luar Proyek)</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Daftar aktivitas mandiri, kewajiban keluarga, dan to-do list harian yang tidak berkaitan dengan pekerjaan tim.</p>
        </div>

        <button type="button" 
                @click="showCreateModal = true"
                class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-lg shadow-indigo-600/20 transition-all active:scale-95 shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            <span>Tambah Tugas Pribadi</span>
        </button>
    </div>

    <!-- Stats Bar -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
        <a href="{{ route('private.tasks.index') }}" class="p-4 rounded-2xl border transition-all {{ empty($status) ? 'bg-indigo-50 border-indigo-300 text-indigo-900 ring-2 ring-indigo-200' : 'bg-white border-slate-200 text-slate-700' }}">
            <span class="text-[10px] font-black uppercase tracking-wider block text-slate-400">Semua Tugas</span>
            <span class="text-xl font-black">{{ $stats['total'] }}</span>
        </a>
        <a href="{{ route('private.tasks.index', ['status' => 'Todo']) }}" class="p-4 rounded-2xl border transition-all {{ $status === 'Todo' ? 'bg-amber-50 border-amber-300 text-amber-900 ring-2 ring-amber-200' : 'bg-white border-slate-200 text-slate-700' }}">
            <span class="text-[10px] font-black uppercase tracking-wider block text-slate-400">To Do</span>
            <span class="text-xl font-black text-amber-600">{{ $stats['todo'] }}</span>
        </a>
        <a href="{{ route('private.tasks.index', ['status' => 'In Progress']) }}" class="p-4 rounded-2xl border transition-all {{ $status === 'In Progress' ? 'bg-sky-50 border-sky-300 text-sky-900 ring-2 ring-sky-200' : 'bg-white border-slate-200 text-slate-700' }}">
            <span class="text-[10px] font-black uppercase tracking-wider block text-slate-400">In Progress</span>
            <span class="text-xl font-black text-sky-600">{{ $stats['in_progress'] }}</span>
        </a>
        <a href="{{ route('private.tasks.index', ['status' => 'Completed']) }}" class="p-4 rounded-2xl border transition-all {{ $status === 'Completed' ? 'bg-emerald-50 border-emerald-300 text-emerald-900 ring-2 ring-emerald-200' : 'bg-white border-slate-200 text-slate-700' }}">
            <span class="text-[10px] font-black uppercase tracking-wider block text-slate-400">Selesai</span>
            <span class="text-xl font-black text-emerald-700">{{ $stats['completed'] }}</span>
        </a>
    </div>

    <!-- Tasks List Table / Cards -->
    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm space-y-3">
        @if($tasks->count() > 0)
            <div class="divide-y divide-slate-100">
                @foreach($tasks as $t)
                    <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 {{ $t->status === 'Completed' ? 'opacity-60' : '' }}">
                        <div class="flex items-start gap-3 min-w-0">
                            <!-- Toggle Button -->
                            <form method="POST" action="{{ route('private.tasks.toggle', $t->id) }}">
                                @csrf
                                <button type="submit" 
                                        class="w-5 h-5 rounded-lg border {{ $t->status === 'Completed' ? 'bg-emerald-600 border-emerald-600 text-white' : 'border-slate-300 bg-white hover:border-emerald-500' }} flex items-center justify-center transition-all mt-0.5">
                                    @if($t->status === 'Completed')
                                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                    @endif
                                </button>
                            </form>

                            <div class="space-y-0.5 min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-bold text-slate-900 {{ $t->status === 'Completed' ? 'line-through text-slate-400' : '' }}">
                                        {{ $t->title }}
                                    </span>
                                    <span class="text-[9px] font-black uppercase px-2 py-0.5 rounded-md {{ $t->priority === 'Urgent' || $t->priority === 'High' ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $t->priority }}
                                    </span>
                                </div>
                                @if($t->description)
                                    <p class="text-xs text-slate-500 leading-relaxed">{{ $t->description }}</p>
                                @endif
                                <div class="flex items-center gap-3 text-[11px] text-slate-400 pt-0.5">
                                    @if($t->due_date)
                                        <span>Tenggat: {{ $t->due_date->format('d M Y') }}</span>
                                    @endif
                                    @if($t->agenda)
                                        <span class="text-indigo-600 font-semibold">Terkait: {{ $t->agenda->title }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Status Badge & Delete -->
                        <div class="flex items-center gap-3 self-end sm:self-center shrink-0">
                            <span class="text-[10px] font-black uppercase px-2.5 py-1 rounded-xl {{ $t->status === 'Completed' ? 'bg-emerald-50 text-emerald-700' : ($t->status === 'In Progress' ? 'bg-sky-50 text-sky-700' : 'bg-slate-100 text-slate-700') }}">
                                {{ $t->status }}
                            </span>

                            <form method="POST" action="{{ route('private.tasks.destroy', $t->id) }}" onsubmit="return confirm('Hapus tugas pribadi ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600 rounded-lg hover:bg-rose-50" title="Hapus">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-center py-12">
                <svg class="w-10 h-10 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                <p class="text-xs font-bold text-slate-600">Tidak ada tugas pribadi di filter ini.</p>
            </div>
        @endif
    </div>

    <!-- Modal Create Task -->
    <div x-show="showCreateModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="showCreateModal = false" class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl border border-slate-200">
            <h3 class="text-lg font-black text-slate-900 mb-1">Tambah Tugas Pribadi Baru</h3>
            <p class="text-xs text-slate-500 mb-5">Tugas ini tersimpan di Area Privat dan tidak terlihat oleh rekan kerja di proyek.</p>

            <form method="POST" action="{{ route('private.tasks.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">Judul Tugas *</label>
                    <input type="text" name="title" required placeholder="Contoh: Perpanjang STNK / Beli tiket seminar" 
                           class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold focus:ring-2 focus:ring-indigo-500">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Prioritas *</label>
                        <select name="priority" required class="w-full px-3 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold focus:ring-2 focus:ring-indigo-500">
                            <option value="Medium">Medium</option>
                            <option value="High">Tinggi (High)</option>
                            <option value="Urgent">Mendesak (Urgent)</option>
                            <option value="Low">Rendah (Low)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Status Awal *</label>
                        <select name="status" required class="w-full px-3 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold focus:ring-2 focus:ring-indigo-500">
                            <option value="Todo">To Do</option>
                            <option value="In Progress">In Progress</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Tenggat Tanggal</label>
                        <input type="date" name="due_date" value="{{ now()->addDays(1)->toDateString() }}" 
                               class="w-full px-3 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Tautkan ke Agenda</label>
                        <select name="personal_agenda_id" class="w-full px-3 py-2.5 rounded-2xl border border-slate-200 text-xs font-medium focus:ring-2 focus:ring-indigo-500">
                            <option value="">-- Tanpa Tautan --</option>
                            @foreach($myAgendas as $ag)
                                <option value="{{ $ag->id }}">{{ $ag->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">Deskripsi Tambahan</label>
                    <textarea name="description" rows="2" placeholder="Catatan atau instruksi..." 
                              class="w-full px-4 py-2 rounded-2xl border border-slate-200 text-xs font-medium focus:ring-2 focus:ring-indigo-500"></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="showCreateModal = false" class="px-4 py-2 text-xs font-bold text-slate-600">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-2xl bg-indigo-600 text-white font-bold text-xs hover:bg-indigo-700 shadow-md">
                        Simpan Tugas
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
