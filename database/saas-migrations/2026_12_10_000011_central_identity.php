<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Identitas pusat SaaS: satu manusia = satu global_users,
     * akses per toko via tenant_memberships, undangan via tenant_invitations.
     */
    public function up(): void
    {
        Schema::create('global_users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('active')->default(true);
            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('mfa_secret', 64)->nullable();
            $table->boolean('mfa_enabled')->default(false);
            $table->text('mfa_recovery_codes')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->index(['active']);
        });

        Schema::create('tenant_memberships', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->unsignedBigInteger('global_user_id');
            $table->foreign('global_user_id')->references('id')->on('global_users')->cascadeOnDelete();
            $table->string('role', 40)->default('kasir');
            $table->boolean('active')->default(true);
            $table->unsignedBigInteger('invited_by')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'global_user_id']);
            $table->index(['global_user_id', 'active']);
        });

        Schema::create('tenant_invitations', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->string('email')->index();
            $table->string('role', 40)->default('kasir');
            $table->string('token_hash', 64)->unique();
            $table->unsignedBigInteger('invited_by')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'email']);
        });

        Schema::create('global_password_resets', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::table('saas_audit_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('global_user_id')->nullable()->after('saas_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('saas_audit_logs', function (Blueprint $table) {
            $table->dropColumn('global_user_id');
        });
        Schema::dropIfExists('global_password_resets');
        Schema::dropIfExists('tenant_invitations');
        Schema::dropIfExists('tenant_memberships');
        Schema::dropIfExists('global_users');
    }
};
