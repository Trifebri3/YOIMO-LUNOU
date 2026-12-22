@extends('connect.layouts.app')

@section('title', 'Overview — YOIN Connect')
@section('page_title', 'Overview YOIN Connect')
@section('page_subtitle', 'Ringkasan laporan masuk, konsultasi, revisi tertunda, dan aktivitas komunikasi tim.')

@section('content')
<div class="space-y-8">
    <!-- KPI Cards -->
    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4">
        <div class="bg-white border border-slate-200/70 rounded-2xl p-4 shadow-xs">
            <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Laporan</div>
            <div class="text-2xl font-black text-slate-900 mt-1">{{ $stats['total_revisions'] }}</div>
            <div class="text-[10px] text-slate-400 mt-1">Semua kanal</div>
        </div>
        <div class="bg-amber-50/70 border border-amber-200/70 rounded-2xl p-4 shadow-xs">
            <div class="text-[11px] font-bold text-amber-700 uppercase tracking-wider">Belum Ditinjau</div>
            <div class="text-2xl font-black text-amber-900 mt-1">{{ $stats['pending_review'] }}</div>
            <div class="text-[10px] text-amber-700/80 mt-1">Pending Review</div>
        </div>
        <div class="bg-white border border-slate-200/70 rounded-2xl p-4 shadow-xs">
            <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Sedang Berjalan</div>
            <div class="text-2xl font-black text-blue-700 mt-1">{{ $stats['in_progress'] }}</div>
            <div class="text-[10px] text-slate-400 mt-1">Active tasks: {{ $stats['active_tasks'] }}</div>
        </div>
        <div class="bg-emerald-50/70 border border-emerald-200/70 rounded-2xl p-4 shadow-xs">
            <div class="text-[11px] font-bold text-[#144D29] uppercase tracking-wider">Selesai</div>
            <div class="text-2xl font-black text-[#144D29] mt-1">{{ $stats['completed'] }}</div>
            <div class="text-[10px] text-emerald-700/80 mt-1">Completed</div>
        </div>
        <div class="bg-rose-50/70 border border-rose-200/70 rounded-2xl p-4 shadow-xs">
            <div class="text-[11px] font-bold text-rose-700 uppercase tracking-wider">Lewat Deadline</div>
            <div class="text-2xl font-black text-rose-800 mt-1">{{ $stats['overdue'] }}</div>
            <div class="text-[10px] text-rose-600/80 mt-1">Perlu prioritas</div>
        </div>
        <div class="bg-indigo-50/70 border border-indigo-200/70 rounded-2xl p-4 shadow-xs">
            <div class="text-[11px] font-bold text-indigo-700 uppercase tracking-wider">Konsultasi</div>
            <div class="text-2xl font-black text-indigo-900 mt-1">{{ $stats['consultations'] }}</div>
            <div class="text-[10px] text-indigo-600/80 mt-1">Agenda aktif</div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <!-- Recent Inbox -->
        <div class="xl:col-span-8 bg-white border border-slate-200/70 rounded-3xl p-6 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-sm font-black text-slate-900">Revision & DigiService Inbox Terbaru</h2>
                    <p class="text-[11px] text-slate-400">Laporan terbaru dari WhatsApp Bot (/digiservice) maupun Dashboard.</p>
                </div>
                <a href="{{ route('connect.revisions.index') }}" class="px-3 py-1.5 rounded-xl bg-[#144D29] text-white text-xs font-bold hover:bg-[#0f3b1f] transition-colors">
                    Lihat Semua
                </a>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($recentRevisions as $rev)
                    <a href="{{ route('connect.revisions.show', $rev) }}" class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 hover:bg-slate-50/80 px-2 rounded-xl transition-colors">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-[11px] font-mono font-bold text-[#144D29]">{{ $rev->ticket_code }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">{{ $rev->type_label }}</span>
                                <span class="text-xs font-bold text-slate-800 truncate">{{ $rev->workspace?->name ?: $rev->project_name }}</span>
                            </div>
                            <p class="text-xs text-slate-500 truncate mt-1">
                                <span class="font-semibold text-slate-700">{{ $rev->sender_name }}</span> — {{ $rev->work_section ? $rev->work_section.': ' : '' }}{{ Str::limit($rev->description, 90) }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold {{ $rev->status === 'Completed' ? 'bg-emerald-100 text-emerald-800' : ($rev->status === 'Pending Review' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800') }}">
                                {{ $rev->status }}
                            </span>
                            <span class="text-[10px] text-slate-400">{{ $rev->created_at->diffForHumans() }}</span>
                        </div>
                    </a>
                @empty
                    <div class="py-10 text-center text-xs text-slate-400">
                        Belum ada laporan masuk. Coba kirim <span class="font-mono font-bold text-[#144D29]">/digiservice</span> lewat WhatsApp atau buat laporan baru.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Right Column: Active Workspaces & Activity Logs -->
        <div class="xl:col-span-4 space-y-6">
            <div class="bg-white border border-slate-200/70 rounded-3xl p-6 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-black text-slate-900">Workspace Aktif</h2>
                    <a href="{{ route('connect.workspaces.index') }}" class="text-xs font-bold text-[#144D29] hover:underline">Kelola</a>
                </div>
                <div class="space-y-2.5">
                    @forelse($workspaces as $ws)
                        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100 flex items-center justify-between">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-800 truncate">{{ $ws->name }}</div>
                                <div class="text-[10px] text-slate-400">{{ $ws->source_type === 'yoin_project' ? 'Terhubung Project YOIN' : 'Independen' }}</div>
                            </div>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-white border border-slate-200 text-slate-600">
                                {{ $ws->revisions_count }} laporan
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada workspace komunikasi.</p>
                    @endforelse
                </div>
            </div>

            <div class="bg-white border border-slate-200/70 rounded-3xl p-6 shadow-xs">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-black text-slate-900">Aktivitas Terbaru</h2>
                    <a href="{{ route('connect.activity-logs.index') }}" class="text-xs font-bold text-[#144D29] hover:underline">Semua</a>
                </div>
                <div class="space-y-3">
                    @forelse($recentLogs as $log)
                        <div class="text-xs border-l-2 border-[#144D29]/40 pl-3">
                            <div class="font-semibold text-slate-700">{{ $log->description }}</div>
                            <div class="text-[10px] text-slate-400 mt-0.5">{{ $log->actor_name }} · {{ $log->created_at->diffForHumans() }}</div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada catatan aktivitas.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
