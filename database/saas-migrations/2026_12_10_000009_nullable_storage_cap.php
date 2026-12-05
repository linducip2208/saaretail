<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * unlimited storage = NULL (sejajar max_transactions_monthly).
     * Aditif: hanya pelonggaran constraint, data tidak berubah.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `plans` MODIFY `max_storage_mb` BIGINT UNSIGNED NULL');
            return;
        }
        // sqlite (testing): rebuild tabel tanpa NOT NULL.
        Schema::create('plans_new', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_monthly')->default(0);
            $table->unsignedBigInteger('price_yearly')->default(0);
            $table->unsignedInteger('trial_days')->default(14);
            $table->unsignedInteger('max_outlets')->default(3);
            $table->unsignedInteger('max_users')->default(10);
            $table->unsignedBigInteger('max_storage_mb')->nullable();
            $table->unsignedBigInteger('max_transactions_monthly')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        DB::statement('INSERT INTO plans_new (id, slug, name, description, price_monthly, price_yearly, trial_days, max_outlets, max_users, max_storage_mb, max_transactions_monthly, active, created_at, updated_at) SELECT id, slug, name, description, price_monthly, price_yearly, trial_days, max_outlets, max_users, max_storage_mb, max_transactions_monthly, active, created_at, updated_at FROM plans');
        Schema::drop('plans');
        Schema::rename('plans_new', 'plans');
    }

    public function down(): void
    {
        DB::table('plans')->whereNull('max_storage_mb')->update(['max_storage_mb' => 1024]);
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `plans` MODIFY `max_storage_mb` BIGINT UNSIGNED NOT NULL DEFAULT 1024');
        }
        // sqlite: biarkan nullable (tidak merusak; constraint hanya dilonggarkan).
    }
};
