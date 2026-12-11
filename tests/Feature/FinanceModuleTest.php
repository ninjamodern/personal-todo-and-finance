<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Category;
use App\Models\NotificationLog;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FinanceModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_multi_wallet_balances_follow_expense_income_and_transfer(): void
    {
        $user = User::factory()->create();
        $catExpense = Category::query()->expense()->first()
            ?? Category::query()->create(['name' => 'Transportasi', 'type' => 'expense', 'color' => '#0ea5e9']);
        $catIncome = Category::query()->income()->first()
            ?? Category::query()->create(['name' => 'Gaji', 'type' => 'income', 'color' => '#059669']);

        $cash = Wallet::query()->create([
            'user_id' => $user->id,
            'name' => 'Cash Dompet',
            'type' => 'cash',
            'initial_balance' => 200000,
            'color' => '#059669',
        ]);

        $bca = Wallet::query()->create([
            'user_id' => $user->id,
            'name' => 'BCA',
            'type' => 'bank',
            'initial_balance' => 5000000,
            'color' => '#0284c7',
        ]);

        // 1. Bayar parkir Rp 5.000 pakai Cash
        $this->actingAs($user)->post(route('finance.store'), [
            'type' => 'expense',
            'wallet_id' => $cash->id,
            'category_id' => $catExpense->id,
            'merchant' => 'Parkir Minimarket',
            'transaction_date' => now()->format('Y-m-d\TH:i'),
            'total_amount' => 5000,
            'items' => [
                ['name' => 'Parkir Motor', 'qty' => 1, 'unit_price' => 5000, 'subtotal' => 5000],
            ],
        ])->assertRedirect(route('finance.index'));

        $this->assertEquals(195000.0, $cash->currentBalance());
        $this->assertEquals(5000000.0, $bca->currentBalance());

        // 2. Belanja Rp 150.000 pakai BCA
        $this->actingAs($user)->post(route('finance.store'), [
            'type' => 'expense',
            'wallet_id' => $bca->id,
            'category_id' => $catExpense->id,
            'merchant' => 'Supermarket',
            'transaction_date' => now()->format('Y-m-d\TH:i'),
            'total_amount' => 150000,
        ])->assertRedirect(route('finance.index'));

        $this->assertEquals(195000.0, $cash->currentBalance());
        $this->assertEquals(4850000.0, $bca->currentBalance());

        // 3. Pemasukan Rp 1.000.000 masuk BCA
        $this->actingAs($user)->post(route('finance.store'), [
            'type' => 'income',
            'wallet_id' => $bca->id,
            'category_id' => $catIncome->id,
            'merchant' => 'Honor Proyek',
            'transaction_date' => now()->format('Y-m-d\TH:i'),
            'total_amount' => 1000000,
        ])->assertRedirect(route('finance.index'));

        $this->assertEquals(5850000.0, $bca->currentBalance());

        // 4. Tarik tunai / Transfer BCA -> Cash Rp 300.000
        $this->actingAs($user)->post(route('finance.store'), [
            'type' => 'transfer',
            'wallet_id' => $bca->id,
            'destination_wallet_id' => $cash->id,
            'merchant' => 'Tarik Tunai ATM',
            'transaction_date' => now()->format('Y-m-d\TH:i'),
            'total_amount' => 300000,
        ])->assertRedirect(route('finance.index'));

        $this->assertEquals(5550000.0, $bca->currentBalance());
        $this->assertEquals(495000.0, $cash->currentBalance());
    }

    public function test_wallet_accepts_indonesian_decimal_comma_initial_balance(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('wallets.store'), [
            'name' => 'BCA Utama',
            'account_number' => '1234567890',
            'type' => 'bank',
            'initial_balance' => '85661585,51',
            'color' => '#00529C',
        ])->assertRedirect();

        $wallet = Wallet::query()->where('name', 'BCA Utama')->first();
        $this->assertNotNull($wallet);
        $this->assertEquals(85661585.51, $wallet->initial_balance);
        $this->assertEquals(85661585.51, $wallet->currentBalance());
        $this->assertSame('Rp 85.661.585,51', \App\Support\Money::format($wallet->currentBalance()));
    }

    public function test_gemini_38_flash_scans_receipt_with_items_and_saves_compressed_photo(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $wallet = Wallet::query()->create([
            'user_id' => $user->id,
            'name' => 'Cash',
            'type' => 'cash',
            'initial_balance' => 100000,
            'color' => '#059669',
        ]);

        AppSetting::setValue('gemini_api_key', 'test-gemini-key');
        AppSetting::setValue('gemini_model', 'gemini-3.8-flash');

        $fakeGeminiJson = json_encode([
            'merchant' => 'Indomaret Sudirman',
            'transaction_date' => '2026-12-11 08:15',
            'total_amount' => 27000,
            'suggested_category' => 'Belanja Harian',
            'notes' => 'Bayar tunai',
            'items' => [
                ['name' => 'Aqua 600ml', 'qty' => 2, 'unit_price' => 4500, 'subtotal' => 9000],
                ['name' => 'Roti Tawar', 'qty' => 1, 'unit_price' => 18000, 'subtotal' => 18000],
            ],
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.8-flash:generateContent*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => $fakeGeminiJson],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $image = UploadedFile::fake()->image('struk.jpg', 800, 1200);

        $response = $this->actingAs($user)->post(route('finance.scan.process'), [
            'receipt' => $image,
            'wallet_id' => $wallet->id,
        ]);

        $response->assertRedirect(route('finance.create', ['type' => 'expense']));

        $scanned = session('scanned_receipt');
        $this->assertNotNull($scanned);
        $this->assertSame('Indomaret Sudirman', $scanned['merchant']);
        $this->assertSame(27000, $scanned['total_amount']);
        $this->assertCount(2, $scanned['items']);
        $this->assertTrue(Storage::disk('public')->exists($scanned['receipt_path']));
    }

    public function test_pdf_reports_generate_for_all_category_and_wallet_scopes(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::query()->create([
            'user_id' => $user->id,
            'name' => 'BCA',
            'type' => 'bank',
            'initial_balance' => 1000000,
            'color' => '#0284c7',
        ]);
        $category = Category::query()->expense()->first()
            ?? Category::query()->create(['name' => 'Makan & Minum', 'type' => 'expense', 'color' => '#f59e0b']);

        $trx = Transaction::query()->create([
            'user_id' => $user->id,
            'wallet_id' => $wallet->id,
            'category_id' => $category->id,
            'type' => 'expense',
            'merchant' => 'Warung Kopi',
            'transaction_date' => now(),
            'total_amount' => 35000,
        ]);
        $trx->items()->create(['name' => 'Kopi Susu', 'qty' => 1, 'unit_price' => 35000, 'subtotal' => 35000]);

        $month = now()->format('Y-m');

        foreach (['all', 'category', 'wallet'] as $scope) {
            $res = $this->actingAs($user)->get(route('finance.report.pdf', [
                'month' => $month,
                'scope' => $scope,
                'category_id' => $category->id,
                'wallet_id' => $wallet->id,
            ]));

            $res->assertStatus(200);
            $this->assertStringContainsString('application/pdf', (string) $res->headers->get('content-type'));
        }
    }

    public function test_evening_finance_wa_recap_and_unified_dashboard_views(): void
    {
        $user = User::factory()->create();
        Wallet::query()->create([
            'user_id' => $user->id,
            'name' => 'Cash',
            'type' => 'cash',
            'initial_balance' => 500000,
            'color' => '#059669',
        ]);

        // Unified dashboard modes
        foreach (['all', 'todo', 'habit', 'finance'] as $mode) {
            $this->actingAs($user)->get(route('dashboard', ['view' => $mode]))->assertStatus(200);
        }

        // WA evening finance recap at 20:00 WIB
        AppSetting::setValue('wa_enabled', '1');
        AppSetting::setValue('onesender_api_url', 'https://sender.example.test/api/v1/messages');
        AppSetting::setValue('onesender_api_key', 'secret-key');
        AppSetting::setValue('onesender_recipient_phone', '081234567890');
        AppSetting::setValue('finance_monthly_budget', '3000000');
        AppSetting::setValue('wa_finance_evening_time', '20:00');
        AppSetting::setValue('wa_last_morning_summary_date', '2026-12-11');
        AppSetting::setValue('wa_last_habit_evening_date', '2026-12-11');

        Http::fake([
            'https://sender.example.test/api/v1/messages' => Http::response(['status' => 'ok'], 200),
        ]);

        Carbon::setTestNow(Carbon::create(2026, 12, 11, 20, 0, 0, 'Asia/Jakarta'));
        $this->artisan('app:send-wa-notifications')->assertExitCode(0);
        $this->artisan('app:send-wa-notifications')->assertExitCode(0);

        $this->assertSame(1, NotificationLog::query()->where('type', 'finance_evening')->count());

        Carbon::setTestNow();
    }

    public function test_excluded_category_deducts_wallet_but_not_monthly_budget(): void
    {
        $user = User::factory()->create();
        $wallet = Wallet::query()->create([
            'user_id' => $user->id,
            'name' => 'BCA',
            'type' => 'bank',
            'initial_balance' => 10000000,
            'color' => '#00529C',
        ]);

        AppSetting::setValue('finance_monthly_budget', '2000000');

        $this->actingAs($user)->post(route('categories.store'), [
            'name' => 'Eksternal / Talangan',
            'type' => 'expense',
            'color' => '#64748b',
            'exclude_from_budget' => '1',
        ])->assertRedirect();

        $externalCat = Category::query()->where('name', 'Eksternal / Talangan')->first();
        $this->assertNotNull($externalCat);
        $this->assertTrue($externalCat->exclude_from_budget);

        $normalCat = Category::query()->expense()->where('exclude_from_budget', false)->first();

        // Normal expense Rp 500.000 (25% of 2jt budget)
        $this->actingAs($user)->post(route('finance.store'), [
            'type' => 'expense',
            'wallet_id' => $wallet->id,
            'category_id' => $normalCat->id,
            'merchant' => 'Makan Siang',
            'transaction_date' => now()->format('Y-m-d\TH:i'),
            'total_amount' => 500000,
        ])->assertRedirect(route('finance.index'));

        // External expense Rp 3.000.000 (excluded from budget!)
        $this->actingAs($user)->post(route('finance.store'), [
            'type' => 'expense',
            'wallet_id' => $wallet->id,
            'category_id' => $externalCat->id,
            'merchant' => 'Talangan Proyek',
            'transaction_date' => now()->format('Y-m-d\TH:i'),
            'total_amount' => 3000000,
        ])->assertRedirect(route('finance.index'));

        // Wallet balance deducts BOTH (10jt - 3.5jt = 6.5jt)
        $this->assertEquals(6500000.0, $wallet->currentBalance());

        // Finance page shows 25% budget used & Sisa Rp 1.500.000 (not 100%!)
        $this->actingAs($user)->get(route('finance.index'))
            ->assertStatus(200)
            ->assertSee('25%')
            ->assertSee('Sisa Rp 1.500.000')
            ->assertSee('Di luar budget: Rp 3.000.000');
    }

    public function test_user_can_retry_ai_scan_using_already_uploaded_receipt_without_reuploading(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $wallet = Wallet::query()->create([
            'user_id' => $user->id,
            'name' => 'Mandiri 2',
            'type' => 'bank',
            'initial_balance' => 1000000,
            'color' => '#003D79',
        ]);

        AppSetting::setValue('gemini_api_key', 'test-gemini-key');
        AppSetting::setValue('gemini_model', 'gemini-3.8-flash');

        $receiptPath = 'receipts/2026/12/already-uploaded.jpg';
        Storage::disk('public')->put($receiptPath, 'fake-jpg-bytes');

        $fakeGeminiJson = json_encode([
            'merchant' => 'Alfamart',
            'transaction_date' => '2026-12-11 20:20',
            'total_amount' => 15000,
            'suggested_category' => 'Belanja Harian',
            'notes' => '',
            'items' => [
                ['name' => 'Air Mineral', 'qty' => 1, 'unit_price' => 15000, 'subtotal' => 15000],
            ],
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.8-flash:generateContent*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => $fakeGeminiJson],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->actingAs($user)->post(route('finance.scan.retry'), [
            'receipt_path' => $receiptPath,
            'wallet_id' => $wallet->id,
        ])->assertRedirect(route('finance.create', ['type' => 'expense']));

        $scanned = session('scanned_receipt');
        $this->assertNotNull($scanned);
        $this->assertSame('Alfamart', $scanned['merchant']);
        $this->assertSame(15000, $scanned['total_amount']);
        $this->assertSame($receiptPath, $scanned['receipt_path']);
        $this->assertSame($wallet->id, $scanned['wallet_id']);
    }

    public function test_three_tier_failover_gemini_free_then_groq_then_gemini_pro(): void
    {
        Storage::fake('public');

        AppSetting::setValue('gemini_api_key', 'free-key');
        AppSetting::setValue('gemini_model', 'gemini-3.8-flash');
        AppSetting::setValue('gemini_fallback_models', 'gemini-3.5-flash');
        AppSetting::setValue('groq_api_key', 'gsk-groq-key');
        AppSetting::setValue('groq_model', 'meta-llama/llama-4-scout-17b-16e-instruct');
        AppSetting::setValue('gemini_backup_api_key', 'pro-key');
        AppSetting::setValue('gemini_backup_model', 'gemini-3.8-pro');

        $receiptPath = 'receipts/2026/12/failover.jpg';
        Storage::disk('public')->put($receiptPath, 'fake-jpg-bytes');

        $groqJson = json_encode([
            'merchant' => 'Toko Via Groq',
            'transaction_date' => '2026-12-12 00:45',
            'total_amount' => 30000,
            'suggested_category' => 'Belanja Harian',
            'notes' => '',
            'items' => [['name' => 'Teh', 'qty' => 1, 'unit_price' => 30000, 'subtotal' => 30000]],
        ]);

        $proJson = json_encode([
            'merchant' => 'Toko Via Gemini Pro',
            'transaction_date' => '2026-12-12 00:46',
            'total_amount' => 42000,
            'suggested_category' => 'Belanja Harian',
            'notes' => '',
            'items' => [['name' => 'Kopi', 'qty' => 1, 'unit_price' => 42000, 'subtotal' => 42000]],
        ]);

        // Case 1: Gemini Free 503 -> Groq succeeds (Tier 2)
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'High demand']], 503),
            'https://api.groq.com/openai/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => $groqJson]]],
            ], 200),
        ]);

        $service = new \App\Services\GeminiReceiptService;
        $resGroq = $service->scanReceipt($receiptPath);
        $this->assertTrue($resGroq['ok']);
        $this->assertSame('Toko Via Groq', $resGroq['data']['merchant']);
        $this->assertSame('Groq', $resGroq['source_used']);
    }

    public function test_three_tier_failover_falls_through_to_gemini_pro_when_groq_also_fails(): void
    {
        Storage::fake('public');

        AppSetting::setValue('gemini_api_key', 'free-key');
        AppSetting::setValue('gemini_model', 'gemini-3.8-flash');
        AppSetting::setValue('gemini_fallback_models', 'gemini-3.5-flash');
        AppSetting::setValue('groq_api_key', 'gsk-groq-key');
        AppSetting::setValue('groq_model', 'meta-llama/llama-4-scout-17b-16e-instruct');
        AppSetting::setValue('gemini_backup_api_key', 'pro-key');
        AppSetting::setValue('gemini_backup_model', 'gemini-3.8-pro');

        $receiptPath = 'receipts/2026/12/failover-pro.jpg';
        Storage::disk('public')->put($receiptPath, 'fake-jpg-bytes');

        $proJson = json_encode([
            'merchant' => 'Toko Via Gemini Pro',
            'transaction_date' => '2026-12-12 00:46',
            'total_amount' => 42000,
            'suggested_category' => 'Belanja Harian',
            'notes' => '',
            'items' => [['name' => 'Kopi', 'qty' => 1, 'unit_price' => 42000, 'subtotal' => 42000]],
        ]);

        Http::fake(function ($request) use ($proJson) {
            if (str_contains($request->url(), 'api.groq.com')) {
                return Http::response(['error' => ['message' => 'Groq busy']], 503);
            }
            if (($request->header('x-goog-api-key')[0] ?? '') === 'free-key') {
                return Http::response(['error' => ['message' => 'High demand']], 503);
            }
            if (($request->header('x-goog-api-key')[0] ?? '') === 'pro-key'
                && str_contains($request->url(), 'gemini-3.8-pro')) {
                return Http::response([
                    'candidates' => [['content' => ['parts' => [['text' => $proJson]]]]],
                ], 200);
            }

            return Http::response(['error' => ['message' => 'Unexpected']], 500);
        });

        $service = new \App\Services\GeminiReceiptService;
        $resPro = $service->scanReceipt($receiptPath);
        $this->assertTrue($resPro['ok']);
        $this->assertSame('Toko Via Gemini Pro', $resPro['data']['merchant']);
        $this->assertSame('gemini-3.8-pro', $resPro['model_used']);
        $this->assertSame('Gemini Pro', $resPro['source_used']);
    }
}
