<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite' && Schema::hasTable('subscribers')) {
            Schema::table('subscribers', function (Blueprint $table): void {
                $table->string('source', 40)->default('footer')->change();
            });
        }
    }

    public function down(): void
    {
        // Intentionally left reversible only on non-SQLite databases; existing 'advertise' rows may exist.
    }
};
