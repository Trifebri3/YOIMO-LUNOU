@extends('connect.layouts.app')

@section('title', 'Activity Logs — YOIN Connect')
@section('page_title', 'Activity & Audit Logs')
@section('page_subtitle', 'Rekam jejak seluruh aktivitas operasional, perubahan status, dan interaksi bot.')

@section('content')
<div class="bg-white border border-slate-200/70 rounded-3xl shadow-xs overflow-hidden">
    <div class="divide-y divide-slate-100">
        @forelse($logs as $log)
            <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-slate-100 text-slate-600">{{ $log->action }}</span>
                        <span class="text-xs font-bold text-slate-800">{{ $log->description }}</span>
                    </div>
                    <div class="text-[11px] text-slate-400 mt-1">
                        Oleh: <strong class="text-slate-600">{{ $log->actor_name }}</strong>
                        @if($log->workspace) · Workspace: {{ $log->workspace->name }} @endif
                    </div>
                </div>
                <div class="text-[11px] text-slate-400 whitespace-nowrap">{{ $log->created_at->format('d M Y H:i:s') }}</div>
            </div>
        @empty
            <div class="p-10 text-center text-xs text-slate-400">Belum ada catatan aktivitas.</div>
        @endforelse
    </div>
    <div class="p-4 border-t border-slate-100">{{ $logs->links() }}</div>
</div>
@endsection
