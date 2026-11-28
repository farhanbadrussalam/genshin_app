<?php

namespace App\Console\Commands;

use App\Models\GameAccount;
use App\Services\HoyoLabDirectCheckinService;
use Illuminate\Console\Command;

class HoyoLabAutoCheckinCommand extends Command
{
    protected $signature = 'hoyolab:auto-checkin {--force : Paksa check-in ulang meski sudah tercatat hari ini}';
    protected $description = 'Jalankan Daily Check-In HoYoLAB otomatis untuk semua akun yang mengaktifkan auto_checkin_enabled';

    public function handle(HoyoLabDirectCheckinService $checkinService): int
    {
        $force = (bool) $this->option('force');
        $accounts = GameAccount::withoutGlobalScopes()
            ->where('game', 'genshin_impact')
            ->where('auto_checkin_enabled', true)
            ->get();

        if ($accounts->isEmpty()) {
            $this->info('Tidak ada akun dengan auto_checkin_enabled = true.');
            return self::SUCCESS;
        }

        foreach ($accounts as $account) {
            if (
                !$force &&
                $account->last_checkin_at &&
                in_array($account->last_checkin_status, ['success', 'already_claimed'], true) &&
                $account->last_checkin_at->timezone('Asia/Jakarta')->isSameDay(now('Asia/Jakarta'))
            ) {
                $this->line("[SKIP] {$account->nickname} (UID {$account->uid}) sudah check-in hari ini.");
                continue;
            }

            $res = $checkinService->claimForAccount($account, true);
            $tag = strtoupper($res['status']);
            $this->info("[{$tag}] {$account->nickname} (UID {$account->uid}): {$res['message']}");
        }

        return self::SUCCESS;
    }
}
