<?php

namespace App\Services;

use App\Models\AppSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GeminiReceiptService
{
    public const DEFAULT_MODEL = 'gemini-3.8-flash';
    public const DEFAULT_FALLBACK_MODELS = 'gemini-3.5-flash, gemini-3.5-flash-lite';
    public const DEFAULT_GROQ_MODEL = 'meta-llama/llama-4-scout-17b-16e-instruct';

    public function apiKey(): ?string
    {
        return AppSetting::getValue('gemini_api_key') ?: config('services.gemini.api_key');
    }

    public function groqApiKey(): ?string
    {
        return AppSetting::getValue('groq_api_key');
    }

    public function groqModel(): string
    {
        return (string) (AppSetting::getValue('groq_model') ?: self::DEFAULT_GROQ_MODEL);
    }

    public function backupApiKey(): ?string
    {
        return AppSetting::getValue('gemini_backup_api_key');
    }

    public function model(): string
    {
        return (string) (AppSetting::getValue('gemini_model') ?: config('services.gemini.model', self::DEFAULT_MODEL));
    }

    public function fallbackModelsString(): string
    {
        return (string) AppSetting::getValue('gemini_fallback_models', self::DEFAULT_FALLBACK_MODELS);
    }

    /**
     * @return array<int, string>
     */
    public function fallbackModels(): array
    {
        $raw = $this->fallbackModelsString();

        return array_values(array_unique(array_filter(
            array_map('trim', explode(',', $raw)),
            fn (string $m) => $m !== ''
        )));
    }

    public function backupModel(): ?string
    {
        $val = trim((string) AppSetting::getValue('gemini_backup_model', ''));

        return $val !== '' ? $val : null;
    }

    public function isConfigured(): bool
    {
        return ! empty($this->apiKey()) || ! empty($this->groqApiKey()) || ! empty($this->backupApiKey());
    }

    /**
     * Compress and store receipt image on public disk (receipts/YYYY/MM/uuid.jpg).
     */
    public function storeCompressedReceipt(UploadedFile $file): string
    {
        $folder = 'receipts/'.now()->format('Y/m');
        $filename = Str::uuid()->toString().'.jpg';
        $relativePath = "{$folder}/{$filename}";

        $rawBytes = @file_get_contents($file->getRealPath());
        if ($rawBytes !== false && function_exists('imagecreatefromstring')) {
            $img = @imagecreatefromstring($rawBytes);
            if ($img !== false) {
                $width = imagesx($img);
                if ($width > 900) {
                    $scaled = @imagescale($img, 900);
                    if ($scaled !== false) {
                        imagedestroy($img);
                        $img = $scaled;
                    }
                }

                ob_start();
                imagejpeg($img, null, 70);
                $compressed = ob_get_clean();
                imagedestroy($img);

                if (is_string($compressed) && $compressed !== '') {
                    Storage::disk('public')->put($relativePath, $compressed);

                    return $relativePath;
                }
            }
        }

        // Fallback: store original file without relying on finfo
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $fallbackPath = "{$folder}/".Str::uuid()->toString().".{$ext}";
        $bytes = @file_get_contents($file->getRealPath());
        if (is_string($bytes)) {
            Storage::disk('public')->put($fallbackPath, $bytes);
        } else {
            Storage::disk('public')->putFileAs($folder, $file, basename($fallbackPath));
        }

        return $fallbackPath;
    }

    /**
     * Send stored receipt image to Gemini Vision API and return structured receipt data.
     *
     * @param  array<int, string>  $categoryNames
     */
    public function scanReceipt(string $relativePath, array $categoryNames = []): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'error' => 'Gemini API Key belum diisi. Silakan isi di menu Pengaturan.'];
        }

        if (! Storage::disk('public')->exists($relativePath)) {
            return ['ok' => false, 'error' => 'File foto struk tidak ditemukan.'];
        }

        $bytes = Storage::disk('public')->get($relativePath);
        $mimeType = $this->detectMimeType($bytes, $relativePath);
        $base64 = base64_encode($bytes);

        $categoriesText = ! empty($categoryNames)
            ? implode(', ', $categoryNames)
            : 'Makan & Minum, Transportasi & Parkir, Belanja Harian, Tagihan & Utilitas, Kesehatan, Hiburan & Lainnya';

        $todayStr = now()->format('Y-m-d H:i');

        $prompt = <<<PROMPT
Anda adalah asisten ekstraksi struk belanja Indonesia yang sangat akurat.
Baca foto struk ini dan kembalikan HANYA JSON valid dengan struktur persis berikut:
{
  "merchant": "Nama toko/warung/merchant",
  "transaction_date": "YYYY-MM-DD HH:MM",
  "total_amount": 0,
  "suggested_category": "Pilih salah satu kategori paling cocok dari daftar: {$categoriesText}",
  "notes": "Catatan singkat opsional (misal metode bayar atau diskon jika ada)",
  "items": [
    {
      "name": "Nama item/produk",
      "qty": 1,
      "unit_price": 0,
      "subtotal": 0
    }
  ]
}

Aturan penting:
- Semua nominal (total_amount, unit_price, subtotal) harus berupa bilangan bulat Rupiah (tanpa titik, koma, atau Rp).
- Jika tanggal/jam tidak terbaca jelas di struk, gunakan "{$todayStr}".
- Pastikan seluruh item belanja beserta jumlah (qty), harga satuan (unit_price), dan subtotal terekstrak selengkap mungkin.
- Jika hanya ada 1 baris/total tanpa rincian item, buat 1 item dengan nama sesuai deskripsi struk.
PROMPT;

        $payload = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt],
                        [
                            'inline_data' => [
                                'mime_type' => $mimeType,
                                'data' => $base64,
                            ],
                        ],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.1,
                'responseMimeType' => 'application/json',
            ],
        ];

        $candidates = $this->buildAttemptPlan();
        $lastError = 'Gagal menghubungi layanan AI.';

        foreach ($candidates as $candidate) {
            try {
                if ($candidate['provider'] === 'groq') {
                    $response = Http::withToken($candidate['api_key'])
                        ->acceptJson()
                        ->asJson()
                        ->connectTimeout(12)
                        ->timeout(45)
                        ->post('https://api.groq.com/openai/v1/chat/completions', [
                            'model' => $candidate['model'],
                            'temperature' => 0.1,
                            'response_format' => ['type' => 'json_object'],
                            'messages' => [
                                [
                                    'role' => 'user',
                                    'content' => [
                                        ['type' => 'text', 'text' => $prompt],
                                        [
                                            'type' => 'image_url',
                                            'image_url' => [
                                                'url' => "data:{$mimeType};base64,{$base64}",
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ]);
                } else {
                    $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$candidate['model']}:generateContent";
                    $response = Http::withHeaders(['x-goog-api-key' => $candidate['api_key']])
                        ->acceptJson()
                        ->asJson()
                        ->connectTimeout(12)
                        ->timeout(45)
                        ->post($endpoint, $payload);
                }

                if ($response->successful()) {
                    $rawText = $candidate['provider'] === 'groq'
                        ? (string) data_get($response->json(), 'choices.0.message.content', '')
                        : (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');

                    $parsed = $this->parseReceiptJsonText($rawText, $todayStr);
                    if ($parsed['ok']) {
                        $parsed['model_used'] = $candidate['model'];
                        $parsed['source_used'] = $candidate['source'];

                        return $parsed;
                    }

                    $lastError = $parsed['error'];

                    continue;
                }

                $status = $response->status();
                $apiMsg = (string) ($response->json('error.message') ?? '');

                if (in_array($status, [404, 429, 500, 502, 503, 504], true)) {
                    $lastError = $status === 503
                        ? 'Semua jalur AI (Gemini Free, Groq, Gemini Pro) sedang sibuk (high demand). Silakan klik "Baca Ulang dengan Gemini AI" beberapa saat lagi.'
                        : ($status === 429
                            ? 'Batas permintaan AI sedang penuh (429). Coba klik "Baca Ulang dengan Gemini AI" beberapa detik lagi.'
                            : "{$candidate['source']} ({$candidate['model']}) gagal (HTTP {$status}).");

                    continue;
                }

                if (in_array($status, [401, 403], true)) {
                    $lastError = "API Key ({$candidate['source']}) ditolak (HTTP {$status}): ".mb_substr($apiMsg, 0, 180);

                    continue;
                }

                $lastError = "{$candidate['source']} error ({$status}): ".mb_substr($apiMsg ?: $response->body(), 0, 220);
            } catch (\Throwable $e) {
                $msg = $e->getMessage();
                $isTimeout = str_contains(strtolower($msg), 'timed out') || str_contains(strtolower($msg), 'curl error 28');
                $lastError = $isTimeout
                    ? 'Koneksi ke layanan AI timeout. Foto struk sudah aman tersimpan — klik "Baca Ulang dengan Gemini AI" tanpa perlu foto ulang.'
                    : 'Koneksi ke layanan AI terputus. Klik "Baca Ulang dengan Gemini AI" tanpa perlu foto ulang.';

                continue;
            }
        }

        return ['ok' => false, 'error' => $lastError];
    }

    /**
     * Build ordered 3-tier failover plan:
     * 1. Gemini Free Tier (primary model + fallback models)
     * 2. Groq Vision API (if configured)
     * 3. Gemini Pro / 2nd Account (backup model + primary/fallback models)
     *
     * @return array<int, array{provider: 'gemini'|'groq', api_key: string, model: string, source: string}>
     */
    private function buildAttemptPlan(): array
    {
        $primaryModels = array_values(array_unique(array_merge(
            [$this->model()],
            $this->fallbackModels()
        )));

        $plan = [];

        // Tier 1: Gemini Free Tier
        $primaryKey = $this->apiKey();
        if (! empty($primaryKey)) {
            foreach ($primaryModels as $m) {
                $plan[] = [
                    'provider' => 'gemini',
                    'api_key' => $primaryKey,
                    'model' => $m,
                    'source' => 'Gemini Free',
                ];
            }
        }

        // Tier 2: Groq Vision
        $groqKey = $this->groqApiKey();
        if (! empty($groqKey)) {
            $plan[] = [
                'provider' => 'groq',
                'api_key' => $groqKey,
                'model' => $this->groqModel(),
                'source' => 'Groq',
            ];
        }

        // Tier 3: Gemini Pro / 2nd Account
        $backupKey = $this->backupApiKey();
        if (! empty($backupKey)) {
            $backupModels = $primaryModels;
            if ($this->backupModel()) {
                array_unshift($backupModels, $this->backupModel());
                $backupModels = array_values(array_unique($backupModels));
            }

            foreach ($backupModels as $m) {
                $plan[] = [
                    'provider' => 'gemini',
                    'api_key' => $backupKey,
                    'model' => $m,
                    'source' => 'Gemini Pro',
                ];
            }
        }

        return $plan;
    }

    private function parseReceiptJsonText(string $text, string $todayStr): array
    {
        $cleaned = trim($text);
        if (str_starts_with($cleaned, '```')) {
            $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/', '', $cleaned) ?? $cleaned;
            $cleaned = trim($cleaned);
        }

        $parsed = json_decode($cleaned, true);
        if (! is_array($parsed)) {
            return ['ok' => false, 'error' => 'Gagal membaca format JSON dari Gemini AI. Silakan klik "Baca Ulang dengan Gemini AI".'];
        }

        $items = [];
        foreach (($parsed['items'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $qty = max(0.01, (float) ($row['qty'] ?? 1));
            $unitPrice = max(0, (int) round((float) ($row['unit_price'] ?? 0)));
            $subtotal = max(0, (int) round((float) ($row['subtotal'] ?? ($qty * $unitPrice))));
            if ($unitPrice === 0 && $subtotal > 0 && $qty > 0) {
                $unitPrice = (int) round($subtotal / $qty);
            }
            $items[] = [
                'name' => $name,
                'qty' => $qty,
                'unit_price' => $unitPrice,
                'subtotal' => $subtotal,
            ];
        }

        $totalAmount = max(0, (int) round((float) ($parsed['total_amount'] ?? 0)));
        if ($totalAmount === 0 && ! empty($items)) {
            $totalAmount = array_sum(array_column($items, 'subtotal'));
        }

        return [
            'ok' => true,
            'raw' => $cleaned,
            'data' => [
                'merchant' => trim((string) ($parsed['merchant'] ?? '')) ?: 'Transaksi Struk',
                'transaction_date' => trim((string) ($parsed['transaction_date'] ?? '')) ?: $todayStr,
                'total_amount' => $totalAmount,
                'suggested_category' => trim((string) ($parsed['suggested_category'] ?? '')),
                'notes' => trim((string) ($parsed['notes'] ?? '')),
                'items' => $items,
            ],
        ];
    }

    private function detectMimeType(string $bytes, string $relativePath): string
    {
        if (function_exists('getimagesizefromstring')) {
            $info = @getimagesizefromstring($bytes);
            if (is_array($info) && ! empty($info['mime'])) {
                return (string) $info['mime'];
            }
        }

        return match (strtolower(pathinfo($relativePath, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            default => 'image/jpeg',
        };
    }
}
