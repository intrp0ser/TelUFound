<?php

/** TelUFound - Removes the claim workflow and normalizes report statuses. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('items')
            ->where('status', 'dalam_proses_klaim')
            ->update(['status' => 'aktif']);

        DB::table('notifications')
            ->whereIn('type', [
                'App\\Notifications\\ClaimReceived',
                'App\\Notifications\\ClaimDecided',
            ])
            ->delete();

        Schema::dropIfExists('claims');
    }

    /**
     * Restore the historical claim table when rolling back.
     */
    public function down(): void
    {
        Schema::create('claims', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('item_id')->index();
            $table->foreignId('claimant_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('decider_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('evidence');
            $table->string('status', 24)->default('menunggu')->index();
            $table->text('decision_note')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->unique(['item_id', 'claimant_id']);
            $table->index(['status', 'created_at']);
        });
    }
};
