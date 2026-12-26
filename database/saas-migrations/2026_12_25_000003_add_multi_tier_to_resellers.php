<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reseller multi-tier: reseller dapat memiliki parent (upliner) dengan
 * persentase komisi overriding terpisah.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('resellers')) {
            return;
        }
        Schema::table('resellers', function (Blueprint $table) {
            if (! Schema::hasColumn('resellers', 'parent_reseller_id')) {
                $table->unsignedBigInteger('parent_reseller_id')->nullable()->index();
            }
            if (! Schema::hasColumn('resellers', 'parent_commission_percent')) {
                $table->decimal('parent_commission_percent', 5, 2)->default(0);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('resellers')) {
            return;
        }
        Schema::table('resellers', function (Blueprint $table) {
            if (Schema::hasColumn('resellers', 'parent_commission_percent')) {
                $table->dropColumn('parent_commission_percent');
            }
            if (Schema::hasColumn('resellers', 'parent_reseller_id')) {
                $table->dropColumn('parent_reseller_id');
            }
        });
    }
};
