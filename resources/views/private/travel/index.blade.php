@extends('user.layouts.app')

@section('title', 'Travel & Life Planner — Area Privat')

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
                <span class="text-xs font-bold text-indigo-600">Travel & Life Planner</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Travel & Life Planner</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Catat perjalanan luar kota, seminar, transportasi, penginapan, serta rekapitulasi biaya mandiri vs ditanggung institusi.</p>
        </div>

        <button type="button" 
                @click="showCreateModal = true"
                class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs shadow-lg shadow-teal-600/20 transition-all active:scale-95 shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            <span>Rencanakan Perjalanan Baru</span>
        </button>
    </div>

    <!-- Stats Bar -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
        <div class="p-4 rounded-2xl border bg-white border-slate-200">
            <span class="text-[10px] font-black uppercase text-slate-400 block">Total Perjalanan</span>
            <span class="text-xl font-black text-slate-900">{{ $totalTrips }}</span>
        </div>
        <div class="p-4 rounded-2xl border bg-white border-slate-200">
            <span class="text-[10px] font-black uppercase text-slate-400 block">Perjalanan Aktif</span>
            <span class="text-xl font-black text-teal-600">{{ $activeTrips }}</span>
        </div>
        <div class="p-4 rounded-2xl border bg-white border-slate-200">
            <span class="text-[10px] font-black uppercase text-slate-400 block">Pengeluaran Pribadi</span>
            <span class="text-xl font-black text-slate-900">Rp{{ number_format($totalPersonalSpent, 0, ',', '.') }}</span>
        </div>
        <div class="p-4 rounded-2xl border bg-white border-slate-200">
            <span class="text-[10px] font-black uppercase text-slate-400 block">Reimburse / Sponsor</span>
            <span class="text-xl font-black text-emerald-600">Rp{{ number_format($totalSponsoredSpent, 0, ',', '.') }}</span>
        </div>
    </div>

    <!-- Trips Grid -->
    <div class="space-y-4">
        @if($trips->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @foreach($trips as $trip)
                    @php
                        $tripPersonalSpent = $trip->expenses->where('coverage_type', 'personal')->sum('amount');
                        $tripSponsoredSpent = $trip->expenses->whereIn('coverage_type', ['sponsored', 'reimbursement'])->sum('amount');
                        $totalSpent = $trip->expenses->sum('amount');
                    @endphp
                    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 hover:border-teal-300 shadow-sm transition-all space-y-4 flex flex-col justify-between">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-1 rounded-xl text-[10px] font-black uppercase tracking-wider bg-teal-50 text-teal-700 border border-teal-100">
                                    {{ $trip->duration_days }} Hari, {{ $trip->duration_nights }} Malam
                                </span>
                                <span class="px-2.5 py-1 rounded-xl text-[10px] font-black uppercase {{ $trip->status === 'Completed' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }}">
                                    {{ $trip->status }}
                                </span>
                            </div>

                            <div>
                                <h3 class="text-lg font-black text-slate-900">
                                    <a href="{{ route('private.travel.show', $trip->id) }}" class="hover:text-teal-600 transition-colors">
                                        {{ $trip->destination }}
                                    </a>
                                </h3>
                                @if($trip->purpose)
                                    <p class="text-xs text-slate-500 mt-0.5">{{ $trip->purpose }}</p>
                                @endif
                            </div>

                            <div class="grid grid-cols-2 gap-2 text-xs text-slate-600 pt-2 border-t border-slate-100">
                                <div>
                                    <span class="text-[10px] font-bold text-slate-400 uppercase block">Tanggal</span>
                                    <span class="font-bold">{{ $trip->start_date->format('d M') }} @if($trip->end_date && $trip->end_date != $trip->start_date) – {{ $trip->end_date->format('d M Y') }} @endif</span>
                                </div>
                                <div>
                                    <span class="text-[10px] font-bold text-slate-400 uppercase block">Transportasi</span>
                                    <span class="font-bold truncate block">{{ $trip->transportation ?: 'Kendaraan' }}</span>
                                </div>
                            </div>

                            <!-- Budget vs Actual Strip -->
                            <div class="p-3 bg-slate-50 rounded-2xl space-y-1.5 text-xs">
                                <div class="flex justify-between font-bold">
                                    <span class="text-slate-500">Anggaran Mandiri:</span>
                                    <span class="text-slate-900">Rp{{ number_format($trip->total_budget, 0, ',', '.') }}</span>
                                </div>
                                <div class="flex justify-between font-bold">
                                    <span class="text-slate-500">Biaya Pribadi Aktual:</span>
                                    <span class="{{ $tripPersonalSpent > $trip->total_budget && $trip->total_budget > 0 ? 'text-rose-600' : 'text-slate-800' }}">
                                        Rp{{ number_format($tripPersonalSpent, 0, ',', '.') }}
                                    </span>
                                </div>
                                @if($tripSponsoredSpent > 0)
                                    <div class="flex justify-between font-semibold text-[11px] text-emerald-700 pt-1 border-t border-slate-200/60">
                                        <span>Dibiayai Institusi / Reimburse:</span>
                                        <span>Rp{{ number_format($tripSponsoredSpent, 0, ',', '.') }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                            <span class="text-xs text-slate-400 font-semibold">{{ $trip->expenses->count() }} Pengeluaran Dicatat</span>
                            <a href="{{ route('private.travel.show', $trip->id) }}" class="text-xs font-bold text-teal-600 hover:text-teal-800 flex items-center gap-1">
                                <span>Buka Itinerary & Biaya</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="pt-4">
                {{ $trips->links() }}
            </div>
        @else
            <div class="bg-white rounded-3xl p-12 text-center border border-dashed border-slate-200">
                <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <h3 class="text-base font-black text-slate-800 mb-1">Belum Ada Rencana Perjalanan</h3>
                <p class="text-xs text-slate-500 max-w-md mx-auto mb-4">Rencanakan agenda luar kota, perjalanan dinas, seminar, atau liburan Anda beserta perhitungan biayanya.</p>
                <button type="button" @click="showCreateModal = true" class="px-5 py-2.5 rounded-2xl bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs shadow-md">
                    + Buat Rencana Perjalanan
                </button>
            </div>
        @endif
    </div>

    <!-- Modal Create Trip -->
    <div x-show="showCreateModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="showCreateModal = false" class="bg-white rounded-3xl max-w-xl w-full p-6 sm:p-8 shadow-2xl border border-slate-200">
            <h3 class="text-lg font-black text-slate-900 mb-1">Rencanakan Perjalanan Baru</h3>
            <p class="text-xs text-slate-500 mb-5">Catat tujuan, durasi, transportasi, dan perkiraan biaya perjalanan.</p>

            <form method="POST" action="{{ route('private.travel.store') }}" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Tujuan / Kota *</label>
                        <input type="text" name="destination" required placeholder="Contoh: Jakarta / Yogyakarta" 
                               class="w-full px-3 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold focus:ring-2 focus:ring-teal-500">
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Tujuan Perjalanan</label>
                        <input type="text" name="purpose" placeholder="Contoh: Seminar, Meeting Klien, Liburan" 
                               class="w-full px-3 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold focus:ring-2 focus:ring-teal-500">
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Tgl Berangkat *</label>
                        <input type="date" name="start_date" required value="{{ now()->toDateString() }}" 
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-bold">
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Tgl Pulang</label>
                        <input type="date" name="end_date" value="{{ now()->addDays(2)->toDateString() }}" 
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-bold">
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Durasi Hari</label>
                        <input type="number" name="duration_days" value="3" min="1" 
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-bold">
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Durasi Malam</label>
                        <input type="number" name="duration_nights" value="2" min="0" 
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-bold">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Transportasi</label>
                        <input type="text" name="transportation" placeholder="Kereta Argo Parahyangan / Pesawat" 
                               class="w-full px-3 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold">
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Akomodasi / Hotel</label>
                        <input type="text" name="accommodation" placeholder="Hotel Santika / Airbnb" 
                               class="w-full px-3 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Anggaran Mandiri (Rp)</label>
                        <input type="number" name="total_budget" value="0" min="0" step="50000" 
                               class="w-full px-3 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold">
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase text-slate-700 mb-1">Status</label>
                        <select name="status" class="w-full px-3 py-2.5 rounded-2xl border border-slate-200 text-xs font-bold">
                            <option value="Planned">Direncanakan (Planned)</option>
                            <option value="Ongoing">Sedang Berjalan (Ongoing)</option>
                            <option value="Completed">Selesai</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-black uppercase text-slate-700 mb-1">Catatan Itinerary</label>
                    <textarea name="notes" rows="2" placeholder="Catatan penerbangan, tempat singgah, atau rundown singkat..." 
                              class="w-full px-3 py-2 rounded-2xl border border-slate-200 text-xs font-medium"></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                    <button type="button" @click="showCreateModal = false" class="px-4 py-2 text-xs font-bold text-slate-600">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-2xl bg-teal-600 text-white font-bold text-xs hover:bg-teal-700 shadow-md">
                        Simpan Rencana
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
