<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Snapshot identitas/alamat company pada invoice langganan (historis). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_invoices', function (Blueprint $table) {
            $table->string('company_name_snapshot', 190)->nullable();
            $table->string('company_legal_name_snapshot', 190)->nullable();
            $table->string('company_address_snapshot', 500)->nullable();
            $table->string('company_tax_id_snapshot', 60)->nullable();
            $table->string('company_timezone_snapshot', 60)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('subscription_invoices', function (Blueprint $table) {
            $table->dropColumn([
                'company_name_snapshot', 'company_legal_name_snapshot', 'company_address_snapshot',
                'company_tax_id_snapshot', 'company_timezone_snapshot',
            ]);
        });
    }
};
