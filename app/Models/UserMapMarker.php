<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserMapMarker extends Model
{
    use HasFactory;

    protected $fillable = [
        'game_account_id',
        'map_region_id',
        'hoyolab_point_id',
        'is_found',
        'notes',
        'found_at',
    ];

    protected $casts = [
        'game_account_id'  => 'integer',
        'map_region_id'    => 'integer',
        'hoyolab_point_id' => 'integer',
        'is_found'         => 'boolean',
        'found_at'         => 'datetime',
    ];

    public function gameAccount(): BelongsTo
    {
        return $this->belongsTo(GameAccount::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(MapRegion::class, 'map_region_id');
    }
}
