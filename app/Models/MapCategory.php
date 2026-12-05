<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MapCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'map_region_id',
        'hoyolab_label_id',
        'parent_hoyolab_id',
        'name',
        'icon_url',
        'depth',
        'is_exploration',
        'sort_order',
        'marker_count',
    ];

    protected $casts = [
        'map_region_id'     => 'integer',
        'hoyolab_label_id'  => 'integer',
        'parent_hoyolab_id' => 'integer',
        'depth'             => 'integer',
        'is_exploration'    => 'boolean',
        'sort_order'        => 'integer',
        'marker_count'      => 'integer',
    ];

    public function region(): BelongsTo
    {
        return $this->belongsTo(MapRegion::class, 'map_region_id');
    }
}
