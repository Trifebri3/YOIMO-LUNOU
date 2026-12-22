@php
    $user = Auth::user();
    $assignedCompanies = \App\Models\CompanyProfile::where('manager_id', $user->id)->get();

    $activeCompany = isset($company)
        ? $company
        : (isset($project) && $project->company ? $project->company : $assignedCompanies->first());

    $companyProjects = $activeCompany
        ? \App\Models\Project::where('company_profile_id', $activeCompany->id)
            ->where('is_archived', false)
            ->whereNotIn('status', ['Completed', 'UAT'])
            ->latest()
            ->take(8)
            ->get()
        : collect();

    $companyUatCount = $activeCompany
        ? \App\Models\Project::where('company_profile_id', $activeCompany->id)->where('status', 'UAT')->count()
        : 0;
    $companyCompletedCount = $activeCompany
        ? \App\Models\Project::where('company_profile_id', $activeCompany->id)->where('status', 'Completed')->count()
        : 0;

    $unreadChatCount = \App\Models\ProjectMessage::where('recipient_id', Auth::id())
        ->where('is_read', false)
        ->count();

    $userPoint = \App\Models\UserPoint::firstOrCreate(
        ['user_id' => $user->id],
        ['total_points' => 0, 'level' => 1, 'login_streak' => 0]
    );

    $dotColors = ['bg-emerald-500', 'bg-blue-500', 'bg-amber-500', 'bg-purple-500', 'bg-rose-500', 'bg-teal-500'];
@endphp

<aside id="mobile-sidebar"
       x-data="{ projectsOpen: true, archiveOpen: false }"
       class="fixed inset-y-0 left-0 z-50 w-72 xl:w-64 bg-white border-r border-slate-200/80 flex flex-col justify-between h-[100dvh] max-h-[100dvh] xl:h-screen shrink-0 font-sans hidden xl:flex xl:sticky xl:top-0 shadow-2xl xl:shadow-none overflow-hidden transition-all">

    <div class="p-4 flex-1 overflow-y-auto min-h-0 overscroll-contain space-y-5" style="-webkit-overflow-scrolling: touch; touch-action: pan-y; overscroll-behavior-y: contain;">
        <!-- Logo -->
        <div class="flex items-center justify-between px-1 pt-1">
            <a href="{{ route('management.dashboard') }}" class="flex items-center gap-2">
                <img src="{{ asset('logopanjang.png') }}" alt="Yoimo" class="h-7 w-auto">
            </a>
            <button type="button" onclick="toggleSidebar()" class="p-1.5 text-slate-400 hover:bg-slate-100 rounded-full xl:hidden" title="Tutup Menu">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Google Calendar-Style "+ Proyek Baru" Pill Button -->
        @if($activeCompany)
            <div>
                <a href="{{ route('management.projects.create', ['company_id' => $activeCompany->id]) }}"
                   class="inline-flex items-center gap-2.5 px-5 py-3 bg-white hover:bg-slate-50 border border-slate-200 rounded-full shadow-sm hover:shadow-md text-sm font-semibold text-slate-700 transition-all">
                    <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/></svg>
                    <span>Proyek Baru</span>
                </a>
            </div>
        @endif

        <!-- Compact Company Switcher -->
        <div class="relative" id="workspaceDropdownContainer">
            @if($assignedCompanies->count() > 0)
                <button type="button" onclick="toggleWorkspaceDropdown()"
                        class="w-full flex items-center justify-between px-3 py-2 bg-slate-50 hover:bg-slate-100 border border-slate-200/70 rounded-xl text-xs font-semibold text-slate-700 transition-colors cursor-pointer">
                    <div class="flex items-center gap-2 truncate">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                        <span class="truncate">{{ $activeCompany->company_name ?? 'Pilih Company' }}</span>
                    </div>
                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform duration-200" id="dropdownArrow" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div id="workspaceDropdownMenu" class="hidden absolute top-full left-0 right-0 mt-1.5 bg-white border border-slate-200 rounded-xl shadow-lg z-50 p-1.5 space-y-0.5">
                    @foreach($assignedCompanies as $item)
                        <a href="{{ route('management.company.workspace', $item->id) }}"
                           class="flex items-center justify-between px-3 py-2 rounded-lg text-xs font-medium {{ ($activeCompany && $activeCompany->id === $item->id) ? 'bg-emerald-50 text-emerald-800 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                            <span class="truncate">{{ $item->company_name }}</span>
                            @if($activeCompany && $activeCompany->id === $item->id)
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @else
                <div class="px-3 py-2 bg-slate-50 border border-dashed border-slate-200 rounded-xl text-xs text-slate-400">
                    Belum ditugaskan company
                </div>
            @endif
        </div>

        <!-- 1. UTAMA -->
        <nav class="space-y-0.5">
            <a href="{{ route('management.dashboard') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-full text-[13px] font-medium transition-colors {{ request()->routeIs('management.dashboard') ? 'bg-emerald-50 text-emerald-800 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                <svg class="w-4 h-4 {{ request()->routeIs('management.dashboard') ? 'text-emerald-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span>Dashboard</span>
            </a>

            @if($activeCompany)
                <a href="{{ route('management.company.workspace', $activeCompany->id) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-full text-[13px] font-medium transition-colors {{ request()->routeIs('management.company.workspace') ? 'bg-emerald-50 text-emerald-800 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                    <svg class="w-4 h-4 {{ request()->routeIs('management.company.workspace') ? 'text-emerald-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    <span>Ruang Perusahaan</span>
                </a>
            @endif

            <a href="{{ route('chat.index') }}"
               class="flex items-center justify-between px-3 py-2 rounded-full text-[13px] font-medium transition-colors {{ request()->routeIs('chat.index') ? 'bg-emerald-50 text-emerald-800 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                <span class="flex items-center gap-3">
                    <svg class="w-4 h-4 {{ request()->routeIs('chat.index') ? 'text-emerald-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                    <span>Chat Tim</span>
                </span>
                @if($unreadChatCount > 0)
                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-rose-500 text-white">{{ $unreadChatCount }}</span>
                @endif
            </a>

            <a href="{{ route('hub.linkedin.index') }}"
               class="flex items-center justify-between px-3 py-2 rounded-full text-[13px] font-semibold transition-colors {{ request()->routeIs('hub.linkedin.*') ? 'bg-blue-50 text-blue-700' : 'text-slate-700 hover:bg-slate-100' }}">
                <span class="flex items-center gap-3">
                    <svg class="w-4 h-4 {{ request()->routeIs('hub.linkedin.*') ? 'text-blue-600' : 'text-blue-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                    <span>Posting LinkedIn</span>
                </span>
                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-blue-50 text-blue-700">AI</span>
            </a>

            @if($user->canAccessConnect())
                <a href="{{ route('connect.dashboard') }}"
                   class="flex items-center justify-between px-3 py-2 rounded-full text-[13px] font-semibold transition-colors {{ request()->routeIs('connect.*') ? 'bg-[#144D29] text-white' : 'text-[#144D29] hover:bg-emerald-50' }}">
                    <span class="flex items-center gap-3">
                        <span class="w-2 h-2 rounded-full bg-[#144D29] ml-1"></span>
                        <span>YOIN Connect</span>
                    </span>
                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-emerald-100 text-[#144D29]">BOT</span>
                </a>
            @endif
        </nav>

        <!-- 2. PROYEK BERJALAN (Google Calendar "My Calendars" Style) -->
        <div class="pt-2 border-t border-slate-100">
            <button type="button" @click="projectsOpen = !projectsOpen"
                    class="w-full flex items-center justify-between px-3 py-1.5 text-xs font-semibold text-slate-500 hover:text-slate-800 rounded-lg cursor-pointer">
                <span>Proyek Berjalan ({{ $companyProjects->count() }})</span>
                <svg :class="projectsOpen ? 'rotate-180' : ''" class="w-3.5 h-3.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>

            <div x-show="projectsOpen" class="mt-1 space-y-0.5">
                @forelse($companyProjects as $idx => $sp)
                    @php
                        $isProjectActive = request()->routeIs('management.projects.show') && request()->route('project') && request()->route('project')->id == $sp->id;
                        $dot = $dotColors[$idx % count($dotColors)];
                    @endphp
                    <a href="{{ route('management.projects.show', $sp->id) }}"
                       class="flex items-center gap-2.5 px-3 py-1.5 rounded-full text-xs truncate transition-colors {{ $isProjectActive ? 'bg-emerald-50 text-emerald-800 font-semibold' : 'text-slate-600 hover:bg-slate-100 font-medium' }}">
                        <span class="w-2.5 h-2.5 rounded-sm {{ $dot }} shrink-0"></span>
                        <span class="truncate">{{ $sp->name }}</span>
                    </a>
                @empty
                    <span class="text-xs text-slate-400 px-3 py-1 block">Tidak ada proyek aktif</span>
                @endforelse
            </div>
        </div>

        <!-- 3. ARSIP (Collapsible) -->
        <div class="pt-2 border-t border-slate-100">
            <button type="button" @click="archiveOpen = !archiveOpen"
                    class="w-full flex items-center justify-between px-3 py-1.5 text-xs font-semibold text-slate-500 hover:text-slate-800 rounded-lg cursor-pointer">
                <span>Arsip Proyek</span>
                <svg :class="archiveOpen ? 'rotate-180' : ''" class="w-3.5 h-3.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>
            <div x-show="archiveOpen" x-cloak class="mt-1 space-y-0.5">
                <a href="{{ route('management.projects.index', ['filter' => 'uat']) }}"
                   class="flex items-center justify-between px-3 py-1.5 rounded-full text-xs font-medium text-slate-600 hover:bg-slate-100">
                    <span>Arsip UAT</span>
                    <span class="text-[10px] font-semibold text-slate-400">{{ $companyUatCount }}</span>
                </a>
                <a href="{{ route('management.projects.index', ['filter' => 'completed']) }}"
                   class="flex items-center justify-between px-3 py-1.5 rounded-full text-xs font-medium text-slate-600 hover:bg-slate-100">
                    <span>Arsip Selesai</span>
                    <span class="text-[10px] font-semibold text-slate-400">{{ $companyCompletedCount }}</span>
                </a>
            </div>
        </div>

        <!-- Compact Utilities: Hub Operasional & Konfigurasi -->
        <div class="pt-2 border-t border-slate-100 space-y-0.5">
            <a href="{{ route('hub.operational') }}"
               class="flex items-center gap-2.5 px-3 py-1.5 rounded-full text-xs font-medium {{ request()->routeIs('hub.operational*') ? 'bg-emerald-50 text-emerald-800 font-semibold' : 'text-slate-500 hover:bg-slate-100' }}">
                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                <span>Hub Operasional & LinkedIn</span>
            </a>
            <a href="{{ route('hub.configuration') }}"
               class="flex items-center gap-2.5 px-3 py-1.5 rounded-full text-xs font-medium {{ request()->routeIs('hub.configuration*') ? 'bg-emerald-50 text-emerald-800 font-semibold' : 'text-slate-500 hover:bg-slate-100' }}">
                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <span>Konfigurasi AI & LinkedIn</span>
            </a>
            @if($activeCompany && $activeCompany->slug && $activeCompany->is_published)
                <a href="{{ route('public.company.show', $activeCompany->slug) }}" target="_blank"
                   class="flex items-center justify-between px-3 py-1.5 rounded-full text-xs font-medium text-slate-500 hover:bg-slate-100">
                    <span>Portofolio Publik</span>
                    <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                </a>
            @endif
        </div>
    </div>

    <!-- Compact Footer -->
    <div class="p-3.5 border-t border-slate-100 shrink-0 bg-white">
        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 min-w-0 hover:opacity-80 transition-opacity">
            @if(Auth::user()->avatar)
                <img src="{{ asset('storage/' . Auth::user()->avatar) }}" alt="Avatar" class="w-8 h-8 rounded-full object-cover ring-1 ring-slate-200 shrink-0">
            @else
                <div class="w-8 h-8 rounded-full bg-emerald-600 text-white font-bold text-xs flex items-center justify-center shrink-0">
                    {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                </div>
            @endif
            <div class="truncate">
                <div class="text-xs font-semibold text-slate-800 truncate">{{ Auth::user()->name }}</div>
                <div class="text-[10px] text-slate-400 font-medium">Lvl {{ $userPoint->level }} · {{ Auth::user()->position ?? 'Management' }}</div>
            </div>
        </a>
    </div>
</aside>

<script>
    function toggleWorkspaceDropdown() {
        const menu = document.getElementById('workspaceDropdownMenu');
        const arrow = document.getElementById('dropdownArrow');
        if (menu) {
            menu.classList.toggle('hidden');
            if (arrow) arrow.classList.toggle('rotate-180');
        }
    }

    document.addEventListener('click', function(e) {
        const container = document.getElementById('workspaceDropdownContainer');
        const menu = document.getElementById('workspaceDropdownMenu');
        const arrow = document.getElementById('dropdownArrow');
        if (container && !container.contains(e.target)) {
            if (menu && !menu.classList.contains('hidden')) {
                menu.classList.add('hidden');
                if (arrow) arrow.classList.remove('rotate-180');
            }
        }
    });
</script>
