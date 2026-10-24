@extends('user.layouts.app')

@section('title', 'Notes & Meeting Journal — Area Privat')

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
                <span class="text-xs font-bold text-indigo-600">Catatan & Meeting Journal</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Notes & Meeting Journal</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Simpan catatan bebas, hasil meeting, ide spontan, daftar pertanyaan Q&A, keputusan, dan jurnal aktivitas harian.</p>
        </div>

        <button type="button" 
                @click="showCreateModal = true"
                class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-lg shadow-indigo-600/20 transition-all active:scale-95 shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            <span>Tulis Catatan Baru</span>
        </button>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white rounded-3xl p-4 sm:p-5 border border-slate-200/80 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <!-- Categories Pill Filter -->
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('private.notes.index') }}" 
               class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all {{ empty($category) ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Semua
            </a>
            @foreach($categories as $catKey => $catLabel)
                <a href="{{ route('private.notes.index', ['category' => $catKey]) }}" 
                   class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all {{ $category === $catKey ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    {{ $catLabel }}
                </a>
            @endforeach
        </div>

        <!-- Search Bar -->
        <form method="GET" action="{{ route('private.notes.index') }}" class="relative shrink-0">
            @if($category)
                <input type="hidden" name="category" value="{{ $category }}">
            @endif
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari catatan / kata kunci..." 
                   class="pl-8 pr-3 py-2 text-xs font-medium border border-slate-200 rounded-xl bg-slate-50 text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 w-56 sm:w-64">
            <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
        </form>
    </div>

    <!-- Notes Grid -->
    @if($notes->count() > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($notes as $nt)
                <div class="rounded-3xl p-5 border transition-all flex flex-col justify-between space-y-4 relative group {{ $nt->is_pinned ? 'bg-amber-50/40 border-amber-300/80 shadow-md ring-1 ring-amber-200' : 'bg-white border-slate-200/80 hover:border-indigo-300 shadow-sm' }}">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-slate-100 text-slate-700">
                                {{ $categories[$nt->category] ?? $nt->category }}
                            </span>

                            <div class="flex items-center gap-1.5">
                                <!-- Pin / Unpin Form -->
                                <form method="POST" action="{{ route('private.notes.toggle-pin', $nt->id) }}">
                                    @csrf
                                    <button type="submit" class="p-1 rounded-lg text-slate-400 hover:text-amber-600 transition-colors" title="{{ $nt->is_pinned ? 'Lepas Sematan' : 'Sematkan ke Atas' }}">
                                        <svg class="w-4 h-4 {{ $nt->is_pinned ? 'text-amber-500 fill-amber-500' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"></path></svg>
                                    </button>
                                </form>

                                <!-- Delete Note -->
                                <form method="POST" action="{{ route('private.notes.destroy', $nt->id) }}" onsubmit="return confirm('Hapus catatan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1 rounded-lg text-slate-300 hover:text-rose-600 transition-colors" title="Hapus">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                    </button>
                                </form>
                            </div>
                        </div>

                        <h3 class="text-sm font-black text-slate-900 line-clamp-2">
                            {{ $nt->title }}
                        </h3>

                        <div class="text-xs text-slate-600 whitespace-pre-line leading-relaxed line-clamp-5">
                            {{ $nt->content }}
                        </div>

                        <!-- Tags -->
                        @if(!empty($nt->tags) && count($nt->tags) > 0)
                            <div class="flex flex-wrap gap-1 pt-1">
                                @foreach($nt->tags as $tg)
                                    <span class="text-[9px] font-bold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-md">
                                        #{{ $tg }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="pt-3 border-t border-slate-100/80 flex items-center justify-between text-[11px] text-slate-400 font-semibold">
                        <span>{{ $nt->created_at->format('d M Y') }}</span>
                        @if($nt->agenda)
                            <a href="{{ route('private.agenda.show', $nt->agenda->id) }}" class="text-indigo-600 hover:underline truncate max-w-36">
                                Agenda: {{ $nt->agenda->title }}
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="pt-4">
            {{ $notes->links() }}
        </div>
    @else
        <div class="bg-white rounded-3xl p-12 text-center border border-dashed border-slate-200">
            <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
            <h3 class="text-base font-black text-slate-800 mb-1">Belum Ada Catatan</h3>
            <p class="text-xs text-slate-500 max-w-md mx-auto mb-4">Catat ide spontan, hasil rapat, atau pertanyaan penting tanpa harus menyimpannya di proyek kerja.</p>
            <button type="button" @click="showCreateModal = true" class="px-5 py-2.5 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-md">
                + Tulis Catatan Sekarang
            </button>
        </div>
    @endif

    <!-- Modal Create Note -->
    <div x-show="showCreateModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="showCreateModal = false" class="bg-white rounded-3xl max-w-xl w-full p-6 sm:p-8 shadow-2xl border border-slate-200">
            <h3 class="text-lg font-black text-slate-900 mb-1">Tulis Catatan / Journal Baru</h3>
            <p class="text-xs text-slate-500 mb-5">Simpan catatan bebas, hasil meeting, atau pertanyaan Q&A.</p>

            <form method="POST" action="{{ route('private.notes.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">Judul Catatan *</label>
                    <input type="text" name="title" required placeholder="Contoh: Ide Startup / Pertanyaan Q&A untuk Notaris" 
                           class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold focus:ring-2 focus:ring-indigo-500">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Kategori *</label>
                        <select name="category" required class="w-full px-3 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold focus:ring-2 focus:ring-indigo-500">
                            <option value="bebas">Catatan Bebas</option>
                            <option value="hasil_meeting">Hasil Meeting</option>
                            <option value="ide_spontan">Ide Spontan</option>
                            <option value="qa">Daftar Pertanyaan Q&A</option>
                            <option value="keputusan">Keputusan & Tindak Lanjut</option>
                            <option value="jurnal">Jurnal Harian</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Tautkan ke Agenda</label>
                        <select name="personal_agenda_id" class="w-full px-3 py-2.5 rounded-2xl border border-slate-200 text-xs font-medium focus:ring-2 focus:ring-indigo-500">
                            <option value="">-- Tidak Ditautkan --</option>
                            @foreach($myAgendas as $ag)
                                <option value="{{ $ag->id }}">{{ $ag->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">Isi Catatan / Notulensi *</label>
                    <textarea name="content" required rows="6" placeholder="Tulis catatan lengkap di sini..." 
                              class="w-full px-4 py-3 rounded-2xl border border-slate-200 text-xs font-medium focus:ring-2 focus:ring-indigo-500"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">Tags / Label (Pisahkan dengan koma)</label>
                    <input type="text" name="tags_raw" placeholder="pribadi, keuangan, ide, kuliah" 
                           class="w-full px-4 py-2 rounded-2xl border border-slate-200 text-xs font-medium focus:ring-2 focus:ring-indigo-500">
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" name="is_pinned" id="is_pinned" value="1" class="rounded text-indigo-600 focus:ring-indigo-500">
                    <label for="is_pinned" class="text-xs font-bold text-slate-700 cursor-pointer">Sematkan catatan ini di bagian atas (Pin to Top)</label>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="showCreateModal = false" class="px-4 py-2 text-xs font-bold text-slate-600">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-2xl bg-indigo-600 text-white font-bold text-xs hover:bg-indigo-700 shadow-md">
                        Simpan Catatan
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
