@extends('user.layouts.app')

@section('title', 'Posting LinkedIn & Portofolio Karya')

@section('content')
@php
    $categories = \App\Models\UserPortfolioWork::CATEGORIES;
@endphp
<div class="max-w-7xl mx-auto space-y-6 font-sans"
     x-data="{
        activeTab: 'beranda',
        filterCategory: 'all',
        searchQuery: '',

        // Modal Catat Karya Baru
        workModalOpen: false,
        workModalTab: 'ai',
        workStory: '',
        workRecording: false,
        workRecognition: null,
        workMapping: false,
        workError: '',
        formCategory: 'real_startup',
        formTitle: '',
        formOrg: '',
        formRole: '',
        formDesc: '',
        formImpact: '',
        formSkills: '',
        formDemo: '',

        // Modal Posting LinkedIn
        postModalOpen: false,
        postWorkId: '',
        postWorkTitle: '',
        postCategory: 'Update Project',
        postMode: '{{ $linkedinAccount?->isReadyForDirectPost() ? 'direct_api' : 'quick_share' }}',
        postAction: 'now',
        postContent: '',
        postShareUrl: '',
        postDrafting: false,
        postError: '',

        openNewWork(cat = 'real_startup', tab = 'ai') {
            this.formCategory = cat;
            this.workModalTab = tab;
            this.workError = '';
            this.workModalOpen = true;
        },

        toggleWorkVoice() {
            const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
            if (!SR) {
                this.workError = 'Browser belum mendukung suara (gunakan Chrome / Edge).';
                return;
            }
            if (this.workRecording && this.workRecognition) {
                this.workRecognition.stop();
                this.workRecording = false;
                return;
            }
            this.workError = '';
            this.workRecognition = new SR();
            this.workRecognition.lang = 'id-ID';
            this.workRecognition.continuous = true;
            this.workRecognition.interimResults = false;
            this.workRecognition.onresult = (e) => {
                let t = '';
                for (let i = e.resultIndex; i < e.results.length; i++) {
                    t += e.results[i][0].transcript + ' ';
                }
                this.workStory = (this.workStory ? this.workStory + ' ' : '') + t.trim();
            };
            this.workRecognition.onerror = () => { this.workRecording = false; };
            this.workRecognition.onend = () => { this.workRecording = false; };
            this.workRecognition.start();
            this.workRecording = true;
        },

        async mapWorkWithAI() {
            if (!this.workStory.trim() || this.workMapping) return;
            this.workMapping = true;
            this.workError = '';
            try {
                const res = await fetch('{{ route('hub.linkedin.works.ai-map') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ story: this.workStory })
                });
                const data = await res.json();
                if (data.status && data.work) {
                    this.formCategory = data.work.category || 'real_startup';
                    this.formTitle = data.work.title || '';
                    this.formOrg = data.work.organization || '';
                    this.formRole = data.work.role_title || '';
                    this.formDesc = data.work.description || '';
                    this.formImpact = data.work.impact_metrics || '';
                    this.formSkills = data.work.skills || '';
                    this.workModalTab = 'manual';
                } else {
                    this.workError = data.message || 'Gagal memetakan dengan Gemini AI. Pastikan token AI Studio sudah diisi di Hub Konfigurasi.';
                }
            } catch (e) {
                this.workError = 'Gagal menghubungi Gemini AI.';
            } finally {
                this.workMapping = false;
            }
        },

        openPostModal(work) {
            this.postWorkId = work.id;
            this.postWorkTitle = work.title;
            this.postCategory = work.category_label;
            this.postShareUrl = work.demo_url || '';
            this.postContent = `${work.title}\n\n${work.description || ''}${work.impact_metrics ? '\n\nDampak: ' + work.impact_metrics : ''}`;
            this.postError = '';
            this.postAction = 'now';
            this.postModalOpen = true;
        },

        async generatePostFromWork() {
            if (!this.postWorkId || this.postDrafting) return;
            this.postDrafting = true;
            this.postError = '';
            try {
                const res = await fetch(`{{ url('/hub/linkedin/works') }}/${this.postWorkId}/ai-draft`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                });
                const data = await res.json();
                if (data.status && data.draft) {
                    this.postContent = data.draft;
                } else {
                    this.postError = data.message || 'Gagal membuat caption AI.';
                }
            } catch (e) {
                this.postError = 'Gagal menghubungi Gemini AI.';
            } finally {
                this.postDrafting = false;
            }
        }
     }">

    <!-- Flash Alerts -->
    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 rounded-2xl text-xs font-semibold flex flex-wrap items-center justify-between gap-2">
            <span>{{ session('success') }}</span>
            @if(session('linkedin_quick_share_url'))
                <a href="{{ session('linkedin_quick_share_url') }}" target="_blank"
                   class="px-4 py-1.5 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold">
                    Buka & Posting di LinkedIn →
                </a>
            @endif
        </div>
    @endif
    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-2xl text-xs font-semibold">
            {{ session('error') }}
        </div>
    @endif

    <!-- PortoPulse-Style Top Sub-Nav + Greeting -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Halo, {{ Auth::user()->name }} 👋</h1>
            <p class="text-xs text-slate-500 mt-1">
                {{ $allWorks->count() }} karya tersimpan · {{ $evidenceCount }} bukti dokumentasi · {{ $publishedCount }} terbit di LinkedIn
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Sub-nav Pills -->
            <div class="flex items-center bg-slate-100 p-1 rounded-full text-xs font-semibold">
                <button type="button" @click="activeTab = 'beranda'" :class="activeTab === 'beranda' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-500'" class="px-3.5 py-1.5 rounded-full cursor-pointer">Beranda</button>
                <button type="button" @click="activeTab = 'data'" :class="activeTab === 'data' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-500'" class="px-3.5 py-1.5 rounded-full cursor-pointer">Data & Kanvas</button>
                <button type="button" @click="activeTab = 'autopost'" :class="activeTab === 'autopost' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-500'" class="px-3.5 py-1.5 rounded-full cursor-pointer">Auto-Post ({{ $scheduledPosts->count() }})</button>
            </div>

            <button type="button" @click="openNewWork('real_startup', 'ai')"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm transition-colors cursor-pointer">
                <span>🎙️ Catat Cepat (AI / Suara)</span>
            </button>
        </div>
    </div>

    <!-- ==================== TAB 1: BERANDA (6 Category Cards + Terbaru + Jadwal) ==================== -->
    <div x-show="activeTab === 'beranda'" class="space-y-6">
        <!-- 6 Category Cards (3x2 Grid) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($categories as $key => $meta)
                <div class="bg-white border border-slate-200/80 rounded-2xl p-5 flex flex-col justify-between gap-4 hover:border-indigo-200 transition-colors">
                    <div class="flex items-start justify-between">
                        <span class="px-2.5 py-1 rounded-xl text-xs font-bold {{ $meta['badge'] }}">{{ $meta['short'] }}</span>
                        <span class="text-2xl font-bold text-slate-900">{{ $categoryCounts[$key] ?? 0 }}</span>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">{{ $meta['label'] }}</h3>
                        <p class="text-xs text-slate-400 mt-0.5">{{ $meta['desc'] }}</p>
                    </div>
                    <div class="pt-2 border-t border-slate-100">
                        <button type="button" @click="openNewWork('{{ $key }}', 'ai')" class="text-xs font-bold text-indigo-600 hover:text-indigo-800 cursor-pointer">
                            + Tambah
                        </button>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Bottom 2 Columns: Karya Terbaru + Jadwal LinkedIn -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-8 bg-white border border-slate-200/80 rounded-2xl p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Karya & Aktivitas Terbaru</h2>
                    <button type="button" @click="activeTab = 'data'" class="text-xs font-semibold text-indigo-600 hover:underline cursor-pointer">Lihat Semua →</button>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse($allWorks->take(6) as $w)
                        <div class="py-3.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $w->category_meta['badge'] }}">{{ $w->category_meta['short'] }}</span>
                                    @if($w->is_published_linkedin)
                                        <span class="text-[10px] font-bold text-emerald-600">• Terbit</span>
                                    @endif
                                </div>
                                <div class="text-xs sm:text-sm font-bold text-slate-900 mt-1 truncate">{{ $w->title }}</div>
                                <div class="text-[11px] text-slate-400 truncate">{{ $w->organization ?: ($w->project?->name ?: 'Karya Pribadi') }}</div>
                            </div>
                            <button type="button"
                                    @click="openPostModal({
                                        id: {{ $w->id }},
                                        title: @js($w->title),
                                        category_label: @js($w->category_meta['label']),
                                        description: @js($w->description ?? ''),
                                        impact_metrics: @js($w->impact_metrics ?? ''),
                                        demo_url: @js($w->demo_url ?? '')
                                    })"
                                    class="px-3.5 py-1.5 rounded-full bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold shrink-0 cursor-pointer">
                                ✈️ Posting
                            </button>
                        </div>
                    @empty
                        <div class="py-10 text-center text-xs text-slate-400">
                            Belum ada karya tercatat. Klik <strong>🎙️ Catat Cepat (AI / Suara)</strong> di kanan atas untuk mulai!
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="lg:col-span-4 bg-white border border-slate-200/80 rounded-2xl p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Jadwal LinkedIn</h2>
                    <button type="button" @click="activeTab = 'autopost'" class="text-xs font-semibold text-indigo-600 hover:underline cursor-pointer">Kelola</button>
                </div>

                @forelse($scheduledPosts as $sp)
                    <div class="p-3 rounded-xl bg-amber-50/70 border border-amber-200/70 space-y-1">
                        <div class="text-[11px] font-bold text-amber-800">{{ $sp->scheduled_at?->format('d M Y · H:i') }} WIB</div>
                        <p class="text-xs text-slate-700 line-clamp-2">{{ $sp->content }}</p>
                    </div>
                @empty
                    <div class="p-6 rounded-xl bg-slate-50 border border-dashed border-slate-200 text-center text-xs text-slate-400">
                        Belum ada postingan terjadwal. Tekan <strong>✈️ Posting</strong> pada karya mana saja untuk membuat draf & jadwal otomatis.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- ==================== TAB 2: DATA & KANVAS (Table + Inline Quick Add + CSV) ==================== -->
    <div x-show="activeTab === 'data'" x-cloak class="space-y-4">
        <div class="bg-white border border-slate-200/80 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5 text-xs font-semibold">
                <button type="button" @click="filterCategory = 'all'" :class="filterCategory === 'all' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600'" class="px-3 py-1.5 rounded-full cursor-pointer">Semua ({{ $allWorks->count() }})</button>
                @foreach($categories as $key => $meta)
                    <button type="button" @click="filterCategory = '{{ $key }}'" :class="filterCategory === '{{ $key }}' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600'" class="px-3 py-1.5 rounded-full cursor-pointer">{{ $meta['short'] }}</button>
                @endforeach
            </div>
            <div class="flex items-center gap-2">
                <input type="text" x-model="searchQuery" placeholder="Cari karya..." class="px-3.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-full">
                <a href="{{ route('hub.linkedin.works.export-csv') }}" class="px-3.5 py-1.5 rounded-full bg-white border border-slate-200 hover:bg-slate-50 text-xs font-semibold text-slate-700">⬇ CSV</a>
            </div>
        </div>

        <div class="bg-white border border-slate-200/80 rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-100 text-[10px] font-bold uppercase text-slate-400">
                        <tr>
                            <th class="px-4 py-3">Kategori</th>
                            <th class="px-4 py-3">Judul Karya</th>
                            <th class="px-4 py-3">Organisasi / Startup</th>
                            <th class="px-4 py-3">Peran</th>
                            <th class="px-4 py-3">Hasil / Dampak</th>
                            <th class="px-4 py-3">Bukti</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <!-- Inline Quick Add Row -->
                        <tr class="bg-indigo-50/30">
                            <form action="{{ route('hub.linkedin.works.store') }}" method="POST">
                                @csrf
                                <td class="px-3 py-2.5">
                                    <select name="category" class="px-2 py-1.5 text-xs bg-white border border-slate-200 rounded-lg font-semibold">
                                        @foreach($categories as $key => $meta)
                                            <option value="{{ $key }}">{{ $meta['short'] }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-3 py-2.5"><input type="text" name="title" required placeholder="Tulis judul lalu Enter..." class="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-lg"></td>
                                <td class="px-3 py-2.5"><input type="text" name="organization" placeholder="Tempat / Startup" class="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-lg"></td>
                                <td class="px-3 py-2.5"><input type="text" name="role_title" placeholder="Peran" class="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-lg"></td>
                                <td class="px-3 py-2.5"><input type="text" name="impact_metrics" placeholder="Hasil nyata..." class="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-lg"></td>
                                <td class="px-3 py-2.5 text-slate-400">—</td>
                                <td class="px-3 py-2.5 text-right"><button type="submit" class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white font-bold cursor-pointer">+ Tambah</button></td>
                            </form>
                        </tr>

                        @foreach($allWorks as $w)
                            <tr x-show="(filterCategory === 'all' || filterCategory === '{{ $w->category }}') && (!searchQuery || @js(strtolower($w->title.' '.$w->organization.' '.$w->role_title)).includes(searchQuery.toLowerCase()))"
                                class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $w->category_meta['badge'] }}">{{ $w->category_meta['short'] }}</span>
                                </td>
                                <td class="px-4 py-3 font-bold text-slate-800 max-w-xs">{{ $w->title }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $w->organization ?: '-' }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $w->role_title ?: '-' }}</td>
                                <td class="px-4 py-3 text-slate-600 max-w-xs">{{ $w->impact_metrics ?: '-' }}</td>
                                <td class="px-4 py-3 text-slate-500">📎 {{ is_array($w->evidence_files) ? count($w->evidence_files) : 0 }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                @click="openPostModal({
                                                    id: {{ $w->id }},
                                                    title: @js($w->title),
                                                    category_label: @js($w->category_meta['label']),
                                                    description: @js($w->description ?? ''),
                                                    impact_metrics: @js($w->impact_metrics ?? ''),
                                                    demo_url: @js($w->demo_url ?? '')
                                                })"
                                                class="px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 font-bold hover:bg-blue-100 cursor-pointer">✈️ Posting</button>
                                        <form action="{{ route('hub.linkedin.works.destroy', $w) }}" method="POST" onsubmit="return confirm('Hapus karya ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2 py-1 rounded-full text-rose-600 hover:bg-rose-50 font-semibold cursor-pointer">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ==================== TAB 3: AUTO-POST & JADWAL TRACKER ==================== -->
    <div x-show="activeTab === 'autopost'" x-cloak class="bg-white border border-slate-200/80 rounded-2xl p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Riwayat & Jadwal Auto-Post LinkedIn</h2>
                <p class="text-xs text-slate-400">Kelola semua postingan tayang, terjadwal, dan draft LinkedIn Anda.</p>
            </div>
            <a href="{{ route('hub.configuration') }}" class="px-3.5 py-1.5 rounded-full bg-blue-50 text-blue-700 text-xs font-bold hover:bg-blue-100">
                {{ $linkedinAccount?->isReadyForDirectPost() ? '✓ Akun LinkedIn Terhubung' : '⚙️ Login Akun LinkedIn' }}
            </a>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($allPosts as $post)
                <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $post->status === 'published' ? 'bg-emerald-50 text-emerald-700' : ($post->status === 'scheduled' ? 'bg-amber-50 text-amber-800' : 'bg-slate-100 text-slate-600') }}">{{ strtoupper($post->status) }}</span>
                            @if($post->category)<span class="text-[11px] font-semibold text-indigo-600">{{ $post->category }}</span>@endif
                            <span class="text-[10px] text-slate-400">{{ $post->scheduled_at ? 'Jadwal: '.$post->scheduled_at->format('d M Y H:i') : $post->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="text-xs text-slate-700 mt-1 line-clamp-2 whitespace-pre-line">{{ $post->content }}</p>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        @if($post->status !== 'published')
                            <form action="{{ route('hub.operational.linkedin.publish-now', $post) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-3 py-1 rounded-full bg-blue-600 text-white text-xs font-bold cursor-pointer">Tayangkan</button>
                            </form>
                        @endif
                        <form action="{{ route('hub.operational.linkedin.destroy', $post) }}" method="POST" onsubmit="return confirm('Hapus postingan ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-2.5 py-1 rounded-full text-rose-600 hover:bg-rose-50 text-xs font-semibold cursor-pointer">Hapus</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="py-8 text-center text-xs text-slate-400">Belum ada riwayat postingan LinkedIn.</p>
            @endforelse
        </div>
    </div>

    <!-- ==================== MODAL 1: CATAT KARYA BARU (✨ AI + Suara | Manual) ==================== -->
    <div x-show="workModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.away="workModalOpen = false" class="bg-white rounded-3xl max-w-2xl w-full p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div class="flex items-center gap-3">
                    <h3 class="text-base font-bold text-slate-900">Catat Karya Baru</h3>
                    <div class="flex bg-slate-100 p-1 rounded-full text-xs font-semibold">
                        <button type="button" @click="workModalTab = 'ai'" :class="workModalTab === 'ai' ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-500'" class="px-3 py-1 rounded-full cursor-pointer">✨ AI + Suara</button>
                        <button type="button" @click="workModalTab = 'manual'" :class="workModalTab === 'manual' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-500'" class="px-3 py-1 rounded-full cursor-pointer">Manual</button>
                    </div>
                </div>
                <button type="button" @click="workModalOpen = false" class="text-slate-400 hover:text-slate-600 font-bold cursor-pointer">✕</button>
            </div>

            <!-- AI + Suara Tab -->
            <div x-show="workModalTab === 'ai'" class="space-y-4">
                <div class="p-4 rounded-2xl border border-indigo-200 bg-indigo-50/40 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <div class="text-xs font-bold text-slate-900">Cukup Cerita di 1 Kotak Ini (Ketik atau Rekam Suara)</div>
                            <div class="text-[11px] text-slate-500">AI otomatis memilih kategori, merapikan judul, menyusun deskripsi profesional & metriknya.</div>
                        </div>
                        <button type="button" @click="toggleWorkVoice()"
                                :class="workRecording ? 'bg-rose-600 text-white animate-pulse' : 'bg-white border border-indigo-200 text-indigo-700'"
                                class="px-3.5 py-1.5 rounded-full text-xs font-bold shrink-0 cursor-pointer">
                            <span x-text="workRecording ? '⏹ Stop Suara' : '🎙️ Pakai Suara'"></span>
                        </button>
                    </div>
                    <textarea x-model="workStory" rows="4" placeholder='Contoh: "Kemarin saya dan tim menyelesaikan sistem POS UMKM yang dipakai 18 outlet dengan 12.000 transaksi per bulan pakai Laravel dan Tailwind"...'
                              class="w-full px-3.5 py-2.5 text-xs bg-white border border-indigo-200 rounded-xl"></textarea>
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] text-slate-400">Tips: sebutkan angka hasil atau teknologi yang dipakai.</span>
                        <button type="button" @click="mapWorkWithAI()" :disabled="workMapping"
                                class="px-4 py-2 rounded-full bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold cursor-pointer">
                            <span x-text="workMapping ? 'Memetakan...' : '✨ Petakan & Kembangkan'"></span>
                        </button>
                    </div>
                    <p x-show="workError" x-text="workError" class="text-xs text-rose-600 font-medium"></p>
                </div>
            </div>

            <!-- Manual / Review Form (Also populated by AI!) -->
            <form x-show="workModalTab === 'manual'" action="{{ route('hub.linkedin.works.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3.5">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-semibold text-slate-600">Kategori</label>
                        <select name="category" x-model="formCategory" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                            @foreach($categories as $key => $meta)
                                <option value="{{ $key }}">{{ $meta['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-600">Project YOIMO Terkait (Opsional)</label>
                        <select name="project_id" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                            <option value="">-- Bebas / Mandiri --</option>
                            @foreach($projects as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="text-xs font-semibold text-slate-600">Judul Karya *</label>
                    <input type="text" name="title" x-model="formTitle" required placeholder="Contoh: KasirFlow SaaS — Multi-Outlet POS & Analytics" class="mt-1 w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-semibold text-slate-600">Organisasi / Kampus / Startup</label>
                        <input type="text" name="organization" x-model="formOrg" placeholder="Nama perusahaan / klien" class="mt-1 w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-600">Peran Anda</label>
                        <input type="text" name="role_title" x-model="formRole" placeholder="Lead Engineer / PM" class="mt-1 w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                    </div>
                </div>

                <div>
                    <label class="text-xs font-semibold text-slate-600">Cerita / Deskripsi</label>
                    <textarea name="description" x-model="formDesc" rows="3" class="mt-1 w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl"></textarea>
                </div>

                <div>
                    <label class="text-xs font-semibold text-slate-600">Hasil / Dampak Nyata</label>
                    <input type="text" name="impact_metrics" x-model="formImpact" placeholder="Contoh: 18 outlet aktif | 12.000+ transaksi/bulan" class="mt-1 w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-semibold text-slate-600">Skill / Teknologi (koma)</label>
                        <input type="text" name="skills" x-model="formSkills" placeholder="Laravel, Tailwind, AI" class="mt-1 w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-600">Link Demo / Karya</label>
                        <input type="url" name="demo_url" x-model="formDemo" placeholder="https://..." class="mt-1 w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                    </div>
                </div>

                <div>
                    <label class="text-xs font-semibold text-slate-600">Foto / Sertifikat / Bukti (Bisa Banyak)</label>
                    <input type="file" name="evidence[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf" class="mt-1 w-full text-xs text-slate-500">
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="workModalOpen = false" class="px-4 py-2 rounded-full bg-slate-100 text-xs font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-full bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold cursor-pointer">Simpan Karya</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ==================== MODAL 2: POSTING KE LINKEDIN (From Any Karya!) ==================== -->
    <div x-show="postModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.away="postModalOpen = false" class="bg-white rounded-3xl max-w-xl w-full p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Posting ke LinkedIn</h3>
                    <p class="text-[11px] text-slate-400 truncate" x-text="postWorkTitle"></p>
                </div>
                <button type="button" @click="postModalOpen = false" class="text-slate-400 hover:text-slate-600 font-bold cursor-pointer">✕</button>
            </div>

            <div class="flex items-center justify-between p-3 rounded-xl bg-indigo-50/70 border border-indigo-200/70">
                <span class="text-xs font-semibold text-indigo-900">Rapikan jadi caption LinkedIn profesional?</span>
                <button type="button" @click="generatePostFromWork()" :disabled="postDrafting"
                        class="px-3.5 py-1.5 rounded-full bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold cursor-pointer">
                    <span x-text="postDrafting ? 'Menulis...' : '✨ Buat Caption AI'"></span>
                </button>
            </div>
            <p x-show="postError" x-text="postError" class="text-xs text-rose-600"></p>

            <form action="{{ route('hub.operational.linkedin.publish') }}" method="POST" enctype="multipart/form-data" class="space-y-3.5">
                @csrf
                <input type="hidden" name="category" :value="postCategory">
                <input type="hidden" name="mode" :value="postMode">
                <input type="hidden" name="action_type" :value="postAction">

                <div class="grid grid-cols-2 bg-slate-100 p-1 rounded-xl text-xs font-semibold">
                    <button type="button" @click="postMode = 'quick_share'" :class="postMode === 'quick_share' ? 'bg-white text-blue-700 shadow-2xs' : 'text-slate-500'" class="py-1.5 rounded-lg cursor-pointer">1. Share Cepat</button>
                    <button type="button" @click="postMode = 'direct_api'" :class="postMode === 'direct_api' ? 'bg-white text-blue-700 shadow-2xs' : 'text-slate-500'" class="py-1.5 rounded-lg cursor-pointer">2. Post Langsung Akun</button>
                </div>

                <textarea name="content" x-model="postContent" rows="6" required class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl leading-relaxed"></textarea>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <input type="url" name="share_url" x-model="postShareUrl" placeholder="Link karya / demo (opsional)" class="px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                    <input type="file" name="media" accept=".jpg,.jpeg,.png,.webp,.pdf" class="text-xs text-slate-500">
                </div>

                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                    <button type="button" @click="postAction = 'now'" :class="postAction === 'now' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600'" class="px-3 py-1.5 rounded-full cursor-pointer">Posting Sekarang</button>
                    <button type="button" @click="postAction = 'schedule'" :class="postAction === 'schedule' ? 'bg-amber-500 text-white' : 'bg-slate-100 text-slate-600'" class="px-3 py-1.5 rounded-full cursor-pointer">📅 Jadwalkan</button>
                </div>
                <div x-show="postAction === 'schedule'" x-cloak>
                    <input type="datetime-local" name="scheduled_at" class="w-full sm:w-64 px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="postModalOpen = false" class="px-4 py-2 rounded-full bg-slate-100 text-xs font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold cursor-pointer">
                        <span x-text="postAction === 'schedule' ? 'Jadwalkan Post' : 'Posting LinkedIn'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
