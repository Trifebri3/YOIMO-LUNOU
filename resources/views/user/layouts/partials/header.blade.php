<header class="bg-white border-b border-slate-200/80 shrink-0 sticky top-0 z-30 font-sans select-none">
<div class="h-14 sm:h-16 flex items-center justify-between px-4 sm:px-6">

    <!-- Left: Hamburger + Clean Page Title -->
    <div class="flex items-center gap-3 min-w-0">
        <button type="button" onclick="toggleSidebar()"
                class="p-2 text-slate-500 hover:bg-slate-100 rounded-full xl:hidden shrink-0 transition-colors cursor-pointer"
                title="Buka Menu">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>

        <h2 class="text-base sm:text-lg font-semibold text-slate-800 tracking-tight truncate">
            @if(request()->routeIs('user.projects.show') && isset($project))
                {{ $project->name }}
            @elseif(request()->routeIs('user.company.workspace') && isset($company))
                {{ $company->company_name }}
            @else
                @yield('title', 'Beranda')
            @endif
        </h2>
    </div>

    <!-- Center: Google-Style Calm Search Bar -->
    <div class="hidden md:flex items-center flex-1 max-w-lg mx-6">
        <button type="button" onclick="openQuickNavModal()"
                class="w-full flex items-center justify-between px-4 py-2 bg-slate-100 hover:bg-slate-200/70 rounded-full text-xs text-slate-500 font-medium transition-colors cursor-pointer">
            <div class="flex items-center gap-2.5 truncate">
                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <span class="truncate">Cari proyek, menu, atau tugas...</span>
            </div>
            <kbd class="hidden lg:inline-flex items-center px-2 py-0.5 bg-white border border-slate-200 rounded-md text-[10px] font-mono text-slate-400">
                Ctrl K
            </kbd>
        </button>
    </div>

    <!-- Right: 3-Hub Switcher + Mode Switcher + Notifications + Profile -->
    <div class="flex items-center gap-2 sm:gap-3 shrink-0">
        <button type="button" onclick="openQuickNavModal()"
                class="p-2 text-slate-500 hover:bg-slate-100 rounded-full md:hidden transition-colors"
                title="Cari Cepat">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        </button>

        <!-- Clean 3-Hub Switcher: Pekerjaan | Operasional | Konfigurasi -->
        <div class="hidden lg:flex items-center bg-slate-100 p-1 rounded-full text-xs font-semibold">
            <a href="{{ route('user.dashboard') }}" class="px-3 py-1 rounded-full transition-colors {{ request()->routeIs('user.dashboard') ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-500 hover:text-slate-800' }}">Pekerjaan</a>
            <a href="{{ route('hub.operational') }}" class="px-3 py-1 rounded-full transition-colors {{ request()->routeIs('hub.operational*') ? 'bg-white text-emerald-700 shadow-2xs' : 'text-slate-500 hover:text-slate-800' }}">Operasional</a>
            <a href="{{ route('hub.configuration') }}" class="px-3 py-1 rounded-full transition-colors {{ request()->routeIs('hub.configuration*') ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-500 hover:text-slate-800' }}">Konfigurasi</a>
        </div>

        @if(Auth::user()->isManagement() || Auth::user()->isSuperAdmin())
            <a href="{{ route('management.dashboard') }}" class="hidden xl:inline-flex px-3 py-1.5 rounded-full bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-semibold transition-colors">
                Pengelola
            </a>
        @endif

        @include('layouts.partials.notifications')

        <!-- User Profile Dropdown -->
        <div class="relative" id="userHeaderProfileContainer">
            <button type="button" onclick="toggleUserHeaderMenu()"
                    class="flex items-center gap-2 p-1 hover:bg-slate-100 rounded-full transition-colors cursor-pointer focus:outline-hidden"
                    id="userHeaderMenuBtn"
                    title="Menu Akun & Keluar">
                @if(Auth::user()->avatar)
                    <img src="{{ asset('storage/' . Auth::user()->avatar) }}" alt="Avatar" class="w-8 h-8 rounded-full object-cover ring-1 ring-slate-200">
                @else
                    <div class="w-8 h-8 rounded-full bg-indigo-600 text-white font-bold text-xs flex items-center justify-center">
                        {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                    </div>
                @endif
                <svg class="w-3.5 h-3.5 text-slate-400 hidden sm:block mr-1 transition-transform duration-200" id="userHeaderArrow" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>

            <div id="userHeaderMenuDropdown"
                 class="hidden absolute right-0 mt-2 w-64 bg-white border border-slate-200 rounded-2xl shadow-xl z-50 p-2.5 space-y-1.5">
                <div class="px-3 py-2.5 border-b border-slate-100">
                    <div class="text-xs font-bold text-slate-900 truncate">{{ Auth::user()->name }}</div>
                    <div class="text-[11px] text-slate-400 truncate">{{ Auth::user()->email }}</div>
                </div>

                <div class="space-y-0.5 text-xs font-medium">
                    <a href="{{ route('public.portfolio.show', Auth::user()->slug ?? Auth::id()) }}" target="_blank"
                       class="flex items-center justify-between px-3 py-2 rounded-xl text-slate-700 hover:bg-slate-50">
                        <span>Portofolio Publik Saya</span>
                        <span class="text-[10px] font-semibold text-indigo-600">Share</span>
                    </a>
                    <a href="{{ route('profile.edit') }}"
                       class="block px-3 py-2 rounded-xl text-slate-700 hover:bg-slate-50">
                        Pengaturan Akun & Profil
                    </a>
                    @if(Auth::user()->isManagement() || Auth::user()->isSuperAdmin())
                        <a href="{{ route('management.dashboard') }}"
                           class="block px-3 py-2 rounded-xl text-emerald-700 hover:bg-emerald-50">
                            Beralih ke Mode Pengelola
                        </a>
                    @endif
                    @if(Auth::user()->isSuperAdmin())
                        <a href="{{ route('superadmin.dashboard') }}"
                           class="block px-3 py-2 rounded-xl text-purple-700 hover:bg-purple-50">
                            Portal Superadmin
                        </a>
                    @endif
                </div>

                <div class="pt-1.5 border-t border-slate-100">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="w-full text-left px-3 py-2 rounded-xl text-xs font-semibold text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer">
                            Keluar (Log Out)
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Mobile & Tablet 3-Hub Switcher Bar (Always visible on HP / iPad!) -->
<div class="lg:hidden px-3 pb-2.5 pt-0.5 flex items-center gap-1.5 overflow-x-auto">
    <div class="flex items-center bg-slate-100 p-1 rounded-full text-[11px] font-semibold flex-1 justify-between">
        <a href="{{ route('user.dashboard') }}" class="flex-1 text-center px-2.5 py-1 rounded-full transition-colors {{ request()->routeIs('user.dashboard') ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-500' }}">Pekerjaan</a>
        <a href="{{ route('hub.operational') }}" class="flex-1 text-center px-2.5 py-1 rounded-full transition-colors {{ request()->routeIs('hub.operational*') ? 'bg-white text-emerald-700 shadow-2xs' : 'text-slate-500' }}">Operasional</a>
        <a href="{{ route('hub.configuration') }}" class="flex-1 text-center px-2.5 py-1 rounded-full transition-colors {{ request()->routeIs('hub.configuration*') ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-500' }}">Konfigurasi</a>
    </div>
    @if(Auth::user()->isManagement() || Auth::user()->isSuperAdmin())
        <a href="{{ route('management.dashboard') }}" class="px-2.5 py-1.5 rounded-full bg-emerald-50 text-emerald-800 text-[11px] font-bold shrink-0">Pengelola</a>
    @endif
</div>
</header>

<script>
function toggleUserHeaderMenu() {
    const dropdown = document.getElementById('userHeaderMenuDropdown');
    const arrow = document.getElementById('userHeaderArrow');
    if (dropdown) {
        const isHidden = dropdown.classList.contains('hidden');
        dropdown.classList.toggle('hidden');
        if (arrow) {
            arrow.classList.toggle('rotate-180', isHidden);
        }
    }
}

document.addEventListener('click', function(e) {
    const container = document.getElementById('userHeaderProfileContainer');
    const dropdown = document.getElementById('userHeaderMenuDropdown');
    const arrow = document.getElementById('userHeaderArrow');
    if (container && dropdown && !container.contains(e.target)) {
        dropdown.classList.add('hidden');
        if (arrow) arrow.classList.remove('rotate-180');
    }
});
</script>
