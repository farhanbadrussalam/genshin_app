<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('map_regions', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('hoyolab_map_id')->unique();
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->integer('total_width')->default(0);
            $table->integer('total_height')->default(0);
            $table->double('origin_x')->default(0);
            $table->double('origin_y')->default(0);
            $table->longText('slices_json')->nullable();
            $table->longText('anchors_json')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('map_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('map_region_id')->constrained('map_regions')->cascadeOnDelete();
            $table->unsignedInteger('hoyolab_label_id');
            $table->unsignedInteger('parent_hoyolab_id')->default(0);
            $table->string('name');
            $table->string('icon_url', 500)->nullable();
            $table->unsignedTinyInteger('depth')->default(1);
            $table->boolean('is_exploration')->default(false);
            $table->integer('sort_order')->default(0);
            $table->unsignedInteger('marker_count')->default(0);
            $table->timestamps();

            $table->unique(['map_region_id', 'hoyolab_label_id'], 'map_cat_region_label_uq');
            $table->index(['map_region_id', 'parent_hoyolab_id'], 'map_cat_region_parent_idx');
            $table->index(['map_region_id', 'is_exploration'], 'map_cat_region_exp_idx');
        });

        Schema::create('map_markers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('map_region_id')->constrained('map_regions')->cascadeOnDelete();
            $table->unsignedBigInteger('hoyolab_point_id');
            $table->unsignedInteger('hoyolab_label_id');
            $table->double('x_pos');
            $table->double('y_pos');
            $table->integer('z_level')->default(0);
            $table->unsignedInteger('area_id')->default(0);
            $table->text('cached_content')->nullable();
            $table->string('cached_img_url', 500)->nullable();
            $table->string('cached_video_url', 500)->nullable();
            $table->string('cached_lang', 10)->nullable();
            $table->timestamp('detail_cached_at')->nullable();
            $table->timestamps();

            $table->unique(['map_region_id', 'hoyolab_point_id'], 'map_mkr_region_point_uq');
            $table->index(['map_region_id', 'hoyolab_label_id'], 'map_mkr_region_label_idx');
        });

        Schema::create('user_map_markers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_account_id')->constrained('game_accounts')->cascadeOnDelete();
            $table->foreignId('map_region_id')->constrained('map_regions')->cascadeOnDelete();
            $table->unsignedBigInteger('hoyolab_point_id');
            $table->boolean('is_found')->default(true);
            $table->string('notes', 500)->nullable();
            $table->timestamp('found_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['game_account_id', 'map_region_id', 'hoyolab_point_id'],
                'usr_map_mkr_acc_reg_pt_uq'
            );
            $table->index(
                ['game_account_id', 'map_region_id', 'is_found'],
                'usr_map_mkr_acc_reg_found_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_map_markers');
        Schema::dropIfExists('map_markers');
        Schema::dropIfExists('map_categories');
        Schema::dropIfExists('map_regions');
    }
};
