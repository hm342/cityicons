<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `subscribers` MODIFY `source` VARCHAR(40) NOT NULL DEFAULT 'footer'");
        }
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `subscribers` MODIFY `source` ENUM('homepage', 'article', 'nominate', 'footer', 'other') NOT NULL DEFAULT 'footer'");
        }
    }
};
