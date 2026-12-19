<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat revisi halaman CMS pusat. Restore tidak menghapus riwayat:
 * isi revisi lama disalin ke halaman lalu dibuat revisi baru.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('saas_cms_page_revisions')) {
            Schema::create('saas_cms_page_revisions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('page_id');
                $table->foreign('page_id')->references('id')->on('saas_cms_pages')->cascadeOnDelete();
                $table->string('title');
                $table->text('content')->nullable();
                $table->string('cover_image_url', 500)->nullable();
                $table->string('template', 40)->default('default');
                $table->string('author_name', 120)->nullable();
                $table->text('tags')->nullable();
                $table->string('meta_title', 190)->nullable();
                $table->string('meta_description', 500)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('show_in_menu')->default(false);
                $table->unsignedBigInteger('changed_by_saas_user_id')->nullable();
                $table->timestamps();
                $table->index(['page_id', 'id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_cms_page_revisions');
    }
};
