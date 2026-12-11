@extends('layouts.app')

@php
    $pageTitles = [
        'todo' => 'Kategori Todo List',
        'habit' => 'Kategori Habit Tracker',
        'expense' => 'Kategori Pengeluaran',
        'income' => 'Kategori Pemasukan',
    ];
    $pageTitle = $pageTitles[$type] ?? 'Kategori';
@endphp

@section('title', $pageTitle)

@section('content')
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('categories.index') }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold transition {{ $type === 'todo' ? 'bg-brand-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
            Kategori Todo
        </a>
        <a href="{{ route('habit-categories.index') }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold transition {{ $type === 'habit' ? 'bg-brand-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
            Kategori Habit
        </a>
        <a href="{{ route('finance-categories.index', ['type' => 'expense']) }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold transition {{ $type === 'expense' ? 'bg-brand-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
            Kategori Pengeluaran
        </a>
        <a href="{{ route('finance-categories.index', ['type' => 'income']) }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold transition {{ $type === 'income' ? 'bg-brand-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
            Kategori Pemasukan
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5">
                <h2 class="text-sm font-bold text-slate-900 mb-4">Tambah {{ $pageTitle }}</h2>
                <form method="POST" action="{{ route('categories.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="type" value="{{ $type }}">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Nama Kategori</label>
                        <input
                            type="text"
                            name="name"
                            required
                            placeholder="{{ $type === 'expense' ? 'Contoh: Makan, Parkir, Belanja' : ($type === 'income' ? 'Contoh: Gaji, Freelance' : 'Nama kategori') }}"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-brand-500 outline-none"
                        >
                    </div>
                    @if ($type === 'expense')
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Batas Budget Bulanan (Opsional, Rp)</label>
                            <input
                                type="number"
                                name="monthly_limit"
                                min="0"
                                placeholder="0 = tanpa batas khusus"
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-brand-500 outline-none"
                            >
                        </div>
                        <label class="flex items-start gap-2 text-xs text-slate-600 cursor-pointer">
                            <input type="hidden" name="exclude_from_budget" value="0">
                            <input type="checkbox" name="exclude_from_budget" value="1" class="mt-0.5 rounded border-slate-300 text-brand-600">
                            <span>
                                <span class="font-semibold text-slate-700">Kecualikan dari Budget Bulanan</span>
                                <span class="block text-[11px] text-slate-400">Saldo rekening tetap berkurang, tapi tidak memotong kuota budget bulanan (cocok untuk kategori Eksternal/Talangan).</span>
                            </span>
                        </label>
                    @endif
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Warna Badge</label>
                        <div class="flex items-center gap-3">
                            <input type="color" name="color" value="#059669" class="w-11 h-10 rounded-lg border border-slate-300 cursor-pointer">
                            <span class="text-xs text-slate-500">Pilih warna penanda kategori</span>
                        </div>
                    </div>
                    <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-semibold py-2.5 px-4 rounded-xl text-sm transition cursor-pointer">
                        Simpan Kategori
                    </button>
                </form>
            </div>
        </div>

        <div class="lg:col-span-8">
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100">
                    <h2 class="text-sm font-bold text-slate-900">Daftar {{ $pageTitle }} ({{ $categories->count() }})</h2>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($categories as $category)
                        <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <form method="POST" action="{{ route('categories.update', $category) }}" class="flex flex-wrap items-center gap-2.5 flex-1">
                                @csrf
                                @method('PUT')
                                <input type="color" name="color" value="{{ $category->color }}" class="w-8 h-8 rounded-lg border border-slate-200 cursor-pointer shrink-0">
                                <input type="text" name="name" value="{{ $category->name }}" required class="rounded-lg border border-slate-200 px-3 py-1.5 text-sm flex-1 min-w-[140px] focus:border-brand-500 outline-none">
                                @if ($type === 'expense')
                                    <input
                                        type="number"
                                        name="monthly_limit"
                                        value="{{ $category->budget?->monthly_limit ?? '' }}"
                                        min="0"
                                        placeholder="Budget/bln (Rp)"
                                        title="Batas budget bulanan (Rp)"
                                        class="w-32 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs focus:border-brand-500 outline-none"
                                    >
                                    <input type="hidden" name="exclude_from_budget" value="0">
                                    <label class="inline-flex items-center gap-1 text-[11px] text-slate-600 cursor-pointer whitespace-nowrap" title="Kecualikan dari Budget Bulanan">
                                        <input type="checkbox" name="exclude_from_budget" value="1" @checked($category->exclude_from_budget) class="rounded border-slate-300 text-brand-600">
                                        <span>Di luar budget</span>
                                    </label>
                                @endif
                                <span class="text-xs text-slate-400 hidden sm:inline whitespace-nowrap">
                                    @if ($type === 'habit')
                                        {{ $category->habits_count }} habit
                                    @elseif (in_array($type, ['expense', 'income'], true))
                                        {{ $category->transactions_count }} transaksi
                                    @else
                                        {{ $category->todos_count }} todo
                                    @endif
                                </span>
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium transition cursor-pointer">
                                    Simpan
                                </button>
                            </form>
                            <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 rounded-lg text-rose-600 hover:bg-rose-50 text-xs font-medium transition cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    @empty
                        <div class="p-8 text-center text-sm text-slate-400">Belum ada kategori.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
