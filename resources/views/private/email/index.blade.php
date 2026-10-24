@extends('user.layouts.app')

@section('title', 'Email & Follow-up Center — Area Privat')

@section('content')
<div class="space-y-6 sm:space-y-8 font-sans pb-12" x-data="{ showCaptureProposal: false }">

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
                <span class="text-xs font-bold text-indigo-600">Email & Follow-up Center</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Email & Follow-up Center</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Kenali undangan meeting, jadwal acara, tenggat, dan pesan penting dari email, lalu tinjau sebelum disimpan ke agenda atau pengingat.</p>
        </div>

        <button type="button" 
                @click="showCaptureProposal = true"
                class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-lg shadow-indigo-600/20 transition-all active:scale-95 shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            <span>+ Buat Usulan Tindak Lanjut</span>
        </button>
    </div>

    <!-- Integration Notice & Workflow Architecture Card -->
    <div class="bg-gradient-to-br from-indigo-900 to-slate-900 text-white rounded-3xl p-6 sm:p-8 border border-indigo-700/50 shadow-xl relative overflow-hidden">
        <div class="flex flex-col md:flex-row md:items-start justify-between gap-6 relative z-10">
            <div class="space-y-3">
                <div class="flex items-center gap-2">
                    <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-white/10 text-indigo-200 border border-white/10">
                        Prinsip Keamanan Email
                    </span>
                    <span class="text-xs text-indigo-300 font-semibold">Human-in-the-Loop AI</span>
                </div>
                <h2 class="text-xl sm:text-2xl font-black text-white">Alur Deteksi & Konfirmasi Bertahap</h2>
                <p class="text-xs sm:text-sm text-indigo-100/90 leading-relaxed max-w-2xl">
                    Untuk menjamin keamanan, email tidak langsung dibuat menjadi agenda final tanpa persetujuan Anda. Sistem mengekstraksi tanggal, waktu, lokasi, pengirim, dan usulan tindakan agar dapat Anda tinjau, edit, lalu konfirmasi.
                </p>

                <!-- 4 Step Flow Bar -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-2 text-[11px] font-bold">
                    <div class="p-2.5 rounded-xl bg-white/10 border border-white/10">
                        <span class="text-indigo-300 block text-[9px] uppercase">Langkah 1</span>
                        <span>1. Email Masuk</span>
                    </div>
                    <div class="p-2.5 rounded-xl bg-white/10 border border-white/10">
                        <span class="text-indigo-300 block text-[9px] uppercase">Langkah 2</span>
                        <span>2. AI Ekstraksi Data</span>
                    </div>
                    <div class="p-2.5 rounded-xl bg-white/10 border border-white/10">
                        <span class="text-indigo-300 block text-[9px] uppercase">Langkah 3</span>
                        <span>3. Usulan Agenda/Reminder</span>
                    </div>
                    <div class="p-2.5 rounded-xl bg-white/20 border border-white/20 text-emerald-300">
                        <span class="text-emerald-400 block text-[9px] uppercase">Langkah 4</span>
                        <span>4. Review & Konfirmasi</span>
                    </div>
                </div>
            </div>

            <!-- Integrations Status Pill Box -->
            <div class="bg-white/10 backdrop-blur-md p-4 rounded-2xl border border-white/15 space-y-3 shrink-0 sm:w-72">
                <span class="text-[10px] font-black uppercase text-indigo-300 tracking-wider block">Koneksi Layanan Email</span>
                
                <div class="space-y-2 text-xs">
                    <div class="flex items-center justify-between p-2 rounded-xl bg-white/10">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                            <span class="font-bold">Google Gmail</span>
                        </div>
                        <span class="text-[10px] text-amber-300 font-bold">Siap Konfigurasi</span>
                    </div>

                    <div class="flex items-center justify-between p-2 rounded-xl bg-white/10">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                            <span class="font-bold">Microsoft Outlook</span>
                        </div>
                        <span class="text-[10px] text-slate-300 font-semibold">Tersedia</span>
                    </div>
                </div>

                <a href="{{ route('private.settings.index') }}" class="block text-center text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-500 py-2 rounded-xl transition-all">
                    Buka Pengaturan Integrasi &rarr;
                </a>
            </div>
        </div>
    </div>

    <!-- Active Follow-up Reminders from Email -->
    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-black text-slate-900">Email yang Perlu Dibalas / Ditindaklanjuti ({{ $emailReminders->count() }})</h2>
            <button type="button" @click="showCaptureProposal = true" class="text-xs font-bold text-indigo-600 hover:text-indigo-800">
                + Tambah Follow-up
            </button>
        </div>

        @if($emailReminders->count() > 0)
            <div class="divide-y divide-slate-100">
                @foreach($emailReminders as $rem)
                    <div class="py-3.5 flex items-center justify-between gap-4 {{ $rem->is_completed ? 'opacity-50' : '' }}">
                        <div class="flex items-start gap-3 min-w-0">
                            <form method="POST" action="{{ route('private.reminders.toggle', $rem->id) }}">
                                @csrf
                                <button type="submit" class="w-5 h-5 rounded-md border {{ $rem->is_completed ? 'bg-emerald-600 border-emerald-600 text-white' : 'border-slate-300 bg-white' }} flex items-center justify-center transition-all mt-0.5">
                                    @if($rem->is_completed)
                                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                    @endif
                                </button>
                            </form>
                            <div class="space-y-0.5 min-w-0">
                                <div class="text-xs font-bold text-slate-900 {{ $rem->is_completed ? 'line-through text-slate-400' : '' }}">
                                    {{ $rem->title }}
                                </div>
                                @if($rem->description)
                                    <p class="text-xs text-slate-500 whitespace-pre-line">{{ $rem->description }}</p>
                                @endif
                                <span class="text-[10px] text-slate-400 block pt-0.5">Waktu: {{ $rem->remind_at->format('d M Y, H:i') }}</span>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('private.reminders.destroy', $rem->id) }}" onsubmit="return confirm('Hapus reminder email ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-1.5 text-slate-300 hover:text-rose-600 rounded-lg">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-center py-10 bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                <p class="text-xs font-bold text-slate-600">Tidak ada email yang tertunda untuk ditindaklanjuti.</p>
                <p class="text-[11px] text-slate-400 mt-0.5">Saat email undangan atau pesan penting masuk, Anda dapat mengonversinya langsung di sini.</p>
            </div>
        @endif
    </div>

    <!-- Modal Convert Email to Agenda or Reminder -->
    <div x-show="showCaptureProposal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="showCaptureProposal = false" class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl border border-slate-200">
            <h3 class="text-lg font-black text-slate-900 mb-1">Tinjau & Konfirmasi Email Masuk</h3>
            <p class="text-xs text-slate-500 mb-5">Pilih apakah email ini ingin dijadikan Agenda di Kalender atau Reminder tindak lanjut.</p>

            <form method="POST" action="{{ route('private.email.proposal.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">Subjek / Judul Email *</label>
                    <input type="text" name="title" required placeholder="Contoh: Undangan Rapat Koordinasi Nasional" 
                           class="w-full px-3 py-2 text-xs font-bold rounded-xl border border-slate-200">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Pengirim Email</label>
                        <input type="text" name="sender" placeholder="nama@instansi.com" 
                               class="w-full px-3 py-2 text-xs font-medium rounded-xl border border-slate-200">
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Konversi Menjadi *</label>
                        <select name="action_type" required class="w-full px-3 py-2 text-xs font-bold rounded-xl border border-slate-200">
                            <option value="agenda">Simpan Sebagai Agenda Kalender</option>
                            <option value="reminder">Pasang Reminder Balas Email</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Tanggal *</label>
                        <input type="date" name="event_date" required value="{{ now()->toDateString() }}" 
                               class="w-full px-3 py-2 text-xs font-bold rounded-xl border border-slate-200">
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Jam</label>
                        <input type="time" name="start_time" value="09:00" 
                               class="w-full px-3 py-2 text-xs font-bold rounded-xl border border-slate-200">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Lokasi (Jika Ada)</label>
                        <input type="text" name="location_name" placeholder="Gedung / Kota" 
                               class="w-full px-3 py-2 text-xs font-medium rounded-xl border border-slate-200">
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Link Pertemuan Virtual</label>
                        <input type="url" name="meeting_link" placeholder="https://meet.google.com/..." 
                               class="w-full px-3 py-2 text-xs font-medium rounded-xl border border-slate-200">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">Kutipan / Poin Penting Email</label>
                    <textarea name="description" rows="3" placeholder="Poin penting atau instruksi dari isi email..." 
                              class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium"></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="showCaptureProposal = false" class="px-4 py-2 text-xs font-bold text-slate-600">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-2xl bg-indigo-600 text-white font-bold text-xs hover:bg-indigo-700 shadow-md">
                        Konfirmasi & Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
