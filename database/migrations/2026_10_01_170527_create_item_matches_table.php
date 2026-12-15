<?php

/** TelUFound - Persisted heuristic item matching candidates. */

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
        Schema::create('item_matches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('source_item_id')->constrained('items')->cascadeOnDelete();
            $table->foreignId('candidate_item_id')->constrained('items')->cascadeOnDelete();
            $table->decimal('score', 5, 4)->index();
            $table->json('algorithm_data')->nullable();
            $table->timestamps();

            $table->unique(['source_item_id', 'candidate_item_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('item_matches');
    }
};
