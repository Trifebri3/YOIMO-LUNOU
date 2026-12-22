@extends('connect.layouts.app')

@section('title', 'Message Templates — YOIN Connect')
@section('page_title', 'Message Templates')
@section('page_subtitle', 'Sesuaikan gaya bahasa pesan otomatis WhatsApp & Email tanpa perlu mengubah source code.')

@section('content')
<div class="space-y-6">
    <div class="bg-emerald-50/70 border border-emerald-200/70 rounded-2xl p-4 text-xs text-emerald-900">
        <span class="font-black">Placeholder tersedia:</span>
        <span class="font-mono text-[11px]">@{{ticket_code}}, @{{name}}, @{{phone}}, @{{project}}, @{{type}}, @{{section}}, @{{description}}, @{{priority}}, @{{status}}, @{{deadline}}, @{{schedule}}, @{{format}}, @{{notes}}</span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        @foreach($templates as $tpl)
            <div class="bg-white border border-slate-200/70 rounded-3xl p-5 shadow-xs space-y-3">
                <form action="{{ route('connect.templates.update', $tpl) }}" method="POST" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $tpl->channel === 'whatsapp' ? 'bg-emerald-100 text-[#144D29]' : 'bg-blue-100 text-blue-800' }}">{{ $tpl->channel }}</span>
                            <span class="text-[11px] font-mono text-slate-400">{{ $tpl->event_type }}</span>
                        </div>
                        <label class="flex items-center gap-1.5 text-[11px] font-bold text-slate-600">
                            <input type="checkbox" name="is_active" value="1" @checked($tpl->is_active) class="rounded border-slate-300 text-[#144D29]">
                            Aktif
                        </label>
                    </div>
                    <input type="text" name="name" value="{{ $tpl->name }}" required class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-bold text-slate-800">
                    @if($tpl->channel === 'email')
                        <input type="text" name="subject" value="{{ $tpl->subject }}" placeholder="Subject Email" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                    @endif
                    <textarea name="body" rows="6" required class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-mono leading-relaxed">{{ $tpl->body }}</textarea>
                    <div class="flex justify-end">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#144D29] text-white text-xs font-bold cursor-pointer">Simpan Template</button>
                    </div>
                </form>
            </div>
        @endforeach
    </div>
</div>
@endsection
