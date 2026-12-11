<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Category;
use App\Models\Todo;
use App\Services\GoogleCalendarService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TodoController extends Controller
{
    public function __construct(
        private readonly GoogleCalendarService $calendarService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $status = $request->string('status', 'active')->toString();
        $categoryId = $request->integer('category_id');
        $priority = $request->string('priority')->toString();
        $search = trim($request->string('q')->toString());

        $query = Todo::query()
            ->with(['category', 'reminders'])
            ->where('user_id', $user->id);

        if ($status === 'active') {
            $query->where('is_completed', false);
        } elseif ($status === 'completed') {
            $query->where('is_completed', true);
        }

        if ($categoryId > 0) {
            $query->where('category_id', $categoryId);
        }

        if (in_array($priority, ['high', 'medium', 'low'], true)) {
            $query->where('priority', $priority);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $todos = $query
            ->orderBy('is_completed')
            ->orderByRaw('due_at IS NULL, due_at ASC')
            ->orderByRaw("CASE priority WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->paginate(20)
            ->withQueryString();

        $categories = Category::query()->todo()->orderBy('name')->get();
        $googleConnected = (bool) AppSetting::getValue('google_refresh_token');

        return view('todos.index', compact(
            'todos',
            'categories',
            'status',
            'categoryId',
            'priority',
            'search',
            'googleConnected'
        ));
    }

    public function create(): View
    {
        $categories = Category::query()->todo()->orderBy('name')->get();
        $googleConnected = (bool) AppSetting::getValue('google_refresh_token');

        return view('todos.form', [
            'todo' => new Todo(['priority' => 'medium']),
            'categories' => $categories,
            'googleConnected' => $googleConnected,
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateTodo($request);

        $todo = Todo::query()->create([
            'user_id' => $request->user()->id,
            'category_id' => $data['category_id'] ?? null,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'priority' => $data['priority'],
            'due_at' => ! empty($data['due_at']) ? Carbon::parse($data['due_at']) : null,
        ]);

        $this->syncReminders(
            $todo,
            $request->boolean('use_default_reminders', true),
            $request->input('custom_reminders', [])
        );

        $syncWarning = null;
        if ($todo->due_at && $this->calendarService->isConnected()) {
            $result = $this->calendarService->syncTodo($todo);
            if (! $result['ok']) {
                $syncWarning = 'Tugas tersimpan, tetapi sinkronisasi Google Calendar gagal: '.$result['error'];
            }
        }

        $redirect = $request->input('redirect_to') === 'dashboard'
            ? redirect()->route('dashboard')
            : redirect()->route('todos.index');

        if ($syncWarning) {
            return $redirect->with('warning', $syncWarning);
        }

        return $redirect->with('success', 'Tugas berhasil ditambahkan.');
    }

    public function edit(Request $request, Todo $todo): View
    {
        abort_unless($todo->user_id === $request->user()->id, 403);

        $todo->load('reminders');
        $categories = Category::query()->todo()->orderBy('name')->get();
        $googleConnected = (bool) AppSetting::getValue('google_refresh_token');

        return view('todos.form', [
            'todo' => $todo,
            'categories' => $categories,
            'googleConnected' => $googleConnected,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Todo $todo): RedirectResponse
    {
        abort_unless($todo->user_id === $request->user()->id, 403);

        $data = $this->validateTodo($request);
        $oldDueAt = $todo->due_at?->toDateTimeString();
        $newDueAt = ! empty($data['due_at']) ? Carbon::parse($data['due_at']) : null;

        $todo->update([
            'category_id' => $data['category_id'] ?? null,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'priority' => $data['priority'],
            'due_at' => $newDueAt,
        ]);

        $dueChanged = $oldDueAt !== $newDueAt?->toDateTimeString();
        $this->syncReminders(
            $todo,
            $request->boolean('use_default_reminders', false),
            $request->input('custom_reminders', []),
            replacePending: true,
            forceDefaultReset: $dueChanged && $request->boolean('use_default_reminders', false)
        );

        $syncWarning = null;
        if ($this->calendarService->isConnected()) {
            if ($todo->due_at) {
                $result = $this->calendarService->syncTodo($todo->fresh(['category']));
                if (! $result['ok']) {
                    $syncWarning = 'Tugas diperbarui, tetapi sinkronisasi Google Calendar gagal: '.$result['error'];
                }
            } elseif ($todo->google_event_id) {
                $this->calendarService->deleteTodoEvent($todo);
            }
        }

        if ($syncWarning) {
            return redirect()->route('todos.index')->with('warning', $syncWarning);
        }

        return redirect()->route('todos.index')->with('success', 'Tugas berhasil diperbarui dan disinkronkan.');
    }

    public function toggle(Request $request, Todo $todo): RedirectResponse
    {
        abort_unless($todo->user_id === $request->user()->id, 403);

        $completed = ! $todo->is_completed;
        $todo->update([
            'is_completed' => $completed,
            'completed_at' => $completed ? now() : null,
        ]);

        if ($todo->due_at && $this->calendarService->isConnected()) {
            $this->calendarService->syncTodo($todo->fresh(['category']));
        }

        return back()->with('success', $completed ? 'Tugas ditandai selesai.' : 'Tugas dibuka kembali.');
    }

    public function sync(Request $request, Todo $todo): RedirectResponse
    {
        abort_unless($todo->user_id === $request->user()->id, 403);

        if (! $this->calendarService->isConnected()) {
            return back()->with('error', 'Google Calendar belum terhubung. Silakan hubungkan di menu Pengaturan.');
        }

        if (! $todo->due_at) {
            return back()->with('warning', 'Tugas tanpa deadline tidak disinkronkan ke Google Calendar.');
        }

        $result = $this->calendarService->syncTodo($todo->load('category'));

        return $result['ok']
            ? back()->with('success', 'Tugas berhasil disinkronkan ulang ke Google Calendar.')
            : back()->with('error', 'Gagal sinkron ke Google Calendar: '.$result['error']);
    }

    public function syncAll(Request $request): RedirectResponse
    {
        if (! $this->calendarService->isConnected()) {
            return back()->with('error', 'Google Calendar belum terhubung. Silakan hubungkan di menu Pengaturan.');
        }

        $todos = Todo::query()
            ->with('category')
            ->where('user_id', $request->user()->id)
            ->whereNotNull('due_at')
            ->get();

        $ok = 0;
        $failed = 0;

        foreach ($todos as $todo) {
            $res = $this->calendarService->syncTodo($todo);
            $res['ok'] ? $ok++ : $failed++;
        }

        if ($failed > 0) {
            return back()->with('warning', "Sync selesai: {$ok} berhasil, {$failed} gagal.");
        }

        return back()->with('success', "Berhasil sinkronisasi ulang {$ok} tugas ke Google Calendar.");
    }

    public function destroy(Request $request, Todo $todo): RedirectResponse
    {
        abort_unless($todo->user_id === $request->user()->id, 403);

        if ($todo->google_event_id && $this->calendarService->isConnected()) {
            $this->calendarService->deleteTodoEvent($todo);
        }

        $todo->delete();

        return back()->with('success', 'Tugas berhasil dihapus.');
    }

    private function validateTodo(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'priority' => ['required', 'in:high,medium,low'],
            'due_at' => ['nullable', 'date'],
            'custom_reminders' => ['nullable', 'array'],
            'custom_reminders.*.label' => ['nullable', 'string', 'max:80'],
            'custom_reminders.*.remind_at' => ['nullable', 'date'],
        ]);
    }

    private function syncReminders(
        Todo $todo,
        bool $useDefaultReminders,
        array $customReminders,
        bool $replacePending = false,
        bool $forceDefaultReset = false
    ): void {
        if ($replacePending) {
            $todo->reminders()->where('status', 'pending')->delete();
        }

        $now = now();
        $createdTimestamps = [];

        if ($useDefaultReminders && $todo->due_at) {
            $defaults = [
                ['label' => 'H-1 (Sehari sebelum)', 'remind_at' => $todo->due_at->copy()->subDay()],
                ['label' => '1 jam sebelum', 'remind_at' => $todo->due_at->copy()->subHour()],
            ];

            foreach ($defaults as $def) {
                if ($def['remind_at']->gt($now)) {
                    $key = $def['remind_at']->format('Y-m-d H:i');
                    $todo->reminders()->create([
                        'label' => $def['label'],
                        'remind_at' => $def['remind_at'],
                        'is_default' => true,
                        'status' => 'pending',
                    ]);
                    $createdTimestamps[$key] = true;
                }
            }
        }

        foreach ($customReminders as $item) {
            if (empty($item['remind_at'])) {
                continue;
            }

            $remindAt = Carbon::parse($item['remind_at']);
            $key = $remindAt->format('Y-m-d H:i');

            if (isset($createdTimestamps[$key])) {
                continue;
            }

            $todo->reminders()->create([
                'label' => trim((string) ($item['label'] ?? '')) ?: 'Custom',
                'remind_at' => $remindAt,
                'is_default' => false,
                'status' => 'pending',
            ]);
            $createdTimestamps[$key] = true;
        }
    }
}
