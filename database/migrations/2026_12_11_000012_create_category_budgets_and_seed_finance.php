<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('monthly_limit')->default(0);
            $table->timestamps();
        });

        $now = now();
        $financeCategories = [
            // Expense categories
            ['name' => 'Makan & Minum', 'type' => 'expense', 'color' => '#f59e0b', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Transportasi & Parkir', 'type' => 'expense', 'color' => '#0ea5e9', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Belanja Harian', 'type' => 'expense', 'color' => '#10b981', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Tagihan & Utilitas', 'type' => 'expense', 'color' => '#6366f1', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Kesehatan', 'type' => 'expense', 'color' => '#ef4444', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Hiburan & Lainnya', 'type' => 'expense', 'color' => '#8b5cf6', 'created_at' => $now, 'updated_at' => $now],
            // Income categories
            ['name' => 'Gaji / Honor', 'type' => 'income', 'color' => '#059669', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Bisnis / Proyek', 'type' => 'income', 'color' => '#0284c7', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Pemasukan Lainnya', 'type' => 'income', 'color' => '#7c3aed', 'created_at' => $now, 'updated_at' => $now],
        ];

        DB::table('categories')->insert($financeCategories);

        // Seed default Cash wallet for existing users if none exist
        $users = DB::table('users')->get(['id']);
        foreach ($users as $u) {
            $hasWallet = DB::table('wallets')->where('user_id', $u->id)->exists();
            if (! $hasWallet) {
                DB::table('wallets')->insert([
                    'user_id' => $u->id,
                    'name' => 'Cash (Dompet)',
                    'type' => 'cash',
                    'initial_balance' => 0,
                    'color' => '#059669',
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Default Gemini & Finance settings
        $defaults = [
            'gemini_model' => 'gemini-3.8-flash',
            'finance_monthly_budget' => '0',
            'wa_finance_evening_time' => '20:00',
        ];

        foreach ($defaults as $key => $val) {
            $exists = DB::table('app_settings')->where('key', $key)->exists();
            if (! $exists) {
                DB::table('app_settings')->insert([
                    'key' => $key,
                    'value' => $val,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('categories')->whereIn('type', ['expense', 'income'])->delete();
        Schema::dropIfExists('category_budgets');
    }
};
