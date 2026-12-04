<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_provisioning_jobs', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->string('status')->default('queued');
            $table->unsignedInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('tenant_provisioning_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('provisioning_job_id');
            $table->string('step');
            $table->string('status');
            $table->text('detail')->nullable();
            $table->timestamps();
            $table->index(['provisioning_job_id', 'step']);
        });

        Schema::create('tenant_migration_statuses', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->string('migration');
            $table->unsignedInteger('batch')->nullable();
            $table->string('status')->default('pending');
            $table->text('last_error')->nullable();
            $table->timestamp('ran_at')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'migration']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_migration_statuses');
        Schema::dropIfExists('tenant_provisioning_logs');
        Schema::dropIfExists('tenant_provisioning_jobs');
    }
};
