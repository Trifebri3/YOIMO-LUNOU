<header class="bg-white border-b border-slate-200/80 h-16 flex items-center justify-between px-4 sm:px-6 shrink-0 sticky top-0 z-30 font-sans select-none">
    <div class="flex items-center gap-3 min-w-0">
        <button type="button" onclick="toggleSidebar()" class="p-2 text-slate-500 hover:bg-slate-100 rounded-full xl:hidden cursor-pointer">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <h2 class="text-base sm:text-lg font-semibold text-slate-800 tracking-tight truncate">
            @yield('title', 'Super Admin')
        </h2>
    </div>

    <div class="hidden md:flex items-center flex-1 max-w-lg mx-6">
        <button type="button" onclick="openQuickNavModal()"
                class="w-full flex items-center justify-between px-4 py-2 bg-slate-100 hover:bg-slate-200/70 rounded-full text-xs text-slate-500 font-medium transition-colors cursor-pointer">
            <div class="flex items-center gap-2.5 truncate">
                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <span class="truncate">Cari cepat menu, user, atau proyek...</span>
            </div>
            <kbd class="px-2 py-0.5 bg-white border border-slate-200 rounded-md font-mono text-[10px] text-slate-400">Ctrl K</kbd>
        </button>
    </div>

    <div class="flex items-center gap-3 shrink-0">
        <!-- Segmented Mode Switcher -->
        <div class="hidden lg:flex items-center bg-slate-100 p-1 rounded-full text-xs font-semibold">
            <a href="{{ route('user.dashboard') }}" class="px-3 py-1 rounded-full text-slate-500 hover:text-slate-800 transition-colors">Anggota</a>
            <a href="{{ route('management.dashboard') }}" class="px-3 py-1 rounded-full text-slate-500 hover:text-slate-800 transition-colors">Pengelola</a>
            <span class="px-3 py-1 rounded-full bg-white text-emerald-700 shadow-2xs">Admin</span>
        </div>

        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2">
            @if(Auth::user()->avatar)
                <img src="{{ asset('storage/' . Auth::user()->avatar) }}" alt="Avatar" class="h-8 w-8 rounded-full object-cover ring-1 ring-slate-200">
            @else
                <div class="h-8 w-8 rounded-full bg-slate-800 text-white font-bold text-xs flex items-center justify-center">
                    {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                </div>
            @endif
        </a>

        <form method="POST" action="{{ route('logout') }}" class="inline">
            @csrf
            <button type="submit" title="Keluar" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-full transition-colors cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
            </button>
        </form>
    </div>
</header>
