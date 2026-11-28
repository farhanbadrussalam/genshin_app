<?php

namespace App\Services;

use App\Models\DailyCheckinLog;
use App\Models\GameAccount;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HoyoLabDirectCheckinService
{
    protected const ACT_ID = 'e202102251931481';
    protected const SIGN_URL = 'https://sg-hk4e-api.hoyolab.com/event/sol/sign';
    protected const INFO_URL = 'https://sg-hk4e-api.hoyolab.com/event/sol/info';
    protected const HOME_URL = 'https://sg-hk4e-api.hoyolab.com/event/sol/home';

    /**
     * Klaim Daily Check-In HoYoLAB langsung dari PHP (100% kompatibel Vercel Serverless)
     */
    public function claimForAccount(GameAccount $account, bool $isAuto = true): array
    {
        if (!$account->hasHoyoLabCookies()) {
            return [
                'success'         => false,
                'status'          => 'failed',
                'already_claimed' => false,
                'message'         => 'Akun belum memiliki cookie HoYoLAB (ltuid_v2 & ltoken_v2).',
                'reward'          => null,
            ];
        }

        $cookieHeader = sprintf(
            'ltuid_v2=%s; ltoken_v2=%s',
            trim((string) $account->ltuid_v2),
            trim((string) $account->ltoken_v2)
        );

        $headers = [
            'Cookie'          => $cookieHeader,
            'Accept'          => 'application/json, text/plain, */*',
            'Content-Type'    => 'application/json;charset=UTF-8',
            'Origin'          => 'https://act.hoyolab.com',
            'Referer'         => 'https://act.hoyolab.com/',
            'x-rpc-signgame'  => 'hk4e',
            'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
        ];

        try {
            $resp = Http::withHeaders($headers)
                ->timeout(15)
                ->post(self::SIGN_URL . '?lang=id-id', [
                    'act_id' => self::ACT_ID,
                ]);

            $json = $resp->json();
            $retcode = (int) ($json['retcode'] ?? -9999);
            $apiMsg = (string) ($json['message'] ?? 'Tidak ada respon dari HoYoLAB.');

            if ($retcode === 0) {
                $reward = $this->fetchTodayReward($headers);
                $msg = 'Daily Check-In HoYoLAB berhasil diklaim!' . ($reward ? " Hadiah: {$reward['name']} x{$reward['amount']}" : '');
                $this->recordLog($account, 'success', $msg, $reward, $isAuto);

                return [
                    'success'         => true,
                    'status'          => 'success',
                    'already_claimed' => false,
                    'message'         => $msg,
                    'reward'          => $reward,
                ];
            }

            if ($retcode === -5003) {
                $reward = $this->fetchTodayReward($headers);
                $msg = 'Daily Check-In hari ini sudah diklaim sebelumnya.';
                $this->recordLog($account, 'already_claimed', $msg, $reward, $isAuto);

                return [
                    'success'         => true,
                    'status'          => 'already_claimed',
                    'already_claimed' => true,
                    'message'         => $msg,
                    'reward'          => $reward,
                ];
            }

            // Captcha / Risk check / Cookie expired
            $friendlyErr = match ($retcode) {
                -100    => 'Cookie HoYoLAB sudah kedaluwarsa atau tidak valid. Silakan perbarui cookie di menu Akun Game.',
                default => "HoYoLAB menolak check-in (code {$retcode}): {$apiMsg}",
            };

            $this->recordLog($account, 'failed', $friendlyErr, null, $isAuto);

            return [
                'success'         => false,
                'status'          => 'failed',
                'already_claimed' => false,
                'message'         => $friendlyErr,
                'reward'          => null,
            ];
        } catch (\Throwable $e) {
            Log::error("[HoyoLabDirectCheckinService] Error untuk akun #{$account->id}: {$e->getMessage()}");
            $errMsg = 'Gagal menghubungi server HoYoLAB: ' . $e->getMessage();
            $this->recordLog($account, 'failed', $errMsg, null, $isAuto);

            return [
                'success'         => false,
                'status'          => 'failed',
                'already_claimed' => false,
                'message'         => $errMsg,
                'reward'          => null,
            ];
        }
    }

    /**
     * Ambil info hadiah check-in hari ini (opsional, best-effort)
     */
    protected function fetchTodayReward(array $headers): ?array
    {
        try {
            $infoResp = Http::withHeaders($headers)->timeout(8)->get(self::INFO_URL, [
                'lang'   => 'id-id',
                'act_id' => self::ACT_ID,
            ]);
            $totalSignDay = (int) ($infoResp->json('data.total_sign_day') ?? 0);
            if ($totalSignDay <= 0) return null;

            $homeResp = Http::withHeaders($headers)->timeout(8)->get(self::HOME_URL, [
                'lang'   => 'id-id',
                'act_id' => self::ACT_ID,
            ]);
            $awards = $homeResp->json('data.awards') ?? [];
            $todayAward = $awards[$totalSignDay - 1] ?? null;

            if (!$todayAward) return null;

            return [
                'name'   => $todayAward['name'] ?? 'Daily Reward',
                'amount' => (int) ($todayAward['cnt'] ?? 1),
                'icon'   => $todayAward['icon'] ?? null,
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    protected function recordLog(GameAccount $account, string $status, string $message, ?array $reward, bool $isAuto): void
    {
        DailyCheckinLog::create([
            'game_account_id' => $account->id,
            'status'          => $status,
            'reward_name'     => $reward['name'] ?? null,
            'reward_amount'   => $reward['amount'] ?? null,
            'reward_icon'     => $reward['icon'] ?? null,
            'message'         => $message,
            'is_auto'         => $isAuto,
            'checked_at'      => now(),
        ]);

        $account->update([
            'last_checkin_at'      => now(),
            'last_checkin_status'  => $status,
            'last_checkin_message' => $message,
        ]);
    }
}
