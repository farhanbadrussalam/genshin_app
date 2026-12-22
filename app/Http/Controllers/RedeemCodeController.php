<?php

namespace App\Http\Controllers;

use App\Models\GameAccount;
use App\Models\RedeemCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class RedeemCodeController extends Controller
{
    public function index(Request $request): View
    {
        $accounts = GameAccount::orderBy('nickname')->get();
        $selectedAccountId = $request->input('account_id', session('active_game_account_id', $accounts->first()?->id));
        $activeAccount = $accounts->firstWhere('id', $selectedAccountId) ?? $accounts->first();

        if ($activeAccount) {
            session(['active_game_account_id' => $activeAccount->id]);
        }

        // Pastikan kode permanen GENSHINGIFT selalu tersedia jika tabel masih kosong
        if (RedeemCode::count() === 0) {
            RedeemCode::create([
                'code'      => 'GENSHINGIFT',
                'rewards'   => '50 Primogems, 3 Hero\'s Wit',
                'source'    => 'Kode Permanen',
                'is_active' => true,
                'notes'     => 'Kode permanen untuk akun baru / yang belum pernah klaim.',
            ]);
        }

        $filter = $request->input('filter', 'active');
        $query = RedeemCode::query()->orderByDesc('is_active')->orderByDesc('created_at');
        if ($filter === 'active') {
            $query->where('is_active', true);
        } elseif ($filter === 'expired') {
            $query->where('is_active', false);
        }

        $codes = $query->get();

        $activeCount = RedeemCode::where('is_active', true)->count();
        $expiredCount = RedeemCode::where('is_active', false)->count();
        $unclaimedCount = $activeAccount
            ? RedeemCode::where('is_active', true)->get()->filter(fn($c) => !$c->isClaimedBy($activeAccount->id))->count()
            : 0;

        $autoCheckinAccounts = $accounts->where('auto_checkin_enabled', true);

        return view('redeem.index', [
            'title'               => 'Redeem Code Tracker & Auto Check-In',
            'accounts'            => $accounts,
            'activeAccount'       => $activeAccount,
            'codes'               => $codes,
            'filter'              => $filter,
            'activeCount'         => $activeCount,
            'expiredCount'        => $expiredCount,
            'unclaimedCount'      => $unclaimedCount,
            'autoCheckinAccounts' => $autoCheckinAccounts,
            'cronConfigured'      => !empty(env('CRON_SECRET')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code'       => 'required|string|max:60',
            'rewards'    => 'nullable|string|max:255',
            'source'     => 'nullable|string|max:80',
            'expires_at' => 'nullable|date',
            'notes'      => 'nullable|string|max:255',
        ]);

        $normalized = strtoupper(preg_replace('/\s+/', '', $validated['code']));

        RedeemCode::updateOrCreate(
            ['code' => $normalized],
            [
                'rewards'    => $validated['rewards'] ?: 'Primogems / Material',
                'source'     => $validated['source'] ?: 'Manual',
                'is_active'  => true,
                'expires_at' => $validated['expires_at'] ?? null,
                'notes'      => $validated['notes'] ?? null,
            ]
        );

        return back()->with('success', "Redeem code {$normalized} berhasil disimpan!");
    }

    public function toggleClaimed(Request $request, RedeemCode $redeemCode): RedirectResponse
    {
        $accountId = (int) $request->input('game_account_id', session('active_game_account_id'));
        if (!$accountId) {
            return back()->with('error', 'Pilih akun game terlebih dahulu.');
        }

        $ids = array_map('intval', (array) ($redeemCode->claimed_account_ids ?? []));
        if (in_array($accountId, $ids, true)) {
            $ids = array_values(array_diff($ids, [$accountId]));
            $msg = "Status klaim kode {$redeemCode->code} dibatalkan.";
        } else {
            $ids[] = $accountId;
            $ids = array_values(array_unique($ids));
            $msg = "Kode {$redeemCode->code} ditandai sudah diklaim!";
        }

        $redeemCode->update(['claimed_account_ids' => $ids]);

        return back()->with('success', $msg);
    }

    public function bulkClaim(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'game_account_id' => 'nullable|integer',
            'code_ids'        => 'required|array|min:1',
            'code_ids.*'      => 'integer|exists:redeem_codes,id',
            'action'          => 'nullable|in:claim,unclaim',
        ]);

        $accountId = (int) ($validated['game_account_id'] ?? session('active_game_account_id'));
        $account = $accountId ? GameAccount::find($accountId) : null;
        if (!$account) {
            return back()->with('error', 'Pilih akun game terlebih dahulu.');
        }

        $action = $validated['action'] ?? 'claim';
        $codes = RedeemCode::whereIn('id', $validated['code_ids'])->get();
        $updated = 0;

        foreach ($codes as $redeemCode) {
            $ids = array_map('intval', (array) ($redeemCode->claimed_account_ids ?? []));
            $alreadyClaimed = in_array($account->id, $ids, true);

            if ($action === 'claim' && !$alreadyClaimed) {
                $ids[] = $account->id;
                $redeemCode->update(['claimed_account_ids' => array_values(array_unique($ids))]);
                $updated++;
            } elseif ($action === 'unclaim' && $alreadyClaimed) {
                $ids = array_values(array_diff($ids, [$account->id]));
                $redeemCode->update(['claimed_account_ids' => $ids]);
                $updated++;
            }
        }

        if ($action === 'unclaim') {
            $msg = $updated > 0
                ? "Status klaim {$updated} kode redeem berhasil dibatalkan untuk {$account->nickname}."
                : "Tidak ada kode terpilih yang berstatus sudah diklaim untuk {$account->nickname}.";
        } else {
            $msg = $updated > 0
                ? "{$updated} kode redeem berhasil ditandai sudah diklaim untuk {$account->nickname}!"
                : "Semua kode terpilih sudah berstatus diklaim untuk {$account->nickname}.";
        }

        return back()->with('success', $msg);
    }

    public function toggleActive(RedeemCode $redeemCode): RedirectResponse
    {
        $redeemCode->update(['is_active' => !$redeemCode->is_active]);
        return back()->with('success', "Status aktif kode {$redeemCode->code} diperbarui.");
    }

    /**
     * Sync kode redeem aktif dari API komunitas publik (ennead.cc)
     */
    public function syncOnline(): RedirectResponse
    {
        try {
            $resp = Http::timeout(12)->get('https://api.ennead.cc/mihoyo/genshin/codes');
            if (!$resp->successful()) {
                return back()->with('error', 'Gagal mengambil data kode dari server komunitas (HTTP ' . $resp->status() . ').');
            }

            $data = $resp->json();
            $activeList = $data['active'] ?? [];
            $added = 0;

            foreach ($activeList as $item) {
                $codeStr = strtoupper(trim((string) ($item['code'] ?? '')));
                if ($codeStr === '') continue;

                $rewardsArr = $item['rewards'] ?? [];
                $rewardsText = is_array($rewardsArr) ? implode(', ', $rewardsArr) : (string) $rewardsArr;

                $existing = RedeemCode::where('code', $codeStr)->first();
                if (!$existing) {
                    RedeemCode::create([
                        'code'      => $codeStr,
                        'rewards'   => $rewardsText ?: 'Primogems / Rewards',
                        'source'    => 'Auto Sync Komunitas',
                        'is_active' => true,
                    ]);
                    $added++;
                } elseif (!$existing->is_active) {
                    $existing->update(['is_active' => true]);
                }
            }

            return back()->with('success', "Sinkronisasi selesai! {$added} kode redeem baru ditambahkan.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal sinkronisasi online: ' . $e->getMessage());
        }
    }

    public function destroy(RedeemCode $redeemCode): RedirectResponse
    {
        $code = $redeemCode->code;
        $redeemCode->delete();
        return back()->with('success', "Kode {$code} berhasil dihapus.");
    }
}
