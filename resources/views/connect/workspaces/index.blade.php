@extends('connect.layouts.app')

@section('title', 'Workspaces & Projects — YOIN Connect')
@section('page_title', 'Projects & Communication Workspaces')
@section('page_subtitle', 'Pilih project aktif YOIN dengan pencarian cepat, atau buat workspace komunikasi independen.')

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
    <!-- Left: Super Simple Searchable Workspace Creator -->
    <div class="xl:col-span-5">
        <div class="bg-white border border-slate-200/80 rounded-2xl p-5 sm:p-6 shadow-2xs"
             x-data="{
                sourceType: 'yoin_project',
                search: '',
                selectedCompanyId: '',
                selectedId: '',
                selectedName: '',
                workspaceName: '',
                showOptional: false,
                recipients: [],
                projects: @js($projectsForPicker),
                get filteredProjects() {
                    const q = this.search.trim().toLowerCase();
                    return this.projects.filter(p => {
                        const matchCompany = !this.selectedCompanyId || String(p.company_id) === String(this.selectedCompanyId);
                        const matchSearch = !q ||
                            p.name.toLowerCase().includes(q) ||
                            p.client.toLowerCase().includes(q) ||
                            p.company.toLowerCase().includes(q);
                        return matchCompany && matchSearch;
                    });
                },
                pickProject(p) {
                    this.selectedId = p.id;
                    this.selectedName = p.name;
                    this.workspaceName = p.name;
                },
                addRecipient() {
                    this.recipients.push({ name: '', phone: '', email: '' });
                },
                removeRecipient(idx) {
                    this.recipients.splice(idx, 1);
                }
             }">
            <h2 class="text-sm font-bold text-slate-900">Tambah Workspace Komunikasi</h2>
            <p class="text-xs text-slate-400 mt-0.5 mb-4">Cukup cari & klik project, lalu simpan.</p>

            <form action="{{ route('connect.workspaces.store') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="source_type" :value="sourceType">
                <input type="hidden" name="external_project_id" :value="selectedId">

                <!-- Clean Segmented Toggle -->
                <div class="grid grid-cols-2 bg-slate-100 p-1 rounded-xl text-xs font-semibold">
                    <button type="button" @click="sourceType = 'yoin_project'"
                            :class="sourceType === 'yoin_project' ? 'bg-white text-[#144D29] shadow-2xs' : 'text-slate-500'"
                            class="py-2 rounded-lg transition-all cursor-pointer">
                        Dari Project YOIN
                    </button>
                    <button type="button" @click="sourceType = 'independent'; selectedId = ''; selectedName = '';"
                            :class="sourceType === 'independent' ? 'bg-white text-[#144D29] shadow-2xs' : 'text-slate-500'"
                            class="py-2 rounded-lg transition-all cursor-pointer">
                        Buat Manual
                    </button>
                </div>

                <!-- Searchable Project Picker with Unit/Company Filter -->
                <div x-show="sourceType === 'yoin_project'" class="space-y-2.5">
                    @if($companies->count() > 1)
                        <select x-model="selectedCompanyId"
                                class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold text-slate-700 focus:bg-white focus:border-[#144D29]">
                            <option value="">Semua Unit / Perusahaan ({{ $companies->count() }})</option>
                            @foreach($companies as $comp)
                                <option value="{{ $comp->id }}">{{ $comp->company_name }}</option>
                            @endforeach
                        </select>
                    @endif

                    <div class="relative">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input type="text" x-model="search" placeholder="Ketik nama project atau klien..."
                               class="w-full pl-9 pr-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-[#144D29] focus:ring-1 focus:ring-[#144D29]">
                    </div>

                    <!-- Selected Project Pill -->
                    <div x-show="selectedId" x-cloak class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-xs">
                        <div class="min-w-0">
                            <span class="text-[10px] font-bold text-[#144D29] uppercase block">Project Terpilih</span>
                            <span class="font-semibold text-slate-800 truncate block" x-text="selectedName"></span>
                        </div>
                        <button type="button" @click="selectedId = ''; selectedName = ''; workspaceName = '';" class="text-slate-400 hover:text-rose-600 text-xs font-bold px-1.5 cursor-pointer">✕</button>
                    </div>

                    <!-- Instant Filtered Project List -->
                    <div class="flex items-center justify-between text-[11px] text-slate-400 px-1">
                        <span>Menampilkan <strong class="text-slate-600" x-text="filteredProjects.length"></strong> dari <strong class="text-slate-600" x-text="projects.length"></strong> project</span>
                    </div>
                    <div class="max-h-72 overflow-y-auto border border-slate-200/80 rounded-xl divide-y divide-slate-100 bg-white">
                        <template x-for="p in filteredProjects" :key="p.id">
                            <button type="button" @click="pickProject(p)"
                                    :class="String(selectedId) === String(p.id) ? 'bg-emerald-50/80' : 'hover:bg-slate-50'"
                                    class="w-full text-left px-3.5 py-2.5 transition-colors flex items-start justify-between gap-2 cursor-pointer">
                                <div class="min-w-0">
                                    <div class="text-xs font-semibold text-slate-800 leading-snug" x-text="p.name"></div>
                                    <div class="text-[11px] text-slate-400 mt-0.5 truncate" x-text="p.client"></div>
                                </div>
                                <div class="flex flex-col items-end gap-1 shrink-0">
                                    <span x-show="p.linked" class="px-1.5 py-0.5 rounded bg-emerald-100 text-[#144D29] text-[10px] font-bold">Terhubung</span>
                                    <span x-show="!p.linked" class="text-[10px] font-medium text-slate-400" x-text="p.status"></span>
                                </div>
                            </button>
                        </template>
                        <div x-show="filteredProjects.length === 0" class="p-4 text-center text-xs text-slate-400">
                            Project tidak ditemukan. Coba kata kunci lain atau pilih <strong>Buat Manual</strong>.
                        </div>
                    </div>
                </div>

                <!-- Workspace Name -->
                <div>
                    <label class="text-xs font-semibold text-slate-600">Nama Workspace</label>
                    <input type="text" name="name" x-model="workspaceName" placeholder="Otomatis terisi saat pilih project"
                           class="mt-1 w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white font-medium">
                </div>

                <!-- Primary Notification Targets -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-semibold text-slate-600">WhatsApp Notifikasi</label>
                        <input type="text" name="notify_whatsapp" placeholder="628xxxxxxxxxx"
                               class="mt-1 w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white font-mono">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-600">Email Notifikasi</label>
                        <input type="email" name="notify_email" placeholder="admin@yoin.id"
                               class="mt-1 w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white">
                    </div>
                </div>

                <!-- Optional Settings (Collapsed by Default to Keep Form Super Clean!) -->
                <div class="pt-1">
                    <button type="button" @click="showOptional = !showOptional"
                            class="text-xs font-semibold text-slate-500 hover:text-[#144D29] flex items-center gap-1 cursor-pointer">
                        <span x-text="showOptional ? '− Sembunyikan opsi tambahan' : '+ Penerima tambahan & deskripsi (opsional)'"></span>
                    </button>

                    <div x-show="showOptional" x-cloak class="mt-3 space-y-3 pt-3 border-t border-slate-100">
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-semibold text-slate-600">Penerima Notifikasi Tambahan</label>
                                <button type="button" @click="addRecipient()" class="text-[11px] font-bold text-[#144D29] hover:underline cursor-pointer">+ Tambah Orang</button>
                            </div>
                            <div class="space-y-2">
                                <template x-for="(rec, idx) in recipients" :key="idx">
                                    <div class="grid grid-cols-12 gap-1.5 items-center">
                                        <input type="text" :name="`recipients[${idx}][name]`" x-model="rec.name" placeholder="Nama" class="col-span-4 px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg">
                                        <input type="text" :name="`recipients[${idx}][phone]`" x-model="rec.phone" placeholder="628xxx" class="col-span-4 px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg font-mono">
                                        <input type="email" :name="`recipients[${idx}][email]`" x-model="rec.email" placeholder="Email" class="col-span-3 px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg">
                                        <button type="button" @click="removeRecipient(idx)" class="col-span-1 text-slate-400 hover:text-rose-600 text-xs font-bold cursor-pointer">✕</button>
                                    </div>
                                </template>
                                <p x-show="recipients.length === 0" class="text-[11px] text-slate-400">Klik <strong>+ Tambah Orang</strong> jika ingin menambahkan PIC tambahan.</p>
                            </div>
                        </div>

                        <div>
                            <label class="text-xs font-semibold text-slate-600">Catatan / Deskripsi</label>
                            <textarea name="description" rows="2" placeholder="Catatan singkat workspace..." class="mt-1 w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl"></textarea>
                        </div>
                    </div>
                </div>

                <button type="submit" class="w-full py-2.5 rounded-full bg-[#144D29] hover:bg-[#0f3b1f] text-white text-xs font-bold transition-colors cursor-pointer">
                    Simpan Workspace
                </button>
            </form>
        </div>
    </div>

    <!-- Right: Workspace List -->
    <div class="xl:col-span-7 space-y-3">
        <div class="flex items-center justify-between px-1">
            <h2 class="text-sm font-bold text-slate-800">Workspace Aktif ({{ $workspaces->count() }})</h2>
        </div>

        @forelse($workspaces as $ws)
            <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:border-slate-300 transition-colors">
                <div class="space-y-1 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 class="text-sm font-bold text-slate-900">{{ $ws->name }}</h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $ws->source_type === 'yoin_project' ? 'bg-emerald-50 text-[#144D29]' : 'bg-slate-100 text-slate-600' }}">
                            {{ $ws->source_type === 'yoin_project' ? 'YOIN Project' : 'Manual' }}
                        </span>
                    </div>
                    @if($ws->description)
                        <p class="text-xs text-slate-500">{{ $ws->description }}</p>
                    @endif
                    <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-400 pt-0.5">
                        <span>WA: <strong class="text-slate-600">{{ $ws->notify_whatsapp ?: 'Default' }}</strong></span>
                        <span>Email: <strong class="text-slate-600">{{ $ws->notify_email ?: 'Default' }}</strong></span>
                        <span>{{ $ws->revisions_count }} Laporan · {{ $ws->tasks_count }} Task</span>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ route('connect.revisions.index', ['workspace_id' => $ws->id]) }}" class="px-3.5 py-1.5 rounded-full bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700">
                        Buka Inbox
                    </a>
                    <form action="{{ route('connect.workspaces.destroy', $ws) }}" method="POST" onsubmit="return confirm('Hapus workspace ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-3 py-1.5 rounded-full text-xs font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer">Hapus</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="bg-white border border-dashed border-slate-200 rounded-2xl p-12 text-center text-xs text-slate-400">
                Belum ada workspace. Cari & klik project di sebelah kiri untuk menghubungkannya.
            </div>
        @endforelse
    </div>
</div>
@endsection
