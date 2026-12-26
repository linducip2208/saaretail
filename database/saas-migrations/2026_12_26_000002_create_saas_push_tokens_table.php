<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Registry perangkat/token push per pelanggan (dipisahkan per tenant dan
 * aplikasi vertikal) untuk channel push notifikasi pelanggan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saas_push_tokens', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id')->index();
            $table->string('product_slug', 40)->nullable();
            $table->string('contact_type', 10); // email|phone
            $table->string('contact_value', 190);
            $table->string('token', 512);
            $table->string('p256dh', 255)->nullable();
            $table->string('auth', 255)->nullable();
            $table->string('platform', 20)->default('web'); // web|android|ios
            $table->boolean('active')->default(true);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'token'], 'saas_push_tenant_token_unique');
            $table->index(['tenant_id', 'active', 'contact_value'], 'saas_push_lookup');
            $table->index(['tenant_id', 'product_slug', 'active'], 'saas_push_product_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_push_tokens');
    }
};
