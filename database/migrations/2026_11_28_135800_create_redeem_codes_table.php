<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('redeem_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('rewards', 255)->nullable();
            $table->string('source', 80)->default('Manual');
            $table->boolean('is_active')->default(true)->index();
            $table->date('expires_at')->nullable();
            $table->json('claimed_account_ids')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('redeem_codes');
    }
};
