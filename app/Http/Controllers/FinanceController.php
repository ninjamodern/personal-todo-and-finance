<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Services\GeminiReceiptService;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $month = $request->string('month', now()->format('Y-m'))->toString();
        if (! preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = now()->format('Y-m');
        }

        $periodStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();

        $walletId = $request->integer('wallet_id');
        $categoryId = $request->integer('category_id');
        $type = $request->string('type', 'all')->toString();
        $search = trim($request->string('q')->toString());

        $wallets = Wallet::query()
            ->where('user_id', $user->id)
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get()
            ->map(function (Wallet $w) {
                $w->computed_balance = $w->currentBalance();

                return $w;
            });

        $totalBalance = round((float) $wallets->where('is_active', true)->sum('computed_balance'), 2);

        $monthExpense = round((float) Transaction::query()
            ->where('user_id', $user->id)
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [$periodStart, $periodEnd])
            ->sum('total_amount'), 2);

        $monthIncome = round((float) Transaction::query()
            ->where('user_id', $user->id)
            ->where('type', 'income')
            ->whereBetween('transaction_date', [$periodStart, $periodEnd])
            ->sum('total_amount'), 2);

        $todayExpense = round((float) Transaction::query()
            ->where('user_id', $user->id)
            ->where('type', 'expense')
            ->whereDate('transaction_date', now()->toDateString())
            ->sum('total_amount'), 2);

        $budgetedMonthExpense = round((float) Transaction::query()
            ->where('user_id', $user->id)
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [$periodStart, $periodEnd])
            ->where(function ($q) {
                $q->whereNull('category_id')
                    ->orWhereHas('category', fn ($cq) => $cq->where('exclude_from_budget', false));
            })
            ->sum('total_amount'), 2);

        $excludedMonthExpense = max(0.0, round($monthExpense - $budgetedMonthExpense, 2));

        $monthlyBudget = (int) AppSetting::getValue('finance_monthly_budget', 0);
        $budgetPercent = $monthlyBudget > 0 ? min(100, (int) round(($budgetedMonthExpense / $monthlyBudget) * 100)) : 0;

        $query = Transaction::query()
            ->with(['wallet', 'destinationWallet', 'category', 'items'])
            ->where('user_id', $user->id)
            ->whereBetween('transaction_date', [$periodStart, $periodEnd]);

        if ($walletId > 0) {
            $query->where(function ($q) use ($walletId) {
                $q->where('wallet_id', $walletId)
                    ->orWhere('destination_wallet_id', $walletId);
            });
        }

        if ($categoryId > 0) {
            $query->where('category_id', $categoryId);
        }

        if (in_array($type, ['expense', 'income', 'transfer'], true)) {
            $query->where('type', $type);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('merchant', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('items', fn ($iq) => $iq->where('name', 'like', "%{$search}%"));
            });
        }

        $transactions = $query
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $expenseCategories = Category::query()->expense()->with('budget')->orderBy('name')->get();
        $incomeCategories = Category::query()->income()->orderBy('name')->get();
        $allFinanceCategories = $expenseCategories->concat($incomeCategories);

        // Category breakdown for the selected month
        $expenseByCategory = Transaction::query()
            ->select('category_id', DB::raw('SUM(total_amount) as total'))
            ->where('user_id', $user->id)
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [$periodStart, $periodEnd])
            ->groupBy('category_id')
            ->pluck('total', 'category_id');

        $geminiConfigured = (bool) (AppSetting::getValue('gemini_api_key') ?: config('services.gemini.api_key'));

        return view('finance.index', compact(
            'month',
            'periodStart',
            'periodEnd',
            'wallets',
            'totalBalance',
            'monthExpense',
            'budgetedMonthExpense',
            'excludedMonthExpense',
            'monthIncome',
            'todayExpense',
            'monthlyBudget',
            'budgetPercent',
            'transactions',
            'expenseCategories',
            'incomeCategories',
            'allFinanceCategories',
            'expenseByCategory',
            'walletId',
            'categoryId',
            'type',
            'search',
            'geminiConfigured'
        ));
    }

    public function scanForm(Request $request, GeminiReceiptService $gemini): View
    {
        $wallets = Wallet::query()
            ->where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('finance.scan', [
            'wallets' => $wallets,
            'geminiConfigured' => $gemini->isConfigured(),
            'geminiModel' => $gemini->model(),
        ]);
    }

    public function scanProcess(Request $request, GeminiReceiptService $gemini): RedirectResponse
    {
        $request->validate([
            'receipt' => [
                'required',
                'file',
                'extensions:jpg,jpeg,png,webp',
                'max:10240',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value && @getimagesize($value->getRealPath()) === false) {
                        $fail('File yang diunggah harus berupa gambar yang valid.');
                    }
                },
            ],
            'wallet_id' => ['nullable', 'exists:wallets,id'],
        ]);

        $path = $gemini->storeCompressedReceipt($request->file('receipt'));

        return $this->runAiScanAndRedirect($request, $gemini, $path, $request->integer('wallet_id') ?: null);
    }

    public function retryScan(Request $request, GeminiReceiptService $gemini): RedirectResponse
    {
        $data = $request->validate([
            'receipt_path' => ['required', 'string', 'max:255'],
            'wallet_id' => ['nullable', 'exists:wallets,id'],
        ]);

        $path = ltrim($data['receipt_path'], '/');
        if (! str_starts_with($path, 'receipts/') || str_contains($path, '..') || ! Storage::disk('public')->exists($path)) {
            return redirect()->route('finance.scan')
                ->with('error', 'Foto struk tidak ditemukan di server. Silakan unggah ulang.');
        }

        return $this->runAiScanAndRedirect($request, $gemini, $path, $request->integer('wallet_id') ?: null);
    }

    private function runAiScanAndRedirect(
        Request $request,
        GeminiReceiptService $gemini,
        string $path,
        ?int $walletId
    ): RedirectResponse {
        $expenseCategories = Category::query()->expense()->orderBy('name')->get();
        $categoryNames = $expenseCategories->pluck('name')->all();

        $result = $gemini->scanReceipt($path, $categoryNames);

        if (! $result['ok']) {
            $request->session()->put('scanned_receipt', [
                'receipt_path' => $path,
                'wallet_id' => $walletId,
                'merchant' => '',
                'transaction_date' => now()->format('Y-m-d\TH:i'),
                'total_amount' => 0,
                'category_id' => null,
                'notes' => '',
                'items' => [],
                'ai_raw_json' => null,
            ]);

            return redirect()->route('finance.create', ['type' => 'expense'])
                ->with('warning', $result['error']);
        }

        $data = $result['data'];
        $matchedCategory = null;
        if (! empty($data['suggested_category'])) {
            $matchedCategory = $expenseCategories->first(
                fn (Category $c) => strcasecmp($c->name, $data['suggested_category']) === 0
            ) ?? $expenseCategories->first(
                fn (Category $c) => str_contains(strtolower($c->name), strtolower($data['suggested_category']))
                    || str_contains(strtolower($data['suggested_category']), strtolower($c->name))
            );
        }

        try {
            $dtFormatted = Carbon::parse($data['transaction_date'])->format('Y-m-d\TH:i');
        } catch (\Throwable) {
            $dtFormatted = now()->format('Y-m-d\TH:i');
        }

        $request->session()->put('scanned_receipt', [
            'receipt_path' => $path,
            'wallet_id' => $walletId,
            'merchant' => $data['merchant'],
            'transaction_date' => $dtFormatted,
            'total_amount' => $data['total_amount'],
            'category_id' => $matchedCategory?->id,
            'notes' => $data['notes'],
            'items' => $data['items'],
            'ai_raw_json' => $result['raw'] ?? null,
        ]);

        $usedInfo = ! empty($result['model_used'])
            ? " ({$result['model_used']} · {$result['source_used']})"
            : '';

        return redirect()->route('finance.create', ['type' => 'expense'])
            ->with('success', "Struk berhasil dibaca oleh Gemini AI{$usedInfo}! Periksa rincian item di bawah lalu klik Simpan.");
    }

    public function create(Request $request): View
    {
        $type = $request->string('type', 'expense')->toString();
        if (! in_array($type, ['expense', 'income', 'transfer'], true)) {
            $type = 'expense';
        }

        $scanned = $request->session()->pull('scanned_receipt');

        $wallets = Wallet::query()
            ->where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $expenseCategories = Category::query()->expense()->orderBy('name')->get();
        $incomeCategories = Category::query()->income()->orderBy('name')->get();

        $transaction = new Transaction([
            'type' => $type,
            'wallet_id' => $scanned['wallet_id'] ?? $wallets->first()?->id,
            'category_id' => $scanned['category_id'] ?? null,
            'merchant' => $scanned['merchant'] ?? '',
            'transaction_date' => isset($scanned['transaction_date']) ? Carbon::parse($scanned['transaction_date']) : now(),
            'total_amount' => $scanned['total_amount'] ?? 0,
            'notes' => $scanned['notes'] ?? '',
            'receipt_path' => $scanned['receipt_path'] ?? null,
            'ai_raw_json' => $scanned['ai_raw_json'] ?? null,
        ]);

        $initialItems = $scanned['items'] ?? [];

        return view('finance.form', [
            'transaction' => $transaction,
            'wallets' => $wallets,
            'expenseCategories' => $expenseCategories,
            'incomeCategories' => $incomeCategories,
            'initialItems' => $initialItems,
            'isEdit' => false,
        ]);
    }

    public function store(Request $request, GeminiReceiptService $gemini): RedirectResponse
    {
        $data = $this->validateTransaction($request);

        $wallet = Wallet::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($data['wallet_id']);

        $destWalletId = null;
        if ($data['type'] === 'transfer') {
            $destWallet = Wallet::query()
                ->where('user_id', $request->user()->id)
                ->findOrFail($data['destination_wallet_id']);
            if ($destWallet->id === $wallet->id) {
                return back()->withInput()->withErrors(['destination_wallet_id' => 'Rekening tujuan tidak boleh sama dengan rekening asal.']);
            }
            $destWalletId = $destWallet->id;
        }

        $receiptPath = $data['receipt_path'] ?? null;
        if ($request->hasFile('receipt')) {
            $receiptPath = $gemini->storeCompressedReceipt($request->file('receipt'));
        }

        $items = $this->normalizeItems($request->input('items', []));
        $totalAmount = Money::parse($data['total_amount']);
        if ($totalAmount <= 0 && ! empty($items)) {
            $totalAmount = round((float) array_sum(array_column($items, 'subtotal')), 2);
        }

        $merchant = trim((string) ($data['merchant'] ?? ''));
        if ($merchant === '' && $data['type'] === 'transfer') {
            $destName = Wallet::query()->find($destWalletId)?->name ?? 'Rekening Tujuan';
            $merchant = "Transfer ke {$destName}";
        }

        DB::transaction(function () use ($request, $wallet, $destWalletId, $data, $merchant, $totalAmount, $receiptPath, $items) {
            $transaction = Transaction::query()->create([
                'user_id' => $request->user()->id,
                'wallet_id' => $wallet->id,
                'destination_wallet_id' => $destWalletId,
                'category_id' => $data['type'] === 'transfer' ? null : ($data['category_id'] ?? null),
                'type' => $data['type'],
                'merchant' => $merchant,
                'transaction_date' => Carbon::parse($data['transaction_date']),
                'total_amount' => $totalAmount,
                'notes' => $data['notes'] ?? null,
                'receipt_path' => $receiptPath,
                'ai_raw_json' => $data['ai_raw_json'] ?? null,
            ]);

            foreach ($items as $item) {
                $transaction->items()->create($item);
            }
        });

        return redirect()->route('finance.index')->with('success', 'Transaksi berhasil disimpan.');
    }

    public function show(Request $request, Transaction $transaction): View
    {
        abort_unless($transaction->user_id === $request->user()->id, 403);

        $transaction->load(['wallet', 'destinationWallet', 'category', 'items']);

        return view('finance.show', compact('transaction'));
    }

    public function edit(Request $request, Transaction $transaction): View
    {
        abort_unless($transaction->user_id === $request->user()->id, 403);

        $transaction->load('items');

        $wallets = Wallet::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $expenseCategories = Category::query()->expense()->orderBy('name')->get();
        $incomeCategories = Category::query()->income()->orderBy('name')->get();

        $initialItems = $transaction->items->map(fn ($i) => [
            'name' => $i->name,
            'qty' => $i->qty,
            'unit_price' => $i->unit_price,
            'subtotal' => $i->subtotal,
        ])->values()->all();

        return view('finance.form', [
            'transaction' => $transaction,
            'wallets' => $wallets,
            'expenseCategories' => $expenseCategories,
            'incomeCategories' => $incomeCategories,
            'initialItems' => $initialItems,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Transaction $transaction, GeminiReceiptService $gemini): RedirectResponse
    {
        abort_unless($transaction->user_id === $request->user()->id, 403);

        $data = $this->validateTransaction($request);

        $wallet = Wallet::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($data['wallet_id']);

        $destWalletId = null;
        if ($data['type'] === 'transfer') {
            $destWallet = Wallet::query()
                ->where('user_id', $request->user()->id)
                ->findOrFail($data['destination_wallet_id']);
            if ($destWallet->id === $wallet->id) {
                return back()->withInput()->withErrors(['destination_wallet_id' => 'Rekening tujuan tidak boleh sama dengan rekening asal.']);
            }
            $destWalletId = $destWallet->id;
        }

        $receiptPath = $transaction->receipt_path;
        if ($request->hasFile('receipt')) {
            if ($receiptPath) {
                Storage::disk('public')->delete($receiptPath);
            }
            $receiptPath = $gemini->storeCompressedReceipt($request->file('receipt'));
        }

        $items = $this->normalizeItems($request->input('items', []));
        $totalAmount = Money::parse($data['total_amount']);
        if ($totalAmount <= 0 && ! empty($items)) {
            $totalAmount = round((float) array_sum(array_column($items, 'subtotal')), 2);
        }

        DB::transaction(function () use ($transaction, $wallet, $destWalletId, $data, $totalAmount, $receiptPath, $items) {
            $transaction->update([
                'wallet_id' => $wallet->id,
                'destination_wallet_id' => $destWalletId,
                'category_id' => $data['type'] === 'transfer' ? null : ($data['category_id'] ?? null),
                'type' => $data['type'],
                'merchant' => $data['merchant'],
                'transaction_date' => Carbon::parse($data['transaction_date']),
                'total_amount' => $totalAmount,
                'notes' => $data['notes'] ?? null,
                'receipt_path' => $receiptPath,
            ]);

            $transaction->items()->delete();
            foreach ($items as $item) {
                $transaction->items()->create($item);
            }
        });

        return redirect()->route('finance.show', $transaction)->with('success', 'Transaksi berhasil diperbarui.');
    }

    public function destroy(Request $request, Transaction $transaction): RedirectResponse
    {
        abort_unless($transaction->user_id === $request->user()->id, 403);

        if ($transaction->receipt_path) {
            Storage::disk('public')->delete($transaction->receipt_path);
        }

        $transaction->delete();

        return redirect()->route('finance.index')->with('success', 'Transaksi berhasil dihapus.');
    }

    private function validateTransaction(Request $request): array
    {
        return $request->validate([
            'type' => ['required', 'in:expense,income,transfer'],
            'wallet_id' => ['required', 'exists:wallets,id'],
            'destination_wallet_id' => ['required_if:type,transfer', 'nullable', 'exists:wallets,id'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'merchant' => ['required_unless:type,transfer', 'nullable', 'string', 'max:160'],
            'transaction_date' => ['required', 'date'],
            'total_amount' => ['required'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'receipt' => [
                'nullable',
                'file',
                'extensions:jpg,jpeg,png,webp',
                'max:10240',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value && @getimagesize($value->getRealPath()) === false) {
                        $fail('File yang diunggah harus berupa gambar yang valid.');
                    }
                },
            ],
            'receipt_path' => ['nullable', 'string', 'max:255'],
            'ai_raw_json' => ['nullable', 'string'],
            'items' => ['nullable', 'array'],
            'items.*.name' => ['nullable', 'string', 'max:200'],
            'items.*.qty' => ['nullable', 'numeric', 'min:0.01'],
            'items.*.unit_price' => ['nullable'],
            'items.*.subtotal' => ['nullable'],
        ]);
    }

    private function normalizeItems(array $rawItems): array
    {
        $items = [];
        foreach ($rawItems as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $qty = max(0.01, (float) ($row['qty'] ?? 1));
            $unitPrice = max(0.0, Money::parse($row['unit_price'] ?? 0));
            $subtotal = isset($row['subtotal']) && $row['subtotal'] !== ''
                ? max(0.0, Money::parse($row['subtotal']))
                : round($qty * $unitPrice, 2);

            $items[] = [
                'name' => $name,
                'qty' => $qty,
                'unit_price' => $unitPrice,
                'subtotal' => $subtotal,
            ];
        }

        return $items;
    }
}
