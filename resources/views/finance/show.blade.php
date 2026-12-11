@extends('layouts.app')

@section('title', 'Detail Transaksi')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-7 space-y-5">
            <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $transaction->type === 'income' ? 'bg-emerald-50 text-emerald-700' : ($transaction->type === 'transfer' ? 'bg-sky-50 text-sky-700' : 'bg-rose-50 text-rose-700') }}">
                            {{ $transaction->typeLabel() }}
                        </span>
                        <h2 class="mt-2 text-xl font-bold text-slate-900">{{ $transaction->merchant }}</h2>
                        <div class="text-xs text-slate-400 mt-0.5">{{ $transaction->transaction_date->translatedFormat('l, d F Y — H:i') }} WIB</div>
                    </div>
                    <div class="text-right">
                        <div class="text-xl font-bold {{ $transaction->type === 'income' ? 'text-emerald-600' : ($transaction->type === 'transfer' ? 'text-sky-600' : 'text-rose-600') }}">
                            {{ \App\Support\Money::format($transaction->total_amount) }}
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 pt-3 border-t border-slate-100 text-xs">
                    <div>
                        <div class="text-slate-400">Rekening / Dompet</div>
                        <div class="font-semibold text-slate-800 mt-1 flex items-center gap-2">
                            @if ($transaction->wallet)
                                <x-wallet-icon :wallet="$transaction->wallet" size="sm" />
                                <span>{{ $transaction->wallet->name }}</span>
                            @endif
                            @if ($transaction->type === 'transfer' && $transaction->destinationWallet)
                                <span class="text-slate-400">→</span>
                                <x-wallet-icon :wallet="$transaction->destinationWallet" size="sm" />
                                <span>{{ $transaction->destinationWallet->name }}</span>
                            @endif
                        </div>
                    </div>
                    <div>
                        <div class="text-slate-400">Kategori</div>
                        <div class="font-semibold text-slate-800 mt-0.5">{{ $transaction->category?->name ?? '-' }}</div>
                    </div>
                </div>

                @if ($transaction->notes)
                    <div class="pt-3 border-t border-slate-100 text-xs">
                        <div class="text-slate-400 mb-1">Catatan</div>
                        <div class="text-slate-700 whitespace-pre-line">{{ $transaction->notes }}</div>
                    </div>
                @endif

                <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                    <a href="{{ route('finance.index') }}" class="text-xs font-medium text-slate-500 hover:text-slate-800">← Kembali</a>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('finance.edit', $transaction) }}" class="px-3.5 py-1.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-semibold">✏️ Edit Transaksi</a>
                        <form method="POST" action="{{ route('finance.destroy', $transaction) }}" onsubmit="return confirm('Hapus transaksi ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3.5 py-1.5 rounded-xl text-rose-600 hover:bg-rose-50 text-xs font-semibold cursor-pointer">Hapus</button>
                        </form>
                    </div>
                </div>
            </div>

            @if ($transaction->items->isNotEmpty())
                <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-100">
                        <h3 class="text-sm font-bold text-slate-900">Rincian Item ({{ $transaction->items->count() }})</h3>
                    </div>
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 border-b border-slate-100">
                            <tr>
                                <th class="py-2.5 px-4">Item</th>
                                <th class="py-2.5 px-3 text-right">Qty</th>
                                <th class="py-2.5 px-3 text-right">Harga Satuan</th>
                                <th class="py-2.5 px-4 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($transaction->items as $item)
                                <tr>
                                    <td class="py-2.5 px-4 font-medium text-slate-800">{{ $item->name }}</td>
                                    <td class="py-2.5 px-3 text-right text-slate-600">{{ rtrim(rtrim(number_format($item->qty, 2, ',', '.'), '0'), ',') }}</td>
                                    <td class="py-2.5 px-3 text-right text-slate-600">{{ \App\Support\Money::format($item->unit_price) }}</td>
                                    <td class="py-2.5 px-4 text-right font-semibold text-slate-900">{{ \App\Support\Money::format($item->subtotal) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-slate-50 font-bold text-slate-900 border-t border-slate-200">
                            <tr>
                                <td colspan="3" class="py-2.5 px-4 text-right">Total</td>
                                <td class="py-2.5 px-4 text-right">Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </div>

        <div class="lg:col-span-5">
            <div class="bg-white rounded-2xl border border-slate-200 p-5">
                <h3 class="text-sm font-bold text-slate-900 mb-3">Foto Struk</h3>
                @if ($transaction->receipt_path)
                    <a href="{{ $transaction->receiptUrl() }}" target="_blank" class="block">
                        <img src="{{ $transaction->receiptUrl() }}" alt="Foto Struk" class="w-full rounded-xl border border-slate-200">
                    </a>
                    <p class="mt-2 text-[11px] text-slate-400 text-center">Klik gambar untuk membuka ukuran penuh</p>
                @else
                    <div class="py-10 text-center text-xs text-slate-400">Tidak ada foto struk untuk transaksi ini.</div>
                @endif
            </div>
        </div>
    </div>
@endsection
