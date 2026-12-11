@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- WhatsApp OneSender --}}
        <div class="lg:col-span-6 space-y-5">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">WhatsApp OneSender</h2>
                        <p class="text-xs text-slate-400">Notifikasi ringkasan pagi, deadline todo, dan pengingat habit</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $settings['wa_enabled'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                        {{ $settings['wa_enabled'] ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>

                <form method="POST" action="{{ route('settings.whatsapp') }}" class="space-y-4">
                    @csrf

                    <label class="flex items-center gap-2.5 text-sm text-slate-700 cursor-pointer">
                        <input type="hidden" name="wa_enabled" value="0">
                        <input type="checkbox" name="wa_enabled" value="1" @checked($settings['wa_enabled']) class="rounded border-slate-300 text-brand-600">
                        <span class="font-medium">Aktifkan pengiriman notifikasi WhatsApp otomatis</span>
                    </label>

                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">OneSender API URL</label>
                        <input
                            type="url"
                            name="onesender_api_url"
                            value="{{ old('onesender_api_url', $settings['onesender_api_url']) }}"
                            placeholder="https://sender.api-wa.my.id/api/v1/messages"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-brand-500 outline-none"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">OneSender API Key</label>
                        <input
                            type="password"
                            name="onesender_api_key"
                            value="{{ old('onesender_api_key', $settings['onesender_api_key']) }}"
                            placeholder="Masukkan API Key dari dashboard OneSender"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-brand-500 outline-none"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Nomor WA Tujuan</label>
                        <input
                            type="text"
                            name="onesender_recipient_phone"
                            value="{{ old('onesender_recipient_phone', $settings['onesender_recipient_phone']) }}"
                            placeholder="6281234567890 atau 081234567890"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-brand-500 outline-none"
                        >
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Jam Ringkasan Pagi (WIB)</label>
                            <input
                                type="time"
                                name="wa_morning_time"
                                value="{{ old('wa_morning_time', $settings['wa_morning_time']) }}"
                                required
                                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 outline-none"
                            >
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Pengingat Habit Malam (WIB)</label>
                            <input
                                type="time"
                                name="wa_habit_evening_time"
                                value="{{ old('wa_habit_evening_time', $settings['wa_habit_evening_time']) }}"
                                required
                                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 outline-none"
                            >
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-semibold py-2.5 px-4 rounded-xl text-sm transition cursor-pointer">
                        Simpan Pengaturan WA
                    </button>
                </form>

                <div class="pt-3 border-t border-slate-100 flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('settings.whatsapp.test') }}">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold transition cursor-pointer">
                            📱 Tes Kirim WA
                        </button>
                    </form>
                    <form method="POST" action="{{ route('settings.whatsapp.run-now') }}">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-brand-50 hover:bg-brand-100 text-brand-700 text-xs font-semibold transition cursor-pointer">
                            🔔 Cek &amp; Kirim Pengingat Sekarang
                        </button>
                    </form>
                    <form method="POST" action="{{ route('settings.whatsapp.morning-now') }}">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition cursor-pointer">
                            ☀️ Kirim Ringkasan Pagi Sekarang
                        </button>
                    </form>
                </div>

                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 text-xs text-slate-600 space-y-1">
                    <div class="font-semibold text-slate-700">Status Scheduler / Cron Otomatis:</div>
                    @if ($settings['scheduler_last_run_at'])
                        <div class="text-emerald-700">
                            ✓ Terakhir berjalan: {{ \Carbon\Carbon::parse($settings['scheduler_last_run_at'])->translatedFormat('d M Y H:i:s') }} WIB
                        </div>
                    @else
                        <div class="text-amber-700">
                            ⚠ Scheduler belum pernah terdeteksi berjalan otomatis.
                        </div>
                        <div class="text-[11px] text-slate-500">
                            Di lokal, jalankan <code class="bg-white px-1.5 py-0.5 rounded border border-slate-200">php artisan schedule:work</code> di terminal kedua. Di cPanel, pastikan Cron Job <code class="bg-white px-1.5 py-0.5 rounded border border-slate-200">* * * * * php artisan schedule:run</code> aktif.
                        </div>
                    @endif
                </div>
            </div>

            {{-- Gemini AI & Keuangan --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Gemini AI &amp; Keuangan</h2>
                    <p class="text-xs text-slate-400">API Key untuk scan struk otomatis, batas budget bulanan, dan jam rekap WA malam</p>
                </div>

                <form method="POST" action="{{ route('settings.finance') }}" class="space-y-3.5">
                    @csrf
                    {{-- Urutan 1: Gemini Free Tier --}}
                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 space-y-3">
                        <div class="text-xs font-bold text-slate-800">1. Gemini Free Tier (Urutan Pertama)</div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Gemini API Key Free Tier</label>
                            <input
                                type="password"
                                name="gemini_api_key"
                                value="{{ old('gemini_api_key', $settings['gemini_api_key']) }}"
                                placeholder="AIza..."
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-brand-500 outline-none"
                            >
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-slate-600 mb-1">Model Utama</label>
                                <input
                                    type="text"
                                    name="gemini_model"
                                    value="{{ old('gemini_model', $settings['gemini_model']) }}"
                                    required
                                    placeholder="gemini-3.8-flash"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-brand-500 outline-none"
                                >
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-600 mb-1">Model Cadangan (pisah koma)</label>
                                <input
                                    type="text"
                                    name="gemini_fallback_models"
                                    value="{{ old('gemini_fallback_models', $settings['gemini_fallback_models']) }}"
                                    placeholder="gemini-3.5-flash, gemini-3.5-flash-lite"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-brand-500 outline-none"
                                >
                            </div>
                        </div>
                    </div>

                    {{-- Urutan 2: Groq Vision --}}
                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 space-y-3">
                        <div class="text-xs font-bold text-slate-800">2. Groq Vision (Otomatis jika Gemini Free sibuk / timeout)</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-slate-600 mb-1">Groq API Key</label>
                                <input
                                    type="password"
                                    name="groq_api_key"
                                    value="{{ old('groq_api_key', $settings['groq_api_key']) }}"
                                    placeholder="gsk_..."
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-brand-500 outline-none"
                                >
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-600 mb-1">Model Vision Groq</label>
                                <input
                                    type="text"
                                    name="groq_model"
                                    value="{{ old('groq_model', $settings['groq_model']) }}"
                                    placeholder="meta-llama/llama-4-scout-17b-16e-instruct"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-brand-500 outline-none"
                                >
                            </div>
                        </div>
                    </div>

                    {{-- Urutan 3: Gemini Pro --}}
                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 space-y-3">
                        <div class="text-xs font-bold text-slate-800">3. Gemini Pro (Otomatis jika Groq juga gagal)</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-slate-600 mb-1">Gemini Pro API Key</label>
                                <input
                                    type="password"
                                    name="gemini_backup_api_key"
                                    value="{{ old('gemini_backup_api_key', $settings['gemini_backup_api_key']) }}"
                                    placeholder="AIza..."
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-brand-500 outline-none"
                                >
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-600 mb-1">Model Gemini Pro (Opsional)</label>
                                <input
                                    type="text"
                                    name="gemini_backup_model"
                                    value="{{ old('gemini_backup_model', $settings['gemini_backup_model']) }}"
                                    placeholder="Kosongkan untuk pakai model utama"
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-brand-500 outline-none"
                                >
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Jam Rekap Keuangan WA (WIB)</label>
                        <input
                            type="time"
                            name="wa_finance_evening_time"
                            value="{{ old('wa_finance_evening_time', $settings['wa_finance_evening_time']) }}"
                            required
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 outline-none"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Batas Budget Bulanan Total (Rp)</label>
                        <input
                            type="number"
                            name="finance_monthly_budget"
                            value="{{ old('finance_monthly_budget', $settings['finance_monthly_budget']) }}"
                            min="0"
                            required
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-brand-500 outline-none"
                        >
                        <p class="mt-1 text-[11px] text-slate-400">Isi 0 jika belum ingin menetapkan batas budget total. Saldo awal tiap dompet diatur di menu <a href="{{ route('wallets.index') }}" class="text-brand-600 underline">Dompet &amp; Rekening</a>.</p>
                    </div>

                    <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-semibold py-2.5 px-4 rounded-xl text-sm transition cursor-pointer">
                        Simpan Pengaturan Gemini &amp; Keuangan
                    </button>
                </form>

                <div class="pt-3 border-t border-slate-100">
                    <form method="POST" action="{{ route('settings.whatsapp.finance-now') }}">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition cursor-pointer">
                            💰 Kirim Rekap Keuangan WA Sekarang
                        </button>
                    </form>
                </div>
            </div>

            {{-- Tema Tampilan --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5">
                <h2 class="text-sm font-bold text-slate-900 mb-1">Tema Tampilan</h2>
                <p class="text-xs text-slate-400 mb-3">Pilih warna aksen aplikasi. Bisa diganti kapan saja.</p>
                <form method="POST" action="{{ route('settings.theme') }}" class="grid grid-cols-2 gap-3">
                    @csrf
                    <button
                        type="submit"
                        name="ui_theme"
                        value="emerald"
                        class="flex items-center gap-3 p-3 rounded-xl border text-left transition cursor-pointer {{ $settings['ui_theme'] === 'emerald' ? 'border-emerald-500 bg-emerald-50/70 ring-2 ring-emerald-200' : 'border-slate-200 hover:bg-slate-50' }}"
                    >
                        <span class="w-6 h-6 rounded-full bg-emerald-600 shrink-0 shadow-xs"></span>
                        <div>
                            <div class="text-xs font-bold text-slate-900">Hijau Emerald</div>
                            <div class="text-[11px] text-slate-500">{{ $settings['ui_theme'] === 'emerald' ? 'Sedang aktif' : 'Klik untuk pakai' }}</div>
                        </div>
                    </button>

                    <button
                        type="submit"
                        name="ui_theme"
                        value="indigo"
                        class="flex items-center gap-3 p-3 rounded-xl border text-left transition cursor-pointer {{ $settings['ui_theme'] === 'indigo' ? 'border-indigo-500 bg-indigo-50/70 ring-2 ring-indigo-200' : 'border-slate-200 hover:bg-slate-50' }}"
                    >
                        <span class="w-6 h-6 rounded-full bg-indigo-600 shrink-0 shadow-xs"></span>
                        <div>
                            <div class="text-xs font-bold text-slate-900">Biru Indigo</div>
                            <div class="text-[11px] text-slate-500">{{ $settings['ui_theme'] === 'indigo' ? 'Sedang aktif' : 'Klik untuk pakai' }}</div>
                        </div>
                    </button>
                </form>
            </div>

            {{-- Ganti Password --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5">
                <h2 class="text-sm font-bold text-slate-900 mb-3">Keamanan Akun</h2>
                <form method="POST" action="{{ route('settings.password') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Password Saat Ini</label>
                        <input type="password" name="current_password" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-brand-500">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Password Baru</label>
                            <input type="password" name="password" required minlength="8" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-brand-500">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Ulangi Password Baru</label>
                            <input type="password" name="password_confirmation" required minlength="8" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-brand-500">
                        </div>
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold cursor-pointer">
                        Ubah Password
                    </button>
                </form>
            </div>
        </div>

        {{-- Google Calendar --}}
        <div class="lg:col-span-6 space-y-5">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Google Calendar (Sync 1 Arah)</h2>
                        <p class="text-xs text-slate-400">Todo ber-deadline otomatis masuk kalender; selesai diberi tanda [✓]</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $googleConnected ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                        {{ $googleConnected ? 'Terhubung' : 'Belum Terhubung' }}
                    </span>
                </div>

                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 text-xs text-slate-600">
                    <div class="font-semibold text-slate-700 mb-1">Authorized Redirect URI (untuk Google Cloud Console):</div>
                    <code class="block bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-[11px] text-brand-700 break-all">{{ $settings['google_redirect_uri'] }}</code>
                </div>

                <form method="POST" action="{{ route('settings.google') }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Google Client ID</label>
                        <input
                            type="text"
                            name="google_client_id"
                            value="{{ old('google_client_id', $settings['google_client_id']) }}"
                            placeholder="xxxx.apps.googleusercontent.com"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-brand-500 outline-none"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Google Client Secret</label>
                        <input
                            type="password"
                            name="google_client_secret"
                            value="{{ old('google_client_secret', $settings['google_client_secret']) }}"
                            placeholder="GOCSPX-..."
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-brand-500 outline-none"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Target Kalender</label>
                        @if (! empty($calendars))
                            <select name="google_calendar_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-brand-500 outline-none">
                                @foreach ($calendars as $cal)
                                    <option value="{{ $cal['id'] }}" @selected($settings['google_calendar_id'] === $cal['id'])>
                                        {{ $cal['summary'] }} {{ $cal['primary'] ? '(Utama)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        @else
                            <input
                                type="text"
                                name="google_calendar_id"
                                value="{{ old('google_calendar_id', $settings['google_calendar_id']) }}"
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-brand-500 outline-none"
                            >
                        @endif
                    </div>

                    <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-semibold py-2.5 px-4 rounded-xl text-sm transition cursor-pointer">
                        Simpan Kredensial Google
                    </button>
                </form>

                <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
                    <a href="{{ route('google.connect') }}" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition">
                        {{ $googleConnected ? '↻ Hubungkan Ulang Google Calendar' : '🔗 Hubungkan Google Calendar' }}
                    </a>
                    @if ($googleConnected)
                        <form method="POST" action="{{ route('google.disconnect') }}" onsubmit="return confirm('Putuskan koneksi Google Calendar?')">
                            @csrf
                            <button type="submit" class="px-3.5 py-2 rounded-xl text-rose-600 hover:bg-rose-50 text-xs font-semibold cursor-pointer">
                                Putuskan
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            {{-- Log Notifikasi WA --}}
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100">
                    <h2 class="text-sm font-bold text-slate-900">Riwayat Notifikasi WA (20 Terakhir)</h2>
                </div>
                @if ($logs->isEmpty())
                    <div class="p-6 text-center text-xs text-slate-400">Belum ada riwayat pengiriman WA.</div>
                @else
                    <div class="divide-y divide-slate-100 max-h-96 overflow-y-auto">
                        @foreach ($logs as $log)
                            <div class="px-4 py-3 text-xs space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-slate-700">{{ $log->type }} → {{ $log->recipient }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $log->status === 'sent' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                        {{ $log->status }}
                                    </span>
                                </div>
                                <div class="text-slate-500 line-clamp-2 whitespace-pre-line">{{ $log->message }}</div>
                                <div class="text-[10px] text-slate-400">{{ $log->created_at?->translatedFormat('d M Y H:i:s') }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
