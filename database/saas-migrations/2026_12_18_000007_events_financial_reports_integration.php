<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cross-product event bus, consolidated financial reporting,
 * company webhooks/API keys, payment webhook replay protection.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_invoices', function (Blueprint $table) {
            $table->string('currency', 3)->default('IDR')->after('amount');
        });
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->string('currency', 3)->default('IDR')->after('amount');
        });

        Schema::create('event_outbox', function (Blueprint $table) {
            $table->id();
            $table->uuid('event_id')->unique();
            $table->string('event_type', 80);
            $table->string('event_version', 10)->default('v1');
            $table->uuid('company_tenant_id')->nullable()->index();
            $table->uuid('product_tenant_id')->nullable()->index();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->text('payload');
            $table->string('correlation_id', 80)->nullable();
            $table->string('status', 20)->default('pending'); // pending|delivered|failed|dead_letter
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('available_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'available_at']);
            $table->index(['event_type', 'created_at']);
        });

        Schema::create('event_inbox', function (Blueprint $table) {
            $table->id();
            $table->string('consumer', 60)->default('core');
            $table->uuid('event_id');
            $table->string('event_type', 80);
            $table->string('event_version', 10)->default('v1');
            $table->uuid('company_tenant_id')->nullable()->index();
            $table->uuid('product_tenant_id')->nullable()->index();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->text('payload');
            $table->string('correlation_id', 80)->nullable();
            $table->string('status', 20)->default('received'); // received|processed|failed|dead_letter
            $table->unsignedInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['consumer', 'event_id']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('financial_entries', function (Blueprint $table) {
            $table->id();
            $table->uuid('company_tenant_id')->index();
            $table->uuid('product_tenant_id')->nullable()->index();
            $table->unsignedBigInteger('product_id')->nullable()->index();
            $table->string('outlet_id', 80)->nullable()->index();
            $table->string('entry_type', 40)->index();
            $table->decimal('amount', 18, 2)->default(0);
            $table->string('currency', 3)->default('IDR');
            $table->date('occurred_on');
            $table->string('period', 7)->index();
            $table->uuid('source_event_id')->nullable()->index();
            $table->string('source_event_type', 80)->nullable();
            $table->string('entry_key', 160)->unique();
            $table->text('metadata')->nullable();
            $table->timestamps();
            $table->index(['company_tenant_id', 'period', 'currency']);
        });

        Schema::create('financial_source_status', function (Blueprint $table) {
            $table->id();
            $table->uuid('company_tenant_id')->index();
            $table->uuid('product_tenant_id')->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->string('outlet_id', 80)->nullable();
            $table->string('status_key', 160)->unique();
            $table->timestamp('last_event_at')->nullable();
            $table->string('last_event_type', 80)->nullable();
            $table->unsignedInteger('events_count')->default(0);
            $table->timestamps();
        });

        Schema::create('company_webhooks', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->string('url', 500);
            $table->text('secret_enc');
            $table->text('events')->nullable(); // JSON array; null = semua event
            $table->boolean('active')->default(true);
            $table->string('last_status', 30)->nullable();
            $table->timestamp('last_called_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'active']);
        });

        Schema::create('company_api_keys', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->string('name');
            $table->string('key_prefix', 20)->index();
            $table->string('key_hash', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 40);
            $table->string('event_key', 190);
            $table->unsignedBigInteger('subscription_invoice_id')->nullable();
            $table->string('status', 30)->default('received');
            $table->text('payload')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'event_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_events');
        Schema::dropIfExists('company_api_keys');
        Schema::dropIfExists('company_webhooks');
        Schema::dropIfExists('financial_source_status');
        Schema::dropIfExists('financial_entries');
        Schema::dropIfExists('event_inbox');
        Schema::dropIfExists('event_outbox');
        Schema::table('subscription_payments', fn (Blueprint $t) => $t->dropColumn('currency'));
        Schema::table('subscription_invoices', fn (Blueprint $t) => $t->dropColumn('currency'));
    }
};
