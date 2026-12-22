@extends('connect.layouts.app')

@section('title', 'Contacts — YOIN Connect')
@section('page_title', 'Contact & Recipient Management')
@section('page_subtitle', 'Tambahkan nama, nomor WhatsApp, dan email penerima secara manual — tidak wajib memiliki akun YOIN.')

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
    <div class="xl:col-span-4">
        <div class="bg-white border border-slate-200/70 rounded-3xl p-6 shadow-xs">
            <h2 class="text-sm font-black text-slate-900 mb-4">Tambah Kontak Baru</h2>
            <form action="{{ route('connect.contacts.store') }}" method="POST" class="space-y-3.5">
                @csrf
                <div>
                    <label class="text-[11px] font-bold text-slate-500 uppercase">Nama Lengkap</label>
                    <input type="text" name="name" required placeholder="Shandy M. Yusuf" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                </div>
                <div>
                    <label class="text-[11px] font-bold text-slate-500 uppercase">Nomor WhatsApp</label>
                    <input type="text" name="phone" required placeholder="628xxxxxxxxxx" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                </div>
                <div>
                    <label class="text-[11px] font-bold text-slate-500 uppercase">Email (Opsional)</label>
                    <input type="email" name="email" placeholder="nama@email.com" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-[11px] font-bold text-slate-500 uppercase">Peran / Label</label>
                        <input type="text" name="role_label" placeholder="Team Member / Client" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                    </div>
                    <div>
                        <label class="text-[11px] font-bold text-slate-500 uppercase">Workspace</label>
                        <select name="workspace_id" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                            <option value="">-- Umum --</option>
                            @foreach($workspaces as $ws)
                                <option value="{{ $ws->id }}">{{ $ws->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="flex items-center gap-4 pt-1">
                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                        <input type="checkbox" name="prefer_whatsapp" value="1" checked class="rounded border-slate-300 text-[#144D29]">
                        Notif WhatsApp
                    </label>
                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                        <input type="checkbox" name="prefer_email" value="1" class="rounded border-slate-300 text-[#144D29]">
                        Notif Email
                    </label>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-[#144D29] text-white text-xs font-bold cursor-pointer">Simpan Kontak</button>
            </form>
        </div>
    </div>

    <div class="xl:col-span-8">
        <div class="bg-white border border-slate-200/70 rounded-3xl shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-100">
                <form method="GET" class="flex gap-2">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, nomor WA, email..." class="flex-1 px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-bold cursor-pointer">Cari</button>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-100 text-[10px] font-bold uppercase text-slate-400">
                        <tr>
                            <th class="px-5 py-3">Nama & Label</th>
                            <th class="px-5 py-3">WhatsApp & Email</th>
                            <th class="px-5 py-3">Workspace</th>
                            <th class="px-5 py-3">Preferensi</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($contacts as $contact)
                            <tr>
                                <td class="px-5 py-3.5">
                                    <div class="font-bold text-slate-800">{{ $contact->name }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $contact->role_label ?: 'Penerima Manual' }}</div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-mono font-bold text-[#144D29]">{{ $contact->phone }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $contact->email ?: '-' }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-slate-600">{{ $contact->workspace?->name ?: 'Umum' }}</td>
                                <td class="px-5 py-3.5">
                                    <div class="flex gap-1">
                                        @if($contact->prefer_whatsapp)<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">WA</span>@endif
                                        @if($contact->prefer_email)<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700">Email</span>@endif
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <form action="{{ route('connect.contacts.destroy', $contact) }}" method="POST" onsubmit="return confirm('Hapus kontak ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-xl bg-rose-50 text-rose-600 text-[11px] font-bold cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10 text-center text-slate-400">Belum ada kontak tersimpan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-slate-100">{{ $contacts->links() }}</div>
        </div>
    </div>
</div>
@endsection
