<?php

namespace App\Services;

use App\Models\ArtifactSet;
use App\Models\Character;
use App\Models\GameAccount;
use App\Models\InventoryArtifact;
use App\Models\InventoryCharacter;
use App\Models\InventoryMaterial;
use App\Models\InventoryWeapon;
use App\Models\PartyBenchmark;
use App\Models\SavedParty;
use App\Models\Weapon;
use Illuminate\Support\Collection;

/**
 * Service untuk menyusun dan mengekspor data akun Genshin Impact
 * dalam format komprehensif dan terstruktur untuk analisis AI (Google Gemini / NotebookLM)
 * dan Data Science / Python Pandas di Jupyter Notebook atau Google Colab.
 */
class GeminiExportService
{
    /**
     * Hitung nilai Crit Value (CV) dari kumpulan substat
     * Rumus standar komunitas: (Crit Rate * 2) + Crit DMG
     */
    public static function calculateCritValue(array|null $substats): float
    {
        if (empty($substats)) {
            return 0.0;
        }

        $cr = 0.0;
        $cd = 0.0;

        foreach ($substats as $sub) {
            $key = strtolower($sub['key'] ?? '');
            $val = (float) ($sub['value'] ?? 0);

            if (in_array($key, ['crit_rate', 'critrate', 'critrate_'])) {
                $cr += $val;
            } elseif (in_array($key, ['crit_dmg', 'critdmg', 'critdmg_'])) {
                $cd += $val;
            }
        }

        return round(($cr * 2) + $cd, 1);
    }

    /**
     * Tentukan klasifikasi tier kualitas artefak berdasarkan CV
     */
    public static function getCritValueRating(float $cv): string
    {
        return match (true) {
            $cv >= 45.0 => 'God Piece (SSS)',
            $cv >= 35.0 => 'Exceptional (SS)',
            $cv >= 28.0 => 'Great (S)',
            $cv >= 20.0 => 'Good (A)',
            $cv >= 10.0 => 'Average (B)',
            default     => 'Entry / Non-Crit Focus (C)',
        };
    }

    /**
     * Ekspor seluruh data akun menjadi array komprehensif untuk Gemini / Notebook
     */
    public function exportData(GameAccount $account, array $options = []): array
    {
        $includeCharacters      = $options['include_characters'] ?? true;
        $includeWeapons         = $options['include_weapons'] ?? true;
        $includeArtifacts       = $options['include_artifacts'] ?? true;
        $includeMaterials       = $options['include_materials'] ?? true;
        $includePartyBenchmarks = $options['include_party_benchmarks'] ?? true;

        // Ambil data karakter akun
        $invChars = InventoryCharacter::with('character')
            ->where('game_account_id', $account->id)
            ->orderBy('level', 'desc')
            ->get();

        // Ambil seluruh senjata akun
        $invWeapons = InventoryWeapon::with(['weapon', 'equippedCharacter'])
            ->where('game_account_id', $account->id)
            ->orderBy('level', 'desc')
            ->get();

        // Ambil seluruh artefak akun
        $invArtifacts = InventoryArtifact::with(['artifactSet', 'equippedCharacter'])
            ->where('game_account_id', $account->id)
            ->orderBy('level', 'desc')
            ->orderBy('rarity', 'desc')
            ->get();

        // Ambil seluruh material
        $invMaterials = InventoryMaterial::with('material')
            ->where('game_account_id', $account->id)
            ->get();

        // Mapping senjata yang terpasang per character_id
        $weaponByCharId = [];
        foreach ($invWeapons as $iw) {
            if ($iw->equipped_character_id) {
                $weaponByCharId[$iw->equipped_character_id] = $iw;
            }
        }

        // Mapping artefak yang terpasang per character_id
        $artifactsByCharId = [];
        foreach ($invArtifacts as $ia) {
            if ($ia->equipped_character_id) {
                $artifactsByCharId[$ia->equipped_character_id][] = $ia;
            }
        }

        // 1. Susun Roster Karakter Lengkap (Builds terpasang)
        $charactersData = [];
        $totalArtifactsCV = 0.0;
        $activeCharacterCount = 0;

        if ($includeCharacters) {
            foreach ($invChars as $invChar) {
                $char = $invChar->character;
                if (!$char) {
                    continue;
                }

                $activeCharacterCount++;
                $charId = $char->id;

                // Senjata terpasang
                $equippedWeaponData = null;
                if (isset($weaponByCharId[$charId])) {
                    $eqW = $weaponByCharId[$charId];
                    $wModel = $eqW->weapon;
                    $equippedWeaponData = [
                        'name'            => $wModel?->name ?? 'Unknown Weapon',
                        'type'            => $wModel?->type ?? '',
                        'rarity'          => $wModel?->rarity ?? 4,
                        'level'           => (int) $eqW->level,
                        'ascension'       => (int) $eqW->ascension,
                        'refinement'      => (int) max(1, $eqW->refinement),
                        'base_atk'        => $wModel?->base_atk ?? 0,
                        'sub_stat_type'   => $wModel?->sub_stat_type ?? '',
                        'sub_stat_value'  => $wModel?->sub_stat_value ?? '',
                        'passive_name'    => $wModel?->passive_name ?? '',
                        'passive_desc'    => $wModel?->passive_desc ?? '',
                    ];
                }

                // Artefak terpasang (5 slot) & Hitung Set Bonus
                $equippedArtifacts = [];
                $setCount = [];
                $setModels = [];
                $charTotalCV = 0.0;

                if (isset($artifactsByCharId[$charId])) {
                    foreach ($artifactsByCharId[$charId] as $art) {
                        $cv = self::calculateCritValue($art->sub_stats);
                        $charTotalCV += $cv;
                        $setName = $art->artifactSet?->name ?? 'Unknown Set';

                        if ($art->artifactSet) {
                            $setCount[$setName] = ($setCount[$setName] ?? 0) + 1;
                            $setModels[$setName] = $art->artifactSet;
                        }

                        $equippedArtifacts[$art->slot_key] = [
                            'set_name'        => $setName,
                            'slot'            => $art->slot_key,
                            'rarity'          => (int) $art->rarity,
                            'level'           => (int) $art->level,
                            'main_stat'       => $art->main_stat_key,
                            'main_stat_value' => $art->main_stat_value,
                            'sub_stats'       => $art->sub_stats ?? [],
                            'crit_value'      => $cv,
                            'cv_rating'       => self::getCritValueRating($cv),
                            'quality_score'   => $art->score,
                            'quality_rating'  => $art->score_rating,
                        ];
                    }
                }

                // Hitung bonus set artefak yang aktif
                $activeSetBonuses = [];
                foreach ($setCount as $sName => $cnt) {
                    $sModel = $setModels[$sName] ?? null;
                    if ($cnt >= 4) {
                        $activeSetBonuses[] = [
                            'set_name'   => $sName,
                            'pieces'     => 4,
                            'bonus_2pc'  => $sModel?->two_piece_bonus ?? '',
                            'bonus_4pc'  => $sModel?->four_piece_bonus ?? '',
                        ];
                    } elseif ($cnt >= 2) {
                        $activeSetBonuses[] = [
                            'set_name'   => $sName,
                            'pieces'     => 2,
                            'bonus_2pc'  => $sModel?->two_piece_bonus ?? '',
                        ];
                    }
                }

                $totalArtifactsCV += $charTotalCV;

                // Susun data Skill & Multiplier sesuai level talent karakter saat ini
                $talentsRaw = $char->talents_data ?? [];
                $combatSkillsExport = [];
                foreach ($talentsRaw['combat'] ?? [] as $ct) {
                    $slot = $ct['slot'] ?? '';
                    $curLvl = match ($slot) {
                        'na' => (int) $invChar->talent_attack,
                        'es' => (int) $invChar->talent_skill,
                        'eb' => (int) $invChar->talent_burst,
                        default => 1,
                    };
                    $lvlAttrs = $ct['levels'][(string) $curLvl] ?? ($ct['levels']['10'] ?? ($ct['levels']['1'] ?? []));
                    $combatSkillsExport[] = [
                        'slot'        => $slot,
                        'type_label'  => $ct['type_label'] ?? 'Combat Skill',
                        'name'        => $ct['name'] ?? '',
                        'level'       => $curLvl,
                        'cooldown'    => $ct['cooldown'] ?? null,
                        'energy_cost' => $ct['energy_cost'] ?? null,
                        'description' => $ct['description_plain'] ?? '',
                        'multipliers' => $lvlAttrs,
                    ];
                }

                $passiveSkillsExport = [];
                foreach ($talentsRaw['passive'] ?? [] as $pt) {
                    $passiveSkillsExport[] = [
                        'type_label'  => $pt['type_label'] ?? 'Pasif',
                        'name'        => $pt['name'] ?? '',
                        'description' => $pt['description_plain'] ?? '',
                    ];
                }

                // Susun Konstelasi yang sudah terbuka (C1 s/d C{constellation})
                $unlockedConstellations = [];
                $ownedConstLvl = (int) $invChar->constellation;
                foreach ($char->constellations_data ?? [] as $cd) {
                    $cLvl = (int) ($cd['level'] ?? 0);
                    if ($cLvl > 0 && $cLvl <= $ownedConstLvl) {
                        $unlockedConstellations[] = [
                            'code'        => $cd['code'] ?? ('C' . $cLvl),
                            'name'        => $cd['name'] ?? '',
                            'description' => $cd['description_plain'] ?? '',
                        ];
                    }
                }

                $charactersData[] = [
                    'name'                    => $char->name,
                    'element'                 => $char->element,
                    'weapon_type'             => $char->weapon_type,
                    'rarity'                  => (int) $char->rarity,
                    'region'                  => $char->region,
                    'description'             => $char->description ?? '',
                    'title'                   => $talentsRaw['title'] ?? '',
                    'constellation_name'      => $talentsRaw['constellation_name'] ?? '',
                    'investment'              => [
                        'level'           => (int) $invChar->level,
                        'max_level'       => $invChar->max_level,
                        'ascension'       => (int) $invChar->ascension,
                        'constellation'   => $ownedConstLvl,
                        'talents'         => [
                            'normal_attack'    => (int) $invChar->talent_attack,
                            'elemental_skill'  => (int) $invChar->talent_skill,
                            'elemental_burst'  => (int) $invChar->talent_burst,
                        ],
                    ],
                    'skills_and_talents'      => [
                        'combat'  => $combatSkillsExport,
                        'passive' => $passiveSkillsExport,
                    ],
                    'unlocked_constellations' => $unlockedConstellations,
                    'equipped_weapon'         => $equippedWeaponData,
                    'equipped_artifacts'      => $equippedArtifacts,
                    'active_set_bonuses'      => $activeSetBonuses,
                    'total_artifact_cv'       => round($charTotalCV, 1),
                ];
            }
        }

        // 2. Susun Inventori Senjata Lengkap (Termasuk yang di tas)
        $weaponsInventory = [];
        if ($includeWeapons) {
            foreach ($invWeapons as $iw) {
                $w = $iw->weapon;
                $equippedTo = $iw->equippedCharacter?->name;

                $weaponsInventory[] = [
                    'name'           => $w?->name ?? 'Unknown Weapon',
                    'type'           => $w?->type ?? '',
                    'rarity'         => $w?->rarity ?? 4,
                    'level'          => (int) $iw->level,
                    'ascension'      => (int) $iw->ascension,
                    'refinement'     => (int) max(1, $iw->refinement),
                    'base_atk'       => $w?->base_atk ?? 0,
                    'sub_stat_type'  => $w?->sub_stat_type ?? '',
                    'sub_stat_value' => $w?->sub_stat_value ?? '',
                    'passive_name'   => $w?->passive_name ?? '',
                    'passive_desc'   => $w?->passive_desc ?? '',
                    'is_equipped'    => !empty($equippedTo),
                    'equipped_to'    => $equippedTo ?: 'Inventory (Available)',
                ];
            }
        }

        // 3. Susun Inventori Artefak Lengkap
        $artifactsInventory = [];
        $highCvArtifacts = [];
        if ($includeArtifacts) {
            foreach ($invArtifacts as $ia) {
                $cv = self::calculateCritValue($ia->sub_stats);
                $setName = $ia->artifactSet?->name ?? 'Unknown Set';
                $equippedTo = $ia->equippedCharacter?->name;

                $item = [
                    'set_name'        => $setName,
                    'slot'            => $ia->slot_key,
                    'rarity'          => (int) $ia->rarity,
                    'level'           => (int) $ia->level,
                    'main_stat'       => $ia->main_stat_key,
                    'main_stat_value' => $ia->main_stat_value,
                    'sub_stats'       => $ia->sub_stats ?? [],
                    'crit_value'      => $cv,
                    'cv_rating'       => self::getCritValueRating($cv),
                    'quality_score'   => $ia->score,
                    'quality_rating'  => $ia->score_rating,
                    'is_equipped'     => !empty($equippedTo),
                    'equipped_to'     => $equippedTo ?: 'Inventory (Available)',
                ];

                $artifactsInventory[] = $item;

                if ($cv >= 30.0) {
                    $highCvArtifacts[] = [
                        'set'         => $setName,
                        'slot'        => $ia->slot_key,
                        'cv'          => $cv,
                        'main_stat'   => $ia->main_stat_key,
                        'equipped_to' => $equippedTo ?: 'Inventory',
                    ];
                }
            }
        }

        // Sort Top CV artifacts
        usort($highCvArtifacts, fn($a, $b) => $b['cv'] <=> $a['cv']);
        $highCvArtifacts = array_slice($highCvArtifacts, 0, 15);

        // 4. Susun Material Inventory
        $materialsData = [];
        if ($includeMaterials) {
            foreach ($invMaterials as $im) {
                if ($im->material) {
                    $materialsData[] = [
                        'name'   => $im->material->name,
                        'amount' => (int) $im->amount,
                    ];
                }
            }
        }

        // 5. Susun Hasil Simulasi & Pengujian DPS (Party Analyzer & Benchmark)
        $partyAnalyzerResults = $includePartyBenchmarks
            ? $this->buildPartyAnalyzerExport($account)
            : [];

        $totalBenchmarksCount = 0;
        foreach ($partyAnalyzerResults as $par) {
            $totalBenchmarksCount += count($par['benchmarks'] ?? []);
        }

        // 6. Analisis Ringkasan Statistik
        $elementsCount = [];
        foreach ($charactersData as $c) {
            $el = $c['element'] ?? 'Unknown';
            $elementsCount[$el] = ($elementsCount[$el] ?? 0) + 1;
        }

        $weaponsRarityCount = [5 => 0, 4 => 0, 3 => 0];
        foreach ($weaponsInventory as $w) {
            $r = (int) ($w['rarity'] ?? 4);
            if (isset($weaponsRarityCount[$r])) {
                $weaponsRarityCount[$r]++;
            }
        }

        return [
            'schema_version'         => '1.1.0-gemini-notebook',
            'export_date'            => now()->toIso8601String(),
            'ai_system_role'         => 'Expert Genshin Impact Theorycrafter, Team Builder, and Account Investment Advisor',
            'prompt_instruction'     => 'Analisis data inventori dan hasil pengujian DPS Party Analyzer Genshin Impact berikut ini. Evaluasi komposisi tim Spiral Abyss & Imaginarium Theater, kualitas build karakter (synergy senjata & artefak), performa DPS riil hasil simulasi, serta rekomendasi prioritas farming resin.',
            'account_overview'       => [
                'nickname'               => $account->nickname ?: 'Player',
                'uid'                    => $account->uid ?: (string) $account->id,
                'game'                   => 'Genshin Impact',
                'server'                 => $account->region ?: 'Asia',
                'total_characters'       => count($charactersData),
                'total_weapons'          => count($weaponsInventory),
                'total_artifacts'        => count($artifactsInventory),
                'total_materials'        => count($materialsData),
                'total_saved_parties'    => count($partyAnalyzerResults),
                'total_party_benchmarks' => $totalBenchmarksCount,
                'total_5star_weapons'    => $weaponsRarityCount[5],
                'element_distribution'   => $elementsCount,
                'top_crit_artifacts'     => $highCvArtifacts,
            ],
            'characters'             => $charactersData,
            'weapons_inventory'      => $weaponsInventory,
            'artifacts_inventory'    => $artifactsInventory,
            'materials_inventory'    => $materialsData,
            'party_analyzer_results' => $partyAnalyzerResults,
        ];
    }

    /**
     * Susun data terstruktur Party Analyzer (SavedParty + seluruh riwayat PartyBenchmark)
     */
    public function buildPartyAnalyzerExport(?GameAccount $account = null): array
    {
        $query = SavedParty::with(['benchmarks' => function ($q) {
            $q->orderByDesc('dps')->orderByDesc('created_at');
        }])->orderByDesc('updated_at');

        if ($account) {
            $query->where(function ($q) use ($account) {
                $q->where('game_account_id', $account->id)
                  ->orWhereNull('game_account_id');
            });
        }

        $parties = $query->get();

        // Preload semua karakter yang muncul di semua party agar hemat query
        $allCharIds = $parties->pluck('character_ids')->flatten()->filter()->unique()->values()->all();
        $charMap = !empty($allCharIds)
            ? Character::whereIn('id', $allCharIds)->get()->keyBy('id')
            : collect();

        $results = [];
        foreach ($parties as $party) {
            $orderedChars = collect($party->character_ids ?? [])
                ->map(fn($id) => $charMap->get($id))
                ->filter()
                ->values();

            $party->setRelation('characters_cached', $orderedChars);

            $members = $orderedChars->map(fn($c) => [
                'name'        => $c->name,
                'element'     => $c->element,
                'weapon_type' => $c->weapon_type,
                'rarity'      => (int) $c->rarity,
            ])->all();

            $resonances = array_map(fn($r) => [
                'name'      => $r['name'] ?? '',
                'badge'     => $r['badge'] ?? '',
                'is_active' => (bool) ($r['is_active'] ?? false),
                'desc'      => $r['desc'] ?? '',
            ], $party->elemental_resonances ?? []);

            $benchmarksArr = [];
            $bestDps = 0;

            foreach ($party->benchmarks as $bm) {
                if ((int) $bm->dps > $bestDps) {
                    $bestDps = (int) $bm->dps;
                }

                $benchmarksArr[] = [
                    'id'                         => $bm->id,
                    'title'                      => $bm->title,
                    'preset_name'                => $bm->preset_name,
                    'tier'                       => $bm->tier,
                    'tier_label'                 => $bm->tier_label,
                    'dps'                        => (int) $bm->dps,
                    'total_time'                 => (float) $bm->total_time,
                    'total_damage'               => (int) $bm->total_damage,
                    'max_hit'                    => (int) $bm->max_hit,
                    'target_dummy'               => $bm->target_dummy ?? [],
                    'character_dmg_distribution' => $bm->character_dmg_distribution ?? [],
                    'elemental_dmg_distribution' => $bm->elemental_dmg_distribution ?? [],
                    'rotations'                  => $bm->rotations ?? [],
                    'character_stats'            => $bm->character_stats ?? [],
                    'evaluation'                 => $bm->evaluation ?? [],
                    'tested_at'                  => $bm->created_at?->toIso8601String(),
                    'tested_at_human'            => $bm->created_at?->format('d M Y H:i'),
                ];
            }

            $results[] = [
                'party_id'         => $party->id,
                'party_name'       => $party->name,
                'game_account_id'  => $party->game_account_id,
                'notes'            => $party->notes,
                'members'          => $members,
                'resonances'       => $resonances,
                'total_benchmarks' => count($benchmarksArr),
                'best_dps'         => $bestDps,
                'benchmarks'       => $benchmarksArr,
            ];
        }

        return $results;
    }

    /**
     * Render blok Markdown khusus untuk hasil simulasi Party Analyzer & Benchmark
     */
    public function renderPartyAnalyzerMarkdownSection(array $partyResults): array
    {
        if (empty($partyResults)) {
            return [];
        }

        $md = [];
        $md[] = "## ⚔️ Hasil Simulasi & Pengujian DPS (Party Analyzer & Benchmark)";
        $md[] = "> Berikut adalah komposisi party yang telah disimulasikan beserta data gambaran damage riil (DPS, Total Damage, Nuke Peak, Kontribusi Karakter, Elemen, dan Rotasi) untuk bahan evaluasi AI.";
        $md[] = "";

        foreach ($partyResults as $idx => $p) {
            $memberNames = array_map(fn($m) => "{$m['name']} ({$m['element']})", $p['members'] ?? []);
            $memberStr = implode(' • ', $memberNames) ?: '-';
            $bestDpsStr = $p['best_dps'] > 0 ? number_format($p['best_dps'], 0, ',', '.') . ' DPS' : 'Belum ada pengujian DPS';

            $md[] = "### 🛡️ Party #" . ($idx + 1) . ": {$p['party_name']}";
            $md[] = "- **Anggota Tim:** {$memberStr}";

            $activeRes = array_filter($p['resonances'] ?? [], fn($r) => !empty($r['is_active']));
            if (!empty($activeRes)) {
                $resText = implode(', ', array_map(fn($r) => "{$r['name']} ({$r['badge']})", $activeRes));
                $md[] = "- **Resonansi Elemental Aktif:** {$resText}";
            }
            if (!empty($p['notes'])) {
                $md[] = "- **Catatan Tim:** {$p['notes']}";
            }
            $md[] = "- **Rekor DPS Terbaik:** **{$bestDpsStr}** (Total {$p['total_benchmarks']} pengujian)";

            if (empty($p['benchmarks'])) {
                $md[] = "- *Belum ada riwayat simulasi/benchmark DPS untuk party ini.*";
                $md[] = "";
                continue;
            }

            // Tabel Rekap Hasil Pengujian DPS
            $md[] = "#### 📊 Riwayat Hasil Simulasi DPS:";
            $md[] = "| # | Preset / Skenario | Tier | Rata-rata DPS | Total Damage | Durasi | Hit Terkuat (Nuke) | Target Dummy | Tanggal Uji |";
            $md[] = "| :---: | :--- | :---: | :---: | :---: | :---: | :---: | :--- | :---: |";

            foreach ($p['benchmarks'] as $bIdx => $bm) {
                $dpsVal = number_format($bm['dps'], 0, ',', '.');
                $dmgVal = number_format($bm['total_damage'], 0, ',', '.');
                $maxHit = number_format($bm['max_hit'], 0, ',', '.');
                $dummy = $bm['target_dummy'] ?? [];
                $dummyStr = ($dummy['name'] ?? 'SSR Teddy') . ' Lv.' . ($dummy['level'] ?? 100);
                $preset = $bm['preset_name'] ?: ($bm['title'] ?: 'Simulasi DPS');
                $dateStr = $bm['tested_at_human'] ?? '-';
                $md[] = "| " . ($bIdx + 1) . " | {$preset} | **{$bm['tier']}** | **{$dpsVal}** | {$dmgVal} | {$bm['total_time']}s | {$maxHit} | {$dummyStr} | {$dateStr} |";
            }

            // Detail Gambaran Damage dari Pengujian Terbaik (indeks 0 karena sudah urut DPS tertinggi)
            $bestBm = $p['benchmarks'][0];
            $md[] = "#### 💥 Gambaran Damage Pengujian Terbaik ({$bestBm['preset_name']} — " . number_format($bestBm['dps'], 0, ',', '.') . " DPS):";

            if (!empty($bestBm['character_dmg_distribution'])) {
                $distParts = array_map(function ($cd) {
                    $d = number_format($cd['damage'] ?? 0, 0, ',', '.');
                    return "**{$cd['name']}** ({$cd['element']}): {$d} ({$cd['percentage']}%)";
                }, $bestBm['character_dmg_distribution']);
                $md[] = "- **Kontribusi Damage Karakter:** " . implode(' | ', $distParts);
            }

            if (!empty($bestBm['elemental_dmg_distribution'])) {
                $elemParts = [];
                foreach ($bestBm['elemental_dmg_distribution'] as $el => $pct) {
                    if ((float) $pct > 0) {
                        $elemParts[] = ucfirst($el) . ": {$pct}%";
                    }
                }
                if (!empty($elemParts)) {
                    $md[] = "- **Distribusi Damage Elemen:** " . implode(' | ', $elemParts);
                }
            }

            if (!empty($bestBm['rotations'])) {
                $rotParts = array_map(function ($r) {
                    $rDps = number_format($r['dps'] ?? 0, 0, ',', '.');
                    $rDmg = number_format($r['damage'] ?? 0, 0, ',', '.');
                    return "R{$r['rotation']}: {$rDps} DPS ({$rDmg} dmg / {$r['time']}s)";
                }, $bestBm['rotations']);
                $md[] = "- **Performa Per Rotasi:** " . implode(' | ', $rotParts);
            }

            if (!empty($bestBm['character_stats'])) {
                $md[] = "- **Snapshot Stat Anggota Tim Saat Uji:**";
                foreach ($bestBm['character_stats'] as $st) {
                    $atk = $st['total_atk'] ?? 0;
                    $cr = $st['crit_rate'] ?? 0;
                    $cd = $st['crit_dmg'] ?? 0;
                    $er = $st['energy_recharge'] ?? 0;
                    $em = $st['elemental_mastery'] ?? 0;
                    $md[] = "  - **{$st['name']}** (Lv.{$st['level']}): ATK {$atk} | CRIT {$cr}%/{$cd}% | ER {$er}% | EM {$em}";
                }
            }

            $eval = $bestBm['evaluation'] ?? [];
            if (!empty($eval['positives']) || !empty($eval['warnings'])) {
                if (!empty($eval['positives'])) {
                    $md[] = "- **Poin Positif:** " . implode(' ; ', $eval['positives']);
                }
                if (!empty($eval['warnings'])) {
                    $md[] = "- **Area Bottleneck / Peringatan:** " . implode(' ; ', $eval['warnings']);
                }
            }

            $md[] = "";
        }

        return $md;
    }

    /**
     * Ekspor khusus seluruh hasil Party Analyzer (Saved Parties + Benchmarks) ke Markdown siap AI
     */
    public function exportPartyAnalyzerMarkdown(?GameAccount $account = null): string
    {
        $results = $this->buildPartyAnalyzerExport($account);

        $md = [];
        $md[] = "# ⚔️ Laporan Lengkap Hasil Simulasi & Party Analyzer Genshin Impact";
        $md[] = "> Diekspor pada: " . now()->format('d F Y, H:i:s') . ($account ? " | Akun: {$account->nickname} (UID: {$account->uid})" : " | Semua Akun");
        $md[] = "";
        $md[] = "## 🤖 Instruksi Analisis untuk Gemini AI";
        $md[] = "```text";
        $md[] = "Halo Gemini! Berikut adalah seluruh hasil simulasi dan pengujian DPS (Party Analyzer & Benchmark) dari tim-tim saya.";
        $md[] = "Tolong analisis performa komposisi tim di bawah ini:";
        $md[] = "1. Bandingkan efisiensi DPS, konsistensi rotasi, dan distribusi damage antar karakter pada setiap tim.";
        $md[] = "2. Identifikasi penyebab bottleneck Energy Recharge (ER%), CRIT Ratio, atau rotasi yang molor.";
        $md[] = "3. Berikan saran optimasi rotasi atau pergantian anggota tim agar DPS meningkat lebih tinggi.";
        $md[] = "```";
        $md[] = "";

        if (empty($results)) {
            $md[] = "*Belum ada party atau hasil simulasi benchmark yang tersimpan.*";
        } else {
            $md = array_merge($md, $this->renderPartyAnalyzerMarkdownSection($results));
        }

        return implode("\n", $md);
    }

    /**
     * Konversi data menjadi dokumen Markdown lengkap yang siap dijadikan prompt AI
     */
    public function exportMarkdown(GameAccount $account, array $options = []): string
    {
        $data = $this->exportData($account, $options);
        $overview = $data['account_overview'];

        $md = [];
        $md[] = "# 🎮 Laporan Data Akun Genshin Impact untuk Analisis Gemini AI";
        $md[] = "> Diekspor pada: " . now()->format('d F Y, H:i:s') . " | Format: Gemini AI & Notebook Context Ready";
        $md[] = "";

        // Instruksi Prompt untuk Gemini
        $md[] = "## 🤖 Instruksi Prompt untuk Gemini AI";
        $md[] = "```text";
        $md[] = "Halo Gemini! Bertindaklah sebagai Theorycrafter Genshin Impact profesional dan Data Analyst.";
        $md[] = "Berdasarkan data lengkap inventori akun saya di bawah ini, tolong berikan analisis mendalam:";
        $md[] = "1. [Evaluasi Karakter]: Mana saja karakter saya yang sudah memiliki build optimal dan mana yang masih butuh perbaikan stat/senjata/artefak?";
        $md[] = "2. [Rekomendasi Tim Spiral Abyss]: Buatkan 2 tim terbaik (Floor 12 ready) yang memiliki sinergi reaksi elemen dan rotasi damage tinggi.";
        $md[] = "3. [Optimasi Senjata & Artefak]: Apakah ada senjata atau artefak di inventori saya yang lebih cocok dipindahkan ke karakter tertentu?";
        $md[] = "4. [Prioritas Farming]: Buatkan roadmap farming mingguan untuk talenta, material ascension, dan domain artefak paling efisien.";
        $md[] = "```";
        $md[] = "";

        // Ringkasan Akun
        $md[] = "## 👤 Profil Akun";
        $md[] = "- **Nickname:** {$overview['nickname']}";
        $md[] = "- **UID:** {$overview['uid']}";
        $md[] = "- **Server:** {$overview['server']}";
        $md[] = "- **Total Karakter:** {$overview['total_characters']}";
        $md[] = "- **Total Senjata:** {$overview['total_weapons']} (5★: {$overview['total_5star_weapons']})";
        $md[] = "- **Total Artefak:** {$overview['total_artifacts']}";
        $md[] = "- **Party Analyzer & Simulasi DPS:** {$overview['total_saved_parties']} Party ({$overview['total_party_benchmarks']} Pengujian DPS)";
        $md[] = "";

        // Daftar Karakter & Build Terpasang
        if (!empty($data['characters'])) {
            $md[] = "## 👥 Roster Karakter & Build Terpasang";
            $md[] = "";

            foreach ($data['characters'] as $c) {
                $inv = $c['investment'];
                $talents = "NA: {$inv['talents']['normal_attack']} | Skill: {$inv['talents']['elemental_skill']} | Burst: {$inv['talents']['elemental_burst']}";
                $w = $c['equipped_weapon'];
                $weaponStr = $w ? "{$w['name']} (Lv. {$w['level']}, R{$w['refinement']})" : "Tidak ada senjata";

                $md[] = "### ✦ {$c['name']} ({$c['element']} - {$c['weapon_type']}) ★{$c['rarity']}";
                if (!empty($c['description'])) {
                    $md[] = "> *{$c['description']}*";
                }
                $md[] = "- **Level / Konstelasi:** Lv. {$inv['level']}/{$inv['max_level']} | **C{$inv['constellation']}**" . (!empty($c['constellation_name']) ? " (*Rasi Bintang: {$c['constellation_name']}*)" : "");
                $md[] = "- **Talenta:** {$talents}";
                $md[] = "- **Senjata Terpasang:** {$weaponStr}";
                if ($w) {
                    if (!empty($w['sub_stat_type'])) {
                        $md[] = "  - *Substat Senjata:* {$w['sub_stat_type']} ({$w['sub_stat_value']}) | Base ATK: {$w['base_atk']}";
                    }
                    if (!empty($w['passive_name']) || !empty($w['passive_desc'])) {
                        $pName = $w['passive_name'] ?: 'Efek Pasif';
                        $md[] = "  - *Pasif Senjata ({$pName}):* {$w['passive_desc']}";
                    }
                }

                // Set bonus aktif beserta deskripsi efeknya
                if (!empty($c['active_set_bonuses'])) {
                    $setList = array_map(fn($s) => "{$s['set_name']} ({$s['pieces']}-Piece)", $c['active_set_bonuses']);
                    $md[] = "- **Bonus Set Artefak:** " . implode(', ', $setList);
                    foreach ($c['active_set_bonuses'] as $sb) {
                        if (!empty($sb['bonus_2pc'])) {
                            $md[] = "  - *{$sb['set_name']} (2-Piece):* {$sb['bonus_2pc']}";
                        }
                        if (($sb['pieces'] ?? 0) >= 4 && !empty($sb['bonus_4pc'])) {
                            $md[] = "  - *{$sb['set_name']} (4-Piece):* {$sb['bonus_4pc']}";
                        }
                    }
                } else {
                    $md[] = "- **Bonus Set Artefak:** Rainbow / Belum ada set bonus lengkap";
                }

                $md[] = "- **Total Artifact Crit Value (CV):** {$c['total_artifact_cv']} CV";

                // Detail Konstelasi yang sudah terbuka (C1 - C{n})
                if (!empty($c['unlocked_constellations'])) {
                    $md[] = "#### 🌟 Efek Konstelasi yang Aktif (C1 – C{$inv['constellation']}):";
                    foreach ($c['unlocked_constellations'] as $uc) {
                        $ucDesc = str_replace("\n", " ", trim($uc['description'] ?? ''));
                        $md[] = "- **[{$uc['code']}] {$uc['name']}:** {$ucDesc}";
                    }
                }

                // Detail Skill & Talenta Karakter
                if (!empty($c['skills_and_talents']['combat']) || !empty($c['skills_and_talents']['passive'])) {
                    $md[] = "#### ⚡ Detail Skill, Talenta & Multiplier Aktif:";
                    foreach ($c['skills_and_talents']['combat'] ?? [] as $ct) {
                        $ctDesc = str_replace("\n", " ", trim($ct['description'] ?? ''));
                        $metaExtra = [];
                        if (!empty($ct['cooldown'])) {
                            $metaExtra[] = "CD: {$ct['cooldown']}d";
                        }
                        if (!empty($ct['energy_cost'])) {
                            $metaExtra[] = "Energy: {$ct['energy_cost']}";
                        }
                        $metaStr = !empty($metaExtra) ? ' [' . implode(', ', $metaExtra) . ']' : '';
                        $md[] = "- **[{$ct['type_label']} - Lv. {$ct['level']}] {$ct['name']}{$metaStr}:** {$ctDesc}";
                        if (!empty($ct['multipliers'])) {
                            $multPairs = array_map(fn($m) => "{$m['label']}: {$m['value']}", array_slice($ct['multipliers'], 0, 8));
                            $md[] = "  - *Multiplier (Lv. {$ct['level']}):* " . implode(' | ', $multPairs);
                        }
                    }
                    foreach ($c['skills_and_talents']['passive'] ?? [] as $pt) {
                        $ptDesc = str_replace("\n", " ", trim($pt['description'] ?? ''));
                        $md[] = "- **[{$pt['type_label']}] {$pt['name']}:** {$ptDesc}";
                    }
                }

                // Detail 5 slot artefak
                if (!empty($c['equipped_artifacts'])) {
                    $md[] = "#### 💎 Rincian Artefak Terpasang:";
                    $md[] = "| Slot | Set Artefak | Level | Main Stat | Substats | CV | Quality |";
                    $md[] = "| :--- | :--- | :---: | :--- | :--- | :---: | :---: |";

                    foreach ($c['equipped_artifacts'] as $slot => $art) {
                        $subsArr = [];
                        foreach ($art['sub_stats'] as $sb) {
                            $subsArr[] = "{$sb['key']}: {$sb['value']}";
                        }
                        $subsStr = implode(', ', $subsArr) ?: '-';
                        $md[] = "| " . ucfirst($slot) . " | {$art['set_name']} | +{$art['level']} | {$art['main_stat']} ({$art['main_stat_value']}) | {$subsStr} | {$art['crit_value']} | {$art['quality_rating']} |";
                    }
                }
                $md[] = "";
            }
        }

        // Senjata di Inventory (Yang Belum Dipakai)
        $freeWeapons = array_filter($data['weapons_inventory'], fn($w) => !$w['is_equipped']);
        if (!empty($freeWeapons)) {
            $md[] = "## 🗡️ Senjata Cadangan di Inventory (Belum Terpasang)";
            $md[] = "| Nama Senjata | Rarity | Tipe | Level | Refinement | Substat | Efek Pasif Senjata |";
            $md[] = "| :--- | :---: | :--- | :---: | :---: | :--- | :--- |";

            foreach (array_slice($freeWeapons, 0, 30) as $fw) {
                $pInfo = !empty($fw['passive_name'])
                    ? "**{$fw['passive_name']}**: " . str_replace(["\n", "|"], [" ", "/"], $fw['passive_desc'] ?? '')
                    : '-';
                $md[] = "| {$fw['name']} | {$fw['rarity']}★ | {$fw['type']} | Lv. {$fw['level']} | R{$fw['refinement']} | {$fw['sub_stat_type']} ({$fw['sub_stat_value']}) | {$pInfo} |";
            }
            $md[] = "";
        }

        // Top Artefak Berdasarkan Crit Value
        if (!empty($overview['top_crit_artifacts'])) {
            $md[] = "## 💎 Top 15 Artefak dengan Crit Value (CV) Tertinggi";
            $md[] = "| Set Artefak | Slot | Main Stat | CV | Status Pemakai |";
            $md[] = "| :--- | :--- | :--- | :---: | :--- |";

            foreach ($overview['top_crit_artifacts'] as $topArt) {
                $md[] = "| {$topArt['set']} | " . ucfirst($topArt['slot']) . " | {$topArt['main_stat']} | **{$topArt['cv']} CV** | {$topArt['equipped_to']} |";
            }
            $md[] = "";
        }

        // Hasil Simulasi & Pengujian DPS (Party Analyzer & Benchmark)
        if (!empty($data['party_analyzer_results'])) {
            $md = array_merge($md, $this->renderPartyAnalyzerMarkdownSection($data['party_analyzer_results']));
        }

        // Informasi Spiral Abyss Aktif & Progres Akun (jika tersedia)
        $abyssSchedule = \App\Models\SpiralAbyssSchedule::where('is_active', true)->orderByDesc('start_date')->first();
        if ($abyssSchedule) {
            $abyssRecord = \App\Models\SpiralAbyssRecord::where('game_account_id', $account->id)
                ->where('schedule_type', 'current')
                ->first();
            $abyssSvc = app(SpiralAbyssService::class);
            $md = array_merge($md, $abyssSvc->renderMarkdownSection($abyssSchedule, $abyssRecord));
        }

        return implode("\n", $md);
    }
}
