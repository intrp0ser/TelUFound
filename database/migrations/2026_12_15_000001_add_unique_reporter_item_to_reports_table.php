<?php

/** TelUFound - Prevents duplicate abuse reports from the same reporter for one item. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('reports')
            ->select('reporter_id', 'item_id', DB::raw('MIN(id) as keep_id'))
            ->whereNotNull('item_id')
            ->groupBy('reporter_id', 'item_id')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->each(function (object $row): void {
                DB::table('reports')
                    ->where('reporter_id', $row->reporter_id)
                    ->where('item_id', $row->item_id)
                    ->where('id', '<>', $row->keep_id)
                    ->delete();
            });

        Schema::table('reports', function (Blueprint $table): void {
            $table->unique(['reporter_id', 'item_id'], 'reports_reporter_item_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table): void {
            $table->dropUnique('reports_reporter_item_unique');
        });
    }
};
