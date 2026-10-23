@php
    $activeFindings = $activeSession->findings ?? [];
    $activeTodos = $activeSession->todos ?? [];
    $activeActionPlans = $activeSession->action_plans ?? [];
    $activeApprovals = $activeSession->approval_requests ?? [];
    $activeClientTasks = $activeSession->client_tasks ?? [];
    $activeNotes = $activeSession->client_notes ?? [];

    $totalTodos = count($activeTodos);
    $completedTodos = collect($activeTodos)->where('status', 'completed')->count();
    $inProgressTodos = collect($activeTodos)->where('status', 'in_progress')->count();
@endphp

<!-- Collaboration & Action Hub Section (Outside Chat) -->
<section id="session-hub-section" class="bg-white border border-slate-200/80 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">
    
    <!-- Top Bar: Header, Metadata, and Dropdown Switcher -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-6 border-b border-slate-100">
        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black bg-indigo-50 border border-indigo-100 text-indigo-700 uppercase tracking-wider">
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-600 animate-pulse"></span>
                    Sesi Aktivitas & Kolaborasi
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">
                    {{ $activeSession->activity_type ?? 'Aktivitas Kerja' }}
                </span>
                @if($activeSession->status === 'completed')
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-100">
                        ✓ Selesai
                    </span>
                @elseif($activeSession->status === 'archived')
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500 border border-slate-200">
                        📦 Diarsipkan
                    </span>
                @else
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-100">
                        • Sesi Aktif
                    </span>
                @endif
                <span class="text-xs text-slate-400 font-medium">
                    {{ \Carbon\Carbon::parse($activeSession->session_date)->translatedFormat('d F Y') }}
                </span>
            </div>
            
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">
                    {{ $activeSession->session_title }}
                </h2>
                <!-- Session Actions (Edit & Delete Sesi) -->
                <div class="flex items-center gap-1.5">
                    <button type="button" onclick="document.getElementById('modal-edit-session').classList.remove('hidden')" title="Edit Sesi Ini"
                            class="p-1.5 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                    </button>
                    @if(count($activitySessions) > 1)
                        <form action="{{ route('client.portal.sessions.delete', ['token' => $project->share_token, 'session' => $activeSession->id]) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus seluruh sesi aktivitas ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" title="Hapus Sesi Ini" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            @if($activeSession->summary)
                <p class="text-xs text-slate-500 font-medium leading-relaxed max-w-3xl">
                    {{ $activeSession->summary }}
                </p>
            @endif
        </div>

        <!-- Session Selector & Actions -->
        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <!-- Dropdown Pemilih Sesi -->
            <div class="relative min-w-[260px] sm:min-w-[300px]">
                <label for="session-select-dropdown" class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">
                    Ganti Sesi Aktivitas:
                </label>
                <div class="relative">
                    <select id="session-select-dropdown" 
                            onchange="window.location.href = this.value"
                            class="w-full appearance-none bg-slate-50 hover:bg-slate-100/80 border border-slate-200 rounded-2xl px-4 py-2.5 pr-10 text-xs font-bold text-slate-800 transition-all focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 cursor-pointer shadow-2xs">
                        @foreach($activitySessions as $s)
                            <option value="{{ route('client.portal.show', ['token' => $project->share_token, 'session_id' => $s->id]) }}" {{ $activeSession->id === $s->id ? 'selected' : '' }}>
                                {{ $s->session_title }} ({{ \Carbon\Carbon::parse($s->session_date)->format('d/m/Y') }})
                            </option>
                        @endforeach
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    </div>
                </div>
            </div>

            <!-- Tombol Tambah Sesi Baru -->
            <div class="self-end">
                <button type="button" onclick="document.getElementById('modal-create-session').classList.remove('hidden')"
                        class="px-3.5 py-2.5 bg-indigo-650 hover:bg-indigo-755 text-white rounded-2xl text-xs font-bold transition-all flex items-center gap-1.5 shadow-sm hover:shadow cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    <span>Sesi Baru</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Main Content Grid (12 Columns) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        
        <!-- Left Column: Temuan Dokumen, To-Do Kendala, Rencana Tindak Lanjut (7 Columns) -->
        <div class="lg:col-span-7 space-y-6">

            <!-- 1. Temuan Uji Coba & Dokumen Pendukung (CRUD) -->
            <div class="bg-slate-50/70 border border-slate-200/70 rounded-2xl p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <div class="p-2 bg-amber-100 text-amber-800 rounded-xl">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-slate-900 uppercase tracking-wider">Temuan & Dokumen Sesi</h3>
                            <span class="text-[10px] text-slate-400 font-semibold block">Catatan kendala pengujian dan berkas referensi</span>
                        </div>
                    </div>
                    <button type="button" onclick="toggleElement('form-add-finding')" class="text-xs font-bold text-indigo-650 hover:text-indigo-800 flex items-center gap-1 cursor-pointer">
                        + Tambah Temuan
                    </button>
                </div>

                <!-- Form Tambah Temuan -->
                <div id="form-add-finding" class="hidden bg-white border border-slate-200 rounded-xl p-4 space-y-3 shadow-2xs">
                    <h4 class="text-xs font-bold text-slate-800">Catat Temuan / Dokumen Baru</h4>
                    <form action="{{ route('client.portal.sessions.findings.store', ['token' => $project->share_token, 'session' => $activeSession->id]) }}" method="POST" class="space-y-3">
                        @csrf
                        <div>
                            <input type="text" name="title" required placeholder="Judul temuan (mis: Galat perhitungan pajak / delay transaksi)" class="w-full text-xs border border-slate-200 rounded-xl px-3 py-2 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <div>
                                <select name="severity" required class="w-full text-xs border border-slate-200 rounded-xl px-3 py-2 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                                    <option value="sedang">Tingkat: Sedang</option>
                                    <option value="rendah">Tingkat: Rendah</option>
                                    <option value="tinggi">Tingkat: Tinggi</option>
                                    <option value="kritis">Tingkat: Kritis</option>
                                </select>
                            </div>
                            <div>
                                <input type="text" name="document_name" placeholder="Nama Dokumen (opsional)" class="w-full text-xs border border-slate-200 rounded-xl px-3 py-2 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                            </div>
                        </div>
                        <div>
                            <input type="url" name="document_link" placeholder="Tautan Dokumen / Google Docs / Drive (opsional)" class="w-full text-xs border border-slate-200 rounded-xl px-3 py-2 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <textarea name="note" rows="2" placeholder="Catatan detail temuan..." class="w-full text-xs border border-slate-200 rounded-xl px-3 py-2 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none"></textarea>
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" onclick="toggleElement('form-add-finding')" class="px-3 py-1.5 text-xs text-slate-500 font-bold hover:text-slate-700 cursor-pointer">Batal</button>
                            <button type="submit" class="px-4 py-1.5 bg-indigo-650 hover:bg-indigo-755 text-white rounded-xl text-xs font-bold cursor-pointer">Simpan Temuan</button>
                        </div>
                    </form>
                </div>

                <!-- Daftar Temuan (dengan tombol Edit & Hapus) -->
                @if(empty($activeFindings))
                    <div class="p-4 bg-white border border-dashed border-slate-200 rounded-xl text-center">
                        <p class="text-xs text-slate-400 font-medium">Belum ada temuan atau dokumen yang dicatat pada sesi ini.</p>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach($activeFindings as $f)
                            <div class="bg-white border border-slate-200/80 rounded-xl p-3.5 space-y-2 hover:border-slate-300 transition-colors shadow-2xs">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="space-y-1 flex-1">
                                        <div class="flex items-center gap-2">
                                            @php
                                                $sev = $f['severity'] ?? 'sedang';
                                                $sevClass = match($sev) {
                                                    'kritis' => 'bg-rose-50 text-rose-700 border-rose-200',
                                                    'tinggi' => 'bg-orange-50 text-orange-700 border-orange-200',
                                                    'sedang' => 'bg-amber-50 text-amber-700 border-amber-200',
                                                    default => 'bg-slate-100 text-slate-700 border-slate-200',
                                                };
                                            @endphp
                                            <span class="px-2 py-0.5 rounded-md text-[9px] font-black uppercase tracking-wider border {{ $sevClass }}">
                                                {{ $sev }}
                                            </span>
                                            <h4 class="text-xs font-bold text-slate-800 leading-snug">{{ $f['title'] }}</h4>
                                        </div>
                                        @if(!empty($f['note']))
                                            <p class="text-[11px] text-slate-500 font-medium leading-relaxed pl-1">{{ $f['note'] }}</p>
                                        @endif
                                    </div>

                                    <!-- Action Buttons (Link, Edit, Delete) -->
                                    <div class="shrink-0 flex items-center gap-1.5">
                                        @if(!empty($f['document_link']))
                                            <a href="{{ $f['document_link'] }}" target="_blank" rel="noopener noreferrer" 
                                               class="px-2.5 py-1 bg-slate-50 hover:bg-indigo-50 border border-slate-200 hover:border-indigo-200 text-indigo-650 rounded-lg text-[10px] font-bold transition-all flex items-center gap-1 shadow-2xs">
                                                <span>{{ $f['document_name'] ?? 'Dokumen' }}</span>
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                            </a>
                                        @endif
                                        <button type="button" onclick="toggleElement('edit-finding-{{ $f['id'] }}')" title="Edit Temuan"
                                                class="p-1 text-slate-400 hover:text-indigo-600 hover:bg-slate-50 rounded-md transition-colors cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                        </button>
                                        <form action="{{ route('client.portal.sessions.findings.delete', ['token' => $project->share_token, 'session' => $activeSession->id, 'findingId' => $f['id']]) }}" method="POST" onsubmit="return confirm('Hapus temuan ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus Temuan" class="p-1 text-slate-400 hover:text-rose-600 hover:bg-slate-50 rounded-md transition-colors cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                <!-- Inline Edit Form Temuan -->
                                <div id="edit-finding-{{ $f['id'] }}" class="hidden pt-3 border-t border-slate-100 mt-2">
                                    <form action="{{ route('client.portal.sessions.findings.update', ['token' => $project->share_token, 'session' => $activeSession->id, 'findingId' => $f['id']]) }}" method="POST" class="space-y-2">
                                        @csrf
                                        @method('PUT')
                                        <div>
                                            <input type="text" name="title" value="{{ $f['title'] }}" required class="w-full text-xs border border-slate-200 rounded-lg px-2.5 py-1.5 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                            <select name="severity" required class="w-full text-xs border border-slate-200 rounded-lg px-2.5 py-1.5 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                                                <option value="rendah" {{ ($f['severity'] ?? '') === 'rendah' ? 'selected' : '' }}>Tingkat: Rendah</option>
                                                <option value="sedang" {{ ($f['severity'] ?? '') === 'sedang' ? 'selected' : '' }}>Tingkat: Sedang</option>
                                                <option value="tinggi" {{ ($f['severity'] ?? '') === 'tinggi' ? 'selected' : '' }}>Tingkat: Tinggi</option>
                                                <option value="kritis" {{ ($f['severity'] ?? '') === 'kritis' ? 'selected' : '' }}>Tingkat: Kritis</option>
                                            </select>
                                            <input type="text" name="document_name" value="{{ $f['document_name'] ?? '' }}" placeholder="Nama Dokumen" class="w-full text-xs border border-slate-200 rounded-lg px-2.5 py-1.5 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                                        </div>
                                        <div>
                                            <input type="url" name="document_link" value="{{ $f['document_link'] ?? '' }}" placeholder="URL Dokumen" class="w-full text-xs border border-slate-200 rounded-lg px-2.5 py-1.5 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                                        </div>
                                        <div>
                                            <textarea name="note" rows="2" class="w-full text-xs border border-slate-200 rounded-lg px-2.5 py-1.5 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">{{ $f['note'] ?? '' }}</textarea>
                                        </div>
                                        <div class="flex justify-end gap-2">
                                            <button type="button" onclick="toggleElement('edit-finding-{{ $f['id'] }}')" class="px-2.5 py-1 text-xs text-slate-400 font-bold cursor-pointer">Batal</button>
                                            <button type="submit" class="px-3 py-1 bg-indigo-650 text-white rounded-lg text-xs font-bold cursor-pointer">Simpan Perubahan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- 2. To-Do List Kendala (CRUD) -->
            <div class="bg-slate-50/70 border border-slate-200/70 rounded-2xl p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <div class="p-2 bg-emerald-100 text-emerald-800 rounded-xl">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-slate-900 uppercase tracking-wider">To-Do List Kendala & Perbaikan</h3>
                            <span class="text-[10px] text-slate-400 font-semibold block">
                                {{ $completedTodos }} dari {{ $totalTodos }} kendala selesai ({{ $inProgressTodos }} sedang dikerjakan)
                            </span>
                        </div>
                    </div>
                    <button type="button" onclick="toggleElement('form-add-todo')" class="text-xs font-bold text-indigo-650 hover:text-indigo-800 flex items-center gap-1 cursor-pointer">
                        + Tambah To-Do
                    </button>
                </div>

                <!-- Form Tambah To-Do -->
                <div id="form-add-todo" class="hidden bg-white border border-slate-200 rounded-xl p-4 space-y-3 shadow-2xs">
                    <h4 class="text-xs font-bold text-slate-800">Tambah Kendala / To-Do Baru</h4>
                    <form action="{{ route('client.portal.sessions.todos.store', ['token' => $project->share_token, 'session' => $activeSession->id]) }}" method="POST" class="space-y-3">
                        @csrf
                        <div class="flex flex-col sm:flex-row gap-2">
                            <input type="text" name="task" required placeholder="Contoh: Kendala A: Penyesuaian cetak struk kasir bluetooth" class="flex-1 text-xs border border-slate-200 rounded-xl px-3 py-2 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                            <select name="status" class="text-xs border border-slate-200 rounded-xl px-3 py-2 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                                <option value="pending">Menunggu</option>
                                <option value="in_progress">Sedang Dikerjakan</option>
                                <option value="completed">Selesai</option>
                            </select>
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" onclick="toggleElement('form-add-todo')" class="px-3 py-1.5 text-xs text-slate-500 font-bold hover:text-slate-700 cursor-pointer">Batal</button>
                            <button type="submit" class="px-4 py-1.5 bg-indigo-650 hover:bg-indigo-755 text-white rounded-xl text-xs font-bold cursor-pointer">Tambahkan</button>
                        </div>
                    </form>
                </div>

                <!-- List Kendala (dengan Edit & Hapus) -->
                @if(empty($activeTodos))
                    <div class="p-4 bg-white border border-dashed border-slate-200 rounded-xl text-center">
                        <p class="text-xs text-slate-400 font-medium">Belum ada to-do kendala pada sesi ini.</p>
                    </div>
                @else
                    <div class="space-y-2.5">
                        @foreach($activeTodos as $todo)
                            @php
                                $isDone = ($todo['status'] ?? 'pending') === 'completed';
                                $isInProgress = ($todo['status'] ?? 'pending') === 'in_progress';
                            @endphp
                            <div class="bg-white border {{ $isDone ? 'border-emerald-200/80 bg-emerald-50/20' : ($isInProgress ? 'border-indigo-200/80 bg-indigo-50/15' : 'border-slate-200/80') }} rounded-xl p-3 space-y-2 transition-all hover:shadow-2xs">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3 min-w-0 flex-1">
                                        <form action="{{ route('client.portal.sessions.todos.toggle', ['token' => $project->share_token, 'session' => $activeSession->id, 'todoId' => $todo['id']]) }}" method="POST">
                                            @csrf
                                            <button type="submit" title="Klik untuk beralih status" class="w-6 h-6 rounded-lg border flex items-center justify-center transition-all cursor-pointer {{ $isDone ? 'bg-emerald-500 border-emerald-600 text-white' : ($isInProgress ? 'bg-indigo-100 border-indigo-300 text-indigo-700' : 'border-slate-300 hover:border-slate-400 text-transparent') }}">
                                                @if($isDone)
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                                @elseif($isInProgress)
                                                    <span class="w-2 h-2 rounded-full bg-indigo-600 animate-ping"></span>
                                                @endif
                                            </button>
                                        </form>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-xs font-bold {{ $isDone ? 'text-slate-400 line-through' : 'text-slate-800' }} truncate">
                                                {{ $todo['task'] }}
                                            </p>
                                            @if($isDone && !empty($todo['completed_at']))
                                                <span class="text-[9px] text-emerald-600 font-semibold block">
                                                    ✓ Selesai: {{ $todo['completed_at'] }} {{ !empty($todo['completed_by']) ? '('.$todo['completed_by'].')' : '' }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <!-- Status Pill & Action Buttons -->
                                    <div class="shrink-0 flex items-center gap-1.5">
                                        <form action="{{ route('client.portal.sessions.todos.toggle', ['token' => $project->share_token, 'session' => $activeSession->id, 'todoId' => $todo['id']]) }}" method="POST">
                                            @csrf
                                            @if($isDone)
                                                <input type="hidden" name="status" value="in_progress">
                                                <button type="submit" class="px-2 py-0.5 rounded-md text-[9px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200 hover:bg-emerald-200 transition-colors cursor-pointer">
                                                    ✓ Selesai
                                                </button>
                                            @elseif($isInProgress)
                                                <input type="hidden" name="status" value="completed">
                                                <button type="submit" class="px-2 py-0.5 rounded-md text-[9px] font-bold bg-indigo-100 text-indigo-800 border border-indigo-200 hover:bg-emerald-100 hover:text-emerald-800 transition-colors cursor-pointer">
                                                    ⚡ Dikerjakan
                                                </button>
                                            @else
                                                <input type="hidden" name="status" value="in_progress">
                                                <button type="submit" class="px-2 py-0.5 rounded-md text-[9px] font-bold bg-slate-100 text-slate-600 border border-slate-200 hover:bg-indigo-100 hover:text-indigo-800 transition-colors cursor-pointer">
                                                    Menunggu
                                                </button>
                                            @endif
                                        </form>

                                        <!-- Edit To-Do -->
                                        <button type="button" onclick="toggleElement('edit-todo-{{ $todo['id'] }}')" title="Edit To-Do"
                                                class="p-1 text-slate-400 hover:text-indigo-600 hover:bg-slate-50 rounded-md transition-colors cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                        </button>

                                        <!-- Hapus To-Do -->
                                        <form action="{{ route('client.portal.sessions.todos.delete', ['token' => $project->share_token, 'session' => $activeSession->id, 'todoId' => $todo['id']]) }}" method="POST" onsubmit="return confirm('Hapus to-do kendala ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus To-Do" class="p-1 text-slate-400 hover:text-rose-600 hover:bg-slate-50 rounded-md transition-colors cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                <!-- Inline Edit Form To-Do -->
                                <div id="edit-todo-{{ $todo['id'] }}" class="hidden pt-2 border-t border-slate-100">
                                    <form action="{{ route('client.portal.sessions.todos.update', ['token' => $project->share_token, 'session' => $activeSession->id, 'todoId' => $todo['id']]) }}" method="POST" class="space-y-2">
                                        @csrf
                                        @method('PUT')
                                        <div class="flex flex-col sm:flex-row gap-2">
                                            <input type="text" name="task" value="{{ $todo['task'] }}" required class="flex-1 text-xs border border-slate-200 rounded-lg px-2.5 py-1.5 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                                            <select name="status" class="text-xs border border-slate-200 rounded-lg px-2.5 py-1.5 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                                                <option value="pending" {{ ($todo['status'] ?? '') === 'pending' ? 'selected' : '' }}>Menunggu</option>
                                                <option value="in_progress" {{ ($todo['status'] ?? '') === 'in_progress' ? 'selected' : '' }}>Sedang Dikerjakan</option>
                                                <option value="completed" {{ ($todo['status'] ?? '') === 'completed' ? 'selected' : '' }}>Selesai</option>
                                            </select>
                                        </div>
                                        <div class="flex justify-end gap-2">
                                            <button type="button" onclick="toggleElement('edit-todo-{{ $todo['id'] }}')" class="px-2.5 py-1 text-xs text-slate-400 font-bold cursor-pointer">Batal</button>
                                            <button type="submit" class="px-3 py-1 bg-indigo-650 text-white rounded-lg text-xs font-bold cursor-pointer">Simpan Perubahan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- 3. Rencana Tindak Lanjut (CRUD) -->
            <div class="bg-slate-50/70 border border-slate-200/70 rounded-2xl p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <div class="p-2 bg-indigo-100 text-indigo-800 rounded-xl">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-slate-900 uppercase tracking-wider">Rencana Tindak Lanjut (Plan Tahapan)</h3>
                            <span class="text-[10px] text-slate-400 font-semibold block">Alur langkah kerja terstruktur dari kendala hingga implementasi</span>
                        </div>
                    </div>
                    <button type="button" onclick="toggleElement('form-add-plan')" class="text-xs font-bold text-indigo-650 hover:text-indigo-800 flex items-center gap-1 cursor-pointer">
                        + Tambah Tahap
                    </button>
                </div>

                <!-- Form Tambah Tahap Rencana -->
                <div id="form-add-plan" class="hidden bg-white border border-slate-200 rounded-xl p-4 space-y-3 shadow-2xs">
                    <h4 class="text-xs font-bold text-slate-800">Tambah Tahapan Rencana Tindak Lanjut</h4>
                    <form action="{{ route('client.portal.sessions.action-plans.store', ['token' => $project->share_token, 'session' => $activeSession->id]) }}" method="POST" class="space-y-3">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <div class="sm:col-span-1">
                                <input type="text" name="target_phase" placeholder="Misal: Tahap 1 / Segera" class="w-full text-xs border border-slate-200 rounded-xl px-3 py-2 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                            </div>
                            <div class="sm:col-span-2">
                                <input type="text" name="title" required placeholder="Judul Rencana (Misal: Rekomendasi Nasha Academy)" class="w-full text-xs border border-slate-200 rounded-xl px-3 py-2 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                            </div>
                        </div>
                        <div>
                            <textarea name="description" rows="2" placeholder="Deskripsi tindak lanjut dan target yang ingin dicapai..." class="w-full text-xs border border-slate-200 rounded-xl px-3 py-2 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none"></textarea>
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" onclick="toggleElement('form-add-plan')" class="px-3 py-1.5 text-xs text-slate-500 font-bold hover:text-slate-700 cursor-pointer">Batal</button>
                            <button type="submit" class="px-4 py-1.5 bg-indigo-650 hover:bg-indigo-755 text-white rounded-xl text-xs font-bold cursor-pointer">Simpan Tahapan</button>
                        </div>
                    </form>
                </div>

                <!-- Step Cards (dengan Edit & Hapus) -->
                @if(empty($activeActionPlans))
                    <div class="p-4 bg-white border border-dashed border-slate-200 rounded-xl text-center">
                        <p class="text-xs text-slate-400 font-medium">Belum ada rencana tindak lanjut yang disusun.</p>
                    </div>
                @else
                    <div class="space-y-3 relative before:absolute before:inset-0 before:left-3.5 before:w-0.5 before:bg-slate-200">
                        @foreach($activeActionPlans as $idx => $plan)
                            @php
                                $pStatus = $plan['status'] ?? 'planned';
                                $badgeColor = match($pStatus) {
                                    'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'in_progress' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                    default => 'bg-slate-100 text-slate-600 border-slate-200',
                                };
                            @endphp
                            <div class="relative flex items-start gap-3 pl-1">
                                <div class="w-7 h-7 rounded-full bg-white border-2 border-indigo-650 flex items-center justify-center font-black text-[10px] text-indigo-755 shadow-xs shrink-0 z-10">
                                    {{ $idx + 1 }}
                                </div>
                                <div class="flex-1 bg-white border border-slate-200/80 rounded-xl p-3.5 space-y-2 shadow-2xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase tracking-wider bg-slate-100 text-slate-700">
                                                {{ $plan['target_phase'] ?? ('Tahap ' . ($idx + 1)) }}
                                            </span>
                                            <h4 class="text-xs font-bold text-slate-900">{{ $plan['title'] }}</h4>
                                        </div>

                                        <div class="flex items-center gap-1.5">
                                            <form action="{{ route('client.portal.sessions.action-plans.update-status', ['token' => $project->share_token, 'session' => $activeSession->id, 'planId' => $plan['id']]) }}" method="POST">
                                                @csrf
                                                <select name="status" onchange="this.form.submit()" class="text-[10px] font-bold rounded-lg border px-2 py-1 cursor-pointer {{ $badgeColor }} focus:outline-none">
                                                    <option value="planned" {{ $pStatus === 'planned' ? 'selected' : '' }}>Direncanakan</option>
                                                    <option value="in_progress" {{ $pStatus === 'in_progress' ? 'selected' : '' }}>Sedang Berjalan</option>
                                                    <option value="completed" {{ $pStatus === 'completed' ? 'selected' : '' }}>✓ Selesai</option>
                                                </select>
                                            </form>
                                            <button type="button" onclick="toggleElement('edit-plan-{{ $plan['id'] }}')" title="Edit Tahapan"
                                                    class="p-1 text-slate-400 hover:text-indigo-600 hover:bg-slate-50 rounded-md transition-colors cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                            </button>
                                            <form action="{{ route('client.portal.sessions.action-plans.delete', ['token' => $project->share_token, 'session' => $activeSession->id, 'planId' => $plan['id']]) }}" method="POST" onsubmit="return confirm('Hapus tahapan rencana ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Hapus Tahapan" class="p-1 text-slate-400 hover:text-rose-600 hover:bg-slate-50 rounded-md transition-colors cursor-pointer">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    @if(!empty($plan['description']))
                                        <p class="text-[11px] text-slate-500 font-medium leading-relaxed">{{ $plan['description'] }}</p>
                                    @endif

                                    <!-- Inline Edit Form Tahapan -->
                                    <div id="edit-plan-{{ $plan['id'] }}" class="hidden pt-2 border-t border-slate-100">
                                        <form action="{{ route('client.portal.sessions.action-plans.update', ['token' => $project->share_token, 'session' => $activeSession->id, 'planId' => $plan['id']]) }}" method="POST" class="space-y-2">
                                            @csrf
                                            @method('PUT')
                                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                                <input type="text" name="target_phase" value="{{ $plan['target_phase'] ?? '' }}" placeholder="Tahap" class="text-xs border border-slate-200 rounded-lg px-2.5 py-1.5 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                                                <input type="text" name="title" value="{{ $plan['title'] }}" required placeholder="Judul" class="sm:col-span-2 text-xs border border-slate-200 rounded-lg px-2.5 py-1.5 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                                            </div>
                                            <textarea name="description" rows="2" class="w-full text-xs border border-slate-200 rounded-lg px-2.5 py-1.5 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">{{ $plan['description'] ?? '' }}</textarea>
                                            <div class="flex items-center justify-between gap-2">
                                                <select name="status" class="text-xs border border-slate-200 rounded-lg px-2.5 py-1.5 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                                                    <option value="planned" {{ ($plan['status'] ?? '') === 'planned' ? 'selected' : '' }}>Direncanakan</option>
                                                    <option value="in_progress" {{ ($plan['status'] ?? '') === 'in_progress' ? 'selected' : '' }}>Sedang Berjalan</option>
                                                    <option value="completed" {{ ($plan['status'] ?? '') === 'completed' ? 'selected' : '' }}>Selesai</option>
                                                </select>
                                                <div class="flex gap-2">
                                                    <button type="button" onclick="toggleElement('edit-plan-{{ $plan['id'] }}')" class="px-2.5 py-1 text-xs text-slate-400 font-bold cursor-pointer">Batal</button>
                                                    <button type="submit" class="px-3 py-1 bg-indigo-650 text-white rounded-lg text-xs font-bold cursor-pointer">Simpan Perubahan</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

        </div>

        <!-- Right Column: Persetujuan Klien (ACC), Tugas Khusus Klien, Catatan & Panduan Sesi (5 Columns) -->
        <div class="lg:col-span-5 space-y-6">

            <!-- 4. EMBED PERSETUJUAN KLIEN (ACC CUSTOMER - CRUD) -->
            <div class="bg-gradient-to-br from-amber-500/10 via-white to-emerald-500/10 border-2 border-indigo-200/80 rounded-3xl p-5 sm:p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between gap-2 border-b border-indigo-100/80 pb-3">
                    <div class="flex items-center gap-2">
                        <div class="p-2 bg-indigo-650 text-white rounded-xl shadow-xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-slate-900 uppercase tracking-wider">Persetujuan Klien (ACC)</h3>
                            <span class="text-[10px] text-slate-500 font-semibold block">Konfirmasi resmi sebelum pengerjaan rencana dimulai</span>
                        </div>
                    </div>
                    <button type="button" onclick="toggleElement('form-add-approval')" class="text-xs font-bold text-indigo-650 hover:text-indigo-800 cursor-pointer">
                        + Ajukan ACC
                    </button>
                </div>

                <!-- Form Buat Permintaan ACC -->
                <div id="form-add-approval" class="hidden bg-white border border-slate-200 rounded-2xl p-4 space-y-3 shadow-2xs">
                    <h4 class="text-xs font-bold text-slate-800">Buat Permintaan Persetujuan Baru</h4>
                    <form action="{{ route('client.portal.sessions.approvals.store', ['token' => $project->share_token, 'session' => $activeSession->id]) }}" method="POST" class="space-y-3">
                        @csrf
                        <div>
                            <input type="text" name="title" required placeholder="Judul ACC (Mis: Persetujuan Rekomendasi Nasha Academy)" class="w-full text-xs border border-slate-200 rounded-xl px-3 py-2 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <textarea name="description" rows="3" required placeholder="Jelaskan apa yang dimintakan persetujuan ke klien..." class="w-full text-xs border border-slate-200 rounded-xl px-3 py-2 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none"></textarea>
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" onclick="toggleElement('form-add-approval')" class="px-3 py-1.5 text-xs text-slate-500 font-bold hover:text-slate-700 cursor-pointer">Batal</button>
                            <button type="submit" class="px-4 py-1.5 bg-indigo-650 hover:bg-indigo-755 text-white rounded-xl text-xs font-bold cursor-pointer">Ajukan ke Klien</button>
                        </div>
                    </form>
                </div>

                <!-- Daftar Permintaan Approval (dengan Edit & Hapus) -->
                @if(empty($activeApprovals))
                    <div class="p-4 bg-white/80 border border-dashed border-slate-200 rounded-2xl text-center">
                        <p class="text-xs text-slate-400 font-medium">Belum ada permintaan persetujuan aktif pada sesi ini.</p>
                    </div>
                @else
                    <div class="space-y-4">
                        @foreach($activeApprovals as $appr)
                            @php
                                $apprStatus = $appr['status'] ?? 'pending';
                            @endphp

                            @if($apprStatus === 'approved')
                                <!-- Tampilan Jika Sudah di-ACC -->
                                <div class="bg-emerald-500/10 border-2 border-emerald-500/40 rounded-2xl p-4 space-y-2.5 relative">
                                    <div class="flex items-center justify-between">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 uppercase tracking-wider">
                                            ✓ RESMI DISETUJUI (ACC)
                                        </span>
                                        <div class="flex items-center gap-1">
                                            <span class="text-[10px] text-slate-500 font-bold mr-1">{{ $appr['responded_at'] }}</span>
                                            <button type="button" onclick="toggleElement('edit-appr-{{ $appr['id'] }}')" title="Edit Persetujuan" class="p-1 text-slate-400 hover:text-indigo-600 rounded cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                            </button>
                                            <form action="{{ route('client.portal.sessions.approvals.delete', ['token' => $project->share_token, 'session' => $activeSession->id, 'approvalId' => $appr['id']]) }}" method="POST" onsubmit="return confirm('Hapus persetujuan ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Hapus Persetujuan" class="p-1 text-slate-400 hover:text-rose-600 rounded cursor-pointer">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    <h4 class="text-xs font-bold text-slate-900">{{ $appr['title'] }}</h4>
                                    <p class="text-[11px] text-slate-600 font-medium leading-relaxed">{{ $appr['description'] }}</p>
                                    <div class="pt-2 border-t border-emerald-200/60 flex items-center justify-between text-[10px]">
                                        <span class="text-emerald-800 font-bold">Disetujui oleh: {{ $appr['responded_by'] }}</span>
                                        <span class="px-2 py-0.5 bg-emerald-600 text-white font-bold rounded-lg text-[9px]">Siap Dikerjakan</span>
                                    </div>
                                    @if(!empty($appr['client_feedback']))
                                        <div class="p-2.5 bg-white/90 border border-emerald-200 rounded-xl text-[11px] text-slate-700 italic">
                                            "{{ $appr['client_feedback'] }}"
                                        </div>
                                    @endif

                                    <!-- Edit Subform -->
                                    <div id="edit-appr-{{ $appr['id'] }}" class="hidden pt-2 border-t border-emerald-200">
                                        <form action="{{ route('client.portal.sessions.approvals.update', ['token' => $project->share_token, 'session' => $activeSession->id, 'approvalId' => $appr['id']]) }}" method="POST" class="space-y-2">
                                            @csrf
                                            @method('PUT')
                                            <input type="text" name="title" value="{{ $appr['title'] }}" required class="w-full text-xs border border-emerald-300 rounded-lg p-2 font-medium">
                                            <textarea name="description" rows="2" required class="w-full text-xs border border-emerald-300 rounded-lg p-2 font-medium">{{ $appr['description'] }}</textarea>
                                            <div class="flex items-center justify-between">
                                                <select name="status" class="text-xs border border-emerald-300 rounded-lg p-1.5 font-medium">
                                                    <option value="approved" selected>Status: Disetujui (ACC)</option>
                                                    <option value="pending">Reset: Menunggu Persetujuan</option>
                                                    <option value="revision">Status: Minta Revisi</option>
                                                </select>
                                                <div class="flex gap-2">
                                                    <button type="button" onclick="toggleElement('edit-appr-{{ $appr['id'] }}')" class="px-2 text-xs text-slate-400 font-bold cursor-pointer">Batal</button>
                                                    <button type="submit" class="px-3 py-1 bg-emerald-700 text-white rounded-lg text-xs font-bold cursor-pointer">Simpan</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            @elseif($apprStatus === 'revision')
                                <!-- Tampilan Jika Ada Revisi -->
                                <div class="bg-amber-500/10 border-2 border-amber-500/40 rounded-2xl p-4 space-y-2.5">
                                    <div class="flex items-center justify-between">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800 uppercase tracking-wider">
                                            ⚠ CATATAN PENYESUAIAN KLIEN
                                        </span>
                                        <div class="flex items-center gap-1">
                                            <span class="text-[10px] text-slate-500 font-bold mr-1">{{ $appr['responded_at'] }}</span>
                                            <button type="button" onclick="toggleElement('edit-appr-{{ $appr['id'] }}')" title="Edit Persetujuan" class="p-1 text-slate-400 hover:text-indigo-600 rounded cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                            </button>
                                            <form action="{{ route('client.portal.sessions.approvals.delete', ['token' => $project->share_token, 'session' => $activeSession->id, 'approvalId' => $appr['id']]) }}" method="POST" onsubmit="return confirm('Hapus persetujuan ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Hapus Persetujuan" class="p-1 text-slate-400 hover:text-rose-600 rounded cursor-pointer">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    <h4 class="text-xs font-bold text-slate-900">{{ $appr['title'] }}</h4>
                                    <p class="text-[11px] text-slate-600 font-medium leading-relaxed">{{ $appr['description'] }}</p>
                                    @if(!empty($appr['client_feedback']))
                                        <div class="p-2.5 bg-white/90 border border-amber-200 rounded-xl text-[11px] text-slate-700">
                                            <strong>Masukan Klien:</strong> {{ $appr['client_feedback'] }}
                                        </div>
                                    @endif

                                    <!-- Edit Subform -->
                                    <div id="edit-appr-{{ $appr['id'] }}" class="hidden pt-2 border-t border-amber-200">
                                        <form action="{{ route('client.portal.sessions.approvals.update', ['token' => $project->share_token, 'session' => $activeSession->id, 'approvalId' => $appr['id']]) }}" method="POST" class="space-y-2">
                                            @csrf
                                            @method('PUT')
                                            <input type="text" name="title" value="{{ $appr['title'] }}" required class="w-full text-xs border border-amber-300 rounded-lg p-2 font-medium">
                                            <textarea name="description" rows="2" required class="w-full text-xs border border-amber-300 rounded-lg p-2 font-medium">{{ $appr['description'] }}</textarea>
                                            <div class="flex items-center justify-between">
                                                <select name="status" class="text-xs border border-amber-300 rounded-lg p-1.5 font-medium">
                                                    <option value="revision" selected>Status: Minta Revisi</option>
                                                    <option value="pending">Reset: Menunggu Persetujuan</option>
                                                    <option value="approved">Status: Disetujui (ACC)</option>
                                                </select>
                                                <div class="flex gap-2">
                                                    <button type="button" onclick="toggleElement('edit-appr-{{ $appr['id'] }}')" class="px-2 text-xs text-slate-400 font-bold cursor-pointer">Batal</button>
                                                    <button type="submit" class="px-3 py-1 bg-amber-700 text-white rounded-lg text-xs font-bold cursor-pointer">Simpan</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            @else
                                <!-- Tampilan Menunggu Persetujuan Klien -->
                                <div class="bg-white border-2 border-indigo-200 rounded-2xl p-4 space-y-3 shadow-xs">
                                    <div class="flex items-center justify-between">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-50 text-amber-800 border border-amber-200 uppercase tracking-wider">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                            Menunggu Persetujuan Anda
                                        </span>
                                        <div class="flex items-center gap-1">
                                            <span class="text-[10px] text-slate-400 font-semibold mr-1">{{ $appr['requested_by'] }}</span>
                                            <button type="button" onclick="toggleElement('edit-appr-{{ $appr['id'] }}')" title="Edit Persetujuan" class="p-1 text-slate-400 hover:text-indigo-600 rounded cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                            </button>
                                            <form action="{{ route('client.portal.sessions.approvals.delete', ['token' => $project->share_token, 'session' => $activeSession->id, 'approvalId' => $appr['id']]) }}" method="POST" onsubmit="return confirm('Hapus persetujuan ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Hapus Persetujuan" class="p-1 text-slate-400 hover:text-rose-600 rounded cursor-pointer">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    <h4 class="text-xs font-bold text-slate-900 leading-snug">{{ $appr['title'] }}</h4>
                                    <p class="text-[11px] text-slate-600 font-medium leading-relaxed bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                                        {{ $appr['description'] }}
                                    </p>

                                    <!-- Edit Subform -->
                                    <div id="edit-appr-{{ $appr['id'] }}" class="hidden pt-2 border-t border-slate-200">
                                        <form action="{{ route('client.portal.sessions.approvals.update', ['token' => $project->share_token, 'session' => $activeSession->id, 'approvalId' => $appr['id']]) }}" method="POST" class="space-y-2">
                                            @csrf
                                            @method('PUT')
                                            <input type="text" name="title" value="{{ $appr['title'] }}" required class="w-full text-xs border border-slate-300 rounded-lg p-2 font-medium">
                                            <textarea name="description" rows="2" required class="w-full text-xs border border-slate-300 rounded-lg p-2 font-medium">{{ $appr['description'] }}</textarea>
                                            <div class="flex justify-end gap-2">
                                                <button type="button" onclick="toggleElement('edit-appr-{{ $appr['id'] }}')" class="px-2 text-xs text-slate-400 font-bold cursor-pointer">Batal</button>
                                                <button type="submit" class="px-3 py-1 bg-indigo-650 text-white rounded-lg text-xs font-bold cursor-pointer">Simpan Perubahan</button>
                                            </div>
                                        </form>
                                    </div>

                                    <!-- Tombol Aksi Klien (ACC & Revisi) -->
                                    <div class="pt-2 border-t border-slate-100 space-y-2">
                                        <form action="{{ route('client.portal.sessions.approvals.respond', ['token' => $project->share_token, 'session' => $activeSession->id, 'approvalId' => $appr['id']]) }}" method="POST" class="space-y-2">
                                            @csrf
                                            <input type="hidden" name="status" value="approved">
                                            <div class="flex gap-2">
                                                <input type="text" name="client_name" value="{{ Auth::check() ? Auth::user()->name : ($project->client_name ?? '') }}" placeholder="Nama Anda (opsional)" class="w-1/2 text-xs border border-slate-200 rounded-xl px-2.5 py-1.5 font-medium focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                                <input type="text" name="client_feedback" placeholder="Catatan persetujuan (opsional)" class="w-1/2 text-xs border border-slate-200 rounded-xl px-2.5 py-1.5 font-medium focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                            </div>
                                            <div class="flex gap-2">
                                                <button type="submit" class="flex-1 py-2 px-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-black transition-all flex items-center justify-center gap-1.5 shadow-sm hover:shadow cursor-pointer">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                                    <span>Setujui (ACC Sekarang)</span>
                                                </button>
                                                <button type="button" onclick="toggleElement('revision-form-{{ $appr['id'] }}')" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-all cursor-pointer">
                                                    Minta Revisi
                                                </button>
                                            </div>
                                        </form>

                                        <!-- Hidden Revision Subform -->
                                        <div id="revision-form-{{ $appr['id'] }}" class="hidden pt-2">
                                            <form action="{{ route('client.portal.sessions.approvals.respond', ['token' => $project->share_token, 'session' => $activeSession->id, 'approvalId' => $appr['id']]) }}" method="POST" class="space-y-2">
                                                @csrf
                                                <input type="hidden" name="status" value="revision">
                                                <textarea name="client_feedback" required rows="2" placeholder="Tuliskan alasan atau hal yang perlu disesuaikan sebelum di-ACC..." class="w-full text-xs border border-amber-200 rounded-xl p-2.5 focus:ring-1 focus:ring-amber-500 focus:outline-none font-medium"></textarea>
                                                <div class="flex justify-end gap-2">
                                                    <button type="button" onclick="toggleElement('revision-form-{{ $appr['id'] }}')" class="px-2.5 py-1 text-xs text-slate-400 font-bold cursor-pointer">Batal</button>
                                                    <button type="submit" class="px-3 py-1 bg-amber-600 text-white rounded-lg text-xs font-bold cursor-pointer">Kirim Penyesuaian</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- 5. TUGAS KHUSUS UNTUK KLIEN (CRUD) -->
            <div class="bg-slate-50/70 border border-slate-200/70 rounded-2xl p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <div class="p-2 bg-blue-100 text-blue-800 rounded-xl">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5M7.188 2.239l.777 2.897M5.136 7.965l-2.898-.777M13.95 4.05l-2.122 2.122m-5.657 5.656l-2.12 2.122"></path></svg>
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-slate-900 uppercase tracking-wider">Tugas Khusus Klien</h3>
                            <span class="text-[10px] text-slate-400 font-semibold block">Tindakan mandiri yang perlu diselesaikan pihak klien</span>
                        </div>
                    </div>
                    <button type="button" onclick="toggleElement('form-add-client-task')" class="text-xs font-bold text-indigo-650 hover:text-indigo-800 flex items-center gap-1 cursor-pointer">
                        + Beri Tugas
                    </button>
                </div>

                <!-- Form Berikan Tugas ke Klien -->
                <div id="form-add-client-task" class="hidden bg-white border border-slate-200 rounded-xl p-4 space-y-3 shadow-2xs">
                    <h4 class="text-xs font-bold text-slate-800">Tugaskan Sesuatu ke Klien</h4>
                    <form action="{{ route('client.portal.sessions.client-tasks.store', ['token' => $project->share_token, 'session' => $activeSession->id]) }}" method="POST" class="space-y-3">
                        @csrf
                        <div>
                            <input type="text" name="title" required placeholder="Judul tugas (Mis: Verifikasi Akun Merchant & QRIS)" class="w-full text-xs border border-slate-200 rounded-xl px-3 py-2 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <textarea name="instruction" rows="2" required placeholder="Panduan instruksi apa yang perlu klien buka atau lakukan..." class="w-full text-xs border border-slate-200 rounded-xl px-3 py-2 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none"></textarea>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <div>
                                <input type="url" name="action_link" placeholder="Tautan / URL (mis: https://dashboard...)" class="w-full text-xs border border-slate-200 rounded-xl px-3 py-2 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                            </div>
                            <div>
                                <input type="text" name="link_label" placeholder="Teks Tombol (mis: Buka Dashboard)" class="w-full text-xs border border-slate-200 rounded-xl px-3 py-2 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                            </div>
                        </div>
                        <div>
                            <input type="text" name="deadline" placeholder="Tenggat Waktu (mis: 26 Okt 2026)" class="w-full text-xs border border-slate-200 rounded-xl px-3 py-2 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" onclick="toggleElement('form-add-client-task')" class="px-3 py-1.5 text-xs text-slate-500 font-bold hover:text-slate-700 cursor-pointer">Batal</button>
                            <button type="submit" class="px-4 py-1.5 bg-indigo-650 hover:bg-indigo-755 text-white rounded-xl text-xs font-bold cursor-pointer">Kirim Tugas</button>
                        </div>
                    </form>
                </div>

                <!-- Daftar Tugas Klien (dengan Edit & Hapus) -->
                @if(empty($activeClientTasks))
                    <div class="p-4 bg-white border border-dashed border-slate-200 rounded-xl text-center">
                        <p class="text-xs text-slate-400 font-medium">Tidak ada tugas tertunda untuk klien saat ini.</p>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach($activeClientTasks as $ctask)
                            @php
                                $isTaskDone = ($ctask['status'] ?? 'pending') === 'completed';
                            @endphp
                            <div class="bg-white border {{ $isTaskDone ? 'border-emerald-200 bg-emerald-50/20' : 'border-slate-200/90' }} rounded-xl p-3.5 space-y-2.5 shadow-2xs">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="space-y-0.5 flex-1">
                                        <h4 class="text-xs font-bold {{ $isTaskDone ? 'text-slate-500 line-through' : 'text-slate-800' }}">
                                            {{ $ctask['title'] }}
                                        </h4>
                                        @if(!empty($ctask['deadline']))
                                            <span class="text-[10px] text-amber-700 font-bold block">
                                                ⏳ Tenggat: {{ $ctask['deadline'] }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-1.5 shrink-0">
                                        @if($isTaskDone)
                                            <span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded-md text-[9px] font-black uppercase">✓ Selesai</span>
                                        @else
                                            <span class="px-2 py-0.5 bg-amber-100 text-amber-800 rounded-md text-[9px] font-black uppercase">Perlu Tindakan</span>
                                        @endif

                                        <button type="button" onclick="toggleElement('edit-ctask-{{ $ctask['id'] }}')" title="Edit Tugas" class="p-1 text-slate-400 hover:text-indigo-600 rounded cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                        </button>
                                        <form action="{{ route('client.portal.sessions.client-tasks.delete', ['token' => $project->share_token, 'session' => $activeSession->id, 'taskId' => $ctask['id']]) }}" method="POST" onsubmit="return confirm('Hapus tugas ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus Tugas" class="p-1 text-slate-400 hover:text-rose-600 rounded cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                
                                <p class="text-[11px] text-slate-600 font-medium leading-relaxed">
                                    {{ $ctask['instruction'] }}
                                </p>

                                <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                                    @if(!empty($ctask['action_link']))
                                        <a href="{{ $ctask['action_link'] }}" target="_blank" rel="noopener noreferrer" 
                                           class="px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-700 rounded-xl text-xs font-bold flex items-center gap-1.5 transition-colors shadow-2xs">
                                            <span>{{ $ctask['link_label'] ?? 'Buka Tautan Tugas' }}</span>
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                        </a>
                                    @else
                                        <span></span>
                                    @endif

                                    @if(!$isTaskDone)
                                        <form action="{{ route('client.portal.sessions.client-tasks.complete', ['token' => $project->share_token, 'session' => $activeSession->id, 'taskId' => $ctask['id']]) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition-all shadow-2xs cursor-pointer">
                                                Tandai Selesai
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-[10px] text-slate-400 font-semibold">
                                            Diselesaikan: {{ $ctask['completed_at'] }}
                                        </span>
                                    @endif
                                </div>

                                <!-- Inline Edit Form Tugas Klien -->
                                <div id="edit-ctask-{{ $ctask['id'] }}" class="hidden pt-2 border-t border-slate-100">
                                    <form action="{{ route('client.portal.sessions.client-tasks.update', ['token' => $project->share_token, 'session' => $activeSession->id, 'taskId' => $ctask['id']]) }}" method="POST" class="space-y-2">
                                        @csrf
                                        @method('PUT')
                                        <input type="text" name="title" value="{{ $ctask['title'] }}" required class="w-full text-xs border border-slate-200 rounded-lg p-2 font-medium">
                                        <textarea name="instruction" rows="2" required class="w-full text-xs border border-slate-200 rounded-lg p-2 font-medium">{{ $ctask['instruction'] }}</textarea>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                            <input type="url" name="action_link" value="{{ $ctask['action_link'] ?? '' }}" placeholder="URL Tautan" class="text-xs border border-slate-200 rounded-lg p-2 font-medium">
                                            <input type="text" name="link_label" value="{{ $ctask['link_label'] ?? '' }}" placeholder="Label Tombol" class="text-xs border border-slate-200 rounded-lg p-2 font-medium">
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <input type="text" name="deadline" value="{{ $ctask['deadline'] ?? '' }}" placeholder="Tenggat Waktu" class="text-xs border border-slate-200 rounded-lg p-2 font-medium">
                                            <div class="flex gap-2">
                                                <button type="button" onclick="toggleElement('edit-ctask-{{ $ctask['id'] }}')" class="px-2.5 py-1 text-xs text-slate-400 font-bold cursor-pointer">Batal</button>
                                                <button type="submit" class="px-3 py-1 bg-indigo-650 text-white rounded-lg text-xs font-bold cursor-pointer">Simpan Perubahan</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- 6. CATATAN & PANDUAN LANGSUNG SESI (CRUD) -->
            <div class="bg-slate-50/70 border border-slate-200/70 rounded-2xl p-5 space-y-4">
                <div class="flex items-center gap-2">
                    <div class="p-2 bg-purple-100 text-purple-800 rounded-xl">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"></path></svg>
                    </div>
                    <div>
                        <h3 class="text-xs font-black text-slate-900 uppercase tracking-wider">Catatan & Panduan Langsung Sesi</h3>
                        <span class="text-[10px] text-slate-400 font-semibold block">Instruksi terfokus sesi ini (di luar obrolan chat umum)</span>
                    </div>
                </div>

                <!-- Stream Catatan Sesi (dengan Edit & Hapus) -->
                <div class="space-y-2.5 max-h-60 overflow-y-auto pr-1">
                    @forelse($activeNotes as $note)
                        <div class="bg-white border border-slate-200/80 rounded-xl p-3 space-y-1.5 shadow-2xs">
                            <div class="flex items-center justify-between text-[10px]">
                                <span class="font-bold {{ ($note['role'] ?? '') === 'management' ? 'text-indigo-700' : 'text-emerald-700' }}">
                                    {{ $note['author_name'] }}
                                    <span class="font-normal text-slate-400">({{ ($note['role'] ?? '') === 'management' ? 'Tim Proyek' : 'Klien' }})</span>
                                </span>
                                <div class="flex items-center gap-1.5">
                                    <span class="text-slate-400">{{ $note['created_at'] }}</span>
                                    <button type="button" onclick="toggleElement('edit-note-{{ $note['id'] }}')" title="Edit Catatan" class="p-0.5 text-slate-400 hover:text-indigo-600 rounded cursor-pointer">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                    </button>
                                    <form action="{{ route('client.portal.sessions.notes.delete', ['token' => $project->share_token, 'session' => $activeSession->id, 'noteId' => $note['id']]) }}" method="POST" onsubmit="return confirm('Hapus catatan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Hapus Catatan" class="p-0.5 text-slate-400 hover:text-rose-600 rounded cursor-pointer">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <p class="text-xs text-slate-700 font-medium leading-relaxed">
                                {{ $note['content'] }}
                            </p>

                            <!-- Inline Edit Form Catatan -->
                            <div id="edit-note-{{ $note['id'] }}" class="hidden pt-2 border-t border-slate-100">
                                <form action="{{ route('client.portal.sessions.notes.update', ['token' => $project->share_token, 'session' => $activeSession->id, 'noteId' => $note['id']]) }}" method="POST" class="space-y-2">
                                    @csrf
                                    @method('PUT')
                                    <textarea name="content" rows="2" required class="w-full text-xs border border-slate-200 rounded-lg p-2 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">{{ $note['content'] }}</textarea>
                                    <div class="flex justify-end gap-2">
                                        <button type="button" onclick="toggleElement('edit-note-{{ $note['id'] }}')" class="px-2 text-xs text-slate-400 font-bold cursor-pointer">Batal</button>
                                        <button type="submit" class="px-3 py-1 bg-indigo-650 text-white rounded-lg text-xs font-bold cursor-pointer">Simpan Perubahan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="p-3 bg-white border border-dashed border-slate-200 rounded-xl text-center">
                            <p class="text-[11px] text-slate-400 font-medium">Belum ada catatan atau panduan khusus untuk sesi ini.</p>
                        </div>
                    @endforelse
                </div>

                <!-- Input Catatan Baru -->
                <form action="{{ route('client.portal.sessions.notes.store', ['token' => $project->share_token, 'session' => $activeSession->id]) }}" method="POST" class="space-y-2 pt-2 border-t border-slate-200/60">
                    @csrf
                    @guest
                        <input type="text" name="author_name" value="{{ $project->client_name ?? '' }}" placeholder="Nama Anda" class="w-full text-xs border border-slate-200 rounded-xl px-3 py-1.5 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none">
                    @endguest
                    <div class="flex gap-2">
                        <textarea name="content" required rows="2" placeholder="Tuliskan catatan, panduan, atau masukan untuk sesi ini..." class="flex-1 text-xs border border-slate-200 rounded-xl px-3 py-2 font-medium focus:ring-1 focus:ring-indigo-500 focus:outline-none"></textarea>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="px-3.5 py-1.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition-all shadow-2xs cursor-pointer">
                            Kirim Catatan
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</section>

<!-- Modal: Buat Sesi Aktivitas Baru -->
<div id="modal-create-session" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4 overflow-y-auto">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-8 space-y-5 shadow-2xl relative">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider">Buat Sesi Aktivitas Baru</h3>
                <span class="text-xs text-slate-400 font-semibold block">Buat sesi baru untuk pengujian, evaluasi kendala, atau review berkala</span>
            </div>
            <button type="button" onclick="document.getElementById('modal-create-session').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">
                &times;
            </button>
        </div>

        <form action="{{ route('client.portal.sessions.store', $project->share_token) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Judul Sesi Aktivitas *</label>
                <input type="text" name="session_title" required placeholder="Contoh: UAT Modul Kasir & Integrasi Payment Gateway" class="w-full text-xs border border-slate-200 rounded-xl px-3.5 py-2.5 font-medium focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 focus:outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Aktivitas *</label>
                    <select name="activity_type" required class="w-full text-xs border border-slate-200 rounded-xl px-3.5 py-2.5 font-medium focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 focus:outline-none">
                        <option value="Pengujian Sistem / UAT">Pengujian Sistem / UAT</option>
                        <option value="Check Berkala & Audit">Check Berkala & Audit</option>
                        <option value="Evaluasi Kendala & Galat">Evaluasi Kendala & Galat</option>
                        <option value="Review Fitur & UI/UX">Review Fitur & UI/UX</option>
                        <option value="Diskusi & Persetujuan">Diskusi & Persetujuan</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Sesi</label>
                    <input type="date" name="session_date" value="{{ now()->toDateString() }}" class="w-full text-xs border border-slate-200 rounded-xl px-3.5 py-2.5 font-medium focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Ringkasan / Tujuan Sesi</label>
                <textarea name="summary" rows="3" placeholder="Tuliskan tujuan sesi ini, kendala apa yang diuji, atau rencana tindak lanjut yang diharapkan..." class="w-full text-xs border border-slate-200 rounded-xl px-3.5 py-2.5 font-medium focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 focus:outline-none"></textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modal-create-session').classList.add('hidden')" class="px-4 py-2 text-xs font-bold text-slate-500 hover:text-slate-700 cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2.5 bg-indigo-650 hover:bg-indigo-755 text-white rounded-2xl text-xs font-bold transition-all shadow-sm hover:shadow cursor-pointer">
                    Simpan & Buka Sesi Baru
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Sesi Aktivitas Ini -->
<div id="modal-edit-session" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4 overflow-y-auto">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-8 space-y-5 shadow-2xl relative">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider">Edit Sesi Aktivitas</h3>
                <span class="text-xs text-slate-400 font-semibold block">Perbarui rincian, status, atau ringkasan sesi ini</span>
            </div>
            <button type="button" onclick="document.getElementById('modal-edit-session').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-lg font-bold cursor-pointer">
                &times;
            </button>
        </div>

        <form action="{{ route('client.portal.sessions.update', ['token' => $project->share_token, 'session' => $activeSession->id]) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Judul Sesi Aktivitas *</label>
                <input type="text" name="session_title" value="{{ $activeSession->session_title }}" required class="w-full text-xs border border-slate-200 rounded-xl px-3.5 py-2.5 font-medium focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 focus:outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Aktivitas *</label>
                    <select name="activity_type" required class="w-full text-xs border border-slate-200 rounded-xl px-3.5 py-2.5 font-medium focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 focus:outline-none">
                        <option value="Pengujian Sistem / UAT" {{ $activeSession->activity_type === 'Pengujian Sistem / UAT' ? 'selected' : '' }}>Pengujian Sistem / UAT</option>
                        <option value="Check Berkala & Audit" {{ $activeSession->activity_type === 'Check Berkala & Audit' ? 'selected' : '' }}>Check Berkala & Audit</option>
                        <option value="Evaluasi Kendala & Galat" {{ $activeSession->activity_type === 'Evaluasi Kendala & Galat' ? 'selected' : '' }}>Evaluasi Kendala & Galat</option>
                        <option value="Review Fitur & UI/UX" {{ $activeSession->activity_type === 'Review Fitur & UI/UX' ? 'selected' : '' }}>Review Fitur & UI/UX</option>
                        <option value="Diskusi & Persetujuan" {{ $activeSession->activity_type === 'Diskusi & Persetujuan' ? 'selected' : '' }}>Diskusi & Persetujuan</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Status Sesi</label>
                    <select name="status" class="w-full text-xs border border-slate-200 rounded-xl px-3.5 py-2.5 font-medium focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 focus:outline-none">
                        <option value="active" {{ $activeSession->status === 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="completed" {{ $activeSession->status === 'completed' ? 'selected' : '' }}>Selesai</option>
                        <option value="archived" {{ $activeSession->status === 'archived' ? 'selected' : '' }}>Diarsipkan</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal</label>
                    <input type="date" name="session_date" value="{{ \Carbon\Carbon::parse($activeSession->session_date)->format('Y-m-d') }}" class="w-full text-xs border border-slate-200 rounded-xl px-3.5 py-2.5 font-medium focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Ringkasan / Tujuan Sesi</label>
                <textarea name="summary" rows="3" class="w-full text-xs border border-slate-200 rounded-xl px-3.5 py-2.5 font-medium focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 focus:outline-none">{{ $activeSession->summary }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modal-edit-session').classList.add('hidden')" class="px-4 py-2 text-xs font-bold text-slate-500 hover:text-slate-700 cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2.5 bg-indigo-650 hover:bg-indigo-755 text-white rounded-2xl text-xs font-bold transition-all shadow-sm hover:shadow cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function toggleElement(id) {
        const el = document.getElementById(id);
        if (el) {
            el.classList.toggle('hidden');
        }
    }
</script>
