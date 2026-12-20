<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Scope cabang/outlet + aplikasi/produk pada undangan anggota tenant.
 * Saat undangan diterima, outlet_ids disalin ke user_outlet dan
 * product_scopes disalin ke kolom users.product_scopes di database tenant.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tenant_invitations')) {
            return;
        }
        Schema::table('tenant_invitations', function (Blueprint $table) {
            if (! Schema::hasColumn('tenant_invitations', 'outlet_ids')) {
                $table->json('outlet_ids')->nullable();
            }
            if (! Schema::hasColumn('tenant_invitations', 'product_scopes')) {
                $table->json('product_scopes')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tenant_invitations')) {
            return;
        }
        Schema::table('tenant_invitations', function (Blueprint $table) {
            if (Schema::hasColumn('tenant_invitations', 'outlet_ids')) {
                $table->dropColumn('outlet_ids');
            }
            if (Schema::hasColumn('tenant_invitations', 'product_scopes')) {
                $table->dropColumn('product_scopes');
            }
        });
    }
};
