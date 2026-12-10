<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InspectionCarton extends Model
{
    protected $table = 'inspection_cartons';

    public $incrementing = false;

    protected $keyType = 'string';

    const UPDATED_AT = null;

    protected $fillable = [
        'id',
        'product',
        'status',
        'inference_ms',
        'station_1',
        'station_2',
        'station_3',
        'station_4',
        'inspected_at',
    ];

    protected $casts = [
        'inference_ms' => 'integer',
        'inspected_at' => 'datetime',
    ];

    public function stations(): HasMany
    {
        return $this->hasMany(InspectionStation::class, 'carton_id', 'id')
            ->orderBy('station_no');
    }

    public function defects(): HasMany
    {
        return $this->hasMany(InspectionDefect::class, 'carton_id', 'id')
            ->orderBy('id');
    }
}
