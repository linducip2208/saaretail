<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SAAS CORE v2.35.0 — Plan per aplikasi & per cabang (MySQL compatible).
 *
 * Model billing: Company (Tenant) -> ProductSubscription per aplikasi ->
 * ProductBranchSeat per outlet + line item invoice + usage counter.
 * Semua tabel central; tidak menyentuh DB tenant (outlet_id disinkronkan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_plans', function (Blueprint $table) {
            $table->id();
            $table->string('product_slug', 60)->index();
            $table->string('slug', 60);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_monthly')->default(0);
            $table->unsignedBigInteger('price_quarterly')->default(0);
            $table->unsignedBigInteger('price_yearly')->default(0);
            $table->unsignedBigInteger('extra_outlet_price_monthly')->default(0);
            $table->unsignedBigInteger('extra_outlet_price_quarterly')->default(0);
            $table->unsignedBigInteger('extra_outlet_price_yearly')->default(0);
            $table->unsignedInteger('included_outlets')->default(1);
            $table->unsignedInteger('max_users_per_outlet')->nullable();
            $table->unsignedInteger('max_devices_per_outlet')->nullable();
            $table->unsignedBigInteger('max_transactions_monthly')->nullable();
            $table->unsignedBigInteger('max_storage_mb')->nullable();
            $table->unsignedBigInteger('api_quota_monthly')->nullable();
            $table->unsignedInteger('trial_days')->default(14);
            $table->unsignedInteger('grace_days')->default(7);
            $table->text('features')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['product_slug', 'slug']);
            $table->index(['product_slug', 'active']);
        });

        Schema::create('product_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->string('product_slug', 60)->index();
            $table->unsignedBigInteger('product_plan_id');
            $table->foreign('product_plan_id')->references('id')->on('product_plans')->cascadeOnDelete();
            $table->string('billing_cycle', 20)->default('monthly');
            $table->string('status', 20)->default('trial');
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_ends_at')->nullable();
            $table->timestamp('grace_ends_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->unsignedBigInteger('scheduled_plan_id')->nullable();
            $table->string('scheduled_billing_cycle', 20)->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->boolean('auto_renew')->default(true);
            $table->timestamp('last_invoice_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'product_slug', 'status'], 'product_subs_tenant_product_status');
        });

        Schema::create('product_branch_seats', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->string('product_slug', 60);
            $table->unsignedBigInteger('product_subscription_id');
            $table->foreign('product_subscription_id')->references('id')->on('product_subscriptions')->cascadeOnDelete();
            $table->unsignedBigInteger('outlet_id');
            $table->string('outlet_name', 150)->nullable();
            $table->string('outlet_code', 60)->nullable();
            $table->string('status', 20)->default('active');
            $table->boolean('is_included')->default(false);
            $table->unsignedBigInteger('unit_price')->default(0);
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->unique(['product_subscription_id', 'outlet_id'], 'product_branch_seat_unique');
            $table->index(['tenant_id', 'product_slug', 'status'], 'product_branch_tenant_product_status');
        });

        Schema::create('product_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('subscription_invoice_id');
            $table->foreign('subscription_invoice_id')->references('id')->on('subscription_invoices')->cascadeOnDelete();
            $table->uuid('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->string('product_slug', 60)->nullable();
            $table->string('item_type', 30); // app_base | branch_seat | usage | addon | proration
            $table->string('description', 255);
            $table->unsignedInteger('quantity')->default(1);
            $table->bigInteger('unit_price')->default(0);
            $table->bigInteger('amount')->default(0);
            $table->text('metadata')->nullable();
            $table->timestamps();
            $table->index(['subscription_invoice_id', 'item_type'], 'product_invoice_items_invoice_type');
            $table->index(['tenant_id', 'product_slug'], 'product_invoice_items_tenant_product');
        });

        Schema::create('tenant_usage_records', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->string('product_slug', 60)->default('');
            $table->unsignedBigInteger('outlet_id')->default(0);
            $table->string('metric_key', 60);
            $table->unsignedBigInteger('value')->default(0);
            $table->date('period');
            $table->timestamps();
            $table->unique(
                ['tenant_id', 'product_slug', 'outlet_id', 'metric_key', 'period'],
                'tenant_usage_records_unique'
            );
            $table->index(['tenant_id', 'period'], 'tenant_usage_records_tenant_period');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_usage_records');
        Schema::dropIfExists('product_invoice_items');
        Schema::dropIfExists('product_branch_seats');
        Schema::dropIfExists('product_subscriptions');
        Schema::dropIfExists('product_plans');
    }
};
