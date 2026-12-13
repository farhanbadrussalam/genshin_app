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
        $this->syncService->ensureLayeredExplorationSchema();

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

        $this->syncService->ensureLayeredExplorationSchema();

        $markers = $query
            ->select(['id', 'hoyolab_point_id', 'hoyolab_label_id', 'area_id', 'x_pos', 'y_pos', 'z_level', 'icon_sign', 'point_group_id', 'floor_id'])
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
                'id'        => $m->id,
                'point_id'  => $m->hoyolab_point_id,
                'label_id'  => $m->hoyolab_label_id,
                'area_id'   => $m->area_id,
                'x'         => $m->x_pos,
                'y'         => $m->y_pos,
                'z'         => $m->z_level,
                'icon_sign' => (int) ($m->icon_sign ?? 0),
                'group_id'  => $m->point_group_id ? (int) $m->point_group_id : null,
                'floor_id'  => $m->floor_id ? (int) $m->floor_id : null,
                'found'     => $um ? (bool) $um->is_found : false,
                'notes'     => $um?->notes,
            ];
        })->values();

        return response()->json(['markers' => $payload]);
    }

    /**
     * Ambil petunjuk akses masuk (daftar pintu masuk gua/jalur bawah/lubang air + waypoint terdekat + arahan)
     * untuk zona berlapis (group_id/floor_id) atau marker bawah tanah/bawah air tertentu.
     */
    public function accessGuide(Request $request): JsonResponse
    {
        $this->syncService->ensureLayeredExplorationSchema();

        $validated = $request->validate([
            'map_region_id' => ['required', 'integer', 'exists:map_regions,id'],
            'group_id'      => ['nullable', 'integer'],
            'floor_id'      => ['nullable', 'integer'],
            'marker_id'     => ['nullable', 'integer'],
        ]);

        $region = MapRegion::findOrFail((int) $validated['map_region_id']);
        $targetMarker = null;

        if (!empty($validated['marker_id'])) {
            $targetMarker = MapMarker::where('map_region_id', $region->id)
                ->where('id', (int) $validated['marker_id'])
                ->first();
        }

        $groupId = !empty($validated['group_id'])
            ? (int) $validated['group_id']
            : ($targetMarker?->point_group_id ? (int) $targetMarker->point_group_id : null);

        $floorId = !empty($validated['floor_id'])
            ? (int) $validated['floor_id']
            : ($targetMarker?->floor_id ? (int) $targetMarker->floor_id : null);

        $group       = $groupId ? $this->findPointGroup($region, $groupId) : null;
        $activeFloor = null;

        // Kumpulkan entrance_ids per floor di dalam group
        $entranceMetaByPointId = [];
        if ($group) {
            $floors = is_array($group['floors'] ?? null) ? $group['floors'] : [];
            foreach ($floors as $idx => $fl) {
                $fid   = (int) ($fl['floor_id'] ?? 0);
                $fname = (string) ($fl['name'] ?? ('Lapisan ' . ($idx + 1)));

                if ($floorId !== null && $fid === $floorId) {
                    $activeFloor = $fl;
                }

                foreach ((array) ($fl['entrance_ids'] ?? []) as $eid) {
                    $eidInt = (int) $eid;
                    if ($eidInt <= 0) {
                        continue;
                    }
                    if (!isset($entranceMetaByPointId[$eidInt])) {
                        $entranceMetaByPointId[$eidInt] = [
                            'floor_ids'       => [],
                            'floor_names'     => [],
                            'is_active_floor' => false,
                        ];
                    }
                    if (!in_array($fid, $entranceMetaByPointId[$eidInt]['floor_ids'], true)) {
                        $entranceMetaByPointId[$eidInt]['floor_ids'][]   = $fid;
                        $entranceMetaByPointId[$eidInt]['floor_names'][] = $fname;
                    }
                    if ($floorId === null || $fid === $floorId) {
                        $entranceMetaByPointId[$eidInt]['is_active_floor'] = true;
                    }
                }
            }

            if ($activeFloor === null && !empty($floors)) {
                $defIdx      = (int) ($group['default_floor_index'] ?? 0);
                $activeFloor = $floors[$defIdx] ?? $floors[0];
                $floorId     = (int) ($activeFloor['floor_id'] ?? 0);
                foreach ($entranceMetaByPointId as $eid => &$meta) {
                    $meta['is_active_floor'] = in_array($floorId, $meta['floor_ids'], true);
                }
                unset($meta);
            }
        }

        // Tentukan titik referensi (marker target atau pusat lantai/group) untuk hitung jarak & fallback terdekat
        $refX = null;
        $refY = null;
        if ($targetMarker) {
            $refX = (float) $targetMarker->x_pos;
            $refY = (float) $targetMarker->y_pos;
        } elseif ($activeFloor && is_array($activeFloor['overlay'] ?? null)) {
            $ov   = $activeFloor['overlay'];
            $refX = (((float) ($ov['min_x'] ?? 0)) + ((float) ($ov['max_x'] ?? 0))) / 2;
            $refY = (((float) ($ov['min_y'] ?? 0)) + ((float) ($ov['max_y'] ?? 0))) / 2;
        } elseif ($group) {
            $refX = (float) ($group['anchor_x'] ?? 0);
            $refY = (float) ($group['anchor_y'] ?? 0);
        }

        $entranceMarkers  = collect();
        $isNearbyFallback = false;

        if (!empty($entranceMetaByPointId)) {
            $entranceMarkers = MapMarker::where('map_region_id', $region->id)
                ->whereIn('hoyolab_point_id', array_keys($entranceMetaByPointId))
                ->get(['id', 'hoyolab_point_id', 'hoyolab_label_id', 'area_id', 'x_pos', 'y_pos', 'z_level', 'icon_sign', 'point_group_id', 'floor_id', 'cached_img_url', 'cached_content', 'cached_video_url']);
        }

        // Fallback cerdas: jika lantai/marker bawah tanah tidak punya entrance_ids resmi di HoYoLAB,
        // cari pintu masuk gua / lubang air / jalur bawah terdekat di sekitar koordinat target.
        if ($entranceMarkers->isEmpty() && $refX !== null && $refY !== null) {
            $isNearbyFallback = true;
            $searchRadius     = 1400.0;
            $candidates       = MapMarker::where('map_region_id', $region->id)
                ->whereIn('hoyolab_label_id', InteractiveMapSyncService::ENTRANCE_LABEL_IDS)
                ->whereBetween('x_pos', [$refX - $searchRadius, $refX + $searchRadius])
                ->whereBetween('y_pos', [$refY - $searchRadius, $refY + $searchRadius])
                ->get(['id', 'hoyolab_point_id', 'hoyolab_label_id', 'area_id', 'x_pos', 'y_pos', 'z_level', 'icon_sign', 'point_group_id', 'floor_id', 'cached_img_url', 'cached_content', 'cached_video_url']);

            $entranceMarkers = $candidates
                ->sortBy(fn (MapMarker $m) => hypot($m->x_pos - $refX, $m->y_pos - $refY))
                ->take(4)
                ->values();
        }

        // Ambil kategori untuk label pintu masuk & waypoint
        $neededLabelIds = array_values(array_unique(array_merge(
            $entranceMarkers->pluck('hoyolab_label_id')->map(fn ($v) => (int) $v)->all(),
            InteractiveMapSyncService::WAYPOINT_LABEL_IDS
        )));

        $categoryMap = MapCategory::where('map_region_id', $region->id)
            ->whereIn('hoyolab_label_id', $neededLabelIds)
            ->get(['hoyolab_label_id', 'name', 'icon_url'])
            ->keyBy('hoyolab_label_id');

        // Ambil Teleport Waypoint / Statue of The Seven di sekitar area pintu masuk untuk petunjuk rute tercepat
        $waypoints = collect();
        if ($entranceMarkers->isNotEmpty() || ($refX !== null && $refY !== null)) {
            $allXs = $entranceMarkers->pluck('x_pos')->map(fn ($v) => (float) $v)->all();
            $allYs = $entranceMarkers->pluck('y_pos')->map(fn ($v) => (float) $v)->all();
            if ($refX !== null && $refY !== null) {
                $allXs[] = $refX;
                $allYs[] = $refY;
            }
            $pad  = 1800.0;
            $minX = min($allXs) - $pad;
            $maxX = max($allXs) + $pad;
            $minY = min($allYs) - $pad;
            $maxY = max($allYs) + $pad;

            $waypoints = MapMarker::where('map_region_id', $region->id)
                ->whereIn('hoyolab_label_id', InteractiveMapSyncService::WAYPOINT_LABEL_IDS)
                ->whereBetween('x_pos', [$minX, $maxX])
                ->whereBetween('y_pos', [$minY, $maxY])
                ->get(['id', 'hoyolab_point_id', 'hoyolab_label_id', 'x_pos', 'y_pos', 'icon_sign']);
        }

        $targetIconSign = $targetMarker ? (int) ($targetMarker->icon_sign ?? 0) : 0;

        $entrancesPayload = $entranceMarkers->map(function (MapMarker $em) use (
            $entranceMetaByPointId,
            $categoryMap,
            $waypoints,
            $refX,
            $refY,
            $targetIconSign,
            $activeFloor,
            $isNearbyFallback
        ) {
            $cat  = $categoryMap->get($em->hoyolab_label_id);
            $meta = $entranceMetaByPointId[$em->hoyolab_point_id] ?? [
                'floor_ids'       => $activeFloor ? [(int) ($activeFloor['floor_id'] ?? 0)] : [],
                'floor_names'     => $activeFloor ? [(string) ($activeFloor['name'] ?? 'Lapisan Aktif')] : [],
                'is_active_floor' => true,
            ];

            $distToTarget = ($refX !== null && $refY !== null)
                ? (int) round(hypot($em->x_pos - $refX, $em->y_pos - $refY))
                : null;

            $dirFromTarget = ($refX !== null && $refY !== null)
                ? $this->compassDirection($refX, $refY, (float) $em->x_pos, (float) $em->y_pos)
                : null;

            $nearestWp = $this->findNearestWaypoint((float) $em->x_pos, (float) $em->y_pos, $waypoints, $categoryMap, (int) $em->hoyolab_point_id);
            $labelName = $cat?->name ?? 'Pintu Masuk';

            return [
                'id'                    => $em->id,
                'point_id'              => $em->hoyolab_point_id,
                'label_id'              => $em->hoyolab_label_id,
                'label_name'            => $labelName,
                'icon_url'              => $cat?->icon_url,
                'x'                     => $em->x_pos,
                'y'                     => $em->y_pos,
                'z'                     => $em->z_level,
                'icon_sign'             => (int) ($em->icon_sign ?? 0),
                'is_active_floor'       => (bool) $meta['is_active_floor'],
                'floor_ids'             => $meta['floor_ids'],
                'floor_names'           => $meta['floor_names'],
                'distance_to_target'    => $distToTarget,
                'direction_from_target' => $dirFromTarget,
                'access_hint'           => $this->buildAccessHint(
                    (int) $em->hoyolab_label_id,
                    $labelName,
                    $meta['floor_names'],
                    $targetIconSign,
                    $isNearbyFallback,
                    $nearestWp
                ),
                'cached_img'            => $em->cached_img_url,
                'cached_content'        => $em->cached_content,
                'cached_video'          => $em->cached_video_url,
                'nearest_waypoint'      => $nearestWp,
            ];
        })->sort(function (array $a, array $b): int {
            if ($a['is_active_floor'] !== $b['is_active_floor']) {
                return $b['is_active_floor'] <=> $a['is_active_floor'];
            }
            $da = $a['distance_to_target'] ?? PHP_INT_MAX;
            $db = $b['distance_to_target'] ?? PHP_INT_MAX;
            return $da <=> $db;
        })->values();

        // Jika tidak ada pintu masuk sama sekali namun ada Waypoint terdekat, sertakan sebagai referensi akses
        $fallbackWaypoint = null;
        if ($entrancesPayload->isEmpty() && $refX !== null && $refY !== null) {
            $fallbackWaypoint = $this->findNearestWaypoint($refX, $refY, $waypoints, $categoryMap, $targetMarker?->hoyolab_point_id);
        }

        return response()->json([
            'ok'                 => true,
            'group'              => $group ? [
                'group_id'     => $group['group_id'],
                'title'        => $group['title'],
                'surface_name' => $group['surface_name'] ?? 'Permukaan',
                'floors_count' => count($group['floors'] ?? []),
            ] : null,
            'active_floor'       => $activeFloor ? [
                'floor_id'   => $activeFloor['floor_id'],
                'name'       => $activeFloor['name'],
                'short_name' => $activeFloor['short_name'] ?? '',
            ] : null,
            'target'             => $targetMarker ? [
                'id'        => $targetMarker->id,
                'point_id'  => $targetMarker->hoyolab_point_id,
                'x'         => $targetMarker->x_pos,
                'y'         => $targetMarker->y_pos,
                'icon_sign' => $targetIconSign,
            ] : ($refX !== null && $refY !== null ? [
                'id'        => null,
                'point_id'  => null,
                'x'         => $refX,
                'y'         => $refY,
                'icon_sign' => 1,
            ] : null),
            'is_nearby_fallback' => $isNearbyFallback,
            'entrances'          => $entrancesPayload,
            'fallback_waypoint'  => $fallbackWaypoint,
        ]);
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

        // Lengkapi info lapisan (Penjelajahan Berlapis) jika marker terhubung ke point_group
        $layerMeta = [
            'group_id'       => $mapMarker->point_group_id ? (int) $mapMarker->point_group_id : null,
            'floor_id'       => $mapMarker->floor_id ? (int) $mapMarker->floor_id : null,
            'group_title'    => null,
            'floor_name'     => null,
            'has_overlay'    => false,
            'entrance_count' => 0,
        ];

        if ($mapMarker->point_group_id) {
            $grp = $this->findPointGroup($region, (int) $mapMarker->point_group_id);
            if ($grp) {
                $layerMeta['group_title']    = $grp['title'] ?? null;
                $layerMeta['has_overlay']    = (bool) ($grp['has_overlay'] ?? false);
                $layerMeta['entrance_count'] = (int) ($grp['total_entrances'] ?? 0);
                foreach ((array) ($grp['floors'] ?? []) as $fl) {
                    if ((int) ($fl['floor_id'] ?? 0) === (int) $mapMarker->floor_id) {
                        $layerMeta['floor_name'] = $fl['name'] ?? null;
                        break;
                    }
                }
            }
        }

        $rawContent          = $detail['content'];
        $displayContent      = $rawContent;
        $originalContent     = null;
        $isTranslated        = false;
        $translationProvider = null;

        if (
            $lang === 'id-id'
            && is_string($rawContent)
            && $this->syncService->shouldTranslateToIndonesian($rawContent, (string) ($detail['lang'] ?? 'id-id'))
        ) {
            $tr = $this->syncService->translateMarkerDescriptionToIndonesian($rawContent);
            if (!empty($tr['translated']) && trim($tr['translated']) !== trim($rawContent)) {
                $displayContent      = $tr['translated'];
                $originalContent     = $rawContent;
                $isTranslated        = true;
                $translationProvider = $tr['provider'];
            }
        }

        return response()->json([
            'id'                   => $mapMarker->id,
            'point_id'             => $mapMarker->hoyolab_point_id,
            'label_id'             => $mapMarker->hoyolab_label_id,
            'category_name'        => $category?->name ?? 'Marker',
            'category_icon'        => $category?->icon_url,
            'x'                    => $mapMarker->x_pos,
            'y'                    => $mapMarker->y_pos,
            'icon_sign'            => (int) ($mapMarker->icon_sign ?? 0),
            'group_id'             => $layerMeta['group_id'],
            'floor_id'             => $layerMeta['floor_id'],
            'group_title'          => $layerMeta['group_title'],
            'floor_name'           => $layerMeta['floor_name'],
            'has_overlay'          => $layerMeta['has_overlay'],
            'entrance_count'       => $layerMeta['entrance_count'],
            'content'              => $displayContent,
            'original_content'     => $originalContent,
            'is_translated'        => $isTranslated,
            'translation_provider' => $translationProvider,
            'img'                  => $detail['img'],
            'video'                => $detail['video'],
            'lang'                 => $detail['lang'],
            'from_cache'           => $detail['from_cache'],
            'is_found'             => $userState ? (bool) $userState->is_found : false,
            'notes'                => $userState?->notes,
            'found_at'             => $userState?->found_at?->diffForHumans(),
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
     * Simpan atau hapus catatan pribadi (notes) pada marker tertentu tanpa mengubah status is_found.
     */
    public function saveNote(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'game_account_id'  => ['required', 'integer'],
            'map_region_id'    => ['required', 'integer', 'exists:map_regions,id'],
            'hoyolab_point_id' => ['required', 'integer'],
            'notes'            => ['nullable', 'string', 'max:500'],
        ]);

        $account  = GameAccount::findOrFail((int) $validated['game_account_id']);
        $regionId = (int) $validated['map_region_id'];
        $pointId  = (int) $validated['hoyolab_point_id'];
        $cleanNote = trim((string) ($validated['notes'] ?? ''));
        $noteVal   = $cleanNote !== '' ? $cleanNote : null;

        $record = UserMapMarker::where('game_account_id', $account->id)
            ->where('map_region_id', $regionId)
            ->where('hoyolab_point_id', $pointId)
            ->first();

        if ($record) {
            if ($noteVal === null && !$record->is_found) {
                $record->delete();
                return response()->json([
                    'ok'               => true,
                    'hoyolab_point_id' => $pointId,
                    'notes'            => null,
                    'is_found'         => false,
                ]);
            }

            $record->notes = $noteVal;
            $record->save();

            return response()->json([
                'ok'               => true,
                'hoyolab_point_id' => $pointId,
                'notes'            => $record->notes,
                'is_found'         => (bool) $record->is_found,
            ]);
        }

        if ($noteVal !== null) {
            $record = UserMapMarker::create([
                'game_account_id'  => $account->id,
                'map_region_id'    => $regionId,
                'hoyolab_point_id' => $pointId,
                'is_found'         => false,
                'notes'            => $noteVal,
                'found_at'         => null,
            ]);
        }

        return response()->json([
            'ok'               => true,
            'hoyolab_point_id' => $pointId,
            'notes'            => $noteVal,
            'is_found'         => false,
        ]);
    }

    /**
     * Simpan preferensi filter (wilayah terpilih, kategori aktif, mode tab, hide_found, show_anchors,
     * altitude_filter, show_layer_badges, enable_clustering) ke database per GameAccount.
     */
    public function savePreferences(Request $request): JsonResponse
    {
        $this->syncService->ensureLayeredExplorationSchema();

        $validated = $request->validate([
            'game_account_id'    => ['required', 'integer'],
            'map_region_id'      => ['required', 'integer', 'exists:map_regions,id'],
            'selected_area_id'   => ['nullable', 'integer'],
            'active_label_ids'   => ['nullable', 'array'],
            'active_label_ids.*' => ['integer'],
            'tab_mode'           => ['nullable', 'in:exploration,all'],
            'hide_found'         => ['nullable', 'boolean'],
            'show_anchors'       => ['nullable', 'boolean'],
            'altitude_filter'    => ['nullable', 'in:all,surface,underground'],
            'show_layer_badges'  => ['nullable', 'boolean'],
            'enable_clustering'  => ['nullable', 'boolean'],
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
                'selected_area_id'  => $selectedAreaId,
                'active_label_ids'  => $activeLabelIds,
                'tab_mode'          => $validated['tab_mode'] ?? 'exploration',
                'hide_found'        => (bool) ($validated['hide_found'] ?? false),
                'show_anchors'      => (bool) ($validated['show_anchors'] ?? true),
                'altitude_filter'   => $validated['altitude_filter'] ?? 'all',
                'show_layer_badges' => array_key_exists('show_layer_badges', $validated)
                    ? (bool) $validated['show_layer_badges']
                    : true,
                'enable_clustering' => array_key_exists('enable_clustering', $validated)
                    ? (bool) $validated['enable_clustering']
                    : true,
            ]
        );

        return response()->json([
            'ok'         => true,
            'message'    => 'Filter & wilayah berhasil disimpan.',
            'preference' => $pref,
        ]);
    }

    /**
     * Ekspor backup progres peta (marker sudah diambil & catatan pribadi) dalam format JSON portabel
     * berbasis hoyolab_map_id & hoyolab_point_id per GameAccount.
     */
    public function exportProgress(Request $request)
    {
        $validated = $request->validate([
            'game_account_id' => ['required', 'integer'],
            'map_region_id'   => ['nullable', 'integer', 'exists:map_regions,id'],
            'scope'           => ['nullable', 'in:all,current'],
        ]);

        $account = GameAccount::findOrFail((int) $validated['game_account_id']);
        $scope   = (string) ($validated['scope'] ?? 'all');
        $regionFilterId = ($scope === 'current' && !empty($validated['map_region_id']))
            ? (int) $validated['map_region_id']
            : null;

        $query = DB::table('user_map_markers as umm')
            ->join('map_regions as mr', 'mr.id', '=', 'umm.map_region_id')
            ->where('umm.game_account_id', $account->id)
            ->where(function ($q) {
                $q->where('umm.is_found', true)
                  ->orWhere(function ($q2) {
                      $q2->whereNotNull('umm.notes')
                         ->where('umm.notes', '!=', '');
                  });
            });

        if ($regionFilterId !== null) {
            $query->where('umm.map_region_id', $regionFilterId);
        }

        $rows = $query
            ->orderBy('mr.hoyolab_map_id')
            ->orderBy('umm.hoyolab_point_id')
            ->get([
                'mr.hoyolab_map_id',
                'mr.name as map_name',
                'umm.hoyolab_point_id',
                'umm.is_found',
                'umm.notes',
                'umm.found_at',
            ]);

        $mapsGrouped = [];
        $foundTotal  = 0;
        $notesTotal  = 0;

        foreach ($rows as $r) {
            $hMapId = (int) $r->hoyolab_map_id;
            if (!isset($mapsGrouped[$hMapId])) {
                $mapsGrouped[$hMapId] = [
                    'hoyolab_map_id' => $hMapId,
                    'name'           => (string) $r->map_name,
                    'markers'        => [],
                ];
            }

            $isFound = (bool) $r->is_found;
            $note    = ($r->notes !== null && trim((string) $r->notes) !== '') ? (string) $r->notes : null;
            if ($isFound) {
                $foundTotal++;
            }
            if ($note !== null) {
                $notesTotal++;
            }

            $mapsGrouped[$hMapId]['markers'][] = [
                'point_id' => (int) $r->hoyolab_point_id,
                'is_found' => $isFound,
                'notes'    => $note,
                'found_at' => $r->found_at ? (string) $r->found_at : null,
            ];
        }

        $backup = [
            'app'            => 'Akasha Hub - Peta Interaktif',
            'format_version' => 1,
            'exported_at'    => now()->toIso8601String(),
            'scope'          => $regionFilterId !== null ? 'current' : 'all',
            'account'        => [
                'uid'      => (string) $account->uid,
                'nickname' => (string) ($account->nickname ?? ''),
            ],
            'summary'        => [
                'maps_count'    => count($mapsGrouped),
                'total_records' => $rows->count(),
                'found_count'   => $foundTotal,
                'notes_count'   => $notesTotal,
            ],
            'maps'           => array_values($mapsGrouped),
        ];

        $safeUid  = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $account->uid) ?: 'account';
        $filename = "akasha-map-backup-{$safeUid}-" . now()->format('Ymd-His') . '.json';

        return response(
            json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            200,
            [
                'Content-Type'        => 'application/json; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]
        );
    }

    /**
     * Impor backup progres peta JSON (mode merge / replace) ke GameAccount aktif.
     */
    public function importProgress(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'game_account_id' => ['required', 'integer'],
            'mode'            => ['required', 'in:merge,replace'],
            'fallback_map_id' => ['nullable', 'integer'],
            'backup'          => ['required', 'array'],
        ]);

        $account       = GameAccount::findOrFail((int) $validated['game_account_id']);
        $mode          = (string) $validated['mode'];
        $fallbackMapId = !empty($validated['fallback_map_id']) ? (int) $validated['fallback_map_id'] : 2;
        $backup        = $validated['backup'];

        // Normalisasi format input: dukung format resmi Akasha Hub v1 (`maps: [...]`) maupun format ringkas (`point_ids: [...]`)
        $normalizedMaps = [];
        if (isset($backup['maps']) && is_array($backup['maps'])) {
            foreach ($backup['maps'] as $mEntry) {
                if (!is_array($mEntry)) {
                    continue;
                }
                $hMapId = (int) ($mEntry['hoyolab_map_id'] ?? $mEntry['map_id'] ?? 0);
                if ($hMapId <= 0 || !is_array($mEntry['markers'] ?? null)) {
                    continue;
                }
                $normalizedMaps[$hMapId] = $mEntry['markers'];
            }
        } elseif (isset($backup['point_ids']) && is_array($backup['point_ids'])) {
            $hMapId = (int) ($backup['hoyolab_map_id'] ?? $backup['map_id'] ?? $fallbackMapId);
            $normalizedMaps[$hMapId] = array_map(
                fn ($pid) => ['point_id' => (int) $pid, 'is_found' => true, 'notes' => null],
                $backup['point_ids']
            );
        } elseif (array_is_list($backup) && !empty($backup) && is_numeric($backup[0])) {
            $normalizedMaps[$fallbackMapId] = array_map(
                fn ($pid) => ['point_id' => (int) $pid, 'is_found' => true, 'notes' => null],
                $backup
            );
        }

        if (empty($normalizedMaps)) {
            return response()->json([
                'ok'      => false,
                'message' => 'Format file backup JSON tidak valid atau tidak berisi data marker.',
            ], 422);
        }

        $regionsByHoyolabId = MapRegion::whereIn('hoyolab_map_id', array_keys($normalizedMaps))
            ->get(['id', 'hoyolab_map_id', 'name'])
            ->keyBy('hoyolab_map_id');

        $now             = now();
        $importedMaps    = 0;
        $importedRecords = 0;
        $foundImported   = 0;
        $notesImported   = 0;
        $skippedMaps     = [];

        foreach ($normalizedMaps as $hMapId => $rawMarkers) {
            $region = $regionsByHoyolabId->get($hMapId);
            if (!$region) {
                $skippedMaps[] = InteractiveMapSyncService::SUPPORTED_MAPS[$hMapId] ?? "Map #{$hMapId}";
                continue;
            }

            // Dedup per point_id dalam file
            $deduped = [];
            foreach ($rawMarkers as $item) {
                if (is_numeric($item)) {
                    $pid = (int) $item;
                    if ($pid > 0) {
                        $deduped[$pid] = ['is_found' => true, 'notes' => null, 'found_at' => $now];
                    }
                    continue;
                }
                if (!is_array($item)) {
                    continue;
                }
                $pid = (int) ($item['point_id'] ?? $item['hoyolab_point_id'] ?? 0);
                if ($pid <= 0) {
                    continue;
                }
                $isFound = array_key_exists('is_found', $item) ? (bool) $item['is_found'] : true;
                $rawNote = isset($item['notes']) ? trim((string) $item['notes']) : '';
                $note    = $rawNote !== '' ? mb_substr($rawNote, 0, 500) : null;

                if (!$isFound && $note === null) {
                    continue;
                }

                $foundAt = null;
                if ($isFound) {
                    if (!empty($item['found_at'])) {
                        try {
                            $foundAt = \Illuminate\Support\Carbon::parse((string) $item['found_at']);
                        } catch (\Throwable) {
                            $foundAt = $now;
                        }
                    } else {
                        $foundAt = $now;
                    }
                }

                $deduped[$pid] = [
                    'is_found' => $isFound,
                    'notes'    => $note,
                    'found_at' => $foundAt,
                ];
            }

            if ($mode === 'replace') {
                UserMapMarker::where('game_account_id', $account->id)
                    ->where('map_region_id', $region->id)
                    ->delete();
            }

            // Pada mode merge, jaga status & catatan lama agar tidak terhapus secara tidak sengaja
            $existingMap = [];
            if ($mode === 'merge' && !empty($deduped)) {
                foreach (array_chunk(array_keys($deduped), 1000) as $idChunk) {
                    $existingRows = UserMapMarker::where('game_account_id', $account->id)
                        ->where('map_region_id', $region->id)
                        ->whereIn('hoyolab_point_id', $idChunk)
                        ->get(['hoyolab_point_id', 'is_found', 'notes', 'found_at']);
                    foreach ($existingRows as $er) {
                        $existingMap[(int) $er->hoyolab_point_id] = $er;
                    }
                }
            }

            $rows = [];
            foreach ($deduped as $pid => $entry) {
                $isFound = $entry['is_found'];
                $note    = $entry['notes'];
                $foundAt = $entry['found_at'];

                if ($mode === 'merge' && isset($existingMap[$pid])) {
                    $old = $existingMap[$pid];
                    if ($old->is_found && !$isFound) {
                        $isFound = true;
                        $foundAt = $old->found_at ?? $now;
                    }
                    if ($note === null && $old->notes !== null && trim((string) $old->notes) !== '') {
                        $note = $old->notes;
                    }
                }

                if ($isFound) {
                    $foundImported++;
                }
                if ($note !== null) {
                    $notesImported++;
                }

                $rows[] = [
                    'game_account_id'  => $account->id,
                    'map_region_id'    => $region->id,
                    'hoyolab_point_id' => $pid,
                    'is_found'         => $isFound,
                    'notes'            => $note,
                    'found_at'         => $foundAt,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ];
            }

            if (!empty($rows)) {
                foreach (array_chunk($rows, 500) as $chunk) {
                    UserMapMarker::upsert(
                        $chunk,
                        ['game_account_id', 'map_region_id', 'hoyolab_point_id'],
                        ['is_found', 'notes', 'found_at', 'updated_at']
                    );
                }
            }

            $importedMaps++;
            $importedRecords += count($rows);
        }

        if ($importedMaps === 0) {
            return response()->json([
                'ok'      => false,
                'message' => 'Tidak ada peta yang cocok di database lokal. Pastikan peta terkait sudah di-Sync terlebih dahulu.',
            ], 422);
        }

        $skipNotice = !empty($skippedMaps)
            ? ' (Dilewati karena belum di-Sync: ' . implode(', ', $skippedMaps) . ')'
            : '';

        return response()->json([
            'ok'               => true,
            'mode'             => $mode,
            'imported_maps'    => $importedMaps,
            'imported_records' => $importedRecords,
            'found_count'      => $foundImported,
            'notes_count'      => $notesImported,
            'skipped_maps'     => $skippedMaps,
            'message'          => "Berhasil mengimpor {$importedRecords} titik ({$foundImported} selesai, {$notesImported} catatan) pada {$importedMaps} peta{$skipNotice}.",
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
            $result   = $this->syncService->syncMap($mapId, $lang);
            $pgCount  = (int) ($result['point_groups'] ?? 0);
            $pgSuffix = $pgCount > 0 ? ", {$pgCount} zona berlapis" : '';

            return response()->json([
                'ok'      => true,
                'message' => "Berhasil sinkronisasi {$result['name']} ({$result['markers']} marker, {$result['categories']} kategori{$pgSuffix}).",
                'data'    => $result,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok'      => false,
                'message' => 'Gagal sinkronisasi peta: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Cari definisi point_group di dalam MapRegion::$point_groups_json.
     *
     * @return array<string, mixed>|null
     */
    private function findPointGroup(MapRegion $region, int $groupId): ?array
    {
        $groups = is_array($region->point_groups_json) ? $region->point_groups_json : [];
        foreach ($groups as $g) {
            if (is_array($g) && (int) ($g['group_id'] ?? 0) === $groupId) {
                return $g;
            }
        }
        return null;
    }

    /**
     * Cari Teleport Waypoint / Statue of The Seven terdekat dari koordinat pintu masuk.
     *
     * @param  \Illuminate\Support\Collection<int, MapMarker>  $waypoints
     * @param  \Illuminate\Support\Collection<int, MapCategory>  $categoryMap
     * @return array<string, mixed>|null
     */
    private function findNearestWaypoint(
        float $x,
        float $y,
        $waypoints,
        $categoryMap,
        ?int $excludePointId = null
    ): ?array {
        $best     = null;
        $bestDist = PHP_FLOAT_MAX;

        foreach ($waypoints as $wp) {
            if ($excludePointId !== null && (int) $wp->hoyolab_point_id === $excludePointId) {
                continue;
            }
            $d = hypot(((float) $wp->x_pos) - $x, ((float) $wp->y_pos) - $y);
            if ($d < $bestDist) {
                $bestDist = $d;
                $best     = $wp;
            }
        }

        if (!$best) {
            return null;
        }

        $wpCat = $categoryMap->get($best->hoyolab_label_id);

        return [
            'id'                    => $best->id,
            'point_id'              => $best->hoyolab_point_id,
            'label_id'              => $best->hoyolab_label_id,
            'label_name'            => $wpCat?->name ?? 'Teleport Waypoint',
            'icon_url'              => $wpCat?->icon_url,
            'x'                     => $best->x_pos,
            'y'                     => $best->y_pos,
            'icon_sign'             => (int) ($best->icon_sign ?? 0),
            'distance'              => (int) round($bestDist),
            'direction_to_entrance' => $this->compassDirection((float) $best->x_pos, (float) $best->y_pos, $x, $y),
        ];
    }

    /**
     * Hitung arah mata angin bahasa Indonesia dari titik A ke titik B pada sistem koordinat HoYoLAB
     * (+x = Timur, -x = Barat, -y = Utara, +y = Selatan).
     */
    private function compassDirection(float $fromX, float $fromY, float $toX, float $toY): string
    {
        $dx = $toX - $fromX;
        $dy = $toY - $fromY;
        if (abs($dx) < 1e-3 && abs($dy) < 1e-3) {
            return 'Tepat di Lokasi';
        }

        // Sudut 0° = Utara (-y), searah jarum jam: 90° = Timur (+x), 180° = Selatan (+y), 270° = Barat (-x)
        $deg = rad2deg(atan2($dx, -$dy));
        if ($deg < 0) {
            $deg += 360;
        }

        $dirs = ['Utara', 'Timur Laut', 'Timur', 'Tenggara', 'Selatan', 'Barat Daya', 'Barat', 'Barat Laut'];
        $idx  = (int) round($deg / 45) % 8;

        return $dirs[$idx];
    }

    /**
     * Susun teks petunjuk akses masuk berbahasa Indonesia sesuai jenis pintu masuk & lapisan target.
     *
     * @param  array<int, string>  $floorNames
     * @param  array<string, mixed>|null  $nearestWp
     */
    private function buildAccessHint(
        int $labelId,
        string $labelName,
        array $floorNames,
        int $targetIconSign,
        bool $isNearbyFallback,
        ?array $nearestWp
    ): string {
        $floorDesc = !empty($floorNames)
            ? implode(' / ', array_slice($floorNames, 0, 2))
            : 'area bawah tanah terkait';

        $baseHint = match ($labelId) {
            410 => "Masuk melalui Mulut Gua menuju {$floorDesc}.",
            521 => "Menyelam dan masuk melalui Lubang Air menuju {$floorDesc}.",
            490 => "Gunakan Jalur Dua Arah (terowongan/lift penghubung) untuk berpindah ke {$floorDesc}.",
            489 => "Ikuti Jalur Bawah (lorong/tangga menurun) menuju {$floorDesc}.",
            488 => "Naik melalui Jalur Atas untuk mencapai {$floorDesc}.",
            3, 2 => "Gunakan {$labelName} untuk langsung berpindah ke dalam {$floorDesc}.",
            default => "Gunakan titik akses {$labelName} untuk memasuki {$floorDesc}.",
        };

        if ($targetIconSign === 2 || $targetIconSign === 3) {
            if ($labelId !== 521 && !in_array($labelId, [3, 2], true)) {
                $baseHint .= ' Area ini berada di bawah air / gua terendam.';
            }
        }

        if ($nearestWp && !in_array($labelId, [3, 2], true)) {
            $wpLayerTag = ((int) ($nearestWp['icon_sign'] ?? 0)) > 0 ? ' (bawah tanah/air)' : '';
            $baseHint .= " Dari {$nearestWp['label_name']}{$wpLayerTag} terdekat, bergerak ke arah {$nearestWp['direction_to_entrance']} (~{$nearestWp['distance']} unit peta).";
        }

        if ($isNearbyFallback) {
            $baseHint .= ' (Estimasi pintu masuk terdekat di sekitar titik target.)';
        }

        return $baseHint;
    }
}
