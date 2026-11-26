<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpiralAbyssRecord extends Model
{
    use HasFactory;

    protected $table = 'spiral_abyss_records';

    protected $fillable = [
        'game_account_id',
        'season',
        'schedule_type',
        'start_time',
        'end_time',
        'total_battles',
        'total_wins',
        'max_floor',
        'total_stars',
        'ranks_data',
        'floors_data',
        'synced_at',
    ];

    protected $casts = [
        'season'        => 'integer',
        'start_time'    => 'datetime',
        'end_time'      => 'datetime',
        'total_battles' => 'integer',
        'total_wins'    => 'integer',
        'total_stars'   => 'integer',
        'ranks_data'    => 'array',
        'floors_data'   => 'array',
        'synced_at'     => 'datetime',
    ];

    public function gameAccount(): BelongsTo
    {
        return $this->belongsTo(GameAccount::class, 'game_account_id');
    }
}
