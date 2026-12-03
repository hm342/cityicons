<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Fix hardcoded 'in-bhavnagar' in article type enum.
     * Replace with generic 'in-city' that works for any city.
     */
    public function up(): void
    {
        // First, update any existing 'in-bhavnagar' records to 'in-city'
        DB::table('articles')
            ->where('type', 'in-bhavnagar')
            ->update(['type' => 'in-city']);

        // Change enum to use generic 'in-city' instead of city-specific value
        Schema::table('articles', function (Blueprint $table) {
            // MySQL: modify enum column
            $table->enum('type', ['article', 'story', 'in-city', 'the-list'])
                ->default('article')
                ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert: change 'in-city' back to 'in-bhavnagar'
        DB::table('articles')
            ->where('type', 'in-city')
            ->update(['type' => 'in-bhavnagar']);

        Schema::table('articles', function (Blueprint $table) {
            $table->enum('type', ['article', 'story', 'in-bhavnagar', 'the-list'])
                ->default('article')
                ->change();
        });
    }
};