@extends('user.layouts.app')

@section('title', 'Kalender & Agenda Pribadi — Area Privat')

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
                <span class="text-xs font-bold text-indigo-600">Kalender & Agenda</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Kalender & Agenda Pribadi</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Jadwal acara, meeting luar proyek, kegiatan komunitas, janji pribadi, hingga tenggat administrasi.</p>
        </div>

        <button type="button" 
                @click="showCreateModal = true"
                class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-lg shadow-indigo-600/20 transition-all active:scale-95 shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            <span>Jadwalkan Agenda Baru</span>
        </button>
    </div>

    <!-- Month Navigator & Search Toolbar -->
    @php
        $currentCarbon = \Carbon\Carbon::parse($selectedMonth . '-01');
        $prevMonth = $currentCarbon->copy()->subMonth()->format('Y-m');
        $nextMonth = $currentCarbon->copy()->addMonth()->format('Y-m');
    @endphp

    <div class="bg-white rounded-3xl p-4 sm:p-5 border border-slate-200/80 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <!-- Month Switcher -->
        <div class="flex items-center gap-3">
            <a href="{{ route('private.agenda.index', array_merge(request()->query(), ['month' => $prevMonth])) }}" 
               class="p-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-600 transition-all" title="Bulan Lalu">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            </a>

            <div class="text-base font-black text-slate-900 min-w-44 text-center">
                {{ $currentCarbon->translatedFormat('F Y') }}
            </div>

            <a href="{{ route('private.agenda.index', array_merge(request()->query(), ['month' => $nextMonth])) }}" 
               class="p-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-600 transition-all" title="Bulan Depan">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>

            <a href="{{ route('private.agenda.index', ['month' => now()->format('Y-m')]) }}" 
               class="px-3 py-1.5 text-xs font-bold rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 transition-all">
                Hari Ini
            </a>
        </div>

        <!-- Search & Filter Form -->
        <form method="GET" action="{{ route('private.agenda.index') }}" class="flex flex-wrap items-center gap-2.5">
            <input type="hidden" name="month" value="{{ $selectedMonth }}">
            
            <select name="category" onchange="this.form.submit()" 
                    class="px-3 py-2 text-xs font-bold border border-slate-200 rounded-xl bg-slate-50 text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="">Semua Kategori</option>
                <option value="Personal" {{ request('category') === 'Personal' ? 'selected' : '' }}>Personal</option>
                <option value="Meeting" {{ request('category') === 'Meeting' ? 'selected' : '' }}>Meeting</option>
                <option value="Kampus/Akademik" {{ request('category') === 'Kampus/Akademik' ? 'selected' : '' }}>Kampus/Akademik</option>
                <option value="Komunitas" {{ request('category') === 'Komunitas' ? 'selected' : '' }}>Komunitas</option>
                <option value="Administrasi" {{ request('category') === 'Administrasi' ? 'selected' : '' }}>Administrasi</option>
                <option value="Hiburan/Jalan-jalan" {{ request('category') === 'Hiburan/Jalan-jalan' ? 'selected' : '' }}>Hiburan/Jalan-jalan</option>
                <option value="Kesehatan" {{ request('category') === 'Kesehatan' ? 'selected' : '' }}>Kesehatan</option>
            </select>

            <select name="status" onchange="this.form.submit()" 
                    class="px-3 py-2 text-xs font-bold border border-slate-200 rounded-xl bg-slate-50 text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="">Semua Status</option>
                <option value="Terjadwal" {{ request('status') === 'Terjadwal' ? 'selected' : '' }}>Terjadwal</option>
                <option value="Berlangsung" {{ request('status') === 'Berlangsung' ? 'selected' : '' }}>Berlangsung</option>
                <option value="Selesai" {{ request('status') === 'Selesai' ? 'selected' : '' }}>Selesai</option>
                <option value="Batal" {{ request('status') === 'Batal' ? 'selected' : '' }}>Batal</option>
            </select>

            <div class="relative">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari acara / lokasi..." 
                       class="pl-8 pr-3 py-2 text-xs font-medium border border-slate-200 rounded-xl bg-slate-50 text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 w-44 sm:w-56">
                <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
        </form>
    </div>

    <!-- Monthly Calendar Visual Matrix -->
    @php
        $daysInMonth = $currentCarbon->daysInMonth;
        $startDayOfWeek = ($currentCarbon->copy()->startOfMonth()->dayOfWeekIso) - 1; // 0 = Mon, 6 = Sun
        $todayDateStr = now()->toDateString();
    @endphp

    <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="grid grid-cols-7 gap-1 sm:gap-2 mb-2 text-center text-[10px] sm:text-xs font-black uppercase tracking-wider text-slate-400">
            <div>Sen</div>
            <div>Sel</div>
            <div>Rab</div>
            <div>Kam</div>
            <div>Jum</div>
            <div class="text-amber-600">Sab</div>
            <div class="text-rose-600">Min</div>
        </div>

        <div class="grid grid-cols-7 gap-1 sm:gap-2">
            <!-- Empty leading cells -->
            @for($i = 0; $i < $startDayOfWeek; $i++)
                <div class="min-h-16 sm:min-h-24 p-1.5 rounded-2xl bg-slate-50/50 border border-dashed border-slate-100"></div>
            @endfor

            <!-- Days of month -->
            @for($day = 1; $day <= $daysInMonth; $day++)
                @php
                    $thisDate = $currentCarbon->copy()->day($day)->toDateString();
                    $dayAgendas = $calendarAgendas->where('start_date', $thisDate);
                    $isToday = $thisDate === $todayDateStr;
                @endphp
                <div class="min-h-16 sm:min-h-24 p-1.5 sm:p-2 rounded-2xl border transition-all flex flex-col justify-between {{ $isToday ? 'bg-indigo-50/60 border-indigo-300 ring-2 ring-indigo-200' : 'bg-white border-slate-200/70 hover:border-slate-300' }}">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-black {{ $isToday ? 'w-5 h-5 rounded-full bg-indigo-600 text-white flex items-center justify-center' : 'text-slate-700' }}">
                            {{ $day }}
                        </span>
                        @if($dayAgendas->count() > 0)
                            <span class="w-1.5 h-1.5 rounded-full bg-indigo-600"></span>
                        @endif
                    </div>

                    <!-- Event Dots / Micro Chips -->
                    <div class="space-y-1 mt-1 overflow-hidden">
                        @foreach($dayAgendas->take(2) as $ag)
                            <a href="{{ route('private.agenda.show', $ag->id) }}" 
                               class="block truncate text-[9px] font-bold px-1.5 py-0.5 rounded-md bg-indigo-100/70 text-indigo-800 hover:bg-indigo-200 transition-colors"
                               title="{{ $ag->title }} ({{ $ag->start_time }})">
                                {{ $ag->title }}
                            </a>
                        @endforeach
                        @if($dayAgendas->count() > 2)
                            <span class="text-[8px] font-bold text-slate-400 block text-right">+{{ $dayAgendas->count() - 2 }}</span>
                        @endif
                    </div>
                </div>
            @endfor
        </div>
    </div>

    <!-- Daftar Agenda Seluruhnya (Cards View) -->
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-black text-slate-900 tracking-tight">Daftar Agenda & Event ({{ $allAgendas->count() }})</h2>
            <span class="text-xs text-slate-500 font-semibold">Klik salah satu event untuk melihat halaman detail lengkap</span>
        </div>

        @if($allAgendas->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($allAgendas as $item)
                    <div class="bg-white rounded-3xl p-5 border border-slate-200/80 hover:border-indigo-300 shadow-sm hover:shadow-md transition-all flex flex-col justify-between space-y-4 group">
                        <div class="space-y-3">
                            <!-- Category & Status -->
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-1 rounded-xl text-[10px] font-black uppercase tracking-wider bg-indigo-50 text-indigo-700 border border-indigo-100">
                                    {{ $item->category }}
                                </span>
                                <span class="px-2.5 py-1 rounded-xl text-[10px] font-black uppercase {{ $item->status === 'Selesai' ? 'bg-emerald-100 text-emerald-800' : ($item->status === 'Batal' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-700') }}">
                                    {{ $item->status }}
                                </span>
                            </div>

                            <!-- Title -->
                            <h3 class="text-base font-black text-slate-900 group-hover:text-indigo-600 transition-colors line-clamp-2">
                                <a href="{{ route('private.agenda.show', $item->id) }}">
                                    {{ $item->title }}
                                </a>
                            </h3>

                            <!-- Time & Location Meta -->
                            <div class="space-y-1.5 text-xs text-slate-500">
                                <div class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                    <span class="font-bold text-slate-700">{{ $item->start_date->translatedFormat('d M Y') }}</span>
                                    <span>· {{ $item->start_time ? substr($item->start_time, 0, 5) : 'All Day' }}</span>
                                </div>
                                @if($item->location_name)
                                    <div class="flex items-center gap-2 truncate">
                                        <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                        <span class="truncate">{{ $item->location_name }}</span>
                                    </div>
                                @endif
                            </div>

                            <!-- Cost Estimate & Actual -->
                            @if($item->estimated_cost > 0 || $item->actual_cost > 0)
                                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between text-xs font-bold">
                                    <span class="text-slate-500">Biaya:</span>
                                    <span class="text-slate-900">
                                        @if($item->actual_cost > 0)
                                            Rp{{ number_format($item->actual_cost, 0, ',', '.') }}
                                        @else
                                            Rp{{ number_format($item->estimated_cost, 0, ',', '.') }} (est)
                                        @endif
                                    </span>
                                </div>
                            @endif
                        </div>

                        <!-- Card Footer Links -->
                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                            <span class="text-[11px] text-slate-400 font-semibold">
                                {{ count($item->attendees ?? []) }} Peserta
                            </span>
                            <a href="{{ route('private.agenda.show', $item->id) }}" 
                               class="text-xs font-bold text-indigo-600 hover:text-indigo-800 flex items-center gap-1">
                                <span>Detail Event</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="bg-white rounded-3xl p-12 text-center border border-dashed border-slate-200">
                <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                <h3 class="text-base font-black text-slate-800 mb-1">Belum Ada Agenda di Periode Ini</h3>
                <p class="text-xs text-slate-500 max-w-md mx-auto mb-5">Jadwalkan pertemuan, acara komunitas, atau janji pribadi Anda agar seluruh rencana tertata rapi.</p>
                <button type="button" @click="showCreateModal = true" class="px-5 py-2.5 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-md">
                    + Buat Agenda Sekarang
                </button>
            </div>
        @endif
    </div>

    <!-- Modal Buat Agenda Baru -->
    <div x-show="showCreateModal" 
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
        
        <div @click.away="showCreateModal = false" 
             class="bg-white rounded-3xl max-w-2xl w-full p-6 sm:p-8 shadow-2xl border border-slate-200 relative max-h-[90vh] overflow-y-auto">
            
            <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-6">
                <div>
                    <h3 class="text-lg font-black text-slate-900">Jadwalkan Agenda Pribadi Baru</h3>
                    <p class="text-xs text-slate-500">Event akan disimpan di Area Privat tanpa tercampur ke proyek tim.</p>
                </div>
                <button type="button" @click="showCreateModal = false" class="p-2 text-slate-400 hover:text-slate-600 rounded-xl">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <form method="POST" action="{{ route('private.agenda.store') }}" class="space-y-5">
                @csrf

                <!-- Judul Event -->
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">Judul Agenda / Acara *</label>
                    <input type="text" name="title" required placeholder="Contoh: Meeting di Bandung / Perpanjang Paspor" 
                           class="w-full px-4 py-3 rounded-2xl border border-slate-200 text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <!-- Kategori & Status -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">Kategori *</label>
                        <select name="category" required class="w-full px-4 py-3 rounded-2xl border border-slate-200 text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="Personal">Personal / Janji Pribadi</option>
                            <option value="Meeting">Meeting Luar Proyek</option>
                            <option value="Kampus/Akademik">Kampus / Akademik</option>
                            <option value="Komunitas">Kegiatan Komunitas</option>
                            <option value="Administrasi">Tenggat Administrasi</option>
                            <option value="Hiburan/Jalan-jalan">Hiburan / Jalan-jalan</option>
                            <option value="Kesehatan">Olahraga & Kesehatan</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">Status *</label>
                        <select name="status" required class="w-full px-4 py-3 rounded-2xl border border-slate-200 text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="Terjadwal">Terjadwal</option>
                            <option value="Berlangsung">Berlangsung</option>
                            <option value="Selesai">Selesai</option>
                        </select>
                    </div>
                </div>

                <!-- Tanggal & Jam -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">Tanggal Mulai *</label>
                        <input type="date" name="start_date" required value="{{ now()->toDateString() }}" 
                               class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">Jam Mulai</label>
                        <input type="time" name="start_time" value="10:00" 
                               class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">Jam Selesai</label>
                        <input type="time" name="end_time" value="12:00" 
                               class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>

                <!-- Lokasi & Tipe -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">Tipe Lokasi *</label>
                        <select name="location_type" required class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="offline">Offline / Fisik</option>
                            <option value="online">Online / Virtual</option>
                            <option value="hybrid">Hybrid</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">Nama Tempat / Kota</label>
                        <input type="text" name="location_name" placeholder="Contoh: Bandung / Hotel Santika / Zoom" 
                               class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>

                <!-- Link Meeting Online -->
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">Link Meeting Online (Opsional)</label>
                    <input type="url" name="meeting_link" placeholder="https://meet.google.com/..." 
                           class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 text-xs font-medium text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <!-- Estimasi Biaya -->
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">Estimasi Biaya Pribadi (Rp)</label>
                    <input type="number" name="estimated_cost" value="0" min="0" step="1000" 
                           class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <!-- Agenda & Tujuan -->
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">Agenda & Tujuan</label>
                    <textarea name="description" rows="2" placeholder="Tuliskan tujuan utama agenda ini..." 
                              class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 text-xs font-medium text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                </div>

                <!-- Peserta & Kontak (Multiline: Nama, Kontak, Peran) -->
                <div>
                    <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">Peserta & Kontak (1 orang per baris: Nama, No Telp / Email, Peran)</label>
                    <textarea name="attendees_raw" rows="2" placeholder="Budi Santoso, 08123456789, Koordinator&#10;Siti Rahma, siti@example.com, Pemateri" 
                              class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 text-xs font-medium text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                </div>

                <!-- Catatan Persiapan & Q&A -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">Catatan Persiapan</label>
                        <textarea name="prep_notes" rows="2" placeholder="Berkas yang harus dibawa..." 
                                  class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 text-xs font-medium text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-slate-700 mb-1.5">Daftar Pertanyaan Q&A</label>
                        <textarea name="qa_notes" rows="2" placeholder="Poin pertanyaan penting..." 
                                  class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 text-xs font-medium text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                    </div>
                </div>

                <!-- Auto-Reminder Options -->
                <div class="p-4 rounded-2xl bg-indigo-50/70 border border-indigo-100 space-y-2">
                    <span class="text-xs font-black text-indigo-900 uppercase tracking-wider block">Pasang Reminder Otomatis:</span>
                    <div class="flex flex-wrap gap-4 text-xs font-bold text-slate-700">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="auto_reminders[]" value="1_day" checked class="rounded text-indigo-600 focus:ring-indigo-500">
                            <span>Ingatkan H-1 Acara</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="auto_reminders[]" value="30_min" checked class="rounded text-indigo-600 focus:ring-indigo-500">
                            <span>Ingatkan 30 Menit Sebelum Mulai</span>
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="showCreateModal = false" class="px-5 py-2.5 text-xs font-bold text-slate-600 hover:text-slate-800">
                        Batal
                    </button>
                    <button type="submit" class="px-6 py-2.5 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-md">
                        Simpan & Buka Detail
                    </button>
                </div>
            </form>

        </div>
    </div>

</div>
@endsection
