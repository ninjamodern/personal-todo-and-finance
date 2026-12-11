<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Category;
use App\Models\Habit;
use App\Models\NotificationLog;
use App\Models\Todo;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TodoAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_user_can_create_todo_with_default_and_custom_reminders_and_sync_gcal(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Kerja', 'color' => '#0ea5e9']);

        AppSetting::setValue('google_client_id', 'test-client');
        AppSetting::setValue('google_client_secret', 'test-secret');
        AppSetting::setValue('google_refresh_token', 'test-refresh');
        AppSetting::setValue('google_access_token', 'test-access');
        AppSetting::setValue('google_token_expires_at', now()->addHour()->toIso8601String());

        Http::fake([
            'https://www.googleapis.com/calendar/v3/calendars/primary/events' => Http::response(['id' => 'gcal-evt-123'], 200),
            'https://www.googleapis.com/calendar/v3/calendars/primary/events/gcal-evt-123' => Http::response(['id' => 'gcal-evt-123'], 200),
        ]);

        $dueAt = now()->addDays(3)->setTime(14, 0);
        $customAt = now()->addDays(2)->setTime(10, 0);

        $response = $this->actingAs($user)->post(route('todos.store'), [
            'title' => 'Presentasi Klien',
            'description' => 'Siapkan slide',
            'category_id' => $category->id,
            'priority' => 'high',
            'due_at' => $dueAt->format('Y-m-d\TH:i'),
            'use_default_reminders' => '1',
            'custom_reminders' => [
                ['label' => 'Persiapan Materi', 'remind_at' => $customAt->format('Y-m-d\TH:i')],
            ],
        ]);

        $response->assertRedirect(route('todos.index'));

        $todo = Todo::query()->first();
        $this->assertNotNull($todo);
        $this->assertSame('gcal-evt-123', $todo->google_event_id);
        $this->assertCount(3, $todo->reminders);

        // Toggle completed updates GCal title with [✓] instead of deleting event
        $this->actingAs($user)->patch(route('todos.toggle', $todo))->assertRedirect();
        $todo->refresh();
        $this->assertTrue($todo->is_completed);
        $this->assertSame('gcal-evt-123', $todo->google_event_id);

        Http::assertSent(function ($request) {
            return $request->method() === 'PATCH'
                && str_contains($request->url(), 'gcal-evt-123')
                && ($request['summary'] ?? '') === '[✓] Presentasi Klien';
        });
    }

    public function test_habit_tracker_toggle_and_streak_calculation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('habits.store'), [
            'name' => 'Olahraga Pagi',
            'schedule_days' => [1, 2, 3, 4, 5, 6, 7],
            'reminder_time' => '06:30',
        ])->assertRedirect(route('habits.index'));

        $habit = Habit::query()->first();
        $this->assertNotNull($habit);

        $today = now()->startOfDay();
        $this->actingAs($user)->post(route('habits.toggle', $habit), ['date' => $today->copy()->subDay()->toDateString()]);
        $this->actingAs($user)->post(route('habits.toggle', $habit), ['date' => $today->toDateString()]);

        $habit->refresh();
        $this->assertSame(2, $habit->currentStreak($today));
        $this->assertSame(2, $habit->bestStreak());
    }

    public function test_scheduler_sends_due_todo_reminder_morning_summary_and_evening_habit_reminder(): void
    {
        $user = User::factory()->create();

        AppSetting::setValue('wa_enabled', '1');
        AppSetting::setValue('onesender_api_url', 'https://sender.example.test/api/v1/messages');
        AppSetting::setValue('onesender_api_key', 'secret-key');
        AppSetting::setValue('onesender_recipient_phone', '081234567890');
        AppSetting::setValue('wa_morning_time', '07:00');
        AppSetting::setValue('wa_habit_evening_time', '20:00');

        Http::fake([
            'https://sender.example.test/api/v1/messages' => Http::response(['status' => 'ok'], 200),
        ]);

        // Freeze at 07:00 WIB
        Carbon::setTestNow(Carbon::create(2026, 12, 11, 7, 0, 0, 'Asia/Jakarta'));

        $todo = Todo::query()->create([
            'user_id' => $user->id,
            'title' => 'Bayar Tagihan Hosting',
            'priority' => 'high',
            'due_at' => now()->addHours(2),
        ]);
        $todo->reminders()->create([
            'label' => 'Pengingat Pagi',
            'remind_at' => now()->subMinute(),
            'status' => 'pending',
        ]);

        Habit::query()->create([
            'user_id' => $user->id,
            'name' => 'Baca Buku 15 Menit',
            'schedule_days' => [1, 2, 3, 4, 5, 6, 7],
            'is_active' => true,
        ]);

        $this->artisan('app:send-wa-notifications')->assertExitCode(0);
        // Second run at same minute must not duplicate morning summary or reminder
        $this->artisan('app:send-wa-notifications')->assertExitCode(0);

        $this->assertDatabaseHas('todo_reminders', ['todo_id' => $todo->id, 'status' => 'sent']);
        $this->assertSame(1, NotificationLog::query()->where('type', 'morning_summary')->count());
        $this->assertSame(1, NotificationLog::query()->where('type', 'todo_reminder')->count());

        // Freeze at 20:00 WIB for evening habit reminder
        Carbon::setTestNow(Carbon::create(2026, 12, 11, 20, 0, 0, 'Asia/Jakarta'));
        $this->artisan('app:send-wa-notifications')->assertExitCode(0);

        $this->assertSame(1, NotificationLog::query()->where('type', 'habit_evening')->count());

        Carbon::setTestNow();
    }

    public function test_habit_custom_reminder_fires_even_if_scheduler_runs_after_exact_minute(): void
    {
        $user = User::factory()->create();

        AppSetting::setValue('wa_enabled', '1');
        AppSetting::setValue('onesender_api_url', 'https://sender.example.test/api/v1/messages');
        AppSetting::setValue('onesender_api_key', 'secret-key');
        AppSetting::setValue('onesender_recipient_phone', '081234567890');
        AppSetting::setValue('wa_morning_time', '07:00');
        AppSetting::setValue('wa_habit_evening_time', '20:00');

        Http::fake([
            'https://sender.example.test/api/v1/messages' => Http::response(['status' => 'ok'], 200),
        ]);

        Habit::query()->create([
            'user_id' => $user->id,
            'name' => 'Senam Pagi',
            'schedule_days' => [1, 2, 3, 4, 5, 6, 7],
            'reminder_time' => '06:00',
            'is_active' => true,
        ]);

        // Scheduler runs at 06:05 (5 minutes past 06:00)
        Carbon::setTestNow(Carbon::create(2026, 12, 11, 6, 5, 0, 'Asia/Jakarta'));
        $this->artisan('app:send-wa-notifications')->assertExitCode(0);
        // Second run must not duplicate
        $this->artisan('app:send-wa-notifications')->assertExitCode(0);

        $this->assertSame(1, NotificationLog::query()->where('type', 'habit_custom')->count());

        Carbon::setTestNow();
    }

    public function test_user_can_manage_separate_habit_categories(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('categories.store'), [
                'name' => 'Olahraga Rutin',
                'type' => 'habit',
                'color' => '#10b981',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('categories', [
            'name' => 'Olahraga Rutin',
            'type' => 'habit',
        ]);

        $this->actingAs($user)
            ->get(route('habit-categories.index'))
            ->assertStatus(200)
            ->assertSee('Olahraga Rutin');
    }
}
