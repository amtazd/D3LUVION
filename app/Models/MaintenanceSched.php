<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MaintenanceSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'date',
        'location',
        'status',
        'description',
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
    ];
}