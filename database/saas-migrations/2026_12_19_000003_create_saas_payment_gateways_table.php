<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Payment gateway SaaS CORE yang dapat dikonfigurasi dari admin (tanpa hardcode
 * provider/kredensial di kode). Driver adapter dipetakan lewat config
 * saas.payment_drivers; kredensial disimpan terenkripsi.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('saas_payment_gateways')) {
            Schema::create('saas_payment_gateways', function (Blueprint $table) {
                $table->id();
                $table->string('code', 60)->unique();
                $table->string('driver', 40);
                $table->string('name', 150);
                $table->string('mode', 20)->default('sandbox');
                $table->string('base_url', 500)->nullable();
                $table->text('api_key_encrypted')->nullable();
                $table->text('private_key_encrypted')->nullable();
                $table->text('webhook_secret_encrypted')->nullable();
                $table->string('merchant_code', 120)->nullable();
                $table->string('default_channel', 60)->nullable();
                $table->text('settings')->nullable();
                $table->boolean('active')->default(true);
                $table->boolean('is_default')->default(false);
                $table->timestamps();
                $table->index(['active', 'is_default']);
                $table->index('driver');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_payment_gateways');
    }
};
