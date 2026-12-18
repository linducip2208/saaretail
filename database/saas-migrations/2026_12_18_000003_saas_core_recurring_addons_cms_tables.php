<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SaaS Core v1.2: auto-recurring + dunning, add-on & scheduled plan change,
 * template notifikasi + retry, CMS/leads central.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->boolean('auto_renew')->default(true)->after('billing_cycle');
            $table->unsignedBigInteger('scheduled_plan_id')->nullable()->after('plan_id');
            $table->string('scheduled_billing_cycle', 20)->nullable()->after('scheduled_plan_id');
            $table->timestamp('scheduled_at')->nullable()->after('scheduled_billing_cycle');
            $table->unsignedInteger('dunning_attempts')->default(0)->after('grace_ends_at');
            $table->timestamp('last_dunning_at')->nullable()->after('dunning_attempts');
        });

        Schema::table('subscription_invoices', function (Blueprint $table) {
            $table->string('period_key', 120)->nullable()->after('number');
            $table->string('purpose', 30)->default('subscription')->after('period_key');
            $table->unsignedBigInteger('target_plan_id')->nullable()->after('purpose');
            $table->string('target_billing_cycle', 20)->nullable()->after('target_plan_id');
            $table->index(['subscription_id', 'period_key']);
        });

        Schema::table('subscription_requests', function (Blueprint $table) {
            $table->unsignedBigInteger('addon_id')->nullable()->after('plan_id');
        });

        Schema::create('plan_addons', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('plan_id')->nullable();
            $table->string('code', 60)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('feature_key', 60);
            $table->string('limit_value', 60)->nullable();
            $table->unsignedBigInteger('price_monthly')->default(0);
            $table->unsignedBigInteger('price_quarterly')->default(0);
            $table->unsignedBigInteger('price_yearly')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index(['feature_key', 'active']);
        });

        Schema::create('tenant_addons', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->unsignedBigInteger('addon_id');
            $table->foreign('addon_id')->references('id')->on('plan_addons')->cascadeOnDelete();
            $table->string('status', 20)->default('active');
            $table->unsignedBigInteger('price')->default(0);
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'addon_id']);
        });

        Schema::create('saas_notification_templates', function (Blueprint $table) {
            $table->id();
            $table->string('event', 80);
            $table->string('channel', 20)->default('email');
            $table->string('subject')->nullable();
            $table->text('body');
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['event', 'channel']);
        });

        Schema::create('saas_cms_pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('content')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('saas_cms_banners', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('image_url')->nullable();
            $table->string('link_url')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('saas_leads', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 40)->nullable();
            $table->string('company')->nullable();
            $table->text('message')->nullable();
            $table->string('source', 60)->nullable();
            $table->string('status', 20)->default('new');
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_leads');
        Schema::dropIfExists('saas_cms_banners');
        Schema::dropIfExists('saas_cms_pages');
        Schema::dropIfExists('saas_notification_templates');
        Schema::dropIfExists('tenant_addons');
        Schema::dropIfExists('plan_addons');
        Schema::table('subscription_requests', function (Blueprint $table) {
            $table->dropColumn('addon_id');
        });
        Schema::table('subscription_invoices', function (Blueprint $table) {
            $table->dropIndex(['subscription_id', 'period_key']);
            $table->dropColumn(['period_key', 'purpose', 'target_plan_id', 'target_billing_cycle']);
        });
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropColumn(['auto_renew', 'scheduled_plan_id', 'scheduled_billing_cycle', 'scheduled_at', 'dunning_attempts', 'last_dunning_at']);
        });
    }
};
