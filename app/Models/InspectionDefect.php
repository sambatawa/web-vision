<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InspectionDefect extends Model
{
    protected $table = 'inspection_defects';

    public $timestamps = false;

    protected $fillable = [
        'carton_id',
        'station_id',
        'station_no',
        'defect_class',
        'camera',
        'confidence',
    ];

    protected $casts = [
        'station_id' => 'integer',
        'station_no' => 'integer',
        'confidence' => 'float',
    ];

    public function carton(): BelongsTo
    {
        return $this->belongsTo(InspectionCarton::class, 'carton_id', 'id');
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(InspectionStation::class, 'station_id', 'id');
    }
}
