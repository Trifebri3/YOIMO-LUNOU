@extends('connect.layouts.app')

@section('title', 'Task Management — YOIN Connect')
@section('page_title', 'Task Management')
@section('page_subtitle', 'Kelola task tindak lanjut revisi & konsultasi dengan status terpisah dari Project Management utama.')

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
    <div class="xl:col-span-4">
        <div class="bg-white border border-slate-200/70 rounded-3xl p-6 shadow-xs">
            <h2 class="text-sm font-black text-slate-900 mb-4">Tambah Task Baru</h2>
            <form action="{{ route('connect.tasks.store') }}" method="POST" class="space-y-3.5">
                @csrf
                <div>
                    <label class="text-[11px] font-bold text-slate-500 uppercase">Judul Task</label>
                    <input type="text" name="title" required placeholder="Perbaiki filter tanggal grafik sensor" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                </div>
                <div>
                    <label class="text-[11px] font-bold text-slate-500 uppercase">Terkait Laporan / Revisi (Opsional)</label>
                    <select name="revision_id" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                        <option value="">-- Tidak terhubung --</option>
                        @foreach($revisions as $rev)
                            <option value="{{ $rev->id }}">{{ $rev->ticket_code }} — {{ Str::limit($rev->work_section ?: $rev->description, 40) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-[11px] font-bold text-slate-500 uppercase">Workspace</label>
                    <select name="workspace_id" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                        <option value="">-- Umum --</option>
                        @foreach($workspaces as $ws)
                            <option value="{{ $ws->id }}">{{ $ws->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-[11px] font-bold text-slate-500 uppercase">PIC (Akun YOIN)</label>
                        <select name="assigned_to" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                            <option value="">-- Manual --</option>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-[11px] font-bold text-slate-500 uppercase">Nama PIC Manual</label>
                        <input type="text" name="assignee_name" placeholder="Nama PIC" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-[11px] font-bold text-slate-500 uppercase">Prioritas</label>
                        <select name="priority" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                            @foreach(\App\Models\ConnectRevision::PRIORITIES as $p)
                                <option value="{{ $p }}" @selected($p === 'Medium')>{{ $p }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-[11px] font-bold text-slate-500 uppercase">Deadline</label>
                        <input type="date" name="deadline" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                    </div>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-[#144D29] text-white text-xs font-bold cursor-pointer">Simpan Task</button>
            </form>
        </div>
    </div>

    <div class="xl:col-span-8">
        <div class="bg-white border border-slate-200/70 rounded-3xl shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex flex-wrap gap-2">
                <a href="{{ route('connect.tasks.index') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold {{ !request('status') ? 'bg-[#144D29] text-white' : 'bg-slate-100 text-slate-600' }}">Semua</a>
                @foreach(\App\Models\ConnectTask::STATUSES as $st)
                    <a href="{{ route('connect.tasks.index', ['status' => $st]) }}" class="px-3 py-1.5 rounded-xl text-xs font-bold {{ request('status') === $st ? 'bg-[#144D29] text-white' : 'bg-slate-100 text-slate-600' }}">{{ $st }}</a>
                @endforeach
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($tasks as $task)
                    <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-xs font-bold text-slate-900">{{ $task->title }}</span>
                                @if($task->revision)
                                    <a href="{{ route('connect.revisions.show', $task->revision) }}" class="text-[10px] font-mono font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-[#144D29]">{{ $task->revision->ticket_code }}</a>
                                @endif
                            </div>
                            <div class="text-[11px] text-slate-400">
                                PIC: <strong class="text-slate-600">{{ $task->assignee_name ?: '-' }}</strong> ·
                                Prioritas: {{ $task->priority }} ·
                                Deadline: {{ $task->deadline ? $task->deadline->format('d M Y') : '-' }}
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <form action="{{ route('connect.tasks.update-status', $task) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <select name="status" onchange="this.form.submit()" class="px-2.5 py-1.5 text-xs font-bold rounded-xl border border-slate-200 bg-slate-50">
                                    @foreach(\App\Models\ConnectTask::STATUSES as $st)
                                        <option value="{{ $st }}" @selected($task->status === $st)>{{ $st }}</option>
                                    @endforeach
                                </select>
                            </form>
                            <form action="{{ route('connect.tasks.destroy', $task) }}" method="POST" onsubmit="return confirm('Hapus task ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-rose-50 text-rose-600 text-xs font-bold cursor-pointer">Hapus</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="p-10 text-center text-xs text-slate-400">Belum ada task di YOIN Connect.</div>
                @endforelse
            </div>
            <div class="p-4 border-t border-slate-100">{{ $tasks->links() }}</div>
        </div>
    </div>
</div>
@endsection
