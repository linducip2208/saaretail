<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('company_name');
            $table->string('slug')->unique();
            $table->unsignedBigInteger('owner_saas_user_id')->nullable();
            $table->unsignedBigInteger('database_server_id')->nullable();
            $table->string('database_name')->unique();
            $table->text('database_username_enc');
            $table->text('database_password_enc');
            $table->string('status')->default('pending');
            $table->string('subscription_status')->default('trial');
            $table->timestamp('provisioned_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'subscription_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
