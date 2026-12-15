<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('inspection_setting_logs')) {
            Schema::create('inspection_setting_logs', function (Blueprint $table) {
                $table->increments('id');
                $table->string('actor_name', 100);
                $table->string('actor_role', 100)->nullable();
                $table->string('category', 40);
                $table->json('changes');
                $table->dateTime('changed_at');

                $table->index('changed_at', 'idx_setting_logs_changed_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inspection_setting_logs');
    }
};
