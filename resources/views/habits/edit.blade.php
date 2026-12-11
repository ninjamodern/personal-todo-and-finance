@extends('layouts.app')

@section('title', 'Edit Habit')

@section('content')
    <div class="max-w-xl bg-white rounded-2xl border border-slate-200 p-6">
        <form method="POST" action="{{ route('habits.update', $habit) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Habit *</label>
                <input
                    type="text"
                    name="name"
                    value="{{ old('name', $habit->name) }}"
                    required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 outline-none"
                >
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Kategori</label>
                <select name="category_id" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white focus:border-brand-500 outline-none">
                    <option value="">Tanpa Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected((int) old('category_id', $habit->category_id) === $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Jadwal Hari *</label>
                @php $selectedDays = array_map('intval', old('schedule_days', $habit->normalizedDays())); @endphp
                <div class="grid grid-cols-7 gap-1.5">
                    @foreach (\App\Models\Habit::DAY_NAMES as $dayNum => $dayLabel)
                        <label class="cursor-pointer">
                            <input type="checkbox" name="schedule_days[]" value="{{ $dayNum }}" @checked(in_array($dayNum, $selectedDays, true)) class="peer sr-only">
                            <span class="block text-center py-2 rounded-lg text-xs font-medium border border-slate-200 text-slate-500 peer-checked:bg-brand-600 peer-checked:text-white peer-checked:border-brand-600 transition">
                                {{ $dayLabel }}
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Jam Pengingat WA Khusus (Opsional)</label>
                <input
                    type="time"
                    name="reminder_time"
                    value="{{ old('reminder_time', $habit->reminder_time) }}"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-brand-500 outline-none"
                >
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Catatan</label>
                <textarea name="description" rows="2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-brand-500 outline-none">{{ old('description', $habit->description) }}</textarea>
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $habit->is_active)) class="rounded border-slate-300 text-brand-600">
                <span>Habit aktif (tampil di dashboard &amp; notifikasi WA)</span>
            </label>

            <div class="flex items-center justify-between pt-2">
                <a href="{{ route('habits.index') }}" class="px-4 py-2 rounded-xl border border-slate-200 text-sm text-slate-600 hover:bg-slate-50">Batal</a>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
@endsection
