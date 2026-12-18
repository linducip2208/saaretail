<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SaaS Core v1.1: commercial (coupon, credit note, request langganan,
 * prorasi), notifikasi multi-channel, support center, reseller/marketplace,
 * session/login history, MFA admin platform, kuota API plan.
 *
 * Semua tabel central berprefix aman (tidak bentrok nama tabel tenant).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->unsignedBigInteger('api_quota_monthly')->nullable()->after('max_transactions_monthly');
        });

        Schema::table('subscription_invoices', function (Blueprint $table) {
            $table->unsignedBigInteger('subtotal')->nullable()->after('amount');
            $table->unsignedBigInteger('discount_amount')->default(0)->after('subtotal');
            $table->unsignedBigInteger('tax_amount')->default(0)->after('discount_amount');
            $table->string('coupon_code', 60)->nullable()->after('tax_amount');
            $table->text('notes')->nullable()->after('coupon_code');
        });

        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->unsignedBigInteger('refunded_amount')->default(0)->after('amount');
            $table->timestamp('refunded_at')->nullable()->after('refunded_amount');
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->unsignedBigInteger('reseller_id')->nullable()->after('owner_saas_user_id');
            $table->index('reseller_id');
        });

        Schema::table('saas_users', function (Blueprint $table) {
            $table->string('mfa_secret', 64)->nullable()->after('password');
            $table->boolean('mfa_enabled')->default(false)->after('mfa_secret');
            $table->text('mfa_recovery_codes')->nullable()->after('mfa_enabled');
        });

        Schema::create('saas_role_permissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('saas_role_id');
            $table->foreign('saas_role_id')->references('id')->on('saas_roles')->cascadeOnDelete();
            $table->string('permission', 80);
            $table->timestamps();
            $table->unique(['saas_role_id', 'permission']);
        });

        Schema::create('billing_coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name')->nullable();
            $table->string('type', 20)->default('percent'); // percent | fixed
            $table->unsignedBigInteger('value')->default(0);
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('billing_credit_notes', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->unsignedBigInteger('subscription_invoice_id')->nullable();
            $table->string('number')->unique();
            $table->unsignedBigInteger('amount');
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('issued'); // issued | applied | void
            $table->unsignedBigInteger('issued_by_saas_user_id')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('subscription_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->string('type', 20); // upgrade | downgrade | renew | cancel
            $table->unsignedBigInteger('plan_id')->nullable();
            $table->string('billing_cycle', 20)->nullable();
            $table->text('note')->nullable();
            $table->string('status', 20)->default('pending'); // pending | approved | rejected
            $table->unsignedBigInteger('reviewed_by_saas_user_id')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('saas_notifications', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id')->nullable()->index();
            $table->unsignedBigInteger('global_user_id')->nullable();
            $table->unsignedBigInteger('saas_user_id')->nullable();
            $table->string('event', 80);
            $table->string('channel', 20); // email | in_app | webhook | whatsapp | push
            $table->string('recipient')->nullable();
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('status', 20)->default('queued'); // queued | sent | failed | skipped
            $table->unsignedInteger('attempts')->default(0);
            $table->text('payload')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->index(['event', 'status']);
            $table->index(['tenant_id', 'channel']);
        });

        Schema::create('saas_notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->string('user_type', 20)->default('global');
            $table->unsignedBigInteger('user_id');
            $table->string('event', 80);
            $table->string('channel', 20);
            $table->boolean('enabled')->default(true);
            $table->timestamps();
            $table->unique(['user_type', 'user_id', 'event', 'channel'], 'saas_notif_pref_unique');
        });

        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id')->nullable()->index();
            $table->string('subject');
            $table->string('category', 60)->nullable();
            $table->string('priority', 20)->default('normal');
            $table->string('status', 20)->default('open');
            $table->string('opened_by_type', 20)->default('tenant');
            $table->unsignedBigInteger('opened_by_id')->nullable();
            $table->unsignedBigInteger('assigned_to_saas_user_id')->nullable();
            $table->timestamp('last_reply_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'priority']);
        });

        Schema::create('support_ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_id');
            $table->foreign('ticket_id')->references('id')->on('support_tickets')->cascadeOnDelete();
            $table->string('author_type', 20)->default('tenant'); // tenant | staff
            $table->unsignedBigInteger('author_id')->nullable();
            $table->text('body');
            $table->boolean('is_internal')->default(false);
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->timestamps();
            $table->index(['ticket_id', 'created_at']);
        });

        Schema::create('knowledge_base_articles', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('category', 80)->nullable();
            $table->text('body');
            $table->boolean('published')->default(true);
            $table->timestamps();
        });

        Schema::create('resellers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('name');
            $table->string('code', 40)->unique();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->decimal('commission_percent', 5, 2)->default(10);
            $table->boolean('active')->default(true);
            $table->string('brand_name')->nullable();
            $table->string('logo_url')->nullable();
            $table->string('primary_color', 20)->nullable();
            $table->string('email_from_name')->nullable();
            $table->timestamps();
        });

        Schema::create('reseller_commissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('reseller_id');
            $table->foreign('reseller_id')->references('id')->on('resellers')->cascadeOnDelete();
            $table->uuid('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->unsignedBigInteger('subscription_invoice_id')->nullable();
            $table->unsignedBigInteger('amount')->default(0);
            $table->decimal('rate', 5, 2)->default(0);
            $table->string('status', 20)->default('pending'); // pending | approved | paid
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['reseller_id', 'status']);
        });

        Schema::create('reseller_payouts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('reseller_id');
            $table->foreign('reseller_id')->references('id')->on('resellers')->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('method', 40)->nullable();
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('login_histories', function (Blueprint $table) {
            $table->id();
            $table->string('user_type', 20)->default('central');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->uuid('tenant_id')->nullable();
            $table->string('email')->nullable();
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('device', 120)->nullable();
            $table->string('event', 40)->default('login');
            $table->boolean('success')->default(true);
            $table->timestamp('created_at')->nullable();
            $table->index(['user_type', 'user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_histories');
        Schema::dropIfExists('reseller_payouts');
        Schema::dropIfExists('reseller_commissions');
        Schema::dropIfExists('resellers');
        Schema::dropIfExists('knowledge_base_articles');
        Schema::dropIfExists('support_ticket_messages');
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('saas_notification_preferences');
        Schema::dropIfExists('saas_notifications');
        Schema::dropIfExists('subscription_requests');
        Schema::dropIfExists('billing_credit_notes');
        Schema::dropIfExists('billing_coupons');
        Schema::dropIfExists('saas_role_permissions');
        Schema::table('saas_users', function (Blueprint $table) {
            $table->dropColumn(['mfa_secret', 'mfa_enabled', 'mfa_recovery_codes']);
        });
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('reseller_id');
        });
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->dropColumn(['refunded_amount', 'refunded_at']);
        });
        Schema::table('subscription_invoices', function (Blueprint $table) {
            $table->dropColumn(['subtotal', 'discount_amount', 'tax_amount', 'coupon_code', 'notes']);
        });
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn('api_quota_monthly');
        });
    }
};
