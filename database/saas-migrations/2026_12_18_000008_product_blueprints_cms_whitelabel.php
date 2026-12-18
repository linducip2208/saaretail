<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SAAS CORE v2.31.0:
 * - Product domain blueprints & feature readiness (5 POS products)
 * - CMS besar (posts, categories, FAQ, testimonial, menu, media, settings, lead pipeline)
 * - White-label besar (reseller branding, tenant branding, custom domain verification)
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── Product Domain Blueprints ─────────────────────────────────────────
        Schema::create('product_domain_blueprints', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id')->unique();
            $table->foreign('product_id')->references('id')->on('saas_products')->cascadeOnDelete();
            $table->string('tagline', 190)->nullable();
            $table->text('summary')->nullable();
            $table->text('core_entities')->nullable();
            $table->text('workflows')->nullable();
            $table->text('accounting_areas')->nullable();
            $table->text('event_contracts')->nullable();
            $table->text('integration_notes')->nullable();
            $table->text('readiness_note')->nullable();
            $table->timestamps();
        });

        Schema::create('product_feature_blueprints', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->foreign('product_id')->references('id')->on('saas_products')->cascadeOnDelete();
            $table->string('module_key', 80);
            $table->string('module_name', 120);
            $table->string('feature_key', 120);
            $table->string('feature_name', 190);
            $table->text('description')->nullable();
            $table->string('priority', 20)->default('required');
            $table->string('status', 20)->default('contracted'); // planned|in_progress|contracted|verified|blocked
            $table->text('evidence')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['product_id', 'feature_key']);
            $table->index(['product_id', 'module_key']);
        });

        Schema::create('product_readiness_snapshots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->foreign('product_id')->references('id')->on('saas_products')->cascadeOnDelete();
            $table->unsignedTinyInteger('platform_score')->default(0);
            $table->unsignedTinyInteger('implementation_score')->default(0);
            $table->unsignedInteger('coverage_total')->default(0);
            $table->unsignedInteger('coverage_ready')->default(0);
            $table->unsignedInteger('evidence_verified')->default(0);
            $table->text('checklist')->nullable();
            $table->unsignedBigInteger('generated_by_saas_user_id')->nullable();
            $table->timestamps();
            $table->index(['product_id', 'created_at']);
        });

        // ── CMS besar ─────────────────────────────────────────────────────────
        Schema::table('saas_cms_pages', function (Blueprint $table) {
            $table->string('cover_image_url', 500)->nullable();
            $table->string('template', 40)->default('default');
            $table->string('author_name', 120)->nullable();
            $table->text('tags')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('show_in_menu')->default(false);
        });

        Schema::create('saas_cms_categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('saas_cms_posts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id')->nullable()->index();
            $table->string('slug', 190)->unique();
            $table->string('title', 190);
            $table->text('excerpt')->nullable();
            $table->text('content')->nullable();
            $table->string('cover_image_url', 500)->nullable();
            $table->string('author_name', 120)->nullable();
            $table->text('tags')->nullable();
            $table->string('meta_title', 190)->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->string('status', 20)->default('draft'); // draft|published|scheduled
            $table->timestamp('published_at')->nullable();
            $table->boolean('featured')->default(false);
            $table->unsignedBigInteger('views')->default(0);
            $table->timestamps();
            $table->index(['status', 'published_at']);
        });

        Schema::create('saas_cms_faqs', function (Blueprint $table) {
            $table->id();
            $table->string('category', 80)->nullable();
            $table->string('question', 255);
            $table->text('answer');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('saas_cms_testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('role', 120)->nullable();
            $table->string('company', 150)->nullable();
            $table->text('quote');
            $table->string('avatar_url', 500)->nullable();
            $table->unsignedTinyInteger('rating')->default(5);
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('saas_cms_menus', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->string('name', 120);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('saas_cms_menu_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('menu_id');
            $table->foreign('menu_id')->references('id')->on('saas_cms_menus')->cascadeOnDelete();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('label', 120);
            $table->string('url', 500);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('target', 10)->default('_self');
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index(['menu_id', 'sort_order']);
        });

        Schema::create('saas_cms_media', function (Blueprint $table) {
            $table->id();
            $table->string('filename', 255);
            $table->string('url', 500);
            $table->string('mime', 100)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->string('alt', 255)->nullable();
            $table->unsignedBigInteger('uploaded_by_saas_user_id')->nullable();
            $table->timestamps();
        });

        Schema::create('saas_cms_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::table('saas_leads', function (Blueprint $table) {
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('assigned_to_saas_user_id')->nullable();
            $table->timestamp('contacted_at')->nullable();
        });

        // ── White-label besar ─────────────────────────────────────────────────
        Schema::table('resellers', function (Blueprint $table) {
            $table->string('brand_tagline', 190)->nullable();
            $table->text('brand_description')->nullable();
            $table->string('favicon_url', 500)->nullable();
            $table->string('login_background_url', 500)->nullable();
            $table->string('support_email', 190)->nullable();
            $table->string('support_phone', 60)->nullable();
            $table->string('website_url', 255)->nullable();
            $table->string('secondary_color', 20)->nullable();
            $table->string('accent_color', 20)->nullable();
            $table->text('theme')->nullable();
            $table->string('email_from_address', 190)->nullable();
            $table->text('email_footer')->nullable();
            $table->string('invoice_prefix', 20)->nullable();
            $table->string('custom_domain', 190)->nullable()->index();
            $table->timestamp('custom_domain_verified_at')->nullable();
            $table->string('custom_domain_token', 120)->nullable();
            $table->boolean('white_label_enabled')->default(true);
            $table->boolean('hide_platform_branding')->default(false);
        });

        Schema::create('tenant_branding_profiles', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id')->unique();
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->string('display_name', 190)->nullable();
            $table->string('logo_url', 500)->nullable();
            $table->string('favicon_url', 500)->nullable();
            $table->string('primary_color', 20)->nullable();
            $table->string('secondary_color', 20)->nullable();
            $table->string('accent_color', 20)->nullable();
            $table->text('theme')->nullable();
            $table->string('custom_domain', 190)->nullable()->index();
            $table->timestamp('domain_verified_at')->nullable();
            $table->string('domain_token', 120)->nullable();
            $table->string('email_from_name', 190)->nullable();
            $table->string('email_from_address', 190)->nullable();
            $table->text('email_footer')->nullable();
            $table->string('invoice_prefix', 20)->nullable();
            $table->boolean('hide_platform_branding')->default(false);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_branding_profiles');
        Schema::table('resellers', function (Blueprint $table) {
            $table->dropColumn([
                'brand_tagline', 'brand_description', 'favicon_url', 'login_background_url',
                'support_email', 'support_phone', 'website_url', 'secondary_color', 'accent_color',
                'theme', 'email_from_address', 'email_footer', 'invoice_prefix', 'custom_domain',
                'custom_domain_verified_at', 'custom_domain_token', 'white_label_enabled',
                'hide_platform_branding',
            ]);
        });
        Schema::table('saas_leads', fn (Blueprint $table) => $table->dropColumn(['notes', 'assigned_to_saas_user_id', 'contacted_at']));
        Schema::dropIfExists('saas_cms_settings');
        Schema::dropIfExists('saas_cms_media');
        Schema::dropIfExists('saas_cms_menu_items');
        Schema::dropIfExists('saas_cms_menus');
        Schema::dropIfExists('saas_cms_testimonials');
        Schema::dropIfExists('saas_cms_faqs');
        Schema::dropIfExists('saas_cms_posts');
        Schema::dropIfExists('saas_cms_categories');
        Schema::table('saas_cms_pages', function (Blueprint $table) {
            $table->dropColumn(['cover_image_url', 'template', 'author_name', 'tags', 'sort_order', 'show_in_menu']);
        });
        Schema::dropIfExists('product_readiness_snapshots');
        Schema::dropIfExists('product_feature_blueprints');
        Schema::dropIfExists('product_domain_blueprints');
    }
};
