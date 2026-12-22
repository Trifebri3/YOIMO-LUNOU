<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'YOIN Connect') — Internal Communication & Revision System</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 antialiased font-sans">
@php
    $pendingCount = \App\Models\ConnectRevision::where('status', 'Pending Review')->count();
    $failedMsgCount = \App\Models\ConnectMessage::where('delivery_status', 'failed')->count();
@endphp
<div class="min-h-screen flex" x-data="{ sidebarOpen: false }">
    <!-- Mobile Backdrop -->
    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 bg-slate-900/40 z-40 xl:hidden"></div>

    <!-- Sidebar -->
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full xl:translate-x-0'"
           class="fixed xl:sticky top-0 left-0 z-50 h-screen w-64 bg-white border-r border-slate-200/80 flex flex-col justify-between transition-transform duration-200 shrink-0">
        <div class="p-5 overflow-y-auto flex-1">
            <!-- Brand -->
            <div class="flex items-center justify-between mb-6">
                <a href="{{ route('connect.dashboard') }}" class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-[#144D29] text-white flex items-center justify-center font-black text-sm shadow-sm">
                        YC
                    </div>
                    <div>
                        <div class="text-sm font-black text-slate-900 tracking-tight leading-none">YOIN Connect<span class="text-[#144D29]">.</span></div>
                        <div class="text-[10px] font-semibold text-slate-400 mt-0.5">Communication & Revision</div>
                    </div>
                </a>
                <button type="button" @click="sidebarOpen = false" class="p-1.5 text-slate-400 hover:bg-slate-100 rounded-lg xl:hidden">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Main Nav -->
            <div class="space-y-1">
                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider px-3 mb-2">Operasional</div>

                <a href="{{ route('connect.dashboard') }}"
                   class="flex items-center justify-between px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('connect.dashboard') ? 'bg-[#144D29] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span class="flex items-center gap-2.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        Overview
                    </span>
                </a>

                <a href="{{ route('connect.workspaces.index') }}"
                   class="flex items-center justify-between px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('connect.workspaces.*') ? 'bg-[#144D29] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span class="flex items-center gap-2.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/></svg>
                        Projects & Workspaces
                    </span>
                </a>

                <a href="{{ route('connect.revisions.index') }}"
                   class="flex items-center justify-between px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('connect.revisions.*') ? 'bg-[#144D29] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span class="flex items-center gap-2.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                        Revision & Service Inbox
                    </span>
                    @if($pendingCount > 0)
                        <span class="px-1.5 py-0.5 text-[10px] rounded-full {{ request()->routeIs('connect.revisions.*') ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-800' }}">{{ $pendingCount }}</span>
                    @endif
                </a>

                <a href="{{ route('connect.tasks.index') }}"
                   class="flex items-center justify-between px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('connect.tasks.*') ? 'bg-[#144D29] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span class="flex items-center gap-2.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        Task Management
                    </span>
                </a>

                <a href="{{ route('connect.contacts.index') }}"
                   class="flex items-center justify-between px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('connect.contacts.*') ? 'bg-[#144D29] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span class="flex items-center gap-2.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        Contacts
                    </span>
                </a>

                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider px-3 pt-4 mb-2">Komunikasi & Audit</div>

                <a href="{{ route('connect.templates.index') }}"
                   class="flex items-center justify-between px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('connect.templates.*') ? 'bg-[#144D29] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span class="flex items-center gap-2.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                        Message Templates
                    </span>
                </a>

                <a href="{{ route('connect.notifications.index') }}"
                   class="flex items-center justify-between px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('connect.notifications.*') ? 'bg-[#144D29] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span class="flex items-center gap-2.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        Notification History
                    </span>
                    @if($failedMsgCount > 0)
                        <span class="px-1.5 py-0.5 text-[10px] rounded-full bg-rose-100 text-rose-700">{{ $failedMsgCount }}</span>
                    @endif
                </a>

                <a href="{{ route('connect.activity-logs.index') }}"
                   class="flex items-center justify-between px-3 py-2.5 rounded-xl text-xs font-bold transition-all {{ request()->routeIs('connect.activity-logs.*') ? 'bg-[#144D29] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    <span class="flex items-center gap-2.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Activity Logs
                    </span>
                </a>
            </div>
        </div>

        <!-- Footer: Back to YOIN + Discreet Special Button for Hidden Settings & Testing -->
        <div class="p-4 border-t border-slate-100 bg-slate-50/70 space-y-2">
            <div class="flex items-center justify-between gap-2">
                <a href="{{ route('dashboard') }}" class="flex-1 flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-white border border-slate-200 text-[11px] font-bold text-slate-600 hover:text-slate-900 hover:border-slate-300 transition-all">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    <span>YOIN Utama</span>
                </a>

                <!-- Special Discreet Button for Hidden Settings, Bot Simulator & Access Control -->
                <a href="{{ route('connect.settings.index') }}"
                   title="Pengaturan Tersembunyi, Bot Simulator & Kontrol Akses"
                   class="p-2 rounded-xl border transition-all {{ request()->routeIs('connect.settings.*') ? 'bg-[#144D29] text-white border-[#144D29]' : 'bg-white border-slate-200 text-slate-400 hover:text-[#144D29] hover:border-[#144D29]/40' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </a>
            </div>
        </div>
    </aside>

    <!-- Main Area -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Top Header -->
        <header class="sticky top-0 z-30 bg-white/85 backdrop-blur-md border-b border-slate-200/70 px-4 sm:px-8 py-3.5 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <button type="button" @click="sidebarOpen = true" class="p-2 text-slate-500 hover:bg-slate-100 rounded-xl xl:hidden">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div>
                    <h1 class="text-sm sm:text-base font-black text-slate-900 tracking-tight">@yield('page_title', 'YOIN Connect')</h1>
                    <p class="text-[11px] font-medium text-slate-400 hidden sm:block">@yield('page_subtitle', 'Communication with clarity — Independent Operational Module')</p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <span class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200/70 text-[11px] font-bold text-[#144D29]">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    Bot Trigger: {{ \App\Models\ConnectIntegration::fonnte()->bot_trigger }}
                </span>

                <div class="text-right hidden sm:block">
                    <div class="text-xs font-bold text-slate-800">{{ Auth::user()->name }}</div>
                    <div class="text-[10px] font-semibold text-slate-400 uppercase">
                        {{ Auth::user()->isSuperAdmin() ? 'Super Admin' : (Auth::user()->connectAccess?->role ?? 'Member') }}
                    </div>
                </div>
            </div>
        </header>

        <!-- Flash Messages -->
        <div class="px-4 sm:px-8 pt-5 space-y-2">
            @if(session('success'))
                <div class="px-4 py-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-bold flex items-center justify-between">
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if(session('error'))
                <div class="px-4 py-3 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold">
                    {{ session('error') }}
                </div>
            @endif
            @if($errors->any())
                <div class="px-4 py-3 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <!-- Page Content -->
        <main class="p-4 sm:p-8 flex-1">
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
