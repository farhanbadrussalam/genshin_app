<?php

namespace App\Http\Controllers;

use App\Models\GameAccount;
use App\Services\ArtifactAdvisorService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArtifactAdvisorController extends Controller
{
    public function __construct(protected ArtifactAdvisorService $advisor)
    {
    }

    public function index(Request $request): View
    {
        $accounts = GameAccount::orderBy('nickname')->get();
        $selectedAccountId = $request->input('account_id', session('active_game_account_id', $accounts->first()?->id));
        $activeAccount = $accounts->firstWhere('id', $selectedAccountId) ?? $accounts->first();

        if ($activeAccount) {
            session(['active_game_account_id' => $activeAccount->id]);
        }

        $categoryFilter = $request->input('category', 'all');
        $slotFilter = $request->input('slot', 'all');
        $search = trim((string) $request->input('search', ''));

        $analysis = [
            'summary'        => ['total' => 0, 'keep_lock' => 0, 'upgrade_test' => 0, 'strongbox' => 0, 'fodder' => 0],
            'items'          => [],
            'strongbox_recs' => [],
        ];

        if ($activeAccount) {
            $analysis = $this->advisor->analyzeAccount($activeAccount);
        }

        $filteredItems = collect($analysis['items'])->filter(function ($item) use ($categoryFilter, $slotFilter, $search) {
            if ($categoryFilter !== 'all' && $item['category'] !== $categoryFilter) {
                return false;
            }
            if ($slotFilter !== 'all' && $item['artifact']->slot_key !== $slotFilter) {
                return false;
            }
            if ($search !== '') {
                $haystack = strtolower(
                    ($item['artifact']->artifactSet?->name ?? '') . ' ' .
                    ($item['artifact']->main_stat_label ?? '') . ' ' .
                    ($item['artifact']->equippedCharacter?->name ?? '')
                );
                if (!str_contains($haystack, strtolower($search))) {
                    return false;
                }
            }
            return true;
        })->values();

        return view('inventory.artifact-advisor', [
            'title'          => 'Artifact Strongbox & Trash Advisor',
            'accounts'       => $accounts,
            'activeAccount'  => $activeAccount,
            'summary'        => $analysis['summary'],
            'strongboxRecs'  => $analysis['strongbox_recs'],
            'items'          => $filteredItems,
            'categoryFilter' => $categoryFilter,
            'slotFilter'     => $slotFilter,
            'search'         => $search,
        ]);
    }
}
