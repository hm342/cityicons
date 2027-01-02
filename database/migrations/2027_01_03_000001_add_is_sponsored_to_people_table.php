<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('people') && !Schema::hasColumn('people', 'is_sponsored')) {
            Schema::table('people', function (Blueprint $table): void {
                $table->boolean('is_sponsored')->default(false)->after('is_featured');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('people') && Schema::hasColumn('people', 'is_sponsored')) {
            Schema::table('people', function (Blueprint $table): void {
                $table->dropColumn('is_sponsored');
            });
        }
    }
};
