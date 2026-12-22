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
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight mt-0.5">Operasional, Komunikasi & Publikasi LinkedIn</h1>
            <p class="text-xs text-slate-500 mt-1">Pantau progres proyek, koordinasi tim, dan publikasikan update ke LinkedIn (2 mode) di satu tempat terpisah dari pekerjaan harian.</p>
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
        <!-- Left 7 Cols: LinkedIn Dual-Mode Publisher Studio -->
        <div class="xl:col-span-7 space-y-6">
            <div class="bg-white border border-slate-200/80 rounded-2xl p-5 sm:p-6 space-y-4"
                 x-data="{
                    mode: '{{ $linkedinAccount?->isReadyForDirectPost() ? 'direct_api' : 'quick_share' }}',
                    content: '',
                    shareUrl: '',
                    projectId: '',
                    aiTopic: '',
                    generating: false,
                    aiError: '',
                    async generateDraft() {
                        if (!this.aiTopic.trim() || this.generating) return;
                        this.generating = true;
                        this.aiError = '';
                        try {
                            const res = await fetch('{{ route('hub.operational.linkedin.generate-ai') }}', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                                body: JSON.stringify({ topic: this.aiTopic, project_id: this.projectId || null })
                            });
                            const data = await res.json();
                            if (data.status && data.draft) {
                                this.content = data.draft;
                            } else {
                                this.aiError = data.message || 'Gagal membuat draft. Pastikan API Key Gemini Anda sudah diatur di Hub Konfigurasi.';
                            }
                        } catch (e) {
                            this.aiError = 'Terjadi kesalahan koneksi saat menghubungi Gemini AI.';
                        } finally {
                            this.generating = false;
                        }
                    }
                 }">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">LinkedIn Publisher Studio (2 Mode)</h2>
                        <p class="text-[11px] text-slate-400">Bagikan pencapaian proyek lewat Share Cepat atau posting langsung ke akun LinkedIn Anda.</p>
                    </div>
                    <a href="{{ route('hub.configuration') }}" class="text-xs font-semibold text-[#0A66C2] hover:underline">
                        {{ $linkedinAccount?->isReadyForDirectPost() ? '✓ Akun Terhubung' : '⚙️ Hubungkan Akun LinkedIn' }}
                    </a>
                </div>

                <!-- AI Draft Generator Bar (Uses User's Personal Gemini AI Studio + Persona) -->
                <div class="p-3.5 rounded-2xl bg-indigo-50/70 border border-indigo-200/70 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-indigo-900">✨ Buat Caption Otomatis dengan Gemini AI Pribadi</span>
                        <a href="{{ route('hub.configuration') }}" class="text-[10px] font-semibold text-indigo-600 hover:underline">Atur Token & Persona</a>
                    </div>
                    <div class="flex gap-2">
                        <input type="text" x-model="aiTopic" placeholder="Contoh: Rilis fitur WhatsApp Bot YOIN Connect untuk efisiensi tim..."
                               class="flex-1 px-3 py-2 text-xs bg-white border border-indigo-200 rounded-xl">
                        <button type="button" @click="generateDraft()" :disabled="generating"
                                class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold cursor-pointer shrink-0">
                            <span x-text="generating ? 'Menulis...' : 'Buat Draft'"></span>
                        </button>
                    </div>
                    <p x-show="aiError" x-text="aiError" class="text-[11px] text-rose-600 font-medium"></p>
                </div>

                <!-- Publish Form -->
                <form action="{{ route('hub.operational.linkedin.publish') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="mode" :value="mode">

                    <!-- Mode Switcher (2 Modes!) -->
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

                    <div x-show="mode === 'direct_api' && !{{ $linkedinAccount?->isReadyForDirectPost() ? 'true' : 'false' }}" x-cloak
                         class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
                        Akun LinkedIn belum terhubung untuk Direct Post. Silakan masukkan token/OAuth di <a href="{{ route('hub.configuration') }}" class="font-bold underline">Hub Konfigurasi → LinkedIn</a>.
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="text-xs font-semibold text-slate-600">Terkait Project (Opsional)</label>
                            <select name="project_id" x-model="projectId" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                                <option value="">-- Umum / Tanpa Project --</option>
                                @foreach($projects as $proj)
                                    <option value="{{ $proj->id }}">{{ $proj->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-slate-600">Visibilitas Post</label>
                            <select name="visibility" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                                <option value="PUBLIC">Publik (Semua Orang)</option>
                                <option value="CONNECTIONS">Hanya Koneksi</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="text-xs font-semibold text-slate-600">Isi Postingan LinkedIn</label>
                        <textarea name="content" x-model="content" rows="5" required placeholder="Tulis update proyek, insight, atau pencapaian Anda..."
                                  class="mt-1 w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl leading-relaxed focus:bg-white"></textarea>
                    </div>

                    <div>
                        <label class="text-xs font-semibold text-slate-600">Link Pendukung / Showcase (Opsional)</label>
                        <input type="url" name="share_url" x-model="shareUrl" placeholder="https://..."
                               class="mt-1 w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white">
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="px-5 py-2.5 rounded-full bg-[#0A66C2] hover:bg-[#004182] text-white text-xs font-bold transition-colors cursor-pointer">
                            <span x-text="mode === 'direct_api' ? 'Publikasikan Langsung ke LinkedIn' : 'Siapkan & Buka Share LinkedIn'"></span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- LinkedIn Post History -->
            <div class="bg-white border border-slate-200/80 rounded-2xl p-5 space-y-3">
                <h3 class="text-sm font-bold text-slate-900">Riwayat Postingan LinkedIn Anda</h3>
                <div class="divide-y divide-slate-100">
                    @forelse($linkedinPosts as $post)
                        <div class="py-3 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $post->mode === 'direct_api' ? 'bg-blue-50 text-[#0A66C2]' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $post->mode === 'direct_api' ? 'Direct API' : 'Quick Share' }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $post->status === 'published' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                        {{ strtoupper($post->status) }}
                                    </span>
                                    <span class="text-[10px] text-slate-400">{{ $post->created_at->diffForHumans() }}</span>
                                </div>
                                <p class="text-xs text-slate-700 mt-1 line-clamp-2 whitespace-pre-line">{{ $post->content }}</p>
                                @if($post->error_message)
                                    <p class="text-[10px] text-rose-600 mt-0.5">{{ Str::limit($post->error_message, 120) }}</p>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-slate-400">Belum ada riwayat postingan LinkedIn.</p>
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
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900">Proyek Operasional Aktif ({{ $projects->count() }})</h3>
                </div>
                <div class="space-y-2.5 max-h-[520px] overflow-y-auto pr-1">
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
