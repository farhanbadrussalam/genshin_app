<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('map_regions', function (Blueprint $table) {
            $table->string('map_version', 100)->nullable()->after('hoyolab_map_id');
            $table->smallInteger('min_zoom')->default(-4)->after('origin_y');
            $table->smallInteger('max_zoom')->default(0)->after('min_zoom');
            $table->longText('areas_json')->nullable()->after('anchors_json');
        });

        Schema::table('map_markers', function (Blueprint $table) {
            $table->index(['map_region_id', 'area_id', 'hoyolab_label_id'], 'map_mkr_region_area_label_idx');
        });

        Schema::create('user_map_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_account_id')->constrained('game_accounts')->cascadeOnDelete();
            $table->foreignId('map_region_id')->constrained('map_regions')->cascadeOnDelete();
            $table->unsignedInteger('selected_area_id')->nullable();
            $table->json('active_label_ids')->nullable();
            $table->string('tab_mode', 20)->default('exploration');
            $table->boolean('hide_found')->default(false);
            $table->boolean('show_anchors')->default(true);
            $table->timestamps();

            $table->unique(['game_account_id', 'map_region_id'], 'usr_map_pref_acc_reg_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_map_preferences');

        Schema::table('map_markers', function (Blueprint $table) {
            $table->dropIndex('map_mkr_region_area_label_idx');
        });

        Schema::table('map_regions', function (Blueprint $table) {
            $table->dropColumn(['map_version', 'min_zoom', 'max_zoom', 'areas_json']);
        });
    }
};
