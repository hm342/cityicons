<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custom_pages', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('subtitle', 500)->nullable();
            $table->string('scope', 20)->default('national'); // national, city, all
            $table->foreignId('city_id')->nullable()->constrained('cities')->cascadeOnDelete();
            $table->string('content_type', 40)->default('custom_html'); // custom_html, articles_category, articles_city, people_directory, mixed_blocks
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->json('target_city_ids')->nullable();
            $table->string('person_type', 20)->nullable(); // all, icon, rising
            $table->string('hero_image')->nullable();
            $table->longText('body')->nullable();
            $table->unsignedInteger('items_limit')->default(12);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('cities', function (Blueprint $table): void {
            $table->json('page_sections')->nullable()->after('is_flagship');
            $table->unsignedInteger('home_sort_order')->default(0)->after('sort_order');
        });

        Schema::table('navigation_items', function (Blueprint $table): void {
            $table->foreignId('page_id')->nullable()->after('category_id')->constrained('custom_pages')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('navigation_items', function (Blueprint $table): void {
            $table->dropForeign(['page_id']);
            $table->dropColumn('page_id');
        });

        Schema::table('cities', function (Blueprint $table): void {
            $table->dropColumn(['page_sections', 'home_sort_order']);
        });

        Schema::dropIfExists('custom_pages');
    }
};
