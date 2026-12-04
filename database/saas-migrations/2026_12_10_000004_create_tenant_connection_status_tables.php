<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_database_connections', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->unsignedBigInteger('database_server_id');
            $table->string('database_name');
            $table->string('username');
            $table->timestamp('rotated_at')->nullable();
            $table->timestamps();
            $table->unique('tenant_id');
        });

        Schema::create('tenant_statuses', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->string('status');
            $table->text('reason')->nullable();
            $table->unsignedBigInteger('changed_by_saas_user_id')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_statuses');
        Schema::dropIfExists('tenant_database_connections');
    }
};
