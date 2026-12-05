<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('magazine_editions', function (Blueprint $table): void {
            $table->string('pdf_path')->nullable()->after('cover_image');
            $table->unsignedSmallInteger('page_count')->nullable()->after('pdf_path');
            $table->json('page_images')->nullable()->after('page_count');
        });
    }

    public function down(): void
    {
        Schema::table('magazine_editions', function (Blueprint $table): void {
            $table->dropColumn(['pdf_path', 'page_count', 'page_images']);
        });
    }
};
