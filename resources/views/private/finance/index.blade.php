@extends('user.layouts.app')

@section('title', 'Personal Finance Tracker — Area Privat')

@section('content')
<div class="space-y-6 sm:space-y-8 font-sans pb-12" x-data="{ showExpenseModal: false }">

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
                <span class="text-xs font-bold text-indigo-600">Personal Finance</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Personal Finance Tracker</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Lacak pengeluaran pribadi sehari-hari, biaya perjalanan, dan klaim reimbursement secara terpisah dari anggaran proyek.</p>
        </div>

        <button type="button" 
                @click="showExpenseModal = true"
                class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs shadow-lg shadow-slate-900/20 transition-all active:scale-95 shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            <span>Catat Pengeluaran Baru</span>
        </button>
    </div>

    <!-- Monthly Filter & 4 Cards -->
    <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        @php
            $carbonMonth = \Carbon\Carbon::parse($month . '-01');
            $prevMonth = $carbonMonth->copy()->subMonth()->format('Y-m');
            $nextMonth = $carbonMonth->copy()->addMonth()->format('Y-m');
        @endphp

        <div class="flex items-center gap-3">
            <a href="{{ route('private.finance.index', ['month' => $prevMonth]) }}" class="p-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-600">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            </a>
            <span class="text-sm font-black text-slate-900 min-w-36 text-center">
                {{ $carbonMonth->translatedFormat('F Y') }}
            </span>
            <a href="{{ route('private.finance.index', ['month' => $nextMonth]) }}" class="p-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-600">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
        </div>

        <div class="flex items-center gap-2 text-xs font-semibold text-slate-500">
            <span>Total Pengeluaran Bulan Ini:</span>
            <span class="font-black text-sm text-slate-900">Rp{{ number_format($grandTotal, 0, ',', '.') }}</span>
        </div>
    </div>

    <!-- 3 Metrics Breakdown -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm space-y-1">
            <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">Biaya Pribadi (Mandiri)</span>
            <div class="text-xl font-black text-slate-900">Rp{{ number_format($totalPersonal, 0, ',', '.') }}</div>
            <p class="text-[11px] text-slate-400">Dibiayai langsung dari dompet pribadi</p>
        </div>

        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm space-y-1">
            <span class="text-[10px] font-black uppercase tracking-wider text-emerald-600">Reimbursement (Akan Diganti)</span>
            <div class="text-xl font-black text-emerald-700">Rp{{ number_format($totalReimbursement, 0, ',', '.') }}</div>
            <p class="text-[11px] text-slate-400">Perlu diajukan klaim ke kantor / institusi</p>
        </div>

        <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm space-y-1">
            <span class="text-[10px] font-black uppercase tracking-wider text-teal-600">Disponsori Penuh</span>
            <div class="text-xl font-black text-teal-700">Rp{{ number_format($totalSponsored, 0, ',', '.') }}</div>
            <p class="text-[11px] text-slate-400">Ditanggung penyelenggara acara / partner</p>
        </div>
    </div>

    <!-- Expenses Table -->
    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-black text-slate-900">Rincian Transaksi Pengeluaran</h2>
            <span class="text-xs text-slate-400 font-semibold">{{ $expenses->total() }} Transaksi</span>
        </div>

        @if($expenses->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-100 text-[10px] font-black uppercase text-slate-400">
                            <th class="py-3 px-3">Tanggal</th>
                            <th class="py-3 px-3">Item Pengeluaran</th>
                            <th class="py-3 px-3">Kategori</th>
                            <th class="py-3 px-3">Sumber Pembiayaan</th>
                            <th class="py-3 px-3 text-right">Nominal</th>
                            <th class="py-3 px-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($expenses as $exp)
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="py-3.5 px-3 font-semibold text-slate-500 whitespace-nowrap">
                                    {{ $exp->expense_date->format('d M Y') }}
                                </td>
                                <td class="py-3.5 px-3 font-bold text-slate-900">
                                    <div>{{ $exp->title }}</div>
                                    @if($exp->trip)
                                        <div class="text-[10px] text-teal-600 font-semibold">Trip: {{ $exp->trip->destination }}</div>
                                    @elseif($exp->agenda)
                                        <div class="text-[10px] text-indigo-600 font-semibold">Event: {{ $exp->agenda->title }}</div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3 font-semibold text-slate-600">
                                    {{ $exp->category }}
                                </td>
                                <td class="py-3.5 px-3">
                                    <span class="px-2.5 py-0.5 rounded-md text-[10px] font-black uppercase {{ $exp->coverage_type === 'personal' ? 'bg-slate-100 text-slate-700' : ($exp->coverage_type === 'reimbursement' ? 'bg-emerald-100 text-emerald-800' : 'bg-teal-100 text-teal-800') }}">
                                        {{ $exp->coverage_type === 'personal' ? 'Pribadi' : ($exp->coverage_type === 'reimbursement' ? 'Reimburse' : 'Sponsor') }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-3 font-black text-right text-slate-900 whitespace-nowrap">
                                    Rp{{ number_format($exp->amount, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-3 text-right">
                                    <form method="POST" action="{{ route('private.finance.expenses.destroy', $exp->id) }}" onsubmit="return confirm('Hapus catatan pengeluaran ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1 text-slate-300 hover:text-rose-600 rounded-lg transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pt-4 border-t border-slate-100">
                {{ $expenses->links() }}
            </div>
        @else
            <div class="text-center py-12">
                <svg class="w-10 h-10 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <p class="text-xs font-bold text-slate-600">Tidak ada pengeluaran yang dicatat di bulan ini.</p>
            </div>
        @endif
    </div>

    <!-- Modal Catat Biaya -->
    <div x-show="showExpenseModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="showExpenseModal = false" class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl border border-slate-200">
            <h3 class="text-lg font-black text-slate-900 mb-1">Catat Pengeluaran Pribadi</h3>
            <p class="text-xs text-slate-500 mb-5">Biaya ini hanya disimpan di akun pribadi Anda.</p>

            <form method="POST" action="{{ route('private.finance.expenses.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">Judul / Deskripsi Pengeluaran *</label>
                    <input type="text" name="title" required placeholder="Contoh: Tiket Workshop / Konsumsi Luar Kota / BBM" 
                           class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Kategori *</label>
                        <select name="category" required class="w-full px-3 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold">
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
                        <select name="coverage_type" required class="w-full px-3 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold">
                            <option value="personal">Biaya Pribadi (Mandiri)</option>
                            <option value="reimbursement">Reimbursement Kantor</option>
                            <option value="sponsored">Disponsori Pihak Lain</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Nominal (Rp) *</label>
                        <input type="number" name="amount" required min="0" step="1000" placeholder="50000" 
                               class="w-full px-3 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold">
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Tanggal *</label>
                        <input type="date" name="expense_date" required value="{{ now()->toDateString() }}" 
                               class="w-full px-3 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Tautkan ke Trip</label>
                        <select name="personal_trip_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium">
                            <option value="">-- Tidak Ditautkan --</option>
                            @foreach($trips as $tr)
                                <option value="{{ $tr->id }}">{{ $tr->destination }} ({{ $tr->start_date->format('d M') }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Tautkan ke Agenda</label>
                        <select name="personal_agenda_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium">
                            <option value="">-- Tidak Ditautkan --</option>
                            @foreach($agendas as $ag)
                                <option value="{{ $ag->id }}">{{ $ag->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">Catatan Tambahan</label>
                    <input type="text" name="notes" placeholder="Keterangan bon, invoice, atau metode pembayaran..." 
                           class="w-full px-4 py-2 rounded-2xl border border-slate-200 text-xs font-medium">
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="showExpenseModal = false" class="px-4 py-2 text-xs font-bold text-slate-600">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-2xl bg-slate-900 text-white font-bold text-xs hover:bg-slate-800 shadow-md">
                        Simpan Pengeluaran
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
