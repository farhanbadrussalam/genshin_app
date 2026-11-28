<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WishRecord extends Model
{
    use HasFactory;

    protected $table = 'wish_records';

    protected $fillable = [
        'game_account_id',
        'banner_type',
        'item_name',
        'item_type',
        'rarity',
        'pity_count',
        'is_guaranteed',
        'is_5050_won',
        'wished_at',
        'wish_uid',
        'notes',
    ];

    protected $casts = [
        'rarity'        => 'integer',
        'pity_count'    => 'integer',
        'is_guaranteed' => 'boolean',
        'is_5050_won'   => 'boolean',
        'wished_at'     => 'datetime',
    ];

    public const BANNER_LABELS = [
        'character_event' => 'Character Event Wish',
        'weapon_event'    => 'Weapon Event Wish',
        'chronicled'      => 'Chronicled Wish',
        'standard'        => 'Standard Wish (Wanderlust)',
    ];

    public const HARD_PITY = [
        'character_event' => 90,
        'weapon_event'    => 80,
        'chronicled'      => 90,
        'standard'        => 90,
    ];

    public const SOFT_PITY = [
        'character_event' => 74,
        'weapon_event'    => 63,
        'chronicled'      => 74,
        'standard'        => 74,
    ];

    public const STANDARD_5_STARS = [
        'Diluc', 'Jean', 'Mona', 'Qiqi', 'Keqing', 'Tighnari', 'Dehya', 'Yumemizuki Mizuki',
    ];

    public function gameAccount(): BelongsTo
    {
        return $this->belongsTo(GameAccount::class, 'game_account_id');
    }

    public function getBannerLabelAttribute(): string
    {
        return self::BANNER_LABELS[$this->banner_type] ?? ucfirst($this->banner_type);
    }
}
