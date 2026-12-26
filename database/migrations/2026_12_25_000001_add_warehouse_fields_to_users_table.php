<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('operator')->after('password');
            $table->string('position', 100)->default('Operator Line')->after('role');
            $table->string('shift', 60)->default('Shift 1 (07:00 - 15:00)')->after('position');
            $table->boolean('is_active')->default(true)->after('shift');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'position', 'shift', 'is_active']);
        });
    }
};
