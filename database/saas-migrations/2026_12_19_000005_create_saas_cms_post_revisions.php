<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat revisi artikel CMS (saas_cms_posts). Restore tidak menghapus riwayat:
 * snapshot baru dibuat setelah restore.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('saas_cms_post_revisions')) {
            Schema::create('saas_cms_post_revisions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('post_id');
                $table->foreign('post_id')->references('id')->on('saas_cms_posts')->cascadeOnDelete();
                $table->unsignedBigInteger('category_id')->nullable();
                $table->string('slug', 190);
                $table->string('title', 190);
                $table->text('excerpt')->nullable();
                $table->text('content')->nullable();
                $table->string('cover_image_url', 500)->nullable();
                $table->string('author_name', 120)->nullable();
                $table->text('tags')->nullable();
                $table->string('meta_title', 190)->nullable();
                $table->string('meta_description', 500)->nullable();
                $table->string('status', 20)->default('draft');
                $table->timestamp('published_at')->nullable();
                $table->boolean('featured')->default(false);
                $table->unsignedBigInteger('views')->default(0);
                $table->unsignedBigInteger('changed_by_saas_user_id')->nullable();
                $table->timestamps();
                $table->index(['post_id', 'id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_cms_post_revisions');
    }
};
