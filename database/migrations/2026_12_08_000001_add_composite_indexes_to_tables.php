<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('articles')) {
            Schema::table('articles', function (Blueprint $table): void {
                if (!Schema::hasIndex('articles', 'idx_articles_city_status_pub')) {
                    $table->index(['city_id', 'status', 'published_at'], 'idx_articles_city_status_pub');
                }
            });
        }

        if (Schema::hasTable('people')) {
            Schema::table('people', function (Blueprint $table): void {
                if (!Schema::hasIndex('people', 'idx_people_city_status_type_sort')) {
                    $table->index(['city_id', 'status', 'type', 'sort_order'], 'idx_people_city_status_type_sort');
                }
            });
        }

        if (Schema::hasTable('ad_banners')) {
            Schema::table('ad_banners', function (Blueprint $table): void {
                if (!Schema::hasIndex('ad_banners', 'idx_ad_banners_active_city_placement')) {
                    $table->index(['is_active', 'city_id', 'placement'], 'idx_ad_banners_active_city_placement');
                }
            });
        }

        if (Schema::hasTable('subscribers')) {
            Schema::table('subscribers', function (Blueprint $table): void {
                if (!Schema::hasIndex('subscribers', 'idx_subscribers_active_city')) {
                    $table->index(['is_active', 'city_id'], 'idx_subscribers_active_city');
                }
            });
        }

        if (Schema::hasTable('inquiries')) {
            Schema::table('inquiries', function (Blueprint $table): void {
                if (!Schema::hasIndex('inquiries', 'idx_inquiries_status_city')) {
                    $table->index(['status', 'city_id'], 'idx_inquiries_status_city');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('articles') && Schema::hasIndex('articles', 'idx_articles_city_status_pub')) {
            Schema::table('articles', fn (Blueprint $table) => $table->dropIndex('idx_articles_city_status_pub'));
        }
        if (Schema::hasTable('people') && Schema::hasIndex('people', 'idx_people_city_status_type_sort')) {
            Schema::table('people', fn (Blueprint $table) => $table->dropIndex('idx_people_city_status_type_sort'));
        }
        if (Schema::hasTable('ad_banners') && Schema::hasIndex('ad_banners', 'idx_ad_banners_active_city_placement')) {
            Schema::table('ad_banners', fn (Blueprint $table) => $table->dropIndex('idx_ad_banners_active_city_placement'));
        }
        if (Schema::hasTable('subscribers') && Schema::hasIndex('subscribers', 'idx_subscribers_active_city')) {
            Schema::table('subscribers', fn (Blueprint $table) => $table->dropIndex('idx_subscribers_active_city'));
        }
        if (Schema::hasTable('inquiries') && Schema::hasIndex('inquiries', 'idx_inquiries_status_city')) {
            Schema::table('inquiries', fn (Blueprint $table) => $table->dropIndex('idx_inquiries_status_city'));
        }
    }
};
