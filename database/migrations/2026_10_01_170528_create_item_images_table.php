<?php

/** TelUFound - Public, private, and derived image metadata schema. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('item_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->string('public_path');
            $table->string('thumbnail_path');
            $table->string('private_path');
            $table->string('perceptual_hash', 64)->nullable()->index();
            $table->json('color_histogram')->nullable();
            $table->json('redactions')->nullable();
            $table->unsignedBigInteger('original_bytes');
            $table->unsignedBigInteger('processed_bytes');
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('item_images');
    }
};
