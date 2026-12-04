<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_monthly')->default(0);
            $table->unsignedBigInteger('price_yearly')->default(0);
            $table->unsignedInteger('trial_days')->default(14);
            $table->unsignedInteger('max_outlets')->default(3);
            $table->unsignedInteger('max_users')->default(10);
            $table->unsignedBigInteger('max_storage_mb')->default(1024);
            $table->unsignedBigInteger('max_transactions_monthly')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->unsignedBigInteger('plan_id');
            $table->string('billing_cycle')->default('monthly');
            $table->string('status')->default('trial');
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_ends_at')->nullable();
            $table->timestamp('grace_ends_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('subscription_invoices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('subscription_id');
            $table->string('number')->unique();
            $table->unsignedBigInteger('amount');
            $table->string('status')->default('pending');
            $table->timestamp('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['subscription_id', 'status']);
        });

        Schema::create('subscription_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('subscription_invoice_id');
            $table->string('provider_code')->default('manual');
            $table->string('reference')->nullable();
            $table->unsignedBigInteger('amount');
            $table->string('status')->default('pending');
            $table->text('payload')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->index(['subscription_invoice_id', 'status']);
        });

        Schema::create('feature_entitlements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('plan_id');
            $table->string('feature_key');
            $table->string('limit_value')->nullable();
            $table->boolean('enabled')->default(true);
            $table->timestamps();
            $table->unique(['plan_id', 'feature_key']);
        });

        Schema::create('usage_metrics', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->string('metric_key');
            $table->unsignedBigInteger('value')->default(0);
            $table->date('period');
            $table->timestamps();
            $table->unique(['tenant_id', 'metric_key', 'period']);
        });

        Schema::create('saas_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id')->nullable();
            $table->unsignedBigInteger('saas_user_id')->nullable();
            $table->string('action');
            $table->text('detail')->nullable();
            $table->string('ip')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_audit_logs');
        Schema::dropIfExists('usage_metrics');
        Schema::dropIfExists('feature_entitlements');
        Schema::dropIfExists('subscription_payments');
        Schema::dropIfExists('subscription_invoices');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('plans');
    }
};
