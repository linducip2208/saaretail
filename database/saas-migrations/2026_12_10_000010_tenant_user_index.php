<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Direktori pusat email → tenant untuk login satu domain.
     * Disinkronkan oleh saas:collect-usage + oportunistik saat login sukses.
     */
    public function up(): void
    {
        Schema::create('tenant_user_index', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->string('email')->index();
            $table->string('name')->nullable();
            $table->string('role')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_user_index');
    }
};
