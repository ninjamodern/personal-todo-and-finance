<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wallets', function (Blueprint $table) {
            $table->decimal('initial_balance', 18, 2)->default(0)->change();
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->decimal('total_amount', 18, 2)->default(0)->change();
        });

        Schema::table('transaction_items', function (Blueprint $table) {
            $table->decimal('unit_price', 18, 2)->default(0)->change();
            $table->decimal('subtotal', 18, 2)->default(0)->change();
        });

        Schema::table('category_budgets', function (Blueprint $table) {
            $table->decimal('monthly_limit', 18, 2)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('wallets', function (Blueprint $table) {
            $table->unsignedBigInteger('initial_balance')->default(0)->change();
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('total_amount')->default(0)->change();
        });

        Schema::table('transaction_items', function (Blueprint $table) {
            $table->unsignedBigInteger('unit_price')->default(0)->change();
            $table->unsignedBigInteger('subtotal')->default(0)->change();
        });

        Schema::table('category_budgets', function (Blueprint $table) {
            $table->unsignedBigInteger('monthly_limit')->default(0)->change();
        });
    }
};
