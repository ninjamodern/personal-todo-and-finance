@extends('layouts.app')

@section('title', 'Todo List')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            @foreach (['active' => 'Aktif', 'completed' => 'Selesai', 'all' => 'Semua'] as $key => $label)
                <a
                    href="{{ route('todos.index', array_merge(request()->except('page'), ['status' => $key])) }}"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition {{ $status === $key ? 'bg-brand-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <div class="flex items-center gap-2">
            @if ($googleConnected)
                <form method="POST" action="{{ route('todos.sync-all') }}">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold transition cursor-pointer">
                        ↻ Sync Ulang Semua ke GCal
                    </button>
                </form>
            @endif
            <a href="{{ route('todos.create') }}" class="px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-semibold shadow-sm transition">
                + Tambah Tugas
            </a>
        </div>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('todos.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
        <input type="hidden" name="status" value="{{ $status }}">

        <div class="sm:col-span-5">
            <input
                type="text"
                name="q"
                value="{{ $search }}"
                placeholder="Cari judul atau deskripsi..."
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-brand-500 outline-none"
            >
        </div>
        <div class="sm:col-span-3">
            <select name="category_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-brand-500 outline-none">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected($categoryId === $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2">
            <select name="priority" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-brand-500 outline-none">
                <option value="">Semua Prioritas</option>
                <option value="high" @selected($priority === 'high')>Tinggi</option>
                <option value="medium" @selected($priority === 'medium')>Sedang</option>
                <option value="low" @selected($priority === 'low')>Rendah</option>
            </select>
        </div>
        <div class="sm:col-span-2 flex gap-2">
            <button type="submit" class="flex-1 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold py-2 px-3 rounded-xl transition cursor-pointer">
                Filter
            </button>
            <a href="{{ route('todos.index') }}" class="px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-500 hover:bg-slate-50 flex items-center">
                Reset
            </a>
        </div>
    </form>

    {{-- Todo List --}}
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        @if ($todos->isEmpty())
            <div class="p-10 text-center text-sm text-slate-400">
                Tidak ada tugas yang cocok dengan filter ini.
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($todos as $todo)
                    @include('todos.partials.row', ['todo' => $todo, 'compact' => false])
                @endforeach
            </div>
        @endif
    </div>

    <div>
        {{ $todos->links() }}
    </div>
@endsection
