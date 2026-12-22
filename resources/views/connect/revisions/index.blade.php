@extends('connect.layouts.app')

@section('title', 'Revision & Service Inbox — YOIN Connect')
@section('page_title', 'Revision & DigiService Inbox')
@section('page_subtitle', 'Kelola seluruh pengajuan konsultasi, perbaikan/revisi, aduan kendala, dan laporan tim.')

@section('content')
<div class="space-y-6" x-data="{ showCreateModal: false }">
    <!-- Filter & Action Bar -->
    <div class="bg-white border border-slate-200/70 rounded-3xl p-4 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <form method="GET" action="{{ route('connect.revisions.index') }}" class="flex flex-wrap items-center gap-2 flex-1">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari tiket, nama, project..."
                   class="px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold min-w-[200px]">
            <select name="type" class="px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                <option value="">Semua Jenis</option>
                @foreach(\App\Models\ConnectRevision::TYPES as $key => $label)
                    <option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="status" class="px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                <option value="">Semua Status</option>
                @foreach(\App\Models\ConnectRevision::STATUSES as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
                @endforeach
            </select>
            <select name="workspace_id" class="px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                <option value="">Semua Workspace</option>
                @foreach($workspaces as $ws)
                    <option value="{{ $ws->id }}" @selected((string) request('workspace_id') === (string) $ws->id)>{{ $ws->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-bold cursor-pointer">Filter</button>
        </form>

        <button type="button" @click="showCreateModal = true" class="px-4 py-2 rounded-xl bg-[#144D29] hover:bg-[#0f3b1f] text-white text-xs font-bold transition-colors cursor-pointer shrink-0">
            + Catat Laporan Baru
        </button>
    </div>

    <!-- Inbox Table -->
    <div class="bg-white border border-slate-200/70 rounded-3xl shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-100 text-[10px] font-bold uppercase text-slate-400">
                    <tr>
                        <th class="px-5 py-3.5">Tiket & Jenis</th>
                        <th class="px-5 py-3.5">Project & Bagian</th>
                        <th class="px-5 py-3.5">Pelapor</th>
                        <th class="px-5 py-3.5">Prioritas / Deadline</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($revisions as $rev)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="px-5 py-4">
                                <div class="font-mono font-bold text-[#144D29]">{{ $rev->ticket_code }}</div>
                                <div class="flex items-center gap-1.5 mt-1">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">{{ $rev->type_label }}</span>
                                    <span class="text-[10px] text-slate-400">{{ $rev->source === 'whatsapp_bot' ? 'WA Bot' : 'Dashboard' }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-4 max-w-xs">
                                <div class="font-bold text-slate-800">{{ $rev->workspace?->name ?: $rev->project_name }}</div>
                                <div class="text-[11px] font-semibold text-slate-500">{{ $rev->work_section ?: '-' }}</div>
                                <div class="text-[11px] text-slate-400 truncate mt-0.5">{{ Str::limit($rev->description, 75) }}</div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-bold text-slate-800">{{ $rev->sender_name }}</div>
                                <div class="text-[11px] text-slate-400">{{ $rev->sender_phone ?: '-' }}</div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $rev->priority === 'Urgent' ? 'bg-rose-100 text-rose-700' : ($rev->priority === 'High' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600') }}">
                                    {{ $rev->priority }}
                                </span>
                                <div class="text-[11px] text-slate-500 mt-1">
                                    {{ $rev->consultation_schedule ?: ($rev->deadline ? $rev->deadline->format('d M Y') : '-') }}
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold {{ $rev->status === 'Completed' ? 'bg-emerald-100 text-emerald-800' : ($rev->status === 'Pending Review' ? 'bg-amber-100 text-amber-800' : ($rev->status === 'Rejected' ? 'bg-rose-100 text-rose-700' : 'bg-blue-100 text-blue-800')) }}">
                                    {{ $rev->status }}
                                </span>
                                <div class="text-[10px] text-slate-400 mt-1">{{ $rev->tasks_count }} task</div>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('connect.revisions.show', $rev) }}" class="px-3 py-1.5 rounded-xl bg-[#144D29] text-white font-bold text-[11px] hover:bg-[#0f3b1f]">
                                    Tinjau
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-slate-400">Belum ada laporan di inbox.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100">{{ $revisions->links() }}</div>
    </div>

    <!-- Create Modal -->
    <div x-show="showCreateModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.away="showCreateModal = false" class="bg-white rounded-3xl max-w-xl w-full p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-black text-slate-900">Catat Laporan / Revisi Baru</h3>
                <button type="button" @click="showCreateModal = false" class="text-slate-400 hover:text-slate-600">✕</button>
            </div>
            <form action="{{ route('connect.revisions.store') }}" method="POST" class="space-y-3.5">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="text-[11px] font-bold text-slate-500 uppercase">Jenis Layanan</label>
                        <select name="type" required class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                            @foreach(\App\Models\ConnectRevision::TYPES as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-[11px] font-bold text-slate-500 uppercase">Workspace / Project</label>
                        <select name="workspace_id" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                            <option value="">-- Pilih / Manual --</option>
                            @foreach($workspaces as $ws)
                                <option value="{{ $ws->id }}">{{ $ws->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="text-[11px] font-bold text-slate-500 uppercase">Nama Pelapor</label>
                        <input type="text" name="sender_name" required class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                    </div>
                    <div>
                        <label class="text-[11px] font-bold text-slate-500 uppercase">No. WhatsApp Pelapor</label>
                        <input type="text" name="sender_phone" placeholder="628xxxxxxxxxx" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="text-[11px] font-bold text-slate-500 uppercase">Bagian Pekerjaan / Topik</label>
                        <input type="text" name="work_section" placeholder="Contoh: Dashboard Monitoring" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                    </div>
                    <div>
                        <label class="text-[11px] font-bold text-slate-500 uppercase">Prioritas</label>
                        <select name="priority" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                            @foreach(\App\Models\ConnectRevision::PRIORITIES as $p)
                                <option value="{{ $p }}" @selected($p === 'Medium')>{{ $p }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="text-[11px] font-bold text-slate-500 uppercase">Deadline (Opsional)</label>
                        <input type="date" name="deadline" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                    </div>
                    <div>
                        <label class="text-[11px] font-bold text-slate-500 uppercase">Jadwal Konsultasi (Jika Konsultasi)</label>
                        <input type="text" name="consultation_schedule" placeholder="28 Des 2026, 14:00 WIB" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                    </div>
                </div>
                <div>
                    <label class="text-[11px] font-bold text-slate-500 uppercase">Deskripsi Detail</label>
                    <textarea name="description" rows="4" required class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-medium"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showCreateModal = false" class="px-4 py-2 rounded-xl bg-slate-100 text-xs font-bold text-slate-600">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#144D29] text-white text-xs font-bold cursor-pointer">Simpan Laporan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
