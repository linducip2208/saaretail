<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * POS Apotek: master interaksi obat + flag recall batch (batch ditarik tidak
 * boleh dipakai FEFO/dispensing).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drug_interactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->foreignId('medicine_a_id')->constrained('medicines')->cascadeOnDelete();
            $table->foreignId('medicine_b_id')->constrained('medicines')->cascadeOnDelete();
            $table->string('severity', 20)->default('moderate'); // minor|moderate|major
            $table->string('note', 255)->nullable();
            $table->timestamps();
            $table->unique(['outlet_id', 'medicine_a_id', 'medicine_b_id']);
        });

        Schema::table('medicine_batches', function (Blueprint $table) {
            $table->timestamp('recalled_at')->nullable();
            $table->string('recall_reason', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('medicine_batches', function (Blueprint $table) {
            $table->dropColumn(['recalled_at', 'recall_reason']);
        });
        Schema::dropIfExists('drug_interactions');
    }
};
