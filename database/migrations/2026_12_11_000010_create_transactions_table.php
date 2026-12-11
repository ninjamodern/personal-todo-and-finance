<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('wallet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('destination_wallet_id')->nullable()->constrained('wallets')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20)->default('expense'); // expense, income, transfer
            $table->string('merchant', 160);
            $table->dateTime('transaction_date');
            $table->unsignedBigInteger('total_amount');
            $table->text('notes')->nullable();
            $table->string('receipt_path')->nullable();
            $table->longText('ai_raw_json')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'type', 'transaction_date']);
            $table->index(['wallet_id', 'transaction_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
