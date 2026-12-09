<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $specs = [
            'articles' => [
                ['cols' => ['deleted_at', 'city_id', 'status', 'published_at'], 'name' => 'idx_articles_deleted_city_status_pub'],
                ['cols' => ['status', 'section', 'published_at'], 'name' => 'idx_articles_status_section_pub'],
            ],
            'people' => [
                ['cols' => ['deleted_at', 'city_id', 'status', 'type', 'sort_order'], 'name' => 'idx_people_deleted_city_status_type'],
            ],
            'brands' => [
                ['cols' => ['city_id', 'is_active', 'sort_order'], 'name' => 'idx_brands_city_active_sort'],
            ],
            'categories' => [
                ['cols' => ['city_id', 'is_active', 'show_in_menu', 'sort_order'], 'name' => 'idx_categories_city_active_menu'],
            ],
            'cities' => [
                ['cols' => ['is_active', 'show_in_nav', 'sort_order'], 'name' => 'idx_cities_active_nav_sort'],
                ['cols' => ['is_active', 'show_on_home', 'home_sort_order'], 'name' => 'idx_cities_active_home_sort'],
            ],
            'magazine_editions' => [
                ['cols' => ['city_id', 'is_active', 'published_date'], 'name' => 'idx_magazines_city_active_pub'],
            ],
            'navigation_items' => [
                ['cols' => ['group', 'is_active', 'sort_order'], 'name' => 'idx_nav_items_group_active_sort'],
            ],
            'custom_pages' => [
                ['cols' => ['is_active', 'scope', 'city_id'], 'name' => 'idx_custom_pages_active_scope_city'],
            ],
            'nominations' => [
                ['cols' => ['deleted_at', 'status', 'submitted_at'], 'name' => 'idx_nominations_deleted_status_sub'],
            ],
        ];

        foreach ($specs as $tableName => $indexes) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }
            Schema::table($tableName, function (Blueprint $table) use ($tableName, $indexes): void {
                foreach ($indexes as $idx) {
                    if (Schema::hasColumns($tableName, $idx['cols']) && !Schema::hasIndex($tableName, $idx['name'])) {
                        $table->index($idx['cols'], $idx['name']);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        $drops = [
            'articles' => ['idx_articles_deleted_city_status_pub', 'idx_articles_status_section_pub'],
            'people' => ['idx_people_deleted_city_status_type'],
            'brands' => ['idx_brands_city_active_sort'],
            'categories' => ['idx_categories_city_active_menu'],
            'cities' => ['idx_cities_active_nav_sort', 'idx_cities_active_home_sort'],
            'magazine_editions' => ['idx_magazines_city_active_pub'],
            'navigation_items' => ['idx_nav_items_group_active_sort'],
            'custom_pages' => ['idx_custom_pages_active_scope_city'],
            'nominations' => ['idx_nominations_deleted_status_sub'],
        ];

        foreach ($drops as $tableName => $names) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }
            Schema::table($tableName, function (Blueprint $table) use ($tableName, $names): void {
                foreach ($names as $name) {
                    if (Schema::hasIndex($tableName, $name)) {
                        $table->dropIndex($name);
                    }
                }
            });
        }
    }
};
