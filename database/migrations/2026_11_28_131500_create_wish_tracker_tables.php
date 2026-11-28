<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wish_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_account_id')->constrained('game_accounts')->onDelete('cascade');
            $table->string('banner_type', 30)->index(); // character_event, weapon_event, standard, chronicled
            $table->string('item_name', 150);
            $table->string('item_type', 20)->default('character'); // character, weapon
            $table->unsignedTinyInteger('rarity')->default(3); // 3, 4, 5
            $table->unsignedSmallInteger('pity_count')->default(1);
            $table->boolean('is_guaranteed')->default(false);
            $table->boolean('is_5050_won')->nullable(); // null for 3★/4★/standard, true/false for 5★ event
            $table->dateTime('wished_at')->nullable();
            $table->string('wish_uid', 80)->nullable()->index();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['game_account_id', 'banner_type', 'wished_at']);
        });

        Schema::create('gacha_savings_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_account_id')->constrained('game_accounts')->onDelete('cascade');
            $table->string('target_name', 120);
            $table->string('target_banner_type', 30)->default('character_event'); // character_event, weapon_event
            $table->unsignedTinyInteger('target_copies')->default(1);
            $table->date('target_date');
            $table->unsignedInteger('current_primogems')->default(0);
            $table->unsignedSmallInteger('current_fates')->default(0);
            $table->unsignedSmallInteger('current_pity')->default(0);
            $table->boolean('is_guaranteed')->default(false);
            $table->boolean('has_welkin')->default(false);
            $table->boolean('has_bp')->default(false);
            $table->unsignedTinyInteger('abyss_stars')->default(36);
            $table->unsignedTinyInteger('theater_acts')->default(10);
            $table->unsignedInteger('extra_primogems')->default(0);
            $table->string('notes', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gacha_savings_plans');
        Schema::dropIfExists('wish_records');
    }
};
