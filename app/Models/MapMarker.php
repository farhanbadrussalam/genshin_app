<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MapMarker extends Model
{
    use HasFactory;

    protected $fillable = [
        'map_region_id',
        'hoyolab_point_id',
        'hoyolab_label_id',
        'x_pos',
        'y_pos',
        'z_level',
        'icon_sign',
        'point_group_id',
        'floor_id',
        'area_id',
        'cached_content',
        'cached_img_url',
        'cached_video_url',
        'cached_lang',
        'detail_cached_at',
    ];

    protected $casts = [
        'map_region_id'    => 'integer',
        'hoyolab_point_id' => 'integer',
        'hoyolab_label_id' => 'integer',
        'x_pos'            => 'float',
        'y_pos'            => 'float',
        'z_level'          => 'integer',
        'icon_sign'        => 'integer',
        'point_group_id'   => 'integer',
        'floor_id'         => 'integer',
        'area_id'          => 'integer',
        'detail_cached_at' => 'datetime',
    ];

    public function region(): BelongsTo
    {
        return $this->belongsTo(MapRegion::class, 'map_region_id');
    }
}
