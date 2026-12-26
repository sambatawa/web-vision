<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nik', 50)->nullable()->unique()->after('name');
        });

        $users = DB::table('users')->get();
        foreach ($users as $user) {
            if (! $user->nik) {
                $prefix = ($user->role ?? 'operator') === 'admin' ? 'ADM' : 'OPR';
                $generated = $prefix.str_pad((string) $user->id, 3, '0', STR_PAD_LEFT);
                DB::table('users')->where('id', $user->id)->update(['nik' => $generated]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['nik']);
            $table->dropColumn('nik');
        });
    }
};
