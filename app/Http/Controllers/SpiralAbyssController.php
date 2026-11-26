<?php

namespace App\Http\Controllers;

use App\Models\GameAccount;
use App\Models\SpiralAbyssRecord;
use App\Models\SpiralAbyssSchedule;
use App\Services\SpiralAbyssService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SpiralAbyssController extends Controller
{
    public function __construct(
        protected SpiralAbyssService $abyssService
    ) {}

    /**
     * Halaman utama Spiral Abyss (Lineup Musuh Floor 9-12 + Progres Akun HoYoLAB + AI Counter Builder)
     */
    public function index(Request $request): View
    {
        $accounts = GameAccount::where('game', 'genshin_impact')->orderBy('nickname')->get();
        if ($accounts->isEmpty()) {
            $accounts = GameAccount::orderBy('nickname')->get();
        }

        $selectedAccountId = $request->input('account_id', $accounts->first()?->id);
        $activeAccount = $accounts->firstWhere('id', $selectedAccountId) ?? $accounts->first();

        $activeSchedule = $this->abyssService->getActiveSchedule();
        $allSchedules = SpiralAbyssSchedule::orderByDesc('is_active')->orderByDesc('start_date')->get();

        $currentRecord = null;
        $previousRecord = null;
        if ($activeAccount) {
            $currentRecord = SpiralAbyssRecord::where('game_account_id', $activeAccount->id)
                ->where('schedule_type', 'current')
                ->first();
            $previousRecord = SpiralAbyssRecord::where('game_account_id', $activeAccount->id)
                ->where('schedule_type', 'previous')
                ->first();
        }

        return view('spiral_abyss.index', [
            'title'          => 'Spiral Abyss Tracker & Lineup Aktif',
            'accounts'       => $accounts,
            'activeAccount'  => $activeAccount,
            'schedule'       => $activeSchedule,
            'allSchedules'   => $allSchedules,
            'currentRecord'  => $currentRecord,
            'previousRecord' => $previousRecord,
        ]);
    }

    /**
     * Sync progres Spiral Abyss akun dari HoYoLAB Microservice (current & previous)
     */
    public function syncProgress(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'game_account_id' => 'required|exists:game_accounts,id',
            'schedule_type'   => 'nullable|in:current,previous,both',
        ]);

        $account = GameAccount::findOrFail($validated['game_account_id']);
        $type = $validated['schedule_type'] ?? 'current';

        try {
            $synced = [];
            if ($type === 'both' || $type === 'current') {
                $synced['current'] = $this->abyssService->syncUserProgress($account, false);
            }
            if ($type === 'both' || $type === 'previous') {
                $synced['previous'] = $this->abyssService->syncUserProgress($account, true);
            }

            return response()->json([
                'success' => true,
                'message' => "Progres Spiral Abyss untuk {$account->nickname} berhasil disinkronkan dari HoYoLAB!",
                'records' => $synced,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Sync jadwal & lineup dari Project Amber API
     */
    public function syncAmber(): JsonResponse
    {
        try {
            $schedule = $this->abyssService->syncScheduleFromProjectAmber();
            return response()->json([
                'success'  => true,
                'message'  => "Jadwal Spiral Abyss ({$schedule->period_name}) berhasil ditarik dari Project Amber API!",
                'schedule' => $schedule,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Simpan / Perbarui jadwal & Blessing / Lineup Floor 12 secara manual
     */
    public function saveSchedule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'schedule_id'       => 'nullable|exists:spiral_abyss_schedules,id',
            'period_name'       => 'required|string|max:150',
            'version'           => 'nullable|string|max:30',
            'start_date'        => 'nullable|date',
            'end_date'          => 'nullable|date',
            'blessing_name'     => 'nullable|string|max:150',
            'blessing_desc'     => 'nullable|string',
            'f12_leyline'       => 'nullable|string',
            'f12_c1_first'      => 'nullable|string',
            'f12_c1_second'     => 'nullable|string',
            'f12_c2_first'      => 'nullable|string',
            'f12_c2_second'     => 'nullable|string',
            'f12_c3_first'      => 'nullable|string',
            'f12_c3_second'     => 'nullable|string',
        ]);

        $schedule = !empty($validated['schedule_id'])
            ? SpiralAbyssSchedule::findOrFail($validated['schedule_id'])
            : $this->abyssService->getActiveSchedule();

        $floors = $schedule->floors_data ?? [];
        $parseList = function (?string $text): array {
            if (!$text) {
                return [];
            }
            $parts = array_filter(array_map('trim', preg_split('/[,;\n]+/', $text)));
            return array_values(array_map(fn($name) => ['name' => $name, 'count' => 1], $parts));
        };

        $f12Found = false;
        foreach ($floors as &$fl) {
            if ((int) ($fl['floor'] ?? 0) === 12) {
                $f12Found = true;
                if (isset($validated['f12_leyline'])) {
                    $fl['ley_line_disorder'] = $validated['f12_leyline'];
                }
                foreach ($fl['chambers'] as &$ch) {
                    $num = (int) ($ch['chamber'] ?? 0);
                    if ($num === 1) {
                        if (!empty($validated['f12_c1_first'])) $ch['first_half'] = $parseList($validated['f12_c1_first']);
                        if (!empty($validated['f12_c1_second'])) $ch['second_half'] = $parseList($validated['f12_c1_second']);
                    } elseif ($num === 2) {
                        if (!empty($validated['f12_c2_first'])) $ch['first_half'] = $parseList($validated['f12_c2_first']);
                        if (!empty($validated['f12_c2_second'])) $ch['second_half'] = $parseList($validated['f12_c2_second']);
                    } elseif ($num === 3) {
                        if (!empty($validated['f12_c3_first'])) $ch['first_half'] = $parseList($validated['f12_c3_first']);
                        if (!empty($validated['f12_c3_second'])) $ch['second_half'] = $parseList($validated['f12_c3_second']);
                    }
                }
            }
        }
        unset($fl, $ch);

        $schedule->update([
            'period_name'   => $validated['period_name'],
            'version'       => $validated['version'] ?? $schedule->version,
            'start_date'    => $validated['start_date'] ?? $schedule->start_date,
            'end_date'      => $validated['end_date'] ?? $schedule->end_date,
            'blessing_name' => $validated['blessing_name'] ?? $schedule->blessing_name,
            'blessing_desc' => $validated['blessing_desc'] ?? $schedule->blessing_desc,
            'floors_data'   => $floors,
            'source'        => 'manual',
        ]);

        return redirect()->route('spiral-abyss.index')
            ->with('success', "Jadwal & Lineup {$schedule->period_name} berhasil diperbarui!");
    }

    /**
     * Racik 2 Tim Counter Spiral Abyss (Babak 1 & Babak 2) dengan Gemini AI
     */
    public function recommendTeams(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'game_account_id' => 'required|exists:game_accounts,id',
            'floor'           => 'nullable|integer|in:9,10,11,12',
            'custom_note'     => 'nullable|string|max:300',
        ]);

        $account = GameAccount::findOrFail($validated['game_account_id']);
        $schedule = $this->abyssService->getActiveSchedule();
        $floor = (int) ($validated['floor'] ?? 12);

        try {
            $result = $this->abyssService->recommendAbyssTeamsWithAi(
                $account,
                $schedule,
                $floor,
                $validated['custom_note'] ?? null
            );

            return response()->json($result);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Download laporan Markdown Spiral Abyss (.md)
     */
    public function exportMarkdown(Request $request): Response
    {
        $accountId = $request->input('account_id');
        $account = $accountId ? GameAccount::find($accountId) : null;
        $schedule = $this->abyssService->getActiveSchedule();

        $md = $this->abyssService->exportMarkdown($account, $schedule);
        $slug = $account ? Str::slug($account->nickname ?: 'account') : 'global';
        $fileName = "Spiral_Abyss_{$slug}_" . now()->format('Ymd_His') . ".md";

        return response($md, 200, [
            'Content-Type'        => 'text/markdown; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Cache-Control'       => 'no-cache, private',
        ]);
    }
}
