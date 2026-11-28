<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GachaSavingsPlan extends Model
{
    use HasFactory;

    protected $table = 'gacha_savings_plans';

    protected $fillable = [
        'game_account_id',
        'target_name',
        'target_banner_type',
        'target_copies',
        'target_date',
        'current_primogems',
        'current_fates',
        'current_pity',
        'is_guaranteed',
        'has_welkin',
        'has_bp',
        'abyss_stars',
        'theater_acts',
        'extra_primogems',
        'notes',
    ];

    protected $casts = [
        'target_copies'     => 'integer',
        'target_date'       => 'date',
        'current_primogems' => 'integer',
        'current_fates'     => 'integer',
        'current_pity'      => 'integer',
        'is_guaranteed'     => 'boolean',
        'has_welkin'        => 'boolean',
        'has_bp'            => 'boolean',
        'abyss_stars'       => 'integer',
        'theater_acts'      => 'integer',
        'extra_primogems'   => 'integer',
    ];

    public function gameAccount(): BelongsTo
    {
        return $this->belongsTo(GameAccount::class, 'game_account_id');
    }
}
