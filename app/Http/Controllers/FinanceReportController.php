<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\Wallet;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class FinanceReportController extends Controller
{
    public function pdf(Request $request): Response
    {
        $user = $request->user();
        $month = $request->string('month', now()->format('Y-m'))->toString();
        if (! preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = now()->format('Y-m');
        }

        $scope = $request->string('scope', 'all')->toString();
        if (! in_array($scope, ['all', 'category', 'wallet'], true)) {
            $scope = 'all';
        }

        $categoryId = $request->integer('category_id');
        $walletId = $request->integer('wallet_id');

        $periodStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();

        $selectedCategory = $categoryId > 0 ? Category::query()->find($categoryId) : null;
        $selectedWallet = $walletId > 0
            ? Wallet::query()->where('user_id', $user->id)->find($walletId)
            : null;

        // Transactions query based on scope
        $trxQuery = Transaction::query()
            ->with(['wallet', 'destinationWallet', 'category', 'items'])
            ->where('user_id', $user->id)
            ->whereBetween('transaction_date', [$periodStart, $periodEnd]);

        if ($scope === 'category' && $selectedCategory) {
            $trxQuery->where('category_id', $selectedCategory->id);
        }

        if ($scope === 'wallet' && $selectedWallet) {
            $trxQuery->where(function ($q) use ($selectedWallet) {
                $q->where('wallet_id', $selectedWallet->id)
                    ->orWhere('destination_wallet_id', $selectedWallet->id);
            });
        }

        $transactions = $trxQuery
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        // Wallet summary
        $walletsQuery = Wallet::query()->where('user_id', $user->id)->orderBy('name');
        if ($scope === 'wallet' && $selectedWallet) {
            $walletsQuery->where('id', $selectedWallet->id);
        }

        $walletSummaries = $walletsQuery->get()->map(function (Wallet $w) use ($periodStart, $periodEnd) {
            $income = round((float) Transaction::query()
                ->where('wallet_id', $w->id)
                ->where('type', 'income')
                ->whereBetween('transaction_date', [$periodStart, $periodEnd])
                ->sum('total_amount'), 2);

            $expense = round((float) Transaction::query()
                ->where('wallet_id', $w->id)
                ->where('type', 'expense')
                ->whereBetween('transaction_date', [$periodStart, $periodEnd])
                ->sum('total_amount'), 2);

            $transferIn = round((float) Transaction::query()
                ->where('destination_wallet_id', $w->id)
                ->where('type', 'transfer')
                ->whereBetween('transaction_date', [$periodStart, $periodEnd])
                ->sum('total_amount'), 2);

            $transferOut = round((float) Transaction::query()
                ->where('wallet_id', $w->id)
                ->where('type', 'transfer')
                ->whereBetween('transaction_date', [$periodStart, $periodEnd])
                ->sum('total_amount'), 2);

            return [
                'name' => $w->displayName(),
                'type' => $w->typeLabel(),
                'initial_balance' => (float) $w->initial_balance,
                'income' => $income,
                'expense' => $expense,
                'transfer_in' => $transferIn,
                'transfer_out' => $transferOut,
                'current_balance' => $w->currentBalance(),
            ];
        });

        // Category summary
        $categorySummaries = $transactions
            ->whereIn('type', ['expense', 'income'])
            ->groupBy(fn (Transaction $t) => $t->category?->name ?? 'Tanpa Kategori')
            ->map(function ($group, $name) {
                return [
                    'name' => $name,
                    'type' => $group->first()->typeLabel(),
                    'count' => $group->count(),
                    'total' => round((float) $group->sum('total_amount'), 2),
                ];
            })
            ->sortByDesc('total')
            ->values();

        $totalExpense = round((float) $transactions->where('type', 'expense')->sum('total_amount'), 2);
        $totalIncome = round((float) $transactions->where('type', 'income')->sum('total_amount'), 2);
        $totalBalance = round((float) $walletSummaries->sum('current_balance'), 2);
        $monthlyBudget = (int) AppSetting::getValue('finance_monthly_budget', 0);

        $scopeTitle = match ($scope) {
            'category' => 'Laporan Per Kategori'.($selectedCategory ? ' — '.$selectedCategory->name : ' (Semua Kategori)'),
            'wallet' => 'Laporan Per Rekening'.($selectedWallet ? ' — '.$selectedWallet->name : ' (Semua Rekening)'),
            default => 'Laporan Lengkap (Semua Kategori & Semua Rekening)',
        };

        $pdf = Pdf::loadView('finance.report-pdf', compact(
            'user',
            'month',
            'periodStart',
            'periodEnd',
            'scope',
            'scopeTitle',
            'selectedCategory',
            'selectedWallet',
            'walletSummaries',
            'categorySummaries',
            'transactions',
            'totalExpense',
            'totalIncome',
            'totalBalance',
            'monthlyBudget'
        ))->setPaper('a4', 'portrait');

        return $pdf->download("laporan-keuangan-{$scope}-{$month}.pdf");
    }
}
