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
        'bbox_x',
        'bbox_y',
        'bbox_w',
        'bbox_h',
    ];

    protected $casts = [
        'station_id' => 'integer',
        'station_no' => 'integer',
        'confidence' => 'float',
        'bbox_x' => 'integer',
        'bbox_y' => 'integer',
        'bbox_w' => 'integer',
        'bbox_h' => 'integer',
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
