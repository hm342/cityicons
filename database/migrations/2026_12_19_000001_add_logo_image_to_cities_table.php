<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cities') && !Schema::hasColumn('cities', 'logo_image')) {
            Schema::table('cities', function (Blueprint $table): void {
                $table->string('logo_image', 500)->nullable()->after('hero_image');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('cities') && Schema::hasColumn('cities', 'logo_image')) {
            Schema::table('cities', function (Blueprint $table): void {
                $table->dropColumn('logo_image');
            });
        }
    }
};
