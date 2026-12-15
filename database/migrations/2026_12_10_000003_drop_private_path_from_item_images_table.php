<?php

/** TelUFound - Removes private unredacted photo storage metadata. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('item_images', function (Blueprint $table): void {
            $table->dropColumn('private_path');
        });
    }

    public function down(): void
    {
        Schema::table('item_images', function (Blueprint $table): void {
            $table->string('private_path')->nullable();
        });
    }
};
