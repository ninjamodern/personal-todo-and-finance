@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div
        class="space-y-5"
        x-data="{
            view: '{{ $view }}',
            setView(val) {
                this.view = val;
                const url = new URL(window.location.href);
                if (val === 'all') { url.searchParams.delete('view'); }
                else { url.searchParams.set('view', val); }
                window.history.replaceState({}, '', url);
            }
        }"
    >
        {{-- Top Filter Dropdown Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white rounded-2xl border border-slate-200 px-5 py-3.5">
            <div>
                <div class="text-sm font-bold text-slate-900">Ringkasan Progres</div>
                <div class="text-xs text-slate-400">Pilih tampilan keseluruhan atau fokus ke satu modul</div>
            </div>
            <div class="flex items-center gap-2">
                <label for="dashboard-view" class="text-xs font-medium text-slate-500">Tampilkan:</label>
                <select
                    id="dashboard-view"
                    x-model="view"
                    @change="setView($event.target.value)"
                    class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-800 focus:border-brand-500 outline-none cursor-pointer"
                >
                    <option value="all">Semua (Keseluruhan)</option>
                    <option value="todo">Todo List saja</option>
                    <option value="habit">Habit Tracker saja</option>
                    <option value="finance">Keuangan saja</option>
                </select>
            </div>
        </div>

        {{-- Overall Summary Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div x-show="view === 'all' || view === 'todo'" class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-xs font-medium text-slate-500">Tugas Aktif</div>
                <div class="mt-1 text-2xl font-bold text-slate-900">{{ $stats['pending_todos'] }}</div>
                <div class="mt-1 text-xs {{ $stats['overdue_count'] > 0 ? 'text-rose-600 font-medium' : 'text-slate-400' }}">
                    {{ $stats['overdue_count'] > 0 ? $stats['overdue_count'].' lewat deadline' : $stats['completed_today'].' selesai hari ini' }}
                </div>
            </div>

            <div x-show="view === 'all' || view === 'habit'" class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-xs font-medium text-slate-500">Habit Hari Ini</div>
                <div class="mt-1 text-2xl font-bold text-brand-600">
                    {{ $stats['habits_done'] }}<span class="text-base font-medium text-slate-400">/{{ $stats['habits_total'] }}</span>
                </div>
                <div class="mt-1 text-xs text-slate-400">
                    @php $habitPct = $stats['habits_total'] > 0 ? round(($stats['habits_done'] / $stats['habits_total']) * 100) : 0; @endphp
                    Progres {{ $habitPct }}% hari ini
                </div>
            </div>

            <div x-show="view === 'all' || view === 'finance'" class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-xs font-medium text-slate-500">Total Saldo</div>
                <div class="mt-1 text-xl font-bold {{ $stats['total_balance'] >= 0 ? 'text-brand-700' : 'text-rose-600' }}">
                    {{ \App\Support\Money::format($stats['total_balance']) }}
                </div>
                <div class="mt-1 text-xs text-slate-400">{{ $wallets->count() }} dompet/rekening aktif</div>
            </div>

            <div x-show="view === 'all' || view === 'finance'" class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="flex items-center justify-between text-xs font-medium text-slate-500">
                    <span>Pengeluaran Bulan Ini</span>
                    @if ($stats['monthly_budget'] > 0)
                        <span class="font-bold {{ $stats['budget_percent'] >= 100 ? 'text-rose-600' : ($stats['budget_percent'] >= 80 ? 'text-amber-600' : 'text-brand-700') }}">{{ $stats['budget_percent'] }}%</span>
                    @endif
                </div>
                <div class="mt-1 text-xl font-bold text-rose-600">
                    {{ \App\Support\Money::format($stats['month_expense']) }}
                </div>
                <div class="mt-1 text-xs text-slate-400">Hari ini: {{ \App\Support\Money::format($stats['today_expense']) }}</div>
            </div>
        </div>

        {{-- Finance Section (All / Finance view) --}}
        <div x-show="view === 'all' || view === 'finance'" x-cloak class="space-y-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Keuangan &amp; Saldo Rekening</h2>
                        <p class="text-xs text-slate-400">Pemasukan bulan ini: Rp {{ number_format($stats['month_income'], 0, ',', '.') }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('finance.scan') }}" class="px-3.5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-semibold transition">
                            📸 Scan Struk AI
                        </a>
                        <a href="{{ route('finance.create', ['type' => 'expense']) }}" class="px-3 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold">
                            + Catat Transaksi
                        </a>
                        <a href="{{ route('finance.index') }}" class="text-xs font-medium text-brand-600 hover:underline ml-1">
                            Kelola →
                        </a>
                    </div>
                </div>

                @if ($stats['monthly_budget'] > 0)
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center justify-between gap-1 text-xs">
                            <span class="text-slate-600 font-medium">
                                Budget Bulanan: {{ \App\Support\Money::format($stats['monthly_budget']) }}
                                @if ($stats['excluded_month_expense'] > 0)
                                    <span class="text-slate-400 font-normal">(di luar budget: {{ \App\Support\Money::format($stats['excluded_month_expense']) }})</span>
                                @endif
                            </span>
                            <span class="font-semibold {{ $stats['budget_percent'] >= 100 ? 'text-rose-600' : 'text-slate-700' }}">
                                Sisa {{ \App\Support\Money::format(max(0, $stats['monthly_budget'] - $stats['budgeted_month_expense'])) }}
                            </span>
                        </div>
                        <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                            <div
                                class="h-full rounded-full {{ $stats['budget_percent'] >= 100 ? 'bg-rose-500' : ($stats['budget_percent'] >= 80 ? 'bg-amber-500' : 'bg-brand-500') }}"
                                style="width: {{ $stats['budget_percent'] }}%"
                            ></div>
                        </div>
                    </div>
                @endif

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5">
                    @foreach ($wallets as $w)
                        <a href="{{ route('finance.index', ['wallet_id' => $w->id]) }}" class="rounded-xl border border-slate-200 p-3 hover:border-brand-500 transition">
                            <div class="flex items-center gap-2">
                                <x-wallet-icon :wallet="$w" size="sm" />
                                <div class="min-w-0">
                                    <span class="text-xs font-semibold text-slate-700 truncate block">{{ $w->name }}</span>
                                    @if ($w->account_number)
                                        <span class="text-[10px] font-mono text-slate-400 truncate block">{{ $w->account_number }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="mt-1.5 text-sm font-bold text-slate-900">{{ \App\Support\Money::format($w->computed_balance) }}</div>
                        </a>
                    @endforeach
                </div>

                @if ($recentTransactions->isNotEmpty())
                    <div class="pt-3 border-t border-slate-100">
                        <div class="text-xs font-semibold text-slate-500 mb-2">Transaksi Terakhir</div>
                        <div class="divide-y divide-slate-100">
                            @foreach ($recentTransactions as $trx)
                                <div class="py-2 flex items-center justify-between gap-2 text-xs">
                                    <div class="min-w-0">
                                        <a href="{{ route('finance.show', $trx) }}" class="font-semibold text-slate-800 hover:text-brand-600 truncate block">
                                            {{ $trx->merchant }}
                                        </a>
                                        <div class="text-[11px] text-slate-400">
                                            {{ $trx->transaction_date->translatedFormat('d M, H:i') }} · {{ $trx->wallet?->name }}
                                            @if ($trx->category) · {{ $trx->category->name }} @endif
                                        </div>
                                    </div>
                                    <div class="text-right shrink-0 flex items-center gap-2">
                                        <span class="font-bold {{ $trx->type === 'income' ? 'text-emerald-600' : ($trx->type === 'transfer' ? 'text-sky-600' : 'text-rose-600') }}">
                                            {{ $trx->type === 'income' ? '+' : ($trx->type === 'expense' ? '-' : '⇄ ') }}{{ \App\Support\Money::format($trx->total_amount) }}
                                        </span>
                                        <a href="{{ route('finance.edit', $trx) }}" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-brand-50 text-slate-600 hover:text-brand-700 text-[11px] font-semibold transition">
                                            ✏️ Edit
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Quick Add Todo (All / Todo view) --}}
        <div x-show="view === 'all' || view === 'todo'" x-cloak class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-bold text-slate-900">Tambah Tugas Cepat</h2>
                <a href="{{ route('todos.create') }}" class="text-xs font-medium text-brand-600 hover:text-brand-700">Form lengkap &amp; pengingat custom →</a>
            </div>
            <form method="POST" action="{{ route('todos.store') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3">
                @csrf
                <input type="hidden" name="use_default_reminders" value="1">
                <input type="hidden" name="redirect_to" value="dashboard">

                <div class="md:col-span-5">
                    <input
                        type="text"
                        name="title"
                        required
                        placeholder="Apa yang perlu dikerjakan?"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-200 outline-none"
                    >
                </div>
                <div class="md:col-span-2">
                    <select name="category_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-brand-500 outline-none">
                        <option value="">Kategori</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <select name="priority" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-brand-500 outline-none">
                        <option value="high">Prioritas: Tinggi</option>
                        <option value="medium" selected>Prioritas: Sedang</option>
                        <option value="low">Prioritas: Rendah</option>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <input
                        type="datetime-local"
                        name="due_at"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 outline-none"
                    >
                </div>
                <div class="md:col-span-1">
                    <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-semibold py-2 px-3 rounded-xl text-sm transition cursor-pointer">
                        + Add
                    </button>
                </div>
            </form>
        </div>

        {{-- Todos & Habits Columns --}}
        <div x-show="view === 'all' || view === 'todo' || view === 'habit'" class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            {{-- Todos Column --}}
            <div
                x-show="view === 'all' || view === 'todo'"
                :class="view === 'todo' ? 'lg:col-span-12' : 'lg:col-span-7'"
                class="space-y-5"
            >
                @if ($overdueTodos->isNotEmpty())
                    <div class="bg-white rounded-2xl border border-rose-200 overflow-hidden">
                        <div class="px-5 py-3.5 bg-rose-50/70 border-b border-rose-100">
                            <h2 class="text-sm font-bold text-rose-800">Lewat Deadline ({{ $overdueTodos->count() }})</h2>
                        </div>
                        <div class="divide-y divide-slate-100">
                            @foreach ($overdueTodos as $todo)
                                @include('todos.partials.row', ['todo' => $todo, 'compact' => true])
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-900">Tugas Hari Ini ({{ $todayTodos->count() }})</h2>
                        <a href="{{ route('todos.index') }}" class="text-xs font-medium text-brand-600 hover:underline">Lihat semua</a>
                    </div>
                    @if ($todayTodos->isEmpty())
                        <div class="p-8 text-center text-sm text-slate-400">
                            Belum ada tugas dengan deadline hari ini.
                        </div>
                    @else
                        <div class="divide-y divide-slate-100">
                            @foreach ($todayTodos as $todo)
                                @include('todos.partials.row', ['todo' => $todo, 'compact' => true])
                            @endforeach
                        </div>
                    @endif
                </div>

                @if ($upcomingTodos->isNotEmpty())
                    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                            <h2 class="text-sm font-bold text-slate-900">Mendatang &amp; Tanpa Deadline</h2>
                            <a href="{{ route('todos.index') }}" class="text-xs font-medium text-brand-600 hover:underline">Kelola</a>
                        </div>
                        <div class="divide-y divide-slate-100">
                            @foreach ($upcomingTodos as $todo)
                                @include('todos.partials.row', ['todo' => $todo, 'compact' => true])
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- Habits Column --}}
            <div
                x-show="view === 'all' || view === 'habit'"
                :class="view === 'habit' ? 'lg:col-span-12' : 'lg:col-span-5'"
            >
                <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Habit Hari Ini</h2>
                            <p class="text-xs text-slate-400">Centang kegiatan rutin yang sudah dilakukan</p>
                        </div>
                        <a href="{{ route('habits.index') }}" class="text-xs font-medium text-brand-600 hover:underline">Kelola</a>
                    </div>

                    @if ($todayHabits->isEmpty())
                        <div class="p-8 text-center text-sm text-slate-400">
                            Belum ada habit dijadwalkan hari ini.
                            <div class="mt-2">
                                <a href="{{ route('habits.index') }}" class="text-brand-600 font-medium hover:underline">+ Tambah Habit</a>
                            </div>
                        </div>
                    @else
                        <div class="divide-y divide-slate-100">
                            @foreach ($todayHabits as $habit)
                                @php
                                    $done = $habit->isCompletedOn($today);
                                    $streak = $habit->currentStreak($today);
                                @endphp
                                <div class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/70 transition">
                                    <form method="POST" action="{{ route('habits.toggle', $habit) }}" class="flex items-center gap-3 min-w-0 flex-1">
                                        @csrf
                                        <input type="hidden" name="date" value="{{ $today->toDateString() }}">
                                        <button
                                            type="submit"
                                            class="w-6 h-6 rounded-lg border flex items-center justify-center shrink-0 transition cursor-pointer {{ $done ? 'bg-emerald-500 border-emerald-500 text-white' : 'border-slate-300 hover:border-brand-500 bg-white' }}"
                                        >
                                            @if ($done)
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                </svg>
                                            @endif
                                        </button>
                                        <div class="min-w-0">
                                            <div class="text-sm font-medium truncate {{ $done ? 'line-through text-slate-400' : 'text-slate-800' }}">
                                                {{ $habit->name }}
                                            </div>
                                            <div class="flex items-center gap-2 mt-0.5 text-[11px] text-slate-400">
                                                @if ($habit->category)
                                                    <span class="inline-flex items-center gap-1">
                                                        <span class="w-2 h-2 rounded-full" style="background-color: {{ $habit->category->color }}"></span>
                                                        {{ $habit->category->name }}
                                                    </span>
                                                @endif
                                                @if ($habit->reminder_time)
                                                    <span>WA {{ $habit->reminder_time }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </form>

                                    <div class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold {{ $streak > 0 ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-400' }}">
                                        🔥 {{ $streak }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
