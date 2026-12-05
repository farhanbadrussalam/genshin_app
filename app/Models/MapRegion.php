<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MapRegion extends Model
{
    use HasFactory;

    protected $fillable = [
        'hoyolab_map_id',
        'map_version',
        'name',
        'name_en',
        'total_width',
        'total_height',
        'origin_x',
        'origin_y',
        'min_zoom',
        'max_zoom',
        'slices_json',
        'anchors_json',
        'areas_json',
        'point_groups_json',
        'last_synced_at',
    ];

    protected $casts = [
        'hoyolab_map_id'    => 'integer',
        'total_width'       => 'integer',
        'total_height'      => 'integer',
        'origin_x'          => 'float',
        'origin_y'          => 'float',
        'min_zoom'          => 'integer',
        'max_zoom'          => 'integer',
        'slices_json'       => 'array',
        'anchors_json'      => 'array',
        'areas_json'        => 'array',
        'point_groups_json' => 'array',
        'last_synced_at'    => 'datetime',
    ];

    public function categories(): HasMany
    {
        return $this->hasMany(MapCategory::class);
    }

    public function markers(): HasMany
    {
        return $this->hasMany(MapMarker::class);
    }

    public function userMarkers(): HasMany
    {
        return $this->hasMany(UserMapMarker::class);
    }
}
