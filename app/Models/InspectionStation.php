<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InspectionStation extends Model
{
    protected $table = 'inspection_stations';

    public $timestamps = false;

    protected $fillable = [
        'carton_id',
        'station_no',
        'station_name',
        'status',
        'cam1_image_path',
        'cam2_image_path',
        'captured_at',
    ];

    protected $casts = [
        'station_no' => 'integer',
        'captured_at' => 'datetime',
    ];

    public function carton(): BelongsTo
    {
        return $this->belongsTo(InspectionCarton::class, 'carton_id', 'id');
    }

    public function defects(): HasMany
    {
        return $this->hasMany(InspectionDefect::class, 'station_id', 'id')
            ->orderBy('id');
    }
}
