<?php

namespace App\Console\Commands;

use App\Models\AppSetting;
use App\Models\Habit;
use App\Models\Todo;
use App\Models\TodoReminder;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Services\OneSenderService;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendWhatsAppNotifications extends Command
{
    protected $signature = 'app:send-wa-notifications {--force-morning : Paksa kirim ringkasan pagi sekarang}';

    protected $description = 'Kirim notifikasi WhatsApp otomatis (pengingat deadline todo, ringkasan pagi, dan pengingat habit)';

    public function handle(OneSenderService $wa): int
    {
        $now = now();
        AppSetting::setValue('scheduler_last_run_at', $now->toIso8601String());

        if ($this->option('force-morning')) {
            $result = $this->sendMorningSummary($wa, $now);
            $this->info($result['ok'] ? 'Ringkasan pagi terkirim.' : 'Gagal: '.$result['error']);

            return $result['ok'] ? self::SUCCESS : self::FAILURE;
        }

        if (! $wa->isEnabled() || ! $wa->isConfigured()) {
            return self::SUCCESS;
        }

        // 1. Todo deadline reminders (default H-1, H-1 jam, and custom)
        $this->processTodoReminders($wa, $now);

        // 2. Morning summary (default 07:00 WIB) — fires once per day at or after configured time
        $morningTime = (string) AppSetting::getValue('wa_morning_time', '07:00');
        $lastMorningDate = AppSetting::getValue('wa_last_morning_summary_date');
        if ($now->format('H:i') >= $morningTime && $lastMorningDate !== $now->toDateString()) {
            $res = $this->sendMorningSummary($wa, $now);
            if ($res['ok']) {
                AppSetting::setValue('wa_last_morning_summary_date', $now->toDateString());
            }
        }

        // 3. Per-habit custom reminder_time — fires once per day at or after reminder_time
        $this->processCustomHabitReminders($wa, $now);

        // 4. Evening habit reminder (default 20:00 WIB) for unchecked habits today
        $eveningTime = (string) AppSetting::getValue('wa_habit_evening_time', '20:00');
        $lastEveningDate = AppSetting::getValue('wa_last_habit_evening_date');
        if ($now->format('H:i') >= $eveningTime && $lastEveningDate !== $now->toDateString()) {
            $res = $this->sendEveningHabitReminder($wa, $now);
            if ($res['ok']) {
                AppSetting::setValue('wa_last_habit_evening_date', $now->toDateString());
            }
        }

        // 5. Evening finance daily recap (default 20:00 WIB) + reminder for unrecorded transactions
        $financeEveningTime = (string) AppSetting::getValue('wa_finance_evening_time', '20:00');
        $lastFinanceDate = AppSetting::getValue('wa_last_finance_evening_date');
        if ($now->format('H:i') >= $financeEveningTime && $lastFinanceDate !== $now->toDateString()) {
            $res = $this->sendEveningFinanceRecap($wa, $now);
            if ($res['ok']) {
                AppSetting::setValue('wa_last_finance_evening_date', $now->toDateString());
            }
        }

        return self::SUCCESS;
    }

    private function processTodoReminders(OneSenderService $wa, Carbon $now): void
    {
        $dueReminders = TodoReminder::query()
            ->with(['todo.category'])
            ->where('status', 'pending')
            ->where('remind_at', '<=', $now)
            ->orderBy('remind_at')
            ->get();

        foreach ($dueReminders as $reminder) {
            $todo = $reminder->todo;
            if (! $todo || $todo->is_completed) {
                $reminder->update([
                    'status' => 'sent',
                    'sent_at' => $now,
                    'error_message' => 'Dilewati karena tugas sudah selesai.',
                ]);

                continue;
            }

            $lines = [
                "⏰ *Pengingat Tugas ({$reminder->label})*",
                '',
                "*{$todo->title}*",
                'Prioritas: '.$todo->priorityLabel(),
            ];

            if ($todo->category) {
                $lines[] = 'Kategori: '.$todo->category->name;
            }

            if ($todo->due_at) {
                $lines[] = 'Deadline: '.$todo->due_at->translatedFormat('l, d M Y H:i').' WIB';
            }

            if ($todo->description) {
                $lines[] = 'Catatan: '.mb_substr($todo->description, 0, 200);
            }

            $lines[] = '';
            $lines[] = 'Buka: '.config('app.url');

            $result = $wa->sendText(implode("\n", $lines), 'todo_reminder');

            $reminder->update([
                'status' => $result['ok'] ? 'sent' : 'failed',
                'sent_at' => $result['ok'] ? now() : null,
                'error_message' => $result['ok'] ? null : mb_substr((string) ($result['error'] ?? ''), 0, 500),
            ]);
        }
    }

    public function sendMorningSummary(OneSenderService $wa, Carbon $now): array
    {
        $todayStart = $now->copy()->startOfDay();
        $todayEnd = $now->copy()->endOfDay();

        $overdueTodos = Todo::query()
            ->with('category')
            ->where('is_completed', false)
            ->whereNotNull('due_at')
            ->where('due_at', '<', $todayStart)
            ->orderBy('due_at')
            ->get();

        $todayTodos = Todo::query()
            ->with('category')
            ->where('is_completed', false)
            ->whereBetween('due_at', [$todayStart, $todayEnd])
            ->orderBy('due_at')
            ->get();

        $todayHabits = Habit::query()
            ->with(['logs' => fn ($q) => $q->whereDate('log_date', $now->toDateString())])
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->filter(fn (Habit $h) => $h->isScheduledFor($now))
            ->values();

        $lines = [
            '☀️ *Ringkasan Pagi — '.$now->translatedFormat('l, d F Y').'*',
            '',
        ];

        if ($overdueTodos->isNotEmpty()) {
            $lines[] = "⚠️ *Lewat Deadline ({$overdueTodos->count()}):*";
            foreach ($overdueTodos as $t) {
                $lines[] = '• '.$t->title.' ('.$t->due_at->format('d/m H:i').')';
            }
            $lines[] = '';
        }

        $lines[] = "📋 *Tugas Hari Ini ({$todayTodos->count()}):*";
        if ($todayTodos->isEmpty()) {
            $lines[] = '• Tidak ada tugas ber-deadline hari ini.';
        } else {
            foreach ($todayTodos as $t) {
                $cat = $t->category ? " [{$t->category->name}]" : '';
                $lines[] = '• '.$t->title.$cat.' — '.$t->due_at->format('H:i').' WIB';
            }
        }

        $lines[] = '';
        $lines[] = "🔥 *Habit Hari Ini ({$todayHabits->count()}):*";
        if ($todayHabits->isEmpty()) {
            $lines[] = '• Belum ada habit terjadwal hari ini.';
        } else {
            foreach ($todayHabits as $h) {
                $mark = $h->isCompletedOn($now) ? '✅' : '⬜';
                $lines[] = "{$mark} {$h->name}";
            }
        }

        $lines[] = '';
        $lines[] = 'Semangat hari ini! 🚀';
        $lines[] = config('app.url');

        return $wa->sendText(implode("\n", $lines), 'morning_summary');
    }

    private function processCustomHabitReminders(OneSenderService $wa, Carbon $now): void
    {
        $currentTime = $now->format('H:i');
        $todayStr = $now->toDateString();

        $habits = Habit::query()
            ->with(['category', 'logs' => fn ($q) => $q->whereDate('log_date', $todayStr)])
            ->where('is_active', true)
            ->whereNotNull('reminder_time')
            ->where('reminder_time', '<=', $currentTime)
            ->get();

        foreach ($habits as $habit) {
            if (! $habit->isScheduledFor($now) || $habit->isCompletedOn($now)) {
                continue;
            }

            $flagKey = "wa_habit_custom_{$habit->id}";
            if (AppSetting::getValue($flagKey) === $todayStr) {
                continue;
            }

            $lines = [
                '🔔 *Pengingat Habit*',
                '',
                "Waktunya: *{$habit->name}* (jadwal {$habit->reminder_time} WIB)",
            ];
            if ($habit->category) {
                $lines[] = 'Kategori: '.$habit->category->name;
            }
            if ($habit->description) {
                $lines[] = 'Catatan: '.$habit->description;
            }
            $lines[] = '';
            $lines[] = 'Jangan lupa centang setelah selesai ya! ✅';
            $lines[] = config('app.url').'/habits';

            $res = $wa->sendText(implode("\n", $lines), 'habit_custom');
            if ($res['ok']) {
                AppSetting::setValue($flagKey, $todayStr);
            }
        }
    }

    private function sendEveningHabitReminder(OneSenderService $wa, Carbon $now): array
    {
        $todayStr = $now->toDateString();

        $unchecked = Habit::query()
            ->with(['logs' => fn ($q) => $q->whereDate('log_date', $todayStr)])
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->filter(fn (Habit $h) => $h->isScheduledFor($now) && ! $h->isCompletedOn($now))
            ->values();

        if ($unchecked->isEmpty()) {
            return ['ok' => true];
        }

        $lines = [
            '🌙 *Pengingat Habit Malam Ini*',
            '',
            'Masih ada '.$unchecked->count().' habit hari ini yang belum dicentang:',
        ];

        foreach ($unchecked as $h) {
            $lines[] = '⬜ '.$h->name;
        }

        $lines[] = '';
        $lines[] = 'Yuk jaga streak kamu tetap menyala! 🔥';
        $lines[] = config('app.url').'/habits';

        return $wa->sendText(implode("\n", $lines), 'habit_evening');
    }

    public function sendEveningFinanceRecap(OneSenderService $wa, Carbon $now): array
    {
        $todayStr = $now->toDateString();
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd = $now->copy()->endOfMonth();

        $todayExpenses = Transaction::query()
            ->where('type', 'expense')
            ->whereDate('transaction_date', $todayStr)
            ->get();

        $todayExpenseTotal = round((float) $todayExpenses->sum('total_amount'), 2);
        $todayIncomeTotal = round((float) Transaction::query()
            ->where('type', 'income')
            ->whereDate('transaction_date', $todayStr)
            ->sum('total_amount'), 2);

        $monthExpenseTotal = round((float) Transaction::query()
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [$monthStart, $monthEnd])
            ->sum('total_amount'), 2);

        $budgetedMonthExpense = round((float) Transaction::query()
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [$monthStart, $monthEnd])
            ->where(function ($q) {
                $q->whereNull('category_id')
                    ->orWhereHas('category', fn ($cq) => $cq->where('exclude_from_budget', false));
            })
            ->sum('total_amount'), 2);

        $excludedMonthExpense = max(0.0, round($monthExpenseTotal - $budgetedMonthExpense, 2));

        $monthlyBudget = (float) AppSetting::getValue('finance_monthly_budget', 0);

        $wallets = Wallet::query()->where('is_active', true)->orderBy('name')->get();
        $totalBalance = 0.0;
        $walletLines = [];
        foreach ($wallets as $w) {
            $bal = $w->currentBalance();
            $totalBalance += $bal;
            $walletLines[] = "• {$w->displayName()}: ".Money::format($bal);
        }

        $lines = [
            '💰 *Rekap Keuangan Harian — '.$now->translatedFormat('d M Y').'*',
            '',
            'Pengeluaran hari ini: *'.Money::format($todayExpenseTotal)."* ({$todayExpenses->count()} transaksi)",
        ];

        if ($todayIncomeTotal > 0) {
            $lines[] = 'Pemasukan hari ini: *'.Money::format($todayIncomeTotal).'*';
        }

        $lines[] = 'Pengeluaran bulan ini: *'.Money::format($monthExpenseTotal).'*';

        if ($monthlyBudget > 0) {
            $pct = (int) round(($budgetedMonthExpense / $monthlyBudget) * 100);
            $remaining = max(0, $monthlyBudget - $budgetedMonthExpense);
            $warn = $pct >= 100 ? '🚨' : ($pct >= 80 ? '⚠️' : '✅');
            $extra = $excludedMonthExpense > 0 ? ' · di luar budget '.Money::format($excludedMonthExpense) : '';
            $lines[] = "{$warn} Budget bulanan: {$pct}% terpakai (sisa ".Money::format($remaining).$extra.')';
        }

        if (! empty($walletLines)) {
            $lines[] = '';
            $lines[] = '💳 *Total Saldo: '.Money::format($totalBalance).'*';
            foreach ($walletLines as $wl) {
                $lines[] = $wl;
            }
        }

        $lines[] = '';
        $lines[] = '📝 *Pengingat:* Jika masih ada pengeluaran atau pemasukan hari ini yang belum diinput (atau struk yang belum di-scan), yuk catat sekarang!';
        $lines[] = config('app.url').'/finance';

        return $wa->sendText(implode("\n", $lines), 'finance_evening');
    }
}
