<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SpiralAbyssSchedule extends Model
{
    use HasFactory;

    protected $table = 'spiral_abyss_schedules';

    protected $fillable = [
        'period_name',
        'version',
        'start_date',
        'end_date',
        'blessing_name',
        'blessing_desc',
        'floors_data',
        'is_active',
        'source',
    ];

    protected $casts = [
        'start_date'  => 'date',
        'end_date'    => 'date',
        'floors_data' => 'array',
        'is_active'   => 'boolean',
    ];

    public function getDaysRemainingAttribute(): ?int
    {
        if (!$this->end_date) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->end_date->startOfDay(), false);
    }
}
