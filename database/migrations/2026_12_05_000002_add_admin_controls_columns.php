<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('cities', function (Blueprint $table): void {
            $table->boolean('show_in_nav')->default(true)->after('is_active');
            $table->boolean('show_on_home')->default(false)->after('show_in_nav');
            $table->string('home_layout', 20)->default('grid')->after('show_on_home');
            $table->boolean('is_flagship')->default(false)->after('home_layout');
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->text('description')->nullable()->after('color');
            $table->boolean('is_active')->default(true)->after('sort_order');
        });

        Schema::table('articles', function (Blueprint $table): void {
            $table->timestamp('notified_at')->nullable()->after('published_at');
        });

        Schema::table('subscribers', function (Blueprint $table): void {
            $table->string('unsubscribe_token', 64)->nullable()->unique()->after('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cities', function (Blueprint $table): void {
            $table->dropColumn(['show_in_nav', 'show_on_home', 'home_layout', 'is_flagship']);
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->dropColumn(['description', 'is_active']);
        });

        Schema::table('articles', function (Blueprint $table): void {
            $table->dropColumn('notified_at');
        });

        Schema::table('subscribers', function (Blueprint $table): void {
            $table->dropUnique(['unsubscribe_token']);
            $table->dropColumn('unsubscribe_token');
        });
    }
};
