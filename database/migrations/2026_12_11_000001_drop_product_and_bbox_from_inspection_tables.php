<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('inspection_cartons') && Schema::hasColumn('inspection_cartons', 'product')) {
            Schema::table('inspection_cartons', function (Blueprint $table) {
                $table->dropColumn('product');
            });
        }

        if (Schema::hasTable('inspection_defects')) {
            $bboxColumns = array_values(array_filter(
                ['bbox_x', 'bbox_y', 'bbox_w', 'bbox_h'],
                fn (string $col) => Schema::hasColumn('inspection_defects', $col)
            ));

            if (count($bboxColumns) > 0) {
                Schema::table('inspection_defects', function (Blueprint $table) use ($bboxColumns) {
                    $table->dropColumn($bboxColumns);
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('inspection_cartons') && ! Schema::hasColumn('inspection_cartons', 'product')) {
            Schema::table('inspection_cartons', function (Blueprint $table) {
                $table->string('product', 120)->default('')->after('id');
            });
        }

        if (Schema::hasTable('inspection_defects')) {
            Schema::table('inspection_defects', function (Blueprint $table) {
                if (! Schema::hasColumn('inspection_defects', 'bbox_x')) {
                    $table->unsignedInteger('bbox_x')->default(20)->after('confidence');
                }
                if (! Schema::hasColumn('inspection_defects', 'bbox_y')) {
                    $table->unsignedInteger('bbox_y')->default(20)->after('bbox_x');
                }
                if (! Schema::hasColumn('inspection_defects', 'bbox_w')) {
                    $table->unsignedInteger('bbox_w')->default(50)->after('bbox_y');
                }
                if (! Schema::hasColumn('inspection_defects', 'bbox_h')) {
                    $table->unsignedInteger('bbox_h')->default(50)->after('bbox_w');
                }
            });
        }
    }
};
