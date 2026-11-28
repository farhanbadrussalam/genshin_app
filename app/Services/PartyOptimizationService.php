<?php

namespace App\Services;

use App\Models\Character;
use App\Models\InventoryArtifact;
use App\Models\InventoryCharacter;
use App\Models\InventoryWeapon;
use App\Models\SavedParty;

class PartyOptimizationService
{
    /**
     * Profil energi Burst Cost & rata-rata partikel elemen per rotasi untuk karakter populer
     * Format: 'Nama' => ['burst_cost' => int, 'particles' => float, 'flat_energy' => float, 'is_onfield' => bool]
     */
    protected const ENERGY_PROFILES = [
        'Xiangling'         => ['burst_cost' => 80, 'particles' => 4.0, 'flat_energy' => 0,  'is_onfield' => false],
        'Xingqiu'           => ['burst_cost' => 80, 'particles' => 5.0, 'flat_energy' => 0,  'is_onfield' => false],
        'Yelan'             => ['burst_cost' => 70, 'particles' => 4.0, 'flat_energy' => 0,  'is_onfield' => false],
        'Bennett'           => ['burst_cost' => 60, 'particles' => 4.5, 'flat_energy' => 0,  'is_onfield' => false],
        'Raiden Shogun'     => ['burst_cost' => 90, 'particles' => 4.5, 'flat_energy' => 25, 'is_onfield' => true, 'team_flat' => 25],
        'Furina'            => ['burst_cost' => 60, 'particles' => 4.5, 'flat_energy' => 0,  'is_onfield' => false],
        'Neuvillette'       => ['burst_cost' => 70, 'particles' => 4.0, 'flat_energy' => 0,  'is_onfield' => true],
        'Nahida'            => ['burst_cost' => 50, 'particles' => 4.5, 'flat_energy' => 0,  'is_onfield' => false],
        'Kaedehara Kazuha'  => ['burst_cost' => 60, 'particles' => 4.0, 'flat_energy' => 0,  'is_onfield' => false],
        'Kuki Shinobu'      => ['burst_cost' => 60, 'particles' => 3.5, 'flat_energy' => 0,  'is_onfield' => false],
        'Hu Tao'            => ['burst_cost' => 60, 'particles' => 2.5, 'flat_energy' => 0,  'is_onfield' => true],
        'Arlecchino'        => ['burst_cost' => 60, 'particles' => 5.0, 'flat_energy' => 0,  'is_onfield' => true],
        'Mavuika'           => ['burst_cost' => 0,  'particles' => 5.0, 'flat_energy' => 0,  'is_onfield' => true],
        'Xilonen'           => ['burst_cost' => 60, 'particles' => 4.0, 'flat_energy' => 0,  'is_onfield' => false],
        'Citlali'           => ['burst_cost' => 60, 'particles' => 5.0, 'flat_energy' => 0,  'is_onfield' => false],
        'Fischl'            => ['burst_cost' => 60, 'particles' => 6.0, 'flat_energy' => 0,  'is_onfield' => false],
        'Zhongli'           => ['burst_cost' => 40, 'particles' => 2.5, 'flat_energy' => 0,  'is_onfield' => false],
        'Alhaitham'         => ['burst_cost' => 70, 'particles' => 4.0, 'flat_energy' => 0,  'is_onfield' => true],
        'Navia'             => ['burst_cost' => 60, 'particles' => 6.0, 'flat_energy' => 0,  'is_onfield' => true],
        'Kamisato Ayaka'    => ['burst_cost' => 80, 'particles' => 4.5, 'flat_energy' => 0,  'is_onfield' => true],
        'Shenhe'            => ['burst_cost' => 80, 'particles' => 3.5, 'flat_energy' => 0,  'is_onfield' => false],
        'Sucrose'           => ['burst_cost' => 80, 'particles' => 4.0, 'flat_energy' => 0,  'is_onfield' => true],
        'Faruzan'           => ['burst_cost' => 80, 'particles' => 2.0, 'flat_energy' => 0,  'is_onfield' => false],
        'Xiao'              => ['burst_cost' => 70, 'particles' => 6.0, 'flat_energy' => 0,  'is_onfield' => true],
        'Xianyun'           => ['burst_cost' => 70, 'particles' => 5.0, 'flat_energy' => 0,  'is_onfield' => false],
        'Noelle'            => ['burst_cost' => 60, 'particles' => 0.0, 'flat_energy' => 0,  'is_onfield' => true],
        'Chevreuse'         => ['burst_cost' => 60, 'particles' => 4.0, 'flat_energy' => 0,  'is_onfield' => false],
        'Beidou'            => ['burst_cost' => 80, 'particles' => 4.0, 'flat_energy' => 0,  'is_onfield' => false],
        'Mona'              => ['burst_cost' => 60, 'particles' => 3.3, 'flat_energy' => 0,  'is_onfield' => false],
        'Jean'              => ['burst_cost' => 80, 'particles' => 3.0, 'flat_energy' => 16, 'is_onfield' => false],
        'Venti'             => ['burst_cost' => 60, 'particles' => 3.0, 'flat_energy' => 15, 'is_onfield' => false],
    ];

    /**
     * Hitung ER Requirements + Analisis Kelengkapan & Saran Loadout untuk 1 Party (1-4 karakter)
     */
    public function analyzeParty(
        array $characterIds,
        ?int $accountId = null,
        int $rotationSeconds = 20,
        int $extraFavoniusProcs = 0,
        float $enemyParticles = 3.0
    ): array {
        $characters = Character::whereIn('id', $characterIds)->get()->keyBy('id');
        $orderedChars = collect($characterIds)
            ->map(fn($id) => $characters->get((int)$id))
            ->filter()
            ->values();

        if ($orderedChars->isEmpty()) {
            return [
                'er_analysis'     => [],
                'loadout_issues'  => [],
                'favonius_count'  => 0,
                'summary'         => 'Pilih minimal 1 karakter untuk memulai kalkulasi ER & Loadout.',
            ];
        }

        // Load equipped weapons & artifacts for these characters
        $weaponsQuery = InventoryWeapon::with('weapon')->whereIn('equipped_character_id', $characterIds);
        $artifactsQuery = InventoryArtifact::with('artifactSet')->whereIn('equipped_character_id', $characterIds);
        if ($accountId) {
            $weaponsQuery->where('game_account_id', $accountId);
            $artifactsQuery->where('game_account_id', $accountId);
        }

        $equippedWeapons = $weaponsQuery->get()->groupBy('equipped_character_id');
        $equippedArtifacts = $artifactsQuery->get()->groupBy('equipped_character_id');

        // Load unequipped weapons & artifacts for recommendations
        $unequippedWeapons = collect();
        if ($accountId) {
            $unequippedWeapons = InventoryWeapon::with('weapon')
                ->where('game_account_id', $accountId)
                ->whereNull('equipped_character_id')
                ->orderByDesc('level')
                ->get();
        }

        // Hitung Favonius otomatis & Raiden flat energy & Electro resonance
        $autoFavonius = 0;
        $teamFlatEnergy = 0.0;
        $electroCount = $orderedChars->where('element', 'Electro')->count();
        $particlesByElement = [];

        foreach ($orderedChars as $char) {
            $prof = $this->getEnergyProfile($char);
            $el = $char->element ?? 'Neutral';
            $particlesByElement[$el] = ($particlesByElement[$el] ?? 0.0) + $prof['particles'];

            if (!empty($prof['team_flat'])) {
                $teamFlatEnergy += (float) $prof['team_flat'];
            }

            $charWep = $equippedWeapons->get($char->id)?->first();
            if ($charWep && $charWep->weapon && stripos($charWep->weapon->name, 'Favonius') !== false) {
                $autoFavonius++;
            }
        }

        // Electro resonance menambahkan ~2-3 partikel Electro per rotasi
        if ($electroCount >= 2) {
            $particlesByElement['Electro'] = ($particlesByElement['Electro'] ?? 0.0) + 2.5;
        }

        $totalFavProcs = $autoFavonius + max(0, $extraFavoniusProcs);
        $clearParticles = ($totalFavProcs * 3.0) + max(0.0, $enemyParticles); // 1 Fav proc = 3 clear particles = 6 energy
        $rotFactor = max(0.75, min(1.3, $rotationSeconds / 20.0));

        $erResults = [];
        $loadoutIssues = [];

        foreach ($orderedChars as $char) {
            $prof = $this->getEnergyProfile($char);
            $el = $char->element ?? 'Neutral';
            $burstCost = (int) $prof['burst_cost'];

            // Hitung energy mentah (pada 100% ER) yang diterima karakter ini
            $sameElParticles = ($particlesByElement[$el] ?? 0.0) * $rotFactor;
            $diffElParticles = (array_sum($particlesByElement) - ($particlesByElement[$el] ?? 0.0)) * $rotFactor;

            // Faktor on-field vs off-field (4-member party: off-field menerima 0.6x)
            $fieldMultSame = $prof['is_onfield'] ? 0.85 : 0.72;
            $fieldMultOther = $prof['is_onfield'] ? 0.75 : 0.60;

            $baseEnergyGain =
                ($sameElParticles * 3.0 * $fieldMultSame) +
                ($diffElParticles * 1.0 * $fieldMultOther) +
                ($clearParticles * 2.0 * $fieldMultOther);

            $netBurstNeed = max(0.0, $burstCost - ($prof['flat_energy'] ?? 0) - $teamFlatEnergy);

            if ($burstCost === 0) {
                $requiredEr = 100;
            } elseif ($baseEnergyGain <= 1.0) {
                $requiredEr = 260;
            } else {
                $rawEr = ($netBurstNeed / $baseEnergyGain) * 100.0;
                // Bulatkan ke kelipatan 5%, minimal 100%, maksimal 300%
                $requiredEr = (int) max(100, min(300, ceil($rawEr / 5) * 5));
            }

            // Hitung ER aktual dari inventori (base 100% + weapon ER + artifact ER)
            $charWep = $equippedWeapons->get($char->id)?->first();
            $charArts = $equippedArtifacts->get($char->id, collect());
            $actualEr = $this->estimateActualEr($char, $charWep, $charArts);

            $erGap = $requiredEr - $actualEr;
            if ($burstCost === 0 || $erGap <= 0) {
                $erStatus = 'aman';
                $erBadge = 'success';
                $erNote = $burstCost === 0 ? 'Tidak memakai Energy (Fighting Spirit)' : 'ER sudah mencukupi rotasi';
            } elseif ($erGap <= 15) {
                $erStatus = 'mepet';
                $erBadge = 'warning';
                $erNote = "Kurang ~{$erGap}% ER (bisa ditutup 1-2 roll substat / Favonius)";
            } else {
                $erStatus = 'kurang';
                $erBadge = 'danger';
                $erNote = "Defisit {$erGap}% ER — pertimbangkan ER Sands / senjata ER / Battery {$el}";
            }

            $erResults[] = [
                'character_id'   => $char->id,
                'name'           => $char->name,
                'element'        => $el,
                'icon_url'       => $char->icon_url,
                'burst_cost'     => $burstCost,
                'required_er'    => $requiredEr,
                'actual_er'      => $actualEr,
                'has_inv_data'   => ($charWep !== null || $charArts->isNotEmpty()),
                'er_gap'         => max(0, $erGap),
                'status'         => $erStatus,
                'badge'          => $erBadge,
                'note'           => $erNote,
                'weapon_name'    => $charWep?->weapon?->name,
                'artifact_count' => $charArts->count(),
            ];

            // Cek kelengkapan Loadout jika akun dipilih
            if ($accountId) {
                if (!$charWep) {
                    $altWep = $unequippedWeapons
                        ->first(fn($w) => $w->weapon && strcasecmp($w->weapon->type, (string)$char->weapon_type) === 0);

                    $loadoutIssues[] = [
                        'severity'   => 'warning',
                        'type'       => 'missing_weapon',
                        'character'  => $char->name,
                        'message'    => "{$char->name} belum tercatat memakai senjata di inventori.",
                        'suggestion' => $altWep
                            ? "Saran dari inventori (menganggur): {$altWep->weapon->name} (Lv.{$altWep->level} R{$altWep->refinement})."
                            : "Pasangkan senjata {$char->weapon_type} yang sesuai di menu Inventori Senjata.",
                    ];
                }

                if ($charArts->count() < 5) {
                    $missingSlots = array_diff(
                        ['flower', 'plume', 'sands', 'goblet', 'circlet'],
                        $charArts->pluck('slot_key')->all()
                    );
                    $loadoutIssues[] = [
                        'severity'   => 'info',
                        'type'       => 'incomplete_artifacts',
                        'character'  => $char->name,
                        'message'    => "{$char->name} baru terpasang {$charArts->count()}/5 slot artifact (kurang: " . implode(', ', array_map('ucfirst', $missingSlots)) . ").",
                        'suggestion' => 'Lengkapi slot artifact kosong atau sync ulang data inventori dari HoYoLAB/Enka.',
                    ];
                }
            }
        }

        return [
            'er_analysis'     => $erResults,
            'loadout_issues'  => $loadoutIssues,
            'favonius_auto'   => $autoFavonius,
            'favonius_total'  => $totalFavProcs,
            'electro_res'     => $electroCount >= 2,
            'rotation_sec'    => $rotationSeconds,
        ];
    }

    /**
     * Cek Anti-Bentrok 2 Tim Spiral Abyss (Tim Babak 1 vs Tim Babak 2)
     */
    public function compareTwoTeams(SavedParty $team1, SavedParty $team2, ?int $accountId = null): array
    {
        $ids1 = array_map('intval', (array) $team1->character_ids);
        $ids2 = array_map('intval', (array) $team2->character_ids);

        $overlapCharIds = array_values(array_intersect($ids1, $ids2));
        $allCharIds = array_values(array_unique(array_merge($ids1, $ids2)));

        $chars = Character::whereIn('id', $allCharIds)->get()->keyBy('id');

        $conflicts = [];

        // 1. Bentrok Karakter Duplikat antar Tim 1 & Tim 2
        foreach ($overlapCharIds as $cid) {
            $c = $chars->get($cid);
            if (!$c) continue;

            // Cari alternatif karakter se-elemen milik akun yang tidak dipakai di kedua tim
            $altNames = [];
            if ($accountId) {
                $altNames = InventoryCharacter::with('character')
                    ->where('game_account_id', $accountId)
                    ->whereNotIn('character_id', $allCharIds)
                    ->whereHas('character', fn($q) => $q->where('element', $c->element))
                    ->orderByDesc('level')
                    ->limit(3)
                    ->get()
                    ->pluck('character.name')
                    ->filter()
                    ->values()
                    ->all();
            }

            $conflicts[] = [
                'type'       => 'duplicate_character',
                'severity'   => 'danger',
                'title'      => "Karakter Bentrok: {$c->name}",
                'detail'     => "{$c->name} dipasang di kedua tim ({$team1->name} & {$team2->name}). Spiral Abyss memerlukan 8 karakter unik.",
                'suggestion' => !empty($altNames)
                    ? 'Alternatif karakter ' . $c->element . ' dari inventorimu: ' . implode(', ', $altNames) . '.'
                    : "Ganti {$c->name} di salah satu tim dengan karakter {$c->element} atau support lain.",
            ];
        }

        // 2. Cek jika ada senjata sama (nama identik) yang hanya dimiliki 1 copy di inventori
        if ($accountId) {
            $weapons = InventoryWeapon::with('weapon')
                ->where('game_account_id', $accountId)
                ->whereIn('equipped_character_id', $allCharIds)
                ->get();

            $unequippedWeapons = InventoryWeapon::with('weapon')
                ->where('game_account_id', $accountId)
                ->whereNull('equipped_character_id')
                ->orderByDesc('level')
                ->get();

            // Cek karakter tanpa senjata di kedua tim
            foreach ($allCharIds as $cid) {
                $hasWep = $weapons->contains('equipped_character_id', $cid);
                if (!$hasWep && ($c = $chars->get($cid))) {
                    $altWep = $unequippedWeapons->first(fn($w) => $w->weapon && strcasecmp($w->weapon->type, (string)$c->weapon_type) === 0);
                    $conflicts[] = [
                        'type'       => 'missing_weapon',
                        'severity'   => 'warning',
                        'title'      => "Senjata Belum Terpasang: {$c->name}",
                        'detail'     => "{$c->name} belum memiliki senjata terpasang di data inventori.",
                        'suggestion' => $altWep
                            ? "Bisa pakai {$altWep->weapon->name} (Lv.{$altWep->level} R{$altWep->refinement}) yang sedang menganggur."
                            : "Pastikan {$c->name} sudah memakai senjata {$c->weapon_type} yang tidak dipinjam tim lain.",
                    ];
                }
            }
        }

        $isClean = empty($overlapCharIds);

        return [
            'is_clean'       => $isClean,
            'team1_name'     => $team1->name,
            'team2_name'     => $team2->name,
            'overlap_count'  => count($overlapCharIds),
            'conflicts'      => $conflicts,
            'status_message' => $isClean
                ? 'Aman! Kedua tim menggunakan karakter unik tanpa bentrok untuk Spiral Abyss.'
                : 'Ditemukan ' . count($overlapCharIds) . ' karakter bentrok antara Tim 1 dan Tim 2!',
        ];
    }

    protected function getEnergyProfile(Character $char): array
    {
        foreach (self::ENERGY_PROFILES as $name => $profile) {
            if (strcasecmp($char->name, $name) === 0 || stripos($char->name, $name) !== false) {
                return $profile;
            }
        }

        // Fallback cerdas jika karakter baru/belum di tabel khusus
        return [
            'burst_cost'  => 70,
            'particles'   => 4.0,
            'flat_energy' => 0,
            'is_onfield'  => false,
        ];
    }

    protected function estimateActualEr(Character $char, ?InventoryWeapon $weapon, $artifacts): int
    {
        $er = 100.0;

        // Tambahan ER dari Weapon substat jika mengandung Energy Recharge
        if ($weapon && $weapon->weapon) {
            $subStat = strtolower((string) ($weapon->weapon->sub_stat ?? $weapon->weapon->secondary_stat ?? ''));
            if (str_contains($subStat, 'energy') || str_contains($subStat, 'recharge') || $subStat === 'er') {
                // Estimasi standar senjata ER Lv.90 (45-61%, ambil rata-rata 51.8% diskalakan level)
                $lvRatio = min(1.0, max(0.3, ($weapon->level ?? 90) / 90.0));
                $er += 51.8 * $lvRatio;
            }
        }

        // Tambahan ER dari Artifact main stat & sub_stats + 2pc Emblem (+20%)
        $emblemCount = 0;
        foreach ($artifacts as $art) {
            if ($art->artifactSet && stripos($art->artifactSet->name, 'Emblem of Severed Fate') !== false) {
                $emblemCount++;
            }

            if ($art->main_stat_key === 'energy_recharge') {
                $val = (float) preg_replace('/[^0-9.]/', '', (string) $art->main_stat_value);
                $er += $val > 0 ? $val : (51.8 * min(1.0, max(0.2, ($art->level ?? 20) / 20.0)));
            }

            if (is_array($art->sub_stats)) {
                foreach ($art->sub_stats as $sk => $sv) {
                    if (is_array($sv)) {
                        $key = strtolower((string) ($sv['key'] ?? $sv['stat'] ?? ''));
                        $val = (float) ($sv['value'] ?? 0);
                    } else {
                        $key = strtolower((string) $sk);
                        $val = (float) $sv;
                    }
                    if (in_array($key, ['er', 'energy_recharge', 'enerrech_'], true)) {
                        $er += $val;
                    }
                }
            }
        }

        if ($emblemCount >= 2) {
            $er += 20.0;
        }

        return (int) round($er);
    }
}
