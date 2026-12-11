@extends('layouts.app')

@section('title', $isEdit ? 'Edit Tugas' : 'Tambah Tugas Baru')

@section('content')
    @php
        $existingPendingCustom = $isEdit
            ? $todo->reminders->where('status', 'pending')->where('is_default', false)->values()->map(fn ($r) => [
                'label' => $r->label,
                'remind_at' => $r->remind_at->format('Y-m-d\TH:i'),
            ])->all()
            : [];

        $hasDefaultPending = $isEdit
            ? $todo->reminders->where('status', 'pending')->where('is_default', true)->isNotEmpty()
            : true;

        $sentReminders = $isEdit ? $todo->reminders->where('status', 'sent') : collect();
    @endphp

    <div
        class="max-w-3xl bg-white rounded-2xl border border-slate-200 p-6"
        x-data="{
            dueAt: '{{ old('due_at', $todo->due_at?->format('Y-m-d\TH:i') ?? '') }}',
            useDefault: {{ old('use_default_reminders', $hasDefaultPending) ? 'true' : 'false' }},
            customReminders: @js(old('custom_reminders', $existingPendingCustom)),
            addCustom(label = 'Custom', offsetMinutes = null) {
                let remindValue = '';
                if (offsetMinutes !== null && this.dueAt) {
                    const dt = new Date(this.dueAt);
                    dt.setMinutes(dt.getMinutes() - offsetMinutes);
                    const pad = (n) => String(n).padStart(2, '0');
                    remindValue = `${dt.getFullYear()}-${pad(dt.getMonth() + 1)}-${pad(dt.getDate())}T${pad(dt.getHours())}:${pad(dt.getMinutes())}`;
                }
                this.customReminders.push({ label: label, remind_at: remindValue });
            },
            removeCustom(index) {
                this.customReminders.splice(index, 1);
            }
        }"
    >
        <form method="POST" action="{{ $isEdit ? route('todos.update', $todo) : route('todos.store') }}" class="space-y-5">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Judul Tugas *</label>
                <input
                    type="text"
                    name="title"
                    value="{{ old('title', $todo->title) }}"
                    required
                    placeholder="Contoh: Kirim laporan proyek ke klien"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-200 outline-none"
                >
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Catatan / Deskripsi</label>
                <textarea
                    name="description"
                    rows="3"
                    placeholder="Detail tambahan (opsional, juga ikut tampil di deskripsi Google Calendar)"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-200 outline-none"
                >{{ old('description', $todo->description) }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Kategori</label>
                    <select name="category_id" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white focus:border-brand-500 outline-none">
                        <option value="">Tanpa Kategori</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected((int) old('category_id', $todo->category_id) === $cat->id)>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Prioritas *</label>
                    <select name="priority" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white focus:border-brand-500 outline-none">
                        @foreach (\App\Models\Todo::PRIORITIES as $val => $label)
                            <option value="{{ $val }}" @selected(old('priority', $todo->priority) === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Deadline (WIB)</label>
                    <input
                        type="datetime-local"
                        name="due_at"
                        x-model="dueAt"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-brand-500 outline-none"
                    >
                </div>
            </div>

            {{-- Pengingat WA --}}
            <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Pengingat WhatsApp</h3>
                        <p class="text-xs text-slate-500">Default otomatis H-1 &amp; 1 jam sebelum deadline. Kamu juga bisa tambah pengingat custom.</p>
                    </div>
                </div>

                <label class="flex items-start gap-2.5 text-sm text-slate-700 cursor-pointer">
                    <input type="hidden" name="use_default_reminders" value="0">
                    <input
                        type="checkbox"
                        name="use_default_reminders"
                        value="1"
                        x-model="useDefault"
                        class="mt-0.5 rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                    >
                    <span>
                        <span class="font-medium">Aktifkan pengingat default</span>
                        <span class="block text-xs text-slate-500">Otomatis kirim WA 1 hari sebelumnya (H-1) &amp; 1 jam sebelum deadline.</span>
                    </span>
                </label>

                <div class="space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-700">Pengingat Custom</span>
                        <div class="flex flex-wrap gap-1.5">
                            <button type="button" @click="addCustom('30 menit sebelum', 30)" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:bg-brand-50 text-[11px] font-medium text-slate-700 cursor-pointer">+ 30 menit</button>
                            <button type="button" @click="addCustom('3 jam sebelum', 180)" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:bg-brand-50 text-[11px] font-medium text-slate-700 cursor-pointer">+ 3 jam</button>
                            <button type="button" @click="addCustom('H-2 (2 hari sebelum)', 2880)" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:bg-brand-50 text-[11px] font-medium text-slate-700 cursor-pointer">+ H-2</button>
                            <button type="button" @click="addCustom('Custom', null)" class="px-2.5 py-1 rounded-lg bg-brand-600 text-white hover:bg-brand-700 text-[11px] font-medium cursor-pointer">+ Waktu Custom</button>
                        </div>
                    </div>

                    <template x-for="(rem, idx) in customReminders" :key="idx">
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center bg-white p-2.5 rounded-xl border border-slate-200">
                            <div class="sm:col-span-5">
                                <input
                                    type="text"
                                    :name="`custom_reminders[${idx}][label]`"
                                    x-model="rem.label"
                                    placeholder="Label pengingat"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-brand-500"
                                >
                            </div>
                            <div class="sm:col-span-6">
                                <input
                                    type="datetime-local"
                                    :name="`custom_reminders[${idx}][remind_at]`"
                                    x-model="rem.remind_at"
                                    required
                                    class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs outline-none focus:border-brand-500"
                                >
                            </div>
                            <div class="sm:col-span-1 text-right">
                                <button type="button" @click="removeCustom(idx)" class="text-rose-500 hover:text-rose-700 text-xs font-medium px-2 py-1 cursor-pointer">
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                @if ($sentReminders->isNotEmpty())
                    <div class="pt-2 border-t border-slate-200">
                        <div class="text-xs font-semibold text-slate-500 mb-1">Sudah Terkirim:</div>
                        <ul class="space-y-1 text-xs text-slate-500">
                            @foreach ($sentReminders as $sent)
                                <li>✓ {{ $sent->label }} — terkirim {{ $sent->sent_at?->translatedFormat('d M Y H:i') }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <div class="flex items-center justify-between pt-2">
                <a href="{{ route('todos.index') }}" class="px-4 py-2 rounded-xl border border-slate-200 text-sm font-medium text-slate-600 hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold shadow-sm transition cursor-pointer">
                    {{ $isEdit ? 'Simpan Perubahan & Sync GCal' : 'Simpan Tugas' }}
                </button>
            </div>
        </form>
    </div>
@endsection
