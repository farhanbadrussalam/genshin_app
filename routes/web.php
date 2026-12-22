<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\taskController;
use App\Http\Controllers\materialController;
use App\Http\Controllers\familyController;
use App\Http\Controllers\HoyoLabController;
use App\Http\Controllers\GameAccountController;
use App\Http\Controllers\CharacterController;
use App\Http\Controllers\InventoryCharacterController;
use App\Http\Controllers\ArtifactScoringController;
use App\Http\Controllers\GoodFormatController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// ─── Public: Game Portal & Hub ────────────────────────────────────────────────
Route::get('/', function () {
    return view('welcome', ['title' => 'Game Hub & Portal']);
})->name('welcome');

Route::get('select-game/{game}', function (\Illuminate\Http\Request $request, $game) {
    if ($game === 'genshin_impact' || $game === 'genshin') {
        session(['active_game' => 'genshin_impact']);
        return redirect()->route('inventory.dashboard');
    }
    session(['active_game' => $game]);
    return redirect()->route('welcome')->with('info', 'Game ini sedang dalam tahap perancangan.');
})->name('select-game');

Route::get('reset-game', function () {
    session()->forget('active_game');
    return redirect()->route('welcome');
})->name('reset-game');

// ─── Authentication: Guest Routes (Login & Register) ──────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.post');
    Route::get('register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('register', [AuthController::class, 'register'])->name('register.post');
});

// Logout (Authenticated Only)
Route::post('logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// ─── Master Database (Katalog Publik) ─────────────────────────────────────────
Route::post('family/sync-all', [familyController::class, 'syncAll'])->name('family.sync-all');
Route::resource('family', familyController::class);
Route::post('material/sync-all', [materialController::class, 'syncAll'])->name('material.sync-all');
Route::resource('material', materialController::class);
Route::post('character/sync-all', [CharacterController::class, 'syncAll'])->name('character.sync-all');
Route::post('character/sync-details-batch', [CharacterController::class, 'syncDetailsBatch'])->name('character.sync-details-batch');
Route::get('character/{character}/details', [CharacterController::class, 'details'])->name('character.details');
Route::resource('character', CharacterController::class);
Route::get('api/characters', [CharacterController::class, 'apiList'])->name('character.api');
Route::post('weapon/sync-all', [\App\Http\Controllers\WeaponController::class, 'syncAll'])->name('weapon.sync-all');
Route::post('weapon/sync-details-batch', [\App\Http\Controllers\WeaponController::class, 'syncDetailsBatch'])->name('weapon.sync-details-batch');
Route::resource('weapon', \App\Http\Controllers\WeaponController::class);
Route::get('api/weapons', [\App\Http\Controllers\WeaponController::class, 'apiList'])->name('weapon.api');
Route::post('artifact/sync-all', [\App\Http\Controllers\ArtifactSetController::class, 'syncAll'])->name('artifact.sync-all');
Route::resource('artifact', \App\Http\Controllers\ArtifactSetController::class);
Route::get('api/artifacts', [\App\Http\Controllers\ArtifactSetController::class, 'apiList'])->name('artifact.api');
Route::post('enemy/sync-all', [\App\Http\Controllers\EnemyController::class, 'syncAll'])->name('enemy.sync-all');
Route::resource('enemy', \App\Http\Controllers\EnemyController::class);
Route::get('api/enemies', [\App\Http\Controllers\EnemyController::class, 'apiList'])->name('enemy.api');

// ─── Authenticated Routes (Data Kepemilikan User) ──────────────────────────────
Route::middleware('auth')->group(function () {

    // ─── Game Accounts ────────────────────────────────────────────────────────
    Route::resource('game-accounts', GameAccountController::class)
        ->only(['index', 'store', 'update', 'destroy']);

    // ─── Inventory: Overview, Characters, Weapons, Artifacts & Materials ─────
    Route::prefix('inventory')->name('inventory.')->group(function () {
        Route::get('dashboard', [\App\Http\Controllers\InventoryDashboardController::class, 'index'])->name('dashboard');
        Route::get('compare', [\App\Http\Controllers\AccountCompareController::class, 'index'])->name('compare');
        Route::post('sync-all', [\App\Http\Controllers\InventoryDashboardController::class, 'syncAll'])->name('sync-all');

        // GOOD & Gemini Format
        Route::prefix('good')->name('good.')->group(function () {
            Route::get('/', [GoodFormatController::class, 'index'])->name('index');
            Route::post('export', [GoodFormatController::class, 'export'])->name('export');
            Route::post('export-json', [GoodFormatController::class, 'exportJson'])->name('export-json');
            Route::post('import', [GoodFormatController::class, 'import'])->name('import');
            Route::post('gemini-export-json', [GoodFormatController::class, 'exportGeminiJson'])->name('gemini-export-json');
            Route::post('gemini-export-markdown', [GoodFormatController::class, 'exportGeminiMarkdown'])->name('gemini-export-markdown');
            Route::post('gemini-preview', [GoodFormatController::class, 'previewGemini'])->name('gemini-preview');
        });

        // Characters
        Route::get('characters', [InventoryCharacterController::class, 'index'])->name('characters.index');
        Route::post('characters', [InventoryCharacterController::class, 'store'])->name('characters.store');
        Route::post('characters/sync-hoyolab', [InventoryCharacterController::class, 'syncFromHoyoLab'])->name('characters.sync-hoyolab');
        Route::post('characters/sync-enka', [InventoryCharacterController::class, 'syncFromEnka'])->name('characters.sync-enka');
        Route::put('characters/{inventoryCharacter}', [InventoryCharacterController::class, 'update'])->name('characters.update');
        Route::delete('characters/{inventoryCharacter}', [InventoryCharacterController::class, 'destroy'])->name('characters.destroy');

        // Weapons
        Route::get('weapons', [\App\Http\Controllers\InventoryWeaponController::class, 'index'])->name('weapons.index');
        Route::post('weapons', [\App\Http\Controllers\InventoryWeaponController::class, 'store'])->name('weapons.store');
        Route::post('weapons/sync-hoyolab', [\App\Http\Controllers\InventoryWeaponController::class, 'syncFromHoyoLab'])->name('weapons.sync-hoyolab');
        Route::post('weapons/sync-enka', [\App\Http\Controllers\InventoryWeaponController::class, 'syncFromEnka'])->name('weapons.sync-enka');
        Route::put('weapons/{inventoryWeapon}', [\App\Http\Controllers\InventoryWeaponController::class, 'update'])->name('weapons.update');
        Route::delete('weapons/{inventoryWeapon}', [\App\Http\Controllers\InventoryWeaponController::class, 'destroy'])->name('weapons.destroy');

        // Artifacts
        Route::get('artifacts', [\App\Http\Controllers\InventoryArtifactController::class, 'index'])->name('artifacts.index');
        Route::post('artifacts', [\App\Http\Controllers\InventoryArtifactController::class, 'store'])->name('artifacts.store');
        Route::post('artifacts/sync-hoyolab', [\App\Http\Controllers\InventoryArtifactController::class, 'syncFromHoyoLab'])->name('artifacts.sync-hoyolab');
        Route::post('artifacts/sync-enka', [\App\Http\Controllers\InventoryArtifactController::class, 'syncFromEnka'])->name('artifacts.sync-enka');
        Route::put('artifacts/{inventoryArtifact}', [\App\Http\Controllers\InventoryArtifactController::class, 'update'])->name('artifacts.update');
        Route::delete('artifacts/{inventoryArtifact}', [\App\Http\Controllers\InventoryArtifactController::class, 'destroy'])->name('artifacts.destroy');

        // Materials
        Route::get('materials', [\App\Http\Controllers\InventoryMaterialController::class, 'index'])->name('materials.index');
        Route::post('materials/update-amount', [\App\Http\Controllers\InventoryMaterialController::class, 'updateAmount'])->name('materials.updateAmount');
        Route::post('materials/quick-adjust', [\App\Http\Controllers\InventoryMaterialController::class, 'quickAdjust'])->name('materials.quickAdjust');
    });

    // ─── Task Tracker & Kalkulator ───────────────────────────────────────────
    Route::get('task/character-talent-materials/{characterId}', [taskController::class, 'getCharacterTalentMaterials'])->name('task.talent-materials');
    Route::get('task/talent-presets/{characterId}', [taskController::class, 'getTalentPresets'])->name('task.talent-presets');
    Route::get('task/toggle-status/{id}', [taskController::class, 'toggleStatus'])->name('task.toggle-status');
    Route::post('task/toggle-subtask/{id}', [taskController::class, 'toggleSubTask'])->name('task.toggle-subtask');
    Route::resource('task', taskController::class);
    Route::post('craftingBuild', [taskController::class, 'craftingBuild'])->name('craftingBuild');
    Route::post('editMaterial', [taskController::class, 'editMaterial'])->name('editMaterial');
    Route::get('taskComplete/{id}', [taskController::class, 'upgradeTaskComplete']);

    // ─── Artifact Scoring ─────────────────────────────────────────────────────
    Route::prefix('artifact-scoring')->name('artifact-scoring.')->group(function () {
        Route::get('/', [ArtifactScoringController::class, 'index'])->name('index');
        Route::post('/score-one/{artifact}', [ArtifactScoringController::class, 'scoreOne'])->name('score-one');
        Route::post('/score-all', [ArtifactScoringController::class, 'scoreAll'])->name('score-all');
        Route::post('/update-substats/{artifact}', [ArtifactScoringController::class, 'updateSubStats'])->name('update-substats');
        Route::post('/generate-mock-substats', [ArtifactScoringController::class, 'generateMockSubStats'])->name('generate-mock-substats');
        Route::post('/sync-enka', [ArtifactScoringController::class, 'syncEnka'])->name('sync-enka');
        Route::get('/rules', [ArtifactScoringController::class, 'rulesIndex'])->name('rules');
        Route::get('/rules/{character}', [ArtifactScoringController::class, 'showRule'])->name('rule');
        Route::post('/rules/{character}', [ArtifactScoringController::class, 'saveRule'])->name('rule.save');
        Route::get('/preset', [ArtifactScoringController::class, 'loadPreset'])->name('preset');
    });

    // ─── Calculator ───────────────────────────────────────────────────────────
    Route::prefix('calculator')->name('calculator.')->group(function () {
        Route::get('/', [\App\Http\Controllers\CalculatorController::class, 'index'])->name('index');
        Route::post('/calculate', [\App\Http\Controllers\CalculatorController::class, 'calculate'])->name('calculate');
        Route::post('/create-task', [\App\Http\Controllers\CalculatorController::class, 'createTask'])->name('createTask');
    });

    // ─── HoYoLAB Microservice ─────────────────────────────────────────────────
    Route::prefix('hoyolab')->name('hoyolab.')->group(function () {
        Route::post('import-characters', [HoyoLabController::class, 'importCharactersAsTasks'])->name('import-characters');
        Route::get('ping', [HoyoLabController::class, 'pingMicroservice'])->name('ping');
    });

    // ─── Party Analyzer & Builder ──────────────────────────────────────────────
    Route::prefix('party')->name('party.')->group(function () {
        Route::get('/', [\App\Http\Controllers\PartyAnalyzerController::class, 'index'])->name('index');
        Route::post('/save', [\App\Http\Controllers\PartyAnalyzerController::class, 'saveParty'])->name('save');
        Route::put('/update/{savedParty}', [\App\Http\Controllers\PartyAnalyzerController::class, 'updateParty'])->name('update');
        Route::post('/update/{savedParty}', [\App\Http\Controllers\PartyAnalyzerController::class, 'updateParty'])->name('update.post');
        Route::delete('/saved/{savedParty}', [\App\Http\Controllers\PartyAnalyzerController::class, 'deleteParty'])->name('delete-saved');
        Route::get('/characters-ajax', [\App\Http\Controllers\PartyAnalyzerController::class, 'charactersAjax'])->name('characters-ajax');
        Route::get('/list-ajax', [\App\Http\Controllers\PartyAnalyzerController::class, 'listAjax'])->name('list-ajax');
        Route::post('/recommend-teams', [\App\Http\Controllers\PartyAnalyzerController::class, 'recommendTeams'])->name('recommend-teams');
        Route::get('/export-all-md', [\App\Http\Controllers\PartyAnalyzerController::class, 'exportAllPartyMd'])->name('export-all-md');
        Route::get('/export-all-json', [\App\Http\Controllers\PartyAnalyzerController::class, 'exportAllPartyJson'])->name('export-all-json');
        Route::post('/analyze-optimization', [\App\Http\Controllers\PartyAnalyzerController::class, 'analyzeOptimization'])->name('analyze-optimization');
        Route::post('/compare-two-teams', [\App\Http\Controllers\PartyAnalyzerController::class, 'compareTwoTeams'])->name('compare-two-teams');

        // Benchmarks & AI Export
        Route::post('/scan-benchmark', [\App\Http\Controllers\PartyAnalyzerController::class, 'scanBenchmarkAjax'])->name('scan-benchmark');
        Route::post('/benchmarks', [\App\Http\Controllers\PartyAnalyzerController::class, 'storeBenchmark'])->name('benchmarks.store');
        Route::post('/benchmarks/compare', [\App\Http\Controllers\PartyAnalyzerController::class, 'compareBenchmarks'])->name('benchmarks.compare');
        Route::get('/benchmarks/{partyBenchmark}', [\App\Http\Controllers\PartyAnalyzerController::class, 'showBenchmark'])->name('benchmarks.show');
        Route::delete('/benchmarks/{partyBenchmark}', [\App\Http\Controllers\PartyAnalyzerController::class, 'deleteBenchmark'])->name('benchmarks.delete');
        Route::get('/benchmarks/{partyBenchmark}/export-prompt', [\App\Http\Controllers\PartyAnalyzerController::class, 'exportGeminiPrompt'])->name('benchmarks.export-prompt');
        Route::post('/benchmarks/{partyBenchmark}/chat', [\App\Http\Controllers\PartyAnalyzerController::class, 'chatBenchmark'])->name('benchmarks.chat');
        Route::get('/benchmarks/{partyBenchmark}/download-md', [\App\Http\Controllers\PartyAnalyzerController::class, 'downloadBenchmarkMarkdown'])->name('benchmarks.download-md');
        Route::get('/benchmarks/{partyBenchmark}/download-json', [\App\Http\Controllers\PartyAnalyzerController::class, 'downloadBenchmarkJson'])->name('benchmarks.download-json');
    });

    // ─── Wish Tracker & Primogem Savings Calculator ───────────────────────────
    Route::prefix('wish-tracker')->name('wish-tracker.')->group(function () {
        Route::get('/', [\App\Http\Controllers\WishTrackerController::class, 'index'])->name('index');
        Route::post('/wish', [\App\Http\Controllers\WishTrackerController::class, 'storeWish'])->name('store-wish');
        Route::post('/import', [\App\Http\Controllers\WishTrackerController::class, 'importWishes'])->name('import');
        Route::post('/sync-url/fetch', [\App\Http\Controllers\WishTrackerController::class, 'fetchWishUrlBatch'])->name('sync-url.fetch');
        Route::post('/sync-url/save', [\App\Http\Controllers\WishTrackerController::class, 'saveWishUrlBatch'])->name('sync-url.save');
        Route::delete('/wish/{wishRecord}', [\App\Http\Controllers\WishTrackerController::class, 'destroyWish'])->name('destroy-wish');
        Route::post('/plan', [\App\Http\Controllers\WishTrackerController::class, 'savePlan'])->name('save-plan');
        Route::delete('/plan/{plan}', [\App\Http\Controllers\WishTrackerController::class, 'destroyPlan'])->name('destroy-plan');
    });

    // ─── Artifact Strongbox & Trash Advisor ───────────────────────────────────
    Route::prefix('artifact-advisor')->name('artifact-advisor.')->group(function () {
        Route::get('/', [\App\Http\Controllers\ArtifactAdvisorController::class, 'index'])->name('index');
    });

    // ─── Redeem Code Tracker & Vercel Auto Check-In Status ────────────────────
    Route::prefix('redeem-codes')->name('redeem-codes.')->group(function () {
        Route::get('/', [\App\Http\Controllers\RedeemCodeController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\RedeemCodeController::class, 'store'])->name('store');
        Route::post('/sync', [\App\Http\Controllers\RedeemCodeController::class, 'syncOnline'])->name('sync');
        Route::post('/bulk-claim', [\App\Http\Controllers\RedeemCodeController::class, 'bulkClaim'])->name('bulk-claim');
        Route::post('/{redeemCode}/toggle-claimed', [\App\Http\Controllers\RedeemCodeController::class, 'toggleClaimed'])->name('toggle-claimed');
        Route::post('/{redeemCode}/toggle-active', [\App\Http\Controllers\RedeemCodeController::class, 'toggleActive'])->name('toggle-active');
        Route::delete('/{redeemCode}', [\App\Http\Controllers\RedeemCodeController::class, 'destroy'])->name('destroy');
    });

    // ─── Spiral Abyss Tracker & Active Lineup ─────────────────────────────────
    Route::prefix('spiral-abyss')->name('spiral-abyss.')->group(function () {
        Route::get('/', [\App\Http\Controllers\SpiralAbyssController::class, 'index'])->name('index');
        Route::post('/sync-progress', [\App\Http\Controllers\SpiralAbyssController::class, 'syncProgress'])->name('sync-progress');
        Route::post('/sync-amber', [\App\Http\Controllers\SpiralAbyssController::class, 'syncAmber'])->name('sync-amber');
        Route::post('/save-schedule', [\App\Http\Controllers\SpiralAbyssController::class, 'saveSchedule'])->name('save-schedule');
        Route::post('/recommend-teams', [\App\Http\Controllers\SpiralAbyssController::class, 'recommendTeams'])->name('recommend-teams');
        Route::get('/export-md', [\App\Http\Controllers\SpiralAbyssController::class, 'exportMarkdown'])->name('export-md');
    });

    // ─── Daily Resin & Auto Check-in ──────────────────────────────────────────
    Route::prefix('daily-resin')->name('daily-resin.')->group(function () {
        Route::get('/', [\App\Http\Controllers\DailyResinController::class, 'index'])->name('index');
        Route::get('/data/{gameAccount}', [\App\Http\Controllers\DailyResinController::class, 'ajaxData'])->name('data');
        Route::post('/checkin/{gameAccount}', [\App\Http\Controllers\DailyResinController::class, 'claimCheckin'])->name('checkin');
        Route::post('/settings/{gameAccount}', [\App\Http\Controllers\DailyResinController::class, 'updateSettings'])->name('settings');
        Route::post('/alerts/{gameAccount}/mark-read', [\App\Http\Controllers\DailyResinController::class, 'markAlertsAsRead'])->name('alerts.mark-read');
        Route::post('/alerts/{gameAccount}/test', [\App\Http\Controllers\DailyResinController::class, 'testResinAlert'])->name('alerts.test');
    });

    // ─── Planners ─────────────────────────────────────────────────────────────
    Route::get('farming-planner', [\App\Http\Controllers\FarmingPlannerController::class, 'index'])
        ->name('farming-planner.index');
    Route::get('build-planner', [\App\Http\Controllers\BuildPlannerController::class, 'index'])
        ->name('build-planner.index');

    // ─── Peta Interaktif Eksplorasi (HoYoLAB Public API + Leaflet.js) ────────
    Route::prefix('interactive-map')->name('interactive-map.')->group(function () {
        Route::get('/', [\App\Http\Controllers\InteractiveMapController::class, 'index'])->name('index');
        Route::get('/markers', [\App\Http\Controllers\InteractiveMapController::class, 'markers'])->name('markers');
        Route::get('/access-guide', [\App\Http\Controllers\InteractiveMapController::class, 'accessGuide'])->name('access-guide');
        Route::get('/point/{mapMarker}/detail', [\App\Http\Controllers\InteractiveMapController::class, 'pointDetail'])->name('point-detail');
        Route::post('/toggle-found', [\App\Http\Controllers\InteractiveMapController::class, 'toggleFound'])->name('toggle-found');
        Route::post('/save-note', [\App\Http\Controllers\InteractiveMapController::class, 'saveNote'])->name('save-note');
        Route::post('/bulk-found', [\App\Http\Controllers\InteractiveMapController::class, 'bulkFound'])->name('bulk-found');
        Route::post('/bulk-points', [\App\Http\Controllers\InteractiveMapController::class, 'bulkPoints'])->name('bulk-points');
        Route::post('/preferences', [\App\Http\Controllers\InteractiveMapController::class, 'savePreferences'])->name('save-preferences');
        Route::get('/export-progress', [\App\Http\Controllers\InteractiveMapController::class, 'exportProgress'])->name('export-progress');
        Route::post('/import-progress', [\App\Http\Controllers\InteractiveMapController::class, 'importProgress'])->name('import-progress');
        Route::post('/sync', [\App\Http\Controllers\InteractiveMapController::class, 'sync'])->name('sync');
    });

    // ─── AI Model & Quota Settings ───────────────────────────────────────────
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/ai', [\App\Http\Controllers\AiSettingController::class, 'index'])->name('ai');
        Route::post('/ai', [\App\Http\Controllers\AiSettingController::class, 'update'])->name('ai.update');
        Route::get('/ai/quota-ajax', [\App\Http\Controllers\AiSettingController::class, 'quotaAjax'])->name('ai.quota-ajax');
        Route::post('/ai/test-connection', [\App\Http\Controllers\AiSettingController::class, 'testConnection'])->name('ai.test-connection');
    });

});