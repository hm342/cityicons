<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('nominations') && !Schema::hasIndex('nominations', 'uniq_nominations_converted_person')) {
            Schema::table('nominations', function (Blueprint $table): void {
                $table->unique('converted_to_person_id', 'uniq_nominations_converted_person');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('nominations') && Schema::hasIndex('nominations', 'uniq_nominations_converted_person')) {
            Schema::table('nominations', function (Blueprint $table): void {
                $table->dropUnique('uniq_nominations_converted_person');
            });
        }
    }
};
