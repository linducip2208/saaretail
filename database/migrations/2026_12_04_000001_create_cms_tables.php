<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// CMS White Label tables. Guards keep `migrate` green on drifted DBs
// (repo convention: Schema::create is idempotent via hasTable).
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cms_categories')) {
            Schema::create('cms_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->string('description')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('cms_pages')) {
            Schema::create('cms_pages', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('slug')->unique();
                $table->text('excerpt')->nullable();
                $table->longText('content');
                $table->string('status')->default('draft');
                $table->timestamp('published_at')->nullable();
                $table->string('seo_title')->nullable();
                $table->text('seo_description')->nullable();
                $table->string('og_image')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
                $table->softDeletes();
                $table->index(['status', 'published_at']);
            });
        }

        if (! Schema::hasTable('cms_articles')) {
            Schema::create('cms_articles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('category_id')->nullable()->constrained('cms_categories')->nullOnDelete();
                $table->string('title');
                $table->string('slug')->unique();
                $table->text('excerpt')->nullable();
                $table->longText('content');
                $table->string('cover')->nullable();
                $table->string('status')->default('draft');
                $table->timestamp('published_at')->nullable();
                $table->string('seo_title')->nullable();
                $table->text('seo_description')->nullable();
                $table->string('og_image')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
                $table->softDeletes();
                $table->index(['status', 'published_at']);
            });
        }

        if (! Schema::hasTable('cms_banners')) {
            Schema::create('cms_banners', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('subtitle')->nullable();
                $table->string('image');
                $table->string('link_url')->nullable();
                $table->string('position')->default('hero');
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->timestamps();
                $table->index(['position', 'is_active']);
            });
        }

        if (! Schema::hasTable('cms_menus')) {
            Schema::create('cms_menus', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('location')->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('cms_menu_items')) {
            Schema::create('cms_menu_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('menu_id')->constrained('cms_menus')->cascadeOnDelete();
                $table->foreignId('parent_id')->nullable()->constrained('cms_menu_items')->cascadeOnDelete();
                $table->string('label');
                $table->string('url');
                $table->string('target')->default('_self');
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->index(['menu_id', 'is_active']);
            });
        }

        if (! Schema::hasTable('cms_media')) {
            Schema::create('cms_media', function (Blueprint $table) {
                $table->id();
                $table->string('filename');
                $table->string('path')->unique();
                $table->string('disk')->default('public');
                $table->string('mime')->nullable();
                $table->unsignedBigInteger('size')->default(0);
                $table->unsignedInteger('width')->nullable();
                $table->unsignedInteger('height')->nullable();
                $table->string('folder')->default('general');
                $table->string('alt')->nullable();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['folder', 'mime']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_menu_items');
        Schema::dropIfExists('cms_menus');
        Schema::dropIfExists('cms_media');
        Schema::dropIfExists('cms_banners');
        Schema::dropIfExists('cms_articles');
        Schema::dropIfExists('cms_pages');
        Schema::dropIfExists('cms_categories');
    }
};
