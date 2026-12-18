<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SaaS Core v1: Product Registry, Product Entitlements, License/Device,
 * dan kolom lifecycle tenant + limit plan tambahan.
 *
 * Semua tabel di koneksi central; tenant operasional tetap di database
 * masing-masing. Migrasi aditif dan aman untuk data yang sudah ada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saas_products', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('logo')->nullable();
            $table->string('icon')->nullable();
            $table->string('category', 80)->nullable();
            $table->string('version', 40)->default('1.0.0');
            $table->string('api_base_path', 120)->nullable();
            $table->string('app_route', 120)->nullable();
            $table->string('min_core_version', 40)->nullable();
            $table->string('max_core_version', 40)->nullable();
            $table->string('status', 40)->default('draft');
            $table->string('release_channel', 40)->default('stable');
            $table->string('maintenance_status', 40)->default('operational');
            $table->boolean('subscription_eligible')->default(true);
            $table->string('docs_url')->nullable();
            $table->text('metadata')->nullable();
            $table->timestamps();
            $table->index(['status', 'subscription_eligible']);
        });

        Schema::create('saas_product_versions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->foreign('product_id')->references('id')->on('saas_products')->cascadeOnDelete();
            $table->string('version', 40);
            $table->string('min_core_version', 40)->nullable();
            $table->string('max_core_version', 40)->nullable();
            $table->string('release_channel', 40)->default('stable');
            $table->string('status', 40)->default('draft');
            $table->timestamp('released_at')->nullable();
            $table->text('notes')->nullable();
            $table->text('metadata')->nullable();
            $table->timestamps();
            $table->unique(['product_id', 'version']);
        });

        Schema::create('tenant_product_entitlements', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->unsignedBigInteger('product_id');
            $table->foreign('product_id')->references('id')->on('saas_products')->cascadeOnDelete();
            $table->string('status', 30)->default('enabled');
            $table->string('source', 30)->default('manual');
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->text('settings')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'product_id']);
            $table->index(['product_id', 'status']);
        });

        Schema::create('product_licenses', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->unsignedBigInteger('product_id');
            $table->foreign('product_id')->references('id')->on('saas_products')->cascadeOnDelete();
            $table->string('license_key', 120)->unique();
            $table->string('status', 30)->default('active');
            $table->unsignedInteger('device_limit')->default(1);
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->text('metadata')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'product_id', 'status']);
        });

        Schema::create('license_devices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_license_id');
            $table->foreign('product_license_id')->references('id')->on('product_licenses')->cascadeOnDelete();
            $table->string('device_id', 190);
            $table->string('device_name', 190)->nullable();
            $table->string('platform', 80)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->unique(['product_license_id', 'device_id']);
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->after('suspended_at');
            $table->timestamp('deletion_requested_at')->nullable()->after('archived_at');
            $table->text('metadata')->nullable()->after('deletion_requested_at');
        });

        Schema::table('plans', function (Blueprint $table) {
            $table->unsignedBigInteger('price_quarterly')->default(0)->after('price_yearly');
            $table->unsignedInteger('max_products')->nullable()->after('max_users');
            $table->unsignedInteger('grace_days')->default(7)->after('trial_days');
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn(['price_quarterly', 'max_products', 'grace_days']);
        });
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['archived_at', 'deletion_requested_at', 'metadata']);
        });
        Schema::dropIfExists('license_devices');
        Schema::dropIfExists('product_licenses');
        Schema::dropIfExists('tenant_product_entitlements');
        Schema::dropIfExists('saas_product_versions');
        Schema::dropIfExists('saas_products');
    }
};
