<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('map_regions', function (Blueprint $table) {
            $table->longText('point_groups_json')->nullable()->after('areas_json');
        });

        Schema::table('map_markers', function (Blueprint $table) {
            $table->unsignedTinyInteger('icon_sign')->default(0)->after('z_level');
            $table->unsignedInteger('point_group_id')->nullable()->after('icon_sign');
            $table->unsignedInteger('floor_id')->nullable()->after('point_group_id');

            $table->index(['map_region_id', 'point_group_id', 'floor_id'], 'map_mkr_region_group_floor_idx');
            $table->index(['map_region_id', 'icon_sign'], 'map_mkr_region_sign_idx');
        });

        Schema::table('user_map_preferences', function (Blueprint $table) {
            $table->string('altitude_filter', 20)->default('all')->after('show_anchors');
            $table->boolean('show_layer_badges')->default(true)->after('altitude_filter');
        });
    }

    public function down(): void
    {
        Schema::table('user_map_preferences', function (Blueprint $table) {
            $table->dropColumn(['altitude_filter', 'show_layer_badges']);
        });

        Schema::table('map_markers', function (Blueprint $table) {
            $table->dropIndex('map_mkr_region_group_floor_idx');
            $table->dropIndex('map_mkr_region_sign_idx');
            $table->dropColumn(['icon_sign', 'point_group_id', 'floor_id']);
        });

        Schema::table('map_regions', function (Blueprint $table) {
            $table->dropColumn('point_groups_json');
        });
    }
};
