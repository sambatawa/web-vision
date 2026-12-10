<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('inspection_counters')) {
            Schema::create('inspection_counters', function (Blueprint $table) {
                $table->unsignedTinyInteger('id')->primary()->default(1);
                $table->unsignedInteger('pass_carton_count')->default(0);
                $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('inspection_daily_stats')) {
            Schema::create('inspection_daily_stats', function (Blueprint $table) {
                $table->date('stat_date')->primary();
                $table->unsignedInteger('pass_carton_count')->default(0);
                $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('inspection_cartons')) {
            Schema::create('inspection_cartons', function (Blueprint $table) {
                $table->string('id', 32)->primary();
                $table->string('product', 120);
                $table->enum('status', ['FAIL'])->default('FAIL');
                $table->unsignedInteger('inference_ms')->default(40);
                $table->enum('station_1', ['PASS', 'FAIL'])->default('PASS');
                $table->enum('station_2', ['PASS', 'FAIL'])->default('PASS');
                $table->enum('station_3', ['PASS', 'FAIL'])->default('PASS');
                $table->enum('station_4', ['PASS', 'FAIL'])->default('PASS');
                $table->dateTime('inspected_at');
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('inspection_stations')) {
            Schema::create('inspection_stations', function (Blueprint $table) {
                $table->increments('id');
                $table->string('carton_id', 32);
                $table->unsignedTinyInteger('station_no');
                $table->string('station_name', 60);
                $table->enum('status', ['PASS', 'FAIL'])->default('PASS');
                $table->string('cam1_image_path', 255)->nullable();
                $table->string('cam2_image_path', 255)->nullable();
                $table->dateTime('captured_at');

                $table->unique(['carton_id', 'station_no'], 'uq_carton_station');
                $table->index('carton_id', 'idx_stations_carton_id');
                $table->foreign('carton_id', 'fk_stations_carton')
                    ->references('id')
                    ->on('inspection_cartons')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        if (! Schema::hasTable('inspection_defects')) {
            Schema::create('inspection_defects', function (Blueprint $table) {
                $table->increments('id');
                $table->string('carton_id', 32);
                $table->unsignedInteger('station_id');
                $table->unsignedTinyInteger('station_no');
                $table->string('defect_class', 100);
                $table->enum('camera', ['CAM 1', 'CAM 2']);
                $table->decimal('confidence', 4, 2);
                $table->unsignedInteger('bbox_x')->default(20);
                $table->unsignedInteger('bbox_y')->default(20);
                $table->unsignedInteger('bbox_w')->default(50);
                $table->unsignedInteger('bbox_h')->default(50);

                $table->index('carton_id', 'idx_defects_carton_id');
                $table->index('station_id', 'idx_defects_station_id');
                $table->index('defect_class', 'idx_defects_class');

                $table->foreign('carton_id', 'fk_defects_carton')
                    ->references('id')
                    ->on('inspection_cartons')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
                $table->foreign('station_id', 'fk_defects_station')
                    ->references('id')
                    ->on('inspection_stations')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        if (! Schema::hasTable('inspection_settings')) {
            Schema::create('inspection_settings', function (Blueprint $table) {
                $table->unsignedTinyInteger('id')->primary()->default(1);
                $table->string('operator_name', 100)->default('Inas Samara');
                $table->string('operator_role', 100)->default('Carton Vision Line');
                $table->string('active_shift', 60)->default('Shift 1 (07:00 - 15:00)');
                $table->boolean('notify_on_fail')->default(true);
                $table->boolean('notify_sound')->default(true);
                $table->boolean('notify_storage_low')->default(true);
                $table->unsignedTinyInteger('storage_warn_threshold')->default(85);
                $table->decimal('storage_total_gb', 6, 2)->default(32.00);
                $table->decimal('storage_used_gb', 6, 2)->default(28.40);
                $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inspection_defects');
        Schema::dropIfExists('inspection_stations');
        Schema::dropIfExists('inspection_cartons');
        Schema::dropIfExists('inspection_daily_stats');
        Schema::dropIfExists('inspection_counters');
        Schema::dropIfExists('inspection_settings');
    }
};
