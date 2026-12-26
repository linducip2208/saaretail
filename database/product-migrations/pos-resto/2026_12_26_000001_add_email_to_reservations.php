<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('reservations')) {
            return;
        }
        Schema::table('reservations', function (Blueprint $table) {
            if (! Schema::hasColumn('reservations', 'email')) {
                $table->string('email', 190)->nullable()->after('phone');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('reservations')) {
            return;
        }
        Schema::table('reservations', function (Blueprint $table) {
            if (Schema::hasColumn('reservations', 'email')) {
                $table->dropColumn('email');
            }
        });
    }
};
