<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mapping eksplisit cabang (outlet) -> produk yang dipakai cabang tersebut.
 * Disimpan di database tenant (operasional), bukan central.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outlet_products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('outlet_id');
            $table->string('product_slug', 60);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['outlet_id', 'product_slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outlet_products');
    }
};
