<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Product Tenant: satu kombinasi Company (tenants) + Product = satu Product Tenant
 * dengan database terisolasi sendiri (retail/resto/bengkel/laundry/apotek).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_tenants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->unsignedBigInteger('product_id');
            $table->foreign('product_id')->references('id')->on('saas_products')->cascadeOnDelete();
            $table->string('slug')->unique();
            $table->string('name');
            $table->unsignedBigInteger('database_server_id')->nullable();
            $table->string('database_name')->unique();
            $table->text('database_username_enc')->nullable();
            $table->text('database_password_enc')->nullable();
            $table->string('status', 30)->default('pending'); // pending|provisioning|active|suspended|failed|archived
            $table->string('health_status', 30)->default('unknown'); // unknown|ok|error
            $table->timestamp('last_health_check_at')->nullable();
            $table->text('last_error')->nullable();
            $table->string('api_base_url')->nullable();
            $table->string('app_url')->nullable();
            $table->text('metadata')->nullable();
            $table->timestamp('provisioned_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'product_id']);
            $table->index(['status', 'product_id']);
        });

        Schema::create('product_tenant_provisioning_jobs', function (Blueprint $table) {
            $table->id();
            $table->uuid('product_tenant_id');
            $table->foreign('product_tenant_id')->references('id')->on('product_tenants')->cascadeOnDelete();
            $table->string('status', 30)->default('queued');
            $table->unsignedInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->index(['product_tenant_id', 'status']);
        });

        Schema::create('product_tenant_provisioning_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('provisioning_job_id');
            $table->foreign('provisioning_job_id')->references('id')->on('product_tenant_provisioning_jobs')->cascadeOnDelete();
            $table->string('step', 60);
            $table->string('status', 20);
            $table->text('detail')->nullable();
            $table->timestamps();
            $table->index(['provisioning_job_id', 'step']);
        });

        Schema::create('product_tenant_migration_statuses', function (Blueprint $table) {
            $table->id();
            $table->uuid('product_tenant_id');
            $table->foreign('product_tenant_id')->references('id')->on('product_tenants')->cascadeOnDelete();
            $table->string('migration');
            $table->unsignedInteger('batch')->nullable();
            $table->string('status', 20)->default('pending');
            $table->text('last_error')->nullable();
            $table->timestamp('ran_at')->nullable();
            $table->timestamps();
            $table->unique(['product_tenant_id', 'migration'], 'pt_migration_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_tenant_migration_statuses');
        Schema::dropIfExists('product_tenant_provisioning_logs');
        Schema::dropIfExists('product_tenant_provisioning_jobs');
        Schema::dropIfExists('product_tenants');
    }
};
