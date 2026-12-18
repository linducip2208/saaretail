<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Product Management & Application Audit Dashboard (SAAS CORE v1.3).
 * Aditif: memperluas registry produk + tabel audit/evidence & riwayat sync repo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('saas_products', function (Blueprint $table) {
            $table->string('product_code', 40)->nullable()->unique()->after('slug');
            $table->string('repository_url')->nullable()->after('docs_url');
            $table->string('repository_provider', 30)->default('github')->after('repository_url');
            $table->string('repository_visibility', 20)->default('public')->after('repository_provider');
            $table->string('repository_status', 30)->default('not_synced')->after('repository_visibility');
            $table->string('repository_default_branch', 60)->nullable()->after('repository_status');
            $table->string('repository_last_commit_sha', 64)->nullable()->after('repository_default_branch');
            $table->string('repository_last_commit_message', 500)->nullable()->after('repository_last_commit_sha');
            $table->timestamp('repository_last_commit_at')->nullable()->after('repository_last_commit_message');
            $table->string('repository_latest_release', 80)->nullable()->after('repository_last_commit_at');
            $table->timestamp('repository_last_synced_at')->nullable()->after('repository_latest_release');
            $table->text('repository_last_error')->nullable()->after('repository_last_synced_at');
            $table->text('repository_meta')->nullable()->after('repository_last_error');
            $table->string('framework', 120)->nullable()->after('repository_meta');
            $table->text('tech_stack')->nullable()->after('framework');
            $table->string('development_status', 30)->default('development')->after('tech_stack');
            $table->string('production_status', 30)->default('not_ready')->after('development_status');
            $table->string('integration_status', 30)->default('not_integrated')->after('production_status');
            $table->text('integration_notes')->nullable()->after('integration_status');
            $table->string('flutter_repo_url')->nullable()->after('integration_notes');
            $table->timestamp('last_audit_at')->nullable()->after('flutter_repo_url');
            $table->text('audit_notes')->nullable()->after('last_audit_at');
            $table->boolean('is_platform')->default(false)->after('audit_notes');
            $table->boolean('is_tenant_product')->default(true)->after('is_platform');
            $table->unsignedInteger('sort_order')->default(0)->after('is_tenant_product');
            $table->index(['is_platform', 'is_tenant_product']);
        });

        Schema::create('product_audits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->foreign('product_id')->references('id')->on('saas_products')->cascadeOnDelete();
            $table->unsignedBigInteger('audited_by_saas_user_id')->nullable();
            $table->string('title')->nullable();
            $table->string('audit_type', 30)->default('manual'); // manual | repository | local
            $table->unsignedTinyInteger('overall_score')->nullable();
            $table->string('overall_status', 20)->default('not_audited');
            $table->text('summary')->nullable();
            $table->string('source', 40)->nullable();
            $table->string('repository_branch', 80)->nullable();
            $table->string('repository_commit_sha', 64)->nullable();
            $table->timestamp('audited_at')->nullable();
            $table->timestamps();
            $table->index(['product_id', 'audited_at']);
            $table->index(['overall_status']);
        });

        Schema::create('product_audit_categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_audit_id');
            $table->foreign('product_audit_id')->references('id')->on('product_audits')->cascadeOnDelete();
            $table->string('category_key', 60);
            $table->string('category_name', 120);
            $table->unsignedTinyInteger('score')->nullable();
            $table->string('status', 20)->default('not_audited'); // pass | warning | fail | not_audited
            $table->text('findings')->nullable();
            $table->text('recommendations')->nullable();
            $table->text('evidence')->nullable();
            $table->timestamp('audited_at')->nullable();
            $table->timestamps();
            $table->unique(['product_audit_id', 'category_key']);
        });

        Schema::create('product_repository_syncs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->foreign('product_id')->references('id')->on('saas_products')->cascadeOnDelete();
            $table->unsignedBigInteger('synced_by_saas_user_id')->nullable();
            $table->string('status', 30);
            $table->string('default_branch', 80)->nullable();
            $table->string('commit_sha', 64)->nullable();
            $table->string('commit_message', 500)->nullable();
            $table->timestamp('commit_at')->nullable();
            $table->string('latest_release', 80)->nullable();
            $table->text('error')->nullable();
            $table->text('meta')->nullable();
            $table->timestamps();
            $table->index(['product_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_repository_syncs');
        Schema::dropIfExists('product_audit_categories');
        Schema::dropIfExists('product_audits');
        Schema::table('saas_products', function (Blueprint $table) {
            $table->dropIndex(['is_platform', 'is_tenant_product']);
            $table->dropUnique(['product_code']);
            $table->dropColumn([
                'product_code', 'repository_url', 'repository_provider', 'repository_visibility',
                'repository_status', 'repository_default_branch', 'repository_last_commit_sha',
                'repository_last_commit_message', 'repository_last_commit_at', 'repository_latest_release',
                'repository_last_synced_at', 'repository_last_error', 'repository_meta', 'framework',
                'tech_stack', 'development_status', 'production_status', 'integration_status',
                'integration_notes', 'flutter_repo_url', 'last_audit_at', 'audit_notes',
                'is_platform', 'is_tenant_product', 'sort_order',
            ]);
        });
    }
};
