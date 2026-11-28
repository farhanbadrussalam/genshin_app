<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// ─── Vercel Cron Job: HoYoLAB Auto Check-In Harian ────────────────────────────
Route::get('/cron/auto-checkin', [\App\Http\Controllers\CronController::class, 'autoCheckin'])
    ->name('api.cron.auto-checkin');
