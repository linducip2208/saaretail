<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tenant DB v2.33.0:
 * - warehouses / work areas (lokasi fisik dalam cabang)
 * - snapshot alamat cabang & company pada dokumen transaksi historis
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->restrictOnDelete();
            $table->string('name');
            $table->string('code', 60)->unique();
            $table->string('type', 30)->default('warehouse'); // warehouse | work_area | storage
            $table->string('address', 500)->nullable();
            $table->string('location_notes', 500)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index(['outlet_id', 'active']);
        });

        foreach (['orders', 'purchase_orders'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('branch_name_snapshot', 190)->nullable();
                $table->string('branch_address_snapshot', 500)->nullable();
                $table->string('branch_city_snapshot', 120)->nullable();
                $table->string('branch_province_snapshot', 120)->nullable();
                $table->string('branch_timezone_snapshot', 60)->nullable();
                $table->string('company_name_snapshot', 190)->nullable();
                $table->string('company_address_snapshot', 500)->nullable();
                $table->string('company_legal_name_snapshot', 190)->nullable();
                $table->string('company_tax_id_snapshot', 60)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['orders', 'purchase_orders'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn([
                    'branch_name_snapshot', 'branch_address_snapshot', 'branch_city_snapshot',
                    'branch_province_snapshot', 'branch_timezone_snapshot', 'company_name_snapshot',
                    'company_address_snapshot', 'company_legal_name_snapshot', 'company_tax_id_snapshot',
                ]);
            });
        }
        Schema::dropIfExists('warehouses');
    }
};
