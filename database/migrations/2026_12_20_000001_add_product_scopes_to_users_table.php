<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Scope aplikasi/produk per pengguna tenant.
 *
 * Null / array kosong = semua aplikasi aktif tenant (kompatibel mundur).
 * Array slug = pengguna hanya boleh mengakses aplikasi yang tercantum.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'product_scopes')) {
            Schema::table('users', function (Blueprint $table) {
                $table->json('product_scopes')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'product_scopes')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('product_scopes');
            });
        }
    }
};
