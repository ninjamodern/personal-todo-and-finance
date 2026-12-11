<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Habit;
use App\Models\HabitLog;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HabitController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $today = now()->startOfDay();

        // Build 7-day window ending today
        $weekDays = [];
        for ($i = 6; $i >= 0; $i--) {
            $weekDays[] = $today->copy()->subDays($i);
        }

        $categoryId = $request->integer('category_id');

        $habitsQuery = Habit::query()
            ->with([
                'category',
                'logs' => fn ($q) => $q->where('log_date', '>=', now()->subDays(120)->toDateString()),
            ])
            ->where('user_id', $user->id);

        if ($categoryId > 0) {
            $habitsQuery->where('category_id', $categoryId);
        }

        $habits = $habitsQuery
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $categories = Category::query()->habit()->orderBy('name')->get();

        return view('habits.index', compact('habits', 'categories', 'weekDays', 'today', 'categoryId'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateHabit($request);

        Habit::query()->create([
            'user_id' => $request->user()->id,
            'category_id' => $data['category_id'] ?? null,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'schedule_days' => array_map('intval', $data['schedule_days']),
            'reminder_time' => $data['reminder_time'] ?: null,
            'is_active' => true,
        ]);

        return redirect()->route('habits.index')->with('success', 'Habit baru berhasil ditambahkan.');
    }

    public function edit(Request $request, Habit $habit): View
    {
        abort_unless($habit->user_id === $request->user()->id, 403);

        $categories = Category::query()->habit()->orderBy('name')->get();

        return view('habits.edit', compact('habit', 'categories'));
    }

    public function update(Request $request, Habit $habit): RedirectResponse
    {
        abort_unless($habit->user_id === $request->user()->id, 403);

        $data = $this->validateHabit($request);

        $habit->update([
            'category_id' => $data['category_id'] ?? null,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'schedule_days' => array_map('intval', $data['schedule_days']),
            'reminder_time' => $data['reminder_time'] ?: null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('habits.index')->with('success', 'Habit berhasil diperbarui.');
    }

    public function toggle(Request $request, Habit $habit): RedirectResponse
    {
        abort_unless($habit->user_id === $request->user()->id, 403);

        $dateStr = $request->input('date', now()->toDateString());
        $date = Carbon::parse($dateStr)->toDateString();

        $existing = HabitLog::query()
            ->where('habit_id', $habit->id)
            ->whereDate('log_date', $date)
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            HabitLog::query()->create([
                'habit_id' => $habit->id,
                'log_date' => $date,
                'completed_at' => now(),
            ]);
        }

        return back();
    }

    public function destroy(Request $request, Habit $habit): RedirectResponse
    {
        abort_unless($habit->user_id === $request->user()->id, 403);

        $habit->delete();

        return redirect()->route('habits.index')->with('success', 'Habit berhasil dihapus.');
    }

    private function validateHabit(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'schedule_days' => ['required', 'array', 'min:1'],
            'schedule_days.*' => ['integer', 'between:1,7'],
            'reminder_time' => ['nullable', 'date_format:H:i'],
        ]);
    }
}
