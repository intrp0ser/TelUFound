<?php

/** TelUFound - Lost and found report schema. */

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
        Schema::create('items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 16)->index();
            $table->string('status', 32)->default('aktif')->index();
            $table->string('category', 40)->index();
            $table->string('title', 150);
            $table->text('description');
            $table->string('primary_color', 60)->nullable();
            $table->string('location', 100)->index();
            $table->string('location_detail', 255)->nullable();
            $table->timestamp('occurred_at')->index();
            $table->text('storage_location')->nullable();
            $table->string('verification_question', 255)->nullable();
            $table->boolean('is_hidden')->default(false)->index();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['type', 'status', 'category']);
            $table->index(['location', 'occurred_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
