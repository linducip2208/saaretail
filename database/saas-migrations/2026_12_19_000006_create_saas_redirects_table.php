<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Redirect manager landing publik (v2.45.0). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('saas_redirects')) {
            Schema::create('saas_redirects', function (Blueprint $table) {
                $table->id();
                $table->string('source_path', 255)->unique();
                $table->string('target_url', 500);
                $table->unsignedSmallInteger('status_code')->default(301);
                $table->boolean('active')->default(true);
                $table->unsignedBigInteger('hits')->default(0);
                $table->timestamps();
                $table->index(['active', 'source_path']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_redirects');
    }
};
