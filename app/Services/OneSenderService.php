<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\NotificationLog;
use Illuminate\Support\Facades\Http;

class OneSenderService
{
    public function apiUrl(): ?string
    {
        return AppSetting::getValue('onesender_api_url') ?: config('services.onesender.api_url');
    }

    public function apiKey(): ?string
    {
        return AppSetting::getValue('onesender_api_key') ?: config('services.onesender.api_key');
    }

    public function recipientPhone(): ?string
    {
        $raw = AppSetting::getValue('onesender_recipient_phone') ?: config('services.onesender.recipient_phone');

        return $raw ? $this->normalizePhone($raw) : null;
    }

    public function isEnabled(): bool
    {
        return AppSetting::getBool('wa_enabled', false);
    }

    public function isConfigured(): bool
    {
        return ! empty($this->apiUrl()) && ! empty($this->apiKey()) && ! empty($this->recipientPhone());
    }

    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return $digits;
    }

    public function sendText(string $message, string $type = 'general', ?string $recipient = null): array
    {
        $to = $recipient ? $this->normalizePhone($recipient) : $this->recipientPhone();
        $apiUrl = $this->apiUrl();
        $apiKey = $this->apiKey();

        if (empty($apiUrl) || empty($apiKey) || empty($to)) {
            $err = 'Konfigurasi OneSender (API URL, API Key, atau Nomor WA) belum lengkap.';
            NotificationLog::query()->create([
                'type' => $type,
                'recipient' => (string) $to,
                'message' => $message,
                'status' => 'failed',
                'response_body' => $err,
                'created_at' => now(),
            ]);

            return ['ok' => false, 'error' => $err];
        }

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->asJson()
                ->timeout(20)
                ->post($apiUrl, [
                    'recipient_type' => 'individual',
                    'to' => $to,
                    'type' => 'text',
                    'text' => [
                        'body' => $message,
                    ],
                ]);

            $ok = $response->successful();
            NotificationLog::query()->create([
                'type' => $type,
                'recipient' => $to,
                'message' => $message,
                'status' => $ok ? 'sent' : 'failed',
                'response_body' => mb_substr($response->body(), 0, 1000),
                'created_at' => now(),
            ]);

            if (! $ok) {
                return ['ok' => false, 'error' => 'HTTP '.$response->status().': '.$response->body()];
            }

            return ['ok' => true, 'response' => $response->json()];
        } catch (\Throwable $e) {
            NotificationLog::query()->create([
                'type' => $type,
                'recipient' => $to,
                'message' => $message,
                'status' => 'failed',
                'response_body' => mb_substr($e->getMessage(), 0, 1000),
                'created_at' => now(),
            ]);

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }
}
