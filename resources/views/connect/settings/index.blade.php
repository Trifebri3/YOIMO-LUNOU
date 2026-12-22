@extends('connect.layouts.app')

@section('title', 'Pengaturan & Bot Testing — YOIN Connect')
@section('page_title', 'Pengaturan Lanjutan, Bot Simulator & Kontrol Akses')
@section('page_subtitle', 'Panel tersembunyi untuk konfigurasi Fonnte, pengujian bot /digiservice, dan manajemen hak akses Super Admin.')

@section('content')
<div class="space-y-6" x-data="{ tab: 'simulator' }">
    <!-- Tabs -->
    <div class="flex flex-wrap gap-2">
        <button type="button" @click="tab = 'simulator'" :class="tab === 'simulator' ? 'bg-[#144D29] text-white' : 'bg-white text-slate-600 border border-slate-200'"
                class="px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer">
            🤖 Simulator Bot /digiservice
        </button>
        <button type="button" @click="tab = 'integration'" :class="tab === 'integration' ? 'bg-[#144D29] text-white' : 'bg-white text-slate-600 border border-slate-200'"
                class="px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer">
            ⚙️ Konfigurasi Fonnte & Testing
        </button>
        @if(Auth::user()->isSuperAdmin())
            <button type="button" @click="tab = 'access'" :class="tab === 'access' ? 'bg-[#144D29] text-white' : 'bg-white text-slate-600 border border-slate-200'"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer">
                🔐 Super Admin Feature Access Control
            </button>
        @endif
    </div>

    <!-- TAB 1: Interactive /digiservice Bot Simulator -->
    <div x-show="tab === 'simulator'" class="grid grid-cols-1 xl:grid-cols-12 gap-6"
         x-data="{
            phone: '6281234567890',
            senderName: 'Shandy',
            input: '',
            loading: false,
            messages: [
                { from: 'bot', text: 'Simulator siap! Ketik /digiservice atau klik tombol cepat di bawah untuk menguji alur 1. Konsultasi Langsung, 2. Perbaikan/Revisi, 3. Aduan/Kendala, 4. Lainnya.' }
            ],
            async sendMessage(customText = null) {
                const msg = (customText ?? this.input).trim();
                if (!msg || this.loading) return;
                this.messages.push({ from: 'user', text: msg });
                this.input = '';
                this.loading = true;
                try {
                    const res = await fetch('{{ route('connect.settings.simulate-bot') }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        body: JSON.stringify({ phone: this.phone, sender_name: this.senderName, message: msg })
                    });
                    const data = await res.json();
                    if (data.reply) {
                        this.messages.push({ from: 'bot', text: data.reply, ticket: data.ticket_code });
                    }
                } catch (e) {
                    this.messages.push({ from: 'bot', text: 'Terjadi kesalahan saat menghubungi simulator.' });
                } finally {
                    this.loading = false;
                }
            },
            async resetChat() {
                await fetch('{{ route('connect.settings.reset-simulator') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ phone: this.phone })
                });
                this.messages = [{ from: 'bot', text: 'Sesi simulator telah direset. Ketik /digiservice untuk memulai ulang.' }];
            }
         }">
        <div class="xl:col-span-7 bg-white border border-slate-200/70 rounded-3xl overflow-hidden shadow-xs flex flex-col h-[560px]">
            <div class="px-5 py-3.5 bg-[#144D29] text-white flex items-center justify-between">
                <div>
                    <div class="text-xs font-black">YOIN Connect — DigiService WhatsApp Simulator</div>
                    <div class="text-[10px] text-emerald-200">Laporan yang selesai di simulator langsung masuk ke Revision Inbox</div>
                </div>
                <button type="button" @click="resetChat()" class="px-2.5 py-1 rounded-lg bg-white/15 hover:bg-white/25 text-[10px] font-bold cursor-pointer">Reset Sesi</button>
            </div>

            <div class="flex-1 overflow-y-auto p-4 space-y-3 bg-slate-50">
                <template x-for="(m, idx) in messages" :key="idx">
                    <div :class="m.from === 'user' ? 'flex justify-end' : 'flex justify-start'">
                        <div :class="m.from === 'user' ? 'bg-[#144D29] text-white rounded-2xl rounded-tr-sm' : 'bg-white border border-slate-200 text-slate-800 rounded-2xl rounded-tl-sm'"
                             class="max-w-[85%] px-4 py-2.5 text-xs whitespace-pre-line shadow-2xs">
                            <div x-text="m.text"></div>
                            <template x-if="m.ticket">
                                <div class="mt-2 pt-2 border-t border-slate-100 text-[10px] font-bold text-[#144D29]">
                                    Tiket tersimpan: <span x-text="m.ticket"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            <div class="p-3 bg-white border-t border-slate-100 space-y-2">
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" @click="sendMessage('{{ $integration->bot_trigger }}')" class="px-2.5 py-1 rounded-lg bg-emerald-50 text-[#144D29] text-[10px] font-bold cursor-pointer">{{ $integration->bot_trigger }}</button>
                    <button type="button" @click="sendMessage('1')" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-[10px] font-bold cursor-pointer">1 (Konsultasi)</button>
                    <button type="button" @click="sendMessage('2')" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-[10px] font-bold cursor-pointer">2 (Revisi)</button>
                    <button type="button" @click="sendMessage('3')" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-[10px] font-bold cursor-pointer">3 (Aduan)</button>
                    <button type="button" @click="sendMessage('4')" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-[10px] font-bold cursor-pointer">4 (Lainnya)</button>
                    <button type="button" @click="sendMessage('BATAL')" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-600 text-[10px] font-bold cursor-pointer">BATAL</button>
                </div>
                <form @submit.prevent="sendMessage()" class="flex gap-2">
                    <input type="text" x-model="input" placeholder="Ketik pesan simulasi..." class="flex-1 px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                    <button type="submit" :disabled="loading" class="px-4 py-2 rounded-xl bg-[#144D29] text-white text-xs font-bold cursor-pointer">Kirim</button>
                </form>
            </div>
        </div>

        <div class="xl:col-span-5 space-y-4">
            <div class="bg-white border border-slate-200/70 rounded-3xl p-5 shadow-xs space-y-3">
                <h3 class="text-xs font-black text-slate-900 uppercase">Identitas Pengirim Simulasi</h3>
                <div>
                    <label class="text-[11px] font-bold text-slate-500">Nomor WA Simulasi</label>
                    <input type="text" x-model="phone" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-mono font-bold">
                </div>
                <div>
                    <label class="text-[11px] font-bold text-slate-500">Nama Pengirim</label>
                    <input type="text" x-model="senderName" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                </div>
            </div>

            <div class="bg-white border border-slate-200/70 rounded-3xl p-5 shadow-xs space-y-2">
                <h3 class="text-xs font-black text-slate-900 uppercase">Endpoint Webhook Fonnte</h3>
                <p class="text-[11px] text-slate-500">Pasang URL ini pada dashboard Fonnte (mendukung GET & POST):</p>
                <div class="p-3 rounded-xl bg-slate-900 text-emerald-300 font-mono text-[11px] break-all">
                    {{ url('/api/webhook/fonnte') }}
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 2: Fonnte Config & Direct Test Send -->
    <div x-show="tab === 'integration'" x-cloak class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <div class="xl:col-span-7 bg-white border border-slate-200/70 rounded-3xl p-6 shadow-xs space-y-4">
            <h2 class="text-sm font-black text-slate-900">Konfigurasi Integrasi Fonnte & Bot Trigger</h2>
            <form action="{{ route('connect.settings.integration.update') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="text-[11px] font-bold text-slate-500 uppercase">Nama Device</label>
                        <input type="text" name="device_name" value="{{ $integration->device_name }}" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                    </div>
                    <div>
                        <label class="text-[11px] font-bold text-slate-500 uppercase">Nomor WhatsApp Bot</label>
                        <input type="text" name="device_number" value="{{ $integration->device_number }}" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-mono font-bold">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="text-[11px] font-bold text-slate-500 uppercase">Fonnte Device Token (Kosongkan jika tetap)</label>
                        <input type="password" name="api_token" placeholder="••••••••••••" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-mono">
                    </div>
                    <div>
                        <label class="text-[11px] font-bold text-slate-500 uppercase">Kata Kunci Trigger Bot</label>
                        <input type="text" name="bot_trigger" value="{{ $integration->bot_trigger }}" required class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-mono font-bold">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="text-[11px] font-bold text-slate-500 uppercase">WA Notifikasi Admin Default</label>
                        <input type="text" name="default_admin_whatsapp" value="{{ $integration->default_admin_whatsapp }}" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-mono">
                    </div>
                    <div>
                        <label class="text-[11px] font-bold text-slate-500 uppercase">Email Notifikasi Admin Default</label>
                        <input type="email" name="default_admin_email" value="{{ $integration->default_admin_email }}" class="mt-1 w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                    </div>
                </div>
                <label class="flex items-center gap-2 text-xs font-bold text-slate-700">
                    <input type="checkbox" name="is_active" value="1" @checked($integration->is_active) class="rounded border-slate-300 text-[#144D29]">
                    Aktifkan Webhook Bot WhatsApp
                </label>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#144D29] text-white text-xs font-bold cursor-pointer">Simpan Konfigurasi</button>
            </form>
        </div>

        <div class="xl:col-span-5 space-y-6">
            <div class="bg-white border border-slate-200/70 rounded-3xl p-6 shadow-xs space-y-3">
                <h3 class="text-sm font-black text-slate-900">Uji Kirim Pesan Langsung</h3>
                <form action="{{ route('connect.settings.test-send') }}" method="POST" class="space-y-3">
                    @csrf
                    <select name="channel" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-bold">
                        <option value="whatsapp">WhatsApp (Fonnte)</option>
                        <option value="email">Email (SMTP)</option>
                    </select>
                    <input type="text" name="recipient" required placeholder="628xxxxxxxxxx atau email@domain.com" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                    <textarea name="message" rows="3" required class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">Uji coba pengiriman dari YOIN Connect.</textarea>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-800 text-white text-xs font-bold cursor-pointer">Kirim Pesan Uji Coba</button>
                </form>
            </div>

            <div class="bg-white border border-slate-200/70 rounded-3xl p-5 shadow-xs space-y-2">
                <h3 class="text-xs font-black text-slate-900 uppercase">Log Webhook Masuk Terbaru</h3>
                <div class="space-y-2 max-h-56 overflow-y-auto">
                    @forelse($recentWebhooks as $wh)
                        <div class="p-2.5 rounded-xl bg-slate-50 text-[11px] flex items-center justify-between">
                            <div>
                                <span class="font-mono font-bold text-slate-700">{{ $wh->sender ?: '-' }}</span>
                                <span class="text-slate-400 ml-1">{{ $wh->created_at->diffForHumans() }}</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-white border border-slate-200">{{ $wh->status }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada webhook masuk.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 3: Super Admin Feature Access Control -->
    @if(Auth::user()->isSuperAdmin())
        <div x-show="tab === 'access'" x-cloak class="bg-white border border-slate-200/70 rounded-3xl shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-100">
                <h2 class="text-sm font-black text-slate-900">Super Admin — Feature Access Control</h2>
                <p class="text-[11px] text-slate-400">Tentukan pengguna YOIN mana saja yang boleh mengakses modul YOIN Connect beserta peran operasionalnya.</p>
            </div>
            <div class="divide-y divide-slate-100">
                @foreach($users as $u)
                    @php $acc = $u->connectAccess; @endphp
                    <form action="{{ route('connect.settings.access.update', $u) }}" method="POST" class="p-4 grid grid-cols-1 lg:grid-cols-12 gap-3 items-center">
                        @csrf
                        <div class="lg:col-span-3">
                            <div class="text-xs font-bold text-slate-900">{{ $u->name }}</div>
                            <div class="text-[10px] text-slate-400">{{ $u->email }} · ({{ $u->role }})</div>
                        </div>
                        <div class="lg:col-span-2">
                            <label class="inline-flex items-center gap-2 text-xs font-bold cursor-pointer">
                                <input type="checkbox" name="is_enabled" value="1" @checked($u->isSuperAdmin() || $acc?->is_enabled) @disabled($u->isSuperAdmin()) class="rounded border-slate-300 text-[#144D29]">
                                <span class="{{ ($u->isSuperAdmin() || $acc?->is_enabled) ? 'text-[#144D29]' : 'text-slate-400' }}">
                                    {{ $u->isSuperAdmin() ? 'Super Admin' : ($acc?->is_enabled ? 'Enabled' : 'Disabled') }}
                                </span>
                            </label>
                        </div>
                        <div class="lg:col-span-2">
                            <select name="role" class="w-full px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                                @foreach(\App\Models\ConnectFeatureAccess::ROLES as $rKey => $rLabel)
                                    <option value="{{ $rKey }}" @selected(($acc?->role ?? 'team_member') === $rKey)>{{ $rLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="lg:col-span-3 flex flex-wrap gap-2 text-[11px] font-semibold text-slate-600">
                            <label class="flex items-center gap-1"><input type="checkbox" name="can_create_reports" value="1" @checked($acc?->can_create_reports ?? true) class="rounded"> Lapor</label>
                            <label class="flex items-center gap-1"><input type="checkbox" name="can_update_status" value="1" @checked($acc?->can_update_status ?? false) class="rounded"> Status</label>
                            <label class="flex items-center gap-1"><input type="checkbox" name="can_manage_contacts" value="1" @checked($acc?->can_manage_contacts ?? false) class="rounded"> Kontak</label>
                            <label class="flex items-center gap-1"><input type="checkbox" name="can_view_reports" value="1" @checked($acc?->can_view_reports ?? true) class="rounded"> Lihat</label>
                        </div>
                        <div class="lg:col-span-2 text-right">
                            @if(!$u->isSuperAdmin())
                                <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-[#144D29] text-white text-xs font-bold cursor-pointer">Simpan</button>
                            @else
                                <span class="text-[10px] font-bold text-slate-400 uppercase">Selalu Aktif</span>
                            @endif
                        </div>
                    </form>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
