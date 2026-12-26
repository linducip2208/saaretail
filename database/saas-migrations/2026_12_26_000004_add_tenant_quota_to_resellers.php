<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('resellers')) {
            return;
        }
        Schema::table('resellers', function (Blueprint $table) {
            if (! Schema::hasColumn('resellers', 'tenant_quota')) {
                $table->unsignedInteger('tenant_quota')->nullable()->after('commission_percent');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('resellers')) {
            return;
        }
        Schema::table('resellers', function (Blueprint $table) {
            if (Schema::hasColumn('resellers', 'tenant_quota')) {
                $table->dropColumn('tenant_quota');
            }
        });
    }
};
