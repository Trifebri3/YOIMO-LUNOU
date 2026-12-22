<!-- Role-Aware Clean Bottom Navigation Bar for Mobile & Tablet (xl:hidden) -->
@php
    $isSuperAdminArea = request()->is('superadmin*');
    $isMgmtArea = request()->is('management*');
    $isChat = request()->routeIs('chat.*');
@endphp

<nav id="mobile_bottom_nav" class="fixed bottom-0 inset-x-0 bg-white/95 backdrop-blur-md border-t border-slate-200/80 z-40 flex items-center justify-around py-2 px-2 sm:px-6 xl:hidden shadow-[0_-4px_20px_rgba(0,0,0,0.05)] font-sans select-none">

    @if($isSuperAdminArea)
        {{-- ================= SUPER ADMIN MODE ================= --}}
        <a href="{{ route('superadmin.dashboard') }}"
           class="flex flex-col items-center justify-center min-w-[58px] py-1 {{ request()->routeIs('superadmin.dashboard') ? 'text-emerald-700 font-bold' : 'text-slate-500' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            <span class="text-[10px] mt-0.5">Dashboard</span>
        </a>

        <a href="{{ route('superadmin.users.index') }}"
           class="flex flex-col items-center justify-center min-w-[58px] py-1 {{ request()->routeIs('superadmin.users.*') ? 'text-emerald-700 font-bold' : 'text-slate-500' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            <span class="text-[10px] mt-0.5">Users</span>
        </a>

        <a href="{{ route('superadmin.company.index') }}"
           class="flex flex-col items-center justify-center min-w-[58px] py-1 {{ request()->routeIs('superadmin.company.*') ? 'text-emerald-700 font-bold' : 'text-slate-500' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            <span class="text-[10px] mt-0.5">Unit</span>
        </a>

        <a href="{{ route('connect.dashboard') }}"
           class="flex flex-col items-center justify-center min-w-[58px] py-1 {{ request()->routeIs('connect.*') ? 'text-[#144D29] font-bold' : 'text-slate-500' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
            <span class="text-[10px] mt-0.5">Connect</span>
        </a>

        <button type="button" onclick="toggleSidebar()" class="flex flex-col items-center justify-center min-w-[58px] py-1 text-slate-500">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
            <span class="text-[10px] mt-0.5">Menu</span>
        </button>

    @elseif($isMgmtArea)
        {{-- ================= MANAGEMENT / PENGELOLA MODE ================= --}}
        <a href="{{ route('management.dashboard') }}"
           class="flex flex-col items-center justify-center min-w-[58px] py-1 {{ request()->routeIs('management.dashboard') ? 'text-emerald-700 font-bold' : 'text-slate-500' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            <span class="text-[10px] mt-0.5">Dashboard</span>
        </a>

        <a href="{{ route('management.projects.index') }}"
           class="flex flex-col items-center justify-center min-w-[58px] py-1 {{ request()->routeIs('management.projects.*') ? 'text-emerald-700 font-bold' : 'text-slate-500' }}">
            <div class="relative">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/></svg>
                @if(isset($navProjects) && $navProjects->count() > 0)
                    <span class="absolute -top-1 -right-2 px-1 bg-emerald-100 text-emerald-800 text-[8px] font-bold rounded-full">{{ $navProjects->count() }}</span>
                @endif
            </div>
            <span class="text-[10px] mt-0.5">Proyek</span>
        </a>

        <a href="{{ route('management.company.index') }}"
           class="flex flex-col items-center justify-center min-w-[58px] py-1 {{ request()->routeIs('management.company.*') ? 'text-emerald-700 font-bold' : 'text-slate-500' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            <span class="text-[10px] mt-0.5">Unit</span>
        </a>

        <a href="{{ route('chat.index') }}"
           class="flex flex-col items-center justify-center min-w-[58px] py-1 {{ $isChat ? 'text-emerald-700 font-bold' : 'text-slate-500' }}">
            <div class="relative">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                @if(isset($navUnreadChatCount) && $navUnreadChatCount > 0)
                    <span class="absolute -top-1 -right-2 px-1 bg-rose-500 text-white text-[8px] font-bold rounded-full">{{ $navUnreadChatCount }}</span>
                @endif
            </div>
            <span class="text-[10px] mt-0.5">Chat</span>
        </a>

        <button type="button" onclick="toggleSidebar()" class="flex flex-col items-center justify-center min-w-[58px] py-1 text-slate-500">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
            <span class="text-[10px] mt-0.5">Menu</span>
        </button>

    @else
        {{-- ================= ANGGOTA / MEMBER MODE (1. Tugas, 2. To-Do List, 3. Agenda, 4. Chat, 5. Menu) ================= --}}
        <a href="{{ route('user.dashboard') }}"
           class="flex flex-col items-center justify-center min-w-[58px] py-1 {{ request()->routeIs('user.dashboard') ? 'text-indigo-600 font-bold' : 'text-slate-500' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
            <span class="text-[10px] mt-0.5">Tugas</span>
        </a>

        <a href="{{ route('private.tasks.index') }}"
           class="flex flex-col items-center justify-center min-w-[58px] py-1 {{ request()->routeIs('private.tasks.*') ? 'text-indigo-600 font-bold' : 'text-slate-500' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span class="text-[10px] mt-0.5">To-Do List</span>
        </a>

        <a href="{{ route('private.agenda.index') }}"
           class="flex flex-col items-center justify-center min-w-[58px] py-1 {{ request()->routeIs('private.agenda.*') ? 'text-indigo-600 font-bold' : 'text-slate-500' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            <span class="text-[10px] mt-0.5">Agenda</span>
        </a>

        <a href="{{ route('chat.index') }}"
           class="flex flex-col items-center justify-center min-w-[58px] py-1 {{ $isChat ? 'text-indigo-600 font-bold' : 'text-slate-500' }}">
            <div class="relative">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                @if(isset($navUnreadChatCount) && $navUnreadChatCount > 0)
                    <span class="absolute -top-1 -right-2 px-1 bg-rose-500 text-white text-[8px] font-bold rounded-full">{{ $navUnreadChatCount }}</span>
                @endif
            </div>
            <span class="text-[10px] mt-0.5">Chat</span>
        </a>

        <button type="button" onclick="toggleSidebar()" class="flex flex-col items-center justify-center min-w-[58px] py-1 text-slate-500">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
            <span class="text-[10px] mt-0.5">Menu</span>
        </button>
    @endif

</nav>
