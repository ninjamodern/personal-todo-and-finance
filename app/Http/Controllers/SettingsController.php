<?php

namespace App\Http\Controllers;

use App\Console\Commands\SendWhatsAppNotifications;
use App\Models\AppSetting;
use App\Models\NotificationLog;
use App\Services\GeminiReceiptService;
use App\Services\GoogleCalendarService;
use App\Services\OneSenderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(GoogleCalendarService $calendar, OneSenderService $wa, GeminiReceiptService $gemini): View
    {
        $googleConnected = $calendar->isConnected();
        $calendars = $googleConnected ? $calendar->listCalendars() : [];

        $settings = [
            'google_client_id' => $calendar->clientId(),
            'google_client_secret' => $calendar->clientSecret(),
            'google_calendar_id' => $calendar->calendarId(),
            'google_redirect_uri' => $calendar->redirectUri(),
            'wa_enabled' => $wa->isEnabled(),
            'onesender_api_url' => $wa->apiUrl() ?? 'https://sender.api-wa.my.id/api/v1/messages',
            'onesender_api_key' => $wa->apiKey(),
            'onesender_recipient_phone' => AppSetting::getValue('onesender_recipient_phone') ?: config('services.onesender.recipient_phone'),
            'wa_morning_time' => AppSetting::getValue('wa_morning_time', '07:00'),
            'wa_habit_evening_time' => AppSetting::getValue('wa_habit_evening_time', '20:00'),
            'wa_finance_evening_time' => AppSetting::getValue('wa_finance_evening_time', '20:00'),
            'gemini_api_key' => $gemini->apiKey(),
            'gemini_model' => $gemini->model(),
            'gemini_fallback_models' => $gemini->fallbackModelsString(),
            'groq_api_key' => $gemini->groqApiKey(),
            'groq_model' => $gemini->groqModel(),
            'gemini_backup_api_key' => $gemini->backupApiKey(),
            'gemini_backup_model' => $gemini->backupModel(),
            'finance_monthly_budget' => (int) AppSetting::getValue('finance_monthly_budget', 0),
            'scheduler_last_run_at' => AppSetting::getValue('scheduler_last_run_at'),
            'ui_theme' => AppSetting::getValue('ui_theme', 'emerald'),
        ];

        $logs = NotificationLog::query()
            ->latest('created_at')
            ->limit(20)
            ->get();

        return view('settings.index', compact('settings', 'googleConnected', 'calendars', 'logs'));
    }

    public function updateWhatsApp(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'onesender_api_url' => ['nullable', 'url', 'max:255'],
            'onesender_api_key' => ['nullable', 'string', 'max:255'],
            'onesender_recipient_phone' => ['nullable', 'string', 'max:30'],
            'wa_morning_time' => ['required', 'date_format:H:i'],
            'wa_habit_evening_time' => ['required', 'date_format:H:i'],
        ]);

        AppSetting::setValue('wa_enabled', $request->boolean('wa_enabled') ? '1' : '0');
        AppSetting::setValue('onesender_api_url', $data['onesender_api_url'] ?? null);
        AppSetting::setValue('onesender_api_key', $data['onesender_api_key'] ?? null);
        AppSetting::setValue('onesender_recipient_phone', $data['onesender_recipient_phone'] ?? null);
        AppSetting::setValue('wa_morning_time', $data['wa_morning_time']);
        AppSetting::setValue('wa_habit_evening_time', $data['wa_habit_evening_time']);

        return back()->with('success', 'Pengaturan WhatsApp OneSender berhasil disimpan.');
    }

    public function testWhatsApp(OneSenderService $wa): RedirectResponse
    {
        $msg = "✅ *Tes Koneksi OneSender Berhasil!*\n\nAplikasi Todo KangmasAzy (".config('app.url').") sudah terhubung dengan WhatsApp kamu.\nWaktu server: ".now()->translatedFormat('d M Y H:i').' WIB';

        $res = $wa->sendText($msg, 'test');

        return $res['ok']
            ? back()->with('success', 'Pesan tes WA berhasil dikirim! Silakan cek WhatsApp kamu.')
            : back()->with('error', 'Gagal mengirim pesan tes WA: '.$res['error']);
    }

    public function sendMorningSummaryNow(OneSenderService $wa): RedirectResponse
    {
        $command = new SendWhatsAppNotifications;
        $res = $command->sendMorningSummary($wa, now());

        return $res['ok']
            ? back()->with('success', 'Ringkasan pagi berhasil dikirim ke WhatsApp.')
            : back()->with('error', 'Gagal mengirim ringkasan pagi: '.$res['error']);
    }

    public function runNotificationsNow(OneSenderService $wa): RedirectResponse
    {
        if (! $wa->isEnabled()) {
            return back()->with('warning', 'Aktifkan dulu centang "Aktifkan pengiriman notifikasi WhatsApp otomatis" lalu klik Simpan.');
        }

        Artisan::call('app:send-wa-notifications');

        return back()->with('success', 'Pengecekan pengingat WA (todo, habit & keuangan) sudah dijalankan! Cek riwayat notifikasi di kanan bawah.');
    }

    public function sendFinanceRecapNow(OneSenderService $wa): RedirectResponse
    {
        $command = new SendWhatsAppNotifications;
        $res = $command->sendEveningFinanceRecap($wa, now());

        return $res['ok']
            ? back()->with('success', 'Rekap keuangan harian berhasil dikirim ke WhatsApp.')
            : back()->with('error', 'Gagal mengirim rekap keuangan: '.$res['error']);
    }

    public function updateFinance(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'gemini_api_key' => ['nullable', 'string', 'max:255'],
            'gemini_model' => ['required', 'string', 'max:100'],
            'gemini_fallback_models' => ['nullable', 'string', 'max:255'],
            'groq_api_key' => ['nullable', 'string', 'max:255'],
            'groq_model' => ['nullable', 'string', 'max:120'],
            'gemini_backup_api_key' => ['nullable', 'string', 'max:255'],
            'gemini_backup_model' => ['nullable', 'string', 'max:100'],
            'finance_monthly_budget' => ['required', 'integer', 'min:0'],
            'wa_finance_evening_time' => ['required', 'date_format:H:i'],
        ]);

        AppSetting::setValue('gemini_api_key', $data['gemini_api_key'] ?? null);
        AppSetting::setValue('gemini_model', trim($data['gemini_model']));
        AppSetting::setValue('gemini_fallback_models', trim((string) ($data['gemini_fallback_models'] ?? '')));
        AppSetting::setValue('groq_api_key', $data['groq_api_key'] ?? null);
        AppSetting::setValue('groq_model', trim((string) ($data['groq_model'] ?? '')) ?: GeminiReceiptService::DEFAULT_GROQ_MODEL);
        AppSetting::setValue('gemini_backup_api_key', $data['gemini_backup_api_key'] ?? null);
        AppSetting::setValue('gemini_backup_model', trim((string) ($data['gemini_backup_model'] ?? '')) ?: null);
        AppSetting::setValue('finance_monthly_budget', (string) $data['finance_monthly_budget']);
        AppSetting::setValue('wa_finance_evening_time', $data['wa_finance_evening_time']);

        return back()->with('success', 'Pengaturan Gemini AI & Keuangan berhasil disimpan.');
    }

    public function updateGoogle(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'google_client_id' => ['nullable', 'string', 'max:255'],
            'google_client_secret' => ['nullable', 'string', 'max:255'],
            'google_calendar_id' => ['nullable', 'string', 'max:255'],
        ]);

        AppSetting::setValue('google_client_id', $data['google_client_id'] ?? null);
        AppSetting::setValue('google_client_secret', $data['google_client_secret'] ?? null);
        AppSetting::setValue('google_calendar_id', $data['google_calendar_id'] ?: 'primary');

        return back()->with('success', 'Pengaturan Google Calendar berhasil disimpan.');
    }

    public function redirectToGoogle(Request $request, GoogleCalendarService $calendar): RedirectResponse
    {
        if (! $calendar->isConfigured()) {
            return redirect()->route('settings.index')
                ->with('error', 'Isi Google Client ID & Client Secret terlebih dahulu.');
        }

        $state = Str::random(32);
        $request->session()->put('google_oauth_state', $state);

        return redirect()->away($calendar->getAuthUrl($state));
    }

    public function handleGoogleCallback(Request $request, GoogleCalendarService $calendar): RedirectResponse
    {
        if ($request->has('error')) {
            return redirect()->route('settings.index')
                ->with('error', 'Otorisasi Google dibatalkan: '.$request->string('error'));
        }

        $expectedState = $request->session()->pull('google_oauth_state');
        if (! $expectedState || $expectedState !== $request->string('state')->toString()) {
            return redirect()->route('settings.index')
                ->with('error', 'State OAuth tidak valid. Silakan coba hubungkan ulang.');
        }

        $code = $request->string('code')->toString();
        $result = $calendar->exchangeCode($code);

        return $result['ok']
            ? redirect()->route('settings.index')->with('success', 'Google Calendar berhasil terhubung!')
            : redirect()->route('settings.index')->with('error', 'Gagal menukar token Google: '.$result['error']);
    }

    public function disconnectGoogle(GoogleCalendarService $calendar): RedirectResponse
    {
        $calendar->disconnect();

        return back()->with('success', 'Koneksi Google Calendar diputuskan.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Password saat ini tidak sesuai.']);
        }

        $user->update(['password' => $data['password']]);

        return back()->with('success', 'Password akun berhasil diperbarui.');
    }

    public function updateTheme(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ui_theme' => ['required', 'in:emerald,indigo'],
        ]);

        AppSetting::setValue('ui_theme', $data['ui_theme']);

        return back()->with('success', 'Tema tampilan berhasil diubah.');
    }
}
