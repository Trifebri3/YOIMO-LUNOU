@extends('connect.layouts.app')

@section('title', 'Notification History — YOIN Connect')
@section('page_title', 'Notification & Message History')
@section('page_subtitle', 'Riwayat pesan masuk & keluar WhatsApp/Email beserta status pengiriman dan tombol kirim ulang.')

@section('content')
<div class="bg-white border border-slate-200/70 rounded-3xl shadow-xs overflow-hidden">
    <div class="p-4 border-b border-slate-100 flex flex-wrap gap-2">
        <a href="{{ route('connect.notifications.index') }}" class="px-3 py-1.5 rounded-xl text-xs font-bold {{ !request('delivery_status') ? 'bg-[#144D29] text-white' : 'bg-slate-100 text-slate-600' }}">Semua</a>
        @foreach(['queued', 'sent', 'received', 'failed'] as $st)
            <a href="{{ route('connect.notifications.index', ['delivery_status' => $st]) }}" class="px-3 py-1.5 rounded-xl text-xs font-bold uppercase {{ request('delivery_status') === $st ? 'bg-[#144D29] text-white' : 'bg-slate-100 text-slate-600' }}">{{ $st }}</a>
        @endforeach
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-100 text-[10px] font-bold uppercase text-slate-400">
                <tr>
                    <th class="px-5 py-3">Waktu</th>
                    <th class="px-5 py-3">Arah & Kanal</th>
                    <th class="px-5 py-3">Penerima / Pengirim</th>
                    <th class="px-5 py-3">Isi Pesan</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($messages as $msg)
                    <tr>
                        <td class="px-5 py-3.5 text-[11px] text-slate-500 whitespace-nowrap">{{ $msg->created_at->format('d M Y H:i') }}</td>
                        <td class="px-5 py-3.5">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $msg->channel === 'whatsapp' ? 'bg-emerald-50 text-[#144D29]' : 'bg-blue-50 text-blue-700' }}">{{ $msg->channel }}</span>
                            <span class="text-[10px] text-slate-400 ml-1">{{ $msg->direction }}</span>
                        </td>
                        <td class="px-5 py-3.5 font-mono text-[11px] font-bold text-slate-700">{{ $msg->recipient }}</td>
                        <td class="px-5 py-3.5 max-w-md">
                            <div class="text-slate-700 line-clamp-2 whitespace-pre-line">{{ $msg->content }}</div>
                            @if($msg->error_message)
                                <div class="text-[10px] text-rose-600 mt-1">Error: {{ Str::limit($msg->error_message, 120) }}</div>
                            @endif
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $msg->delivery_status === 'sent' || $msg->delivery_status === 'received' ? 'bg-emerald-100 text-emerald-800' : ($msg->delivery_status === 'failed' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800') }}">
                                {{ $msg->delivery_status }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            @if($msg->direction === 'outbound' && $msg->delivery_status === 'failed')
                                <form action="{{ route('connect.notifications.retry', $msg) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-3 py-1 rounded-xl bg-amber-500 text-white text-[11px] font-bold cursor-pointer">Kirim Ulang</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-slate-400">Belum ada riwayat notifikasi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-slate-100">{{ $messages->links() }}</div>
</div>
@endsection
