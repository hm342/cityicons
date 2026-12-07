<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ad_banners', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->string('brand_name', 120);
            $table->string('caption', 180)->nullable();
            $table->string('cta_label', 60)->default('Explore');
            $table->string('image_one', 255)->nullable();
            $table->string('image_two', 255)->nullable();
            $table->string('logo_image', 255)->nullable();
            $table->string('target_url', 500)->nullable();
            $table->boolean('open_in_new_tab')->default(false);
            $table->string('placement', 40)->default('all')->index(); // all | home | city
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedBigInteger('clicks_count')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_banners');
    }
};
