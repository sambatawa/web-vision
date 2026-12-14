<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('inspection_cartons')) {
            DB::statement("ALTER TABLE `inspection_cartons`
                MODIFY `station_1` ENUM('PASS', 'FAIL') NULL DEFAULT NULL,
                MODIFY `station_2` ENUM('PASS', 'FAIL') NULL DEFAULT NULL,
                MODIFY `station_3` ENUM('PASS', 'FAIL') NULL DEFAULT NULL,
                MODIFY `station_4` ENUM('PASS', 'FAIL') NULL DEFAULT NULL");
        }

        if (Schema::hasTable('inspection_stations')) {
            DB::statement("ALTER TABLE `inspection_stations`
                MODIFY `status` ENUM('PASS', 'FAIL') NULL DEFAULT NULL,
                MODIFY `captured_at` DATETIME NULL DEFAULT NULL");
        }

        foreach (['jobs', 'job_batches', 'failed_jobs', 'cache', 'cache_locks', 'password_reset_tokens'] as $unused) {
            Schema::dropIfExists($unused);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('inspection_cartons')) {
            DB::statement("UPDATE `inspection_cartons` SET
                `station_1` = COALESCE(`station_1`, 'PASS'),
                `station_2` = COALESCE(`station_2`, 'PASS'),
                `station_3` = COALESCE(`station_3`, 'PASS'),
                `station_4` = COALESCE(`station_4`, 'PASS')");
            DB::statement("ALTER TABLE `inspection_cartons`
                MODIFY `station_1` ENUM('PASS', 'FAIL') NOT NULL DEFAULT 'PASS',
                MODIFY `station_2` ENUM('PASS', 'FAIL') NOT NULL DEFAULT 'PASS',
                MODIFY `station_3` ENUM('PASS', 'FAIL') NOT NULL DEFAULT 'PASS',
                MODIFY `station_4` ENUM('PASS', 'FAIL') NOT NULL DEFAULT 'PASS'");
        }

        if (Schema::hasTable('inspection_stations')) {
            DB::statement("UPDATE `inspection_stations` SET `status` = COALESCE(`status`, 'PASS'), `captured_at` = COALESCE(`captured_at`, NOW())");
            DB::statement("ALTER TABLE `inspection_stations`
                MODIFY `status` ENUM('PASS', 'FAIL') NOT NULL DEFAULT 'PASS',
                MODIFY `captured_at` DATETIME NOT NULL");
        }
    }
};
