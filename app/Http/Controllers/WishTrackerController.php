<?php

namespace App\Http\Controllers;

use App\Models\Character;
use App\Models\GachaSavingsPlan;
use App\Models\GameAccount;
use App\Models\Weapon;
use App\Models\WishRecord;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WishTrackerController extends Controller
{
    /**
     * Halaman utama Wish Tracker & Primogem Savings Calculator
     */
    public function index(Request $request): View
    {
        $accounts = GameAccount::orderBy('nickname')->get();
        $selectedAccountId = $request->input('account_id', session('active_game_account_id', $accounts->first()?->id));
        $activeAccount = $accounts->firstWhere('id', $selectedAccountId) ?? $accounts->first();

        if ($activeAccount) {
            session(['active_game_account_id' => $activeAccount->id]);
        }

        $activeBanner = $request->input('banner', 'character_event');
        if (!array_key_exists($activeBanner, WishRecord::BANNER_LABELS)) {
            $activeBanner = 'character_event';
        }

        $activeTab = $request->input('tab', 'tracker');

        $bannerStats = [];
        $recentWishes = collect();
        $fiveStarHistory = collect();
        $savingsPlans = collect();

        if ($activeAccount) {
            foreach (array_keys(WishRecord::BANNER_LABELS) as $bType) {
                $bannerStats[$bType] = $this->computeBannerStats($activeAccount->id, $bType);
            }

            $wishQuery = WishRecord::where('game_account_id', $activeAccount->id)
                ->where('banner_type', $activeBanner);

            if ($request->filled('rarity') && in_array((int)$request->input('rarity'), [3, 4, 5], true)) {
                $wishQuery->where('rarity', (int)$request->input('rarity'));
            }

            $recentWishes = $wishQuery
                ->orderByDesc('wished_at')
                ->orderByDesc('id')
                ->paginate(25)
                ->withQueryString();

            $fiveStarHistory = WishRecord::where('game_account_id', $activeAccount->id)
                ->where('banner_type', $activeBanner)
                ->where('rarity', 5)
                ->orderByDesc('wished_at')
                ->orderByDesc('id')
                ->get();

            $savingsPlans = GachaSavingsPlan::where('game_account_id', $activeAccount->id)
                ->orderBy('target_date')
                ->get()
                ->map(function ($plan) {
                    $plan->projection = $this->calculateSavingsProjection($plan->toArray());
                    return $plan;
                });
        }

        $characters5 = Character::where('rarity', 5)->orderBy('name')->pluck('name');
        $characters4 = Character::where('rarity', 4)->orderBy('name')->pluck('name');
        $weapons5 = Weapon::where('rarity', 5)->orderBy('name')->pluck('name');
        $weapons4 = Weapon::where('rarity', 4)->orderBy('name')->pluck('name');

        return view('wish.index', [
            'title'           => 'Wish Tracker & Primogem Calculator',
            'accounts'        => $accounts,
            'activeAccount'   => $activeAccount,
            'activeBanner'    => $activeBanner,
            'activeTab'       => $activeTab,
            'bannerLabels'    => WishRecord::BANNER_LABELS,
            'bannerStats'     => $bannerStats,
            'recentWishes'    => $recentWishes,
            'fiveStarHistory' => $fiveStarHistory,
            'savingsPlans'    => $savingsPlans,
            'characters5'     => $characters5,
            'characters4'     => $characters4,
            'weapons5'        => $weapons5,
            'weapons4'        => $weapons4,
            'rarityFilter'    => $request->input('rarity', 'all'),
        ]);
    }

    /**
     * Tambah catatan Wish (bisa 1 pull atau batch cepat misal +10 pull 3★/4★ atau 5★ di pity tertentu)
     */
    public function storeWish(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'game_account_id' => 'required|exists:game_accounts,id',
            'banner_type'     => 'required|in:character_event,weapon_event,standard,chronicled',
            'item_name'       => 'required|string|max:150',
            'item_type'       => 'required|in:character,weapon',
            'rarity'          => 'required|integer|in:3,4,5',
            'pity_override'   => 'nullable|integer|min:1|max:90',
            'pull_count'      => 'nullable|integer|min:1|max:90',
            'is_5050_won'     => 'nullable|in:auto,1,0',
            'wished_at'       => 'nullable|date',
            'notes'           => 'nullable|string|max:255',
        ]);

        $accountId = (int) $validated['game_account_id'];
        $bannerType = $validated['banner_type'];
        $rarity = (int) $validated['rarity'];
        $pullCount = (int) ($validated['pull_count'] ?? 1);
        $wishedAt = !empty($validated['wished_at']) ? Carbon::parse($validated['wished_at']) : now();

        DB::transaction(function () use ($validated, $accountId, $bannerType, $rarity, $pullCount, $wishedAt) {
            if ($rarity === 5 && !empty($validated['pity_override'])) {
                $pity = (int) $validated['pity_override'];
                $isGuaranteed = $this->isNextFiveStarGuaranteed($accountId, $bannerType);
                $isWon = $this->resolve5050Won($bannerType, $validated['item_name'], $validated['is_5050_won'] ?? 'auto', $isGuaranteed);

                WishRecord::create([
                    'game_account_id' => $accountId,
                    'banner_type'     => $bannerType,
                    'item_name'       => trim($validated['item_name']),
                    'item_type'       => $validated['item_type'],
                    'rarity'          => 5,
                    'pity_count'      => $pity,
                    'is_guaranteed'   => $isGuaranteed,
                    'is_5050_won'     => $isWon,
                    'wished_at'       => $wishedAt,
                    'notes'           => $validated['notes'] ?? null,
                ]);
            } else {
                // Mode tambah 1 atau multi-pull (misal tambah 10 pull sekaligus)
                $currentPity = $this->getCurrentPitySinceLastFiveStar($accountId, $bannerType);
                for ($i = 1; $i <= $pullCount; $i++) {
                    $isLast = ($i === $pullCount);
                    $curRarity = $isLast ? $rarity : 3;
                    $curName = $isLast ? trim($validated['item_name']) : '3★ Weapon (Batch Pull)';
                    $curType = $isLast ? $validated['item_type'] : 'weapon';
                    $currentPity++;

                    $isGuaranteed = false;
                    $isWon = null;
                    if ($curRarity === 5) {
                        $isGuaranteed = $this->isNextFiveStarGuaranteed($accountId, $bannerType);
                        $isWon = $this->resolve5050Won($bannerType, $curName, $validated['is_5050_won'] ?? 'auto', $isGuaranteed);
                    }

                    WishRecord::create([
                        'game_account_id' => $accountId,
                        'banner_type'     => $bannerType,
                        'item_name'       => $curName,
                        'item_type'       => $curType,
                        'rarity'          => $curRarity,
                        'pity_count'      => $curRarity === 5 ? $currentPity : 1,
                        'is_guaranteed'   => $isGuaranteed,
                        'is_5050_won'     => $isWon,
                        'wished_at'       => $wishedAt->copy()->addSeconds($i - 1),
                        'notes'           => $isLast ? ($validated['notes'] ?? null) : null,
                    ]);

                    if ($curRarity === 5) {
                        $currentPity = 0;
                    }
                }
            }
        });

        return redirect()->route('wish-tracker.index', [
            'account_id' => $accountId,
            'banner'     => $bannerType,
            'tab'        => 'tracker',
        ])->with('success', 'Catatan Wish berhasil disimpan!');
    }

    /**
     * Import riwayat Wish dari file JSON (mendukung format Paimon.moe / UIGF / custom array JSON)
     */
    public function importWishes(Request $request): RedirectResponse
    {
        $request->validate([
            'game_account_id' => 'required|exists:game_accounts,id',
            'wish_json'       => 'required|file|mimes:json,txt|max:10240',
        ]);

        $accountId = (int) $request->input('game_account_id');
        $raw = file_get_contents($request->file('wish_json')->getRealPath());
        $decoded = json_decode($raw, true);

        if (!is_array($decoded)) {
            return back()->with('error', 'Format file JSON tidak valid.');
        }

        // Deteksi format: UIGF (list), Paimon.moe (wishes / character / weapon), atau array langsung
        $rows = [];
        if (isset($decoded['list']) && is_array($decoded['list'])) {
            $rows = $decoded['list'];
        } elseif (isset($decoded['wishes']) && is_array($decoded['wishes'])) {
            $rows = $decoded['wishes'];
        } elseif (array_is_list($decoded)) {
            $rows = $decoded;
        }

        if (empty($rows)) {
            return back()->with('error', 'Tidak ditemukan data wish di dalam file JSON. Pastikan format sesuai UIGF / Paimon.moe / array wish.');
        }

        $imported = 0;
        $skipped = 0;

        // Urutkan kronologis dari terlama ke terbaru agar pity dihitung akurat
        usort($rows, function ($a, $b) {
            $ta = $a['time'] ?? $a['wished_at'] ?? '';
            $tb = $b['time'] ?? $b['wished_at'] ?? '';
            return strcmp((string)$ta, (string)$tb);
        });

        $existingUids = WishRecord::where('game_account_id', $accountId)
            ->whereNotNull('wish_uid')
            ->pluck('wish_uid')
            ->flip()
            ->all();

        $pityTracker = [];
        foreach (array_keys(WishRecord::BANNER_LABELS) as $bt) {
            $pityTracker[$bt] = $this->getCurrentPitySinceLastFiveStar($accountId, $bt);
        }

        DB::transaction(function () use ($rows, $accountId, &$existingUids, &$pityTracker, &$imported, &$skipped) {
            foreach ($rows as $r) {
                if (!is_array($r)) continue;

                $name = trim((string)($r['name'] ?? $r['item_name'] ?? ''));
                if ($name === '') continue;

                $uid = isset($r['id']) ? (string)$r['id'] : (isset($r['wish_uid']) ? (string)$r['wish_uid'] : null);
                if ($uid && isset($existingUids[$uid])) {
                    $skipped++;
                    continue;
                }

                $gachaType = (string)($r['uigf_gacha_type'] ?? $r['gacha_type'] ?? $r['banner_type'] ?? '301');
                $bannerType = match ($gachaType) {
                    '301', '400', 'character', 'character_event' => 'character_event',
                    '302', 'weapon', 'weapon_event'              => 'weapon_event',
                    '500', 'chronicled'                          => 'chronicled',
                    '200', '100', 'standard'                     => 'standard',
                    default                                      => 'character_event',
                };

                $rarity = (int)($r['rank_type'] ?? $r['rarity'] ?? 3);
                if (!in_array($rarity, [3, 4, 5], true)) $rarity = 3;

                $itemTypeRaw = strtolower((string)($r['item_type'] ?? 'weapon'));
                $itemType = str_contains($itemTypeRaw, 'char') || str_contains($itemTypeRaw, 'karakter') ? 'character' : 'weapon';

                $pityTracker[$bannerType] = ($pityTracker[$bannerType] ?? 0) + 1;
                $pityCount = $rarity === 5 ? (int)($r['pity'] ?? $r['pity_count'] ?? $pityTracker[$bannerType]) : 1;

                $isGuaranteed = false;
                $isWon = null;
                if ($rarity === 5) {
                    $isGuaranteed = $this->isNextFiveStarGuaranteed($accountId, $bannerType);
                    $isWon = $this->resolve5050Won($bannerType, $name, 'auto', $isGuaranteed);
                    $pityTracker[$bannerType] = 0;
                }

                $wishedAt = null;
                if (!empty($r['time'])) {
                    $wishedAt = Carbon::parse($r['time']);
                } elseif (!empty($r['wished_at'])) {
                    $wishedAt = Carbon::parse($r['wished_at']);
                } else {
                    $wishedAt = now();
                }

                WishRecord::create([
                    'game_account_id' => $accountId,
                    'banner_type'     => $bannerType,
                    'item_name'       => $name,
                    'item_type'       => $itemType,
                    'rarity'          => $rarity,
                    'pity_count'      => $pityCount,
                    'is_guaranteed'   => $isGuaranteed,
                    'is_5050_won'     => $isWon,
                    'wished_at'       => $wishedAt,
                    'wish_uid'        => $uid,
                ]);

                if ($uid) {
                    $existingUids[$uid] = true;
                }
                $imported++;
            }
        });

        return redirect()->route('wish-tracker.index', [
            'account_id' => $accountId,
            'tab'        => 'tracker',
        ])->with('success', "Import selesai: {$imported} riwayat wish ditambahkan" . ($skipped > 0 ? " ({$skipped} duplikat dilewati)." : '.'));
    }

    /**
     * Hapus 1 catatan wish
     */
    public function destroyWish(WishRecord $wishRecord): RedirectResponse
    {
        $accountId = $wishRecord->game_account_id;
        $banner = $wishRecord->banner_type;
        $wishRecord->delete();

        return redirect()->route('wish-tracker.index', [
            'account_id' => $accountId,
            'banner'     => $banner,
            'tab'        => 'tracker',
        ])->with('success', 'Catatan wish berhasil dihapus.');
    }

    /**
     * Simpan rencana tabungan Primogem & Banner
     */
    public function savePlan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'game_account_id'    => 'required|exists:game_accounts,id',
            'target_name'        => 'required|string|max:120',
            'target_banner_type' => 'required|in:character_event,weapon_event',
            'target_copies'      => 'required|integer|min:1|max:7',
            'target_date'        => 'required|date',
            'current_primogems'  => 'required|integer|min:0',
            'current_fates'      => 'required|integer|min:0',
            'current_pity'       => 'required|integer|min:0|max:89',
            'is_guaranteed'      => 'nullable|boolean',
            'has_welkin'         => 'nullable|boolean',
            'has_bp'             => 'nullable|boolean',
            'abyss_stars'        => 'required|integer|min:0|max:36',
            'theater_acts'       => 'required|integer|min:0|max:10',
            'extra_primogems'    => 'nullable|integer|min:0',
            'notes'              => 'nullable|string|max:255',
        ]);

        GachaSavingsPlan::create([
            'game_account_id'    => (int) $validated['game_account_id'],
            'target_name'        => trim($validated['target_name']),
            'target_banner_type' => $validated['target_banner_type'],
            'target_copies'      => (int) $validated['target_copies'],
            'target_date'        => $validated['target_date'],
            'current_primogems'  => (int) $validated['current_primogems'],
            'current_fates'      => (int) $validated['current_fates'],
            'current_pity'       => (int) $validated['current_pity'],
            'is_guaranteed'      => $request->boolean('is_guaranteed'),
            'has_welkin'         => $request->boolean('has_welkin'),
            'has_bp'             => $request->boolean('has_bp'),
            'abyss_stars'        => (int) $validated['abyss_stars'],
            'theater_acts'       => (int) $validated['theater_acts'],
            'extra_primogems'    => (int) ($validated['extra_primogems'] ?? 0),
            'notes'              => $validated['notes'] ?? null,
        ]);

        return redirect()->route('wish-tracker.index', [
            'account_id' => $validated['game_account_id'],
            'tab'        => 'calculator',
        ])->with('success', 'Rencana tabungan banner "' . $validated['target_name'] . '" berhasil disimpan!');
    }

    /**
     * Hapus rencana tabungan banner
     */
    public function destroyPlan(GachaSavingsPlan $plan): RedirectResponse
    {
        $accountId = $plan->game_account_id;
        $plan->delete();

        return redirect()->route('wish-tracker.index', [
            'account_id' => $accountId,
            'tab'        => 'calculator',
        ])->with('success', 'Rencana tabungan berhasil dihapus.');
    }

    /**
     * Hitung statistik lengkap per banner (current pity, guarantee, Capturing Radiance, avg pity, 50/50 win rate)
     */
    protected function computeBannerStats(int $accountId, string $bannerType): array
    {
        $records = WishRecord::where('game_account_id', $accountId)
            ->where('banner_type', $bannerType)
            ->orderBy('wished_at')
            ->orderBy('id')
            ->get();

        $totalPulls = $records->count();
        $fiveStars = $records->where('rarity', 5)->values();
        $fourStars = $records->where('rarity', 4)->values();

        $currentPity5 = 0;
        $currentPity4 = 0;
        foreach ($records as $rec) {
            if ($rec->rarity === 5) {
                $currentPity5 = 0;
                $currentPity4++;
            } elseif ($rec->rarity === 4) {
                $currentPity4 = 0;
                $currentPity5++;
            } else {
                $currentPity5++;
                $currentPity4++;
            }
        }

        // Hitung guarantee & consecutive 50/50 loss (Capturing Radiance untuk Character Event)
        $isGuaranteed = false;
        $consecutiveLosses = 0;
        $won5050 = 0;
        $total5050 = 0;

        foreach ($fiveStars as $fs) {
            if ($bannerType === 'character_event' || $bannerType === 'weapon_event' || $bannerType === 'chronicled') {
                if (!$fs->is_guaranteed && $fs->is_5050_won !== null) {
                    $total5050++;
                    if ($fs->is_5050_won) {
                        $won5050++;
                        $isGuaranteed = false;
                        $consecutiveLosses = 0;
                    } else {
                        $isGuaranteed = true;
                        $consecutiveLosses++;
                    }
                } elseif ($fs->is_guaranteed) {
                    $isGuaranteed = false;
                }
            }
        }

        $avgPity5 = $fiveStars->isNotEmpty()
            ? round($fiveStars->avg('pity_count'), 1)
            : 0;

        $hardPity = WishRecord::HARD_PITY[$bannerType] ?? 90;
        $softPity = WishRecord::SOFT_PITY[$bannerType] ?? 74;

        // Capturing Radiance (Genshin 5.0+): 2 kalah berturut-turut naik peluang tinggi, 3 kalah = dijamin aktif
        $capturingRadianceStatus = match (true) {
            $bannerType !== 'character_event' => null,
            $consecutiveLosses >= 3 => 'Dijamin Aktif (3x Kalah 50/50)',
            $consecutiveLosses === 2 => 'Peluang Tinggi (2x Kalah 50/50)',
            $consecutiveLosses === 1 => 'Counter 1/3',
            default => 'Normal (0/3)',
        };

        return [
            'total_pulls'        => $totalPulls,
            'total_primogems'    => $totalPulls * 160,
            'five_star_count'    => $fiveStars->count(),
            'four_star_count'    => $fourStars->count(),
            'current_pity_5'     => $currentPity5,
            'current_pity_4'     => $currentPity4,
            'hard_pity'          => $hardPity,
            'soft_pity'          => $softPity,
            'pulls_to_soft_pity' => max(0, $softPity - $currentPity5),
            'pulls_to_hard_pity' => max(0, $hardPity - $currentPity5),
            'avg_pity_5'         => $avgPity5,
            'is_guaranteed'      => $isGuaranteed,
            'win_rate_5050'      => $total5050 > 0 ? round(($won5050 / $total5050) * 100, 1) : null,
            'won_5050'           => $won5050,
            'total_5050'         => $total5050,
            'consecutive_losses' => $consecutiveLosses,
            'capturing_radiance' => $capturingRadianceStatus,
        ];
    }

    protected function getCurrentPitySinceLastFiveStar(int $accountId, string $bannerType): int
    {
        $last5 = WishRecord::where('game_account_id', $accountId)
            ->where('banner_type', $bannerType)
            ->where('rarity', 5)
            ->orderByDesc('wished_at')
            ->orderByDesc('id')
            ->first();

        if (!$last5) {
            return WishRecord::where('game_account_id', $accountId)
                ->where('banner_type', $bannerType)
                ->count();
        }

        return WishRecord::where('game_account_id', $accountId)
            ->where('banner_type', $bannerType)
            ->where('id', '>', $last5->id)
            ->count();
    }

    protected function isNextFiveStarGuaranteed(int $accountId, string $bannerType): bool
    {
        if ($bannerType === 'standard') return false;

        $last5 = WishRecord::where('game_account_id', $accountId)
            ->where('banner_type', $bannerType)
            ->where('rarity', 5)
            ->orderByDesc('wished_at')
            ->orderByDesc('id')
            ->first();

        if (!$last5) return false;

        return !$last5->is_guaranteed && $last5->is_5050_won === false;
    }

    protected function resolve5050Won(string $bannerType, string $itemName, string $mode, bool $isGuaranteed): ?bool
    {
        if ($bannerType === 'standard') return null;
        if ($isGuaranteed) return true;
        if ($mode === '1') return true;
        if ($mode === '0') return false;

        // Auto-detect berdasarkan daftar karakter standard 5★
        foreach (WishRecord::STANDARD_5_STARS as $std) {
            if (strcasecmp(trim($itemName), $std) === 0) {
                return false;
            }
        }
        return true;
    }

    /**
     * Proyeksi tabungan Primogem & estimasi peluang sukses mendapatkan target banner
     */
    public function calculateSavingsProjection(array $data): array
    {
        $today = Carbon::today();
        $targetDate = Carbon::parse($data['target_date']);
        $daysLeft = max(0, $today->diffInDays($targetDate, false));
        $monthsLeft = $daysLeft / 30.0;

        $dailyPrimo = $daysLeft * 60;
        $welkinPrimo = !empty($data['has_welkin']) ? ($daysLeft * 90) : 0;
        $bpCycles = (int) floor($daysLeft / 42);
        $bpPrimo = !empty($data['has_bp']) ? ($bpCycles * (680 + 4 * 160)) : 0;

        // Spiral Abyss: reset 1x/bulan (maks 800 primo untuk 36★)
        $abyssPerReset = (int) round(((int)($data['abyss_stars'] ?? 36) / 36) * 800);
        $abyssPrimo = (int) round($monthsLeft * $abyssPerReset);

        // Imaginarium Theater: reset 1x/bulan (maks 800 primo untuk 10 Act)
        $theaterPerReset = (int) round(((int)($data['theater_acts'] ?? 10) / 10) * 800);
        $theaterPrimo = (int) round($monthsLeft * $theaterPerReset);

        // Paimon's Bargains (5 Intertwined Fate/bulan = 800 primo) + Event (~1200 primo/bulan)
        $shopPrimo = (int) round($monthsLeft * 5 * 160);
        $eventPrimo = (int) round($monthsLeft * 1200);

        $extraPrimo = (int) ($data['extra_primogems'] ?? 0);
        $currentPrimo = (int) ($data['current_primogems'] ?? 0);
        $currentFates = (int) ($data['current_fates'] ?? 0);
        $currentPity = (int) ($data['current_pity'] ?? 0);

        $earnedPrimo = $dailyPrimo + $welkinPrimo + $bpPrimo + $abyssPrimo + $theaterPrimo + $shopPrimo + $eventPrimo + $extraPrimo;
        $totalPrimo = $currentPrimo + $earnedPrimo;
        $totalPulls = (int) floor($totalPrimo / 160) + $currentFates;
        $effectivePulls = $totalPulls + $currentPity;

        $copies = max(1, (int) ($data['target_copies'] ?? 1));
        $isWeapon = ($data['target_banner_type'] ?? 'character_event') === 'weapon_event';
        $isGuaranteed = !empty($data['is_guaranteed']);

        // Estimasi kebutuhan pull (rata-rata soft pity & worst-case hard pity)
        $avgPerCopy = $isWeapon ? 105 : 94; // rata-rata dgn 50/50
        $avgGuaranteedFirst = $isWeapon ? 66 : 77;
        $hardPerCopy = $isWeapon ? 160 : 180;
        $hardGuaranteedFirst = $isWeapon ? 80 : 90;

        $avgNeeded = $isGuaranteed
            ? ($avgGuaranteedFirst + ($copies - 1) * $avgPerCopy)
            : ($copies * $avgPerCopy);

        $hardNeeded = $isGuaranteed
            ? ($hardGuaranteedFirst + ($copies - 1) * $hardPerCopy)
            : ($copies * $hardPerCopy);

        // Estimasi probabilitas sukses (kurva logistik realistis berdasarkan rasio effectivePulls vs avgNeeded & hardNeeded)
        if ($effectivePulls >= $hardNeeded) {
            $chancePct = 100;
            $verdict = 'Dijamin 100% Aman';
            $verdictColor = 'success';
        } elseif ($effectivePulls >= $avgNeeded) {
            $ratio = ($effectivePulls - $avgNeeded) / max(1, $hardNeeded - $avgNeeded);
            $chancePct = (int) min(99, round(60 + $ratio * 39));
            $verdict = 'Peluang Sangat Bagus';
            $verdictColor = 'info';
        } elseif ($effectivePulls >= ($avgNeeded * 0.7)) {
            $ratio = ($effectivePulls - $avgNeeded * 0.7) / max(1, $avgNeeded * 0.3);
            $chancePct = (int) round(25 + $ratio * 34);
            $verdict = 'Cukup Ketat (Andalkan 50/50)';
            $verdictColor = 'warning';
        } else {
            $chancePct = (int) max(1, round(($effectivePulls / max(1, $avgNeeded * 0.7)) * 24));
            $verdict = 'Tabungan Belum Cukup';
            $verdictColor = 'danger';
        }

        return [
            'days_left'       => $daysLeft,
            'daily_primo'     => $dailyPrimo,
            'welkin_primo'    => $welkinPrimo,
            'bp_primo'        => $bpPrimo,
            'abyss_primo'     => $abyssPrimo,
            'theater_primo'   => $theaterPrimo,
            'shop_primo'      => $shopPrimo,
            'event_primo'     => $eventPrimo,
            'earned_primo'    => $earnedPrimo,
            'total_primo'     => $totalPrimo,
            'total_pulls'     => $totalPulls,
            'effective_pulls' => $effectivePulls,
            'avg_needed'      => $avgNeeded,
            'hard_needed'     => $hardNeeded,
            'deficit_hard'    => max(0, $hardNeeded - $effectivePulls),
            'chance_pct'      => $chancePct,
            'verdict'         => $verdict,
            'verdict_color'   => $verdictColor,
        ];
    }
}
