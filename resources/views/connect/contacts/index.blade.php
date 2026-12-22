@extends('connect.layouts.app')

@section('title', 'Contacts — YOIN Connect')
@section('page_title', 'Contact & Customer Management')
@section('page_subtitle', 'Kelola kontak customer/tim dan kirim chat WhatsApp atau Email langsung dengan pilihan template.')

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-12 gap-6"
     x-data="{
        chatOpen: false,
        contactId: '',
        workspaceId: '',
        recipientName: '',
        recipientPhone: '',
        recipientEmail: '',
        projectName: 'Umum',
        channel: 'whatsapp',
        selectedTemplateId: '',
        subject: '',
        message: '',
        templates: @js($templates),
        openChat(c) {
            this.contactId = c.id || '';
            this.workspaceId = c.workspace_id || '';
            this.recipientName = c.name || '';
            this.recipientPhone = c.phone || '';
            this.recipientEmail = c.email || '';
            this.projectName = c.workspace_name || 'Umum';
            this.channel = c.phone ? 'whatsapp' : 'email';
            this.selectedTemplateId = '';
            this.subject = '';
            this.message = `Halo, ${this.recipientName}!\n\n`;
            this.chatOpen = true;
        },
        applyTemplate() {
            const tpl = this.templates.find(t => String(t.id) === String(this.selectedTemplateId));
            if (!tpl) return;
            const replaceVars = (str) => (str || '')
                .replaceAll('@{{name}}', this.recipientName || 'Kak')
                .replaceAll('@{{phone}}', this.recipientPhone || '-')
                .replaceAll('@{{project}}', this.projectName || 'Umum')
                .replaceAll('@{{ticket_code}}', '-')
                .replaceAll('@{{type}}', 'Pesan')
                .replaceAll('@{{section}}', '-')
                .replaceAll('@{{status}}', 'Active')
                .replaceAll('@{{deadline}}', '-')
                .replaceAll('@{{notes}}', '-');
            this.message = replaceVars(tpl.body);
            this.subject = replaceVars(tpl.subject || tpl.name);
        }
     }">

    <!-- Left: Add Contact Form -->
    <div class="xl:col-span-4">
        <div class="bg-white border border-slate-200/80 rounded-2xl p-6 shadow-2xs">
            <h2 class="text-sm font-bold text-slate-900 mb-4">Tambah Kontak / Customer</h2>
            <form action="{{ route('connect.contacts.store') }}" method="POST" class="space-y-3.5">
                @csrf
                <div>
                    <label class="text-xs font-semibold text-slate-600">Nama Lengkap</label>
                    <input type="text" name="name" required placeholder="Shandy M. Yusuf" class="mt-1 w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-medium">
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-600">Nomor WhatsApp</label>
                    <input type="text" name="phone" required placeholder="628xxxxxxxxxx" class="mt-1 w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-mono">
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-600">Email (Opsional)</label>
                    <input type="email" name="email" placeholder="nama@email.com" class="mt-1 w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-semibold text-slate-600">Peran / Label</label>
                        <input type="text" name="role_label" placeholder="Customer / Tim" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-600">Workspace</label>
                        <select name="workspace_id" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                            <option value="">-- Umum --</option>
                            @foreach($workspaces as $ws)
                                <option value="{{ $ws->id }}">{{ $ws->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="flex items-center gap-4 pt-1">
                    <label class="flex items-center gap-2 text-xs font-medium text-slate-700">
                        <input type="checkbox" name="prefer_whatsapp" value="1" checked class="rounded border-slate-300 text-[#144D29]">
                        Notif WhatsApp
                    </label>
                    <label class="flex items-center gap-2 text-xs font-medium text-slate-700">
                        <input type="checkbox" name="prefer_email" value="1" class="rounded border-slate-300 text-[#144D29]">
                        Notif Email
                    </label>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-full bg-[#144D29] hover:bg-[#0f3b1f] text-white text-xs font-bold cursor-pointer">Simpan Kontak</button>
            </form>
        </div>
    </div>

    <!-- Right: Contact List + 1-Click Send Chat -->
    <div class="xl:col-span-8">
        <div class="bg-white border border-slate-200/80 rounded-2xl shadow-2xs overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row gap-2 justify-between">
                <form method="GET" class="flex gap-2 flex-1">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, nomor WA, email..." class="flex-1 px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-full">
                    <button type="submit" class="px-4 py-2 rounded-full bg-slate-800 text-white text-xs font-semibold cursor-pointer">Cari</button>
                </form>
                <button type="button" @click="openChat({ name: '', phone: '', email: '', workspace_name: 'Umum' })"
                        class="px-4 py-2 rounded-full bg-[#144D29] hover:bg-[#0f3b1f] text-white text-xs font-bold cursor-pointer shrink-0">
                    + Kirim Chat Baru
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-100 text-[10px] font-bold uppercase text-slate-400">
                        <tr>
                            <th class="px-5 py-3">Nama & Label</th>
                            <th class="px-5 py-3">WhatsApp & Email</th>
                            <th class="px-5 py-3">Workspace</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($contacts as $contact)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-5 py-3.5">
                                    <div class="font-bold text-slate-800">{{ $contact->name }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $contact->role_label ?: 'Customer / Kontak' }}</div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-mono font-semibold text-[#144D29]">{{ $contact->phone }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $contact->email ?: '-' }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-slate-600">{{ $contact->workspace?->name ?: 'Umum' }}</td>
                                <td class="px-5 py-3.5 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button type="button"
                                                @click="openChat({
                                                    id: '{{ $contact->id }}',
                                                    workspace_id: '{{ $contact->workspace_id ?? '' }}',
                                                    name: @js($contact->name),
                                                    phone: @js($contact->phone),
                                                    email: @js($contact->email ?? ''),
                                                    workspace_name: @js($contact->workspace?->name ?: 'Umum')
                                                })"
                                                class="px-3 py-1.5 rounded-full bg-[#144D29] hover:bg-[#0f3b1f] text-white text-[11px] font-bold cursor-pointer">
                                            Kirim Chat
                                        </button>
                                        <form action="{{ route('connect.contacts.destroy', $contact) }}" method="POST" onsubmit="return confirm('Hapus kontak ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-full text-rose-600 hover:bg-rose-50 text-[11px] font-semibold cursor-pointer">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-10 text-center text-slate-400">Belum ada kontak tersimpan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-slate-100">{{ $contacts->links() }}</div>
        </div>
    </div>

    <!-- Modal: Kirim Chat ke Customer + Pilih Template -->
    <div x-show="chatOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.away="chatOpen = false" class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Kirim Chat ke Customer</h3>
                    <p class="text-[11px] text-slate-400">Pilih template pesan lalu sesuaikan sebelum mengirim.</p>
                </div>
                <button type="button" @click="chatOpen = false" class="text-slate-400 hover:text-slate-600 text-sm font-bold cursor-pointer">✕</button>
            </div>

            <form action="{{ route('connect.contacts.send-chat') }}" method="POST" class="space-y-3.5">
                @csrf
                <input type="hidden" name="contact_id" :value="contactId">
                <input type="hidden" name="workspace_id" :value="workspaceId">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-semibold text-slate-600">Nama Penerima</label>
                        <input type="text" name="recipient_name" x-model="recipientName" required class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-medium">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-600">Kanal Pengiriman</label>
                        <select name="channel" x-model="channel" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                            <option value="whatsapp">WhatsApp (Fonnte)</option>
                            <option value="email">Email (SMTP)</option>
                            <option value="both">WhatsApp + Email</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div x-show="channel === 'whatsapp' || channel === 'both'">
                        <label class="text-xs font-semibold text-slate-600">Nomor WhatsApp</label>
                        <input type="text" name="recipient_phone" x-model="recipientPhone" placeholder="628xxxxxxxxxx" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-mono">
                    </div>
                    <div x-show="channel === 'email' || channel === 'both'">
                        <label class="text-xs font-semibold text-slate-600">Alamat Email</label>
                        <input type="email" name="recipient_email" x-model="recipientEmail" placeholder="customer@email.com" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                    </div>
                </div>

                <!-- Template Picker -->
                <div class="p-3 rounded-2xl bg-emerald-50/70 border border-emerald-200/70 space-y-1.5">
                    <label class="text-xs font-bold text-[#144D29]">Pilih Template Pesan</label>
                    <select x-model="selectedTemplateId" @change="applyTemplate()"
                            class="w-full px-3 py-2 text-xs bg-white border border-emerald-200 rounded-xl font-semibold text-slate-700">
                        <option value="">-- Tulis Pesan Manual --</option>
                        <template x-for="tpl in templates" :key="tpl.id">
                            <option :value="tpl.id" x-text="`[${tpl.channel.toUpperCase()}] ${tpl.name}`"></option>
                        </template>
                    </select>
                </div>

                <div x-show="channel === 'email' || channel === 'both'">
                    <label class="text-xs font-semibold text-slate-600">Subject Email</label>
                    <input type="text" name="subject" x-model="subject" placeholder="[YOIN Connect] Pesan dari Tim YOIN" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                </div>

                <div>
                    <label class="text-xs font-semibold text-slate-600">Isi Pesan (Bisa Diedit)</label>
                    <textarea name="message" x-model="message" rows="6" required class="mt-1 w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl leading-relaxed"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="chatOpen = false" class="px-4 py-2 rounded-full bg-slate-100 text-xs font-semibold text-slate-600 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-full bg-[#144D29] hover:bg-[#0f3b1f] text-white text-xs font-bold cursor-pointer">Kirim Sekarang</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
