<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('table_areas', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('raw_materials', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('table_areas') && Schema::hasColumn('table_areas', 'deleted_at')) {
            Schema::table('table_areas', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }

        if (Schema::hasTable('raw_materials') && Schema::hasColumn('raw_materials', 'deleted_at')) {
            Schema::table('raw_materials', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};
