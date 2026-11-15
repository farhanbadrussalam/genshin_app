<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('characters', function (Blueprint $table) {
            if (!Schema::hasColumn('characters', 'talents_data')) {
                $table->json('talents_data')->nullable()->after('description');
            }
            if (!Schema::hasColumn('characters', 'constellations_data')) {
                $table->json('constellations_data')->nullable()->after('talents_data');
            }
            if (!Schema::hasColumn('characters', 'details_synced_at')) {
                $table->timestamp('details_synced_at')->nullable()->after('constellations_data');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('characters', function (Blueprint $table) {
            $cols = array_filter(
                ['talents_data', 'constellations_data', 'details_synced_at'],
                fn ($c) => Schema::hasColumn('characters', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
