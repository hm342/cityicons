<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('people', function (Blueprint $table): void {
            if (!Schema::hasColumn('people', 'show_in_hero')) {
                $table->boolean('show_in_hero')->default(false)->after('is_featured');
                $table->index(['status', 'show_in_hero'], 'idx_people_status_hero');
            }
            if (!Schema::hasColumn('people', 'hero_image')) {
                $table->string('hero_image', 500)->nullable()->after('portrait_image');
            }
        });
    }

    public function down(): void
    {
        Schema::table('people', function (Blueprint $table): void {
            if (Schema::hasColumn('people', 'show_in_hero')) {
                $table->dropIndex('idx_people_status_hero');
                $table->dropColumn('show_in_hero');
            }
            if (Schema::hasColumn('people', 'hero_image')) {
                $table->dropColumn('hero_image');
            }
        });
    }
};
