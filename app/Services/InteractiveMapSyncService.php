<?php

namespace App\Services;

use App\Models\MapCategory;
use App\Models\MapMarker;
use App\Models\MapRegion;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class InteractiveMapSyncService
{
    private static bool $layeredSchemaVerified = false;

    public const BASE_URL = 'https://sg-public-api-static.hoyolab.com/common/map_user/ys_obc/v1/map';
    public const BASE_URL_V2 = 'https://sg-public-api-static.hoyolab.com/common/map_user/ys_obc/v2/map';
    public const BASE_URL_V3 = 'https://sg-public-api-static.hoyolab.com/common/map_user/ys_obc/v3/map';

    /**
     * Label ID resmi HoYoLAB untuk titik pintu masuk / jalur akses bawah tanah & bawah air.
     * 410 = Mulut Gua, 490 = Jalur Dua Arah, 521 = Lubang Air, 489 = Jalur Bawah, 488 = Jalur Atas.
     */
    public const ENTRANCE_LABEL_IDS = [410, 490, 521, 489, 488];

    /**
     * Label ID resmi HoYoLAB untuk titik teleportasi (Teleport Waypoint & Statue of The Seven).
     */
    public const WAYPOINT_LABEL_IDS = [3, 2];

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
     * Pastikan kolom Penjelajahan Berlapis sudah ada di database (berguna untuk deployment
     * serverless seperti Vercel yang tidak otomatis menjalankan `php artisan migrate`).
     */
    public function ensureLayeredExplorationSchema(bool $force = false): void
    {
        if (self::$layeredSchemaVerified && !$force) {
            return;
        }

        if (!Schema::hasTable('map_regions') || !Schema::hasTable('map_markers')) {
            return;
        }

        $changed = false;

        if (!Schema::hasColumn('map_regions', 'point_groups_json')) {
            Schema::table('map_regions', function (Blueprint $table) {
                $table->longText('point_groups_json')->nullable()->after('areas_json');
            });
            $changed = true;
        }

        $addIconSign = !Schema::hasColumn('map_markers', 'icon_sign');
        $addGroupId  = !Schema::hasColumn('map_markers', 'point_group_id');
        $addFloorId  = !Schema::hasColumn('map_markers', 'floor_id');

        if ($addIconSign || $addGroupId || $addFloorId) {
            Schema::table('map_markers', function (Blueprint $table) use ($addIconSign, $addGroupId, $addFloorId) {
                if ($addIconSign) {
                    $table->unsignedTinyInteger('icon_sign')->default(0)->after('z_level');
                }
                if ($addGroupId) {
                    $table->unsignedInteger('point_group_id')->nullable()->after('icon_sign');
                }
                if ($addFloorId) {
                    $table->unsignedInteger('floor_id')->nullable()->after('point_group_id');
                }
                if ($addGroupId && $addFloorId) {
                    $table->index(['map_region_id', 'point_group_id', 'floor_id'], 'map_mkr_region_group_floor_idx');
                }
                if ($addIconSign) {
                    $table->index(['map_region_id', 'icon_sign'], 'map_mkr_region_sign_idx');
                }
            });
            $changed = true;
        }

        if (Schema::hasTable('user_map_preferences')) {
            $addAltFilter    = !Schema::hasColumn('user_map_preferences', 'altitude_filter');
            $addLayerBadges  = !Schema::hasColumn('user_map_preferences', 'show_layer_badges');
            $addClustering   = !Schema::hasColumn('user_map_preferences', 'enable_clustering');

            if ($addAltFilter || $addLayerBadges || $addClustering) {
                Schema::table('user_map_preferences', function (Blueprint $table) use ($addAltFilter, $addLayerBadges, $addClustering) {
                    if ($addAltFilter) {
                        $table->string('altitude_filter', 20)->default('all')->after('show_anchors');
                    }
                    if ($addLayerBadges) {
                        $table->boolean('show_layer_badges')->default(true)->after('altitude_filter');
                    }
                    if ($addClustering) {
                        $table->boolean('enable_clustering')->default(true)->after('show_layer_badges');
                    }
                });
                $changed = true;
            }
        }

        // Catat di tabel migrations agar `php artisan migrate` berikutnya tetap sinkron & idempoten
        if ($changed && Schema::hasTable('migrations')) {
            $nextBatch = ((int) DB::table('migrations')->max('batch')) + 1;
            foreach ([
                '2026_12_05_120000_add_layered_exploration_to_interactive_map',
                '2026_12_05_150000_add_clustering_preference_to_interactive_map',
            ] as $migrationName) {
                if (!DB::table('migrations')->where('migration', $migrationName)->exists()) {
                    DB::table('migrations')->insert([
                        'migration' => $migrationName,
                        'batch'     => max(1, $nextBatch),
                    ]);
                }
            }
        }

        self::$layeredSchemaVerified = true;
    }

    /**
     * Sinkronisasi satu peta lengkap: map info (slices), anchors, label tree, dan seluruh marker.
     *
     * @return array<string, mixed>
     */
    public function syncMap(int $hoyolabMapId = 2, string $lang = 'id-id'): array
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');

        $this->ensureLayeredExplorationSchema();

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

        // 5. Fetch Point Groups (Penjelajahan Berlapis / Peta Bawah Tanah + Pintu Masuk)
        $rawPointGroups = [];
        try {
            $pgRes = $this->requestJson('point_group', [
                'map_id' => $hoyolabMapId,
                'lang'   => $lang,
            ], 30, self::BASE_URL_V2);
            $rawPointGroups = is_array($pgRes['data']['list'] ?? null) ? $pgRes['data']['list'] : [];
        } catch (\Throwable $e) {
            Log::warning("InteractiveMapSyncService: gagal ambil point_group map_id={$hoyolabMapId}: {$e->getMessage()}");
        }

        // Hitung jumlah marker per label_id & bangun lookup ringan koordinat/area per point_id
        $countsByLabel = [];
        $pointMetaMap  = [];
        foreach ($pointList as $pt) {
            $pid = (int) ($pt['id'] ?? 0);
            $lid = (int) ($pt['label_id'] ?? 0);
            if ($lid > 0) {
                $countsByLabel[$lid] = ($countsByLabel[$lid] ?? 0) + 1;
            }
            if ($pid > 0) {
                $pointMetaMap[$pid] = [
                    'x'       => (float) ($pt['x_pos'] ?? 0),
                    'y'       => (float) ($pt['y_pos'] ?? 0),
                    'area_id' => (int) ($pt['area_id'] ?? 0),
                ];
            }
        }

        // Bangun mapping fallback point_id -> {group_id, floor_id} dari point_group API
        $pointToFloorMap = [];
        foreach ($rawPointGroups as $rawGroup) {
            if (!is_array($rawGroup)) {
                continue;
            }
            $gid = (int) ($rawGroup['id'] ?? 0);
            if ($gid <= 0) {
                continue;
            }
            $floors = is_array($rawGroup['floors'] ?? null) ? $rawGroup['floors'] : [];
            foreach ($floors as $fl) {
                if (!is_array($fl)) {
                    continue;
                }
                $fid = (int) ($fl['id'] ?? 0);
                foreach ((array) ($fl['point_ids'] ?? []) as $pid) {
                    $pidInt = (int) $pid;
                    if ($pidInt > 0 && !isset($pointToFloorMap[$pidInt])) {
                        $pointToFloorMap[$pidInt] = [
                            'group_id' => $gid,
                            'floor_id' => $fid > 0 ? $fid : null,
                        ];
                    }
                }
            }
        }

        // Normalisasi & simpan point_groups_json ke MapRegion
        $pointGroups = $this->normalizePointGroups($rawPointGroups, $pointMetaMap, $anchors);
        $region->forceFill([
            'point_groups_json' => $pointGroups,
        ])->save();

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

            $pgField = is_array($pt['point_group'] ?? null) ? $pt['point_group'] : null;
            $pgId    = (int) ($pgField['group_id'] ?? ($pointToFloorMap[$pointId]['group_id'] ?? 0));
            $flId    = (int) ($pgField['floor_id'] ?? ($pointToFloorMap[$pointId]['floor_id'] ?? 0));

            $batch[] = [
                'map_region_id'    => $region->id,
                'hoyolab_point_id' => $pointId,
                'hoyolab_label_id' => $labelId,
                'x_pos'            => (float) ($pt['x_pos'] ?? 0),
                'y_pos'            => (float) ($pt['y_pos'] ?? 0),
                'z_level'          => (int) ($pt['z_level'] ?? 0),
                'icon_sign'        => max(0, min(255, (int) ($pt['icon_sign'] ?? 0))),
                'point_group_id'   => $pgId > 0 ? $pgId : null,
                'floor_id'         => $flId > 0 ? $flId : null,
                'area_id'          => (int) ($pt['area_id'] ?? 0),
                'created_at'       => $now,
                'updated_at'       => $now,
            ];

            if (count($batch) >= 1000) {
                MapMarker::upsert(
                    $batch,
                    ['map_region_id', 'hoyolab_point_id'],
                    ['hoyolab_label_id', 'x_pos', 'y_pos', 'z_level', 'icon_sign', 'point_group_id', 'floor_id', 'area_id', 'updated_at']
                );
                $markerCount += count($batch);
                $batch = [];
            }
        }

        if (!empty($batch)) {
            MapMarker::upsert(
                $batch,
                ['map_region_id', 'hoyolab_point_id'],
                ['hoyolab_label_id', 'x_pos', 'y_pos', 'z_level', 'icon_sign', 'point_group_id', 'floor_id', 'area_id', 'updated_at']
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
            'point_groups'   => count($pointGroups),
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

        $content     = '';
        $imgUrl      = '';
        $videoUrl    = '';
        $langUsed    = $lang;
        $fetchFailed = false;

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
            $fetchFailed = true;
            Log::warning("InteractiveMapSyncService: gagal ambil detail point {$marker->hoyolab_point_id}: {$e->getMessage()}");
        }

        // Simpan ke cache bawaan jika request tidak gagal
        if (!$fetchFailed) {
            $marker->forceFill([
                'cached_content'   => $content !== '' ? $content : null,
                'cached_img_url'   => $imgUrl !== '' ? mb_substr($imgUrl, 0, 500) : null,
                'cached_video_url' => $videoUrl !== '' ? mb_substr($videoUrl, 0, 500) : null,
                'cached_lang'      => $lang,
                'detail_cached_at' => now(),
            ])->save();
        }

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
     * Deteksi apakah deskripsi marker perlu diterjemahkan ke Bahasa Indonesia.
     * Jika teks sudah berbahasa Indonesia (atau terlalu pendek / sekadar URL), return false.
     */
    public function shouldTranslateToIndonesian(?string $text, string $langUsed = 'id-id'): bool
    {
        $clean = trim((string) $text);
        if ($clean === '' || mb_strlen($clean) < 4) {
            return false;
        }

        // Abaikan jika hanya berupa URL
        if (preg_match('/^https?:\/\/\S+$/i', $clean)) {
            return false;
        }

        // Jika mengandung aksara CJK / Korea / Sirilik (komunitas HoYoLAB non-ID), terjemahkan
        if (preg_match('/[\x{4E00}-\x{9FFF}\x{3040}-\x{30FF}\x{AC00}-\x{D7AF}\x{0400}-\x{04FF}]/u', $clean)) {
            return true;
        }

        // Hapus URL sebelum tokenisasi kata
        $plain = preg_replace('/https?:\/\/\S+/i', ' ', $clean) ?? $clean;
        preg_match_all('/[a-z]{2,}/', mb_strtolower($plain), $matches);
        $words = $matches[0] ?? [];

        if (count($words) < 2) {
            return false;
        }

        $indonesianMarkers = [
            'yang', 'dan', 'di', 'ke', 'dari', 'untuk', 'dengan', 'pada', 'ini', 'itu',
            'atau', 'akan', 'bisa', 'dapat', 'ada', 'tidak', 'bukan', 'sudah', 'belum',
            'setelah', 'sebelum', 'saat', 'ketika', 'dekat', 'atas', 'bawah', 'dalam',
            'luar', 'depan', 'belakang', 'samping', 'kiri', 'kanan', 'ambil', 'buka',
            'aktifkan', 'gunakan', 'cari', 'ikuti', 'kalahkan', 'hancurkan', 'selesaikan',
            'kembali', 'menuju', 'masuk', 'keluar', 'peti', 'pintu', 'gua', 'batu',
            'dinding', 'lantai', 'tebing', 'patung', 'kunci', 'musuh', 'lalu', 'kemudian',
            'sini', 'sana', 'kamu', 'anda', 'tarik', 'dorong', 'tekan', 'nyalakan',
            'pergi', 'terbang', 'lompat', 'menyelam', 'muncul', 'berada', 'terletak',
            'sekitar', 'menjadi', 'harus', 'butuh', 'perlu', 'hanya', 'semua', 'dua', 'tiga',
        ];

        $englishMarkers = [
            'the', 'and', 'for', 'with', 'this', 'that', 'from', 'into', 'onto', 'there',
            'here', 'where', 'when', 'once', 'then', 'after', 'before', 'around', 'through',
            'under', 'above', 'behind', 'next', 'near', 'inside', 'outside', 'over', 'between',
            'you', 'your', 'can', 'will', 'are', 'is', 'was', 'were', 'have', 'has', 'need',
            'required', 'return', 'interact', 'reward', 'follow', 'defeat', 'destroy',
            'activate', 'unlock', 'open', 'collect', 'pick', 'use', 'go', 'walk', 'climb',
            'jump', 'glide', 'dive', 'swim', 'hit', 'attack', 'break', 'push', 'pull',
            'solve', 'complete', 'done', 'all', 'both', 'each', 'ground', 'mountain', 'cave',
            'wall', 'rock', 'tree', 'water', 'top', 'bottom', 'left', 'right', 'front',
            'back', 'door', 'sword', 'button', 'switch', 'different', 'other', 'get', 'find',
            'kill', 'enemies', 'defeating', 'using', 'near', 'behind', 'look', 'take', 'wait',
        ];

        $idLookup = array_flip($indonesianMarkers);
        $enLookup = array_flip($englishMarkers);

        $idScore = 0;
        $enScore = 0;

        foreach ($words as $w) {
            if (isset($idLookup[$w])) {
                $idScore++;
            }
            if (isset($enLookup[$w])) {
                $enScore++;
            }
            // Sufiks khas Bahasa Indonesia (-nya)
            if (str_ends_with($w, 'nya') && strlen($w) >= 5) {
                $idScore++;
            }
        }

        // Sudah jelas Bahasa Indonesia -> tidak perlu diterjemahkan
        if ($idScore >= 2 && $idScore >= $enScore) {
            return false;
        }

        // Jelas berbahasa Inggris
        if ($enScore >= 2 && $enScore > $idScore) {
            return true;
        }

        // Berasal dari fallback en-us dan mengandung minimal 1 kata Inggris tanpa kata Indonesia
        if ($langUsed === 'en-us' && $idScore === 0 && $enScore >= 1) {
            return true;
        }

        return false;
    }

    /**
     * Terjemahkan deskripsi marker ke Bahasa Indonesia menggunakan strategi Hybrid (Opsi 3B):
     * 1) Gemini 2.5 Flash-Lite (natural untuk istilah Genshin Impact)
     * 2) Fallback otomatis ke Google Translate gratis jika Gemini gagal / limit / API key kosong.
     *
     * @return array{translated: ?string, provider: ?string}
     */
    public function translateMarkerDescriptionToIndonesian(string $text): array
    {
        $clean = trim($text);
        if ($clean === '') {
            return ['translated' => null, 'provider' => null];
        }

        // 1. Coba Gemini 2.5 Flash-Lite lebih dulu
        $geminiResult = $this->translateViaGemini($clean);
        if ($geminiResult !== null) {
            return [
                'translated' => $geminiResult,
                'provider'   => 'gemini',
            ];
        }

        // 2. Fallback otomatis ke Google Translate
        $googleResult = $this->translateViaGoogleTranslate($clean);
        if ($googleResult !== null) {
            return [
                'translated' => $googleResult,
                'provider'   => 'google_translate',
            ];
        }

        return ['translated' => null, 'provider' => null];
    }

    /**
     * Terjemahkan teks panduan marker via Gemini 2.5 Flash-Lite dengan prompt khusus Genshin Impact.
     */
    private function translateViaGemini(string $text): ?string
    {
        $apiKey = trim((string) config('services.gemini.api_key', env('GEMINI_API_KEY', '')));
        if ($apiKey === '') {
            return null;
        }

        $modelName = 'gemini-2.5-flash-lite';
        $url       = "https://generativelanguage.googleapis.com/v1beta/models/{$modelName}:generateContent?key={$apiKey}";

        $prompt = "Terjemahkan panduan lokasi Genshin Impact berikut ke Bahasa Indonesia yang natural, ringkas, dan jelas untuk pemain.\n"
            . "Aturan:\n"
            . "- Pertahankan istilah game Genshin yang populer dalam bahasa aslinya (contoh: Luxurious Chest, Precious Chest, Exquisite Chest, Common Chest, Remarkable Chest, Teleport Waypoint, Seelie, Oculus, Anemoculus, Geoculus, Electroculus, Dendroculus, Hydroculus, Pyroculus, Mini Puzzle, Time Trial, Elemental Monument, Sigil, Domain, nama karakter, elemen Pyro/Hydro/Electro/Cryo/Anemo/Geo/Dendro, serta nama wilayah seperti Ochkanatlan, Natlan, Fontaine, Sumeru, Liyue, Inazuma, Mondstadt).\n"
            . "- Jika teks sudah berbahasa Indonesia, kembalikan teks aslinya persis apa adanya.\n"
            . "- Kembalikan HANYA hasil terjemahan tanpa penjelasan tambahan, tanpa tanda kutip pembungkus, dan pertahankan baris/paragraf aslinya.\n\n"
            . "Teks:\n{$text}";

        $t0 = microtime(true);

        try {
            $response = Http::timeout(8)->post($url, [
                'contents' => [
                    [
                        'role'  => 'user',
                        'parts' => [['text' => $prompt]],
                    ],
                ],
                'generationConfig' => [
                    'temperature'     => 0.15,
                    'maxOutputTokens' => 1024,
                ],
            ]);

            $durationMs = (int) round((microtime(true) - $t0) * 1000);
            $aiService  = app(AiSettingService::class);

            if ($response->successful()) {
                $reply = trim((string) ($response->json('candidates.0.content.parts.0.text') ?? ''));
                $aiService->recordUsage(
                    feature: 'map_translate',
                    modelUsed: $modelName,
                    promptTokens: (int) ($response->json('usageMetadata.promptTokenCount') ?? 0),
                    candidatesTokens: (int) ($response->json('usageMetadata.candidatesTokenCount') ?? 0),
                    status: 'success',
                    durationMs: $durationMs
                );

                if ($reply !== '') {
                    // Hapus tanda kutip pembungkus jika model menambahkannya
                    if (
                        (str_starts_with($reply, '"') && str_ends_with($reply, '"'))
                        || (str_starts_with($reply, "'") && str_ends_with($reply, "'"))
                    ) {
                        $reply = trim(mb_substr($reply, 1, mb_strlen($reply) - 2));
                    }

                    return $reply !== '' ? $reply : null;
                }

                return null;
            }

            $errMsg = (string) ($response->json('error.message') ?? ('HTTP ' . $response->status()));
            $aiService->recordUsage(
                feature: 'map_translate',
                modelUsed: $modelName,
                status: 'error',
                errorMessage: $errMsg,
                durationMs: $durationMs
            );
            Log::info("InteractiveMapSyncService: Gemini translate gagal ({$response->status()}), fallback ke Google Translate.");
        } catch (\Throwable $e) {
            Log::info("InteractiveMapSyncService: Gemini translate exception ({$e->getMessage()}), fallback ke Google Translate.");
        }

        return null;
    }

    /**
     * Fallback terjemahan otomatis via Google Translate public endpoint.
     */
    private function translateViaGoogleTranslate(string $text): ?string
    {
        try {
            $response = Http::timeout(8)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                    'Accept'     => 'application/json',
                ])
                ->get('https://translate.googleapis.com/translate_a/single', [
                    'client' => 'gtx',
                    'sl'     => 'auto',
                    'tl'     => 'id',
                    'dt'     => 't',
                    'q'      => $text,
                ]);

            if (!$response->successful()) {
                return null;
            }

            $data = $response->json();
            if (!is_array($data) || !isset($data[0]) || !is_array($data[0])) {
                return null;
            }

            // Jika Google Translate mendeteksi teks aslinya sudah Bahasa Indonesia, skip terjemahan
            $detectedLang = strtolower((string) ($data[2] ?? ''));
            if ($detectedLang === 'id') {
                return null;
            }

            $parts = [];
            foreach ($data[0] as $segment) {
                if (is_array($segment) && isset($segment[0]) && is_string($segment[0])) {
                    $parts[] = $segment[0];
                }
            }

            $translated = trim(implode('', $parts));

            return $translated !== '' ? $translated : null;
        } catch (\Throwable $e) {
            Log::warning("InteractiveMapSyncService: Google Translate fallback gagal: {$e->getMessage()}");
            return null;
        }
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

    /**
     * Normalisasi daftar point_group (Penjelajahan Berlapis) dari HoYoLAB /v2/map/point_group
     * menjadi struktur ringan untuk peta berlapis & petunjuk akses masuk.
     *
     * @param  array<int, mixed>  $rawGroups
     * @param  array<int, array{x: float, y: float, area_id: int}>  $pointMetaMap
     * @param  array<int, array<string, mixed>>  $anchors
     * @return array<int, array<string, mixed>>
     */
    public function normalizePointGroups(array $rawGroups, array $pointMetaMap = [], array $anchors = []): array
    {
        $normalized = [];

        foreach ($rawGroups as $raw) {
            if (!is_array($raw)) {
                continue;
            }
            $groupId = (int) ($raw['id'] ?? 0);
            if ($groupId <= 0) {
                continue;
            }

            $rawFloors = is_array($raw['floors'] ?? null) ? $raw['floors'] : [];
            if (empty($rawFloors)) {
                continue;
            }

            $floors           = [];
            $floorNames       = [];
            $allEntranceIds   = [];
            $areaVotes        = [];
            $sampleCoords     = [];
            $hasAnyOverlay    = false;
            $firstOverlayMid  = null;
            $totalPoints      = 0;

            foreach ($rawFloors as $idx => $fl) {
                if (!is_array($fl)) {
                    continue;
                }

                $floorId    = (int) ($fl['id'] ?? 0);
                $floorName  = trim((string) ($fl['floor_name'] ?? ''));
                $shortName  = trim((string) ($fl['floor_name_short'] ?? ''));
                $pointIds   = array_values(array_unique(array_filter(
                    array_map('intval', (array) ($fl['point_ids'] ?? [])),
                    fn (int $id) => $id > 0
                )));
                $entranceIds = array_values(array_unique(array_filter(
                    array_map('intval', (array) ($fl['entrance_ids'] ?? [])),
                    fn (int $id) => $id > 0
                )));

                $totalPoints += count($pointIds);

                foreach ($entranceIds as $eid) {
                    $allEntranceIds[$eid] = true;
                    if (isset($pointMetaMap[$eid])) {
                        $aid = $pointMetaMap[$eid]['area_id'];
                        if ($aid > 0) {
                            $areaVotes[$aid] = ($areaVotes[$aid] ?? 0) + 2;
                        }
                        $sampleCoords[] = [$pointMetaMap[$eid]['x'], $pointMetaMap[$eid]['y']];
                    }
                }

                foreach ($pointIds as $pid) {
                    if (isset($pointMetaMap[$pid])) {
                        $aid = $pointMetaMap[$pid]['area_id'];
                        if ($aid > 0) {
                            $areaVotes[$aid] = ($areaVotes[$aid] ?? 0) + 1;
                        }
                        if (count($sampleCoords) < 12) {
                            $sampleCoords[] = [$pointMetaMap[$pid]['x'], $pointMetaMap[$pid]['y']];
                        }
                    }
                }

                $overlay   = null;
                $rawOv     = is_array($fl['overlay'] ?? null) ? $fl['overlay'] : null;
                $ovUrl     = trim((string) ($rawOv['url'] ?? ''));
                if ($ovUrl !== '') {
                    $lx = (float) ($rawOv['l_x'] ?? 0);
                    $ly = (float) ($rawOv['l_y'] ?? 0);
                    $rx = (float) ($rawOv['r_x'] ?? 0);
                    $ry = (float) ($rawOv['r_y'] ?? 0);

                    if ($lx !== $rx && $ly !== $ry) {
                        $minX = min($lx, $rx);
                        $maxX = max($lx, $rx);
                        $minY = min($ly, $ry);
                        $maxY = max($ly, $ry);

                        $overlay = [
                            'url'    => $ovUrl,
                            'min_x'  => round($minX, 2),
                            'max_x'  => round($maxX, 2),
                            'min_y'  => round($minY, 2),
                            'max_y'  => round($maxY, 2),
                            'width'  => (int) ($rawOv['width'] ?? 0),
                            'height' => (int) ($rawOv['height'] ?? 0),
                        ];
                        $hasAnyOverlay = true;
                        if ($firstOverlayMid === null) {
                            $firstOverlayMid = [($minX + $maxX) / 2, ($minY + $maxY) / 2];
                        }
                    }
                }

                if ($floorName !== '') {
                    $floorNames[] = $floorName;
                }

                $displayFloorName = $floorName !== ''
                    ? $floorName
                    : (count($rawFloors) > 1 ? 'Lapisan ' . ($idx + 1) : 'Area Bawah Tanah');

                if ($shortName === '') {
                    if (preg_match('/\b(B\d+|L\d+|F\d+)\b/i', $displayFloorName, $m)) {
                        $shortName = strtoupper($m[1]);
                    } else {
                        $shortName = 'L' . ($idx + 1);
                    }
                }

                $floors[] = [
                    'floor_id'       => $floorId,
                    'name'           => $displayFloorName,
                    'short_name'     => mb_substr($shortName, 0, 12),
                    'vertical_space' => (int) ($fl['vertical_space'] ?? 0),
                    'overlay'        => $overlay,
                    'entrance_ids'   => $entranceIds,
                    'point_count'    => count($pointIds),
                ];
            }

            if (!$hasAnyOverlay && empty($allEntranceIds) && $totalPoints === 0) {
                continue;
            }

            // Tentukan koordinat anchor untuk ikon area berlapis pada peta permukaan
            $anchorX = (float) ($raw['underground_entrance_x_pos'] ?? 0);
            $anchorY = (float) ($raw['underground_entrance_y_pos'] ?? 0);

            if ($anchorX == 0.0 && $anchorY == 0.0) {
                if ($firstOverlayMid !== null) {
                    $anchorX = $firstOverlayMid[0];
                    $anchorY = $firstOverlayMid[1];
                } elseif (!empty($sampleCoords)) {
                    $sumX = 0.0;
                    $sumY = 0.0;
                    foreach ($sampleCoords as $c) {
                        $sumX += $c[0];
                        $sumY += $c[1];
                    }
                    $anchorX = $sumX / count($sampleCoords);
                    $anchorY = $sumY / count($sampleCoords);
                }
            }

            // Tentukan area_id mayoritas
            $areaId = 0;
            if (!empty($areaVotes)) {
                arsort($areaVotes);
                $areaId = (int) array_key_first($areaVotes);
            }

            $surfaceName = trim((string) ($raw['g_floor_name'] ?? ''));
            $title       = $this->deriveGroupTitle(
                trim((string) ($raw['name'] ?? '')),
                $surfaceName,
                $floorNames,
                $groupId,
                $anchorX,
                $anchorY,
                $anchors
            );

            $defIdx = (int) ($raw['default_floor_index'] ?? 0);
            if ($defIdx < 0 || $defIdx >= count($floors)) {
                $defIdx = 0;
            }

            $normalized[] = [
                'group_id'            => $groupId,
                'title'               => $title,
                'surface_name'        => $surfaceName !== '' ? $surfaceName : 'Permukaan',
                'area_id'             => $areaId,
                'default_floor_index' => $defIdx,
                'anchor_x'            => round($anchorX, 2),
                'anchor_y'            => round($anchorY, 2),
                'has_overlay'         => $hasAnyOverlay,
                'total_entrances'     => count($allEntranceIds),
                'total_points'        => $totalPoints,
                'floors'              => $floors,
            ];
        }

        // Urutkan: area yang punya overlay dahulu, lalu berdasarkan nama agar rapi di daftar Penjelajahan Berlapis
        usort($normalized, function (array $a, array $b): int {
            if ($a['has_overlay'] !== $b['has_overlay']) {
                return $b['has_overlay'] <=> $a['has_overlay'];
            }
            return strcasecmp($a['title'], $b['title']);
        });

        return $normalized;
    }

    /**
     * Bentuk nama zona berlapis yang ringkas & mudah dibaca dari nama lantai HoYoLAB.
     *
     * @param  array<int, string>  $floorNames
     * @param  array<int, array<string, mixed>>  $anchors
     */
    private function deriveGroupTitle(
        string $rawName,
        string $surfaceName,
        array $floorNames,
        int $groupId,
        float $anchorX,
        float $anchorY,
        array $anchors
    ): string {
        if ($rawName !== '') {
            return $rawName;
        }

        if (!empty($floorNames)) {
            $first = $floorNames[0];
            if (count($floorNames) === 1) {
                $clean = preg_replace('/[_\s]+(B\d+|L\d+|F\d+)$/i', '', $first);
                return trim($clean ?: $first);
            }

            // Coba ambil prefix sebelum " - " atau "_" yang sama antar lantai
            $candidates = [];
            foreach ($floorNames as $fn) {
                $base = preg_split('/\s+-\s+|_(?=B\d+|L\d+|F\d+)/i', $fn)[0] ?? $fn;
                $base = trim($base, " \t\n\r\0\x0B,-");
                if ($base !== '') {
                    $candidates[] = $base;
                }
            }

            if (!empty($candidates)) {
                $counts = array_count_values($candidates);
                arsort($counts);
                $top = (string) array_key_first($counts);
                if ($counts[$top] >= 2 || mb_strlen($top) >= 4) {
                    return $top;
                }
            }

            return $first;
        }

        if ($surfaceName !== '' && !in_array(mb_strtolower($surfaceName), ['teyvat', 'permukaan'], true)) {
            return $surfaceName;
        }

        $nearestAnchor = $this->findNearestAnchorName($anchorX, $anchorY, $anchors);
        if ($nearestAnchor !== null) {
            return "Gua Sekitar {$nearestAnchor}";
        }

        return "Area Bawah Tanah #{$groupId}";
    }

    /**
     * Cari nama sub-area terdekat sebagai label bantu untuk gua tanpa nama lantai.
     *
     * @param  array<int, array<string, mixed>>  $anchors
     */
    private function findNearestAnchorName(float $x, float $y, array $anchors): ?string
    {
        if (empty($anchors) || ($x == 0.0 && $y == 0.0)) {
            return null;
        }

        $bestName = null;
        $bestDist = PHP_FLOAT_MAX;

        foreach ($anchors as $a) {
            if (empty($a['name'])) {
                continue;
            }
            $dx = ((float) ($a['x'] ?? 0)) - $x;
            $dy = ((float) ($a['y'] ?? 0)) - $y;
            // Prioritaskan sub-area (is_parent = false) dibanding nama negara besar
            $penalty = !empty($a['is_parent']) ? 4.0 : 1.0;
            $distSq  = ($dx * $dx + $dy * $dy) * $penalty;
            if ($distSq < $bestDist) {
                $bestDist = $distSq;
                $bestName = (string) $a['name'];
            }
        }

        return $bestName;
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
