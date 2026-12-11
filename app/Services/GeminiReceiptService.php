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

    public function apiKey(): ?string
    {
        return AppSetting::getValue('gemini_api_key') ?: config('services.gemini.api_key');
    }

    public function model(): string
    {
        return (string) (AppSetting::getValue('gemini_model') ?: config('services.gemini.model', self::DEFAULT_MODEL));
    }

    public function isConfigured(): bool
    {
        return ! empty($this->apiKey());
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
                if ($width > 1200) {
                    $scaled = @imagescale($img, 1200);
                    if ($scaled !== false) {
                        imagedestroy($img);
                        $img = $scaled;
                    }
                }

                ob_start();
                imagejpeg($img, null, 75);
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
        $apiKey = $this->apiKey();
        if (empty($apiKey)) {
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

        $model = $this->model();
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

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

        $maxAttempts = 2;
        $lastError = 'Gagal menghubungi Gemini AI.';

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                $response = Http::withHeaders(['x-goog-api-key' => $apiKey])
                    ->acceptJson()
                    ->asJson()
                    ->connectTimeout(15)
                    ->timeout(60)
                    ->post($endpoint, $payload);

                if ($response->successful()) {
                    return $this->parseGeminiResponse($response->json(), $todayStr);
                }

                $status = $response->status();
                $apiMsg = (string) ($response->json('error.message') ?? '');

                if (in_array($status, [429, 500, 502, 503, 504], true)) {
                    $lastError = $status === 503
                        ? 'Server Gemini AI sedang sibuk (high demand). Silakan klik "Baca Ulang dengan Gemini AI" di bawah beberapa saat lagi.'
                        : ($status === 429
                            ? 'Batas permintaan Gemini AI sedang penuh (429). Coba klik "Baca Ulang dengan Gemini AI" beberapa detik lagi.'
                            : "Server Gemini AI sedang gangguan sementara (HTTP {$status}). Silakan klik \"Baca Ulang dengan Gemini AI\" di bawah.");

                    if ($attempt < $maxAttempts) {
                        sleep(2);

                        continue;
                    }

                    return ['ok' => false, 'error' => $lastError];
                }

                return [
                    'ok' => false,
                    'error' => "Gemini API error ({$status}): ".mb_substr($apiMsg ?: $response->body(), 0, 220),
                ];
            } catch (\Throwable $e) {
                $msg = $e->getMessage();
                $isTimeout = str_contains(strtolower($msg), 'timed out') || str_contains(strtolower($msg), 'curl error 28');
                $lastError = $isTimeout
                    ? 'Koneksi ke Gemini AI timeout (server lambat merespons). Foto struk sudah aman tersimpan — klik "Baca Ulang dengan Gemini AI" di bawah tanpa perlu foto ulang.'
                    : 'Koneksi ke Gemini AI terputus. Klik "Baca Ulang dengan Gemini AI" di bawah tanpa perlu foto ulang.';

                if ($attempt < $maxAttempts) {
                    sleep(2);

                    continue;
                }

                return ['ok' => false, 'error' => $lastError];
            }
        }

        return ['ok' => false, 'error' => $lastError];
    }

    private function parseGeminiResponse(?array $json, string $todayStr): array
    {
        $text = (string) data_get($json, 'candidates.0.content.parts.0.text', '');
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
