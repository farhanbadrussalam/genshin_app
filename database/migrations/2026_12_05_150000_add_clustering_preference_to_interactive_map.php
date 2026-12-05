<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('user_map_preferences') && !Schema::hasColumn('user_map_preferences', 'enable_clustering')) {
            Schema::table('user_map_preferences', function (Blueprint $table) {
                $table->boolean('enable_clustering')->default(true)->after('show_layer_badges');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('user_map_preferences') && Schema::hasColumn('user_map_preferences', 'enable_clustering')) {
            Schema::table('user_map_preferences', function (Blueprint $table) {
                $table->dropColumn('enable_clustering');
            });
        }
    }
};
