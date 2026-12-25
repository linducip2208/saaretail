<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Prepaid wallet per tenant: saldo prabayar untuk pembayaran invoice
 * langganan otomatis (top-up manual oleh admin platform).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_wallets', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id')->unique();
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->bigInteger('balance')->default(0);
            $table->timestamps();
        });

        Schema::create('tenant_wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id')->index();
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->string('type', 20); // topup|payment|refund|adjustment
            $table->bigInteger('amount'); // positif = credit, negatif = debit
            $table->bigInteger('balance_after');
            $table->string('reference', 120)->nullable();
            $table->string('note', 500)->nullable();
            $table->unsignedBigInteger('created_by_saas_user_id')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_wallet_transactions');
        Schema::dropIfExists('tenant_wallets');
    }
};
