@extends('user.layouts.app')

@section('title', 'Dashboard Operasional')

@section('content')
<div class="max-w-7xl mx-auto space-y-6 font-sans">
    <!-- Flash Alerts -->
    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 rounded-2xl text-xs font-semibold flex flex-wrap items-center justify-between gap-2">
            <span>{{ session('success') }}</span>
            @if(session('linkedin_quick_share_url'))
                <a href="{{ session('linkedin_quick_share_url') }}" target="_blank"
                   class="px-3.5 py-1.5 rounded-full bg-[#0A66C2] hover:bg-[#004182] text-white text-xs font-bold">
                    Buka & Bagikan di LinkedIn →
                </a>
            @endif
        </div>
    @endif
    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-2xl text-xs font-semibold">
            {{ session('error') }}
        </div>
    @endif

    <!-- Header Row -->
    <div class="bg-white border border-slate-200/80 rounded-2xl p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <span class="text-[11px] font-bold text-emerald-700 uppercase tracking-wider">Hub Operasional</span>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight mt-0.5">Operasional, LinkedIn AI Studio & Post Tracker</h1>
            <p class="text-xs text-slate-500 mt-1">Ceritakan lewat suara atau teks, rapikan dengan Gemini AI, unggah dokumentasi, jadwalkan, dan pantau semua postingan LinkedIn Anda.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('chat.index') }}" class="px-4 py-2 rounded-full bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700">
                Chat Tim @if($unreadChatCount > 0)({{ $unreadChatCount }})@endif
            </a>
            @if(Auth::user()->canAccessConnect())
                <a href="{{ route('connect.dashboard') }}" class="px-4 py-2 rounded-full bg-[#144D29] hover:bg-[#0f3b1f] text-xs font-semibold text-white">
                    YOIN Connect @if($connectPendingCount > 0)({{ $connectPendingCount }})@endif
                </a>
            @endif
            @if(Auth::user()->isManagement() || Auth::user()->isSuperAdmin())
                <a href="{{ route('management.dashboard') }}" class="px-4 py-2 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold hover:bg-emerald-100">
                    Management Hub →
                </a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <!-- Left 7 Cols: LinkedIn AI Content Studio + Post Tracker -->
        <div class="xl:col-span-7 space-y-6">
            <div class="bg-white border border-slate-200/80 rounded-2xl p-5 sm:p-6 space-y-4"
                 x-data="{
                    mode: '{{ $linkedinAccount?->isReadyForDirectPost() ? 'direct_api' : 'quick_share' }}',
                    actionType: 'now',
                    category: 'Update Project',
                    customCategory: '',
                    projectId: '',
                    taskId: '',
                    rawInput: '',
                    content: '',
                    shareUrl: '',
                    recording: false,
                    recognition: null,
                    generating: false,
                    aiError: '',
                    toggleVoice() {
                        const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
                        if (!SR) {
                            this.aiError = 'Browser Anda belum mendukung input suara (gunakan Chrome / Edge).';
                            return;
                        }
                        if (this.recording && this.recognition) {
                            this.recognition.stop();
                            this.recording = false;
                            return;
                        }
                        this.aiError = '';
                        this.recognition = new SR();
                        this.recognition.lang = 'id-ID';
                        this.recognition.continuous = true;
                        this.recognition.interimResults = false;
                        this.recognition.onresult = (e) => {
                            let transcript = '';
                            for (let i = e.resultIndex; i < e.results.length; i++) {
                                transcript += e.results[i][0].transcript + ' ';
                            }
                            this.rawInput = (this.rawInput ? this.rawInput + ' ' : '') + transcript.trim();
                        };
                        this.recognition.onerror = () => { this.recording = false; };
                        this.recognition.onend = () => { this.recording = false; };
                        this.recognition.start();
                        this.recording = true;
                    },
                    async generateDraft() {
                        if (!this.rawInput.trim() || this.generating) return;
                        this.generating = true;
                        this.aiError = '';
                        try {
                            const res = await fetch('{{ route('hub.operational.linkedin.generate-ai') }}', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                                body: JSON.stringify({
                                    topic: this.rawInput,
                                    project_id: this.projectId || null,
                                    project_task_id: this.taskId || null,
                                    category: this.customCategory.trim() || this.category
                                })
                            });
                            const data = await res.json();
                            if (data.status && data.draft) {
                                this.content = data.draft;
                            } else {
                                this.aiError = data.message || 'Gagal merapikan dengan Gemini AI. Pastikan token AI Studio sudah diatur di Hub Konfigurasi.';
                            }
                        } catch (e) {
                            this.aiError = 'Gagal menghubungi Gemini AI.';
                        } finally {
                            this.generating = false;
                        }
                    }
                 }">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">LinkedIn AI Studio (Voice · Deskriptif · Jadwal)</h2>
                        <p class="text-[11px] text-slate-400">Pilih project/pekerjaan YOIMO atau kategori bebas, rekam suara/cerita, lalu rapikan dengan Gemini AI.</p>
                    </div>
                    <a href="{{ route('hub.configuration') }}" class="text-xs font-semibold text-[#0A66C2] hover:underline">
                        {{ $linkedinAccount?->isReadyForDirectPost() ? '✓ Akun LinkedIn Terhubung' : '⚙️ Login LinkedIn' }}
                    </a>
                </div>

                <form action="{{ route('hub.operational.linkedin.publish') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <input type="hidden" name="mode" :value="mode">
                    <input type="hidden" name="action_type" :value="actionType">

                    <!-- Mode Switcher (2 LinkedIn Modes) -->
                    <div class="grid grid-cols-2 bg-slate-100 p-1 rounded-xl text-xs font-semibold">
                        <button type="button" @click="mode = 'quick_share'"
                                :class="mode === 'quick_share' ? 'bg-white text-[#0A66C2] shadow-2xs' : 'text-slate-500'"
                                class="py-2 rounded-lg transition-all cursor-pointer">
                            1. Share Cepat (Seperti Sekarang)
                        </button>
                        <button type="button" @click="mode = 'direct_api'"
                                :class="mode === 'direct_api' ? 'bg-white text-[#0A66C2] shadow-2xs' : 'text-slate-500'"
                                class="py-2 rounded-lg transition-all cursor-pointer">
                            2. Post Langsung ke Akun LinkedIn
                        </button>
                    </div>

                    <!-- Flexible Source: Project / Task / Free Category -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <div>
                            <label class="text-[11px] font-semibold text-slate-500">Project YOIMO (Opsional)</label>
                            <select name="project_id" x-model="projectId" class="mt-1 w-full px-2.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                                <option value="">-- Bebas / Umum --</option>
                                @foreach($projects as $proj)
                                    <option value="{{ $proj->id }}">{{ $proj->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-[11px] font-semibold text-slate-500">Pekerjaan / Tugas (Opsional)</label>
                            <select name="project_task_id" x-model="taskId" class="mt-1 w-full px-2.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                                <option value="">-- Tidak dipilih --</option>
                                @foreach($myTasks as $tk)
                                    <option value="{{ $tk->id }}">{{ Str::limit($tk->title, 40) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-[11px] font-semibold text-slate-500">Kategori</label>
                            <select name="category" x-model="category" class="mt-1 w-full px-2.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                                @foreach(\App\Models\UserLinkedinPost::CATEGORIES as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div x-show="category === 'Lainnya'" x-cloak>
                        <input type="text" name="custom_category" x-model="customCategory" placeholder="Ketik kategori bebas Anda (contoh: Launching Produk, Sharing Session)..."
                               class="w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                    </div>

                    <!-- Voice & Descriptive Input + Gemini AI Mapper -->
                    <div class="p-3.5 rounded-2xl bg-indigo-50/70 border border-indigo-200/70 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-indigo-900">🎙️ Ceritakan Bebas (Suara / Teks) → AI Rapikan</span>
                            <button type="button" @click="toggleVoice()"
                                    :class="recording ? 'bg-rose-600 text-white animate-pulse' : 'bg-white text-indigo-700 border border-indigo-200 hover:bg-indigo-50'"
                                    class="px-3 py-1 rounded-full text-[11px] font-bold transition-colors cursor-pointer">
                                <span x-text="recording ? '⏹ Stop Rekam' : '🎙️ Rekam Suara'"></span>
                            </button>
                        </div>
                        <textarea name="raw_input" x-model="rawInput" rows="2"
                                  placeholder="Contoh: Hari ini saya dan tim berhasil menyelesaikan integrasi WhatsApp Bot untuk monitoring proyek secara real-time..."
                                  class="w-full px-3 py-2 text-xs bg-white border border-indigo-200 rounded-xl"></textarea>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10px] text-indigo-700/80">Menggunakan Gemini AI Studio & Persona pribadi Anda.</span>
                            <button type="button" @click="generateDraft()" :disabled="generating"
                                    class="px-4 py-1.5 rounded-full bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold cursor-pointer">
                                <span x-text="generating ? 'Merapikan...' : '✨ Petakan & Rapikan AI'"></span>
                            </button>
                        </div>
                        <p x-show="aiError" x-text="aiError" class="text-[11px] text-rose-600 font-medium"></p>
                    </div>

                    <!-- Final LinkedIn Caption -->
                    <div>
                        <label class="text-xs font-semibold text-slate-600">Hasil Postingan LinkedIn (Bisa Diedit)</label>
                        <textarea name="content" x-model="content" rows="5" required placeholder="Teks postingan siap tayang akan muncul di sini..."
                                  class="mt-1 w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl leading-relaxed focus:bg-white"></textarea>
                    </div>

                    <!-- Media Upload + Link + Visibility -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="text-[11px] font-semibold text-slate-600">Upload Dokumentasi (Foto/PDF)</label>
                            <input type="file" name="media" accept=".jpg,.jpeg,.png,.webp,.pdf"
                                   class="mt-1 w-full text-[11px] text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-full file:border-0 file:text-[11px] file:font-semibold file:bg-slate-100 file:text-slate-700">
                        </div>
                        <div>
                            <label class="text-[11px] font-semibold text-slate-600">Link Pendukung (Opsional)</label>
                            <input type="url" name="share_url" x-model="shareUrl" placeholder="https://..."
                                   class="mt-1 w-full px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                        </div>
                        <div>
                            <label class="text-[11px] font-semibold text-slate-600">Visibilitas</label>
                            <select name="visibility" class="mt-1 w-full px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                                <option value="PUBLIC">Publik</option>
                                <option value="CONNECTIONS">Koneksi Saja</option>
                            </select>
                        </div>
                    </div>

                    <!-- Publish Now vs Schedule vs Draft -->
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70 space-y-2.5">
                        <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                            <button type="button" @click="actionType = 'now'" :class="actionType === 'now' ? 'bg-[#0A66C2] text-white' : 'bg-white text-slate-600 border border-slate-200'" class="px-3 py-1.5 rounded-full cursor-pointer">Posting Sekarang</button>
                            <button type="button" @click="actionType = 'schedule'" :class="actionType === 'schedule' ? 'bg-amber-500 text-white' : 'bg-white text-slate-600 border border-slate-200'" class="px-3 py-1.5 rounded-full cursor-pointer">📅 Jadwalkan</button>
                            <button type="button" @click="actionType = 'draft'" :class="actionType === 'draft' ? 'bg-slate-800 text-white' : 'bg-white text-slate-600 border border-slate-200'" class="px-3 py-1.5 rounded-full cursor-pointer">Simpan Draft</button>
                        </div>
                        <div x-show="actionType === 'schedule'" x-cloak>
                            <label class="text-[11px] font-semibold text-slate-600">Tanggal & Jam Tayang</label>
                            <input type="datetime-local" name="scheduled_at" class="mt-1 w-full sm:w-64 px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-xl">
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="px-5 py-2.5 rounded-full bg-[#0A66C2] hover:bg-[#004182] text-white text-xs font-bold transition-colors cursor-pointer">
                            <span x-text="actionType === 'schedule' ? 'Jadwalkan Postingan' : (actionType === 'draft' ? 'Simpan ke Tracker' : (mode === 'direct_api' ? 'Publikasikan ke LinkedIn' : 'Siapkan & Buka Share LinkedIn'))"></span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- LinkedIn Post Tracker -->
            <div class="bg-white border border-slate-200/80 rounded-2xl p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">LinkedIn Post Tracker</h3>
                        <p class="text-[11px] text-slate-400">Pantau semua postingan tayang, terjadwal, dan draft Anda.</p>
                    </div>
                    <div class="flex flex-wrap gap-1.5 text-[11px] font-semibold">
                        <a href="{{ route('hub.operational') }}" class="px-2.5 py-1 rounded-full {{ !request('post_status') ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600' }}">Semua ({{ $postStats['total'] }})</a>
                        <a href="{{ route('hub.operational', ['post_status' => 'published']) }}" class="px-2.5 py-1 rounded-full {{ request('post_status') === 'published' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700' }}">Tayang ({{ $postStats['published'] }})</a>
                        <a href="{{ route('hub.operational', ['post_status' => 'scheduled']) }}" class="px-2.5 py-1 rounded-full {{ request('post_status') === 'scheduled' ? 'bg-amber-500 text-white' : 'bg-amber-50 text-amber-800' }}">Terjadwal ({{ $postStats['scheduled'] }})</a>
                        <a href="{{ route('hub.operational', ['post_status' => 'draft']) }}" class="px-2.5 py-1 rounded-full {{ request('post_status') === 'draft' ? 'bg-slate-700 text-white' : 'bg-slate-100 text-slate-600' }}">Draft ({{ $postStats['draft'] }})</a>
                    </div>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse($linkedinPosts as $post)
                        <div class="py-3.5 flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0">
                                @if($post->media_path && !str_ends_with(strtolower($post->media_path), '.pdf'))
                                    <img src="{{ asset('storage/' . $post->media_path) }}" alt="Dokumentasi" class="w-12 h-12 rounded-xl object-cover border border-slate-200 shrink-0">
                                @elseif($post->media_path)
                                    <a href="{{ asset('storage/' . $post->media_path) }}" target="_blank" class="w-12 h-12 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center text-[10px] font-bold text-slate-600 shrink-0">PDF</a>
                                @endif
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $post->status === 'published' ? 'bg-emerald-50 text-emerald-700' : ($post->status === 'scheduled' ? 'bg-amber-50 text-amber-800' : ($post->status === 'failed' ? 'bg-rose-50 text-rose-700' : 'bg-slate-100 text-slate-600')) }}">
                                            {{ strtoupper($post->status) }}
                                        </span>
                                        @if($post->category)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-indigo-50 text-indigo-700">{{ $post->category }}</span>
                                        @endif
                                        @if($post->project)
                                            <span class="text-[10px] text-slate-500 font-medium">· {{ $post->project->name }}</span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-slate-700 mt-1 line-clamp-2 whitespace-pre-line">{{ $post->content }}</p>
                                    <div class="text-[10px] text-slate-400 mt-1">
                                        @if($post->status === 'scheduled' && $post->scheduled_at)
                                            Jadwal tayang: <strong class="text-amber-700">{{ $post->scheduled_at->format('d M Y H:i') }}</strong>
                                        @else
                                            {{ $post->created_at->diffForHumans() }} · {{ $post->mode === 'direct_api' ? 'Direct API' : 'Quick Share' }}
                                        @endif
                                    </div>
                                    @if($post->error_message)
                                        <p class="text-[10px] text-rose-600 mt-0.5">{{ Str::limit($post->error_message, 120) }}</p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0">
                                @if(in_array($post->status, ['scheduled', 'draft', 'failed'], true))
                                    <form action="{{ route('hub.operational.linkedin.publish-now', $post) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-3 py-1 rounded-full bg-[#0A66C2] text-white text-[11px] font-bold cursor-pointer">Tayangkan</button>
                                    </form>
                                @endif
                                <form action="{{ route('hub.operational.linkedin.destroy', $post) }}" method="POST" onsubmit="return confirm('Hapus postingan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-full text-rose-600 hover:bg-rose-50 text-[11px] font-semibold cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-slate-400">Belum ada postingan di tracker.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Right 5 Cols: Active Projects & Units Operational Overview -->
        <div class="xl:col-span-5 space-y-6">
            @if($managedCompanies->count() > 0)
                <div class="bg-white border border-slate-200/80 rounded-2xl p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-bold text-slate-900">Unit Usaha Dikelola</h3>
                        <a href="{{ route('management.company.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Kelola</a>
                    </div>
                    <div class="space-y-2">
                        @foreach($managedCompanies as $comp)
                            <a href="{{ route('management.company.workspace', $comp->id) }}" class="p-3 rounded-xl bg-slate-50 hover:bg-emerald-50/60 border border-slate-100 flex items-center justify-between transition-colors">
                                <span class="text-xs font-bold text-slate-800">{{ $comp->company_name }}</span>
                                <span class="text-[11px] font-semibold text-slate-500">{{ $comp->projects_count }} Proyek →</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="bg-white border border-slate-200/80 rounded-2xl p-5 space-y-3">
                <h3 class="text-sm font-bold text-slate-900">Proyek Operasional Aktif ({{ $projects->count() }})</h3>
                <div class="space-y-2.5 max-h-[540px] overflow-y-auto pr-1">
                    @forelse($projects as $proj)
                        @php
                            $projRoute = (Auth::user()->isManagement() || Auth::user()->isSuperAdmin())
                                ? route('management.projects.show', $proj->id)
                                : route('user.projects.show', $proj->id);
                        @endphp
                        <a href="{{ $projRoute }}" class="block p-3.5 rounded-xl bg-slate-50 hover:bg-slate-100/80 border border-slate-100 transition-colors">
                            <div class="flex items-center justify-between gap-2">
                                <div class="text-xs font-bold text-slate-800 truncate">{{ $proj->name }}</div>
                                <span class="text-[10px] font-bold text-indigo-700 shrink-0">{{ $proj->progress_percentage ?? 0 }}%</span>
                            </div>
                            <div class="text-[11px] text-slate-400 mt-0.5">{{ $proj->company?->company_name ?: ($proj->client_name ?: 'Internal') }} · {{ $proj->status }}</div>
                            <div class="w-full bg-slate-200/70 rounded-full h-1.5 mt-2">
                                <div class="bg-indigo-600 h-1.5 rounded-full" style="width: {{ min(100, (int) ($proj->progress_percentage ?? 0)) }}%"></div>
                            </div>
                        </a>
                    @empty
                        <p class="py-6 text-center text-xs text-slate-400">Belum ada proyek aktif.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
