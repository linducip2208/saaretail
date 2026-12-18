<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SAAS CORE v2.32.0: Company profile lengkap (legal/business identity,
 * alamat, kontak, billing profile, timezone) untuk isolasi & laporan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('legal_name', 190)->nullable();
            $table->string('tax_id', 60)->nullable();
            $table->string('business_type', 80)->nullable();
            $table->string('phone', 60)->nullable();
            $table->string('website_url', 255)->nullable();
            $table->string('address', 500)->nullable();
            $table->string('province', 120)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('district', 120)->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->string('timezone', 60)->default('Asia/Jakarta');
            $table->string('billing_email', 190)->nullable();
            $table->string('billing_address', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn([
                'legal_name', 'tax_id', 'business_type', 'phone', 'website_url', 'address',
                'province', 'city', 'district', 'postal_code', 'timezone', 'billing_email', 'billing_address',
            ]);
        });
    }
};
