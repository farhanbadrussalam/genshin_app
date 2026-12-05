<?php

namespace App\Http\Controllers;

use App\Models\GameAccount;
use App\Models\MapCategory;
use App\Models\MapMarker;
use App\Models\MapRegion;
use App\Models\UserMapMarker;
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

        $categoryTree      = [];
        $foundCountsByLabel = [];
        $totalExpMarkers   = 0;
        $totalExpFound     = 0;

        if ($activeRegion) {
            // Hitung jumlah marker yang sudah ditemukan per label_id untuk akun aktif
            if ($activeAccount) {
                $foundCountsByLabel = DB::table('user_map_markers as umm')
                    ->join('map_markers as mm', function ($join) {
                        $join->on('mm.map_region_id', '=', 'umm.map_region_id')
                             ->on('mm.hoyolab_point_id', '=', 'umm.hoyolab_point_id');
                    })
                    ->where('umm.game_account_id', $activeAccount->id)
                    ->where('umm.map_region_id', $activeRegion->id)
                    ->where('umm.is_found', true)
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
                $childItems = [];
                $parentFound = 0;

                foreach ($children->get($parent->hoyolab_label_id, collect()) as $child) {
                    if ($child->marker_count <= 0) {
                        continue;
                    }
                    $fCount = (int) ($foundCountsByLabel[$child->hoyolab_label_id] ?? 0);
                    $parentFound += $fCount;

                    if ($child->is_exploration) {
                        $totalExpMarkers += $child->marker_count;
                        $totalExpFound   += $fCount;
                    }

                    $childItems[] = [
                        'label_id'       => $child->hoyolab_label_id,
                        'name'           => $child->name,
                        'icon_url'       => $child->icon_url,
                        'marker_count'   => $child->marker_count,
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
                    'marker_count'   => $parent->marker_count,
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
            'supportedMaps'   => InteractiveMapSyncService::SUPPORTED_MAPS,
            'categoryTree'    => $categoryTree,
            'totalExpMarkers' => $totalExpMarkers,
            'totalExpFound'   => $totalExpFound,
        ]);
    }

    /**
     * Ambil daftar marker berdasarkan kategori (label_ids) yang aktif di sidebar.
     */
    public function markers(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'map_region_id' => ['required', 'integer', 'exists:map_regions,id'],
            'label_ids'     => ['nullable', 'string'],
            'account_id'    => ['nullable', 'integer'],
        ]);

        $regionId = (int) $validated['map_region_id'];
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

        // Validasi kepemilikan akun jika account_id dikirim
        $accountId = null;
        if (!empty($validated['account_id'])) {
            $acc = GameAccount::find((int) $validated['account_id']);
            if ($acc) {
                $accountId = $acc->id;
            }
        }

        $markers = MapMarker::where('map_region_id', $regionId)
            ->whereIn('hoyolab_label_id', $labelIds)
            ->select(['id', 'hoyolab_point_id', 'hoyolab_label_id', 'x_pos', 'y_pos', 'z_level'])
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
            'is_found'         => ['nullable', 'boolean'],
            'notes'            => ['nullable', 'string', 'max:500'],
        ]);

        // Global scope user_ownership di GameAccount memastikan hanya milik user yang sedang login
        $account = GameAccount::findOrFail((int) $validated['game_account_id']);
        $regionId = (int) $validated['map_region_id'];
        $pointId  = (int) $validated['hoyolab_point_id'];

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

        // Hitung ulang found_count untuk label marker ini
        $labelId = MapMarker::where('map_region_id', $regionId)
            ->where('hoyolab_point_id', $pointId)
            ->value('hoyolab_label_id');

        $labelFoundCount = 0;
        if ($labelId) {
            $labelFoundCount = (int) DB::table('user_map_markers as umm')
                ->join('map_markers as mm', function ($join) {
                    $join->on('mm.map_region_id', '=', 'umm.map_region_id')
                         ->on('mm.hoyolab_point_id', '=', 'umm.hoyolab_point_id');
                })
                ->where('umm.game_account_id', $account->id)
                ->where('umm.map_region_id', $regionId)
                ->where('mm.hoyolab_label_id', $labelId)
                ->where('umm.is_found', true)
                ->count();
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
