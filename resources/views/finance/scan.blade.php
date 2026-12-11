@extends('layouts.app')

@section('title', 'Scan Struk AI')

@section('content')
    <div class="max-w-xl bg-white rounded-2xl border border-slate-200 p-6 space-y-5" x-data="{ preview: null, loading: false }">
        <div>
            <h2 class="text-base font-bold text-slate-900">📸 Foto / Upload Struk Belanja</h2>
            <p class="text-xs text-slate-500 mt-1">
                Gemini AI (<code class="bg-slate-100 px-1.5 py-0.5 rounded text-slate-700">{{ $geminiModel }}</code>) akan otomatis membaca nama toko, tanggal, total, kategori, dan rincian item lengkap beserta harganya.
            </p>
        </div>

        @if (! $geminiConfigured)
            <div class="rounded-xl bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 text-xs">
                ⚠ Gemini API Key belum diisi. Silakan isi terlebih dahulu di menu
                <a href="{{ route('settings.index') }}" class="font-bold underline">Pengaturan → Gemini AI</a>.
            </div>
        @endif

        <form method="POST" action="{{ route('finance.scan.process') }}" enctype="multipart/form-data" @submit="loading = true" class="space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Sumber Dana / Rekening Pembayaran</label>
                <select name="wallet_id" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white focus:border-brand-500 outline-none">
                    @foreach ($wallets as $w)
                        <option value="{{ $w->id }}">{{ $w->displayName() }} — {{ $w->typeLabel() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1.5">Foto Struk (Kamera HP / Galeri) *</label>
                <label class="block border-2 border-dashed border-slate-300 hover:border-brand-500 rounded-2xl p-6 text-center cursor-pointer transition bg-slate-50/50">
                    <input
                        type="file"
                        name="receipt"
                        accept="image/*"
                        capture="environment"
                        required
                        class="sr-only"
                        @change="
                            const f = $event.target.files[0];
                            if (f) { preview = URL.createObjectURL(f); }
                        "
                    >
                    <template x-if="!preview">
                        <div class="space-y-1.5">
                            <div class="text-3xl">🧾</div>
                            <div class="text-sm font-semibold text-slate-700">Klik untuk ambil foto atau pilih gambar struk</div>
                            <div class="text-xs text-slate-400">JPG, PNG, WEBP (maks 10MB — otomatis dikompresi agar hemat hosting)</div>
                        </div>
                    </template>
                    <template x-if="preview">
                        <div class="space-y-2">
                            <img :src="preview" alt="Preview Struk" class="max-h-72 mx-auto rounded-xl border border-slate-200 shadow-xs">
                            <div class="text-xs text-brand-600 font-medium">Klik untuk ganti foto</div>
                        </div>
                    </template>
                </label>
            </div>

            <div class="flex items-center justify-between pt-2">
                <a href="{{ route('finance.index') }}" class="px-4 py-2 rounded-xl border border-slate-200 text-sm text-slate-600 hover:bg-slate-50">
                    Batal
                </a>
                <button
                    type="submit"
                    :disabled="loading"
                    class="px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 disabled:opacity-60 text-white text-sm font-semibold shadow-sm transition cursor-pointer"
                >
                    <span x-show="!loading">✨ Proses dengan Gemini AI</span>
                    <span x-show="loading" x-cloak>⏳ Sedang membaca struk...</span>
                </button>
            </div>
        </form>
    </div>
@endsection
