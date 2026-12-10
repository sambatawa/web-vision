<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InspectionCounter extends Model
{
    protected $table = 'inspection_counters';

    public $incrementing = false;

    const CREATED_AT = null;

    protected $fillable = [
        'id',
        'pass_carton_count',
    ];

    protected $casts = [
        'pass_carton_count' => 'integer',
    ];
}
