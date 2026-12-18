<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Repository correction POS Retail: dukung produk/repository terkait
 * (SAARetail disimpan sebagai related repository sampai keputusan final).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('saas_products', function (Blueprint $table) {
            $table->boolean('is_related_repository')->default(false)->after('is_tenant_product');
            $table->unsignedBigInteger('related_to_product_id')->nullable()->after('is_related_repository');
            $table->string('relation_type', 40)->nullable()->after('related_to_product_id');
            $table->text('relation_notes')->nullable()->after('relation_type');
            $table->index(['is_related_repository']);
        });
    }

    public function down(): void
    {
        Schema::table('saas_products', function (Blueprint $table) {
            $table->dropIndex(['is_related_repository']);
            $table->dropColumn(['is_related_repository', 'related_to_product_id', 'relation_type', 'relation_notes']);
        });
    }
};
