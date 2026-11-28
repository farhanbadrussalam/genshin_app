<?php

namespace App\Services;

use App\Models\GameAccount;
use App\Models\InventoryArtifact;
use App\Models\InventoryCharacter;
use App\Models\task;

class ArtifactAdvisorService
{
    /**
     * Daftar set Strongbox populer & karakter/archetype yang paling diuntungkan
     */
    public const STRONGBOX_CATALOG = [
        'Emblem of Severed Fate' => [
            'priority_weight' => 10,
            'best_for' => ['Raiden Shogun', 'Xiangling', 'Xingqiu', 'Yelan', 'Beidou', 'Mona', 'Sara', 'Yae Miko'],
            'reason' => 'Set paling universal untuk Burst DPS & Sub-DPS yang butuh Energy Recharge tinggi.',
        ],
        'Marechaussee Hunter' => [
            'priority_weight' => 9,
            'best_for' => ['Neuvillette', 'Wriothesley', 'Lyney', 'Gaming', 'Hu Tao', 'Navia', 'Noelle', 'Xiao'],
            'reason' => 'Memberikan +36% CRIT Rate gratis jika dipasangkan dengan Furina atau karakter penguras HP.',
        ],
        'Golden Troupe' => [
            'priority_weight' => 9,
            'best_for' => ['Furina', 'Fischl', 'Yae Miko', 'Chiori', 'Albedo', 'Navia', 'Escoffier'],
            'reason' => 'Set BiS terbaik untuk Off-Field Elemental Skill Sub-DPS (+70% Skill DMG).',
        ],
        'Viridescent Venerer' => [
            'priority_weight' => 9,
            'best_for' => ['Kaedehara Kazuha', 'Sucrose', 'Venti', 'Jean', 'Xianyun', 'Lynette', 'Heizou', 'Lan Yan'],
            'reason' => 'Wajib untuk Support Anemo karena mengurangi Elemental RES musuh -40%.',
        ],
        'Deepwood Memories' => [
            'priority_weight' => 8,
            'best_for' => ['Nahida', 'Yaoyao', 'Baizhu', 'Collei', 'Kirara', 'Traveler', 'Emilie', 'Lauma'],
            'reason' => 'Wajib dimiliki minimal 1 karakter di tim Hyperbloom / Spread / Burgeon (-30% Dendro RES).',
        ],
        'Noblesse Oblige' => [
            'priority_weight' => 8,
            'best_for' => ['Bennett', 'Shenhe', 'Mona', 'Diona', 'Mika', 'Chevreuse', 'Rosaria', 'Xingqiu'],
            'reason' => 'Set buffer ATK +20% klasik untuk support Burst di hampir semua tim.',
        ],
        'Gilded Dreams' => [
            'priority_weight' => 7,
            'best_for' => ['Alhaitham', 'Kuki Shinobu', 'Cyno', 'Yae Miko', 'Tighnari', 'Nahida', 'Thoma'],
            'reason' => 'Sangat kuat untuk DPS/Trigger reaksi Dendro & Elemental Mastery.',
        ],
        'Tenacity of the Millelith' => [
            'priority_weight' => 7,
            'best_for' => ['Zhongli', 'Furina', 'Kokomi', 'Layla', 'Kuki Shinobu', 'Faruzan', 'Dehya'],
            'reason' => 'Memberikan HP +20%, Shield Strength +30%, dan buff ATK +20% konstan untuk tim.',
        ],
        'Crimson Witch of Flames' => [
            'priority_weight' => 6,
            'best_for' => ['Hu Tao', 'Diluc', 'Gaming', 'Yanfei', 'Klee', 'Yoimiya'],
            'reason' => 'Set klasik terbaik untuk Pyro Vaporize / Melt DPS.',
        ],
        'Blizzard Strayer' => [
            'priority_weight' => 6,
            'best_for' => ['Kamisato Ayaka', 'Ganyu', 'Wriothesley', 'Kaeya', 'Rosaria'],
            'reason' => 'Memberikan hingga +40% CRIT Rate pada tim Freeze.',
        ],
    ];

    /**
     * Evaluasi seluruh artifact milik akun menjadi rekomendasi Keep / Upgrade / Strongbox / Fodder
     */
    public function analyzeAccount(GameAccount $account): array
    {
        $artifacts = InventoryArtifact::with(['artifactSet', 'equippedCharacter', 'scoredForCharacter'])
            ->where('game_account_id', $account->id)
            ->orderByDesc('rarity')
            ->orderByDesc('level')
            ->get();

        $evaluated = [];
        $summary = [
            'total'        => $artifacts->count(),
            'keep_lock'    => 0,
            'upgrade_test' => 0,
            'strongbox'    => 0,
            'fodder'       => 0,
        ];

        foreach ($artifacts as $art) {
            $eval = $this->evaluateArtifact($art);
            $summary[$eval['category']]++;
            $evaluated[] = [
                'artifact' => $art,
                'category' => $eval['category'],
                'label'    => $eval['label'],
                'badge'    => $eval['badge'],
                'cv'       => $eval['cv'],
                'good_subs'=> $eval['good_subs'],
                'reason'   => $eval['reason'],
            ];
        }

        $strongboxRecs = $this->recommendStrongboxSets($account, $artifacts);

        return [
            'summary'         => $summary,
            'items'           => $evaluated,
            'strongbox_recs'  => $strongboxRecs,
        ];
    }

    /**
     * Evaluasi 1 artifact berdasarkan rarity, level, main stat, CV, substat, rating, dan status equip
     */
    public function evaluateArtifact(InventoryArtifact $art): array
    {
        $subStats = is_array($art->sub_stats) ? $art->sub_stats : [];
        $cv = $this->computeCritValue($subStats);
        $goodSubs = $this->countUsefulSubstats($subStats);
        $hasDoubleCrit = $this->hasDoubleCrit($subStats);
        $isEquipped = !is_null($art->equipped_character_id);
        $rating = strtoupper((string) ($art->score_rating ?? ''));
        $isGoodMain = $this->isDesirableMainStat($art->slot_key, (string) $art->main_stat_key);

        // 1. Artifact <= 4★
        if ($art->rarity < 5) {
            if ($isEquipped) {
                return [
                    'category'  => 'keep_lock',
                    'label'     => 'Simpan (Dipakai)',
                    'badge'     => 'success',
                    'cv'        => $cv,
                    'good_subs' => $goodSubs,
                    'reason'    => 'Sedang dipakai oleh ' . ($art->equippedCharacter?->name ?? 'karakter') . ' (pertimbangkan ganti ke 5★ nanti).',
                ];
            }
            return [
                'category'  => 'fodder',
                'label'     => 'Aman Jadi EXP Fodder',
                'badge'     => 'secondary',
                'cv'        => $cv,
                'good_subs' => $goodSubs,
                'reason'    => "Artifact {$art->rarity}★ tidak dipakai; aman digunakan sebagai bahan EXP upgrade artifact 5★.",
            ];
        }

        // 2. Artifact 5★ yang sedang dipakai
        if ($isEquipped) {
            return [
                'category'  => 'keep_lock',
                'label'     => 'Keep & Lock',
                'badge'     => 'success',
                'cv'        => $cv,
                'good_subs' => $goodSubs,
                'reason'    => 'Sedang terpasang di ' . ($art->equippedCharacter?->name ?? 'karakter') . ($cv > 0 ? " (CV {$cv})" : '') . '.',
            ];
        }

        // 3. Rating tinggi atau CV tinggi -> Keep & Lock
        if (in_array($rating, ['S+', 'S', 'A'], true) || $cv >= 24.0) {
            return [
                'category'  => 'keep_lock',
                'label'     => 'Keep & Lock',
                'badge'     => 'success',
                'cv'        => $cv,
                'good_subs' => $goodSubs,
                'reason'    => $cv >= 24.0
                    ? "Crit Value tinggi ({$cv} CV) — sangat layak dikunci sebagai piece utama/off-piece."
                    : "Memiliki rating bagus ({$rating}) dengan {$goodSubs} substat berguna.",
            ];
        }

        // 4. Main stat tidak ideal di Sands/Goblet/Circlet (kecuali off-piece double crit ekstrem)
        if (!$isGoodMain && !$hasDoubleCrit) {
            return [
                'category'  => $art->level >= 12 ? 'fodder' : 'strongbox',
                'label'     => $art->level >= 12 ? 'Fodder EXP (Lv Tinggi)' : 'Aman untuk Strongbox',
                'badge'     => $art->level >= 12 ? 'secondary' : 'warning',
                'cv'        => $cv,
                'good_subs' => $goodSubs,
                'reason'    => "Main stat {$art->main_stat_label} pada slot {$art->slot_label} jarang terpakai dan tanpa double crit.",
            ];
        }

        // 5. Level rendah (0-8) dengan potensi upgrade
        if ($art->level <= 8) {
            if ($hasDoubleCrit || ($goodSubs >= 3 && $isGoodMain)) {
                return [
                    'category'  => 'upgrade_test',
                    'label'     => 'Coba Upgrade (+4/+8)',
                    'badge'     => 'info',
                    'cv'        => $cv,
                    'good_subs' => $goodSubs,
                    'reason'    => $hasDoubleCrit
                        ? 'Memiliki Double Crit (CR + CD) di level rendah — wajib dicoba roll!'
                        : "Main stat bagus dengan {$goodSubs} substat berguna; uji roll hingga +8.",
                ];
            }

            if ($goodSubs >= 2 && $this->hasAnyCrit($subStats) && $isGoodMain) {
                return [
                    'category'  => 'upgrade_test',
                    'label'     => 'Coba Upgrade (+4)',
                    'badge'     => 'info',
                    'cv'        => $cv,
                    'good_subs' => $goodSubs,
                    'reason'    => 'Ada 1 substat Crit + substat berguna; layak dicoba ke +4 untuk melihat substat ke-4.',
                ];
            }

            return [
                'category'  => 'strongbox',
                'label'     => 'Aman untuk Strongbox',
                'badge'     => 'warning',
                'cv'        => $cv,
                'good_subs' => $goodSubs,
                'reason'    => "Substat kurang kompetitif ({$goodSubs} substat berguna, {$cv} CV) — lebih efisien dilebur ke Strongbox.",
            ];
        }

        // 6. Level menengah-tinggi (9-20) yang tidak dipakai
        if ($cv >= 15.0 || $goodSubs >= 3 || $rating === 'B') {
            return [
                'category'  => 'keep_lock',
                'label'     => 'Simpan (Cadangan)',
                'badge'     => 'success',
                'cv'        => $cv,
                'good_subs' => $goodSubs,
                'reason'    => "Masih layak disimpan sebagai cadangan/off-piece ({$cv} CV, {$goodSubs} substat berguna).",
            ];
        }

        return [
            'category'  => 'fodder',
            'label'     => 'Gagal Roll (Fodder EXP)',
            'badge'     => 'secondary',
            'cv'        => $cv,
            'good_subs' => $goodSubs,
            'reason'    => "Sudah Lv.{$art->level} tetapi hasil roll kurang optimal ({$cv} CV) — bisa dijadikan EXP fodder untuk artifact baru.",
        ];
    }

    /**
     * Rekomendasikan Top 5 Artifact Set Strongbox berdasarkan karakter dimiliki & Task Tracker aktif
     */
    protected function recommendStrongboxSets(GameAccount $account, $artifacts): array
    {
        $ownedChars = InventoryCharacter::with('character')
            ->where('game_account_id', $account->id)
            ->orderByDesc('level')
            ->get()
            ->pluck('character.name')
            ->filter()
            ->values()
            ->all();

        $activeTaskNames = task::where('game_account_id', $account->id)
            ->where('status', 'start')
            ->pluck('nama_task')
            ->implode(' ');

        // Hitung jumlah artifact 5★ bagus (CV >= 20 atau rating A/S/S+) per set
        $goodCountBySet = [];
        foreach ($artifacts as $art) {
            if ($art->rarity < 5 || !$art->artifactSet) continue;
            $cv = $this->computeCritValue(is_array($art->sub_stats) ? $art->sub_stats : []);
            $rating = strtoupper((string)($art->score_rating ?? ''));
            if ($cv >= 20 || in_array($rating, ['S+', 'S', 'A'], true)) {
                $setName = $art->artifactSet->name;
                $goodCountBySet[$setName] = ($goodCountBySet[$setName] ?? 0) + 1;
            }
        }

        $recs = [];
        foreach (self::STRONGBOX_CATALOG as $setName => $meta) {
            $matchedChars = [];
            $taskBoost = 0;

            foreach ($meta['best_for'] as $charName) {
                foreach ($ownedChars as $owned) {
                    if (stripos($owned, $charName) !== false || stripos($charName, $owned) !== false) {
                        $matchedChars[] = $owned;
                        if ($activeTaskNames && stripos($activeTaskNames, $owned) !== false) {
                            $taskBoost += 6;
                        }
                        break;
                    }
                }
            }

            $matchedChars = array_values(array_unique($matchedChars));
            $existingGood = $goodCountBySet[$setName] ?? 0;
            $needScore = $meta['priority_weight']
                + (count($matchedChars) * 4)
                + $taskBoost
                - min(8, $existingGood);

            $recs[] = [
                'set_name'       => $setName,
                'score'          => $needScore,
                'matched_chars'  => $matchedChars,
                'existing_good'  => $existingGood,
                'has_active_task'=> $taskBoost > 0,
                'reason'         => $meta['reason'],
            ];
        }

        usort($recs, fn($a, $b) => $b['score'] <=> $a['score']);
        return array_slice($recs, 0, 5);
    }

    protected function computeCritValue(array $subStats): float
    {
        $cr = 0.0;
        $cd = 0.0;
        foreach ($subStats as $k => $v) {
            // Support associative ['crit_rate' => 7.0] or list [['key' => 'crit_rate', 'value' => 7.0]]
            if (is_array($v)) {
                $key = strtolower((string)($v['key'] ?? $v['stat'] ?? ''));
                $val = (float)($v['value'] ?? 0);
            } else {
                $key = strtolower((string)$k);
                $val = (float)$v;
            }

            if (in_array($key, ['crit_rate', 'critrate', 'crit_rate_', 'cr'], true)) {
                $cr += $val;
            } elseif (in_array($key, ['crit_dmg', 'critdmg', 'crit_dmg_', 'cd'], true)) {
                $cd += $val;
            }
        }
        return round(($cr * 2) + $cd, 1);
    }

    protected function hasDoubleCrit(array $subStats): bool
    {
        $hasCr = false;
        $hasCd = false;
        foreach ($subStats as $k => $v) {
            $key = is_array($v) ? strtolower((string)($v['key'] ?? $v['stat'] ?? '')) : strtolower((string)$k);
            if (in_array($key, ['crit_rate', 'critrate', 'crit_rate_', 'cr'], true)) $hasCr = true;
            if (in_array($key, ['crit_dmg', 'critdmg', 'crit_dmg_', 'cd'], true)) $hasCd = true;
        }
        return $hasCr && $hasCd;
    }

    protected function hasAnyCrit(array $subStats): bool
    {
        foreach ($subStats as $k => $v) {
            $key = is_array($v) ? strtolower((string)($v['key'] ?? $v['stat'] ?? '')) : strtolower((string)$k);
            if (in_array($key, ['crit_rate', 'critrate', 'crit_rate_', 'cr', 'crit_dmg', 'critdmg', 'crit_dmg_', 'cd'], true)) {
                return true;
            }
        }
        return false;
    }

    protected function countUsefulSubstats(array $subStats): int
    {
        $usefulKeys = [
            'crit_rate', 'critrate', 'crit_rate_', 'cr',
            'crit_dmg', 'critdmg', 'crit_dmg_', 'cd',
            'atk_pct', 'atk_percent', 'atk_',
            'hp_pct', 'hp_percent', 'hp_',
            'er', 'energy_recharge', 'enerrech_',
            'em', 'elemental_mastery', 'elem_mastery',
        ];
        $count = 0;
        foreach ($subStats as $k => $v) {
            $key = is_array($v) ? strtolower((string)($v['key'] ?? $v['stat'] ?? '')) : strtolower((string)$k);
            if (in_array($key, $usefulKeys, true)) {
                $count++;
            }
        }
        return $count;
    }

    protected function isDesirableMainStat(string $slot, string $mainKey): bool
    {
        $slot = strtolower($slot);
        $main = strtolower($mainKey);

        if ($slot === 'flower' || $slot === 'plume') return true;
        if ($slot === 'sands') {
            return in_array($main, ['atk_percent', 'hp_percent', 'def_percent', 'energy_recharge', 'elemental_mastery'], true);
        }
        if ($slot === 'goblet') {
            return str_contains($main, 'dmg') || in_array($main, ['elemental_mastery', 'hp_percent', 'atk_percent'], true);
        }
        if ($slot === 'circlet') {
            return in_array($main, ['crit_rate', 'crit_dmg', 'healing_bonus', 'elemental_mastery', 'hp_percent'], true);
        }
        return true;
    }
}
