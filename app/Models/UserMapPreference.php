<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserMapPreference extends Model
{
    use HasFactory;

    protected $fillable = [
        'game_account_id',
        'map_region_id',
        'selected_area_id',
        'active_label_ids',
        'tab_mode',
        'hide_found',
        'show_anchors',
        'altitude_filter',
        'show_layer_badges',
        'enable_clustering',
    ];

    protected $casts = [
        'game_account_id'   => 'integer',
        'map_region_id'     => 'integer',
        'selected_area_id'  => 'integer',
        'active_label_ids'  => 'array',
        'hide_found'        => 'boolean',
        'show_anchors'      => 'boolean',
        'show_layer_badges' => 'boolean',
        'enable_clustering' => 'boolean',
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
