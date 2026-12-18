<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SAAS CORE v2.34.0 Report Engine: katalog, jadwal, export async, riwayat run/audit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_definitions', function (Blueprint $table) {
            $table->id();
            $table->string('report_key', 80);
            $table->string('name', 190);
            $table->text('description')->nullable();
            $table->string('scope', 20)->default('company'); // platform|company|product
            $table->string('product_slug', 60)->nullable();
            $table->string('category', 60)->default('general');
            $table->string('data_source', 120)->nullable();
            $table->string('permission', 80)->default('reports.view');
            $table->text('filters')->nullable();
            $table->text('calculation_rules')->nullable();
            $table->text('formats')->nullable();
            $table->boolean('branch_scope')->default(true);
            $table->boolean('tenant_scope')->default(true);
            $table->string('reconciliation_method', 190)->nullable();
            $table->string('status', 20)->default('available'); // available|planned|blocked
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['scope', 'report_key']);
            $table->index(['scope', 'product_slug', 'status']);
        });

        Schema::create('report_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('report_key', 80);
            $table->string('scope', 20)->default('company');
            $table->uuid('tenant_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->boolean('user_is_tenant')->default(true);
            $table->text('filters')->nullable();
            $table->string('format', 10)->default('csv');
            $table->string('frequency', 20)->default('daily'); // daily|weekly|monthly
            $table->timestamp('next_run_at')->nullable()->index();
            $table->timestamp('last_run_at')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index(['active', 'next_run_at']);
        });

        Schema::create('report_exports', function (Blueprint $table) {
            $table->id();
            $table->string('report_key', 80);
            $table->string('scope', 20)->default('company');
            $table->uuid('tenant_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->boolean('user_is_tenant')->default(true);
            $table->text('filters')->nullable();
            $table->string('format', 10)->default('csv');
            $table->string('status', 20)->default('queued'); // queued|processing|completed|failed|expired
            $table->unsignedTinyInteger('progress')->default(0);
            $table->string('file_name')->nullable();
            $table->string('file_path')->nullable();
            $table->unsignedInteger('row_count')->default(0);
            $table->text('error')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedBigInteger('schedule_id')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('report_runs', function (Blueprint $table) {
            $table->id();
            $table->string('report_key', 80);
            $table->string('scope', 20)->default('company');
            $table->uuid('tenant_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('format', 10)->default('html');
            $table->text('filters')->nullable();
            $table->unsignedInteger('row_count')->default(0);
            $table->string('status', 20)->default('success'); // success|failed
            $table->unsignedInteger('duration_ms')->default(0);
            $table->string('ip', 45)->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
            $table->index(['report_key', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_runs');
        Schema::dropIfExists('report_exports');
        Schema::dropIfExists('report_schedules');
        Schema::dropIfExists('report_definitions');
    }
};
