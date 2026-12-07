<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            if (!Schema::hasColumn('categories', 'show_in_menu')) {
                $table->boolean('show_in_menu')->default(false)->after('is_active');
            }
        });

        Schema::table('magazine_editions', function (Blueprint $table) {
            if (!Schema::hasColumn('magazine_editions', 'category_id')) {
                $table->foreignId('category_id')
                    ->nullable()
                    ->after('city_id')
                    ->constrained('categories')
                    ->nullOnDelete();
            }
        });

        Schema::table('articles', function (Blueprint $table) {
            if (!Schema::hasColumn('articles', 'pdf_path')) {
                $table->string('pdf_path')->nullable()->after('cover_image');
            }
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            if (Schema::hasColumn('articles', 'pdf_path')) {
                $table->dropColumn('pdf_path');
            }
        });

        Schema::table('magazine_editions', function (Blueprint $table) {
            if (Schema::hasColumn('magazine_editions', 'category_id')) {
                $table->dropConstrainedForeignId('category_id');
            }
        });

        Schema::table('categories', function (Blueprint $table) {
            if (Schema::hasColumn('categories', 'show_in_menu')) {
                $table->dropColumn('show_in_menu');
            }
        });
    }
};
