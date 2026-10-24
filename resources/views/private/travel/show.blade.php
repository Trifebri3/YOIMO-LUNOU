@extends('user.layouts.app')

@section('title', 'Detail Perjalanan: ' . $trip->destination . ' — Area Privat')

@section('content')
<div class="space-y-6 sm:space-y-8 font-sans pb-16" x-data="{ showExpenseModal: false }">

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
            <a href="{{ route('private.travel.index') }}" class="hover:text-indigo-600">Travel Planner</a>
            <span>/</span>
            <span class="text-teal-600">{{ $trip->destination }}</span>
        </div>

        <a href="{{ route('private.travel.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-600 hover:text-teal-600">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            <span>Daftar Perjalanan</span>
        </a>
    </div>

    <!-- Hero Card -->
    <div class="bg-gradient-to-br from-teal-900 via-teal-800 to-slate-900 text-white rounded-3xl p-6 sm:p-8 shadow-xl border border-teal-700/50">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6">
            <div class="space-y-2">
                <div class="flex items-center gap-2">
                    <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-white/20 text-white">
                        {{ $trip->duration_days }} Hari, {{ $trip->duration_nights }} Malam
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-white/10 text-teal-200">
                        {{ $trip->status }}
                    </span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black text-white">
                    Perjalanan ke {{ $trip->destination }}
                </h1>
                <p class="text-xs sm:text-sm text-teal-100/90 max-w-xl">
                    {{ $trip->purpose ?: 'Agenda perjalanan dinas / pribadi' }}
                </p>
                <div class="flex flex-wrap items-center gap-4 text-xs text-teal-200 font-semibold pt-2">
                    <span>Jadwal: {{ $trip->start_date->format('d M Y') }} – {{ $trip->end_date?->format('d M Y') }}</span>
                    <span>Transport: {{ $trip->transportation ?: 'Transportasi Umum / Pribadi' }}</span>
                    <span>Hotel: {{ $trip->accommodation ?: 'Penginapan' }}</span>
                </div>
            </div>

            <div class="flex flex-col gap-2 shrink-0">
                <button type="button" @click="showExpenseModal = true" class="px-5 py-3 rounded-2xl bg-white text-teal-900 font-bold text-xs hover:bg-teal-50 transition-all shadow-md">
                    + Catat Pengeluaran Trip
                </button>
            </div>
        </div>

        <!-- Financial Summary Bar -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-6 pt-6 border-t border-white/10 text-xs">
            <div class="bg-white/10 rounded-2xl p-3 backdrop-blur-xs">
                <span class="text-[10px] font-bold uppercase text-teal-300 block">Anggaran Pribadi</span>
                <span class="text-sm font-black text-white">Rp{{ number_format($trip->total_budget, 0, ',', '.') }}</span>
            </div>
            <div class="bg-white/10 rounded-2xl p-3 backdrop-blur-xs">
                <span class="text-[10px] font-bold uppercase text-teal-300 block">Realisasi Mandiri</span>
                <span class="text-sm font-black text-white">Rp{{ number_format($personalExpenses, 0, ',', '.') }}</span>
            </div>
            <div class="bg-white/10 rounded-2xl p-3 backdrop-blur-xs">
                <span class="text-[10px] font-bold uppercase text-teal-300 block">Sponsor / Reimburse</span>
                <span class="text-sm font-black text-emerald-300">Rp{{ number_format($sponsoredExpenses, 0, ',', '.') }}</span>
            </div>
            <div class="bg-white/10 rounded-2xl p-3 backdrop-blur-xs">
                <span class="text-[10px] font-bold uppercase text-teal-300 block">Sisa Anggaran Mandiri</span>
                <span class="text-sm font-black {{ $remainingBudget < 0 ? 'text-rose-300' : 'text-teal-200' }}">
                    Rp{{ number_format($remainingBudget, 0, ',', '.') }}
                </span>
            </div>
        </div>
    </div>

    <!-- Catatan & Rundown Itinerary -->
    @if($trip->notes)
        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm space-y-2">
            <h2 class="text-sm font-black text-slate-900 uppercase tracking-wider">Catatan & Rundown Itinerary</h2>
            <div class="text-xs text-slate-700 whitespace-pre-line leading-relaxed bg-slate-50 p-4 rounded-2xl border border-slate-100">
                {{ $trip->notes }}
            </div>
        </div>
    @endif

    <!-- Daftar Pengeluaran di Perjalanan Ini -->
    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-black text-slate-900">Rincian Pengeluaran Perjalanan ({{ $trip->expenses->count() }})</h2>
            <button type="button" @click="showExpenseModal = true" class="text-xs font-bold text-teal-600 hover:text-teal-800">
                + Tambah Biaya
            </button>
        </div>

        @if($trip->expenses->count() > 0)
            <div class="divide-y divide-slate-100">
                @foreach($trip->expenses as $exp)
                    <div class="py-3 flex items-center justify-between gap-4 text-xs">
                        <div class="space-y-0.5">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-slate-900">{{ $exp->title }}</span>
                                <span class="px-2 py-0.5 rounded-md text-[9px] font-black uppercase {{ $exp->coverage_type === 'personal' ? 'bg-slate-100 text-slate-700' : 'bg-emerald-100 text-emerald-800' }}">
                                    {{ $exp->coverage_type === 'personal' ? 'Pribadi' : ($exp->coverage_type === 'sponsored' ? 'Disponsori' : 'Reimburse') }}
                                </span>
                            </div>
                            <div class="text-[11px] text-slate-400">
                                <span>{{ $exp->category }}</span> · <span>{{ $exp->expense_date->format('d M Y') }}</span>
                                @if($exp->notes) · <span class="italic">{{ $exp->notes }}</span> @endif
                            </div>
                        </div>

                        <div class="text-right">
                            <span class="font-black text-sm text-slate-900">Rp{{ number_format($exp->amount, 0, ',', '.') }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-xs text-slate-400 py-6 text-center italic">Belum ada pengeluaran yang dicatat untuk perjalanan ini.</p>
        @endif
    </div>

    <!-- Modal Catat Biaya Trip -->
    <div x-show="showExpenseModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="showExpenseModal = false" class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
            <h3 class="text-base font-black text-slate-900 mb-2">Catat Pengeluaran Perjalanan</h3>
            
            <form method="POST" action="{{ route('private.travel.expenses.store', $trip->id) }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">Nama Item / Pengeluaran *</label>
                    <input type="text" name="title" required placeholder="Tiket Kereta / Hotel Malam 1 / Makan Siang" 
                           class="w-full px-3 py-2 text-xs font-bold rounded-xl border border-slate-200">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Kategori *</label>
                        <select name="category" required class="w-full px-3 py-2 text-xs font-bold rounded-xl border border-slate-200">
                            <option value="Transportasi">Transportasi</option>
                            <option value="Penginapan">Penginapan</option>
                            <option value="Konsumsi">Konsumsi</option>
                            <option value="Tiket Acara">Tiket Acara</option>
                            <option value="Belanja Pribadi">Belanja Pribadi</option>
                            <option value="Operasional">Operasional</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Sumber Pembiayaan *</label>
                        <select name="coverage_type" required class="w-full px-3 py-2 text-xs font-bold rounded-xl border border-slate-200">
                            <option value="personal">Biaya Pribadi (Mandiri)</option>
                            <option value="sponsored">Disponsori Penuh</option>
                            <option value="reimbursement">Reimburse Kantor/Institusi</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Nominal (Rp) *</label>
                        <input type="number" name="amount" required min="0" step="1000" 
                               class="w-full px-3 py-2 text-xs font-bold rounded-xl border border-slate-200">
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Tanggal *</label>
                        <input type="date" name="expense_date" required value="{{ $trip->start_date->toDateString() }}" 
                               class="w-full px-3 py-2 text-xs font-bold rounded-xl border border-slate-200">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">Catatan</label>
                    <input type="text" name="notes" placeholder="Nomor kursi, bon, atau keterangan..." 
                           class="w-full px-3 py-2 text-xs font-medium rounded-xl border border-slate-200">
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" @click="showExpenseModal = false" class="px-4 py-2 text-xs font-bold text-slate-600">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-teal-600 text-white font-bold text-xs hover:bg-teal-700">
                        Simpan Biaya
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
