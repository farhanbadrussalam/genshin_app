<?php

namespace App\Http\Controllers;

use App\Models\GameAccount;
use App\Services\HoyoLabDirectCheckinService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CronController extends Controller
{
    /**
     * Endpoint Vercel Cron Jobs: GET /api/cron/auto-checkin
     * Dipicu otomatis setiap hari oleh Vercel Cron (Header: Authorization: Bearer <CRON_SECRET>)
     * atau layanan cron eksternal (?secret=<CRON_SECRET>).
     */
    public function autoCheckin(Request $request, HoyoLabDirectCheckinService $checkinService): JsonResponse
    {
        $configuredSecret = (string) env('CRON_SECRET', '');
        $providedSecret = $request->bearerToken() ?: (string) $request->query('secret', '');

        // Wajib cocok dengan CRON_SECRET di production (Vercel)
        if ($configuredSecret !== '') {
            if (!hash_equals($configuredSecret, $providedSecret)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized: CRON_SECRET tidak valid.',
                ], 401);
            }
        } elseif (!app()->environment('local')) {
            return response()->json([
                'success' => false,
                'message' => 'CRON_SECRET belum dikonfigurasi pada Environment Variables.',
            ], 500);
        }

        $force = $request->boolean('force', false);

        // Ambil semua akun dari seluruh user (bypass global user_ownership scope karena ini cron server)
        $accounts = GameAccount::withoutGlobalScopes()
            ->where('game', 'genshin_impact')
            ->where('auto_checkin_enabled', true)
            ->get();

        $summary = [
            'success'         => true,
            'executed_at'     => now()->toIso8601String(),
            'total_enabled'   => $accounts->count(),
            'claimed_now'     => 0,
            'already_claimed' => 0,
            'skipped_today'   => 0,
            'failed'          => 0,
            'details'         => [],
        ];

        foreach ($accounts as $account) {
            if (!$account->hasHoyoLabCookies()) {
                $summary['failed']++;
                $summary['details'][] = [
                    'account' => $account->nickname,
                    'uid'     => $account->uid,
                    'status'  => 'failed',
                    'message' => 'Cookie HoYoLAB belum diisi.',
                ];
                continue;
            }

            // Lewati jika sudah sukses/already_claimed pada tanggal yang sama (Asia/Jakarta)
            if (
                !$force &&
                $account->last_checkin_at &&
                in_array($account->last_checkin_status, ['success', 'already_claimed'], true) &&
                $account->last_checkin_at->timezone('Asia/Jakarta')->isSameDay(now('Asia/Jakarta'))
            ) {
                $summary['skipped_today']++;
                $summary['details'][] = [
                    'account' => $account->nickname,
                    'uid'     => $account->uid,
                    'status'  => 'skipped_today',
                    'message' => 'Sudah check-in hari ini.',
                ];
                continue;
            }

            $res = $checkinService->claimForAccount($account, true);

            if ($res['status'] === 'success') {
                $summary['claimed_now']++;
            } elseif ($res['status'] === 'already_claimed') {
                $summary['already_claimed']++;
            } else {
                $summary['failed']++;
            }

            $summary['details'][] = [
                'account' => $account->nickname,
                'uid'     => $account->uid,
                'status'  => $res['status'],
                'message' => $res['message'],
                'reward'  => $res['reward'],
            ];
        }

        return response()->json($summary);
    }
}
