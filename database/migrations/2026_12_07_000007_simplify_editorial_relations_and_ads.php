<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('article_category')) {
            Schema::create('article_category', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
                $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
                $table->unique(['article_id', 'category_id']);
            });

            DB::table('articles')
                ->whereNotNull('category_id')
                ->orderBy('id')
                ->get(['id', 'category_id'])
                ->each(function ($row): void {
                    DB::table('article_category')->insertOrIgnore([
                        'article_id' => $row->id,
                        'category_id' => $row->category_id,
                    ]);
                });
        }

        if (!Schema::hasTable('category_person')) {
            Schema::create('category_person', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
                $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
                $table->unique(['person_id', 'category_id']);
            });

            DB::table('people')
                ->whereNotNull('category_id')
                ->orderBy('id')
                ->get(['id', 'category_id'])
                ->each(function ($row): void {
                    DB::table('category_person')->insertOrIgnore([
                        'person_id' => $row->id,
                        'category_id' => $row->category_id,
                    ]);
                });
        }

        Schema::table('ad_banners', function (Blueprint $table): void {
            if (!Schema::hasColumn('ad_banners', 'ad_type')) {
                $table->string('ad_type', 20)->default('advertise')->after('city_id');
            }
            if (!Schema::hasColumn('ad_banners', 'article_id')) {
                $table->foreignId('article_id')->nullable()->after('ad_type')->constrained('articles')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('ad_banners', function (Blueprint $table): void {
            if (Schema::hasColumn('ad_banners', 'article_id')) {
                $table->dropConstrainedForeignId('article_id');
            }
            if (Schema::hasColumn('ad_banners', 'ad_type')) {
                $table->dropColumn('ad_type');
            }
        });

        Schema::dropIfExists('category_person');
        Schema::dropIfExists('article_category');
    }
};
