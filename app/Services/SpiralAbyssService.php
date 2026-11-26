<?php

namespace App\Services;

use App\Models\Character;
use App\Models\GameAccount;
use App\Models\InventoryArtifact;
use App\Models\InventoryCharacter;
use App\Models\InventoryWeapon;
use App\Models\SpiralAbyssRecord;
use App\Models\SpiralAbyssSchedule;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SpiralAbyssService
{
    public function __construct(
        protected HoyoLabMicroservice $hoyolab,
        protected AiSettingService $aiSettingService
    ) {}

    /**
     * Ambil jadwal Spiral Abyss yang sedang aktif.
     * Jika tabel masih kosong, otomatis seed jadwal periode aktif saat ini.
     */
    public function getActiveSchedule(): SpiralAbyssSchedule
    {
        $schedule = SpiralAbyssSchedule::where('is_active', true)
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->first();

        if (!$schedule) {
            $schedule = $this->seedDefaultCurrentSchedule();
        }

        return $schedule;
    }

    /**
     * Seed jadwal default periode aktif (16 Nov – 16 Des 2026, Versi 7.2)
     */
    public function seedDefaultCurrentSchedule(): SpiralAbyssSchedule
    {
        $floors = [
            [
                'floor' => 9,
                'monster_level' => 72,
                'ley_line_disorder' => 'Karakter yang memicu reaksi Elemental memperoleh +50% Elemental Mastery selama 8 detik.',
                'chambers' => [
                    [
                        'chamber' => 1,
                        'monster_level' => 72,
                        'target' => 'Sisa waktu tantangan lebih dari 180 / 300 / 420 detik',
                        'first_half' => [
                            ['name' => 'Hilichurl Fighter & Shooter (Gelombang 1)', 'count' => 5],
                            ['name' => 'Large Cryo Slime & Cryo Abyss Mage', 'count' => 3],
                        ],
                        'second_half' => [
                            ['name' => 'Treasure Hoarders: Scout & Potioneers', 'count' => 5],
                            ['name' => 'Nobushi: Jintouban & Kairagi: Fiery Might', 'count' => 3],
                        ],
                    ],
                    [
                        'chamber' => 2,
                        'monster_level' => 74,
                        'target' => 'Sisa waktu tantangan lebih dari 180 / 300 / 420 detik',
                        'first_half' => [
                            ['name' => 'Fatui Skirmisher — Cryogunner & Hydrogunner', 'count' => 3],
                            ['name' => 'Mirror Maiden', 'count' => 1],
                        ],
                        'second_half' => [
                            ['name' => 'Ruin Guard & Ruin Cruiser', 'count' => 3],
                            ['name' => 'Ruin Grader', 'count' => 1],
                        ],
                    ],
                    [
                        'chamber' => 3,
                        'monster_level' => 76,
                        'target' => 'Sisa waktu tantangan lebih dari 180 / 300 / 420 detik',
                        'first_half' => [
                            ['name' => 'Eremite Galehunter & Eremite Stone Enchanter', 'count' => 2],
                        ],
                        'second_half' => [
                            ['name' => 'Clockwork Meka: Suppression Specialist & Construction Specialist', 'count' => 3],
                        ],
                    ],
                ],
            ],
            [
                'floor' => 10,
                'monster_level' => 80,
                'ley_line_disorder' => 'Normal Attack, Charged Attack, dan Plunging Attack Karakter meningkat 40% DMG.',
                'chambers' => [
                    [
                        'chamber' => 1,
                        'monster_level' => 80,
                        'target' => 'Sisa waktu tantangan lebih dari 180 / 300 / 420 detik',
                        'first_half' => [
                            ['name' => 'Large Pyro Slime & Blazing Axe Mitachurl', 'count' => 4],
                            ['name' => 'Abyss Lector: Fathomless Flames', 'count' => 1],
                        ],
                        'second_half' => [
                            ['name' => 'Hydro Mimic Boar & Hydro Mimic Crane', 'count' => 4],
                            ['name' => 'Tainted Water-Spouting Phantasm', 'count' => 2],
                        ],
                    ],
                    [
                        'chamber' => 2,
                        'monster_level' => 82,
                        'target' => 'Sisa waktu tantangan lebih dari 180 / 300 / 420 detik',
                        'first_half' => [
                            ['name' => 'Consecrated Scorpion & Consecrated Red Vulture', 'count' => 2],
                        ],
                        'second_half' => [
                            ['name' => 'Ruin Drake: Earthguard & Ruin Drake: Skywatch', 'count' => 2],
                        ],
                    ],
                    [
                        'chamber' => 3,
                        'monster_level' => 85,
                        'target' => 'Sisa waktu tantangan lebih dari 180 / 300 / 420 detik',
                        'first_half' => [
                            ['name' => 'Maguu Kenki', 'count' => 1],
                        ],
                        'second_half' => [
                            ['name' => 'Jadeplume Terrorshroom', 'count' => 1],
                        ],
                    ],
                ],
            ],
            [
                'floor' => 11,
                'monster_level' => 88,
                'ley_line_disorder' => 'Seluruh anggota party mendapatkan +60% Geo DMG Bonus dan +60% Cryo DMG Bonus.',
                'chambers' => [
                    [
                        'chamber' => 1,
                        'monster_level' => 88,
                        'target' => 'Pertahankan HP Ley Line Monolith di atas 20% / 40% / 60%',
                        'first_half' => [
                            ['name' => 'Hilichurl Berserker & Frostarm Lawachurl', 'count' => 6],
                        ],
                        'second_half' => [
                            ['name' => 'Treasure Hoarders & Eremite Daythunder', 'count' => 6],
                        ],
                    ],
                    [
                        'chamber' => 2,
                        'monster_level' => 90,
                        'target' => 'Sisa waktu tantangan lebih dari 180 / 300 / 420 detik',
                        'first_half' => [
                            ['name' => 'Geovishap (Pyro & Cryo)', 'count' => 2],
                            ['name' => 'Stonehide Lawachurl', 'count' => 2],
                        ],
                        'second_half' => [
                            ['name' => 'Shadowy Husk: Line Breaker & Standard Bearer', 'count' => 3],
                            ['name' => 'Black Serpent Knight: Rockbreaker Ax', 'count' => 1],
                        ],
                    ],
                    [
                        'chamber' => 3,
                        'monster_level' => 92,
                        'target' => 'Sisa waktu tantangan lebih dari 180 / 300 / 420 detik',
                        'first_half' => [
                            ['name' => 'Golden Wolflord', 'count' => 1],
                        ],
                        'second_half' => [
                            ['name' => 'Algorithm of Semi-Intransient Matrix of Overseer Network (ASIMON)', 'count' => 1],
                        ],
                    ],
                ],
            ],
            [
                'floor' => 12,
                'monster_level' => 95,
                'ley_line_disorder' => 'Babak 1: DMG reaksi Lunar-Crystallize meningkat +75%. Babak 2: Elemental Mastery seluruh anggota party meningkat +200 poin.',
                'chambers' => [
                    [
                        'chamber' => 1,
                        'monster_level' => 95,
                        'target' => 'Sisa waktu tantangan lebih dari 180 / 300 / 420 detik',
                        'first_half' => [
                            ['name' => 'Battle-Hardened Prism Slime', 'count' => 1, 'note' => 'Prioritaskan Geo / Lunar-Crystallize untuk memecah perisai prisma'],
                        ],
                        'second_half' => [
                            ['name' => 'Wavebinder', 'count' => 1, 'note' => 'Manfaatkan bonus +200 EM dengan tim reaksi Elemental (Vaporize / Hyperbloom / Electro-Charged)'],
                        ],
                    ],
                    [
                        'chamber' => 2,
                        'monster_level' => 98,
                        'target' => 'Sisa waktu tantangan lebih dari 180 / 300 / 420 detik',
                        'first_half' => [
                            ['name' => 'Frostnight Herra', 'count' => 1, 'note' => 'Waspadai aura Cryo berat; bawa Pyro/Geo atau Shielder kuat'],
                        ],
                        'second_half' => [
                            ['name' => 'Guardian Blade of Drifting Snow', 'count' => 1, 'note' => 'Serangan tebasan cepat; ideal dilawan dengan tim reaksi Pyro/Electro'],
                        ],
                    ],
                    [
                        'chamber' => 3,
                        'monster_level' => 100,
                        'target' => 'Sisa waktu tantangan lebih dari 180 / 300 / 420 detik',
                        'first_half' => [
                            ['name' => 'Radiant Moongecko', 'count' => 1, 'note' => 'Boss single-target ber-HP tinggi; optimalkan rotasi burst dan efek Blessing'],
                        ],
                        'second_half' => [
                            ['name' => 'Perpetual Mechanical Array', 'count' => 1, 'note' => 'Siapkan burst saat fase Ruin Sentinel selesai agar fase stun menghasilkan damage maksimal'],
                        ],
                    ],
                ],
            ],
        ];

        return SpiralAbyssSchedule::create([
            'period_name'   => 'Spiral Abyss v7.2 (16 Nov – 16 Des 2026)',
            'version'       => '7.2',
            'start_date'    => '2026-11-16',
            'end_date'      => '2026-12-16',
            'blessing_name' => 'Blessing of the Abyssal Moon: Resolute Moon',
            'blessing_desc' => 'Saat Karakter aktif memicu reaksi Elemental atau menyerang musuh yang terpengaruh status Crystallize / Elemental Aura, akan melepaskan gelombang kejut True DMG di lokasi musuh (cooldown 3 detik) dan meningkatkan DMG reaksi Elemental tim.',
            'floors_data'   => $floors,
            'is_active'     => true,
            'source'        => 'seed',
        ]);
    }

    /**
     * Sinkronisasi jadwal dari Project Amber API (gi.yatta.moe/api/v2/id/tower)
     */
    public function syncScheduleFromProjectAmber(): SpiralAbyssSchedule
    {
        $resId = Http::timeout(20)
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'])
            ->get('https://gi.yatta.moe/api/v2/id/tower');

        if (!$resId->successful()) {
            throw new \RuntimeException('Gagal menghubungi Project Amber Tower API (HTTP ' . $resId->status() . ').');
        }

        $json = $resId->json()['data'] ?? [];
        $items = $json['items'] ?? [];
        $monsterList = $json['monsterList'] ?? [];

        if (empty($items)) {
            throw new \RuntimeException('Data jadwal Spiral Abyss dari Project Amber kosong.');
        }

        // Ambil schedule ID terbesar (terbaru)
        $keys = array_keys($items);
        usort($keys, fn($a, $b) => (int) $b <=> (int) $a);
        $latestKey = $keys[0];
        $latest = $items[$latestKey];

        // Ambil katalog nama monster EN sebagai fallback jika di monsterList namanya kosong
        $monsterCatalog = [];
        try {
            $mRes = Http::timeout(15)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
                ->get('https://gi.yatta.moe/api/v2/en/monster');
            if ($mRes->successful()) {
                $monsterCatalog = $mRes->json()['data']['items'] ?? [];
            }
        } catch (\Throwable $e) {
            // abaikan fallback
        }

        $openTs = $latest['schedule']['openTime'] ?? null;
        $closeTs = $latest['closeTime'] ?? null;
        $startDate = $openTs ? Carbon::createFromTimestamp($openTs)->toDateString() : now()->toDateString();
        $endDate = $closeTs ? Carbon::createFromTimestamp($closeTs)->toDateString() : now()->addDays(30)->toDateString();

        $blessingRaw = $latest['blessing'][0] ?? [];
        $blessingDesc = trim(strip_tags((string) ($blessingRaw['description'] ?? '')));
        $blessingName = $blessingRaw['levelConfigName'] ?? 'Blessing of the Abyssal Moon';

        $resolveMonster = function ($mId) use ($monsterList, $monsterCatalog) {
            $mKey = (string) $mId;
            $mInfo = $monsterList[$mKey] ?? [];
            $name = trim((string) ($mInfo['name'] ?? ''));
            $icon = $mInfo['icon'] ?? null;

            if ($name === '' && isset($monsterCatalog[$mKey]['name'])) {
                $name = trim((string) $monsterCatalog[$mKey]['name']);
            }
            if ($name === '' && $icon) {
                $name = str_replace(['UI_MonsterIcon_', '_'], ['', ' '], $icon);
            }
            if ($name === '') {
                $name = "Monster #{$mKey}";
            }

            return [
                'id'       => (int) $mId,
                'name'     => $name,
                'icon_url' => $icon ? "https://gi.yatta.moe/assets/UI/{$icon}.png" : null,
                'count'    => 1,
            ];
        };

        $floorsParsed = [];
        $floorList = $latest['schedule']['floorList'] ?? [];
        foreach ($floorList as $idx => $fl) {
            $floorNum = 9 + $idx;
            $leyLines = [];
            foreach ($fl['leyLineDisorder'] ?? [] as $ll) {
                $d = trim(strip_tags((string) ($ll['description'] ?? '')));
                if ($d !== '') {
                    $leyLines[] = $d;
                }
            }

            $chambers = [];
            foreach ($fl['chamberList'] ?? [] as $ch) {
                $firstHalf = array_map($resolveMonster, $ch['firstMonsterList'] ?? []);
                $secondHalf = array_map($resolveMonster, $ch['secondMonsterList'] ?? []);
                $targetType = $ch['challengeTarget']['type'] ?? 'Sisa waktu tantangan lebih dari {0} detik';
                $targetVals = $ch['challengeTarget']['values'] ?? [180, 300, 420];
                $targetStr = str_replace('{0}', implode(' / ', $targetVals), $targetType);

                $chambers[] = [
                    'chamber'       => (int) ($ch['id'] ?? 1),
                    'monster_level' => (int) ($ch['monsterLevel'] ?? ($fl['overrideMonsterLevel'] ?? 95)),
                    'target'        => $targetStr,
                    'first_half'    => $firstHalf,
                    'second_half'   => $secondHalf,
                ];
            }

            $floorsParsed[] = [
                'floor'             => $floorNum,
                'monster_level'     => (int) ($fl['overrideMonsterLevel'] ?? 95),
                'ley_line_disorder' => implode(' ', $leyLines) ?: 'Tidak ada Ley Line Disorder khusus pada lantai ini.',
                'chambers'          => $chambers,
            ];
        }

        SpiralAbyssSchedule::where('is_active', true)->update(['is_active' => false]);

        return SpiralAbyssSchedule::create([
            'period_name'   => "Project Amber Schedule #{$latestKey} ({$startDate} s/d {$endDate})",
            'version'       => (string) $latestKey,
            'start_date'    => $startDate,
            'end_date'      => $endDate,
            'blessing_name' => $blessingName,
            'blessing_desc' => $blessingDesc ?: 'Efek Blessing dari Project Amber API.',
            'floors_data'   => $floorsParsed,
            'is_active'     => true,
            'source'        => 'amber',
        ]);
    }

    /**
     * Sinkronisasi progres Spiral Abyss akun milik user dari HoYoLAB Microservice (genshin.py)
     */
    public function syncUserProgress(GameAccount $account, bool $previous = false): SpiralAbyssRecord
    {
        if (!$account->hasHoyoLabCookies()) {
            throw new \RuntimeException('Akun ini belum memiliki cookie HoYoLAB (ltuid_v2 & ltoken_v2). Silakan atur terlebih dahulu di menu Akun Game.');
        }

        $data = $this->hoyolab->getSpiralAbyss(
            $account->ltuid_v2,
            $account->ltoken_v2,
            (int) $account->uid,
            $previous
        );

        $scheduleType = $previous ? 'previous' : 'current';

        return SpiralAbyssRecord::updateOrCreate(
            [
                'game_account_id' => $account->id,
                'schedule_type'   => $scheduleType,
            ],
            [
                'season'        => (int) ($data['season'] ?? 0),
                'start_time'    => !empty($data['start_time']) ? Carbon::parse($data['start_time']) : null,
                'end_time'      => !empty($data['end_time']) ? Carbon::parse($data['end_time']) : null,
                'total_battles' => (int) ($data['total_battles'] ?? 0),
                'total_wins'    => (int) ($data['total_wins'] ?? 0),
                'max_floor'     => (string) ($data['max_floor'] ?? '0-0'),
                'total_stars'   => (int) ($data['total_stars'] ?? 0),
                'ranks_data'    => $data['ranks'] ?? [],
                'floors_data'   => $data['floors'] ?? [],
                'synced_at'     => now(),
            ]
        );
    }

    /**
     * Racik Rekomendasi 2 Tim Counter Spiral Abyss (Babak 1 & Babak 2 — 8 karakter unik!) dengan Gemini AI
     */
    public function recommendAbyssTeamsWithAi(
        GameAccount $account,
        SpiralAbyssSchedule $schedule,
        int $floorNumber = 12,
        ?string $customNote = null
    ): array {
        $apiKey = config('services.gemini.api_key', env('GEMINI_API_KEY', ''));
        if (empty($apiKey)) {
            throw new \RuntimeException('GEMINI_API_KEY belum dikonfigurasi di sistem.');
        }

        // Ambil karakter yang dimiliki user pada akun ini
        $invChars = InventoryCharacter::with('character')
            ->where('game_account_id', $account->id)
            ->orderByDesc('level')
            ->orderByDesc('constellation')
            ->get();

        if ($invChars->count() < 8) {
            throw new \RuntimeException('Minimal dibutuhkan 8 karakter di inventori akun ini untuk meracik 2 tim Spiral Abyss (Babak 1 & Babak 2).');
        }

        $charIds = $invChars->pluck('character_id')->all();
        $weaponsMap = InventoryWeapon::with('weapon')
            ->where('game_account_id', $account->id)
            ->whereIn('equipped_character_id', $charIds)
            ->get()
            ->keyBy('equipped_character_id');

        $artifactsMap = InventoryArtifact::with('artifactSet')
            ->where('game_account_id', $account->id)
            ->whereIn('equipped_character_id', $charIds)
            ->get()
            ->groupBy('equipped_character_id');

        $rosterLines = [];
        $charLookup = [];
        foreach ($invChars as $ic) {
            $c = $ic->character;
            if (!$c) {
                continue;
            }
            $w = $weaponsMap->get($c->id);
            $wStr = ($w && $w->weapon) ? "{$w->weapon->name} R{$w->refinement}" : 'No Weapon';

            $arts = $artifactsMap->get($c->id, collect());
            $setCounts = [];
            foreach ($arts as $a) {
                $sn = $a->artifactSet?->name;
                if ($sn) {
                    $setCounts[$sn] = ($setCounts[$sn] ?? 0) + 1;
                }
            }
            $setsStr = [];
            foreach ($setCounts as $sn => $cnt) {
                if ($cnt >= 4) {
                    $setsStr[] = "4pc {$sn}";
                } elseif ($cnt >= 2) {
                    $setsStr[] = "2pc {$sn}";
                }
            }
            $artText = implode(' + ', $setsStr) ?: 'Mixed';

            $rosterLines[] = "- {$c->name} ({$c->element}, {$c->weapon_type}, ★{$c->rarity}) | Lv.{$ic->level} C{$ic->constellation} | Talent {$ic->talent_attack}/{$ic->talent_skill}/{$ic->talent_burst} | Senjata: {$wStr} | Artefak: {$artText}";
            $charLookup[strtolower($c->name)] = [
                'id'            => $c->id,
                'name'          => $c->name,
                'element'       => $c->element,
                'element_color' => $c->element_color,
                'icon_url'      => $c->icon_url,
                'level'         => $ic->level,
                'constellation' => $ic->constellation,
                'weapon'        => $wStr,
                'artifacts'     => $artText,
            ];
        }

        // Susun deskripsi Floor target
        $targetFloor = collect($schedule->floors_data ?? [])->firstWhere('floor', $floorNumber)
            ?? collect($schedule->floors_data ?? [])->last();

        $floorSummary = [];
        if ($targetFloor) {
            $floorSummary[] = "Lantai {$targetFloor['floor']} — Ley Line Disorder: " . ($targetFloor['ley_line_disorder'] ?? '-');
            foreach ($targetFloor['chambers'] ?? [] as $ch) {
                $fh = implode(', ', array_map(fn($m) => $m['name'] . (!empty($m['note']) ? " ({$m['note']})" : ''), $ch['first_half'] ?? []));
                $sh = implode(', ', array_map(fn($m) => $m['name'] . (!empty($m['note']) ? " ({$m['note']})" : ''), $ch['second_half'] ?? []));
                $floorSummary[] = "- Ruang {$ch['chamber']} (Lv.{$ch['monster_level']}):";
                $floorSummary[] = "  * Babak 1 (First Half): {$fh}";
                $floorSummary[] = "  * Babak 2 (Second Half): {$sh}";
            }
        }

        $rosterText = implode("\n", $rosterLines);
        $floorText = implode("\n", $floorSummary);
        $noteLine = $customNote ? "\nCATATAN TAMBAHAN USER: {$customNote}" : '';

        $prompt = <<<PROMPT
Kamu adalah Theorycrafter Genshin Impact kelas dunia spesialis Spiral Abyss 36-Star Clear.
TUGAS: Racik **1 pasang tim terbaik (Tim Babak 1 / First Half & Tim Babak 2 / Second Half)** khusus untuk menaklukkan Spiral Abyss periode ini menggunakan **HANYA 8 KARAKTER UNIK** (TIDAK BOLEH ADA KARAKTER YANG SAMA DI KEDUA TIM!) dari daftar karakter yang dimiliki user.

=== INFORMASI SPIRAL ABYSS AKTIF ===
Periode: {$schedule->period_name}
Blessing of the Abyssal Moon: {$schedule->blessing_name} — {$schedule->blessing_desc}
{$floorText}

=== DAFTAR KARAKTER MILIK USER (WAJIB PILIH HANYA DARI SINI) ===
{$rosterText}
{$noteLine}

ATURAN KETAT:
1. Total tepat 8 karakter BERBEDA (4 di first_half_team, 4 di second_half_team). Nama karakter HARUS PERSIS sama dengan daftar milik user.
2. Sesuaikan counter elemen, pemecah perisai, dan pemanfaatan Ley Line Disorder pada masing-masing babak.
3. Jawab dalam Bahasa Indonesia dan HANYA kembalikan JSON murni valid sesuai skema berikut:
{
  "strategy_overview": "Ringkasan strategi umum menaklukkan lantai ini dalam 2-3 kalimat.",
  "first_half_team": {
    "team_name": "Nama tim Babak 1",
    "archetype": "Tipe tim (misal: Vaporize / Lunar-Crystallize / Hypercarry)",
    "members": [
      {"name": "Nama Persis", "role": "Main DPS / Sub-DPS / Buffer / Sustainer"}
    ],
    "why_it_works": "Alasan spesifik mengapa tim ini meng-counter musuh di Babak 1 & memanfaatkan Ley Line.",
    "rotation": ["Langkah 1...", "Langkah 2...", "Langkah 3...", "Langkah 4..."]
  },
  "second_half_team": {
    "team_name": "Nama tim Babak 2",
    "archetype": "Tipe tim",
    "members": [
      {"name": "Nama Persis", "role": "Main DPS / Sub-DPS / Buffer / Sustainer"}
    ],
    "why_it_works": "Alasan spesifik mengapa tim ini meng-counter musuh di Babak 2 & memanfaatkan Ley Line.",
    "rotation": ["Langkah 1...", "Langkah 2...", "Langkah 3...", "Langkah 4..."]
  },
  "chamber_tips": [
    {"chamber": 1, "tip": "Tips singkat menaklukkan Ruang 1."},
    {"chamber": 2, "tip": "Tips singkat menaklukkan Ruang 2."},
    {"chamber": 3, "tip": "Tips singkat menaklukkan Ruang 3."}
  ]
}
PROMPT;

        $cfg = $this->aiSettingService->getConfig();
        $activeModel = $this->aiSettingService->getActiveModel();
        $modelChoice = str_contains($activeModel, 'pro') ? 'pro' : 'flash';
        $candidates = $this->aiSettingService->getCandidateModels($modelChoice);

        $payload = [
            'contents' => [
                ['role' => 'user', 'parts' => [['text' => $prompt]]],
            ],
            'generationConfig' => [
                'response_mime_type' => 'application/json',
                'temperature'        => $cfg['temperature'] ?? 0.25,
                'maxOutputTokens'    => $cfg['max_tokens'] ?? 8192,
            ],
        ];

        $lastError = 'Gagal menghubungi Gemini AI.';
        $t0 = microtime(true);

        foreach ($candidates as $idx => $modelName) {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$modelName}:generateContent?key={$apiKey}";
            try {
                $response = Http::withHeaders(['Content-Type' => 'application/json'])
                    ->timeout(65)
                    ->post($url, $payload);

                $durationMs = (int) round((microtime(true) - $t0) * 1000);

                if ($response->successful()) {
                    $result = $response->json();
                    $rawText = $result['candidates'][0]['content']['parts'][0]['text'] ?? '';
                    $cleanJson = trim(preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $rawText));
                    $parsed = json_decode($cleanJson, true);

                    if (is_array($parsed) && !empty($parsed['first_half_team']) && !empty($parsed['second_half_team'])) {
                        // Enrich members dengan metadata avatar/elemen/level dari charLookup
                        foreach (['first_half_team', 'second_half_team'] as $halfKey) {
                            $enriched = [];
                            foreach ($parsed[$halfKey]['members'] ?? [] as $m) {
                                $keyName = strtolower(trim($m['name'] ?? ''));
                                $meta = $charLookup[$keyName] ?? null;
                                $enriched[] = [
                                    'id'            => $meta['id'] ?? null,
                                    'name'          => $meta['name'] ?? ($m['name'] ?? 'Unknown'),
                                    'role'          => $m['role'] ?? 'Support',
                                    'element'       => $meta['element'] ?? 'Geo',
                                    'element_color' => $meta['element_color'] ?? '#c8aa6e',
                                    'icon_url'      => $meta['icon_url'] ?? '',
                                    'level'         => $meta['level'] ?? 90,
                                    'constellation' => $meta['constellation'] ?? 0,
                                    'weapon'        => $meta['weapon'] ?? '',
                                ];
                            }
                            $parsed[$halfKey]['members'] = $enriched;
                        }

                        $this->aiSettingService->recordUsage(
                            feature: 'spiral_abyss_advisor',
                            modelUsed: $modelName,
                            promptTokens: (int) ($result['usageMetadata']['promptTokenCount'] ?? 0),
                            candidatesTokens: (int) ($result['usageMetadata']['candidatesTokenCount'] ?? 0),
                            status: $idx > 0 ? 'fallback' : 'success',
                            durationMs: $durationMs
                        );

                        return [
                            'success'    => true,
                            'model_used' => $modelName,
                            'floor'      => $floorNumber,
                            'data'       => $parsed,
                        ];
                    }
                }

                $errMsg = $response->json('error.message') ?? $response->body();
                $lastError = $errMsg;
                $this->aiSettingService->recordUsage(
                    feature: 'spiral_abyss_advisor',
                    modelUsed: $modelName,
                    status: 'error',
                    errorMessage: $errMsg,
                    durationMs: $durationMs
                );
            } catch (\Throwable $e) {
                $lastError = $e->getMessage();
                Log::warning("SpiralAbyss AI Advisor ({$modelName}) error: {$lastError}");
            }
        }

        throw new \RuntimeException("Gagal meracik tim Spiral Abyss dengan Gemini AI: {$lastError}");
    }

    /**
     * Susun blok Markdown Spiral Abyss (dipakai baik di Export halaman Spiral Abyss maupun GeminiExportService)
     */
    public function renderMarkdownSection(?SpiralAbyssSchedule $schedule, ?SpiralAbyssRecord $currentRecord = null): array
    {
        $md = [];
        if (!$schedule) {
            return $md;
        }

        $md[] = "## 🌌 Informasi Spiral Abyss Aktif Saat Ini";
        $md[] = "- **Periode Aktif:** {$schedule->period_name}" . ($schedule->start_date && $schedule->end_date ? " ({$schedule->start_date->format('d M Y')} – {$schedule->end_date->format('d M Y')})" : '');
        if ($schedule->blessing_name || $schedule->blessing_desc) {
            $md[] = "- **Blessing of the Abyssal Moon ({$schedule->blessing_name}):** {$schedule->blessing_desc}";
        }
        $md[] = "";

        // Lineup Floor 9 - 12 (prioritaskan Floor 12 & 11 di atas atau urut 9-12)
        foreach ($schedule->floors_data ?? [] as $fl) {
            $md[] = "### 🏛️ Lantai {$fl['floor']} (Level Musuh: Lv.{$fl['monster_level']})";
            if (!empty($fl['ley_line_disorder'])) {
                $md[] = "- **Ley Line Disorder:** {$fl['ley_line_disorder']}";
            }
            $md[] = "| Ruang | Lv. | Babak 1 (First Half) | Babak 2 (Second Half) |";
            $md[] = "| :---: | :---: | :--- | :--- |";

            foreach ($fl['chambers'] ?? [] as $ch) {
                $fh = implode(', ', array_map(fn($m) => $m['name'] . (($m['count'] ?? 1) > 1 ? " x{$m['count']}" : ''), $ch['first_half'] ?? [])) ?: '-';
                $sh = implode(', ', array_map(fn($m) => $m['name'] . (($m['count'] ?? 1) > 1 ? " x{$m['count']}" : ''), $ch['second_half'] ?? [])) ?: '-';
                $md[] = "| Ruang {$ch['chamber']} | Lv.{$ch['monster_level']} | {$fh} | {$sh} |";
            }
            $md[] = "";
        }

        // Progres Akun dari HoYoLAB (jika sudah pernah di-sync)
        if ($currentRecord) {
            $md[] = "### 🏆 Progres Spiral Abyss Akun Saya (Periode Aktif — Season #{$currentRecord->season})";
            $md[] = "- **Lantai Terdalam:** **{$currentRecord->max_floor}** | **Total Bintang:** **{$currentRecord->total_stars} / 36 ★** | **Total Pertarungan:** {$currentRecord->total_battles} ({$currentRecord->total_wins} Menang)";

            $ranks = $currentRecord->ranks_data ?? [];
            if (!empty($ranks['strongest_strike'][0])) {
                $ss = $ranks['strongest_strike'][0];
                $md[] = "- **Serangan Terkuat (Strongest Strike):** {$ss['name']} — **" . number_format((int) $ss['value'], 0, ',', '.') . " DMG**";
            }
            if (!empty($ranks['most_played'])) {
                $mp = implode(', ', array_map(fn($i) => "{$i['name']} ({$i['value']}x)", array_slice($ranks['most_played'], 0, 6)));
                $md[] = "- **Karakter Paling Sering Dipakai:** {$mp}";
            }

            if (!empty($currentRecord->floors_data)) {
                $md[] = "#### Riwayat Tim Clear per Lantai:";
                foreach ($currentRecord->floors_data as $rFl) {
                    $md[] = "- **Lantai {$rFl['floor']} ({$rFl['stars']}/{$rFl['max_stars']} ★):**";
                    foreach ($rFl['chambers'] ?? [] as $rCh) {
                        $bParts = [];
                        foreach ($rCh['battles'] ?? [] as $bt) {
                            $halfLbl = ($bt['half'] ?? 1) == 1 ? 'Babak 1' : 'Babak 2';
                            $cNames = implode(', ', array_map(fn($c) => $c['name'], $bt['characters'] ?? []));
                            $bParts[] = "{$halfLbl}: [{$cNames}]";
                        }
                        $md[] = "  - Ruang {$rCh['chamber']} ({$rCh['stars']}/{$rCh['max_stars']} ★): " . implode(' | ', $bParts);
                    }
                }
            }
            $md[] = "";
        }

        return $md;
    }

    /**
     * Ekspor dokumen Markdown lengkap khusus Spiral Abyss
     */
    public function exportMarkdown(?GameAccount $account = null, ?SpiralAbyssSchedule $schedule = null): string
    {
        $schedule = $schedule ?: $this->getActiveSchedule();
        $currentRecord = $account
            ? SpiralAbyssRecord::where('game_account_id', $account->id)->where('schedule_type', 'current')->first()
            : null;

        $md = [];
        $md[] = "# 🌌 Laporan Spiral Abyss Aktif & Progres Akun — Genshin Impact";
        $md[] = "> Diekspor pada: " . now()->format('d F Y, H:i:s') . ($account ? " | Akun: {$account->nickname} (UID: {$account->uid})" : "");
        $md[] = "";
        $md[] = "## 🤖 Instruksi untuk Gemini AI";
        $md[] = "```text";
        $md[] = "Halo Gemini! Berdasarkan lineup musuh, Ley Line Disorder, Blessing of the Abyssal Moon, dan progres Spiral Abyss saya di bawah ini:";
        $md[] = "1. Berikan analisis kelemahan musuh di Lantai 12 Babak 1 & Babak 2.";
        $md[] = "2. Evaluasi tim yang sudah saya gunakan (jika ada) dan sarankan optimasi rotasi atau pergantian anggota agar mudah meraih 36 Bintang.";
        $md[] = "```";
        $md[] = "";

        $md = array_merge($md, $this->renderMarkdownSection($schedule, $currentRecord));

        return implode("\n", $md);
    }
}
