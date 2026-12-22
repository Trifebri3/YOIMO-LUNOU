@php
    $user = Auth::user();

    $myProjects = \App\Models\Project::where('is_archived', false)
        ->where(function ($query) use ($user) {
            $query->whereJsonContains('team_matrix', ['user_id' => (string) $user->id])
                ->orWhereJsonContains('team_matrix', ['user_id' => (int) $user->id])
                ->orWhere('team_matrix', 'like', '%"user_id":' . $user->id . '%')
                ->orWhere('team_matrix', 'like', '%"user_id":"' . $user->id . '"%')
                ->orWhere('created_by', $user->id);
        })
        ->with('company')
        ->latest()
        ->get();

    $projectCompanies = $myProjects->pluck('company')->filter();
    $managedCompanies = \App\Models\CompanyProfile::where('manager_id', $user->id)->get();
    $assignedCompanies = $projectCompanies->concat($managedCompanies)->filter()->unique('id');
    $activeCompany = isset($company) ? $company : $assignedCompanies->first();

    $myPendingTasksCount = \App\Models\ProjectTask::where('assigned_to', $user->id)
        ->whereIn('status', ['Todo', 'In Progress'])
        ->count();

    $unreadChatCount = \App\Models\ProjectMessage::where('recipient_id', Auth::id())
        ->where('is_read', false)
        ->count();

    $userPoint = \App\Models\UserPoint::firstOrCreate(
        ['user_id' => $user->id],
        ['total_points' => 0, 'level' => 1, 'login_streak' => 0]
    );

    $isPrivateArea = request()->routeIs('private.*');
    $dotColors = ['bg-blue-500', 'bg-emerald-500', 'bg-amber-500', 'bg-purple-500', 'bg-rose-500', 'bg-teal-500'];
@endphp

<aside id="mobile-sidebar"
       x-data="{
           createOpen: false,
           privateOpen: {{ $isPrivateArea ? 'true' : 'false' }},
           projectsOpen: true
       }"
       class="fixed inset-y-0 left-0 z-50 w-72 xl:w-64 bg-white border-r border-slate-200/80 flex flex-col justify-between h-[100dvh] max-h-[100dvh] xl:h-screen shrink-0 font-sans hidden xl:flex xl:sticky xl:top-0 shadow-2xl xl:shadow-none overflow-hidden transition-all">

    <div class="p-4 flex-1 overflow-y-auto min-h-0 overscroll-contain space-y-5" style="-webkit-overflow-scrolling: touch; touch-action: pan-y; overscroll-behavior-y: contain;">
        <!-- Logo & Close (Mobile) -->
        <div class="flex items-center justify-between px-1 pt-1">
            <a href="{{ route('user.dashboard') }}" class="flex items-center gap-2">
                <img src="{{ asset('logopanjang.png') }}" alt="Yoimo" class="h-7 w-auto">
            </a>
            <button type="button" onclick="toggleSidebar()" class="p-1.5 text-slate-400 hover:bg-slate-100 rounded-full xl:hidden" title="Tutup Menu">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Google Calendar-Style "+ Buat" Primary Pill Button -->
        <div class="relative">
            <button type="button" @click="createOpen = !createOpen" @click.away="createOpen = false"
                    class="inline-flex items-center gap-2.5 px-5 py-3 bg-white hover:bg-slate-50 border border-slate-200 rounded-full shadow-sm hover:shadow-md text-sm font-semibold text-slate-700 transition-all cursor-pointer">
                <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/></svg>
                <span>Buat Baru</span>
                <svg class="w-3.5 h-3.5 text-slate-400 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>

            <div x-show="createOpen" x-cloak
                 class="absolute left-0 mt-2 w-56 bg-white border border-slate-200/90 rounded-2xl shadow-xl z-50 py-1.5 text-xs font-medium text-slate-700">
                <a href="{{ route('private.agenda.index') }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-50">
                    <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                    <span>Agenda & Jadwal</span>
                </a>
                <a href="{{ route('private.tasks.index') }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-50">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>Tugas Pribadi</span>
                </a>
                <a href="{{ route('private.reminders.index') }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-50">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                    <span>Pengingat (Reminder)</span>
                </a>
                <a href="{{ route('private.notes.index') }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-50">
                    <span class="w-2 h-2 rounded-full bg-purple-500"></span>
                    <span>Catatan Cepat</span>
                </a>
                @if($user->canAccessConnect())
                    <div class="my-1 border-t border-slate-100"></div>
                    <a href="{{ route('connect.revisions.index') }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-emerald-50 text-[#144D29] font-semibold">
                        <span class="w-2 h-2 rounded-full bg-[#144D29]"></span>
                        <span>Laporan YOIN Connect</span>
                    </a>
                @endif
            </div>
        </div>

        <!-- Compact Company Switcher (Only if user has companies) -->
        @if($assignedCompanies->count() > 0)
            <div class="relative" id="userWorkspaceDropdownContainer">
                <button type="button" onclick="toggleUserWorkspaceDropdown()"
                        class="w-full flex items-center justify-between px-3 py-2 bg-slate-50 hover:bg-slate-100 border border-slate-200/70 rounded-xl text-xs font-semibold text-slate-700 transition-colors cursor-pointer">
                    <div class="flex items-center gap-2 truncate">
                        <span class="w-2 h-2 rounded-full bg-indigo-500 shrink-0"></span>
                        <span class="truncate">{{ $activeCompany->company_name ?? 'Pilih Perusahaan' }}</span>
                    </div>
                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform duration-200" id="userDropdownArrow" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div id="userWorkspaceDropdownMenu" class="hidden absolute top-full left-0 right-0 mt-1.5 bg-white border border-slate-200 rounded-xl shadow-lg z-50 p-1.5 space-y-0.5">
                    @foreach($assignedCompanies as $item)
                        <a href="{{ route('user.company.workspace', $item->id) }}"
                           class="flex items-center justify-between px-3 py-2 rounded-lg text-xs font-medium {{ ($activeCompany && $activeCompany->id === $item->id) ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                            <span class="truncate">{{ $item->company_name }}</span>
                            @if($activeCompany && $activeCompany->id === $item->id)
                                <span class="w-1.5 h-1.5 rounded-full bg-indigo-600"></span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- 1. UTAMA ANGGOTA (1. Tugas, 2. To-Do List, 3. Agenda, 4. Catatan, 5. Chat) -->
        <nav class="space-y-0.5">
            <a href="{{ route('user.dashboard') }}"
               class="flex items-center justify-between px-3 py-2 rounded-full text-[13px] font-medium transition-colors {{ request()->routeIs('user.dashboard') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                <span class="flex items-center gap-3">
                    <svg class="w-4 h-4 {{ request()->routeIs('user.dashboard') ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    <span>Tugas Saya</span>
                </span>
                @if($myPendingTasksCount > 0)
                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">{{ $myPendingTasksCount }}</span>
                @endif
            </a>

            <a href="{{ route('private.tasks.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-full text-[13px] font-medium transition-colors {{ request()->routeIs('private.tasks.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                <svg class="w-4 h-4 {{ request()->routeIs('private.tasks.*') ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>To-Do List</span>
            </a>

            <a href="{{ route('private.agenda.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-full text-[13px] font-medium transition-colors {{ request()->routeIs('private.agenda.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                <svg class="w-4 h-4 {{ request()->routeIs('private.agenda.*') ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <span>Agenda & Kalender</span>
            </a>

            <a href="{{ route('private.notes.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-full text-[13px] font-medium transition-colors {{ request()->routeIs('private.notes.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                <svg class="w-4 h-4 {{ request()->routeIs('private.notes.*') ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                <span>Catatan Harian</span>
            </a>

            <a href="{{ route('chat.index') }}"
               class="flex items-center justify-between px-3 py-2 rounded-full text-[13px] font-medium transition-colors {{ request()->routeIs('chat.index') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                <span class="flex items-center gap-3">
                    <svg class="w-4 h-4 {{ request()->routeIs('chat.index') ? 'text-indigo-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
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

        <!-- 2. AREA PRIBADI (Collapsible Accordion — Clean & Uncluttered!) -->
        <div class="pt-2 border-t border-slate-100">
            <button type="button" @click="privateOpen = !privateOpen"
                    class="w-full flex items-center justify-between px-3 py-1.5 text-xs font-semibold text-slate-500 hover:text-slate-800 rounded-lg cursor-pointer">
                <span>Area Pribadi</span>
                <svg :class="privateOpen ? 'rotate-180' : ''" class="w-3.5 h-3.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>

            <nav x-show="privateOpen" x-cloak class="mt-1 space-y-0.5">
                <a href="{{ route('private.overview') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-full text-xs font-medium {{ request()->routeIs('private.overview') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span><span>Ringkasan Pribadi</span>
                </a>
                <a href="{{ route('private.agenda.index') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-full text-xs font-medium {{ request()->routeIs('private.agenda.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span><span>Kalender & Agenda</span>
                </a>
                <a href="{{ route('private.reminders.index') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-full text-xs font-medium {{ request()->routeIs('private.reminders.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span><span>Reminder</span>
                </a>
                <a href="{{ route('private.tasks.index') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-full text-xs font-medium {{ request()->routeIs('private.tasks.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span><span>Personal Tasks</span>
                </a>
                <a href="{{ route('private.notes.index') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-full text-xs font-medium {{ request()->routeIs('private.notes.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span class="w-1.5 h-1.5 rounded-full bg-purple-500"></span><span>Catatan & Q&A</span>
                </a>
                <a href="{{ route('private.travel.index') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-full text-xs font-medium {{ request()->routeIs('private.travel.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span class="w-1.5 h-1.5 rounded-full bg-cyan-500"></span><span>Travel Planner</span>
                </a>
                <a href="{{ route('private.finance.index') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-full text-xs font-medium {{ request()->routeIs('private.finance.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span class="w-1.5 h-1.5 rounded-full bg-teal-500"></span><span>Personal Finance</span>
                </a>
                <a href="{{ route('private.email.index') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-full text-xs font-medium {{ request()->routeIs('private.email.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span><span>Email Center</span>
                </a>
                <a href="{{ route('private.settings.index') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-full text-xs font-medium {{ request()->routeIs('private.settings.*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span><span>Pengaturan Privat</span>
                </a>
            </nav>
        </div>

        <!-- 3. PROYEK SAYA (Google Calendar "My Calendars" Style!) -->
        <div class="pt-2 border-t border-slate-100">
            <button type="button" @click="projectsOpen = !projectsOpen"
                    class="w-full flex items-center justify-between px-3 py-1.5 text-xs font-semibold text-slate-500 hover:text-slate-800 rounded-lg cursor-pointer">
                <span>Proyek Saya ({{ $myProjects->count() }})</span>
                <svg :class="projectsOpen ? 'rotate-180' : ''" class="w-3.5 h-3.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>

            <div x-show="projectsOpen" class="mt-1 space-y-0.5">
                @forelse($myProjects as $idx => $pj)
                    @php
                        $isCurrentProject = request()->routeIs('user.projects.show') && request()->route('project') && request()->route('project')->id == $pj->id;
                        $dot = $dotColors[$idx % count($dotColors)];
                    @endphp
                    <a href="{{ route('user.projects.show', $pj->id) }}"
                       class="flex items-center gap-2.5 px-3 py-1.5 rounded-full text-xs truncate transition-colors {{ $isCurrentProject ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-600 hover:bg-slate-100 font-medium' }}">
                        <span class="w-2.5 h-2.5 rounded-sm {{ $dot }} shrink-0"></span>
                        <span class="truncate">{{ $pj->name }}</span>
                    </a>
                @empty
                    <span class="text-xs text-slate-400 px-3 py-1 block">Belum ada proyek aktif</span>
                @endforelse
            </div>
        </div>

        <!-- Compact Utility Links: Hub Operasional & Konfigurasi -->
        <div class="pt-2 border-t border-slate-100 space-y-0.5">
            <a href="{{ route('hub.operational') }}"
               class="flex items-center gap-2.5 px-3 py-1.5 rounded-full text-xs font-medium {{ request()->routeIs('hub.operational*') ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-500 hover:bg-slate-100 hover:text-slate-800' }}">
                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                <span>Hub Operasional & LinkedIn</span>
            </a>
            <a href="{{ route('hub.configuration') }}"
               class="flex items-center gap-2.5 px-3 py-1.5 rounded-full text-xs font-medium {{ request()->routeIs('hub.configuration*') ? 'bg-indigo-50 text-indigo-700 font-semibold' : 'text-slate-500 hover:bg-slate-100 hover:text-slate-800' }}">
                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <span>Konfigurasi AI & LinkedIn</span>
            </a>
            @if($activeCompany && $activeCompany->slug && $activeCompany->is_published)
                <a href="{{ route('public.company.show', $activeCompany->slug) }}" target="_blank"
                   class="flex items-center justify-between px-3 py-1.5 rounded-full text-xs font-medium text-slate-500 hover:bg-slate-100 hover:text-slate-800">
                    <span class="flex items-center gap-2.5">
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9"/></svg>
                        <span>Portofolio Publik</span>
                    </span>
                    <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                </a>
            @endif
        </div>
    </div>

    <!-- Clean Compact Footer: Profile + Level Pill + Logout -->
    <div class="p-3.5 border-t border-slate-100 shrink-0 bg-white">
        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 min-w-0 hover:opacity-80 transition-opacity">
                @if($user->avatar)
                    <img src="{{ asset('storage/' . $user->avatar) }}" alt="Avatar" class="w-8 h-8 rounded-full object-cover ring-1 ring-slate-200 shrink-0">
                @else
                    <div class="w-8 h-8 rounded-full bg-indigo-600 text-white font-bold text-xs flex items-center justify-center shrink-0">
                        {{ strtoupper(substr($user->name, 0, 2)) }}
                    </div>
                @endif
                <div class="truncate">
                    <div class="text-xs font-semibold text-slate-800 truncate">{{ $user->name }}</div>
                    <div class="text-[10px] text-slate-400 font-medium">Lvl {{ $userPoint->level }} · {{ $userPoint->total_points }} XP</div>
                </div>
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-full transition-colors cursor-pointer" title="Keluar">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                </button>
            </form>
        </div>
    </div>
</aside>

<script>
    function toggleUserWorkspaceDropdown() {
        const menu = document.getElementById('userWorkspaceDropdownMenu');
        const arrow = document.getElementById('userDropdownArrow');
        if (menu) {
            menu.classList.toggle('hidden');
            if (arrow) arrow.classList.toggle('rotate-180');
        }
    }

    document.addEventListener('click', function(e) {
        const container = document.getElementById('userWorkspaceDropdownContainer');
        const menu = document.getElementById('userWorkspaceDropdownMenu');
        const arrow = document.getElementById('userDropdownArrow');
        if (container && !container.contains(e.target)) {
            if (menu && !menu.classList.contains('hidden')) {
                menu.classList.add('hidden');
                if (arrow) arrow.classList.remove('rotate-180');
            }
        }
    });
</script>
