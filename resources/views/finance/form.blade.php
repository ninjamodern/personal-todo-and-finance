@extends('layouts.app')

@section('title', $isEdit ? 'Edit Transaksi' : 'Catat Transaksi')

@section('content')
    <div
        class="max-w-4xl bg-white rounded-2xl border border-slate-200 p-6"
        x-data="{
            type: '{{ old('type', $transaction->type ?: 'expense') }}',
            selectedWalletId: '{{ old('wallet_id', $transaction->wallet_id) }}',
            transactionDate: '{{ old('transaction_date', $transaction->transaction_date?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i')) }}',
            retrying: false,
            setYesterday() {
                const dt = this.transactionDate ? new Date(this.transactionDate) : new Date();
                dt.setDate(dt.getDate() - 1);
                const pad = (n) => String(n).padStart(2, '0');
                this.transactionDate = `${dt.getFullYear()}-${pad(dt.getMonth() + 1)}-${pad(dt.getDate())}T${pad(dt.getHours())}:${pad(dt.getMinutes())}`;
            },
            totalAmount: '{{ old('total_amount', \App\Support\Money::formatInput($transaction->total_amount ?? 0)) }}',
            items: @js(old('items', $initialItems)),
            addItem() {
                this.items.push({ name: '', qty: 1, unit_price: 0, subtotal: 0 });
            },
            removeItem(idx) {
                this.items.splice(idx, 1);
                this.recalcTotal();
            },
            updateSubtotal(item) {
                const qty = parseFloat(item.qty) || 0;
                const price = parseInt(item.unit_price) || 0;
                item.subtotal = Math.round(qty * price);
                this.recalcTotal();
            },
            recalcTotal() {
                if (this.items.length > 0) {
                    this.totalAmount = this.items.reduce((sum, i) => sum + (parseInt(i.subtotal) || 0), 0);
                }
            }
        }"
    >
        <form method="POST" action="{{ $isEdit ? route('finance.update', $transaction) : route('finance.store') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <input type="hidden" name="receipt_path" value="{{ old('receipt_path', $transaction->receipt_path) }}">
            <input type="hidden" name="ai_raw_json" value="{{ old('ai_raw_json', $transaction->ai_raw_json) }}">

            {{-- Transaction Type Switch --}}
            <div class="grid grid-cols-3 gap-2">
                @foreach (['expense' => 'Pengeluaran', 'income' => 'Pemasukan', 'transfer' => 'Transfer Rekening'] as $tKey => $tLabel)
                    <label class="cursor-pointer">
                        <input type="radio" name="type" value="{{ $tKey }}" x-model="type" class="peer sr-only">
                        <span class="block text-center py-2.5 rounded-xl text-xs font-semibold border border-slate-200 text-slate-600 peer-checked:bg-brand-600 peer-checked:text-white peer-checked:border-brand-600 transition">
                            {{ $tLabel }}
                        </span>
                    </label>
                @endforeach
            </div>

            @if ($transaction->receipt_path)
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3.5">
                        <a href="{{ $transaction->receiptUrl() }}" target="_blank" class="shrink-0">
                            <img src="{{ $transaction->receiptUrl() }}" alt="Struk" class="w-16 h-20 object-cover rounded-lg border border-slate-200">
                        </a>
                        <div class="text-xs text-slate-600">
                            <div class="font-semibold text-slate-800">Foto struk sudah tersimpan</div>
                            <div class="text-slate-400">Tidak perlu foto ulang jika AI sempat gagal — cukup klik tombol baca ulang di samping.</div>
                        </div>
                    </div>
                    <button
                        type="submit"
                        form="retry-ai-scan-form"
                        @click="retrying = true"
                        :disabled="retrying"
                        class="shrink-0 px-3.5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 disabled:opacity-60 text-white text-xs font-semibold shadow-xs transition cursor-pointer"
                    >
                        <span x-show="!retrying">✨ Baca Ulang dengan Gemini AI</span>
                        <span x-show="retrying" x-cloak>⏳ Membaca struk...</span>
                    </button>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1" x-text="type === 'transfer' ? 'Rekening Asal *' : (type === 'income' ? 'Masuk ke Rekening *' : 'Sumber Dana / Rekening *')"></label>
                    <select name="wallet_id" x-model="selectedWalletId" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white focus:border-brand-500 outline-none">
                        @foreach ($wallets as $w)
                            <option value="{{ $w->id }}" @selected((int) old('wallet_id', $transaction->wallet_id) === $w->id)>
                                {{ $w->displayName() }} — {{ $w->typeLabel() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div x-show="type === 'transfer'" x-cloak>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Rekening Tujuan *</label>
                    <select name="destination_wallet_id" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white focus:border-brand-500 outline-none">
                        <option value="">Pilih Rekening Tujuan</option>
                        @foreach ($wallets as $w)
                            <option value="{{ $w->id }}" @selected((int) old('destination_wallet_id', $transaction->destination_wallet_id) === $w->id)>
                                {{ $w->displayName() }} — {{ $w->typeLabel() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div x-show="type !== 'transfer'">
                    <label class="block text-xs font-medium text-slate-600 mb-1">Kategori</label>
                    <select name="category_id" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white focus:border-brand-500 outline-none">
                        <option value="">Tanpa Kategori</option>
                        <optgroup label="Kategori Pengeluaran">
                            @foreach ($expenseCategories as $cat)
                                <option value="{{ $cat->id }}" @selected((int) old('category_id', $transaction->category_id) === $cat->id)>{{ $cat->name }}</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="Kategori Pemasukan">
                            @foreach ($incomeCategories as $cat)
                                <option value="{{ $cat->id }}" @selected((int) old('category_id', $transaction->category_id) === $cat->id)>{{ $cat->name }}</option>
                            @endforeach
                        </optgroup>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1" x-text="type === 'income' ? 'Sumber Pemasukan *' : (type === 'transfer' ? 'Keterangan Transfer' : 'Nama Toko / Keterangan *')"></label>
                    <input
                        type="text"
                        name="merchant"
                        value="{{ old('merchant', $transaction->merchant) }}"
                        :required="type !== 'transfer'"
                        placeholder="Contoh: Indomaret, Parkir, Gaji"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 outline-none"
                    >
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-medium text-slate-600">Tanggal &amp; Jam *</label>
                        <button type="button" @click="setYesterday()" class="text-[11px] font-semibold text-brand-600 hover:underline cursor-pointer">
                            ← Geser ke Kemarin
                        </button>
                    </div>
                    <input
                        type="datetime-local"
                        name="transaction_date"
                        x-model="transactionDate"
                        required
                        class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-brand-500 outline-none"
                    >
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Total Nominal (Rp) *</label>
                    <input
                        type="text"
                        inputmode="decimal"
                        name="total_amount"
                        x-model="totalAmount"
                        required
                        placeholder="0 atau 150000,50"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-bold text-slate-900 focus:border-brand-500 outline-none"
                    >
                </div>
            </div>

            {{-- Rincian Item Struk --}}
            <div x-show="type !== 'transfer'" class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Rincian Item Struk</h3>
                        <p class="text-xs text-slate-500">Daftar item beserta qty, harga satuan, dan subtotal.</p>
                    </div>
                    <button type="button" @click="addItem()" class="px-3 py-1.5 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-xs font-semibold cursor-pointer">
                        + Tambah Item
                    </button>
                </div>

                <div class="space-y-2" x-show="items.length > 0">
                    <div class="hidden sm:grid sm:grid-cols-12 gap-2 text-[11px] font-semibold text-slate-500 px-2">
                        <div class="sm:col-span-5">Nama Item</div>
                        <div class="sm:col-span-2">Qty</div>
                        <div class="sm:col-span-2">Harga Satuan</div>
                        <div class="sm:col-span-2">Subtotal</div>
                        <div class="sm:col-span-1"></div>
                    </div>

                    <template x-for="(item, idx) in items" :key="idx">
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center bg-white p-2.5 rounded-xl border border-slate-200">
                            <div class="sm:col-span-5">
                                <input type="text" :name="`items[${idx}][name]`" x-model="item.name" placeholder="Nama produk/item" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs outline-none focus:border-brand-500">
                            </div>
                            <div class="sm:col-span-2">
                                <input type="number" step="0.01" min="0.01" :name="`items[${idx}][qty]`" x-model="item.qty" @input="updateSubtotal(item)" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs outline-none focus:border-brand-500">
                            </div>
                            <div class="sm:col-span-2">
                                <input type="number" min="0" :name="`items[${idx}][unit_price]`" x-model="item.unit_price" @input="updateSubtotal(item)" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs outline-none focus:border-brand-500">
                            </div>
                            <div class="sm:col-span-2">
                                <input type="number" min="0" :name="`items[${idx}][subtotal]`" x-model="item.subtotal" @input="recalcTotal()" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-brand-500">
                            </div>
                            <div class="sm:col-span-1 text-right">
                                <button type="button" @click="removeItem(idx)" class="text-rose-500 hover:text-rose-700 text-xs font-medium px-1.5 py-1 cursor-pointer">✕</button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Catatan (Opsional)</label>
                    <textarea name="notes" rows="2" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-brand-500 outline-none">{{ old('notes', $transaction->notes) }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Upload / Ganti Foto Struk (Opsional)</label>
                    <input type="file" name="receipt" accept="image/*" capture="environment" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                </div>
            </div>

            <div class="flex items-center justify-between pt-2">
                <a href="{{ route('finance.index') }}" class="px-4 py-2 rounded-xl border border-slate-200 text-sm text-slate-600 hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold shadow-sm transition cursor-pointer">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Transaksi' }}
                </button>
            </div>
        </form>

        @if ($transaction->receipt_path)
            <form id="retry-ai-scan-form" method="POST" action="{{ route('finance.scan.retry') }}" class="hidden">
                @csrf
                <input type="hidden" name="receipt_path" value="{{ old('receipt_path', $transaction->receipt_path) }}">
                <input type="hidden" name="wallet_id" :value="selectedWalletId">
            </form>
        @endif
    </div>
@endsection
