@extends('connect.layouts.app')

@section('title', 'Workspaces & Projects — YOIN Connect')
@section('page_title', 'Projects & Communication Workspaces')
@section('page_subtitle', 'Mode Hybrid: hubungkan dengan project aktif YOIN atau buat workspace komunikasi independen.')

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
    <!-- Create Workspace Form -->
    <div class="xl:col-span-4">
        <div class="bg-white border border-slate-200/70 rounded-3xl p-6 shadow-xs" x-data="{ sourceType: 'yoin_project' }">
            <h2 class="text-sm font-black text-slate-900 mb-1">Buat Workspace Komunikasi</h2>
            <p class="text-[11px] text-slate-400 mb-5">Data komunikasi tetap terpisah dari Project Management utama YOIN.</p>

            <form action="{{ route('connect.workspaces.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="text-[11px] font-bold text-slate-500 uppercase">Sumber Workspace</label>
                    <select name="source_type" x-model="sourceType" class="mt-1 w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                        <option value="yoin_project">Pilih Project Aktif YOIN</option>
                        <option value="independent">Workspace Independen (Manual)</option>
                    </select>
                </div>

                <div x-show="sourceType === 'yoin_project'">
                    <label class="text-[11px] font-bold text-slate-500 uppercase">Project Aktif YOIN</label>
                    <select name="external_project_id" class="mt-1 w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                        <option value="">-- Pilih Project --</option>
                        @foreach($activeProjects as $project)
                            <option value="{{ $project->id }}">{{ $project->name }} ({{ $project->client_name ?: 'Internal' }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="text-[11px] font-bold text-slate-500 uppercase">Nama Workspace (Opsional jika pilih project)</label>
                    <input type="text" name="name" placeholder="Contoh: AGRONEX Communication" class="mt-1 w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                </div>

                <div>
                    <label class="text-[11px] font-bold text-slate-500 uppercase">WhatsApp Penerima Notifikasi Utama</label>
                    <input type="text" name="notify_whatsapp" placeholder="628xxxxxxxxxx" class="mt-1 w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                </div>

                <div>
                    <label class="text-[11px] font-bold text-slate-500 uppercase">Email Penerima Notifikasi Utama</label>
                    <input type="email" name="notify_email" placeholder="admin@yoin.id" class="mt-1 w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                </div>

                <div>
                    <label class="text-[11px] font-bold text-slate-500 uppercase">Penerima Tambahan (1 baris: Nama, No WA, Email)</label>
                    <textarea name="recipients_raw" rows="3" placeholder="Tri Febriansah, 6285862319524, tri@yoin.id" class="mt-1 w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl font-medium"></textarea>
                </div>

                <div>
                    <label class="text-[11px] font-bold text-slate-500 uppercase">Deskripsi</label>
                    <textarea name="description" rows="2" class="mt-1 w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl font-medium"></textarea>
                </div>

                <button type="submit" class="w-full py-2.5 rounded-xl bg-[#144D29] hover:bg-[#0f3b1f] text-white text-xs font-bold transition-colors cursor-pointer">
                    Simpan Workspace
                </button>
            </form>
        </div>
    </div>

    <!-- Workspace List -->
    <div class="xl:col-span-8 space-y-4">
        @forelse($workspaces as $ws)
            <div class="bg-white border border-slate-200/70 rounded-3xl p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 class="text-sm font-black text-slate-900">{{ $ws->name }}</h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $ws->source_type === 'yoin_project' ? 'bg-emerald-50 text-[#144D29]' : 'bg-slate-100 text-slate-600' }}">
                            {{ $ws->source_type === 'yoin_project' ? 'YOIN Project' : 'Independen' }}
                        </span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $ws->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                            {{ ucfirst($ws->status) }}
                        </span>
                    </div>
                    @if($ws->description)
                        <p class="text-xs text-slate-500">{{ $ws->description }}</p>
                    @endif
                    <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-400 pt-1">
                        <span>WA Notif: <strong class="text-slate-600">{{ $ws->notify_whatsapp ?: 'Default Sistem' }}</strong></span>
                        <span>Email: <strong class="text-slate-600">{{ $ws->notify_email ?: 'Default Sistem' }}</strong></span>
                        <span>{{ $ws->revisions_count }} Laporan · {{ $ws->tasks_count }} Task · {{ $ws->contacts_count }} Kontak</span>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ route('connect.revisions.index', ['workspace_id' => $ws->id]) }}" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700">
                        Buka Inbox
                    </a>
                    <form action="{{ route('connect.workspaces.destroy', $ws) }}" method="POST" onsubmit="return confirm('Hapus workspace ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-xs font-bold text-rose-600 cursor-pointer">Hapus</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="bg-white border border-dashed border-slate-200 rounded-3xl p-12 text-center text-xs text-slate-400">
                Belum ada workspace komunikasi. Buat workspace pertama di samping kiri.
            </div>
        @endforelse
    </div>
</div>
@endsection
