<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $overview['name'] }} - Showcase Proyek & Solusi Digital | {{ $overview['company_name'] }}</title>
    <meta name="description" content="Ringkasan eksekutif proyek {{ $overview['name'] }} ({{ $overview['category'] }}). Mengulas tantangan masalah operasional, strategi solusi teknologi, dan capaian progres kerja.">

    <!-- Open Graph / LinkedIn / Facebook -->
    <meta property="og:type" content="article">
    <meta property="og:url" content="{{ $overview['share_url'] }}">
    <meta property="og:title" content="Showcase Proyek: {{ $overview['name'] }} | {{ $overview['company_name'] }}">
    <meta property="og:description" content="Tinjau ringkasan masalah dan solusi proyek {{ $overview['name'] }} ({{ $overview['category'] }}). Tahap: {{ $overview['current_stage'] }} • Progres: {{ $overview['progress_percentage'] }}%.">
    @if(!empty($overview['cover_image']))
        <meta property="og:image" content="{{ filter_var($overview['cover_image'], FILTER_VALIDATE_URL) ? $overview['cover_image'] : asset('storage/' . $overview['cover_image']) }}">
    @else
        <meta property="og:image" content="{{ asset('icon/11.png') }}">
    @endif
    <meta property="og:site_name" content="{{ $overview['company_name'] }} - Yoimo Workspace">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="{{ $overview['share_url'] }}">
    <meta name="twitter:title" content="Showcase Proyek: {{ $overview['name'] }} | {{ $overview['company_name'] }}">
    <meta name="twitter:description" content="Tinjau ringkasan masalah dan solusi proyek {{ $overview['name'] }} ({{ $overview['category'] }}).">
    @if(!empty($overview['cover_image']))
        <meta name="twitter:image" content="{{ filter_var($overview['cover_image'], FILTER_VALIDATE_URL) ? $overview['cover_image'] : asset('storage/' . $overview['cover_image']) }}">
    @else
        <meta name="twitter:image" content="{{ asset('icon/11.png') }}">
    @endif

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('icon/11.png') }}">

    <!-- Typography & Tailwind -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#eef2ff',
                            100: '#e0e7ff',
                            200: '#c7d2fe',
                            300: '#a5b4fc',
                            400: '#818cf8',
                            500: '#6366f1',
                            600: '#4f46e5',
                            700: '#4338ca',
                            800: '#3730a3',
                            900: '#312e81',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        .radial-glow {
            background: radial-gradient(circle at 50% 0%, rgba(99, 102, 241, 0.15) 0%, rgba(248, 250, 252, 0) 70%);
        }
    </style>
</head>
<body class="bg-slate-50 font-sans text-slate-800 antialiased min-h-screen selection:bg-indigo-500 selection:text-white flex flex-col justify-between">

    <!-- Top Navigation Header -->
    <header class="bg-white/90 backdrop-blur-md border-b border-slate-200/80 sticky top-0 z-40">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-black text-sm shadow-sm shadow-indigo-200">
                    <img src="{{ asset('icon/11.png') }}" class="w-5 h-5 object-contain invert brightness-0" alt="Logo" onerror="this.src='{{ asset('icon/11.png') }}'">
                </div>
                <div>
                    <span class="text-xs font-black tracking-tight text-slate-900 block leading-tight">PROJECT SHOWCASE</span>
                    <span class="text-[10px] font-semibold text-slate-400 block tracking-wide">Ringkasan Masalah & Solusi Publik</span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/60 shadow-2xs">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    Verified Public Overview
                </span>
            </div>
        </div>
    </header>

    <!-- Main Content Area -->
    <main class="radial-glow flex-1 py-10 px-4 sm:px-6">
        <div class="max-w-4xl mx-auto space-y-8">

            <!-- 1. Hero Card: Project Title & Quick Stats -->
            <section class="bg-white border border-slate-200/80 rounded-3xl p-6 sm:p-10 shadow-sm relative overflow-hidden">
                <div class="absolute -right-16 -top-16 w-56 h-56 bg-indigo-100/40 rounded-full blur-3xl pointer-events-none"></div>

                <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 relative z-10">
                    <div class="space-y-3 max-w-2xl">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-3 py-1 bg-indigo-50 border border-indigo-100 text-indigo-700 rounded-xl text-[10px] font-black uppercase tracking-wider">
                                {{ $overview['category'] }}
                            </span>
                            <span class="px-3 py-1 bg-slate-100 text-slate-600 rounded-xl text-[10px] font-bold">
                                Tahap: <strong class="text-slate-900">{{ $overview['current_stage'] }}</strong>
                            </span>
                            <span class="px-3 py-1 bg-emerald-50 text-emerald-700 rounded-xl text-[10px] font-bold">
                                Status: {{ $overview['status'] }}
                            </span>
                        </div>

                        <h1 class="text-2xl sm:text-4xl font-black text-slate-900 tracking-tight leading-tight">
                            {{ $overview['name'] }}
                        </h1>

                        <p class="text-sm text-slate-600 font-medium leading-relaxed">
                            {{ $overview['short_description'] }}
                        </p>

                        <div class="pt-1 text-xs text-slate-400 font-semibold flex items-center gap-2">
                            <span>Oleh: <strong class="text-slate-700">{{ $overview['company_name'] }}</strong></span>
                            <span>•</span>
                            <span>Lead: <strong class="text-slate-700">{{ $overview['creator_name'] }}</strong></span>
                        </div>
                    </div>

                    <!-- Progress Ring Card -->
                    <div class="shrink-0 flex sm:flex-col items-center justify-center p-5 bg-gradient-to-b from-slate-50 to-indigo-50/40 border border-slate-200/70 rounded-2xl shadow-xs text-center min-w-[140px]">
                        <div class="relative w-16 h-16 flex items-center justify-center">
                            <svg class="w-16 h-16 -rotate-90 transform" viewBox="0 0 44 44">
                                <circle cx="22" cy="22" r="18" class="text-slate-200" stroke-width="4" stroke="currentColor" fill="transparent" />
                                <circle cx="22" cy="22" r="18" class="text-indigo-600 transition-all duration-700 ease-out" stroke-width="4" 
                                        stroke-dasharray="113.1" 
                                        stroke-dashoffset="{{ 113.1 - (113.1 * (min(100, max(0, $overview['progress_percentage'])) / 100)) }}" 
                                        stroke-linecap="round" stroke="currentColor" fill="transparent" />
                            </svg>
                            <span class="absolute font-black text-xs text-indigo-950">{{ $overview['progress_percentage'] }}%</span>
                        </div>
                        <div class="mt-2 text-center sm:text-center ml-3 sm:ml-0">
                            <span class="text-[9px] font-black uppercase tracking-wider text-slate-400 block">CAPAIAN PROGRES</span>
                            <span class="text-xs font-bold text-slate-700 block">Tahap {{ $overview['current_stage'] }}</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 2. Dual Pillars: MASALAH (The Challenge) & SOLUSI (The Approach) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                
                <!-- MASALAH / TANTANGAN -->
                <div class="bg-white border border-slate-200/80 rounded-3xl p-6 sm:p-7 shadow-sm space-y-4 hover:border-amber-200 transition-all group">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-amber-50 border border-amber-100 flex items-center justify-center text-amber-600 shrink-0 group-hover:scale-105 transition-transform">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                        </div>
                        <div>
                            <span class="text-[10px] font-black text-amber-700 uppercase tracking-widest block">TANTANGAN UTAMA</span>
                            <h2 class="text-base font-black text-slate-900 tracking-tight">Masalah yang Dihadapi</h2>
                        </div>
                    </div>

                    <div class="text-xs sm:text-sm text-slate-600 font-medium leading-relaxed bg-amber-50/30 border border-amber-100/60 rounded-2xl p-4">
                        {{ $overview['problem_statement'] }}
                    </div>
                </div>

                <!-- SOLUSI / PENDEKATAN -->
                <div class="bg-white border border-slate-200/80 rounded-3xl p-6 sm:p-7 shadow-sm space-y-4 hover:border-indigo-200 transition-all group">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-indigo-600 shrink-0 group-hover:scale-105 transition-transform">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                            </svg>
                        </div>
                        <div>
                            <span class="text-[10px] font-black text-indigo-700 uppercase tracking-widest block">PENDEKATAN INOVATIF</span>
                            <h2 class="text-base font-black text-slate-900 tracking-tight">Solusi yang Dikembangkan</h2>
                        </div>
                    </div>

                    <div class="text-xs sm:text-sm text-slate-600 font-medium leading-relaxed bg-indigo-50/30 border border-indigo-100/60 rounded-2xl p-4">
                        {{ $overview['solution_statement'] }}
                    </div>
                </div>

            </div>

            <!-- 3. HASIL / DAMPAK (Key Value Delivered) -->
            <section class="bg-white border border-slate-200/80 rounded-3xl p-6 sm:p-8 shadow-sm space-y-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-600 shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div>
                        <span class="text-[10px] font-black text-emerald-700 uppercase tracking-widest block">DAMPAK & NILAI TAMBAH</span>
                        <h2 class="text-base font-black text-slate-900 tracking-tight">Hasil yang Dicapai</h2>
                    </div>
                </div>

                <p class="text-xs sm:text-sm text-slate-600 font-medium leading-relaxed bg-slate-50 border border-slate-100 rounded-2xl p-4">
                    {{ $overview['result_statement'] }}
                </p>
            </section>

            <!-- 4. TECH STACK & CAPABILITIES -->
            <section class="bg-white border border-slate-200/80 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">
                <div>
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-400">Kompetensi & Teknologi</h3>
                    <p class="text-sm font-bold text-slate-800 mt-0.5">Teknologi dan cakupan layanan pengerjaan proyek</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Tech Stacks -->
                    <div class="space-y-2">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Teknologi Terpilih</span>
                        <div class="flex flex-wrap gap-2">
                            @foreach($overview['tech_stacks'] as $tech)
                                <span class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors">
                                    {{ $tech }}
                                </span>
                            @endforeach
                        </div>
                    </div>

                    <!-- Services Rendered -->
                    <div class="space-y-2">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Layanan & Disiplin Kerja</span>
                        <div class="flex flex-wrap gap-2">
                            @foreach($overview['services_rendered'] as $service)
                                <span class="px-3 py-1.5 bg-indigo-50 border border-indigo-100 text-indigo-700 text-xs font-bold rounded-xl">
                                    {{ $service }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>

            <!-- 5. Security & Privacy Notice Card (Peace of Mind) -->
            <div class="p-4 bg-slate-100/80 border border-slate-200 rounded-2xl flex items-center gap-3 text-xs text-slate-500 font-medium">
                <svg class="w-5 h-5 text-indigo-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
                <span>
                    <strong>Keamanan & Privasi Terjamin:</strong> Halaman ini merupakan ringkasan eksekutif publik yang bersifat <em>read-only</em>. Seluruh berkas rahasia, sesi internal, catatan UAT, dan ruang diskusi klien disimpan secara terenkripsi dan tidak dipublikasikan.
                </span>
            </div>

            <!-- 6. Share & Actions Section -->
            <section class="bg-gradient-to-r from-indigo-900 via-indigo-800 to-slate-900 rounded-3xl p-6 sm:p-8 text-white shadow-xl flex flex-col sm:flex-row items-center justify-between gap-6">
                <div class="space-y-1 text-center sm:text-left">
                    <h3 class="text-lg font-black tracking-tight">Suka dengan Ringkasan Proyek Ini?</h3>
                    <p class="text-xs text-indigo-200 font-medium">Bagikan studi kasus dan solusi proyek ini langsung ke jaringan profesional Anda.</p>
                </div>

                <div class="flex flex-wrap items-center justify-center gap-3 shrink-0">
                    <!-- Share to LinkedIn Button -->
                    @php
                        $linkedInShareUrl = 'https://www.linkedin.com/sharing/share-offsite/?url=' . urlencode($overview['share_url']);
                    @endphp
                    <a href="{{ $linkedInShareUrl }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-2 px-5 py-3 bg-[#0a66c2] hover:bg-[#084e96] text-white rounded-2xl text-xs font-bold shadow-md hover:shadow-lg transition-all transform hover:-translate-y-0.5 cursor-pointer">
                        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24">
                            <path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"/>
                        </svg>
                        <span>Bagikan ke LinkedIn</span>
                    </a>

                    <!-- Copy Link Button -->
                    <button type="button" onclick="copyShowcaseLink()" id="btnCopyShowcase"
                            class="inline-flex items-center gap-2 px-4 py-3 bg-white/10 hover:bg-white/20 border border-white/20 text-white rounded-2xl text-xs font-bold transition-all cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"/>
                        </svg>
                        <span id="labelCopyShowcase">Salin Tautan</span>
                    </button>
                </div>
            </section>

        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 py-6 text-center text-xs text-slate-400 font-semibold">
        <p>&copy; {{ date('Y') }} {{ $overview['company_name'] }} • Powered by Yoimo Workspace Ecosystem.</p>
    </footer>

    <script>
        function copyShowcaseLink() {
            navigator.clipboard.writeText("{{ $overview['share_url'] }}").then(() => {
                const label = document.getElementById('labelCopyShowcase');
                const prev = label.innerText;
                label.innerText = 'Tersalin!';
                setTimeout(() => label.innerText = prev, 2000);
            });
        }
    </script>
</body>
</html>
