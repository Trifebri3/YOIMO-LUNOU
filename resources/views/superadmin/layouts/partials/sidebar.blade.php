<aside id="mobile-sidebar" class="fixed inset-y-0 left-0 z-50 w-72 xl:w-64 bg-white border-r border-slate-200/80 flex flex-col justify-between h-[100dvh] max-h-[100dvh] xl:h-screen shrink-0 font-sans hidden xl:flex xl:sticky xl:top-0 shadow-2xl xl:shadow-none overflow-hidden transition-all">
    <div class="p-4 flex-1 overflow-y-auto min-h-0 overscroll-contain space-y-5" style="-webkit-overflow-scrolling: touch; touch-action: pan-y; overscroll-behavior-y: contain;">
        <!-- Logo -->
        <div class="flex items-center justify-between px-1 pt-1">
            <a href="{{ route('superadmin.dashboard') }}" class="flex items-center gap-2">
                <img src="{{ asset('logopanjang.png') }}" alt="Yoimo" class="h-7 w-auto">
            </a>
            <button type="button" onclick="toggleSidebar()" class="p-1.5 text-slate-400 hover:bg-slate-100 rounded-full xl:hidden" title="Tutup Menu">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Primary Action Pill -->
        <div>
            <a href="{{ route('superadmin.users.create') }}"
               class="inline-flex items-center gap-2.5 px-5 py-3 bg-white hover:bg-slate-50 border border-slate-200 rounded-full shadow-sm hover:shadow-md text-sm font-semibold text-slate-700 transition-all">
                <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/></svg>
                <span>Tambah User</span>
            </a>
        </div>

        <!-- Clean Navigation -->
        <nav class="space-y-0.5">
            <a href="{{ route('superadmin.dashboard') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-full text-[13px] font-medium transition-colors {{ request()->routeIs('superadmin.dashboard') ? 'bg-emerald-50 text-emerald-800 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                <svg class="w-4 h-4 {{ request()->routeIs('superadmin.dashboard') ? 'text-emerald-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span>Dashboard</span>
            </a>

            <a href="{{ route('superadmin.users.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-full text-[13px] font-medium transition-colors {{ request()->routeIs('superadmin.users.*') ? 'bg-emerald-50 text-emerald-800 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                <svg class="w-4 h-4 {{ request()->routeIs('superadmin.users.*') ? 'text-emerald-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                <span>Manajemen User</span>
            </a>

            <a href="{{ route('superadmin.company.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-full text-[13px] font-medium transition-colors {{ request()->routeIs('superadmin.company.*') ? 'bg-emerald-50 text-emerald-800 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                <svg class="w-4 h-4 {{ request()->routeIs('superadmin.company.*') ? 'text-emerald-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                <span>Profil Perusahaan</span>
            </a>

            <a href="{{ route('chat.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-full text-[13px] font-medium transition-colors {{ request()->routeIs('chat.index') ? 'bg-emerald-50 text-emerald-800 font-semibold' : 'text-slate-600 hover:bg-slate-100' }}">
                <svg class="w-4 h-4 {{ request()->routeIs('chat.index') ? 'text-emerald-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                <span>Chat Tim</span>
            </a>

            <a href="{{ route('connect.dashboard') }}"
               class="flex items-center justify-between px-3 py-2 rounded-full text-[13px] font-semibold transition-colors {{ request()->routeIs('connect.*') ? 'bg-[#144D29] text-white' : 'text-[#144D29] hover:bg-emerald-50' }}">
                <span class="flex items-center gap-3">
                    <span class="w-2 h-2 rounded-full bg-[#144D29] ml-1"></span>
                    <span>YOIN Connect</span>
                </span>
                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-emerald-100 text-[#144D29]">BOT</span>
            </a>

            <div class="pt-2 mt-2 border-t border-slate-100">
                <a href="{{ route('ai-settings.index') }}"
                   class="flex items-center gap-3 px-3 py-2 rounded-full text-xs font-medium {{ request()->routeIs('ai-settings.*') ? 'bg-emerald-50 text-emerald-800 font-semibold' : 'text-slate-500 hover:bg-slate-100' }}">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364.364l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/></svg>
                    <span>Pengaturan AI</span>
                </a>
            </div>
        </nav>
    </div>

    <!-- Discreet Footer: Hidden Settings & Testing Trigger -->
    <div class="p-4 border-t border-slate-100 shrink-0 bg-white">
        <div class="flex items-center justify-between gap-2">
            <a href="{{ route('superadmin.notification-settings.index') }}"
               title="Pengaturan SMTP, Fonnte & Panel Testing"
               class="flex items-center gap-1.5 text-xs font-medium {{ request()->routeIs('superadmin.notification-settings.*') ? 'text-emerald-700 font-semibold' : 'text-slate-400 hover:text-slate-700' }} transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <span>Setting & Testing</span>
            </a>
            <span class="w-2 h-2 rounded-full bg-emerald-500" title="Sistem Aktif"></span>
        </div>
    </div>
</aside>
