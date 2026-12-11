<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Todo;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

class GoogleCalendarService
{
    private const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const CALENDAR_API = 'https://www.googleapis.com/calendar/v3';

    public function clientId(): ?string
    {
        return AppSetting::getValue('google_client_id') ?: config('services.google.client_id');
    }

    public function clientSecret(): ?string
    {
        return AppSetting::getValue('google_client_secret') ?: config('services.google.client_secret');
    }

    public function redirectUri(): string
    {
        return config('services.google.redirect') ?: route('google.callback');
    }

    public function calendarId(): string
    {
        return (string) AppSetting::getValue('google_calendar_id', 'primary');
    }

    public function isConfigured(): bool
    {
        return ! empty($this->clientId()) && ! empty($this->clientSecret());
    }

    public function isConnected(): bool
    {
        return $this->isConfigured() && ! empty(AppSetting::getValue('google_refresh_token'));
    }

    public function getAuthUrl(string $state): string
    {
        $query = http_build_query([
            'client_id' => $this->clientId(),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'https://www.googleapis.com/auth/calendar.events https://www.googleapis.com/auth/calendar.readonly',
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state,
        ]);

        return self::AUTH_URL.'?'.$query;
    }

    public function exchangeCode(string $code): array
    {
        $response = Http::asForm()->timeout(20)->post(self::TOKEN_URL, [
            'client_id' => $this->clientId(),
            'client_secret' => $this->clientSecret(),
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => $this->redirectUri(),
        ]);

        if (! $response->successful()) {
            return ['ok' => false, 'error' => $response->body()];
        }

        $data = $response->json();

        AppSetting::setValue('google_access_token', $data['access_token'] ?? null);
        if (! empty($data['refresh_token'])) {
            AppSetting::setValue('google_refresh_token', $data['refresh_token']);
        }
        $expiresIn = (int) ($data['expires_in'] ?? 3500);
        AppSetting::setValue('google_token_expires_at', now()->addSeconds(max(60, $expiresIn - 120))->toIso8601String());

        return ['ok' => true];
    }

    public function getValidAccessToken(): ?string
    {
        $accessToken = AppSetting::getValue('google_access_token');
        $expiresAt = AppSetting::getValue('google_token_expires_at');

        if ($accessToken && $expiresAt && Carbon::parse($expiresAt)->isFuture()) {
            return $accessToken;
        }

        $refreshToken = AppSetting::getValue('google_refresh_token');
        if (! $refreshToken || ! $this->isConfigured()) {
            return null;
        }

        $response = Http::asForm()->timeout(20)->post(self::TOKEN_URL, [
            'client_id' => $this->clientId(),
            'client_secret' => $this->clientSecret(),
            'refresh_token' => $refreshToken,
            'grant_type' => 'refresh_token',
        ]);

        if (! $response->successful()) {
            return null;
        }

        $data = $response->json();
        $newToken = $data['access_token'] ?? null;
        if (! $newToken) {
            return null;
        }

        AppSetting::setValue('google_access_token', $newToken);
        $expiresIn = (int) ($data['expires_in'] ?? 3500);
        AppSetting::setValue('google_token_expires_at', now()->addSeconds(max(60, $expiresIn - 120))->toIso8601String());

        return $newToken;
    }

    public function listCalendars(): array
    {
        $token = $this->getValidAccessToken();
        if (! $token) {
            return [];
        }

        $response = Http::withToken($token)
            ->timeout(15)
            ->get(self::CALENDAR_API.'/users/me/calendarList');

        if (! $response->successful()) {
            return [];
        }

        return collect($response->json('items', []))
            ->map(fn (array $item) => [
                'id' => $item['id'] ?? 'primary',
                'summary' => $item['summary'] ?? ($item['id'] ?? 'Primary'),
                'primary' => (bool) ($item['primary'] ?? false),
            ])
            ->values()
            ->all();
    }

    public function syncTodo(Todo $todo): array
    {
        if (! $todo->due_at) {
            return ['ok' => false, 'error' => 'Todo tidak memiliki deadline.'];
        }

        $token = $this->getValidAccessToken();
        if (! $token) {
            $todo->update(['sync_error' => 'Token Google Calendar tidak valid / belum terhubung.']);

            return ['ok' => false, 'error' => 'Token Google Calendar tidak valid / belum terhubung.'];
        }

        $tz = config('app.timezone', 'Asia/Jakarta');
        $start = $todo->due_at->copy()->timezone($tz);
        $end = $start->copy()->addHour();

        $descriptionLines = [];
        if ($todo->category) {
            $descriptionLines[] = 'Kategori: '.$todo->category->name;
        }
        $descriptionLines[] = 'Prioritas: '.$todo->priorityLabel();
        $descriptionLines[] = 'Status: '.($todo->is_completed ? 'Selesai' : 'Aktif');
        if ($todo->description) {
            $descriptionLines[] = '';
            $descriptionLines[] = $todo->description;
        }

        $payload = [
            'summary' => $todo->calendarTitle(),
            'description' => implode("\n", $descriptionLines),
            'start' => [
                'dateTime' => $start->toRfc3339String(),
                'timeZone' => $tz,
            ],
            'end' => [
                'dateTime' => $end->toRfc3339String(),
                'timeZone' => $tz,
            ],
        ];

        $calendarId = urlencode($this->calendarId());

        if ($todo->google_event_id) {
            $eventId = urlencode($todo->google_event_id);
            $response = Http::withToken($token)
                ->timeout(20)
                ->patch(self::CALENDAR_API."/calendars/{$calendarId}/events/{$eventId}", $payload);

            // If event was deleted manually in Google Calendar (404/410), recreate it
            if (in_array($response->status(), [404, 410], true)) {
                $response = Http::withToken($token)
                    ->timeout(20)
                    ->post(self::CALENDAR_API."/calendars/{$calendarId}/events", $payload);
            }
        } else {
            $response = Http::withToken($token)
                ->timeout(20)
                ->post(self::CALENDAR_API."/calendars/{$calendarId}/events", $payload);
        }

        if (! $response->successful()) {
            $error = $response->json('error.message') ?? $response->body();
            $todo->update(['sync_error' => mb_substr((string) $error, 0, 500)]);

            return ['ok' => false, 'error' => (string) $error];
        }

        $eventId = $response->json('id');
        $todo->update([
            'google_event_id' => $eventId ?: $todo->google_event_id,
            'synced_at' => now(),
            'sync_error' => null,
        ]);

        return ['ok' => true, 'event_id' => $eventId];
    }

    public function deleteTodoEvent(Todo $todo): bool
    {
        if (! $todo->google_event_id) {
            return true;
        }

        $token = $this->getValidAccessToken();
        if (! $token) {
            return false;
        }

        $calendarId = urlencode($this->calendarId());
        $eventId = urlencode($todo->google_event_id);

        $response = Http::withToken($token)
            ->timeout(15)
            ->delete(self::CALENDAR_API."/calendars/{$calendarId}/events/{$eventId}");

        if ($response->successful() || in_array($response->status(), [404, 410], true)) {
            $todo->update([
                'google_event_id' => null,
                'synced_at' => null,
                'sync_error' => null,
            ]);

            return true;
        }

        return false;
    }

    public function disconnect(): void
    {
        AppSetting::setValue('google_access_token', null);
        AppSetting::setValue('google_refresh_token', null);
        AppSetting::setValue('google_token_expires_at', null);
    }
}
