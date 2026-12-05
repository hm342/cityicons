<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('page_sections')) {
            Schema::create('page_sections', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('page_id')->nullable()->constrained('custom_pages')->cascadeOnDelete();
                $table->string('section_key', 60)->nullable();
                $table->string('section_type', 40)->default('articles_grid');
                $table->string('title', 180)->nullable();
                $table->string('subtitle', 500)->nullable();
                $table->string('layout', 40)->default('4col');
                $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
                $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
                $table->json('target_city_ids')->nullable();
                $table->foreignId('article_id')->nullable()->constrained('articles')->nullOnDelete();
                $table->string('article_type', 40)->nullable();
                $table->string('person_type', 30)->nullable();
                $table->string('sort_by', 30)->default('latest');
                $table->unsignedInteger('items_limit')->default(4);
                $table->string('background_tone', 30)->default('default');
                $table->string('cta_label', 120)->nullable();
                $table->string('cta_url', 255)->nullable();
                $table->string('image_path')->nullable();
                $table->longText('body')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['page_id', 'is_active', 'sort_order'], 'page_sections_page_active_order_idx');
            });
        }

        if (Schema::hasTable('custom_pages')) {
            Schema::table('custom_pages', function (Blueprint $table): void {
                if (!Schema::hasColumn('custom_pages', 'layout')) {
                    $table->string('layout', 40)->default('4col')->after('items_limit');
                }
                if (!Schema::hasColumn('custom_pages', 'sort_by')) {
                    $table->string('sort_by', 30)->default('latest')->after('layout');
                }
                if (!Schema::hasColumn('custom_pages', 'meta_title')) {
                    $table->string('meta_title', 180)->nullable()->after('sort_by');
                }
                if (!Schema::hasColumn('custom_pages', 'meta_description')) {
                    $table->string('meta_description', 320)->nullable()->after('meta_title');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('page_sections');

        if (Schema::hasTable('custom_pages')) {
            Schema::table('custom_pages', function (Blueprint $table): void {
                foreach (['layout', 'sort_by', 'meta_title', 'meta_description'] as $col) {
                    if (Schema::hasColumn('custom_pages', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
