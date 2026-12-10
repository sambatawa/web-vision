<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InspectionSetting extends Model
{
    protected $table = 'inspection_settings';

    public $incrementing = false;

    const CREATED_AT = null;

    protected $fillable = [
        'id',
        'operator_name',
        'operator_role',
        'active_shift',
        'notify_on_fail',
        'notify_sound',
        'notify_storage_low',
        'storage_warn_threshold',
        'storage_total_gb',
        'storage_used_gb',
    ];

    protected $casts = [
        'notify_on_fail' => 'boolean',
        'notify_sound' => 'boolean',
        'notify_storage_low' => 'boolean',
        'storage_warn_threshold' => 'integer',
        'storage_total_gb' => 'float',
        'storage_used_gb' => 'float',
    ];
}
