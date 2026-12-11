@extends('layouts.app')

@section('title', 'Habit Tracker')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- Add Habit Form --}}
        <div class="lg:col-span-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-5">
                <h2 class="text-sm font-bold text-slate-900 mb-1">Tambah Habit Rutin</h2>
                <p class="text-xs text-slate-400 mb-4">Hanya tampil di aplikasi &amp; pengingat WA (tidak masuk Google Calendar).</p>

                <form method="POST" action="{{ route('habits.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Nama Kegiatan *</label>
                        <input
                            type="text"
                            name="name"
                            required
                            placeholder="Contoh: Olahraga 20 menit, Baca Buku"
                            class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-brand-500 outline-none"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Kategori</label>
                        <select name="category_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-brand-500 outline-none">
                            <option value="">Tanpa Kategori</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1.5">Jadwal Hari *</label>
                        <div class="grid grid-cols-7 gap-1">
                            @foreach (\App\Models\Habit::DAY_NAMES as $dayNum => $dayLabel)
                                <label class="cursor-pointer">
                                    <input type="checkbox" name="schedule_days[]" value="{{ $dayNum }}" checked class="peer sr-only">
                                    <span class="block text-center py-1.5 rounded-lg text-xs font-medium border border-slate-200 text-slate-500 peer-checked:bg-brand-600 peer-checked:text-white peer-checked:border-brand-600 transition">
                                        {{ $dayLabel }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Jam Pengingat WA Khusus (Opsional)</label>
                        <input
                            type="time"
                            name="reminder_time"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 outline-none"
                        >
                        <p class="mt-1 text-[11px] text-slate-400">Selain ringkasan pagi &amp; pengingat malam, kamu bisa set jam khusus untuk habit ini.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Catatan (Opsional)</label>
                        <textarea name="description" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 outline-none"></textarea>
                    </div>

                    <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-semibold py-2.5 px-4 rounded-xl text-sm transition cursor-pointer">
                        + Tambah Habit
                    </button>
                </form>
            </div>
        </div>

        {{-- Habit Grid --}}
        <div class="lg:col-span-8 space-y-4">
            {{-- Filter Kategori Habit --}}
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-1.5">
                    <a
                        href="{{ route('habits.index') }}"
                        class="px-3 py-1.5 rounded-xl text-xs font-semibold transition {{ $categoryId === 0 ? 'bg-brand-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}"
                    >
                        Semua
                    </a>
                    @foreach ($categories as $cat)
                        <a
                            href="{{ route('habits.index', ['category_id' => $cat->id]) }}"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold transition {{ $categoryId === $cat->id ? 'bg-brand-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}"
                        >
                            <span class="w-2 h-2 rounded-full" style="background-color: {{ $cat->color }}"></span>
                            {{ $cat->name }}
                        </a>
                    @endforeach
                </div>
                <a href="{{ route('habit-categories.index') }}" class="text-xs font-medium text-brand-600 hover:underline">
                    Kelola Kategori Habit →
                </a>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Progres 7 Hari Terakhir</h2>
                        <p class="text-xs text-slate-400">Klik kotak tanggal untuk mencentang atau membatalkan habit</p>
                    </div>
                </div>

                @if ($habits->isEmpty())
                    <div class="p-10 text-center text-sm text-slate-400">
                        Belum ada habit. Tambahkan kegiatan rutin pertamamu di sebelah kiri!
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-semibold text-slate-500">
                                    <th class="py-3 px-4">Habit</th>
                                    @foreach ($weekDays as $day)
                                        <th class="py-3 px-1.5 text-center {{ $day->isSameDay($today) ? 'text-brand-700' : '' }}">
                                            <div>{{ \App\Models\Habit::DAY_NAMES[$day->dayOfWeekIso] }}</div>
                                            <div class="text-[10px] font-normal">{{ $day->format('d') }}</div>
                                        </th>
                                    @endforeach
                                    <th class="py-3 px-3 text-center">Streak</th>
                                    <th class="py-3 px-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-sm">
                                @foreach ($habits as $habit)
                                    @php
                                        $currentStreak = $habit->currentStreak($today);
                                        $bestStreak = $habit->bestStreak();
                                    @endphp
                                    <tr class="{{ $habit->is_active ? '' : 'opacity-50' }} hover:bg-slate-50/60">
                                        <td class="py-3.5 px-4 min-w-[180px]">
                                            <div class="font-semibold text-slate-800">{{ $habit->name }}</div>
                                            <div class="flex flex-wrap items-center gap-1.5 mt-0.5 text-[11px] text-slate-400">
                                                <span>{{ $habit->scheduleLabel() }}</span>
                                                @if ($habit->category)
                                                    <span>· {{ $habit->category->name }}</span>
                                                @endif
                                                @if ($habit->reminder_time)
                                                    <span>· 🔔 {{ $habit->reminder_time }}</span>
                                                @endif
                                            </div>
                                        </td>

                                        @foreach ($weekDays as $day)
                                            @php
                                                $scheduled = $habit->isScheduledFor($day);
                                                $done = $habit->isCompletedOn($day);
                                            @endphp
                                            <td class="py-3 px-1.5 text-center">
                                                <form method="POST" action="{{ route('habits.toggle', $habit) }}" class="inline-block">
                                                    @csrf
                                                    <input type="hidden" name="date" value="{{ $day->toDateString() }}">
                                                    <button
                                                        type="submit"
                                                        title="{{ $day->translatedFormat('d M Y') }}"
                                                        class="w-7 h-7 rounded-lg border flex items-center justify-center transition cursor-pointer {{ $done ? 'bg-emerald-500 border-emerald-500 text-white' : ($scheduled ? 'border-slate-300 bg-white hover:border-brand-500' : 'border-dashed border-slate-200 bg-slate-50 text-slate-300') }}"
                                                    >
                                                        @if ($done)
                                                            ✓
                                                        @endif
                                                    </button>
                                                </form>
                                            </td>
                                        @endforeach

                                        <td class="py-3 px-3 text-center whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold {{ $currentStreak > 0 ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-400' }}">
                                                🔥 {{ $currentStreak }}
                                            </div>
                                            <div class="text-[10px] text-slate-400 mt-0.5">Terbaik: {{ $bestStreak }}</div>
                                        </td>

                                        <td class="py-3 px-3 text-right whitespace-nowrap">
                                            <a href="{{ route('habits.edit', $habit) }}" class="text-xs text-slate-500 hover:text-brand-600 font-medium mr-2">Edit</a>
                                            <form method="POST" action="{{ route('habits.destroy', $habit) }}" class="inline" onsubmit="return confirm('Hapus habit ini beserta riwayatnya?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs text-rose-500 hover:text-rose-700 font-medium cursor-pointer">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
