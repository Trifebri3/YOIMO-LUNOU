@extends('management.layouts.app')

@section('title', 'Daftar Project')

@section('content')
<div class="space-y-6 font-sans">

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-2xl text-xs font-semibold flex items-center justify-between">
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Header & Action Button -->
    <div class="bg-white border border-slate-100 rounded-3xl p-6 shadow-sm flex flex-col md:flex-row items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-black text-slate-900 tracking-tight">Project Management Hub</h1>
            <p class="text-xs text-slate-400 mt-1">Pantau timeline, scope, milestone, deliverables, dan utilisasi budget tim.</p>
        </div>
        <a href="{{ route('management.projects.create') }}" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-sm transition-all flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
            </svg>
            Buat Project Baru
        </a>
    </div>

    <!-- LUNOU Local AI Command Center -->
    <div class="bg-gradient-to-br from-indigo-50/60 to-purple-50/60 border border-indigo-100 rounded-3xl p-6 shadow-sm space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-indigo-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-indigo-600"></span>
                </span>
                <h3 class="text-xs font-black uppercase text-indigo-900 tracking-wider">LUNOU Local AI Command Center</h3>
            </div>
            <span class="text-[10px] text-slate-400 font-bold bg-white/60 px-2 py-0.5 border border-indigo-100/50 rounded-lg">PROMPT ENGINE v1.0</span>
        </div>

        <form method="POST" action="{{ route('management.ai-generate') }}" class="space-y-3">
            @csrf
            <div class="flex flex-col sm:flex-row gap-2">
                <input type="text" name="prompt" required 
                       placeholder="Contoh: Buat project Mobile App Splicing, client PT Berkah, budget 50000000. tugas: Slicing Figma, Setup API, testing. assign: developer@company.com" 
                       class="flex-1 px-4 py-3 bg-white border border-slate-200 rounded-2xl text-xs font-medium placeholder-slate-400 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all shadow-xs">
                
                <button type="submit" class="px-5 py-3 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black rounded-2xl shadow-md transition-all shrink-0">
                    Eksekusi AI Command
                </button>
            </div>
            <p class="text-[10px] text-slate-500 font-semibold leading-relaxed">
                * Tulis instruksi dalam satu baris. Parameter yang dapat dibaca otomatis: <strong class="text-indigo-900">project</strong> (Nama), <strong class="text-indigo-900">client</strong> (Klien), <strong class="text-indigo-900">budget</strong> (Anggaran), <strong class="text-indigo-900">tasks / tugas</strong> (Pemisah Koma), dan <strong class="text-indigo-900">assign / PIC</strong> (Alamat Email).
            </p>
        </form>
    </div>

    <!-- CSV Import/Export Panel -->
    <div class="bg-white border border-slate-100 rounded-3xl p-5 shadow-sm flex flex-col md:flex-row items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span>
            <span class="text-xs font-bold text-slate-700">Integrasi Spreadsheet (CSV)</span>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('management.projects.template') }}" class="px-3.5 py-2 bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5" title="Download Template CSV">
                <span>Template CSV</span>
            </a>
            <a href="{{ route('management.projects.export') }}" class="px-3.5 py-2 bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5">
                <span>Eksport Project</span>
            </a>
            <form method="POST" action="{{ route('management.projects.import') }}" enctype="multipart/form-data" class="flex items-center gap-2 border-l border-slate-100 pl-3">
                @csrf
                <input type="file" name="csv_file" accept=".csv" required class="text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-[11px] file:font-semibold file:bg-indigo-50 file:text-indigo-700">
                <button type="submit" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition-all">
                    Import
                </button>
            </form>
        </div>
    </div>

    <!-- Project List Filter Tabs -->
    <div class="flex flex-wrap items-center gap-2 pb-1">
        <a href="{{ route('management.projects.index', ['filter' => 'active']) }}" 
           class="px-4 py-2 text-xs font-black rounded-xl transition-all flex items-center gap-2 {{ $filter === 'active' ? 'bg-indigo-600 text-white shadow-sm ring-2 ring-indigo-600/20' : 'bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-bold' }}">
            <span class="w-2 h-2 rounded-full {{ $filter === 'active' ? 'bg-emerald-400' : 'bg-emerald-500' }}"></span>
            <span>Masih Berjalan ({{ $activeCount }})</span>
        </a>

        <a href="{{ route('management.projects.index', ['filter' => 'uat']) }}" 
           class="px-4 py-2 text-xs font-black rounded-xl transition-all flex items-center gap-2 {{ $filter === 'uat' ? 'bg-purple-600 text-white shadow-sm ring-2 ring-purple-600/20' : 'bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-bold' }}">
            <span class="w-2 h-2 rounded-full {{ $filter === 'uat' ? 'bg-purple-300' : 'bg-purple-500' }}"></span>
            <span>Arsip UAT ({{ $uatCount }})</span>
        </a>

        <a href="{{ route('management.projects.index', ['filter' => 'completed']) }}" 
           class="px-4 py-2 text-xs font-black rounded-xl transition-all flex items-center gap-2 {{ $filter === 'completed' ? 'bg-emerald-600 text-white shadow-sm ring-2 ring-emerald-600/20' : 'bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-bold' }}">
            <span class="w-2 h-2 rounded-full {{ $filter === 'completed' ? 'bg-emerald-200' : 'bg-emerald-500' }}"></span>
            <span>Arsip Selesai ({{ $completedCount }})</span>
        </a>

        <a href="{{ route('management.projects.index', ['filter' => 'all']) }}" 
           class="px-4 py-2 text-xs font-black rounded-xl transition-all flex items-center gap-2 {{ $filter === 'all' ? 'bg-slate-900 text-white shadow-sm ring-2 ring-slate-900/20' : 'bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-bold' }}">
            <span>Semua Proyek ({{ $allCount }})</span>
        </a>
    </div>

    <!-- Table Card -->
    <div class="bg-white border border-slate-100 rounded-3xl overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/60 border-b border-slate-100 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                        <th class="py-4 px-6">Nama Project & Client</th>
                        <th class="py-4 px-6">Tahap Timeline</th>
                        <th class="py-4 px-6">Progress %</th>
                        <th class="py-4 px-6">Prioritas</th>
                        <th class="py-4 px-6">Status</th>
                        <th class="py-4 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs text-slate-600">
                    @forelse($projects as $p)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="py-4 px-6">
                                <div class="font-bold text-slate-900">{{ $p->name }}</div>
                                <div class="text-[11px] text-indigo-600 font-medium">{{ $p->client_name ?? 'Internal Project' }}</div>
                                <div class="text-[10px] text-slate-400">{{ $p->category }}</div>
                            </td>

                            <td class="py-4 px-6">
                                <span class="px-2.5 py-1 bg-slate-100 border border-slate-200 text-slate-700 rounded-lg text-[10px] font-bold uppercase">
                                    {{ $p->current_stage }}
                                </span>
                            </td>

                            <td class="py-4 px-6">
                                <div class="flex items-center gap-2">
                                    <div class="w-24 bg-slate-100 rounded-full h-2">
                                        <div class="bg-indigo-600 h-2 rounded-full" style="width: {{ $p->progress_percentage }}%"></div>
                                    </div>
                                    <span class="font-bold text-[11px] text-slate-800">{{ $p->progress_percentage }}%</span>
                                </div>
                            </td>

                            <td class="py-4 px-6">
                                @php
                                    $prioBadge = match($p->priority) {
                                        'Urgent' => 'bg-rose-50 text-rose-700 border-rose-200',
                                        'High'   => 'bg-amber-50 text-amber-700 border-amber-200',
                                        'Medium' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                        default  => 'bg-slate-100 text-slate-600 border-slate-200',
                                    };
                                @endphp
                                <span class="px-2.5 py-1 border rounded-lg text-[10px] font-bold uppercase {{ $prioBadge }}">
                                    {{ $p->priority }}
                                </span>
                            </td>

                            <td class="py-4 px-6">
                                @if($p->status === 'Completed')
                                    <span class="px-2.5 py-1 bg-slate-900 text-white rounded-lg text-[10px] font-black uppercase flex items-center gap-1 w-max">
                                        🏁 Selesai
                                    </span>
                                @elseif($p->status === 'UAT')
                                    <span class="px-2.5 py-1 bg-purple-100 text-purple-800 border border-purple-200 rounded-lg text-[10px] font-black uppercase flex items-center gap-1 w-max">
                                        🧪 Arsip UAT
                                    </span>
                                @elseif($p->status === 'Active')
                                    <span class="px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg text-[10px] font-black uppercase flex items-center gap-1 w-max">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                        Berjalan
                                    </span>
                                @elseif($p->status === 'Planning')
                                    <span class="px-2.5 py-1 bg-sky-50 text-sky-700 border border-sky-200 rounded-lg text-[10px] font-black uppercase flex items-center gap-1 w-max">
                                        📋 Planning
                                    </span>
                                @elseif($p->status === 'On Hold')
                                    <span class="px-2.5 py-1 bg-amber-50 text-amber-700 border border-amber-200 rounded-lg text-[10px] font-black uppercase flex items-center gap-1 w-max">
                                        ⏸️ On Hold
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 bg-slate-100 text-slate-700 border border-slate-200 rounded-lg text-[10px] font-black uppercase w-max">
                                        {{ $p->status }}
                                    </span>
                                @endif
                            </td>

                            <td class="py-4 px-6 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <!-- Detail Project -->
                                    <a href="{{ route('management.projects.show', $p->id) }}" class="p-2 text-slate-500 hover:text-indigo-600 hover:bg-indigo-50 rounded-xl transition-all" title="Detail Project">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                    </a>

                                    <!-- Edit Project -->
                                    <a href="{{ route('management.projects.edit', $p->id) }}" class="p-2 text-slate-500 hover:text-emerald-600 hover:bg-emerald-50 rounded-xl transition-all" title="Edit Project">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                    </a>

                                    <!-- Share LinkedIn -->
                                    @php
                                        $rowShareUrl = route('client.portal.show', $p->share_token);
                                        $rowCleanTitle = addslashes($p->name);
                                        $rowClientName = addslashes($p->client_name ?? 'Klien & Publik');
                                        $rowCoverImg = $p->project_cover ? asset('storage/' . $p->project_cover) : asset('images/yoimo-achievement-og.png');
                                        $rowCaption = "🚀 Perkembangan Proyek di Yoimo Workspace: \"{$rowCleanTitle}\"\n\n"
                                            ."Senang sekali dapat membagikan kemajuan proyek kami!\n\n"
                                            ."📌 Rincian & Capaian Proyek:\n"
                                            ."• Proyek: {$rowCleanTitle}\n"
                                            ."• Kategori: ".addslashes($p->category)."\n"
                                            ."• Mitra / Klien: {$rowClientName}\n"
                                            ."• Tahapan: {$p->current_stage}\n"
                                            ."• Progres: {$p->progress_percentage}%\n"
                                            ."• Status: {$p->status}\n\n"
                                            ."Pantau linimasa roadmap dan transparansi proyek ini di:\n"
                                            ."{$rowShareUrl}\n\n"
                                            ."#YoimoWorkspace #ProjectManagement #Innovation #Productivity #Portfolio";
                                    @endphp
                                    <button type="button" 
                                            onclick="openLinkedInShareModal('Proyek: {{ $rowCleanTitle }}', 'Klien: {{ $rowClientName }} • Progres: {{ $p->progress_percentage }}%', '{{ $rowShareUrl }}', `{{ $rowCaption }}`, '{{ $rowCoverImg }}')"
                                            class="p-2 text-slate-500 hover:text-[#0a66c2] hover:bg-blue-50 rounded-xl transition-all cursor-pointer" 
                                            title="Bagikan ke LinkedIn">
                                        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.32 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.79M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"/></svg>
                                    </button>

                                    <!-- Quick Status Actions -->
                                    @if($p->status === 'Active' || $p->status === 'Planning')
                                        <!-- Tombol Pindah ke Arsip UAT -->
                                        <form method="POST" action="{{ route('management.projects.update-status', $p->id) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="UAT">
                                            <button type="submit" class="p-2 text-slate-500 hover:text-purple-600 hover:bg-purple-50 rounded-xl transition-all" title="Pindahkan ke Arsip UAT">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"></path>
                                                </svg>
                                            </button>
                                        </form>

                                        <!-- Tombol Selesaikan & Arsip -->
                                        <form method="POST" action="{{ route('management.projects.update-status', $p->id) }}" onsubmit="return confirm('Selesaikan proyek ini (100% Selesai) dan masukkan ke Arsip Selesai?')">
                                            @csrf
                                            <input type="hidden" name="status" value="Completed">
                                            <button type="submit" class="p-2 text-slate-500 hover:text-emerald-600 hover:bg-emerald-50 rounded-xl transition-all" title="Selesaikan Proyek (Arsip Selesai)">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                </svg>
                                            </button>
                                        </form>
                                    @elseif($p->status === 'UAT')
                                        <!-- Dari UAT ke Masih Berjalan -->
                                        <form method="POST" action="{{ route('management.projects.update-status', $p->id) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="Active">
                                            <button type="submit" class="p-2 text-purple-600 hover:text-emerald-600 hover:bg-emerald-50 rounded-xl transition-all" title="Kembalikan ke Masih Berjalan">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                                </svg>
                                            </button>
                                        </form>
                                        <!-- Dari UAT ke Selesai -->
                                        <form method="POST" action="{{ route('management.projects.update-status', $p->id) }}" onsubmit="return confirm('Selesaikan proyek ini dan pindahkan ke Arsip Selesai?')">
                                            @csrf
                                            <input type="hidden" name="status" value="Completed">
                                            <button type="submit" class="p-2 text-slate-500 hover:text-emerald-600 hover:bg-emerald-50 rounded-xl transition-all" title="Selesaikan Proyek (Arsip Selesai)">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                </svg>
                                            </button>
                                        </form>
                                    @elseif($p->status === 'Completed')
                                        <!-- Dari Selesai ke Masih Berjalan -->
                                        <form method="POST" action="{{ route('management.projects.update-status', $p->id) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="Active">
                                            <button type="submit" class="p-2 text-slate-500 hover:text-emerald-600 hover:bg-emerald-50 rounded-xl transition-all" title="Buka Kembali ke Masih Berjalan">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                                </svg>
                                            </button>
                                        </form>
                                    @endif

                                    <!-- Hapus Project -->
                                    <form method="POST" action="{{ route('management.projects.destroy', $p->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus project ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-2 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition-all" title="Hapus Project">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">Belum ada project yang dibuat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100">
            {{ $projects->links() }}
        </div>
    </div>

</div>
@endsection