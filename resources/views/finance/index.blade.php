@extends('layouts.app')

@section('title', 'Keuangan')

@section('content')
    {{-- Top Actions --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('finance.scan') }}" class="px-4 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-semibold shadow-sm transition">
                📸 Scan Struk AI
            </a>
            <a href="{{ route('finance.create', ['type' => 'expense']) }}" class="px-3.5 py-2.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                - Pengeluaran
            </a>
            <a href="{{ route('finance.create', ['type' => 'income']) }}" class="px-3.5 py-2.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-emerald-700 text-xs font-semibold transition">
                + Pemasukan
            </a>
            <a href="{{ route('finance.create', ['type' => 'transfer']) }}" class="px-3.5 py-2.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
                ⇄ Transfer Rekening
            </a>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('wallets.index') }}" class="px-3 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 text-xs font-medium">
                💳 Dompet &amp; Rekening
            </a>
            <a href="{{ route('finance-categories.index') }}" class="px-3 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 text-xs font-medium">
                🏷️ Kategori
            </a>
        </div>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs font-medium text-slate-500">Total Saldo Semua Rekening</div>
            <div class="mt-1 text-xl font-bold {{ $totalBalance >= 0 ? 'text-brand-700' : 'text-rose-600' }}">
                {{ \App\Support\Money::format($totalBalance) }}
            </div>
            <div class="mt-1 text-[11px] text-slate-400">{{ $wallets->where('is_active', true)->count() }} dompet/rekening aktif</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs font-medium text-slate-500">Pengeluaran ({{ $periodStart->translatedFormat('M Y') }})</div>
            <div class="mt-1 text-xl font-bold text-rose-600">
                {{ \App\Support\Money::format($monthExpense) }}
            </div>
            <div class="mt-1 text-[11px] text-slate-400">Hari ini: {{ \App\Support\Money::format($todayExpense) }}</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-xs font-medium text-slate-500">Pemasukan ({{ $periodStart->translatedFormat('M Y') }})</div>
            <div class="mt-1 text-xl font-bold text-emerald-600">
                {{ \App\Support\Money::format($monthIncome) }}
            </div>
            <div class="mt-1 text-[11px] text-slate-400">Selisih: {{ \App\Support\Money::format($monthIncome - $monthExpense) }}</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="flex items-center justify-between text-xs font-medium text-slate-500">
                <span>Budget Bulanan</span>
                @if ($monthlyBudget > 0)
                    <span class="font-bold {{ $budgetPercent >= 100 ? 'text-rose-600' : ($budgetPercent >= 80 ? 'text-amber-600' : 'text-brand-700') }}">{{ $budgetPercent }}%</span>
                @endif
            </div>
            @if ($monthlyBudget > 0)
                <div class="mt-1 text-sm font-bold text-slate-800">
                    Sisa {{ \App\Support\Money::format(max(0, $monthlyBudget - $budgetedMonthExpense)) }}
                </div>
                <div class="mt-2 h-2 rounded-full bg-slate-100 overflow-hidden">
                    <div
                        class="h-full rounded-full {{ $budgetPercent >= 100 ? 'bg-rose-500' : ($budgetPercent >= 80 ? 'bg-amber-500' : 'bg-brand-500') }}"
                        style="width: {{ $budgetPercent }}%"
                    ></div>
                </div>
                <div class="mt-1 text-[10px] text-slate-400">
                    Batas: {{ \App\Support\Money::format($monthlyBudget) }}
                    @if ($excludedMonthExpense > 0)
                        · Di luar budget: {{ \App\Support\Money::format($excludedMonthExpense) }}
                    @endif
                </div>
            @else
                <div class="mt-1 text-xs text-slate-400">Belum diatur</div>
                <a href="{{ route('settings.index') }}" class="mt-1 inline-block text-xs text-brand-600 font-medium hover:underline">Atur budget →</a>
            @endif
        </div>
    </div>

    {{-- Wallets Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
        @foreach ($wallets->where('is_active', true) as $w)
            <a
                href="{{ route('finance.index', ['month' => $month, 'wallet_id' => $w->id]) }}"
                class="bg-white rounded-xl border p-3.5 transition hover:border-brand-500 {{ $walletId === $w->id ? 'border-brand-500 ring-2 ring-brand-100' : 'border-slate-200' }}"
            >
                <div class="flex items-center gap-2.5">
                    <x-wallet-icon :wallet="$w" size="md" />
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-800 truncate">{{ $w->name }}</div>
                        <div class="text-[10px] text-slate-400 truncate">{{ $w->account_number ?: $w->typeLabel() }}</div>
                    </div>
                </div>
                <div class="mt-2 text-sm font-bold {{ $w->computed_balance >= 0 ? 'text-slate-900' : 'text-rose-600' }}">
                    {{ \App\Support\Money::format($w->computed_balance) }}
                </div>
            </a>
        @endforeach
    </div>

    {{-- Filter & Export PDF --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        <form method="GET" action="{{ route('finance.index') }}" class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 p-4 grid grid-cols-2 sm:grid-cols-12 gap-2.5">
            <div class="col-span-1 sm:col-span-3">
                <input type="month" name="month" value="{{ $month }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs outline-none focus:border-brand-500">
            </div>
            <div class="col-span-1 sm:col-span-3">
                <select name="wallet_id" class="w-full rounded-xl border border-slate-300 px-2.5 py-2 text-xs bg-white outline-none focus:border-brand-500">
                    <option value="">Semua Rekening</option>
                    @foreach ($wallets as $w)
                        <option value="{{ $w->id }}" @selected($walletId === $w->id)>{{ $w->displayName() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-1 sm:col-span-3">
                <select name="category_id" class="w-full rounded-xl border border-slate-300 px-2.5 py-2 text-xs bg-white outline-none focus:border-brand-500">
                    <option value="">Semua Kategori</option>
                    @foreach ($allFinanceCategories as $cat)
                        <option value="{{ $cat->id }}" @selected($categoryId === $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-1 sm:col-span-3">
                <select name="type" class="w-full rounded-xl border border-slate-300 px-2.5 py-2 text-xs bg-white outline-none focus:border-brand-500">
                    <option value="all" @selected($type === 'all')>Semua Tipe</option>
                    <option value="expense" @selected($type === 'expense')>Pengeluaran</option>
                    <option value="income" @selected($type === 'income')>Pemasukan</option>
                    <option value="transfer" @selected($type === 'transfer')>Transfer</option>
                </select>
            </div>
            <div class="col-span-2 sm:col-span-8">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari toko, catatan, atau nama item struk..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs outline-none focus:border-brand-500">
            </div>
            <div class="col-span-2 sm:col-span-4 flex gap-2">
                <button type="submit" class="flex-1 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold py-2 px-3 rounded-xl cursor-pointer">
                    Filter
                </button>
                <a href="{{ route('finance.index') }}" class="px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-500 hover:bg-slate-50 flex items-center">
                    Reset
                </a>
            </div>
        </form>

        {{-- Export PDF Panel --}}
        <form method="GET" action="{{ route('finance.report.pdf') }}" target="_blank" class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 p-4 space-y-2.5">
            <div class="text-xs font-bold text-slate-900">📄 Download Laporan PDF</div>
            <input type="hidden" name="month" value="{{ $month }}">
            <div class="grid grid-cols-1 gap-2">
                <select name="scope" class="w-full rounded-xl border border-slate-300 px-2.5 py-1.5 text-xs bg-white outline-none focus:border-brand-500">
                    <option value="all">Total Semua Kategori &amp; Semua Rekening</option>
                    <option value="category">Per Kategori (filter kategori terpilih / semua)</option>
                    <option value="wallet">Per Rekening (filter rekening terpilih / semua)</option>
                </select>
                <input type="hidden" name="category_id" value="{{ $categoryId }}">
                <input type="hidden" name="wallet_id" value="{{ $walletId }}">
            </div>
            <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white text-xs font-semibold py-2 px-3 rounded-xl transition cursor-pointer">
                ⬇ Unduh PDF ({{ $periodStart->translatedFormat('M Y') }})
            </button>
        </form>
    </div>

    {{-- Transaction List & Category Breakdown --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-8">
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Riwayat Transaksi ({{ $transactions->total() }})</h2>
                </div>
                @if ($transactions->isEmpty())
                    <div class="p-10 text-center text-sm text-slate-400">
                        Belum ada transaksi pada periode ini.
                    </div>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach ($transactions as $trx)
                            <div class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/70 transition">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('finance.show', $trx) }}" class="text-sm font-semibold text-slate-900 hover:text-brand-600 truncate">
                                            {{ $trx->merchant }}
                                        </a>
                                        @if ($trx->category)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-700">
                                                <span class="w-2 h-2 rounded-full" style="background-color: {{ $trx->category->color }}"></span>
                                                {{ $trx->category->name }}
                                            </span>
                                        @elseif ($trx->type === 'transfer')
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-sky-50 text-sky-700">
                                                Transfer → {{ $trx->destinationWallet?->name }}
                                            </span>
                                        @endif
                                        @if ($trx->receipt_path)
                                            <span class="text-[11px] text-brand-600" title="Ada foto struk">🧾</span>
                                        @endif
                                    </div>
                                    <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-xs text-slate-400">
                                        <span>{{ $trx->transaction_date->translatedFormat('d M Y, H:i') }}</span>
                                        @if ($trx->wallet)
                                            <span class="inline-flex items-center gap-1.5 text-slate-500">
                                                <x-wallet-icon :wallet="$trx->wallet" size="sm" />
                                                {{ $trx->wallet->name }}
                                            </span>
                                        @endif
                                        @if ($trx->items->isNotEmpty())
                                            <span>{{ $trx->items->count() }} item</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="text-right shrink-0">
                                    <div class="text-sm font-bold {{ $trx->type === 'income' ? 'text-emerald-600' : ($trx->type === 'transfer' ? 'text-sky-600' : 'text-rose-600') }}">
                                        {{ $trx->type === 'income' ? '+' : ($trx->type === 'expense' ? '-' : '⇄ ') }}{{ \App\Support\Money::format($trx->total_amount) }}
                                    </div>
                                    <div class="mt-1.5 flex items-center justify-end gap-1.5 text-[11px]">
                                        <a href="{{ route('finance.show', $trx) }}" class="px-2 py-0.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 font-medium">Detail</a>
                                        <a href="{{ route('finance.edit', $trx) }}" class="px-2 py-0.5 rounded-lg bg-brand-50 text-brand-700 hover:bg-brand-100 font-semibold">✏️ Edit</a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="mt-3">{{ $transactions->links() }}</div>
        </div>

        {{-- Category Breakdown --}}
        <div class="lg:col-span-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3.5">
                <h2 class="text-sm font-bold text-slate-900">Pengeluaran per Kategori</h2>
                @foreach ($expenseCategories as $cat)
                    @php
                        $spent = (int) ($expenseByCategory[$cat->id] ?? 0);
                        $limit = (int) ($cat->budget?->monthly_limit ?? 0);
                        $pct = $limit > 0
                            ? min(100, (int) round(($spent / $limit) * 100))
                            : ($monthExpense > 0 ? (int) round(($spent / $monthExpense) * 100) : 0);
                    @endphp
                    @if ($spent > 0 || $limit > 0)
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="flex items-center gap-1.5 font-medium text-slate-700">
                                    <span class="w-2.5 h-2.5 rounded-full" style="background-color: {{ $cat->color }}"></span>
                                    {{ $cat->name }}
                                    @if ($cat->exclude_from_budget)
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-[9px] font-semibold text-slate-500">Di luar budget</span>
                                    @endif
                                </span>
                                <span class="font-semibold text-slate-900">Rp {{ number_format($spent, 0, ',', '.') }}</span>
                            </div>
                            <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                <div
                                    class="h-full rounded-full {{ $limit > 0 && $spent >= $limit ? 'bg-rose-500' : 'bg-brand-500' }}"
                                    style="width: {{ $pct }}%"
                                ></div>
                            </div>
                            @if ($limit > 0)
                                <div class="text-[10px] text-slate-400 text-right">
                                    Batas: Rp {{ number_format($limit, 0, ',', '.') }} ({{ $pct }}%)
                                </div>
                            @endif
                        </div>
                    @endif
                @endforeach
                @if ($monthExpense === 0)
                    <div class="text-xs text-slate-400">Belum ada pengeluaran pada bulan ini.</div>
                @endif
            </div>
        </div>
    </div>
@endsection
