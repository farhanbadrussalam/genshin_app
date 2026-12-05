<?php

namespace App\Http\Controllers;

use App\Models\GameAccount;
use App\Models\MapCategory;
use App\Models\MapMarker;
use App\Models\MapRegion;
use App\Models\UserMapMarker;
use App\Models\UserMapPreference;
use App\Services\InteractiveMapSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InteractiveMapController extends Controller
{
    public function __construct(
        private readonly InteractiveMapSyncService $syncService
    ) {}

    /**
     * Halaman utama Peta Interaktif (Wajib Login, terikat ke GameAccount milik user).
     */
    public function index(Request $request): View
    {
        $accounts = GameAccount::orderBy('nickname')->get();

        $activeAccountId = $request->query('account_id')
            ? (int) $request->query('account_id')
            : ($accounts->first()?->id ?? null);

        $activeAccount = $activeAccountId
            ? $accounts->firstWhere('id', $activeAccountId)
            : null;

        $regions = MapRegion::orderByRaw('CASE WHEN hoyolab_map_id = 2 THEN 0 ELSE hoyolab_map_id END')->get();

        $requestedMapId = (int) $request->query('map_id', 2);
        $activeRegion   = $regions->firstWhere('hoyolab_map_id', $requestedMapId)
            ?? $regions->first();

        // Muat preferensi tersimpan per (GameAccount, MapRegion)
        $savedPreference = null;
        if ($activeAccount && $activeRegion) {
            $savedPreference = UserMapPreference::where('game_account_id', $activeAccount->id)
                ->where('map_region_id', $activeRegion->id)
                ->first();
        }

        // Tentukan wilayah (area_id) yang dipilih: query string menimpa preferensi tersimpan
        $selectedAreaId = null;
        if ($request->has('area_id')) {
            $qArea = (int) $request->query('area_id', 0);
            $selectedAreaId = $qArea > 0 ? $qArea : null;
        } elseif ($savedPreference && $savedPreference->selected_area_id) {
            $selectedAreaId = (int) $savedPreference->selected_area_id;
        }

        $areasList = is_array($activeRegion?->areas_json) ? $activeRegion->areas_json : [];
        $validAreaIds = array_map(fn ($a) => (int) ($a['area_id'] ?? 0), $areasList);
        if ($selectedAreaId !== null && !in_array($selectedAreaId, $validAreaIds, true)) {
            $selectedAreaId = null;
        }

        $activeArea = $selectedAreaId !== null
            ? collect($areasList)->firstWhere('area_id', $selectedAreaId)
            : null;

        $categoryTree       = [];
        $foundCountsByLabel = [];
        $totalExpMarkers    = 0;
        $totalExpFound      = 0;

        if ($activeRegion) {
            // Jika wilayah spesifik dipilih (misal Mondstadt/Liyue/Natlan), hitung jumlah marker khusus wilayah tsb
            $areaCountsByLabel = null;
            if ($selectedAreaId !== null) {
                $areaCountsByLabel = DB::table('map_markers')
                    ->where('map_region_id', $activeRegion->id)
                    ->where('area_id', $selectedAreaId)
                    ->select('hoyolab_label_id', DB::raw('COUNT(*) as cnt'))
                    ->groupBy('hoyolab_label_id')
                    ->pluck('cnt', 'hoyolab_label_id')
                    ->map(fn ($v) => (int) $v)
                    ->all();
            }

            // Hitung jumlah marker yang sudah ditemukan per label_id untuk akun aktif (& wilayah aktif)
            if ($activeAccount) {
                $foundQuery = DB::table('user_map_markers as umm')
                    ->join('map_markers as mm', function ($join) {
                        $join->on('mm.map_region_id', '=', 'umm.map_region_id')
                             ->on('mm.hoyolab_point_id', '=', 'umm.hoyolab_point_id');
                    })
                    ->where('umm.game_account_id', $activeAccount->id)
                    ->where('umm.map_region_id', $activeRegion->id)
                    ->where('umm.is_found', true);

                if ($selectedAreaId !== null) {
                    $foundQuery->where('mm.area_id', $selectedAreaId);
                }

                $foundCountsByLabel = $foundQuery
                    ->select('mm.hoyolab_label_id', DB::raw('COUNT(*) as found_count'))
                    ->groupBy('mm.hoyolab_label_id')
                    ->pluck('found_count', 'hoyolab_label_id')
                    ->map(fn ($v) => (int) $v)
                    ->all();
            }

            $allCategories = MapCategory::where('map_region_id', $activeRegion->id)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();

            $parents  = $allCategories->where('depth', 1);
            $children = $allCategories->where('depth', 2)->groupBy('parent_hoyolab_id');

            foreach ($parents as $parent) {
                $childItems        = [];
                $parentFound       = 0;
                $parentMarkerTotal = 0;

                foreach ($children->get($parent->hoyolab_label_id, collect()) as $child) {
                    $mCount = $areaCountsByLabel !== null
                        ? (int) ($areaCountsByLabel[$child->hoyolab_label_id] ?? 0)
                        : (int) $child->marker_count;

                    if ($mCount <= 0) {
                        continue;
                    }

                    $fCount = (int) ($foundCountsByLabel[$child->hoyolab_label_id] ?? 0);
                    $parentFound       += $fCount;
                    $parentMarkerTotal += $mCount;

                    if ($child->is_exploration) {
                        $totalExpMarkers += $mCount;
                        $totalExpFound   += $fCount;
                    }

                    $childItems[] = [
                        'label_id'       => $child->hoyolab_label_id,
                        'name'           => $child->name,
                        'icon_url'       => $child->icon_url,
                        'marker_count'   => $mCount,
                        'found_count'    => $fCount,
                        'is_exploration' => (bool) $child->is_exploration,
                    ];
                }

                if (empty($childItems)) {
                    continue;
                }

                $categoryTree[] = [
                    'label_id'       => $parent->hoyolab_label_id,
                    'name'           => $parent->name,
                    'icon_url'       => $parent->icon_url,
                    'marker_count'   => $parentMarkerTotal,
                    'found_count'    => $parentFound,
                    'is_exploration' => (bool) $parent->is_exploration,
                    'children'       => $childItems,
                ];
            }
        }

        return view('interactive_map.index', [
            'title'           => 'Peta Interaktif Eksplorasi',
            'accounts'        => $accounts,
            'activeAccount'   => $activeAccount,
            'regions'         => $regions,
            'activeRegion'    => $activeRegion,
            'areasList'       => $areasList,
            'selectedAreaId'  => $selectedAreaId,
            'activeArea'      => $activeArea,
            'savedPreference' => $savedPreference,
            'supportedMaps'   => InteractiveMapSyncService::SUPPORTED_MAPS,
            'categoryTree'    => $categoryTree,
            'totalExpMarkers' => $totalExpMarkers,
            'totalExpFound'   => $totalExpFound,
        ]);
    }

    /**
     * Ambil daftar marker berdasarkan kategori (label_ids) dan wilayah (area_id) yang aktif.
     */
    public function markers(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'map_region_id' => ['required', 'integer', 'exists:map_regions,id'],
            'label_ids'     => ['nullable', 'string'],
            'account_id'    => ['nullable', 'integer'],
            'area_id'       => ['nullable', 'integer'],
        ]);

        $regionId = (int) $validated['map_region_id'];
        $areaId   = !empty($validated['area_id']) ? (int) $validated['area_id'] : null;
        $rawIds   = trim((string) ($validated['label_ids'] ?? ''));

        if ($rawIds === '') {
            return response()->json(['markers' => []]);
        }

        $labelIds = array_values(array_unique(array_filter(
            array_map('intval', explode(',', $rawIds)),
            fn (int $id) => $id > 0
        )));

        if (empty($labelIds)) {
            return response()->json(['markers' => []]);
        }

        $accountId = null;
        if (!empty($validated['account_id'])) {
            $acc = GameAccount::find((int) $validated['account_id']);
            if ($acc) {
                $accountId = $acc->id;
            }
        }

        $query = MapMarker::where('map_region_id', $regionId)
            ->whereIn('hoyolab_label_id', $labelIds);

        if ($areaId !== null && $areaId > 0) {
            $query->where('area_id', $areaId);
        }

        $markers = $query
            ->select(['id', 'hoyolab_point_id', 'hoyolab_label_id', 'area_id', 'x_pos', 'y_pos', 'z_level'])
            ->get();

        $userMap = [];
        if ($accountId && $markers->isNotEmpty()) {
            $pointIds = $markers->pluck('hoyolab_point_id')->all();
            $userMap  = UserMapMarker::where('game_account_id', $accountId)
                ->where('map_region_id', $regionId)
                ->whereIn('hoyolab_point_id', $pointIds)
                ->get(['hoyolab_point_id', 'is_found', 'notes'])
                ->keyBy('hoyolab_point_id')
                ->all();
        }

        $payload = $markers->map(function (MapMarker $m) use ($userMap) {
            $um = $userMap[$m->hoyolab_point_id] ?? null;

            return [
                'id'       => $m->id,
                'point_id' => $m->hoyolab_point_id,
                'label_id' => $m->hoyolab_label_id,
                'area_id'  => $m->area_id,
                'x'        => $m->x_pos,
                'y'        => $m->y_pos,
                'z'        => $m->z_level,
                'found'    => $um ? (bool) $um->is_found : false,
                'notes'    => $um?->notes,
            ];
        })->values();

        return response()->json(['markers' => $payload]);
    }

    /**
     * Ambil detail marker (gambar panduan puzzle/chest + deskripsi + video) secara on-demand.
     */
    public function pointDetail(Request $request, MapMarker $mapMarker): JsonResponse
    {
        $lang         = (string) $request->query('lang', 'id-id');
        $forceRefresh = $request->boolean('refresh', false);
        $accountId    = $request->query('account_id') ? (int) $request->query('account_id') : null;

        $region = $mapMarker->region;
        if (!$region) {
            return response()->json(['message' => 'Region peta tidak ditemukan.'], 404);
        }

        $detail = $this->syncService->fetchPointDetail($region, $mapMarker, $lang, $forceRefresh);

        $category = MapCategory::where('map_region_id', $region->id)
            ->where('hoyolab_label_id', $mapMarker->hoyolab_label_id)
            ->first(['name', 'icon_url']);

        $userState = null;
        if ($accountId) {
            $acc = GameAccount::find($accountId);
            if ($acc) {
                $userState = UserMapMarker::where('game_account_id', $acc->id)
                    ->where('map_region_id', $region->id)
                    ->where('hoyolab_point_id', $mapMarker->hoyolab_point_id)
                    ->first(['is_found', 'notes', 'found_at']);
            }
        }

        return response()->json([
            'id'            => $mapMarker->id,
            'point_id'      => $mapMarker->hoyolab_point_id,
            'label_id'      => $mapMarker->hoyolab_label_id,
            'category_name' => $category?->name ?? 'Marker',
            'category_icon' => $category?->icon_url,
            'x'             => $mapMarker->x_pos,
            'y'             => $mapMarker->y_pos,
            'content'       => $detail['content'],
            'img'           => $detail['img'],
            'video'         => $detail['video'],
            'lang'          => $detail['lang'],
            'from_cache'    => $detail['from_cache'],
            'is_found'      => $userState ? (bool) $userState->is_found : false,
            'notes'         => $userState?->notes,
            'found_at'      => $userState?->found_at?->diffForHumans(),
        ]);
    }

    /**
     * Tandai / batal tandai marker sebagai "Sudah Diambil / Found" untuk GameAccount milik user login.
     */
    public function toggleFound(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'game_account_id'  => ['required', 'integer'],
            'map_region_id'    => ['required', 'integer', 'exists:map_regions,id'],
            'hoyolab_point_id' => ['required', 'integer'],
            'area_id'          => ['nullable', 'integer'],
            'is_found'         => ['nullable', 'boolean'],
            'notes'            => ['nullable', 'string', 'max:500'],
        ]);

        $account  = GameAccount::findOrFail((int) $validated['game_account_id']);
        $regionId = (int) $validated['map_region_id'];
        $pointId  = (int) $validated['hoyolab_point_id'];
        $areaId   = !empty($validated['area_id']) ? (int) $validated['area_id'] : null;

        $record = UserMapMarker::firstOrNew([
            'game_account_id'  => $account->id,
            'map_region_id'    => $regionId,
            'hoyolab_point_id' => $pointId,
        ]);

        if (array_key_exists('is_found', $validated) && $validated['is_found'] !== null) {
            $newFound = (bool) $validated['is_found'];
        } else {
            $newFound = $record->exists ? !$record->is_found : true;
        }

        $record->is_found = $newFound;
        $record->found_at = $newFound ? now() : null;

        if (array_key_exists('notes', $validated)) {
            $record->notes = $validated['notes'] !== '' ? $validated['notes'] : null;
        }

        $record->save();

        $labelId = MapMarker::where('map_region_id', $regionId)
            ->where('hoyolab_point_id', $pointId)
            ->value('hoyolab_label_id');

        $labelFoundCount = 0;
        if ($labelId) {
            $cntQuery = DB::table('user_map_markers as umm')
                ->join('map_markers as mm', function ($join) {
                    $join->on('mm.map_region_id', '=', 'umm.map_region_id')
                         ->on('mm.hoyolab_point_id', '=', 'umm.hoyolab_point_id');
                })
                ->where('umm.game_account_id', $account->id)
                ->where('umm.map_region_id', $regionId)
                ->where('mm.hoyolab_label_id', $labelId)
                ->where('umm.is_found', true);

            if ($areaId !== null && $areaId > 0) {
                $cntQuery->where('mm.area_id', $areaId);
            }

            $labelFoundCount = (int) $cntQuery->count();
        }

        return response()->json([
            'ok'                => true,
            'hoyolab_point_id'  => $pointId,
            'hoyolab_label_id'  => $labelId,
            'is_found'          => $record->is_found,
            'notes'             => $record->notes,
            'label_found_count' => $labelFoundCount,
        ]);
    }

    /**
     * Tandai semua marker dalam satu Grup Kategori atau satu Item (label_ids) sebagai selesai / belum selesai,
     * mengikuti wilayah (area_id) yang sedang dipilih.
     */
    public function bulkFound(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'game_account_id' => ['required', 'integer'],
            'map_region_id'   => ['required', 'integer', 'exists:map_regions,id'],
            'label_ids'       => ['required', 'array', 'min:1'],
            'label_ids.*'     => ['integer'],
            'area_id'         => ['nullable', 'integer'],
            'is_found'        => ['required', 'boolean'],
        ]);

        $account  = GameAccount::findOrFail((int) $validated['game_account_id']);
        $regionId = (int) $validated['map_region_id'];
        $areaId   = !empty($validated['area_id']) && (int) $validated['area_id'] > 0
            ? (int) $validated['area_id']
            : null;
        $isFound  = (bool) $validated['is_found'];

        $labelIds = array_values(array_unique(array_filter(
            array_map('intval', $validated['label_ids']),
            fn (int $id) => $id > 0
        )));

        if (empty($labelIds)) {
            return response()->json(['ok' => false, 'message' => 'Tidak ada kategori yang dipilih.'], 422);
        }

        $markerQuery = MapMarker::where('map_region_id', $regionId)
            ->whereIn('hoyolab_label_id', $labelIds);

        if ($areaId !== null) {
            $markerQuery->where('area_id', $areaId);
        }

        $pointIds = $markerQuery->pluck('hoyolab_point_id')->all();

        $now      = now();
        $foundAt  = $isFound ? $now : null;
        $affected = count($pointIds);

        if ($affected > 0) {
            foreach (array_chunk($pointIds, 1000) as $chunk) {
                $rows = [];
                foreach ($chunk as $pid) {
                    $rows[] = [
                        'game_account_id'  => $account->id,
                        'map_region_id'    => $regionId,
                        'hoyolab_point_id' => (int) $pid,
                        'is_found'         => $isFound,
                        'found_at'         => $foundAt,
                        'created_at'       => $now,
                        'updated_at'       => $now,
                    ];
                }

                UserMapMarker::upsert(
                    $rows,
                    ['game_account_id', 'map_region_id', 'hoyolab_point_id'],
                    ['is_found', 'found_at', 'updated_at']
                );
            }
        }

        // Hitung ulang found_count per label_id yang terdampak (sesuai area_id aktif)
        $cntQuery = DB::table('user_map_markers as umm')
            ->join('map_markers as mm', function ($join) {
                $join->on('mm.map_region_id', '=', 'umm.map_region_id')
                     ->on('mm.hoyolab_point_id', '=', 'umm.hoyolab_point_id');
            })
            ->where('umm.game_account_id', $account->id)
            ->where('umm.map_region_id', $regionId)
            ->whereIn('mm.hoyolab_label_id', $labelIds)
            ->where('umm.is_found', true);

        if ($areaId !== null) {
            $cntQuery->where('mm.area_id', $areaId);
        }

        $countsMap = $cntQuery
            ->select('mm.hoyolab_label_id', DB::raw('COUNT(*) as found_count'))
            ->groupBy('mm.hoyolab_label_id')
            ->pluck('found_count', 'hoyolab_label_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        $countsByLabel = [];
        foreach ($labelIds as $lid) {
            $countsByLabel[$lid] = (int) ($countsMap[$lid] ?? 0);
        }

        return response()->json([
            'ok'              => true,
            'is_found'        => $isFound,
            'affected'        => $affected,
            'counts_by_label' => $countsByLabel,
        ]);
    }

    /**
     * Multi Tandai: tandai beberapa titik spesifik (point_ids) sekaligus sebagai selesai / belum selesai.
     */
    public function bulkPoints(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'game_account_id' => ['required', 'integer'],
            'map_region_id'   => ['required', 'integer', 'exists:map_regions,id'],
            'point_ids'       => ['required', 'array', 'min:1'],
            'point_ids.*'     => ['integer'],
            'area_id'         => ['nullable', 'integer'],
            'is_found'        => ['required', 'boolean'],
        ]);

        $account  = GameAccount::findOrFail((int) $validated['game_account_id']);
        $regionId = (int) $validated['map_region_id'];
        $areaId   = !empty($validated['area_id']) && (int) $validated['area_id'] > 0
            ? (int) $validated['area_id']
            : null;
        $isFound  = (bool) $validated['is_found'];

        $pointIds = array_values(array_unique(array_filter(
            array_map('intval', $validated['point_ids']),
            fn (int $id) => $id > 0
        )));

        if (empty($pointIds)) {
            return response()->json(['ok' => false, 'message' => 'Tidak ada titik yang dipilih.'], 422);
        }

        // Validasi bahwa point_ids ada di map_region ini dan ambil label_id terkait
        $validMarkers = MapMarker::where('map_region_id', $regionId)
            ->whereIn('hoyolab_point_id', $pointIds)
            ->get(['hoyolab_point_id', 'hoyolab_label_id']);

        $validPointIds = $validMarkers->pluck('hoyolab_point_id')->all();
        $touchedLabels = $validMarkers->pluck('hoyolab_label_id')->unique()->values()->all();

        $now      = now();
        $foundAt  = $isFound ? $now : null;
        $affected = count($validPointIds);

        if ($affected > 0) {
            foreach (array_chunk($validPointIds, 500) as $chunk) {
                $rows = [];
                foreach ($chunk as $pid) {
                    $rows[] = [
                        'game_account_id'  => $account->id,
                        'map_region_id'    => $regionId,
                        'hoyolab_point_id' => (int) $pid,
                        'is_found'         => $isFound,
                        'found_at'         => $foundAt,
                        'created_at'       => $now,
                        'updated_at'       => $now,
                    ];
                }

                UserMapMarker::upsert(
                    $rows,
                    ['game_account_id', 'map_region_id', 'hoyolab_point_id'],
                    ['is_found', 'found_at', 'updated_at']
                );
            }
        }

        // Hitung ulang found_count untuk label yang terdampak
        $countsByLabel = [];
        if (!empty($touchedLabels)) {
            $cntQuery = DB::table('user_map_markers as umm')
                ->join('map_markers as mm', function ($join) {
                    $join->on('mm.map_region_id', '=', 'umm.map_region_id')
                         ->on('mm.hoyolab_point_id', '=', 'umm.hoyolab_point_id');
                })
                ->where('umm.game_account_id', $account->id)
                ->where('umm.map_region_id', $regionId)
                ->whereIn('mm.hoyolab_label_id', $touchedLabels)
                ->where('umm.is_found', true);

            if ($areaId !== null) {
                $cntQuery->where('mm.area_id', $areaId);
            }

            $countsMap = $cntQuery
                ->select('mm.hoyolab_label_id', DB::raw('COUNT(*) as found_count'))
                ->groupBy('mm.hoyolab_label_id')
                ->pluck('found_count', 'hoyolab_label_id')
                ->map(fn ($v) => (int) $v)
                ->all();

            foreach ($touchedLabels as $lid) {
                $countsByLabel[$lid] = (int) ($countsMap[$lid] ?? 0);
            }
        }

        return response()->json([
            'ok'              => true,
            'is_found'        => $isFound,
            'affected'        => $affected,
            'point_ids'       => $validPointIds,
            'counts_by_label' => $countsByLabel,
        ]);
    }

    /**
     * Simpan preferensi filter (wilayah terpilih, kategori aktif, mode tab, hide_found, show_anchors)
     * ke database per GameAccount agar saat dibuka kembali tidak perlu memilih ulang.
     */
    public function savePreferences(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'game_account_id'  => ['required', 'integer'],
            'map_region_id'    => ['required', 'integer', 'exists:map_regions,id'],
            'selected_area_id' => ['nullable', 'integer'],
            'active_label_ids' => ['nullable', 'array'],
            'active_label_ids.*' => ['integer'],
            'tab_mode'         => ['nullable', 'in:exploration,all'],
            'hide_found'       => ['nullable', 'boolean'],
            'show_anchors'     => ['nullable', 'boolean'],
        ]);

        $account = GameAccount::findOrFail((int) $validated['game_account_id']);

        $selectedAreaId = !empty($validated['selected_area_id']) && (int) $validated['selected_area_id'] > 0
            ? (int) $validated['selected_area_id']
            : null;

        $activeLabelIds = array_values(array_unique(array_map(
            'intval',
            $validated['active_label_ids'] ?? []
        )));

        $pref = UserMapPreference::updateOrCreate(
            [
                'game_account_id' => $account->id,
                'map_region_id'   => (int) $validated['map_region_id'],
            ],
            [
                'selected_area_id' => $selectedAreaId,
                'active_label_ids' => $activeLabelIds,
                'tab_mode'         => $validated['tab_mode'] ?? 'exploration',
                'hide_found'       => (bool) ($validated['hide_found'] ?? false),
                'show_anchors'     => (bool) ($validated['show_anchors'] ?? true),
            ]
        );

        return response()->json([
            'ok'         => true,
            'message'    => 'Filter & wilayah berhasil disimpan.',
            'preference' => $pref,
        ]);
    }

    /**
     * Sinkronisasi data peta dari HoYoLAB Public API (on-demand dari tombol Sync di UI).
     */
    public function sync(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'hoyolab_map_id' => ['required', 'integer'],
            'lang'           => ['nullable', 'in:id-id,en-us'],
        ]);

        $mapId = (int) $validated['hoyolab_map_id'];
        if (!array_key_exists($mapId, InteractiveMapSyncService::SUPPORTED_MAPS)) {
            return response()->json([
                'ok'      => false,
                'message' => 'Map ID tidak didukung.',
            ], 422);
        }

        $lang = (string) ($validated['lang'] ?? 'id-id');

        try {
            $result = $this->syncService->syncMap($mapId, $lang);

            return response()->json([
                'ok'      => true,
                'message' => "Berhasil sinkronisasi {$result['name']} ({$result['markers']} marker, {$result['categories']} kategori).",
                'data'    => $result,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok'      => false,
                'message' => 'Gagal sinkronisasi peta: ' . $e->getMessage(),
            ], 500);
        }
    }
}
