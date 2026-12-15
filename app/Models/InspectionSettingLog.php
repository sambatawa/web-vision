<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InspectionSettingLog extends Model
{
    protected $table = 'inspection_setting_logs';

    public $timestamps = false;

    protected $fillable = [
        'actor_name',
        'actor_role',
        'category',
        'changes',
        'changed_at',
    ];

    protected $casts = [
        'changes' => 'array',
        'changed_at' => 'datetime',
    ];
}
