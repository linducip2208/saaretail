<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Landing analytics & lead attribution (v2.41.0):
 * - kolom UTM/referrer/landing page/visitor pada saas_leads;
 * - tabel event landing (page_view, lead_submit) untuk funnel konversi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('saas_leads', function (Blueprint $table) {
            $table->string('utm_source', 120)->nullable();
            $table->string('utm_medium', 120)->nullable();
            $table->string('utm_campaign', 160)->nullable();
            $table->string('utm_term', 160)->nullable();
            $table->string('utm_content', 160)->nullable();
            $table->string('referrer', 500)->nullable();
            $table->string('landing_page', 255)->nullable();
            $table->string('visitor_id', 64)->nullable()->index();
        });

        Schema::create('saas_landing_events', function (Blueprint $table) {
            $table->id();
            $table->string('visitor_id', 64)->index();
            $table->string('event', 30)->default('page_view'); // page_view | lead_submit
            $table->string('path', 255);
            $table->string('url', 1000)->nullable();
            $table->string('referrer', 500)->nullable();
            $table->string('utm_source', 120)->nullable();
            $table->string('utm_medium', 120)->nullable();
            $table->string('utm_campaign', 160)->nullable();
            $table->string('utm_term', 160)->nullable();
            $table->string('utm_content', 160)->nullable();
            $table->unsignedBigInteger('lead_id')->nullable()->index();
            $table->string('meta', 500)->nullable();
            $table->timestamps();
            $table->index(['event', 'created_at']);
            $table->index(['created_at', 'visitor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_landing_events');
        Schema::table('saas_leads', function (Blueprint $table) {
            $table->dropIndex(['visitor_id']);
            $table->dropColumn([
                'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content',
                'referrer', 'landing_page', 'visitor_id',
            ]);
        });
    }
};
