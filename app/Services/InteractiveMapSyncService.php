<?php

namespace App\Services;

use App\Models\MapCategory;
use App\Models\MapMarker;
use App\Models\MapRegion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class InteractiveMapSyncService
{
    public const BASE_URL = 'https://sg-public-api-static.hoyolab.com/common/map_user/ys_obc/v1/map';
    public const BASE_URL_V3 = 'https://sg-public-api-static.hoyolab.com/common/map_user/ys_obc/v3/map';

    /**
     * Daftar peta utama Genshin Impact di HoYoLAB Interactive Map.
     */
    public const SUPPORTED_MAPS = [
        2  => 'Teyvat',
        7  => 'Enkanomiya',
        9  => 'Chasm: Tambang Bawah Tanah',
        34 => 'Sea of Bygone Eras',
        36 => 'Ancient Sacred Mountain',
        37 => 'Temple of Space',
        40 => 'Frost Moon',
    ];

    /**
     * Mapping resmi area_id Teyvat (map_id=2) dari HoYoLAB.
     */
    public const TEYVAT_AREA_NAMES = [
        1  => 'Mondstadt',
        2  => 'Liyue',
        3  => 'Inazuma',
        4  => 'Sumeru',
        8  => 'Fontaine',
        11 => 'Natlan',
        13 => 'Nod-Krai',
        16 => 'Snezhnaya',
    ];

    /**
     * ID root kategori eksplorasi di HoYoLAB (Teyvat & sub-map).
     */
    private const EXPLORATION_ROOT_IDS = [
        1,   // Waypoint
        4,   // Item Spesial (Oculus, Shrine, Agate, dll)
        13,  // Peti Harta Karun
        186, // Puzzle Chest
        280, // Panorama / Viewpoint / Eksplorasi tambahan
    ];

    /**
     * Kata kunci nama kategori (ID/EN) untuk mendeteksi kategori eksplorasi di semua map_id.
     */
    private const EXPLORATION_KEYWORDS = [
        'waypoint',
        'teleport',
        'statue',
        'patung',
        'item spesial',
        'special item',
        'oculus',
        'peti',
        'chest',
        'puzzle',
        'teka-teki',
        'shrine',
        'kuil',
        'seelie',
        'viewpoint',
        'panorama',
        'tantangan',
        'challenge',
        'eksplorasi',
        'exploration',
        'domain',
    ];

    /**
     * Sinkronisasi satu peta lengkap: map info (slices), anchors, label tree, dan seluruh marker.
     *
     * @return array<string, mixed>
     */
    public function syncMap(int $hoyolabMapId = 2, string $lang = 'id-id'): array
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');

        // 1. Fetch Map Info dari v3/map/info agar mendapat detail_v2 (WebP tiles penuh termasuk Natlan/Nod-Krai/Snezhnaya)
        $infoRes = $this->requestJson('info', [
            'map_id' => $hoyolabMapId,
            'lang'   => $lang,
        ], 30, self::BASE_URL_V3);

        $info = $infoRes['data']['info'] ?? null;
        if (!$info || (empty($info['detail']) && empty($info['detail_v2']))) {
            throw new RuntimeException("Gagal mengambil info peta HoYoLAB untuk map_id={$hoyolabMapId}.");
        }

        $detail = is_string($info['detail'] ?? null)
            ? json_decode($info['detail'], true)
            : ($info['detail'] ?? []);
        $detailV2 = is_string($info['detail_v2'] ?? null)
            ? json_decode($info['detail_v2'], true)
            : ($info['detail_v2'] ?? []);

        $hasV2 = is_array($detailV2) && !empty($detailV2['map_version']) && !empty($detailV2['total_size']);

        if ($hasV2) {
            $totalWidth  = (int) ($detailV2['total_size'][0] ?? 0);
            $totalHeight = (int) ($detailV2['total_size'][1] ?? 0);
            $originX     = (float) ($detailV2['origin'][0] ?? 0);
            $originY     = (float) ($detailV2['origin'][1] ?? 0);
            $mapVersion  = (string) $detailV2['map_version'];
            $minZoom     = (int) ($detailV2['min_zoom'] ?? -4);
            $maxZoom     = (int) ($detailV2['max_zoom'] ?? 0);
        } else {
            $totalWidth  = (int) ($detail['total_size'][0] ?? 0);
            $totalHeight = (int) ($detail['total_size'][1] ?? 0);
            $originX     = (float) ($detail['origin'][0] ?? 0);
            $originY     = (float) ($detail['origin'][1] ?? 0);
            $mapVersion  = null;
            $minZoom     = -4;
            $maxZoom     = 0;
        }

        // Normalisasi slices (fallback bila map tidak memiliki detail_v2)
        $rawSlices = is_array($detail) ? ($detail['slices'] ?? []) : [];
        $slices    = [];
        foreach ($rawSlices as $row) {
            if (!is_array($row)) {
                continue;
            }
            $rowUrls = [];
            foreach ($row as $cell) {
                $rowUrls[] = is_array($cell) ? ($cell['url'] ?? '') : (string) $cell;
            }
            $slices[] = $rowUrls;
        }

        // 2. Fetch Map Anchors (nama wilayah & sub-area) sekaligus bangun daftar areas_json (Mondstadt, Liyue, dll)
        $anchors = [];
        $areas   = [];
        try {
            $anchorRes  = $this->requestJson('map_anchor/list', [
                'map_id' => $hoyolabMapId,
                'lang'   => $lang,
            ]);
            $rawAnchors = $anchorRes['data']['list'] ?? [];
            $anchors    = $this->normalizeAnchors($rawAnchors);
            $areas      = $this->buildAreasFromAnchors($hoyolabMapId, $rawAnchors);
        } catch (\Throwable $e) {
            Log::warning("InteractiveMapSyncService: gagal ambil anchors map_id={$hoyolabMapId}: {$e->getMessage()}");
        }

        // Simpan / update MapRegion
        $region = MapRegion::updateOrCreate(
            ['hoyolab_map_id' => $hoyolabMapId],
            [
                'map_version'    => $mapVersion,
                'name'           => $info['name'] ?? (self::SUPPORTED_MAPS[$hoyolabMapId] ?? "Map #{$hoyolabMapId}"),
                'name_en'        => self::SUPPORTED_MAPS[$hoyolabMapId] ?? ($info['name'] ?? null),
                'total_width'    => $totalWidth,
                'total_height'   => $totalHeight,
                'origin_x'       => $originX,
                'origin_y'       => $originY,
                'min_zoom'       => $minZoom,
                'max_zoom'       => $maxZoom,
                'slices_json'    => $slices,
                'anchors_json'   => $anchors,
                'areas_json'     => $areas,
                'last_synced_at' => now(),
            ]
        );

        // 3. Fetch Label Tree (Kategori & Sub-kategori)
        $treeRes = $this->requestJson('label/tree', [
            'map_id' => $hoyolabMapId,
            'lang'   => $lang,
        ]);
        $treeNodes = $treeRes['data']['tree'] ?? [];

        // 4. Fetch Point List (Semua Marker)
        $pointsRes = $this->requestJson('point/list', [
            'map_id' => $hoyolabMapId,
            'lang'   => $lang,
        ], 90);
        $pointList = $pointsRes['data']['point_list'] ?? [];

        // Hitung jumlah marker per label_id
        $countsByLabel = [];
        foreach ($pointList as $pt) {
            $lid = (int) ($pt['label_id'] ?? 0);
            if ($lid > 0) {
                $countsByLabel[$lid] = ($countsByLabel[$lid] ?? 0) + 1;
            }
        }

        // Upsert kategori
        $now          = now();
        $categoryRows = [];
        $sortIndex    = 0;

        foreach ($treeNodes as $parent) {
            $parentId    = (int) ($parent['id'] ?? 0);
            $parentName  = (string) ($parent['name'] ?? 'Kategori');
            $parentIsExp = $this->isExplorationCategory($parentId, $parentName);

            $children          = is_array($parent['children'] ?? null) ? $parent['children'] : [];
            $parentMarkerTotal = 0;
            $childRows         = [];

            foreach ($children as $cIdx => $child) {
                $childId    = (int) ($child['id'] ?? 0);
                if ($childId <= 0) {
                    continue;
                }
                $childName  = (string) ($child['name'] ?? "Label #{$childId}");
                $childCount = (int) ($countsByLabel[$childId] ?? 0);
                $parentMarkerTotal += $childCount;

                $childRows[] = [
                    'map_region_id'     => $region->id,
                    'hoyolab_label_id'  => $childId,
                    'parent_hoyolab_id' => $parentId,
                    'name'              => mb_substr($childName, 0, 250),
                    'icon_url'          => !empty($child['icon']) ? mb_substr((string) $child['icon'], 0, 500) : null,
                    'depth'             => 2,
                    'is_exploration'    => $parentIsExp || $this->isExplorationCategory($childId, $childName),
                    'sort_order'        => $cIdx,
                    'marker_count'      => $childCount,
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ];
            }

            if ($parentId > 0) {
                $categoryRows[] = [
                    'map_region_id'     => $region->id,
                    'hoyolab_label_id'  => $parentId,
                    'parent_hoyolab_id' => 0,
                    'name'              => mb_substr($parentName, 0, 250),
                    'icon_url'          => !empty($parent['icon']) ? mb_substr((string) $parent['icon'], 0, 500) : null,
                    'depth'             => 1,
                    'is_exploration'    => $parentIsExp,
                    'sort_order'        => $sortIndex++,
                    'marker_count'      => $parentMarkerTotal,
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ];
            }

            foreach ($childRows as $cr) {
                $categoryRows[] = $cr;
            }
        }

        if (!empty($categoryRows)) {
            foreach (array_chunk($categoryRows, 500) as $chunk) {
                MapCategory::upsert(
                    $chunk,
                    ['map_region_id', 'hoyolab_label_id'],
                    ['parent_hoyolab_id', 'name', 'icon_url', 'depth', 'is_exploration', 'sort_order', 'marker_count', 'updated_at']
                );
            }
        }

        // Upsert markers secara batch (chunk 1000) agar cepat & hemat RAM
        $markerCount = 0;
        $batch       = [];

        foreach ($pointList as $pt) {
            $pointId = (int) ($pt['id'] ?? 0);
            $labelId = (int) ($pt['label_id'] ?? 0);
            if ($pointId <= 0 || $labelId <= 0) {
                continue;
            }

            $batch[] = [
                'map_region_id'    => $region->id,
                'hoyolab_point_id' => $pointId,
                'hoyolab_label_id' => $labelId,
                'x_pos'            => (float) ($pt['x_pos'] ?? 0),
                'y_pos'            => (float) ($pt['y_pos'] ?? 0),
                'z_level'          => (int) ($pt['z_level'] ?? 0),
                'area_id'          => (int) ($pt['area_id'] ?? 0),
                'created_at'       => $now,
                'updated_at'       => $now,
            ];

            if (count($batch) >= 1000) {
                MapMarker::upsert(
                    $batch,
                    ['map_region_id', 'hoyolab_point_id'],
                    ['hoyolab_label_id', 'x_pos', 'y_pos', 'z_level', 'area_id', 'updated_at']
                );
                $markerCount += count($batch);
                $batch = [];
            }
        }

        if (!empty($batch)) {
            MapMarker::upsert(
                $batch,
                ['map_region_id', 'hoyolab_point_id'],
                ['hoyolab_label_id', 'x_pos', 'y_pos', 'z_level', 'area_id', 'updated_at']
            );
            $markerCount += count($batch);
        }

        return [
            'region_id'      => $region->id,
            'hoyolab_map_id' => $hoyolabMapId,
            'name'           => $region->name,
            'categories'     => count($categoryRows),
            'markers'        => $markerCount,
            'anchors'        => count($anchors),
            'synced_at'      => $region->last_synced_at?->toDateTimeString(),
        ];
    }

    /**
     * Ambil detail marker (deskripsi + gambar panduan + video) secara on-demand dengan cache
     * dan otomatis fallback ke bahasa Inggris (en-us) jika di id-id gambar/deskripsinya kosong.
     *
     * @return array<string, mixed>
     */
    public function fetchPointDetail(
        MapRegion $region,
        MapMarker $marker,
        string $lang = 'id-id',
        bool $forceRefresh = false
    ): array {
        $lang = in_array($lang, ['id-id', 'en-us'], true) ? $lang : 'id-id';

        // Gunakan cache jika tersedia & masih segar (7 hari)
        if (
            !$forceRefresh
            && $marker->detail_cached_at !== null
            && $marker->cached_lang === $lang
            && $marker->detail_cached_at->gt(now()->subDays(7))
        ) {
            return [
                'point_id'   => $marker->hoyolab_point_id,
                'content'    => $marker->cached_content,
                'img'        => $marker->cached_img_url,
                'video'      => $marker->cached_video_url,
                'lang'       => $marker->cached_lang,
                'from_cache' => true,
            ];
        }

        $content  = '';
        $imgUrl   = '';
        $videoUrl = '';
        $langUsed = $lang;

        try {
            $primary = $this->requestJson('point/info', [
                'map_id'   => $region->hoyolab_map_id,
                'point_id' => $marker->hoyolab_point_id,
                'lang'     => $lang,
            ], 15);

            $info     = $primary['data']['info'] ?? [];
            $content  = trim((string) ($info['content'] ?? ''));
            $imgUrl   = trim((string) ($info['img'] ?? ''));
            $videoUrl = $this->extractVideoUrl($info['video'] ?? null);

            // Fallback otomatis ke en-us jika di id-id gambar atau deskripsinya masih kosong
            if ($lang === 'id-id' && ($imgUrl === '' || $content === '')) {
                $fallback = $this->requestJson('point/info', [
                    'map_id'   => $region->hoyolab_map_id,
                    'point_id' => $marker->hoyolab_point_id,
                    'lang'     => 'en-us',
                ], 15);

                $fbInfo = $fallback['data']['info'] ?? [];
                if ($imgUrl === '' && !empty($fbInfo['img'])) {
                    $imgUrl = trim((string) $fbInfo['img']);
                }
                if ($content === '' && !empty($fbInfo['content'])) {
                    $content  = trim((string) $fbInfo['content']);
                    $langUsed = 'en-us';
                }
                if ($videoUrl === '') {
                    $videoUrl = $this->extractVideoUrl($fbInfo['video'] ?? null);
                }
            }
        } catch (\Throwable $e) {
            Log::warning("InteractiveMapSyncService: gagal ambil detail point {$marker->hoyolab_point_id}: {$e->getMessage()}");
        }

        // Simpan ke cache database
        $marker->forceFill([
            'cached_content'   => $content !== '' ? $content : null,
            'cached_img_url'   => $imgUrl !== '' ? mb_substr($imgUrl, 0, 500) : null,
            'cached_video_url' => $videoUrl !== '' ? mb_substr($videoUrl, 0, 500) : null,
            'cached_lang'      => $lang,
            'detail_cached_at' => now(),
        ])->save();

        return [
            'point_id'   => $marker->hoyolab_point_id,
            'content'    => $content !== '' ? $content : null,
            'img'        => $imgUrl !== '' ? $imgUrl : null,
            'video'      => $videoUrl !== '' ? $videoUrl : null,
            'lang'       => $langUsed,
            'from_cache' => false,
        ];
    }

    /**
     * Request GET ke HoYoLAB Public Map Static API.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function requestJson(string $endpoint, array $params = [], int $timeout = 30, string $baseUrl = self::BASE_URL): array
    {
        $query = array_merge(['app_sn' => 'ys_obc'], $params);

        $response = Http::timeout($timeout)
            ->retry(2, 500)
            ->withHeaders([
                'Accept'     => 'application/json',
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'Referer'    => 'https://act.hoyolab.com/',
            ])
            ->get(rtrim($baseUrl, '/') . '/' . ltrim($endpoint, '/'), $query);

        if (!$response->successful()) {
            throw new RuntimeException("HoYoLAB Map API HTTP {$response->status()} pada endpoint {$endpoint}.");
        }

        $json = $response->json();
        if (!is_array($json) || (int) ($json['retcode'] ?? -1) !== 0) {
            $msg = $json['message'] ?? 'Unknown error';
            throw new RuntimeException("HoYoLAB Map API error ({$endpoint}): {$msg}");
        }

        return $json;
    }

    /**
     * Normalisasi daftar anchor (nama region & sub-area) menjadi struktur ringan untuk Leaflet.
     *
     * @param  array<int, mixed>  $rawList
     * @return array<int, array<string, mixed>>
     */
    private function normalizeAnchors(array $rawList): array
    {
        $result = [];

        foreach ($rawList as $item) {
            if (!is_array($item) || empty($item['name'])) {
                continue;
            }
            $cx = (((float) ($item['l_x'] ?? 0)) + ((float) ($item['r_x'] ?? 0))) / 2;
            $cy = (((float) ($item['l_y'] ?? 0)) + ((float) ($item['r_y'] ?? 0))) / 2;

            $areaId = (int) ($item['area_id'] ?? 0);

            $result[] = [
                'id'        => (int) ($item['id'] ?? 0),
                'area_id'   => $areaId,
                'name'      => (string) $item['name'],
                'x'         => round($cx, 2),
                'y'         => round($cy, 2),
                'is_parent' => true,
            ];

            $children = is_array($item['children'] ?? null) ? $item['children'] : [];
            foreach ($children as $child) {
                if (!is_array($child) || empty($child['name'])) {
                    continue;
                }
                $ccx = (((float) ($child['l_x'] ?? 0)) + ((float) ($child['r_x'] ?? 0))) / 2;
                $ccy = (((float) ($child['l_y'] ?? 0)) + ((float) ($child['r_y'] ?? 0))) / 2;

                $result[] = [
                    'id'        => (int) ($child['id'] ?? 0),
                    'area_id'   => $areaId,
                    'name'      => (string) $child['name'],
                    'x'         => round($ccx, 2),
                    'y'         => round($ccy, 2),
                    'is_parent' => false,
                ];
            }
        }

        return $result;
    }

    /**
     * Bangun daftar wilayah besar (Mondstadt, Liyue, Inazuma, Sumeru, Fontaine, Natlan, Nod-Krai, Snezhnaya)
     * beserta bounding box & titik tengahnya untuk zoom otomatis saat wilayah dipilih.
     *
     * @param  array<int, mixed>  $rawList
     * @return array<int, array<string, mixed>>
     */
    private function buildAreasFromAnchors(int $hoyolabMapId, array $rawList): array
    {
        $grouped = [];

        foreach ($rawList as $item) {
            if (!is_array($item)) {
                continue;
            }
            $areaId = (int) ($item['area_id'] ?? 0);
            if ($areaId <= 0) {
                continue;
            }

            $lx = (float) ($item['l_x'] ?? 0);
            $ly = (float) ($item['l_y'] ?? 0);
            $rx = (float) ($item['r_x'] ?? 0);
            $ry = (float) ($item['r_y'] ?? 0);

            $minX = min($lx, $rx);
            $maxX = max($lx, $rx);
            $minY = min($ly, $ry);
            $maxY = max($ly, $ry);

            if (!isset($grouped[$areaId])) {
                $defaultName = $hoyolabMapId === 2
                    ? (self::TEYVAT_AREA_NAMES[$areaId] ?? (string) ($item['name'] ?? "Wilayah #{$areaId}"))
                    : (string) ($item['name'] ?? "Wilayah #{$areaId}");

                $grouped[$areaId] = [
                    'area_id' => $areaId,
                    'name'    => $defaultName,
                    'min_x'   => $minX,
                    'max_x'   => $maxX,
                    'min_y'   => $minY,
                    'max_y'   => $maxY,
                ];
            } else {
                $grouped[$areaId]['min_x'] = min($grouped[$areaId]['min_x'], $minX);
                $grouped[$areaId]['max_x'] = max($grouped[$areaId]['max_x'], $maxX);
                $grouped[$areaId]['min_y'] = min($grouped[$areaId]['min_y'], $minY);
                $grouped[$areaId]['max_y'] = max($grouped[$areaId]['max_y'], $maxY);
            }
        }

        ksort($grouped);

        $areas = [];
        foreach ($grouped as $g) {
            $areas[] = [
                'area_id' => $g['area_id'],
                'name'    => $g['name'],
                'min_x'   => round($g['min_x'], 2),
                'max_x'   => round($g['max_x'], 2),
                'min_y'   => round($g['min_y'], 2),
                'max_y'   => round($g['max_y'], 2),
                'cx'      => round(($g['min_x'] + $g['max_x']) / 2, 2),
                'cy'      => round(($g['min_y'] + $g['max_y']) / 2, 2),
            ];
        }

        return $areas;
    }

    private function isExplorationCategory(int $labelId, string $name): bool
    {
        if (in_array($labelId, self::EXPLORATION_ROOT_IDS, true)) {
            return true;
        }

        $lower = mb_strtolower($name);
        foreach (self::EXPLORATION_KEYWORDS as $kw) {
            if (str_contains($lower, $kw)) {
                return true;
            }
        }

        return false;
    }

    private function extractVideoUrl(mixed $video): string
    {
        if (is_string($video)) {
            return trim($video);
        }
        if (is_array($video)) {
            return trim((string) ($video['url'] ?? $video['video_url'] ?? ''));
        }
        return '';
    }
}
