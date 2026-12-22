@php
    $liConnected = Auth::check() && Auth::user()->linkedinAccount?->isReadyForDirectPost();
@endphp

<!-- LinkedIn Share Modal & Auto-Post Helper -->
<div id="linkedInShareModal" class="fixed inset-0 z-[9999] hidden flex items-center justify-center p-4 bg-slate-900/80 backdrop-blur-sm animate-fade-in">
    <div class="bg-white border border-slate-100 rounded-3xl max-w-lg w-full overflow-hidden shadow-2xl transform transition-all max-h-[92vh] overflow-y-auto">
        <!-- Modal Header -->
        <div class="px-6 py-5 bg-gradient-to-r from-blue-700 via-blue-600 to-indigo-700 text-white flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-white/10 flex items-center justify-center">
                    <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24"><path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.32 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.79M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"/></svg>
                </div>
                <div>
                    <h4 class="text-sm font-black tracking-wide">Bagikan Pencapaian ke LinkedIn</h4>
                    <p class="text-[11px] text-blue-100 font-medium">
                        {{ $liConnected ? '✓ Akun LinkedIn Terhubung — Siap Auto-Post + Foto' : 'Auto Caption & Gambar Siap Posting' }}
                    </p>
                </div>
            </div>
            <button type="button" onclick="closeLinkedInShareModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-all cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        <!-- Modal Body -->
        <form id="liAutoPostForm" action="{{ Auth::check() ? route('hub.operational.linkedin.publish') : '#' }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="mode" value="direct_api">
            <input type="hidden" name="action_type" value="now">
            <input type="hidden" name="category" value="Update Project">
            <input type="hidden" name="visibility" value="{{ Auth::user()?->linkedinAccount?->default_visibility ?? 'PUBLIC' }}">
            <input type="hidden" id="liAutoShareUrlInput" name="share_url" value="">

            <!-- Simulated LinkedIn Card Preview -->
            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-[11px] font-black uppercase text-slate-400 tracking-wider">Pratinjau Kartu LinkedIn</label>
                    @if($liConnected)
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold">✓ Auto-Post Aktif</span>
                    @endif
                </div>
                <div class="border border-slate-200 rounded-2xl overflow-hidden bg-slate-50 shadow-xs hover:border-blue-300 transition-all">
                    <div class="h-36 bg-slate-900 relative overflow-hidden flex items-center justify-center">
                        <img id="liPreviewImg" src="{{ asset('images/yoimo-achievement-og.png') }}" alt="Preview Banner" class="w-full h-full object-cover">
                        <span id="liPreviewBadge" class="absolute top-2.5 right-2.5 px-2.5 py-0.5 bg-blue-600/90 text-white text-[10px] font-bold rounded-full backdrop-blur-xs">
                            Auto OG Image (1200x630)
                        </span>
                    </div>
                    <div class="p-3.5 space-y-1 bg-white">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block" id="liPreviewDomain">yoimo.lunou.tech</span>
                        <h5 class="text-xs font-black text-slate-800 line-clamp-1" id="liPreviewTitle">Penyelesaian Tugas Terverifikasi</h5>
                        <p class="text-[11px] text-slate-500 line-clamp-2 leading-relaxed" id="liPreviewDesc">Tugas telah diselesaikan 100% dan terverifikasi secara resmi dalam ekosistem kerja Yoimo Workspace.</p>
                    </div>
                </div>

                <!-- Upload Custom Documentation Photo -->
                <div class="mt-3 p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <div class="text-[11px] font-bold text-slate-700">📷 Upload Foto Dokumentasi (Opsional)</div>
                        <div class="text-[10px] text-slate-400">Foto akan langsung ikut ter-posting ke LinkedIn Anda.</div>
                    </div>
                    <input type="file" id="liMediaInput" name="media" accept=".jpg,.jpeg,.png,.webp" onchange="previewLinkedInUpload(this)"
                           class="text-[11px] text-slate-500 max-w-[200px] file:mr-2 file:py-1 file:px-2.5 file:rounded-full file:border-0 file:text-[11px] file:font-bold file:bg-blue-50 file:text-blue-700 cursor-pointer">
                </div>
            </div>

            <!-- Editable Caption Area -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-[11px] font-black uppercase text-slate-500 tracking-wider">Caption Siap Posting</label>
                    <span class="text-[10px] font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full">✓ Bisa Diedit</span>
                </div>
                <textarea id="liShareCaptionText" name="content" rows="5" required
                          class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-2xl text-xs text-slate-700 font-medium focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-hidden transition-all resize-none"></textarea>
            </div>

            <!-- Action Buttons -->
            @if($liConnected)
                <div class="flex flex-col sm:flex-row items-center gap-2 pt-1">
                    <button type="submit" id="liAutoPostBtn"
                            onclick="this.innerText='Memposting ke LinkedIn...';"
                            class="w-full sm:flex-1 py-3 px-4 bg-blue-600 hover:bg-blue-700 active:scale-[0.98] text-white text-xs font-black rounded-xl transition-all shadow-md flex items-center justify-center gap-2 cursor-pointer">
                        <span>🚀 Auto-Post Langsung ke LinkedIn</span>
                    </button>
                    <button type="button" onclick="executeLinkedInShare(true)"
                            class="w-full sm:w-auto py-3 px-3.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-all cursor-pointer">
                        Buka Manual
                    </button>
                </div>
            @else
                <div class="flex flex-col sm:flex-row items-center gap-2.5 pt-1">
                    <button type="button" onclick="executeLinkedInShare(true)"
                            class="w-full sm:flex-1 py-3 px-4 bg-blue-600 hover:bg-blue-700 active:scale-[0.98] text-white text-xs font-black rounded-xl transition-all shadow-md flex items-center justify-center gap-2 cursor-pointer">
                        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.32 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.79M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"/></svg>
                        <span>Salin Caption & Buka LinkedIn</span>
                    </button>
                    <button type="button" onclick="copyOnlyCaption()"
                            class="w-full sm:w-auto py-3 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-all cursor-pointer">
                        Salin Caption Saja
                    </button>
                </div>
                @auth
                    <p class="text-[11px] text-center text-slate-400">
                        Ingin 1-klik Auto-Post + Upload Foto?
                        <a href="{{ route('hub.configuration') }}" class="text-blue-600 font-bold hover:underline">Hubungkan LinkedIn OAuth di Konfigurasi →</a>
                    </p>
                @endauth
            @endif
        </form>
    </div>
</div>

<!-- Global Toast Notification -->
<div id="liShareToast" class="fixed bottom-6 right-6 max-w-sm w-full bg-slate-900/95 text-white border border-blue-500/40 rounded-2xl p-4 shadow-2xl backdrop-blur-md transform translate-y-24 opacity-0 transition-all duration-300 z-[10000] pointer-events-none flex items-start gap-3">
    <div class="w-8 h-8 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
    </div>
    <div class="text-xs space-y-1">
        <p id="liToastTitle" class="font-black text-blue-200">Caption LinkedIn Disalin!</p>
        <p id="liToastMsg" class="text-slate-300 leading-relaxed">Tekan <kbd class="px-1.5 py-0.5 bg-slate-800 border border-slate-700 rounded text-[10px] font-mono text-amber-300">Ctrl + V</kbd> di LinkedIn, lalu klik <strong>Post</strong>.</p>
    </div>
</div>

<script>
    let currentLinkedInShareUrl = '';

    function showLinkedInToast(title, msg) {
        const toast = document.getElementById('liShareToast');
        if (!toast) return;
        if (title) document.getElementById('liToastTitle').textContent = title;
        if (msg) document.getElementById('liToastMsg').innerHTML = msg;
        toast.classList.remove('translate-y-24', 'opacity-0');
        setTimeout(() => {
            toast.classList.add('translate-y-24', 'opacity-0');
        }, 5000);
    }

    function previewLinkedInUpload(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = (e) => {
                const imgEl = document.getElementById('liPreviewImg');
                const badgeEl = document.getElementById('liPreviewBadge');
                if (imgEl) imgEl.src = e.target.result;
                if (badgeEl) badgeEl.textContent = '📷 Foto Pilihan Anda';
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    function openLinkedInShareModal(title, subtitle, url, caption, imageUrl) {
        currentLinkedInShareUrl = url || '';

        const modal = document.getElementById('linkedInShareModal');
        const titleEl = document.getElementById('liPreviewTitle');
        const descEl = document.getElementById('liPreviewDesc');
        const captionEl = document.getElementById('liShareCaptionText');
        const imgEl = document.getElementById('liPreviewImg');
        const badgeEl = document.getElementById('liPreviewBadge');
        const domainEl = document.getElementById('liPreviewDomain');
        const shareUrlInput = document.getElementById('liAutoShareUrlInput');
        const mediaInput = document.getElementById('liMediaInput');

        if (domainEl && window.location.host) domainEl.textContent = window.location.host;
        if (titleEl) titleEl.textContent = title || 'Penyelesaian Proyek Terverifikasi';
        if (descEl) descEl.textContent = (subtitle ? subtitle + ' • ' : '') + 'Terverifikasi secara resmi dalam platform Yoimo Workspace.';
        if (captionEl) captionEl.value = caption;
        if (shareUrlInput) shareUrlInput.value = currentLinkedInShareUrl;
        if (mediaInput) mediaInput.value = '';
        if (badgeEl) badgeEl.textContent = 'Auto OG Image (1200x630)';
        if (imgEl && imageUrl) {
            imgEl.src = imageUrl;
        }

        if (modal) {
            modal.classList.remove('hidden');
        }
    }

    function closeLinkedInShareModal() {
        const modal = document.getElementById('linkedInShareModal');
        if (modal) modal.classList.add('hidden');
    }

    function copyOnlyCaption() {
        const text = document.getElementById('liShareCaptionText').value;
        navigator.clipboard.writeText(text).then(() => {
            showLinkedInToast('Caption Berhasil Disalin!', 'Silakan paste di mana saja yang Anda inginkan.');
        });
    }

    function executeLinkedInShare(openWindow = true) {
        const text = document.getElementById('liShareCaptionText').value;
        const targetUrl = currentLinkedInShareUrl || window.location.href;
        const linkedInEndpoint = `https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(targetUrl)}`;

        navigator.clipboard.writeText(text).then(() => {
            showLinkedInToast('Caption LinkedIn Siap Posting!', 'Tekan <kbd class="px-1.5 py-0.5 bg-slate-800 border border-slate-700 rounded text-[10px] font-mono text-amber-300">Ctrl + V</kbd> di LinkedIn, lalu klik <strong>Post</strong>.');
            closeLinkedInShareModal();
            if (openWindow) {
                window.open(linkedInEndpoint, '_blank', 'width=650,height=620');
            }
        }).catch(() => {
            if (openWindow) {
                window.open(linkedInEndpoint, '_blank', 'width=650,height=620');
            }
        });
    }

    function directLinkedInQuickShare(url, caption) {
        currentLinkedInShareUrl = url;
        const linkedInEndpoint = `https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(url)}`;
        navigator.clipboard.writeText(caption).then(() => {
            showLinkedInToast('Caption LinkedIn Siap Posting!', 'Tekan <kbd class="px-1.5 py-0.5 bg-slate-800 border border-slate-700 rounded text-[10px] font-mono text-amber-300">Ctrl + V</kbd> di LinkedIn, lalu klik <strong>Post</strong>.');
            window.open(linkedInEndpoint, '_blank', 'width=650,height=620');
        }).catch(() => {
            window.open(linkedInEndpoint, '_blank', 'width=650,height=620');
        });
    }
</script>
