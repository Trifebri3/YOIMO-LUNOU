@extends('superadmin.layouts.app')

@section('title', 'Dashboard Superadmin')

@section('content')
@php
    $totalProjects = \App\Models\Project::count();
    $totalTasks = \App\Models\ProjectTask::count();
    $inProgressTasks = \App\Models\ProjectTask::where('status', 'In Progress')->count();
    $completedTasks = \App\Models\ProjectTask::where('status', 'Completed')->count();
    $totalUsers = \App\Models\User::count();
    $totalCompanies = \App\Models\CompanyProfile::count();
    $pendingConnect = \App\Models\ConnectRevision::where('status', 'Pending Review')->count();

    $today = now();
    $startOfMonth = $today->copy()->startOfMonth();
    $daysInMonth = $today->daysInMonth;
    $firstDayOfWeek = $startOfMonth->dayOfWeekIso; // 1 = Mon, 7 = Sun
@endphp

<div class="max-w-6xl mx-auto space-y-6">
    <!-- Calm Google-Style Welcome Row -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Halo, {{ Auth::user()->name }}</h1>
            <p class="text-xs text-slate-500 mt-1">{{ $today->translatedFormat('l, d F Y') }} · Ringkasan ekosistem YOIN</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('superadmin.users.index') }}" class="px-4 py-2 rounded-full bg-white border border-slate-200 hover:bg-slate-50 text-xs font-semibold text-slate-700 transition-colors">
                Kelola User ({{ $totalUsers }})
            </a>
            <a href="{{ route('superadmin.company.index') }}" class="px-4 py-2 rounded-full bg-white border border-slate-200 hover:bg-slate-50 text-xs font-semibold text-slate-700 transition-colors">
                Perusahaan ({{ $totalCompanies }})
            </a>
            <a href="{{ route('connect.dashboard') }}" class="px-4 py-2 rounded-full bg-[#144D29] hover:bg-[#0f3b1f] text-xs font-semibold text-white transition-colors">
                YOIN Connect @if($pendingConnect > 0)({{ $pendingConnect }})@endif
            </a>
        </div>
    </div>

    <!-- 4 Crisp Live Metric Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="bg-white border border-slate-200/80 rounded-2xl p-5">
            <div class="text-xs font-medium text-slate-500">Total Proyek</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ $totalProjects }}</div>
        </div>
        <div class="bg-white border border-slate-200/80 rounded-2xl p-5">
            <div class="text-xs font-medium text-slate-500">Total Tugas</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ $totalTasks }}</div>
        </div>
        <div class="bg-white border border-slate-200/80 rounded-2xl p-5">
            <div class="text-xs font-medium text-emerald-700">Sedang Berjalan</div>
            <div class="text-2xl font-bold text-emerald-700 mt-1">{{ $inProgressTasks }}</div>
        </div>
        <div class="bg-white border border-slate-200/80 rounded-2xl p-5">
            <div class="text-xs font-medium text-slate-500">Tugas Selesai</div>
            <div class="text-2xl font-bold text-slate-900 mt-1">{{ $completedTasks }}</div>
        </div>
    </div>

    <!-- Live Current-Month Google-Calendar-Style Grid -->
    <div class="bg-white border border-slate-200/80 rounded-2xl p-6">
        <div class="flex items-center justify-between mb-5">
            <h2 class="text-sm font-semibold text-slate-800">{{ $today->translatedFormat('F Y') }}</h2>
            <span class="text-xs font-medium text-slate-400">Hari ini: {{ $today->format('d M Y') }}</span>
        </div>

        <div class="grid grid-cols-7 gap-2 text-center text-[11px] font-semibold text-slate-400 mb-2">
            <div>Sen</div><div>Sel</div><div>Rab</div><div>Kam</div><div>Jum</div><div>Sab</div><div>Min</div>
        </div>

        <div class="grid grid-cols-7 gap-2 text-xs text-center">
            @for($blank = 1; $blank < $firstDayOfWeek; $blank++)
                <div class="py-2.5"></div>
            @endfor
            @for($day = 1; $day <= $daysInMonth; $day++)
                @php $isToday = ($day === (int) $today->day); @endphp
                <div class="py-2.5 rounded-xl border {{ $isToday ? 'bg-emerald-600 text-white border-emerald-600 font-bold shadow-xs' : 'border-slate-100 text-slate-700 hover:bg-slate-50 font-medium' }}">
                    {{ $day }}
                </div>
            @endfor
        </div>
    </div>
</div>
@endsection
