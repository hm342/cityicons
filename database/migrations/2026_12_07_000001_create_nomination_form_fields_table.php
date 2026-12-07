<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nomination_form_fields', function (Blueprint $table): void {
            $table->id();
            $table->string('field_key', 80)->unique();
            $table->string('label', 255);
            $table->string('type', 40)->default('text'); // text, textarea, select, email, tel, url, file, checkbox
            $table->string('section_title', 120)->nullable();
            $table->string('placeholder', 255)->nullable();
            $table->string('helper_text', 500)->nullable();
            $table->json('options')->nullable();
            $table->boolean('is_required')->default(false);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_core')->default(false);
            $table->string('width', 16)->default('full'); // full | half
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('nominations', function (Blueprint $table): void {
            if (!Schema::hasColumn('nominations', 'custom_answers')) {
                $table->json('custom_answers')->nullable()->after('admin_notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('nominations', function (Blueprint $table): void {
            if (Schema::hasColumn('nominations', 'custom_answers')) {
                $table->dropColumn('custom_answers');
            }
        });

        Schema::dropIfExists('nomination_form_fields');
    }
};
