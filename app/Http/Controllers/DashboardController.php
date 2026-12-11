<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Category;
use App\Models\Habit;
use App\Models\Todo;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $today = now();
        $todayStart = $today->copy()->startOfDay();
        $todayEnd = $today->copy()->endOfDay();
        $monthStart = $today->copy()->startOfMonth();
        $monthEnd = $today->copy()->endOfMonth();

        $view = $request->string('view', 'all')->toString();
        if (! in_array($view, ['all', 'todo', 'habit', 'finance'], true)) {
            $view = 'all';
        }

        // Todos
        $overdueTodos = Todo::query()
            ->with(['category', 'reminders'])
            ->where('user_id', $user->id)
            ->where('is_completed', false)
            ->whereNotNull('due_at')
            ->where('due_at', '<', $todayStart)
            ->orderBy('due_at')
            ->get();

        $todayTodos = Todo::query()
            ->with(['category', 'reminders'])
            ->where('user_id', $user->id)
            ->whereBetween('due_at', [$todayStart, $todayEnd])
            ->orderBy('is_completed')
            ->orderByRaw("CASE priority WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->orderBy('due_at')
            ->get();

        $upcomingTodos = Todo::query()
            ->with(['category'])
            ->where('user_id', $user->id)
            ->where('is_completed', false)
            ->where(function ($q) use ($todayEnd) {
                $q->where('due_at', '>', $todayEnd)
                    ->orWhereNull('due_at');
            })
            ->orderByRaw('due_at IS NULL, due_at ASC')
            ->limit(6)
            ->get();

        // Habits
        $allActiveHabits = Habit::query()
            ->with(['category', 'logs' => fn ($q) => $q->where('log_date', '>=', now()->subDays(90)->toDateString())])
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $todayHabits = $allActiveHabits->filter(fn (Habit $h) => $h->isScheduledFor($today))->values();
        $completedHabitsCount = $todayHabits->filter(fn (Habit $h) => $h->isCompletedOn($today))->count();

        // Finance
        $wallets = Wallet::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(function (Wallet $w) {
                $w->computed_balance = $w->currentBalance();

                return $w;
            });

        $totalBalance = round((float) $wallets->sum('computed_balance'), 2);

        $todayExpense = round((float) Transaction::query()
            ->where('user_id', $user->id)
            ->where('type', 'expense')
            ->whereDate('transaction_date', $today->toDateString())
            ->sum('total_amount'), 2);

        $monthExpense = round((float) Transaction::query()
            ->where('user_id', $user->id)
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [$monthStart, $monthEnd])
            ->sum('total_amount'), 2);

        $monthIncome = round((float) Transaction::query()
            ->where('user_id', $user->id)
            ->where('type', 'income')
            ->whereBetween('transaction_date', [$monthStart, $monthEnd])
            ->sum('total_amount'), 2);

        $budgetedMonthExpense = round((float) Transaction::query()
            ->where('user_id', $user->id)
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [$monthStart, $monthEnd])
            ->where(function ($q) {
                $q->whereNull('category_id')
                    ->orWhereHas('category', fn ($cq) => $cq->where('exclude_from_budget', false));
            })
            ->sum('total_amount'), 2);

        $excludedMonthExpense = max(0.0, round($monthExpense - $budgetedMonthExpense, 2));

        $monthlyBudget = (int) AppSetting::getValue('finance_monthly_budget', 0);
        $budgetPercent = $monthlyBudget > 0 ? min(100, (int) round(($budgetedMonthExpense / $monthlyBudget) * 100)) : 0;

        $recentTransactions = Transaction::query()
            ->with(['wallet', 'destinationWallet', 'category', 'items'])
            ->where('user_id', $user->id)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $stats = [
            'pending_todos' => Todo::query()->where('user_id', $user->id)->where('is_completed', false)->count(),
            'completed_today' => Todo::query()->where('user_id', $user->id)->where('is_completed', true)->whereBetween('completed_at', [$todayStart, $todayEnd])->count(),
            'overdue_count' => $overdueTodos->count(),
            'habits_done' => $completedHabitsCount,
            'habits_total' => $todayHabits->count(),
            'total_balance' => $totalBalance,
            'today_expense' => $todayExpense,
            'month_expense' => $monthExpense,
            'budgeted_month_expense' => $budgetedMonthExpense,
            'excluded_month_expense' => $excludedMonthExpense,
            'month_income' => $monthIncome,
            'monthly_budget' => $monthlyBudget,
            'budget_percent' => $budgetPercent,
        ];

        $categories = Category::query()->todo()->orderBy('name')->get();
        $googleConnected = (bool) AppSetting::getValue('google_refresh_token');
        $waEnabled = AppSetting::getBool('wa_enabled', false);

        return view('dashboard', compact(
            'view',
            'today',
            'overdueTodos',
            'todayTodos',
            'upcomingTodos',
            'todayHabits',
            'wallets',
            'recentTransactions',
            'stats',
            'categories',
            'googleConnected',
            'waEnabled'
        ));
    }
}
