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
        'name',
        'name_en',
        'total_width',
        'total_height',
        'origin_x',
        'origin_y',
        'slices_json',
        'anchors_json',
        'last_synced_at',
    ];

    protected $casts = [
        'hoyolab_map_id' => 'integer',
        'total_width'    => 'integer',
        'total_height'   => 'integer',
        'origin_x'       => 'float',
        'origin_y'       => 'float',
        'slices_json'    => 'array',
        'anchors_json'   => 'array',
        'last_synced_at' => 'datetime',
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
