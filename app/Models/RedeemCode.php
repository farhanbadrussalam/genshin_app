<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RedeemCode extends Model
{
    use HasFactory;

    protected $table = 'redeem_codes';

    protected $fillable = [
        'code',
        'rewards',
        'source',
        'is_active',
        'expires_at',
        'claimed_account_ids',
        'notes',
    ];

    protected $casts = [
        'is_active'           => 'boolean',
        'expires_at'          => 'date',
        'claimed_account_ids' => 'array',
    ];

    public function isClaimedBy(?int $accountId): bool
    {
        if (!$accountId) return false;
        $ids = array_map('intval', (array) ($this->claimed_account_ids ?? []));
        return in_array($accountId, $ids, true);
    }

    public function getRedeemUrlAttribute(): string
    {
        return 'https://genshin.hoyoverse.com/en/gift?code=' . urlencode($this->code);
    }
}
