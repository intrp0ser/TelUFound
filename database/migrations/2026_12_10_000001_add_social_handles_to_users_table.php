<?php

/** TelUFound - Adds public Instagram and Line contact handles to users. */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('instagram_username', 30)->nullable()->after('phone');
            $table->string('line_id', 32)->nullable()->after('instagram_username');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['instagram_username', 'line_id']);
        });
    }
};
