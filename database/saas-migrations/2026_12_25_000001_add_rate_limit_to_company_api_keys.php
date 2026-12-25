<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('company_api_keys')) {
            return;
        }
        Schema::table('company_api_keys', function (Blueprint $table) {
            if (! Schema::hasColumn('company_api_keys', 'rate_limit_per_minute')) {
                $table->unsignedInteger('rate_limit_per_minute')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('company_api_keys')) {
            return;
        }
        Schema::table('company_api_keys', function (Blueprint $table) {
            if (Schema::hasColumn('company_api_keys', 'rate_limit_per_minute')) {
                $table->dropColumn('rate_limit_per_minute');
            }
        });
    }
};
