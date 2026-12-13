<?php

namespace Tests\Feature;

use App\Models\GameAccount;
use App\Models\MapCategory;
use App\Models\MapMarker;
use App\Models\MapRegion;
use App\Models\User;
use App\Models\UserMapMarker;
use App\Models\UserMapPreference;
use App\Services\InteractiveMapSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InteractiveMapLayeredExplorationTest extends TestCase
{
    use RefreshDatabase;

    private function createAuthenticatedUserWithAccount(): array
    {
        $user = User::create([
            'name'     => 'Traveler Test',
            'email'    => 'traveler@example.test',
            'password' => 'secret1234',
        ]);
        $this->actingAs($user);

        $account = GameAccount::create([
            'user_id'  => $user->id,
            'game'     => 'genshin_impact',
            'uid'      => '800123456',
            'nickname' => 'TravelerTest',
            'server'   => 'asia',
        ]);

        return [$user, $account];
    }

    private function seedLayeredRegion(): array
    {
        $syncService = app(InteractiveMapSyncService::class);
        $rawGroups = [
            [
                'id'                         => 41,
                'name'                       => '',
                'g_floor_name'               => 'TEYVAT',
                'default_floor_index'        => 0,
                'underground_entrance_x_pos' => -5006.5,
                'underground_entrance_y_pos' => 4730.5,
                'floors'                     => [
                    [
                        'id'               => 1,
                        'floor_name'       => 'Abdju Road - Reruntuhan Atas',
                        'floor_name_short' => 'B1',
                        'vertical_space'   => 0,
                        'overlay'          => [
                            'url'    => 'https://example.test/abdju_b1.png',
                            'l_x'    => -5459.5,
                            'l_y'    => 4336.5,
                            'r_x'    => -4934.5,
                            'r_y'    => 4828.25,
                            'width'  => 523,
                            'height' => 490,
                        ],
                        'point_ids'    => [37050],
                        'entrance_ids' => [36706],
                    ],
                    [
                        'id'               => 2,
                        'floor_name'       => 'Abdju Road - Reruntuhan Bawah',
                        'floor_name_short' => 'B2',
                        'vertical_space'   => 0,
                        'overlay'          => [
                            'url'    => 'https://example.test/abdju_b2.png',
                            'l_x'    => -5420.0,
                            'l_y'    => 4360.0,
                            'r_x'    => -4960.0,
                            'r_y'    => 4800.0,
                            'width'  => 460,
                            'height' => 440,
                        ],
                        'point_ids'    => [37051],
                        'entrance_ids' => [36707],
                    ],
                ],
            ],
        ];

        $pointMetaMap = [
            37050 => ['x' => -5120.0, 'y' => 4480.0, 'area_id' => 4],
            37051 => ['x' => -5150.0, 'y' => 4520.0, 'area_id' => 4],
            36706 => ['x' => -5187.25, 'y' => 4404.5, 'area_id' => 4],
            36707 => ['x' => -5239.8, 'y' => 4464.75, 'area_id' => 4],
        ];

        $normalizedGroups = $syncService->normalizePointGroups($rawGroups, $pointMetaMap);

        $region = MapRegion::create([
            'hoyolab_map_id'    => 2,
            'map_version'       => 'test_v2',
            'name'              => 'Teyvat',
            'name_en'           => 'Teyvat',
            'total_width'       => 36864,
            'total_height'      => 32768,
            'origin_x'          => 24207,
            'origin_y'          => 16411,
            'min_zoom'          => -4,
            'max_zoom'          => 0,
            'areas_json'        => [
                ['area_id' => 4, 'name' => 'Sumeru', 'min_x' => -6000, 'max_x' => -4000, 'min_y' => 3500, 'max_y' => 5500, 'cx' => -5000, 'cy' => 4500],
            ],
            'point_groups_json' => $normalizedGroups,
        ]);

        // Categories
        MapCategory::create([
            'map_region_id'     => $region->id,
            'hoyolab_label_id'  => 13,
            'parent_hoyolab_id' => 0,
            'name'              => 'Peti Harta Karun',
            'depth'             => 1,
            'is_exploration'    => true,
            'marker_count'      => 3,
        ]);
        MapCategory::create([
            'map_region_id'     => $region->id,
            'hoyolab_label_id'  => 17,
            'parent_hoyolab_id' => 13,
            'name'              => 'Common Chest',
            'depth'             => 2,
            'is_exploration'    => true,
            'marker_count'      => 3,
        ]);
        MapCategory::create([
            'map_region_id'     => $region->id,
            'hoyolab_label_id'  => 410,
            'parent_hoyolab_id' => 426,
            'name'              => 'Mulut Gua',
            'icon_url'          => 'https://example.test/cave.png',
            'depth'             => 2,
            'is_exploration'    => false,
            'marker_count'      => 2,
        ]);
        MapCategory::create([
            'map_region_id'     => $region->id,
            'hoyolab_label_id'  => 3,
            'parent_hoyolab_id' => 1,
            'name'              => 'Teleport Waypoint',
            'icon_url'          => 'https://example.test/tp.png',
            'depth'             => 2,
            'is_exploration'    => true,
            'marker_count'      => 1,
        ]);

        // Underground chest in floor 1
        $chestB1 = MapMarker::create([
            'map_region_id'    => $region->id,
            'hoyolab_point_id' => 37050,
            'hoyolab_label_id' => 17,
            'x_pos'            => -5120.0,
            'y_pos'            => 4480.0,
            'z_level'          => 1,
            'icon_sign'        => 1,
            'point_group_id'   => 41,
            'floor_id'         => 1,
            'area_id'          => 4,
            'cached_content'   => 'Peti di dalam reruntuhan atas.',
            'cached_img_url'   => 'https://example.test/chest_b1.png',
            'cached_lang'      => 'id-id',
            'detail_cached_at' => now(),
        ]);

        // Underground chest without point_group (tests nearby entrance fallback)
        $orphanUnderground = MapMarker::create([
            'map_region_id'    => $region->id,
            'hoyolab_point_id' => 39999,
            'hoyolab_label_id' => 17,
            'x_pos'            => -5200.0,
            'y_pos'            => 4420.0,
            'z_level'          => 1,
            'icon_sign'        => 1,
            'point_group_id'   => null,
            'floor_id'         => null,
            'area_id'          => 4,
        ]);

        // Entrances
        $ent1 = MapMarker::create([
            'map_region_id'    => $region->id,
            'hoyolab_point_id' => 36706,
            'hoyolab_label_id' => 410,
            'x_pos'            => -5187.25,
            'y_pos'            => 4404.5,
            'z_level'          => 0,
            'icon_sign'        => 0,
            'area_id'          => 4,
        ]);
        $ent2 = MapMarker::create([
            'map_region_id'    => $region->id,
            'hoyolab_point_id' => 36707,
            'hoyolab_label_id' => 410,
            'x_pos'            => -5239.8,
            'y_pos'            => 4464.75,
            'z_level'          => 0,
            'icon_sign'        => 0,
            'area_id'          => 4,
        ]);

        // Teleport Waypoint near entrances
        $wp = MapMarker::create([
            'map_region_id'    => $region->id,
            'hoyolab_point_id' => 36700,
            'hoyolab_label_id' => 3,
            'x_pos'            => -5100.0,
            'y_pos'            => 4380.0,
            'z_level'          => 0,
            'icon_sign'        => 0,
            'area_id'          => 4,
        ]);

        return [$region, $chestB1, $orphanUnderground, $ent1, $ent2, $wp];
    }

    public function test_normalize_point_groups_derives_title_area_overlay_and_entrances(): void
    {
        $syncService = app(InteractiveMapSyncService::class);
        $groups = $syncService->normalizePointGroups([
            [
                'id'                         => 20,
                'name'                       => '',
                'g_floor_name'               => 'TEYVAT',
                'default_floor_index'        => 0,
                'underground_entrance_x_pos' => 0,
                'underground_entrance_y_pos' => 0,
                'floors'                     => [
                    [
                        'id'               => 42,
                        'floor_name'       => 'Fortress of Meropide - Area Mess',
                        'floor_name_short' => '',
                        'overlay'          => [
                            'url' => 'https://example.test/meropide_1.png',
                            'l_x' => -5500,
                            'l_y' => -2200,
                            'r_x' => -5200,
                            'r_y' => -2000,
                            'width' => 300,
                            'height' => 200,
                        ],
                        'point_ids'    => [1001, 1002],
                        'entrance_ids' => [2001],
                    ],
                    [
                        'id'               => 110,
                        'floor_name'       => 'Fortress of Meropide - Area Administrasi',
                        'floor_name_short' => 'B2',
                        'overlay'          => [
                            'url' => 'https://example.test/meropide_2.png',
                            'l_x' => -5500,
                            'l_y' => -2200,
                            'r_x' => -5200,
                            'r_y' => -2000,
                            'width' => 300,
                            'height' => 200,
                        ],
                        'point_ids'    => [1003],
                        'entrance_ids' => [2001, 2002],
                    ],
                ],
            ],
        ], [
            1001 => ['x' => -5350, 'y' => -2100, 'area_id' => 8],
            1002 => ['x' => -5340, 'y' => -2110, 'area_id' => 8],
            2001 => ['x' => -5380, 'y' => -2120, 'area_id' => 8],
        ]);

        $this->assertCount(1, $groups);
        $g = $groups[0];
        $this->assertSame(20, $g['group_id']);
        $this->assertSame('Fortress of Meropide', $g['title']);
        $this->assertSame(8, $g['area_id']);
        $this->assertTrue($g['has_overlay']);
        $this->assertSame(2, $g['total_entrances']);
        $this->assertSame(-5350.0, $g['anchor_x']);
        $this->assertSame(-2100.0, $g['anchor_y']);
        $this->assertSame('L1', $g['floors'][0]['short_name']);
        $this->assertSame('B2', $g['floors'][1]['short_name']);
    }

    public function test_interactive_map_page_renders_layered_exploration_ui(): void
    {
        $this->withoutVite();
        [, $account] = $this->createAuthenticatedUserWithAccount();
        $this->seedLayeredRegion();

        $response = $this->get(route('interactive-map.index', ['account_id' => $account->id]));

        $response->assertOk();
        $response->assertSee('Penjelajahan Berlapis');
        $response->assertSee('Petunjuk Akses Masuk');
        $response->assertSee('floorSwitcherDock');
        $response->assertSee('entranceGuidePanel');
        $response->assertSee('sidebarSection1');
        $response->assertSee('sidebarSection2');
        $response->assertSee('btnToggleCollapseAllGroups');
        $response->assertSee('Collapse All');
        $response->assertSee('toggleClustering');
        $response->assertSee('btnExportProgress');
        $response->assertSee('btnImportProgress');
        $response->assertSee('leaflet.markercluster');
        $response->assertSee('viewport-fit=cover', false);
        $response->assertSee('imapCanvasWrap');
        $response->assertSee('safe-area-inset-bottom', false);
        $response->assertDontSee('genshin-navbar');
        $response->assertSee('btnBackToDashboard');
        $response->assertSee('btnBackToDashboardSidebar');
        $response->assertSee(route('inventory.dashboard'), false);
        $response->assertSee('data-toggle-original-btn', false);
        $response->assertSee('data-refresh-detail-btn', false);
        $response->assertSee('Abdju Road');
    }

    public function test_markers_and_point_detail_include_layered_metadata(): void
    {
        [, $account] = $this->createAuthenticatedUserWithAccount();
        [$region, $chestB1] = $this->seedLayeredRegion();

        $markersRes = $this->getJson(route('interactive-map.markers', [
            'map_region_id' => $region->id,
            'label_ids'     => '17',
            'account_id'    => $account->id,
        ]));

        $markersRes->assertOk()
            ->assertJsonFragment([
                'point_id'  => 37050,
                'icon_sign' => 1,
                'group_id'  => 41,
                'floor_id'  => 1,
            ]);

        $detailRes = $this->getJson(route('interactive-map.point-detail', [
            'mapMarker'  => $chestB1->id,
            'account_id' => $account->id,
        ]));

        $detailRes->assertOk()
            ->assertJsonFragment([
                'point_id'       => 37050,
                'icon_sign'      => 1,
                'group_id'       => 41,
                'floor_id'       => 1,
                'group_title'    => 'Abdju Road',
                'floor_name'     => 'Abdju Road - Reruntuhan Atas',
                'has_overlay'    => true,
                'entrance_count' => 2,
            ]);
    }

    public function test_access_guide_returns_entrances_hints_and_nearest_waypoint(): void
    {
        $this->createAuthenticatedUserWithAccount();
        [$region, $chestB1, $orphanUnderground] = $this->seedLayeredRegion();

        // 1. Official point_group entrance resolution
        $res = $this->getJson(route('interactive-map.access-guide', [
            'map_region_id' => $region->id,
            'marker_id'     => $chestB1->id,
        ]));

        $res->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('group.group_id', 41)
            ->assertJsonPath('group.title', 'Abdju Road')
            ->assertJsonPath('active_floor.floor_id', 1)
            ->assertJsonPath('is_nearby_fallback', false)
            ->assertJsonCount(2, 'entrances')
            ->assertJsonPath('entrances.0.point_id', 36706)
            ->assertJsonPath('entrances.0.is_active_floor', true)
            ->assertJsonPath('entrances.0.label_name', 'Mulut Gua')
            ->assertJsonPath('entrances.0.nearest_waypoint.point_id', 36700)
            ->assertJsonPath('entrances.1.point_id', 36707)
            ->assertJsonPath('entrances.1.is_active_floor', false);

        $this->assertStringContainsString('Mulut Gua', $res->json('entrances.0.access_hint'));
        $this->assertStringContainsString('Teleport Waypoint', $res->json('entrances.0.access_hint'));

        // 2. Smart nearby entrance fallback for underground marker without point_group
        $fbRes = $this->getJson(route('interactive-map.access-guide', [
            'map_region_id' => $region->id,
            'marker_id'     => $orphanUnderground->id,
        ]));

        $fbRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('is_nearby_fallback', true)
            ->assertJsonPath('entrances.0.point_id', 36706);
    }

    public function test_save_preferences_persists_altitude_filter_and_layer_badges(): void
    {
        [, $account] = $this->createAuthenticatedUserWithAccount();
        [$region] = $this->seedLayeredRegion();

        $res = $this->postJson(route('interactive-map.save-preferences'), [
            'game_account_id'   => $account->id,
            'map_region_id'     => $region->id,
            'selected_area_id'  => 4,
            'active_label_ids'  => [17],
            'tab_mode'          => 'exploration',
            'hide_found'        => true,
            'show_anchors'      => true,
            'altitude_filter'   => 'underground',
            'show_layer_badges' => false,
            'enable_clustering' => false,
        ]);

        $res->assertOk()->assertJsonPath('ok', true);

        $pref = UserMapPreference::where('game_account_id', $account->id)
            ->where('map_region_id', $region->id)
            ->first();

        $this->assertNotNull($pref);
        $this->assertSame('underground', $pref->altitude_filter);
        $this->assertFalse($pref->show_layer_badges);
        $this->assertFalse($pref->enable_clustering);
    }

    public function test_sync_map_persists_point_groups_and_marker_layer_columns(): void
    {
        Http::fake([
            '*/v3/map/info*' => Http::response([
                'retcode' => 0,
                'data'    => [
                    'info' => [
                        'name'      => 'Teyvat',
                        'detail'    => ['total_size' => [1000, 1000], 'origin' => [500, 500], 'slices' => []],
                        'detail_v2' => [
                            'total_size'  => [36864, 32768],
                            'origin'      => [24207, 16411],
                            'map_version' => 'v2hash',
                            'min_zoom'    => -4,
                            'max_zoom'    => 0,
                        ],
                    ],
                ],
            ]),
            '*/v1/map/map_anchor/list*' => Http::response([
                'retcode' => 0,
                'data'    => ['list' => []],
            ]),
            '*/v1/map/label/tree*' => Http::response([
                'retcode' => 0,
                'data'    => [
                    'tree' => [
                        [
                            'id'       => 13,
                            'name'     => 'Peti Harta Karun',
                            'children' => [
                                ['id' => 17, 'name' => 'Common Chest', 'icon' => 'https://example.test/c.png'],
                            ],
                        ],
                    ],
                ],
            ]),
            '*/v1/map/point/list*' => Http::response([
                'retcode' => 0,
                'data'    => [
                    'point_list' => [
                        [
                            'id'          => 53847,
                            'label_id'    => 17,
                            'x_pos'       => -5819.25,
                            'y_pos'       => -1380.75,
                            'z_level'     => 3,
                            'icon_sign'   => 3,
                            'area_id'     => 8,
                            'point_group' => ['group_id' => 91, 'floor_id' => 81],
                        ],
                    ],
                ],
            ]),
            '*/v2/map/point_group*' => Http::response([
                'retcode' => 0,
                'data'    => [
                    'list' => [
                        [
                            'id'                         => 91,
                            'name'                       => '',
                            'g_floor_name'               => 'TEYVAT',
                            'default_floor_index'        => 0,
                            'underground_entrance_x_pos' => -5800,
                            'underground_entrance_y_pos' => -1350,
                            'floors'                     => [
                                [
                                    'id'               => 81,
                                    'floor_name'       => 'Mysterious Ruins',
                                    'floor_name_short' => 'B1',
                                    'overlay'          => [
                                        'url'    => 'https://example.test/ruins.png',
                                        'l_x'    => -5900,
                                        'l_y'    => -1500,
                                        'r_x'    => -5700,
                                        'r_y'    => -1200,
                                        'width'  => 200,
                                        'height' => 300,
                                    ],
                                    'point_ids'    => [53847],
                                    'entrance_ids' => [],
                                ],
                            ],
                        ],
                    ],
                ],
            ]),
        ]);

        $result = app(InteractiveMapSyncService::class)->syncMap(2, 'id-id');

        $this->assertSame(1, $result['point_groups']);
        $this->assertSame(1, $result['markers']);

        $region = MapRegion::where('hoyolab_map_id', 2)->firstOrFail();
        $this->assertCount(1, $region->point_groups_json);
        $this->assertSame('Mysterious Ruins', $region->point_groups_json[0]['title']);

        $marker = MapMarker::where('hoyolab_point_id', 53847)->firstOrFail();
        $this->assertSame(3, $marker->icon_sign);
        $this->assertSame(91, $marker->point_group_id);
        $this->assertSame(81, $marker->floor_id);
    }

    public function test_ensure_layered_schema_adds_missing_columns_automatically(): void
    {
        \Illuminate\Support\Facades\Schema::table('map_regions', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->dropColumn('point_groups_json');
        });
        \Illuminate\Support\Facades\Schema::table('user_map_preferences', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->dropColumn(['altitude_filter', 'show_layer_badges', 'enable_clustering']);
        });

        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('map_regions', 'point_groups_json'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('user_map_preferences', 'altitude_filter'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('user_map_preferences', 'enable_clustering'));

        app(InteractiveMapSyncService::class)->ensureLayeredExplorationSchema(true);

        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('map_regions', 'point_groups_json'));
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('map_markers', 'icon_sign'));
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('map_markers', 'point_group_id'));
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('map_markers', 'floor_id'));
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('user_map_preferences', 'altitude_filter'));
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('user_map_preferences', 'show_layer_badges'));
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('user_map_preferences', 'enable_clustering'));
    }

    public function test_save_note_creates_updates_and_clears_notes_without_altering_found_state(): void
    {
        [, $account] = $this->createAuthenticatedUserWithAccount();
        [$region] = $this->seedLayeredRegion();

        // 1. Tambah catatan pada marker yang belum diambil (is_found tetap false)
        $res1 = $this->postJson(route('interactive-map.save-note'), [
            'game_account_id'  => $account->id,
            'map_region_id'    => $region->id,
            'hoyolab_point_id' => 37050,
            'notes'            => 'Butuh quest Golden Slumber dulu',
        ]);

        $res1->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('is_found', false)
            ->assertJsonPath('notes', 'Butuh quest Golden Slumber dulu');

        $this->assertDatabaseHas('user_map_markers', [
            'game_account_id'  => $account->id,
            'map_region_id'    => $region->id,
            'hoyolab_point_id' => 37050,
            'is_found'         => false,
            'notes'            => 'Butuh quest Golden Slumber dulu',
        ]);

        // Pastikan endpoint markers juga mengembalikan notes marker tsb
        $markersRes = $this->getJson(route('interactive-map.markers', [
            'map_region_id' => $region->id,
            'label_ids'     => '17',
            'account_id'    => $account->id,
        ]));
        $markersRes->assertOk()->assertJsonFragment([
            'point_id' => 37050,
            'found'    => false,
            'notes'    => 'Butuh quest Golden Slumber dulu',
        ]);

        // 2. Hapus catatan pada marker yang belum diambil -> baris kosong ikut dibersihkan
        $res2 = $this->postJson(route('interactive-map.save-note'), [
            'game_account_id'  => $account->id,
            'map_region_id'    => $region->id,
            'hoyolab_point_id' => 37050,
            'notes'            => '   ',
        ]);
        $res2->assertOk()
            ->assertJsonPath('notes', null)
            ->assertJsonPath('is_found', false);

        $this->assertDatabaseMissing('user_map_markers', [
            'game_account_id'  => $account->id,
            'map_region_id'    => $region->id,
            'hoyolab_point_id' => 37050,
        ]);

        // 3. Marker sudah diambil -> tambah & hapus catatan tidak mengubah is_found
        UserMapMarker::create([
            'game_account_id'  => $account->id,
            'map_region_id'    => $region->id,
            'hoyolab_point_id' => 37050,
            'is_found'         => true,
            'found_at'         => now(),
        ]);

        $res3 = $this->postJson(route('interactive-map.save-note'), [
            'game_account_id'  => $account->id,
            'map_region_id'    => $region->id,
            'hoyolab_point_id' => 37050,
            'notes'            => 'Sudah diambil bareng co-op',
        ]);
        $res3->assertOk()
            ->assertJsonPath('is_found', true)
            ->assertJsonPath('notes', 'Sudah diambil bareng co-op');

        $res4 = $this->postJson(route('interactive-map.save-note'), [
            'game_account_id'  => $account->id,
            'map_region_id'    => $region->id,
            'hoyolab_point_id' => 37050,
            'notes'            => '',
        ]);
        $res4->assertOk()
            ->assertJsonPath('is_found', true)
            ->assertJsonPath('notes', null);

        $this->assertDatabaseHas('user_map_markers', [
            'game_account_id'  => $account->id,
            'map_region_id'    => $region->id,
            'hoyolab_point_id' => 37050,
            'is_found'         => true,
            'notes'            => null,
        ]);
    }

    public function test_export_progress_returns_portable_json_for_all_and_current_map(): void
    {
        [, $account] = $this->createAuthenticatedUserWithAccount();
        [$teyvat] = $this->seedLayeredRegion();

        $enkanomiya = MapRegion::create([
            'hoyolab_map_id' => 7,
            'map_version'    => 'enka_v2',
            'name'           => 'Enkanomiya',
            'name_en'        => 'Enkanomiya',
            'total_width'    => 4096,
            'total_height'   => 4096,
            'origin_x'       => 2048,
            'origin_y'       => 2048,
            'min_zoom'       => -2,
            'max_zoom'       => 0,
        ]);

        // Teyvat: 1 found + note, 1 note-only (unfound)
        UserMapMarker::create([
            'game_account_id'  => $account->id,
            'map_region_id'    => $teyvat->id,
            'hoyolab_point_id' => 37050,
            'is_found'         => true,
            'notes'            => 'Di belakang batu',
            'found_at'         => now(),
        ]);
        UserMapMarker::create([
            'game_account_id'  => $account->id,
            'map_region_id'    => $teyvat->id,
            'hoyolab_point_id' => 39999,
            'is_found'         => false,
            'notes'            => 'Belum ambil, butuh kunci',
        ]);
        // Enkanomiya: 1 found
        UserMapMarker::create([
            'game_account_id'  => $account->id,
            'map_region_id'    => $enkanomiya->id,
            'hoyolab_point_id' => 70001,
            'is_found'         => true,
            'found_at'         => now(),
        ]);

        // 1. Export semua peta
        $allRes = $this->get(route('interactive-map.export-progress', [
            'game_account_id' => $account->id,
            'scope'           => 'all',
        ]));

        $allRes->assertOk();
        $this->assertStringContainsString('attachment; filename="akasha-map-backup-800123456-', (string) $allRes->headers->get('Content-Disposition'));
        $allData = json_decode($allRes->getContent(), true);
        $this->assertSame(1, $allData['format_version']);
        $this->assertSame('all', $allData['scope']);
        $this->assertSame(2, $allData['summary']['maps_count']);
        $this->assertSame(3, $allData['summary']['total_records']);
        $this->assertSame(2, $allData['summary']['found_count']);
        $this->assertSame(2, $allData['summary']['notes_count']);

        // 2. Export peta aktif saja (Teyvat)
        $curRes = $this->get(route('interactive-map.export-progress', [
            'game_account_id' => $account->id,
            'map_region_id'   => $teyvat->id,
            'scope'           => 'current',
        ]));

        $curRes->assertOk();
        $curData = json_decode($curRes->getContent(), true);
        $this->assertSame('current', $curData['scope']);
        $this->assertSame(1, $curData['summary']['maps_count']);
        $this->assertSame(2, $curData['summary']['total_records']);
        $this->assertSame(1, $curData['summary']['found_count']);
        $this->assertSame(2, $curData['summary']['notes_count']);
        $this->assertSame(2, $curData['maps'][0]['hoyolab_map_id']);
    }

    public function test_import_progress_supports_merge_replace_flat_ids_and_validation(): void
    {
        [, $account] = $this->createAuthenticatedUserWithAccount();
        [$teyvat] = $this->seedLayeredRegion();

        // Data eksisting: point 37050 sudah found dengan catatan lama
        UserMapMarker::create([
            'game_account_id'  => $account->id,
            'map_region_id'    => $teyvat->id,
            'hoyolab_point_id' => 37050,
            'is_found'         => true,
            'notes'            => 'Catatan lama penting',
            'found_at'         => now(),
        ]);

        // 1. Mode MERGE: point 37050 datang tanpa found & tanpa note -> harus jaga found=true & catatan lama; tambah point 39999
        $mergeRes = $this->postJson(route('interactive-map.import-progress'), [
            'game_account_id' => $account->id,
            'mode'            => 'merge',
            'backup'          => [
                'format_version' => 1,
                'maps'           => [
                    [
                        'hoyolab_map_id' => 2,
                        'markers'        => [
                            ['point_id' => 37050, 'is_found' => false, 'notes' => ''],
                            ['point_id' => 39999, 'is_found' => true, 'notes' => 'Dari backup'],
                        ],
                    ],
                ],
            ],
        ]);

        $mergeRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('imported_maps', 1)
            ->assertJsonPath('imported_records', 1);

        $this->assertDatabaseHas('user_map_markers', [
            'game_account_id'  => $account->id,
            'map_region_id'    => $teyvat->id,
            'hoyolab_point_id' => 37050,
            'is_found'         => true,
            'notes'            => 'Catatan lama penting',
        ]);
        $this->assertDatabaseHas('user_map_markers', [
            'game_account_id'  => $account->id,
            'map_region_id'    => $teyvat->id,
            'hoyolab_point_id' => 39999,
            'is_found'         => true,
            'notes'            => 'Dari backup',
        ]);

        // 2. Mode MERGE saat backup membawa catatan baru untuk point 37050 yang sudah found (is_found=false di backup) -> tetap found=true & note diperbarui
        $mergeNoteRes = $this->postJson(route('interactive-map.import-progress'), [
            'game_account_id' => $account->id,
            'mode'            => 'merge',
            'backup'          => [
                'maps' => [
                    [
                        'hoyolab_map_id' => 2,
                        'markers'        => [
                            ['point_id' => 37050, 'is_found' => false, 'notes' => 'Catatan diperbarui'],
                        ],
                    ],
                ],
            ],
        ]);
        $mergeNoteRes->assertOk();
        $this->assertDatabaseHas('user_map_markers', [
            'game_account_id'  => $account->id,
            'map_region_id'    => $teyvat->id,
            'hoyolab_point_id' => 37050,
            'is_found'         => true,
            'notes'            => 'Catatan diperbarui',
        ]);

        // 3. Mode REPLACE: ganti seluruh progres peta Teyvat hanya dengan point 36700 (format point_ids)
        $replaceRes = $this->postJson(route('interactive-map.import-progress'), [
            'game_account_id' => $account->id,
            'mode'            => 'replace',
            'fallback_map_id' => 2,
            'backup'          => [
                'point_ids' => [36700],
            ],
        ]);

        $replaceRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('imported_records', 1)
            ->assertJsonPath('found_count', 1);

        $this->assertDatabaseMissing('user_map_markers', [
            'game_account_id'  => $account->id,
            'map_region_id'    => $teyvat->id,
            'hoyolab_point_id' => 37050,
        ]);
        $this->assertDatabaseHas('user_map_markers', [
            'game_account_id'  => $account->id,
            'map_region_id'    => $teyvat->id,
            'hoyolab_point_id' => 36700,
            'is_found'         => true,
        ]);

        // 4. Format tidak valid -> 422
        $badRes = $this->postJson(route('interactive-map.import-progress'), [
            'game_account_id' => $account->id,
            'mode'            => 'merge',
            'backup'          => ['foo' => 'bar'],
        ]);
        $badRes->assertStatus(422)->assertJsonPath('ok', false);
    }

    public function test_auto_translate_skips_indonesian_description(): void
    {
        [, $account] = $this->createAuthenticatedUserWithAccount();
        [, $chestB1] = $this->seedLayeredRegion();

        $syncService = app(InteractiveMapSyncService::class);

        $this->assertFalse($syncService->shouldTranslateToIndonesian(
            'Ambil Luxurious Chest di atas tebing dekat Teleport Waypoint setelah mengalahkan musuh.'
        ));
        $this->assertTrue($syncService->shouldTranslateToIndonesian(
            'There are 5 different Mini Puzzles around the Ochkanatlan region required to get all the sigils here. Once all are done, return here and you can interact with a sword in the ground.'
        ));

        Http::fake();
        $idRes = $this->getJson(route('interactive-map.point-detail', [
            'mapMarker'  => $chestB1->id,
            'account_id' => $account->id,
        ]));

        $idRes->assertOk()
            ->assertJsonPath('content', 'Peti di dalam reruntuhan atas.')
            ->assertJsonPath('is_translated', false)
            ->assertJsonPath('original_content', null)
            ->assertJsonPath('translation_provider', null);
        Http::assertNothingSent();
    }

    public function test_auto_translate_uses_gemini_flash_lite_for_english_description(): void
    {
        [, $account] = $this->createAuthenticatedUserWithAccount();
        [$region] = $this->seedLayeredRegion();

        config(['services.gemini.api_key' => 'fake-gemini-key']);

        $englishDesc = 'There are 5 different Mini Puzzles around the Ochkanatlan region required to get all the sigils here. Once all are done, return here and you can interact with a sword in the ground.';
        $enMarker = MapMarker::create([
            'map_region_id'    => $region->id,
            'hoyolab_point_id' => 79845,
            'hoyolab_label_id' => 17,
            'x_pos'            => -10599,
            'y_pos'            => 2517,
            'z_level'          => 0,
            'icon_sign'        => 0,
            'area_id'          => 4,
            'cached_content'   => $englishDesc,
            'cached_lang'      => 'id-id',
            'detail_cached_at' => now(),
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'Ada 5 Mini Puzzle berbeda di sekitar wilayah Ochkanatlan yang perlu diselesaikan untuk mendapatkan semua Sigil di sini. Setelah semuanya selesai, kembali ke sini dan berinteraksi dengan pedang di tanah.'],
                            ],
                        ],
                    ],
                ],
                'usageMetadata' => [
                    'promptTokenCount'     => 120,
                    'candidatesTokenCount' => 45,
                ],
            ]),
        ]);

        $geminiRes = $this->getJson(route('interactive-map.point-detail', [
            'mapMarker'  => $enMarker->id,
            'account_id' => $account->id,
        ]));

        $geminiRes->assertOk()
            ->assertJsonPath('is_translated', true)
            ->assertJsonPath('translation_provider', 'gemini')
            ->assertJsonPath('original_content', $englishDesc);
        $this->assertStringContainsString('Mini Puzzle', (string) $geminiRes->json('content'));
        $this->assertStringContainsString('Ochkanatlan', (string) $geminiRes->json('content'));
    }

    public function test_auto_translate_falls_back_to_google_translate_when_gemini_fails(): void
    {
        [, $account] = $this->createAuthenticatedUserWithAccount();
        [$region] = $this->seedLayeredRegion();

        config(['services.gemini.api_key' => 'fake-gemini-key']);

        $englishDesc = 'There are 5 different Mini Puzzles around the Ochkanatlan region required to get all the sigils here. Once all are done, return here and you can interact with a sword in the ground.';
        $enMarker = MapMarker::create([
            'map_region_id'    => $region->id,
            'hoyolab_point_id' => 79846,
            'hoyolab_label_id' => 17,
            'x_pos'            => -10599,
            'y_pos'            => 2517,
            'z_level'          => 0,
            'icon_sign'        => 0,
            'area_id'          => 4,
            'cached_content'   => $englishDesc,
            'cached_lang'      => 'id-id',
            'detail_cached_at' => now(),
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'Rate limit']], 429),
            'translate.googleapis.com/*' => Http::response([
                [
                    ['Ada 5 Mini Puzzle berbeda di sekitar wilayah Ochkanatlan. ', 'There are 5 different Mini Puzzles around the Ochkanatlan region. '],
                    ['Setelah selesai, kembali ke sini.', 'Once all are done, return here.'],
                ],
                null,
                'en',
            ]),
        ]);

        $fallbackRes = $this->getJson(route('interactive-map.point-detail', [
            'mapMarker'  => $enMarker->id,
            'account_id' => $account->id,
        ]));

        $fallbackRes->assertOk()
            ->assertJsonPath('is_translated', true)
            ->assertJsonPath('translation_provider', 'google_translate')
            ->assertJsonPath('original_content', $englishDesc)
            ->assertJsonPath('content', 'Ada 5 Mini Puzzle berbeda di sekitar wilayah Ochkanatlan. Setelah selesai, kembali ke sini.');
    }
}
