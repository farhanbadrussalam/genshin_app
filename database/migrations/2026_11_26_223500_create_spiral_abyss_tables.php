<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('spiral_abyss_schedules')) {
            Schema::create('spiral_abyss_schedules', function (Blueprint $table) {
                $table->id();
                $table->string('period_name', 150);
                $table->string('version', 30)->nullable();
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->string('blessing_name', 150)->nullable();
                $table->text('blessing_desc')->nullable();
                $table->json('floors_data')->nullable();
                $table->boolean('is_active')->default(true);
                $table->string('source', 40)->default('seed');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('spiral_abyss_records')) {
            Schema::create('spiral_abyss_records', function (Blueprint $table) {
                $table->id();
                $table->foreignId('game_account_id')->constrained('game_accounts')->onDelete('cascade');
                $table->integer('season')->default(0);
                $table->string('schedule_type', 20)->default('current'); // current | previous
                $table->timestamp('start_time')->nullable();
                $table->timestamp('end_time')->nullable();
                $table->integer('total_battles')->default(0);
                $table->integer('total_wins')->default(0);
                $table->string('max_floor', 20)->default('0-0');
                $table->integer('total_stars')->default(0);
                $table->json('ranks_data')->nullable();
                $table->json('floors_data')->nullable();
                $table->timestamp('synced_at')->nullable();
                $table->timestamps();

                $table->unique(['game_account_id', 'schedule_type'], 'abyss_acc_sched_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('spiral_abyss_records');
        Schema::dropIfExists('spiral_abyss_schedules');
    }
};
