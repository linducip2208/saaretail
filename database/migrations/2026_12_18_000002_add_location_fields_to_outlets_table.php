<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tenant DB: alamat & lokasi cabang lengkap (bukan primary key keamanan;
 * identitas cabang tetap outlets.id immutable).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('outlets', function (Blueprint $table) {
            $table->string('province', 120)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('district', 120)->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->string('timezone', 60)->default('Asia/Jakarta');
            $table->string('location_notes', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('outlets', function (Blueprint $table) {
            $table->dropColumn(['province', 'city', 'district', 'postal_code', 'timezone', 'location_notes']);
        });
    }
};
