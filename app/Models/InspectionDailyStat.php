<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InspectionDailyStat extends Model
{
    protected $table = 'inspection_daily_stats';

    protected $primaryKey = 'stat_date';

    public $incrementing = false;

    protected $keyType = 'string';

    const CREATED_AT = null;

    protected $fillable = [
        'stat_date',
        'pass_carton_count',
    ];

    protected $casts = [
        'pass_carton_count' => 'integer',
    ];
}
