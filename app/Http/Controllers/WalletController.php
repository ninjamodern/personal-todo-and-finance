<?php

namespace App\Http\Controllers;

use App\Models\Wallet;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function index(Request $request): View
    {
        $wallets = Wallet::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get()
            ->map(function (Wallet $wallet) {
                $wallet->computed_balance = $wallet->currentBalance();

                return $wallet;
            });

        $totalBalance = $wallets->where('is_active', true)->sum('computed_balance');

        return view('wallets.index', compact('wallets', 'totalBalance'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'account_number' => ['nullable', 'string', 'max:60'],
            'type' => ['required', 'in:cash,bank,ewallet'],
            'initial_balance' => ['required'],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $initialBalance = Money::parse($data['initial_balance']);
        if ($initialBalance < 0) {
            return back()->withInput()->withErrors(['initial_balance' => 'Saldo awal tidak boleh negatif.']);
        }

        Wallet::query()->create([
            'user_id' => $request->user()->id,
            'name' => $data['name'],
            'account_number' => $data['account_number'] ?: null,
            'type' => $data['type'],
            'initial_balance' => $initialBalance,
            'color' => $data['color'],
            'is_active' => true,
        ]);

        return back()->with('success', 'Dompet/rekening berhasil ditambahkan.');
    }

    public function update(Request $request, Wallet $wallet): RedirectResponse
    {
        abort_unless($wallet->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'account_number' => ['nullable', 'string', 'max:60'],
            'type' => ['required', 'in:cash,bank,ewallet'],
            'initial_balance' => ['required'],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $initialBalance = Money::parse($data['initial_balance']);
        if ($initialBalance < 0) {
            return back()->withInput()->withErrors(['initial_balance' => 'Saldo awal tidak boleh negatif.']);
        }

        $wallet->update([
            'name' => $data['name'],
            'account_number' => $data['account_number'] ?: null,
            'type' => $data['type'],
            'initial_balance' => $initialBalance,
            'color' => $data['color'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Dompet/rekening berhasil diperbarui.');
    }

    public function destroy(Request $request, Wallet $wallet): RedirectResponse
    {
        abort_unless($wallet->user_id === $request->user()->id, 403);

        if ($wallet->transactions()->exists() || $wallet->incomingTransfers()->exists()) {
            return back()->with('error', 'Dompet/rekening masih memiliki transaksi. Nonaktifkan saja jika tidak dipakai lagi.');
        }

        $wallet->delete();

        return back()->with('success', 'Dompet/rekening berhasil dihapus.');
    }
}
