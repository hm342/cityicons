<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquiries', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 32)->default('advertise')->index(); // advertise | contact
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->string('first_name', 120);
            $table->string('last_name', 120)->nullable();
            $table->string('email', 255);
            $table->string('company', 255)->nullable();
            $table->string('job_title', 255)->nullable();
            $table->string('country_or_city', 160)->nullable();
            $table->string('topic', 160)->nullable();
            $table->text('message');
            $table->boolean('opt_in_updates')->default(false);
            $table->string('status', 32)->default('new')->index(); // new | in_review | replied | archived
            $table->text('admin_notes')->nullable();
            $table->json('extra_data')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiries');
    }
};
