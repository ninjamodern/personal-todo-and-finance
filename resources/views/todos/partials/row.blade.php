@php
    $compact = $compact ?? false;
    $pendingReminders = $todo->relationLoaded('reminders')
        ? $todo->reminders->where('status', 'pending')->count()
        : 0;
@endphp

<div class="px-5 py-3.5 flex items-start justify-between gap-3 hover:bg-slate-50/70 transition">
    <div class="flex items-start gap-3 min-w-0 flex-1">
        <form method="POST" action="{{ route('todos.toggle', $todo) }}" class="pt-0.5">
            @csrf
            @method('PATCH')
            <button
                type="submit"
                title="{{ $todo->is_completed ? 'Tandai belum selesai' : 'Tandai selesai' }}"
                class="w-5 h-5 rounded-md border flex items-center justify-center transition cursor-pointer {{ $todo->is_completed ? 'bg-emerald-500 border-emerald-500 text-white' : 'border-slate-300 hover:border-brand-500 bg-white' }}"
            >
                @if ($todo->is_completed)
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                @endif
            </button>
        </form>

        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('todos.edit', $todo) }}" class="text-sm font-semibold hover:text-brand-600 {{ $todo->is_completed ? 'line-through text-slate-400' : 'text-slate-900' }}">
                    {{ $todo->title }}
                </a>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-medium {{ $todo->priorityBadgeClass() }}">
                    {{ $todo->priorityLabel() }}
                </span>
                @if ($todo->category)
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-700">
                        <span class="w-2 h-2 rounded-full" style="background-color: {{ $todo->category->color }}"></span>
                        {{ $todo->category->name }}
                    </span>
                @endif
            </div>

            @if (! $compact && $todo->description)
                <p class="mt-1 text-xs text-slate-500 line-clamp-2">{{ $todo->description }}</p>
            @endif

            <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-400">
                @if ($todo->due_at)
                    <span class="{{ $todo->isOverdue() ? 'text-rose-600 font-semibold' : '' }}">
                        📅 {{ $todo->due_at->translatedFormat('d M Y, H:i') }} WIB
                    </span>
                @else
                    <span>Tanpa deadline</span>
                @endif

                @if ($pendingReminders > 0)
                    <span>🔔 {{ $pendingReminders }} pengingat WA</span>
                @endif

                @if ($todo->google_event_id)
                    <span class="text-emerald-600" title="Tersinkron ke Google Calendar">✓ GCal</span>
                @elseif ($todo->sync_error)
                    <span class="text-rose-500" title="{{ $todo->sync_error }}">⚠ GCal gagal</span>
                @endif
            </div>
        </div>
    </div>

    <div class="flex items-center gap-1 shrink-0">
        @if (! $compact && $todo->due_at)
            <form method="POST" action="{{ route('todos.sync', $todo) }}">
                @csrf
                <button type="submit" title="Sync ulang ke Google Calendar" class="px-2 py-1 rounded-lg text-xs text-slate-500 hover:bg-brand-50 hover:text-brand-700 transition cursor-pointer">
                    ↻ GCal
                </button>
            </form>
        @endif
        <a href="{{ route('todos.edit', $todo) }}" class="px-2 py-1 rounded-lg text-xs text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition">
            Edit
        </a>
        @if (! $compact)
            <form method="POST" action="{{ route('todos.destroy', $todo) }}" onsubmit="return confirm('Hapus tugas ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-2 py-1 rounded-lg text-xs text-rose-500 hover:bg-rose-50 transition cursor-pointer">
                    Hapus
                </button>
            </form>
        @endif
    </div>
</div>
