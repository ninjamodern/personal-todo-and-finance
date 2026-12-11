@extends('layouts.app')

@section('title', 'Dompet & Rekening')

@section('content')
    <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="text-xs font-medium text-slate-500">Total Saldo Semua Dompet &amp; Rekening Aktif</div>
            <div class="mt-1 text-2xl font-bold {{ $totalBalance >= 0 ? 'text-brand-700' : 'text-rose-600' }}">
                {{ \App\Support\Money::format($totalBalance) }}
            </div>
        </div>
        <a href="{{ route('finance.index') }}" class="px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-semibold transition self-start sm:self-center">
            ← Kembali ke Keuangan
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- Add Wallet Form --}}
        <div class="lg:col-span-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5">
                <h2 class="text-sm font-bold text-slate-900 mb-1">Tambah Dompet / Rekening</h2>
                <p class="text-xs text-slate-400 mb-4">Pisahkan saldo Cash, Bank (BCA, BRI, Mandiri), dan E-Wallet (GoPay, OVO, Dana).</p>

                <form method="POST" action="{{ route('wallets.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Nama Dompet / Rekening *</label>
                        <input
                            type="text"
                            name="name"
                            required
                            placeholder="Contoh: BCA Pribadi, BCA Bisnis, GoPay"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-brand-500 outline-none"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Nomor Rekening / No. E-Wallet (Opsional)</label>
                        <input
                            type="text"
                            name="account_number"
                            placeholder="Contoh: 1234567890 atau 0812xxxx"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-brand-500 outline-none"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Jenis *</label>
                        <select name="type" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-brand-500 outline-none">
                            @foreach (\App\Models\Wallet::TYPES as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Saldo Awal (Rp) *</label>
                        <input
                            type="text"
                            inputmode="decimal"
                            name="initial_balance"
                            value="{{ old('initial_balance', '0') }}"
                            required
                            placeholder="Contoh: 85661585,51"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-brand-500 outline-none"
                        >
                        <p class="mt-1 text-[11px] text-slate-400">Bisa pakai koma untuk sen, misal <code>85661585,51</code> atau <code>85.661.585,51</code>.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Warna Label</label>
                        <div class="flex items-center gap-3">
                            <input type="color" name="color" value="#059669" class="w-11 h-10 rounded-lg border border-slate-300 cursor-pointer">
                            <span class="text-xs text-slate-500">Penanda warna rekening</span>
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-semibold py-2.5 px-4 rounded-xl text-sm transition cursor-pointer">
                        + Tambah Rekening
                    </button>
                </form>
            </div>
        </div>

        {{-- Wallet List --}}
        <div class="lg:col-span-8">
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100">
                    <h2 class="text-sm font-bold text-slate-900">Daftar Dompet &amp; Rekening ({{ $wallets->count() }})</h2>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($wallets as $wallet)
                        <div class="p-4 space-y-3 {{ $wallet->is_active ? '' : 'opacity-60 bg-slate-50/50' }}">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-3">
                                    <x-wallet-icon :wallet="$wallet" size="lg" />
                                    <div>
                                        <div class="text-sm font-bold text-slate-900">
                                            {{ $wallet->name }}
                                            @if ($wallet->account_number)
                                                <span class="font-mono text-xs font-normal text-slate-500 ml-1">· {{ $wallet->account_number }}</span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-slate-400">{{ $wallet->typeLabel() }} · Saldo awal: {{ \App\Support\Money::format($wallet->initial_balance) }}</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm font-bold {{ $wallet->computed_balance >= 0 ? 'text-brand-700' : 'text-rose-600' }}">
                                        {{ \App\Support\Money::format($wallet->computed_balance) }}
                                    </div>
                                    <div class="text-[10px] text-slate-400">Saldo saat ini</div>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('wallets.update', $wallet) }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center pt-1">
                                @csrf
                                @method('PUT')
                                <div class="sm:col-span-1">
                                    <input type="color" name="color" value="{{ $wallet->color }}" class="w-8 h-8 rounded-lg border border-slate-200 cursor-pointer">
                                </div>
                                <div class="sm:col-span-3">
                                    <input type="text" name="name" value="{{ $wallet->name }}" required placeholder="Nama rekening" class="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs outline-none focus:border-brand-500">
                                </div>
                                <div class="sm:col-span-2">
                                    <input type="text" name="account_number" value="{{ $wallet->account_number }}" placeholder="No. rekening" title="Nomor Rekening / No. E-Wallet" class="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs outline-none focus:border-brand-500">
                                </div>
                                <div class="sm:col-span-2">
                                    <select name="type" class="w-full rounded-lg border border-slate-200 px-2 py-1.5 text-xs bg-white outline-none">
                                        @foreach (\App\Models\Wallet::TYPES as $key => $label)
                                            <option value="{{ $key }}" @selected($wallet->type === $key)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <input type="text" inputmode="decimal" name="initial_balance" value="{{ \App\Support\Money::formatInput($wallet->initial_balance) }}" required class="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs outline-none focus:border-brand-500" title="Saldo Awal (bisa pakai koma)">
                                </div>
                                <div class="sm:col-span-1 text-center">
                                    <input type="hidden" name="is_active" value="0">
                                    <label class="inline-flex items-center gap-1 text-[11px] text-slate-500 cursor-pointer" title="Aktif">
                                        <input type="checkbox" name="is_active" value="1" @checked($wallet->is_active) class="rounded border-slate-300 text-brand-600">
                                        <span>Aktif</span>
                                    </label>
                                </div>
                                <div class="sm:col-span-1 flex justify-end gap-1">
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium cursor-pointer">
                                        Simpan
                                    </button>
                                </div>
                            </form>

                            <div class="flex justify-end">
                                <form method="POST" action="{{ route('wallets.destroy', $wallet) }}" onsubmit="return confirm('Hapus dompet/rekening ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[11px] text-rose-500 hover:text-rose-700 cursor-pointer">Hapus Rekening</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-sm text-slate-400">Belum ada dompet/rekening.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
