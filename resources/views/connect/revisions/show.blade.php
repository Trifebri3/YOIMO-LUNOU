@extends('connect.layouts.app')

@section('title', $revision->ticket_code.' — YOIN Connect')
@section('page_title', 'Detail Laporan '.$revision->ticket_code)
@section('page_subtitle', $revision->type_label.' · '.($revision->workspace?->name ?: $revision->project_name))

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
    <!-- Left: Detail, Timeline, Tasks -->
    <div class="xl:col-span-8 space-y-6">
        <div class="bg-white border border-slate-200/70 rounded-3xl p-6 shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="font-mono text-sm font-black text-[#144D29]">{{ $revision->ticket_code }}</span>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700">{{ $revision->type_label }}</span>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">{{ $revision->priority }}</span>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $revision->status === 'Completed' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' }}">
                    {{ $revision->status }}
                </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                <div class="p-3 rounded-2xl bg-slate-50">
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Pelapor</div>
                    <div class="font-bold text-slate-800 mt-0.5">{{ $revision->sender_name }}</div>
                    <div class="text-[11px] text-slate-500">{{ $revision->sender_phone ?: '-' }}</div>
                </div>
                <div class="p-3 rounded-2xl bg-slate-50">
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Project / Workspace</div>
                    <div class="font-bold text-slate-800 mt-0.5">{{ $revision->workspace?->name ?: $revision->project_name }}</div>
                </div>
                <div class="p-3 rounded-2xl bg-slate-50">
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Bagian / Topik</div>
                    <div class="font-bold text-slate-800 mt-0.5">{{ $revision->work_section ?: '-' }}</div>
                </div>
                <div class="p-3 rounded-2xl bg-slate-50">
                    <div class="text-[10px] font-bold text-slate-400 uppercase">{{ $revision->type === 'consultation' ? 'Jadwal & Format' : 'Deadline' }}</div>
                    <div class="font-bold text-slate-800 mt-0.5">
                        {{ $revision->consultation_schedule ?: ($revision->deadline ? $revision->deadline->format('d M Y') : '-') }}
                    </div>
                    @if($revision->consultation_format)
                        <div class="text-[11px] text-slate-500">{{ $revision->consultation_format }}</div>
                    @endif
                </div>
            </div>

            <div>
                <div class="text-[11px] font-bold text-slate-400 uppercase mb-1.5">Deskripsi Laporan</div>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 text-xs text-slate-700 whitespace-pre-line leading-relaxed">{{ $revision->description }}</div>
            </div>
        </div>

        <!-- Follow-up Tasks -->
        <div class="bg-white border border-slate-200/70 rounded-3xl p-6 shadow-xs space-y-4">
            <h2 class="text-sm font-black text-slate-900">Task Tindak Lanjut (Status Independen)</h2>

            <form action="{{ route('connect.tasks.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                @csrf
                <input type="hidden" name="revision_id" value="{{ $revision->id }}">
                <input type="hidden" name="workspace_id" value="{{ $revision->workspace_id }}">
                <input type="text" name="title" required placeholder="Tambah task tindak lanjut..." class="sm:col-span-5 px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                <select name="assigned_to" class="sm:col-span-3 px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                    <option value="">-- PIC --</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                    @endforeach
                </select>
                <select name="priority" class="sm:col-span-2 px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                    @foreach(\App\Models\ConnectRevision::PRIORITIES as $p)
                        <option value="{{ $p }}" @selected($p === 'Medium')>{{ $p }}</option>
                    @endforeach
                </select>
                <button type="submit" class="sm:col-span-2 py-2 rounded-xl bg-[#144D29] text-white text-xs font-bold cursor-pointer">+ Task</button>
            </form>

            <div class="space-y-2">
                @forelse($revision->tasks as $task)
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100 flex items-center justify-between gap-3">
                        <div>
                            <div class="text-xs font-bold text-slate-800">{{ $task->title }}</div>
                            <div class="text-[11px] text-slate-400">PIC: {{ $task->assignee_name ?: '-' }} · Prioritas: {{ $task->priority }}</div>
                        </div>
                        <form action="{{ route('connect.tasks.update-status', $task) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <select name="status" onchange="this.form.submit()" class="px-2.5 py-1 text-[11px] font-bold rounded-xl border border-slate-200 bg-white">
                                @foreach(\App\Models\ConnectTask::STATUSES as $st)
                                    <option value="{{ $st }}" @selected($task->status === $st)>{{ $st }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada task tindak lanjut.</p>
                @endforelse
            </div>
        </div>

        <!-- Revision History Timeline -->
        <div class="bg-white border border-slate-200/70 rounded-3xl p-6 shadow-xs space-y-4">
            <h2 class="text-sm font-black text-slate-900">Riwayat Pembaruan Status</h2>
            <div class="space-y-3">
                @forelse($revision->updates as $upd)
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="font-bold text-slate-800">{{ $upd->old_status }} → <span class="text-[#144D29]">{{ $upd->new_status }}</span></span>
                            <span class="text-slate-400">{{ $upd->updated_by_name }} · {{ $upd->created_at->format('d M Y H:i') }}</span>
                        </div>
                        @if($upd->notes)
                            <p class="text-xs text-slate-600 mt-1.5">{{ $upd->notes }}</p>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada riwayat perubahan status.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Right: Update Status & Auto Notification -->
    <div class="xl:col-span-4 space-y-6">
        <div class="bg-white border border-slate-200/70 rounded-3xl p-6 shadow-xs space-y-4">
            <h2 class="text-sm font-black text-slate-900">Perbarui Status & Kirim Notifikasi</h2>
            <p class="text-[11px] text-slate-400">Saat status diubah, sistem otomatis mengirim pesan WA/Email ke pelapor menggunakan template aktif.</p>

            <form action="{{ route('connect.revisions.update-status', $revision) }}" method="POST" class="space-y-4">
                @csrf
                @method('PATCH')
                <div>
                    <label class="text-[11px] font-bold text-slate-500 uppercase">Status Baru</label>
                    <select name="status" required class="mt-1 w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl font-bold">
                        @foreach(\App\Models\ConnectRevision::STATUSES as $st)
                            <option value="{{ $st }}" @selected($revision->status === $st)>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-[11px] font-bold text-slate-500 uppercase">Catatan Perubahan / Tindak Lanjut</label>
                    <textarea name="notes" rows="4" placeholder="Contoh: Grafik sensor dan filter tanggal sudah diperbaiki, silakan dicek kembali." class="mt-1 w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl font-medium"></textarea>
                </div>
                <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                    <input type="checkbox" name="notify_sender" value="1" checked class="rounded border-slate-300 text-[#144D29] focus:ring-[#144D29]">
                    <span>Kirim pesan otomatis ke pelapor (WA / Email)</span>
                </label>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-[#144D29] hover:bg-[#0f3b1f] text-white text-xs font-bold transition-colors cursor-pointer">
                    Simpan Status & Kirim
                </button>
            </form>
        </div>

        <!-- Quick Direct Chat to Reporter with Template Picker -->
        <div class="bg-white border border-slate-200/70 rounded-3xl p-6 shadow-xs space-y-3"
             x-data="{
                channel: 'whatsapp',
                selectedTemplateId: '',
                subject: '[YOIN Connect] Update {{ $revision->ticket_code }}',
                message: 'Halo, {{ $revision->sender_name }}!\n\nTerkait laporan {{ $revision->ticket_code }} pada project {{ $revision->workspace?->name ?: $revision->project_name }}:\n',
                templates: @js($templates),
                applyTemplate() {
                    const tpl = this.templates.find(t => String(t.id) === String(this.selectedTemplateId));
                    if (!tpl) return;
                    const replaceVars = (str) => (str || '')
                        .replaceAll('@{{ticket_code}}', @js($revision->ticket_code))
                        .replaceAll('@{{name}}', @js($revision->sender_name))
                        .replaceAll('@{{phone}}', @js($revision->sender_phone ?: '-'))
                        .replaceAll('@{{project}}', @js($revision->workspace?->name ?: ($revision->project_name ?: 'Umum')))
                        .replaceAll('@{{type}}', @js($revision->type_label))
                        .replaceAll('@{{section}}', @js($revision->work_section ?: '-'))
                        .replaceAll('@{{priority}}', @js($revision->priority))
                        .replaceAll('@{{status}}', @js($revision->status))
                        .replaceAll('@{{deadline}}', @js($revision->consultation_schedule ?: ($revision->deadline ? $revision->deadline->translatedFormat('d F Y') : '-')))
                        .replaceAll('@{{notes}}', '-');
                    this.message = replaceVars(tpl.body);
                    this.subject = replaceVars(tpl.subject || tpl.name);
                }
             }">
            <h2 class="text-sm font-black text-slate-900">Kirim Chat ke Customer / Pelapor</h2>
            <p class="text-[11px] text-slate-400">Pilih template pesan dan kirim langsung via WhatsApp atau Email.</p>

            <form action="{{ route('connect.contacts.send-chat') }}" method="POST" class="space-y-3">
                @csrf
                <input type="hidden" name="revision_id" value="{{ $revision->id }}">
                <input type="hidden" name="workspace_id" value="{{ $revision->workspace_id }}">
                <input type="hidden" name="contact_id" value="{{ $revision->contact_id }}">
                <input type="hidden" name="recipient_name" value="{{ $revision->sender_name }}">
                <input type="hidden" name="recipient_phone" value="{{ $revision->sender_phone }}">
                <input type="hidden" name="recipient_email" value="{{ $revision->sender_email }}">
                <input type="hidden" name="subject" :value="subject">

                <div class="grid grid-cols-2 gap-2">
                    <select x-model="selectedTemplateId" @change="applyTemplate()"
                            class="col-span-2 px-3 py-2 text-xs bg-emerald-50/70 border border-emerald-200 rounded-xl font-semibold text-[#144D29]">
                        <option value="">-- Pilih Template Pesan --</option>
                        <template x-for="tpl in templates" :key="tpl.id">
                            <option :value="tpl.id" x-text="`[${tpl.channel.toUpperCase()}] ${tpl.name}`"></option>
                        </template>
                    </select>
                </div>

                <select name="channel" x-model="channel" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                    <option value="whatsapp">WhatsApp ({{ $revision->sender_phone ?: 'Belum ada nomor' }})</option>
                    <option value="email">Email ({{ $revision->sender_email ?: 'Belum ada email' }})</option>
                    <option value="both">WhatsApp + Email</option>
                </select>

                <textarea name="message" x-model="message" rows="4" required class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl leading-relaxed"></textarea>

                <button type="submit" class="w-full py-2 rounded-full bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">
                    Kirim Chat Sekarang
                </button>
            </form>
        </div>

        <div class="bg-white border border-slate-200/70 rounded-3xl p-6 shadow-xs space-y-3">
            <h3 class="text-xs font-black text-slate-900 uppercase tracking-wider">Log Pesan Terkait</h3>
            @forelse($revision->messages as $msg)
                <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100 text-[11px]">
                    <div class="flex items-center justify-between font-bold">
                        <span class="uppercase text-slate-700">{{ $msg->channel }} → {{ $msg->recipient }}</span>
                        <span class="{{ $msg->delivery_status === 'sent' ? 'text-emerald-600' : ($msg->delivery_status === 'failed' ? 'text-rose-600' : 'text-amber-600') }}">
                            {{ $msg->delivery_status }}
                        </span>
                    </div>
                    <p class="text-slate-500 mt-1 line-clamp-3">{{ $msg->content }}</p>
                </div>
            @empty
                <p class="text-xs text-slate-400">Belum ada log notifikasi.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
