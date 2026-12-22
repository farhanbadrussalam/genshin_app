@extends('layout.main')

@section('content')
@include('layout.header')

@push('styles')
<style>
    .wish-page-container { padding-top: 1.5rem; padding-bottom: 5rem; }
    .wish-panel {
        background: rgba(19, 23, 42, 0.88);
        border: 1px solid rgba(200, 170, 110, 0.25);
        border-radius: 16px;
        backdrop-filter: blur(10px);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
    }
    .pity-card {
        background: rgba(15, 19, 34, 0.9);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 14px;
        padding: 1.1rem;
        transition: all 0.2s ease;
    }
    .pity-card.active-banner {
        border-color: rgba(200, 170, 110, 0.7);
        box-shadow: 0 0 20px rgba(200, 170, 110, 0.15);
    }
    .pity-number {
        font-size: 2rem;
        font-weight: 800;
        line-height: 1;
    }
    .badge-rarity-5 {
        background: linear-gradient(135deg, rgba(245, 158, 11, 0.25), rgba(217, 119, 6, 0.15));
        border: 1px solid rgba(245, 158, 11, 0.55);
        color: #fcd34d;
    }
    .badge-rarity-4 {
        background: linear-gradient(135deg, rgba(168, 85, 247, 0.25), rgba(126, 34, 206, 0.15));
        border: 1px solid rgba(168, 85, 247, 0.55);
        color: #d8b4fe;
    }
    .badge-rarity-3 {
        background: rgba(59, 130, 246, 0.15);
        border: 1px solid rgba(59, 130, 246, 0.35);
        color: #93c5fd;
    }
    .nav-wish-tabs .nav-link {
        color: #94a3b8;
        font-weight: 600;
        border-radius: 10px;
        padding: 0.55rem 1.15rem;
        border: 1px solid transparent;
    }
    .nav-wish-tabs .nav-link.active {
        background: linear-gradient(135deg, rgba(200, 170, 110, 0.22), rgba(223, 192, 133, 0.1));
        color: #ffd700;
        border-color: rgba(200, 170, 110, 0.45);
    }
    .plan-card {
        background: rgba(15, 19, 34, 0.85);
        border: 1px solid rgba(200, 170, 110, 0.22);
        border-radius: 14px;
        padding: 1.15rem;
    }
</style>
@endpush

<main class="page-container wish-page-container">
    {{-- Header --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h3 font-display text-gold mb-1 d-flex align-items-center">
                <i class="bi bi-stars me-2"></i>Wish Tracker & Primogem Calculator
            </h1>
            <p class="small mb-0" style="color: #cbd5e1;">
                Pantau Pity 5★/4★, status 50/50 Guarantee, Capturing Radiance, dan hitung tabungan Primogem untuk banner targetmu.
            </p>
        </div>

        @if($activeAccount)
        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" class="btn btn-success btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalSyncWishUrl"
                    style="background: linear-gradient(135deg, #10b981, #059669); border: none;">
                <i class="bi bi-cloud-arrow-down-fill me-1"></i>Sync In-Game URL
            </button>
            <button type="button" class="btn btn-warning btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalAddWish"
                    style="background: linear-gradient(135deg, #c8aa6e, #dfc085); border: none; color: #111827;">
                <i class="bi bi-plus-lg me-1"></i>Catat Wish
            </button>
            <button type="button" class="btn btn-outline-info btn-sm" data-bs-toggle="modal" data-bs-target="#modalImportWish">
                <i class="bi bi-upload me-1"></i>Import JSON
            </button>
        </div>
        @endif
    </div>

    {{-- Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 small mb-3" style="background: rgba(16, 185, 129, 0.18); color: #a7f3d0;">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 small mb-3" style="background: rgba(239, 68, 68, 0.18); color: #fecaca;">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Account Switcher --}}
    <div class="wish-panel p-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="d-flex align-items-center justify-content-center"
                 style="width: 44px; height: 44px; border-radius: 12px; background: rgba(200,170,110,0.18); border: 1px solid rgba(200,170,110,0.45); color: #ffd700; font-size: 1.3rem;">
                <i class="bi bi-controller"></i>
            </div>
            <div>
                <div class="fw-bold text-white">{{ $activeAccount?->nickname ?? 'Belum Ada Akun Game' }}</div>
                <div class="small" style="color: #94a3b8;">
                    @if($activeAccount)
                        UID: {{ $activeAccount->uid }} &bull; Server {{ strtoupper($activeAccount->server) }}
                    @else
                        <a href="{{ route('game-accounts.index') }}" class="text-gold text-decoration-underline">Tambahkan akun game terlebih dahulu</a>
                    @endif
                </div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-1">
            @foreach($accounts as $acc)
                <a href="{{ route('wish-tracker.index', ['account_id' => $acc->id, 'banner' => $activeBanner, 'tab' => $activeTab]) }}"
                   class="btn btn-sm {{ ($activeAccount && $activeAccount->id === $acc->id) ? 'btn-warning fw-bold text-dark' : 'btn-outline-secondary text-light' }}"
                   style="border-radius: 8px; {{ ($activeAccount && $activeAccount->id === $acc->id) ? 'background: linear-gradient(135deg, #c8aa6e, #dfc085); border: none;' : '' }}">
                    <i class="bi bi-person-fill me-1"></i>{{ $acc->nickname }}
                </a>
            @endforeach
        </div>
    </div>

    @if($activeAccount)
    {{-- Main Tabs --}}
    <ul class="nav nav-pills nav-wish-tabs gap-2 mb-4" role="tablist">
        <li class="nav-item">
            <a class="nav-link {{ $activeTab === 'tracker' ? 'active' : '' }}"
               href="{{ route('wish-tracker.index', ['account_id' => $activeAccount->id, 'banner' => $activeBanner, 'tab' => 'tracker']) }}">
                <i class="bi bi-list-stars me-1"></i>Wish Tracker & Pity Counter
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $activeTab === 'calculator' ? 'active' : '' }}"
               href="{{ route('wish-tracker.index', ['account_id' => $activeAccount->id, 'banner' => $activeBanner, 'tab' => 'calculator']) }}">
                <i class="bi bi-piggy-bank-fill me-1"></i>Primogem & Banner Savings Calculator
                @if($savingsPlans->count() > 0)
                    <span class="badge rounded-pill bg-warning text-dark ms-1">{{ $savingsPlans->count() }}</span>
                @endif
            </a>
        </li>
    </ul>

    {{-- ================= TAB 1: WISH TRACKER & PITY COUNTER ================= --}}
    @if($activeTab === 'tracker')
        {{-- 4 Banner Pity Summary Cards --}}
        <div class="row g-3 mb-4">
            @foreach($bannerLabels as $bKey => $bLabel)
                @php
                    $st = $bannerStats[$bKey] ?? [];
                    $pity5 = $st['current_pity_5'] ?? 0;
                    $hard = $st['hard_pity'] ?? 90;
                    $soft = $st['soft_pity'] ?? 74;
                    $pct = min(100, (int) round(($pity5 / max(1, $hard)) * 100));
                    $barClass = $pity5 >= $soft ? 'bg-warning' : 'bg-info';
                @endphp
                <div class="col-12 col-sm-6 col-xl-3">
                    <a href="{{ route('wish-tracker.index', ['account_id' => $activeAccount->id, 'banner' => $bKey, 'tab' => 'tracker']) }}"
                       class="text-decoration-none d-block h-100">
                        <div class="pity-card h-100 {{ $activeBanner === $bKey ? 'active-banner' : '' }}">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div class="small fw-bold text-gold">{{ $bLabel }}</div>
                                @if(!empty($st['is_guaranteed']))
                                    <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50" style="font-size: 0.68rem;">
                                        <i class="bi bi-shield-check me-1"></i>GUARANTEED
                                    </span>
                                @elseif($bKey !== 'standard')
                                    <span class="badge bg-secondary bg-opacity-25 text-light border border-secondary border-opacity-50" style="font-size: 0.68rem;">
                                        50/50
                                    </span>
                                @endif
                            </div>

                            <div class="d-flex align-items-baseline gap-2 mb-2">
                                <span class="pity-number {{ $pity5 >= $soft ? 'text-warning' : 'text-white' }}">{{ $pity5 }}</span>
                                <span class="small text-secondary">/ {{ $hard }} Pity 5★</span>
                            </div>

                            <div class="progress mb-2" style="height: 6px; background: rgba(255,255,255,0.08);">
                                <div class="progress-bar {{ $barClass }}" style="width: {{ $pct }}%;"></div>
                            </div>

                            <div class="d-flex justify-content-between small" style="color: #94a3b8; font-size: 0.74rem;">
                                <span>Pity 4★: <strong class="text-light">{{ $st['current_pity_4'] ?? 0 }}/10</strong></span>
                                <span>Total: <strong class="text-light">{{ number_format($st['total_pulls'] ?? 0) }}</strong> pull</span>
                            </div>
                            <div class="d-flex justify-content-between small mt-1" style="color: #94a3b8; font-size: 0.74rem;">
                                <span>Avg 5★: <strong class="text-warning">{{ $st['avg_pity_5'] ?: '-' }}</strong></span>
                                @if($st['win_rate_5050'] !== null)
                                    <span>50/50 Win: <strong class="text-info">{{ $st['win_rate_5050'] }}%</strong></span>
                                @else
                                    <span>5★ Didapat: <strong class="text-warning">{{ $st['five_star_count'] ?? 0 }}</strong></span>
                                @endif
                            </div>
                            @if(!empty($st['capturing_radiance']))
                                <div class="mt-2 pt-2 border-top border-secondary border-opacity-25 small" style="font-size: 0.72rem; color: #c084fc;">
                                    <i class="bi bi-sparkles me-1"></i>Capturing Radiance: <strong>{{ $st['capturing_radiance'] }}</strong>
                                </div>
                            @endif
                        </div>
                    </a>
                </div>
            @endforeach
        </div>

        {{-- 5★ History Strip for Active Banner --}}
        @php $curStat = $bannerStats[$activeBanner] ?? []; @endphp
        <div class="wish-panel p-3 p-md-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="text-gold font-display mb-0">
                        <i class="bi bi-trophy-fill me-2"></i>Riwayat 5★ &mdash; {{ $bannerLabels[$activeBanner] }}
                    </h5>
                    <div class="small" style="color: #94a3b8;">
                        Soft Pity di pull ke-{{ $curStat['soft_pity'] ?? 74 }} (sisa {{ $curStat['pulls_to_soft_pity'] ?? 0 }} pull) &bull;
                        Total Primogem terpakai: <strong class="text-warning">{{ number_format($curStat['total_primogems'] ?? 0) }}</strong>
                    </div>
                </div>
            </div>

            @if($fiveStarHistory->isNotEmpty())
                <div class="d-flex flex-wrap gap-2">
                    @foreach($fiveStarHistory as $fs)
                        @php
                            $pityBadge = $fs->pity_count <= 40 ? 'text-success' : ($fs->pity_count <= 74 ? 'text-warning' : 'text-danger');
                        @endphp
                        <div class="px-3 py-2 rounded-3 d-flex align-items-center gap-2"
                             style="background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.35);">
                            <div>
                                <div class="fw-bold text-white small">{{ $fs->item_name }}</div>
                                <div class="d-flex align-items-center gap-2" style="font-size: 0.72rem;">
                                    <span class="{{ $pityBadge }} fw-bold">Pity {{ $fs->pity_count }}</span>
                                    @if($fs->is_guaranteed)
                                        <span class="badge bg-info bg-opacity-25 text-info">Guaranteed</span>
                                    @elseif($fs->is_5050_won === true)
                                        <span class="badge bg-success bg-opacity-25 text-success">Menang 50/50</span>
                                    @elseif($fs->is_5050_won === false)
                                        <span class="badge bg-danger bg-opacity-25 text-danger">Kalah 50/50</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-3 small" style="color: #94a3b8;">
                    Belum ada catatan item 5★ di banner ini. Klik <strong>Catat Wish</strong> atau <strong>Import JSON</strong> untuk mulai melacak.
                </div>
            @endif
        </div>

        {{-- Full Wish History Table --}}
        <div class="wish-panel p-3 p-md-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h5 class="text-gold font-display mb-0">
                    <i class="bi bi-clock-history me-2"></i>Log Riwayat Pull ({{ $bannerLabels[$activeBanner] }})
                </h5>
                <div class="btn-group btn-group-sm">
                    @foreach(['all' => 'Semua', '5' => '5★', '4' => '4★', '3' => '3★'] as $rk => $rl)
                        <a href="{{ route('wish-tracker.index', ['account_id' => $activeAccount->id, 'banner' => $activeBanner, 'tab' => 'tracker', 'rarity' => $rk]) }}"
                           class="btn {{ (string)$rarityFilter === (string)$rk ? 'btn-warning text-dark fw-bold' : 'btn-outline-secondary text-light' }}">
                            {{ $rl }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0" style="background: transparent;">
                    <thead>
                        <tr class="small text-secondary border-secondary">
                            <th>Waktu</th>
                            <th>Item</th>
                            <th>Tipe</th>
                            <th>Rarity</th>
                            <th>Pity</th>
                            <th>Status 50/50</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentWishes as $w)
                            <tr>
                                <td class="small text-secondary">{{ $w->wished_at?->format('d M Y H:i') ?? '-' }}</td>
                                <td class="fw-semibold text-white">{{ $w->item_name }}</td>
                                <td class="small text-capitalize text-secondary">{{ $w->item_type }}</td>
                                <td>
                                    <span class="badge badge-rarity-{{ $w->rarity }}">{{ $w->rarity }}★</span>
                                </td>
                                <td class="small fw-bold {{ $w->rarity === 5 ? 'text-warning' : 'text-secondary' }}">
                                    {{ $w->rarity === 5 ? $w->pity_count : '-' }}
                                </td>
                                <td class="small">
                                    @if($w->rarity === 5 && $w->banner_type !== 'standard')
                                        @if($w->is_guaranteed)
                                            <span class="badge bg-info bg-opacity-25 text-info">Guaranteed</span>
                                        @elseif($w->is_5050_won === true)
                                            <span class="badge bg-success bg-opacity-25 text-success">Menang</span>
                                        @elseif($w->is_5050_won === false)
                                            <span class="badge bg-danger bg-opacity-25 text-danger">Kalah</span>
                                        @endif
                                    @else
                                        <span class="text-secondary">-</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <form action="{{ route('wish-tracker.destroy-wish', $w->id) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Hapus catatan wish ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">
                                            <i class="bi bi-trash-fill"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-secondary small">
                                    Belum ada riwayat wish yang tercatat untuk filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($recentWishes->hasPages())
                <div class="mt-3">{{ $recentWishes->links() }}</div>
            @endif
        </div>
    @endif

    {{-- ================= TAB 2: PRIMOGEM & BANNER SAVINGS CALCULATOR ================= --}}
    @if($activeTab === 'calculator')
        <div class="row g-4">
            {{-- Form Kalkulator Interaktif + Simpan Rencana --}}
            <div class="col-12 col-lg-5">
                <div class="wish-panel p-3 p-md-4">
                    <h5 class="text-gold font-display mb-3">
                        <i class="bi bi-calculator-fill me-2"></i>Kalkulator Tabungan Banner
                    </h5>
                    @php
                        $charStat = $bannerStats['character_event'] ?? [];
                    @endphp
                    <form action="{{ route('wish-tracker.save-plan') }}" method="POST" id="formSavingsCalc">
                        @csrf
                        <input type="hidden" name="game_account_id" value="{{ $activeAccount->id }}">

                        <div class="mb-3">
                            <label class="form-label small text-gold fw-bold">Target Karakter / Senjata</label>
                            <input type="text" name="target_name" id="calcTargetName" class="form-control form-control-sm genshin-select"
                                   placeholder="Contoh: Columbina C2 / Furina R1" required>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small text-secondary">Banner</label>
                                <select name="target_banner_type" id="calcBannerType" class="form-select form-select-sm genshin-select">
                                    <option value="character_event">Character Event</option>
                                    <option value="weapon_event">Weapon Event</option>
                                </select>
                            </div>
                            <div class="col-3">
                                <label class="form-label small text-secondary">Target Copy</label>
                                <input type="number" name="target_copies" id="calcCopies" class="form-control form-control-sm genshin-select" value="1" min="1" max="7" required>
                            </div>
                            <div class="col-3">
                                <label class="form-label small text-secondary">Pity Kini</label>
                                <input type="number" name="current_pity" id="calcPity" class="form-control form-control-sm genshin-select" value="{{ $charStat['current_pity_5'] ?? 0 }}" min="0" max="89" required>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small text-secondary">Tanggal Akhir Banner</label>
                                <input type="date" name="target_date" id="calcTargetDate" class="form-control form-control-sm genshin-select"
                                       value="{{ now()->addDays(42)->format('Y-m-d') }}" required>
                            </div>
                            <div class="col-6 d-flex align-items-end">
                                <div class="form-check form-switch mb-1">
                                    <input class="form-check-input" type="checkbox" id="calcGuaranteed" name="is_guaranteed" value="1"
                                           {{ !empty($charStat['is_guaranteed']) ? 'checked' : '' }}>
                                    <label class="form-check-label small text-success fw-bold" for="calcGuaranteed">Status Guaranteed</label>
                                </div>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-4">
                                <label class="form-label small text-secondary">Primogem Kini</label>
                                <input type="number" name="current_primogems" id="calcPrimo" class="form-control form-control-sm genshin-select" value="1600" min="0" required>
                            </div>
                            <div class="col-4">
                                <label class="form-label small text-secondary">Intertwined Fate</label>
                                <input type="number" name="current_fates" id="calcFates" class="form-control form-control-sm genshin-select" value="0" min="0" required>
                            </div>
                            <div class="col-4">
                                <label class="form-label small text-secondary">Extra Primo</label>
                                <input type="number" name="extra_primogems" id="calcExtra" class="form-control form-control-sm genshin-select" value="0" min="0">
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small text-secondary">Spiral Abyss (★/bulan)</label>
                                <input type="number" name="abyss_stars" id="calcAbyss" class="form-control form-control-sm genshin-select" value="36" min="0" max="36" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small text-secondary">Imaginarium Theater (Act)</label>
                                <input type="number" name="theater_acts" id="calcTheater" class="form-control form-control-sm genshin-select" value="10" min="0" max="10" required>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-3 mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="calcWelkin" name="has_welkin" value="1">
                                <label class="form-check-label small text-warning" for="calcWelkin">Welkin Moon (+90/hari)</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="calcBp" name="has_bp" value="1">
                                <label class="form-check-label small text-info" for="calcBp">Gnostic Hymn (BP)</label>
                            </div>
                        </div>

                        {{-- Live Preview Box --}}
                        <div class="p-3 rounded-3 mb-3" style="background: rgba(15,19,34,0.9); border: 1px solid rgba(200,170,110,0.3);">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small text-secondary">Estimasi Total Pull (+ Pity):</span>
                                <strong class="fs-5 text-warning" id="liveEffectivePulls">0 Pull</strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small text-secondary">Peluang Sukses Target:</span>
                                <span class="badge bg-info" id="liveChanceBadge">0%</span>
                            </div>
                            <div class="small" style="color: #94a3b8;" id="liveBreakdownText">-</div>
                        </div>

                        <button type="submit" class="btn btn-warning btn-sm fw-bold w-100"
                                style="background: linear-gradient(135deg, #c8aa6e, #dfc085); border: none; color: #111827;">
                            <i class="bi bi-bookmark-plus-fill me-1"></i>Simpan Rencana Tabungan
                        </button>
                    </form>
                </div>
            </div>

            {{-- Daftar Rencana Tabungan Tersimpan --}}
            <div class="col-12 col-lg-7">
                <div class="wish-panel p-3 p-md-4 h-100">
                    <h5 class="text-gold font-display mb-3">
                        <i class="bi bi-calendar-heart-fill me-2"></i>Rencana Tabungan Banner Tersimpan
                    </h5>

                    @forelse($savingsPlans as $plan)
                        @php $p = $plan->projection; @endphp
                        <div class="plan-card mb-3">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <h6 class="text-white fw-bold mb-0">{{ $plan->target_name }}</h6>
                                        <span class="badge bg-secondary bg-opacity-25 text-light border border-secondary border-opacity-50" style="font-size: 0.7rem;">
                                            {{ $plan->target_banner_type === 'weapon_event' ? 'Weapon' : 'Character' }} &bull; {{ $plan->target_copies }}x Copy
                                        </span>
                                        <span class="badge bg-{{ $p['verdict_color'] }} bg-opacity-25 text-{{ $p['verdict_color'] }} border border-{{ $p['verdict_color'] }} border-opacity-50">
                                            {{ $p['chance_pct'] }}% &mdash; {{ $p['verdict'] }}
                                        </span>
                                    </div>
                                    <div class="small mt-1" style="color: #94a3b8;">
                                        Target: <strong class="text-light">{{ $plan->target_date->format('d M Y') }}</strong> ({{ $p['days_left'] }} hari lagi)
                                        @if($plan->has_welkin) &bull; <span class="text-warning">Welkin</span> @endif
                                        @if($plan->has_bp) &bull; <span class="text-info">BP</span> @endif
                                        @if($plan->is_guaranteed) &bull; <span class="text-success">Guaranteed</span> @endif
                                    </div>
                                </div>
                                <form action="{{ route('wish-tracker.destroy-plan', $plan->id) }}" method="POST"
                                      onsubmit="return confirm('Hapus rencana tabungan ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2">
                                        <i class="bi bi-trash-fill"></i>
                                    </button>
                                </form>
                            </div>

                            <div class="row g-2 text-center my-2">
                                <div class="col-4">
                                    <div class="p-2 rounded" style="background: rgba(255,255,255,0.03);">
                                        <div class="small text-secondary" style="font-size: 0.7rem;">Total Pull (+Pity)</div>
                                        <div class="fw-bold text-warning">{{ $p['effective_pulls'] }}</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="p-2 rounded" style="background: rgba(255,255,255,0.03);">
                                        <div class="small text-secondary" style="font-size: 0.7rem;">Rata-rata Butuh</div>
                                        <div class="fw-bold text-info">{{ $p['avg_needed'] }} Pull</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="p-2 rounded" style="background: rgba(255,255,255,0.03);">
                                        <div class="small text-secondary" style="font-size: 0.7rem;">Dijamin (Hard)</div>
                                        <div class="fw-bold text-light">{{ $p['hard_needed'] }} Pull</div>
                                    </div>
                                </div>
                            </div>

                            <div class="small" style="color: #94a3b8; font-size: 0.76rem;">
                                Estimasi perolehan: Daily {{ number_format($p['daily_primo']) }}
                                + Abyss {{ number_format($p['abyss_primo']) }}
                                + Theater {{ number_format($p['theater_primo']) }}
                                + Event/Shop {{ number_format($p['event_primo'] + $p['shop_primo']) }}
                                @if($p['welkin_primo'] > 0) + Welkin {{ number_format($p['welkin_primo']) }} @endif
                                = <strong class="text-gold">{{ number_format($p['total_primo']) }} Primogem</strong>.
                                @if($p['deficit_hard'] > 0)
                                    <span class="text-warning">Kurang {{ $p['deficit_hard'] }} pull lagi untuk 100% hard guarantee.</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-5 small" style="color: #94a3b8;">
                            <i class="bi bi-piggy-bank d-block mb-2 text-gold opacity-50" style="font-size: 2.5rem;"></i>
                            Belum ada rencana tabungan banner tersimpan. Gunakan kalkulator di samping untuk membuat rencana target gachamu!
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
    @endif
</main>

{{-- Modal Tambah Wish --}}
@if($activeAccount)
<div class="modal fade" id="modalAddWish" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('wish-tracker.store-wish') }}" method="POST" class="w-100">
            @csrf
            <input type="hidden" name="game_account_id" value="{{ $activeAccount->id }}">
            <div class="modal-content" style="background: #121524; border: 1px solid rgba(200,170,110,0.4); border-radius: 16px;">
                <div class="modal-header border-secondary border-opacity-25">
                    <h5 class="modal-title text-gold font-display"><i class="bi bi-stars me-2"></i>Catat Wish Baru</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small text-gold">Banner</label>
                            <select name="banner_type" class="form-select form-select-sm genshin-select">
                                @foreach($bannerLabels as $bk => $bl)
                                    <option value="{{ $bk }}" {{ $activeBanner === $bk ? 'selected' : '' }}>{{ $bl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-3">
                            <label class="form-label small text-gold">Rarity</label>
                            <select name="rarity" id="wishRaritySelect" class="form-select form-select-sm genshin-select" onchange="toggleWish5Fields()">
                                <option value="5">5★</option>
                                <option value="4">4★</option>
                                <option value="3">3★</option>
                            </select>
                        </div>
                        <div class="col-3">
                            <label class="form-label small text-gold">Tipe</label>
                            <select name="item_type" class="form-select form-select-sm genshin-select">
                                <option value="character">Character</option>
                                <option value="weapon">Weapon</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small text-gold">Nama Karakter / Senjata</label>
                        <input type="text" name="item_name" list="wishItemSuggestions" class="form-control form-control-sm genshin-select"
                               placeholder="Contoh: Furina, Diluc, Favonius Sword..." required>
                        <datalist id="wishItemSuggestions">
                            @foreach($characters5 as $c) <option value="{{ $c }}"> @endforeach
                            @foreach($characters4 as $c) <option value="{{ $c }}"> @endforeach
                            @foreach($weapons5 as $w) <option value="{{ $w }}"> @endforeach
                            @foreach($weapons4 as $w) <option value="{{ $w }}"> @endforeach
                        </datalist>
                    </div>

                    <div class="row g-2 mb-3" id="boxWish5Extra">
                        <div class="col-6">
                            <label class="form-label small text-secondary">Pity saat dapat 5★ (Opsional)</label>
                            <input type="number" name="pity_override" class="form-control form-control-sm genshin-select" min="1" max="90"
                                   placeholder="Kosongkan = hitung otomatis">
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-secondary">Hasil 50/50</label>
                            <select name="is_5050_won" class="form-select form-select-sm genshin-select">
                                <option value="auto">Deteksi Otomatis</option>
                                <option value="1">Menang 50/50 (Rate-Up)</option>
                                <option value="0">Kalah 50/50 (Standard)</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small text-secondary">Jumlah Pull (Batch)</label>
                            <input type="number" name="pull_count" class="form-control form-control-sm genshin-select" value="1" min="1" max="90">
                            <div class="form-text text-secondary" style="font-size: 0.7rem;">Isi 10 jika ingin mencatat 1x multi-pull sekaligus.</div>
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-secondary">Tanggal Wish</label>
                            <input type="datetime-local" name="wished_at" class="form-control form-control-sm genshin-select" value="{{ now()->format('Y-m-d\TH:i') }}">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-secondary border-opacity-25">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning btn-sm fw-bold" style="background: linear-gradient(135deg, #c8aa6e, #dfc085); border: none; color: #111827;">
                        Simpan Wish
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Modal Import JSON --}}
<div class="modal fade" id="modalImportWish" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('wish-tracker.import') }}" method="POST" enctype="multipart/form-data" class="w-100">
            @csrf
            <input type="hidden" name="game_account_id" value="{{ $activeAccount->id }}">
            <div class="modal-content" style="background: #121524; border: 1px solid rgba(56,189,248,0.4); border-radius: 16px;">
                <div class="modal-header border-secondary border-opacity-25">
                    <h5 class="modal-title text-info font-display"><i class="bi bi-upload me-2"></i>Import Riwayat Wish (JSON)</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="small" style="color: #cbd5e1;">
                        Mendukung file ekspor <strong>UIGF JSON</strong>, <strong>Paimon.moe</strong>, atau array JSON dengan field <code>name</code>, <code>rank_type</code>/<code>rarity</code>, <code>gacha_type</code>/<code>banner_type</code>, dan <code>time</code>. Duplikat berdasarkan <code>id</code> otomatis dilewati.
                    </p>
                    <input type="file" name="wish_json" accept=".json,.txt" class="form-control form-control-sm genshin-select" required>
                </div>
                <div class="modal-footer border-secondary border-opacity-25">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info btn-sm fw-bold text-dark">Mulai Import</button>
                </div>
            </div>
        </form>
    </div>
</div>
{{-- Modal Sync Wish dari URL In-Game --}}
<div class="modal fade" id="modalSyncWishUrl" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="background: #121524; border: 1px solid rgba(16, 185, 129, 0.45); border-radius: 16px;">
            <div class="modal-header border-secondary border-opacity-25">
                <h5 class="modal-title font-display" style="color: #6ee7b7;">
                    <i class="bi bi-cloud-arrow-down-fill me-2"></i>Sync Riwayat Wish dari Data In-Game
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" id="btnCloseSyncWishModal"></button>
            </div>
            <div class="modal-body">
                <div class="p-3 rounded mb-3" style="background: rgba(16, 185, 129, 0.08); border: 1px solid rgba(16, 185, 129, 0.25);">
                    <div class="small fw-bold text-white mb-2">
                        <i class="bi bi-pc-display me-1 text-success"></i>Cara Ambil Wish URL di PC (Windows):
                    </div>
                    <ol class="small mb-2 ps-3" style="color: #cbd5e1; line-height: 1.6;">
                        <li>Buka <strong>Genshin Impact</strong> → masuk ke menu <strong>Wish</strong> → klik <strong>History</strong> (tunggu sampai daftar muncul).</li>
                        <li>Buka <strong>Windows PowerShell</strong> (tekan <code>Win + X</code> → pilih <em>Terminal / PowerShell</em>).</li>
                        <li>Klik tombol <strong>Copy Script</strong> di bawah, paste ke PowerShell, lalu tekan <strong>Enter</strong>. URL otomatis tersalin ke clipboard!</li>
                    </ol>
                    <div class="position-relative">
                        <pre id="wishPsScript" class="mb-0 p-2 rounded small" style="background: rgba(10, 13, 24, 0.9); border: 1px solid rgba(255,255,255,0.1); color: #93c5fd; font-size: 0.72rem; white-space: pre-wrap; word-break: break-all; max-height: 92px; overflow-y: auto;">$log = Get-ChildItem "$env:USERPROFILE\AppData\LocalLow\miHoYo\Genshin Impact\output_log.txt" -ErrorAction SilentlyContinue; if (!$log) { $log = Get-ChildItem "$env:USERPROFILE\AppData\LocalLow\miHoYo\*\output_log.txt" -ErrorAction SilentlyContinue | Select-Object -First 1 }; $gameDir = (Get-Content $log -Raw | Select-String -Pattern '[A-Z]:[/\\][^\r\n]+?GenshinImpact_Data').Matches[0].Value -replace '/','\'; $cache = Get-ChildItem "$gameDir\webCaches\*\Cache\Cache_Data\data_2" | Sort-Object LastWriteTime -Descending | Select-Object -First 1; Copy-Item $cache.FullName "$env:TEMP\gi_wish_cache" -Force; $raw = Get-Content "$env:TEMP\gi_wish_cache" -Raw; Remove-Item "$env:TEMP\gi_wish_cache" -Force; $urls = [regex]::Matches($raw, 'https://[^\x00"&lt;&gt; ]+?(?:getGachaLog|e20190909gacha)[^\x00"&lt;&gt; ]+?authkey=[^\x00"&lt;&gt; ]+') | ForEach-Object { $_.Value -replace '#.*$','' }; if ($urls) { $urls[-1] | Set-Clipboard; Write-Host "Berhasil! Wish URL sudah disalin ke clipboard." -ForegroundColor Green } else { Write-Host "URL tidak ditemukan. Buka Wish -&gt; History di game dulu." -ForegroundColor Red }</pre>
                        <button type="button" class="btn btn-outline-info btn-sm position-absolute top-0 end-0 m-1 py-0 px-2" onclick="copyWishPsScript(this)" style="font-size: 0.72rem;">
                            <i class="bi bi-clipboard me-1"></i>Copy Script
                        </button>
                    </div>
                    <div class="mt-2" style="font-size: 0.72rem; color: #94a3b8;">
                        <i class="bi bi-phone me-1"></i>Main di Android/iOS? Kamu tetap bisa paste Wish URL dari extractor HP, atau gunakan tombol <strong>Import JSON</strong> (format UIGF / Paimon.moe).
                    </div>
                </div>

                <div class="mb-3">
                    <label for="inputWishUrl" class="form-label small text-gold fw-bold mb-1">
                        Paste Wish History URL di sini (Akun: {{ $activeAccount->nickname }})
                    </label>
                    <textarea id="inputWishUrl" rows="3" class="form-control form-control-sm genshin-select"
                              placeholder="https://public-operation-hk4e-sg.hoyoverse.com/gacha_info/api/getGachaLog?... atau https://gs.hoyoverse.com/genshin/event/e20190909gacha-v3/index.html?..."></textarea>
                    <div class="form-text" style="color: #94a3b8; font-size: 0.72rem;">
                        URL hanya dipakai sementara untuk menarik riwayat dari server resmi HoYoverse dan tidak disimpan di database.
                    </div>
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="chkForceFullWishSync">
                    <label class="form-check-label small" for="chkForceFullWishSync" style="color: #cbd5e1;">
                        Sync penuh (cek semua halaman hingga 1 tahun terakhir — default berhenti otomatis jika bertemu data yang sudah tersimpan)
                    </label>
                </div>

                {{-- Progress Panel --}}
                <div id="wishSyncProgressBox" class="d-none p-3 rounded mb-2" style="background: rgba(15, 19, 34, 0.9); border: 1px solid rgba(255,255,255,0.1);">
                    <div class="d-flex justify-content-between align-items-center small mb-2">
                        <span id="wishSyncStatusText" class="text-white fw-semibold">Memulai sinkronisasi...</span>
                        <span id="wishSyncPercent" class="text-gold fw-bold">0%</span>
                    </div>
                    <div class="progress mb-3" style="height: 8px; background: rgba(255,255,255,0.08);">
                        <div id="wishSyncProgressBar" class="progress-bar bg-success progress-bar-striped progress-bar-animated" style="width: 0%;"></div>
                    </div>
                    <div class="row g-2 small" id="wishSyncBannerStatuses">
                        <div class="col-6 col-md-3">
                            <div class="p-2 rounded text-center" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08);">
                                <div class="text-secondary" style="font-size: 0.7rem;">Character Event</div>
                                <div class="fw-bold text-white" id="syncStat_301">Menunggu</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-2 rounded text-center" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08);">
                                <div class="text-secondary" style="font-size: 0.7rem;">Weapon Event</div>
                                <div class="fw-bold text-white" id="syncStat_302">Menunggu</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-2 rounded text-center" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08);">
                                <div class="text-secondary" style="font-size: 0.7rem;">Chronicled</div>
                                <div class="fw-bold text-white" id="syncStat_500">Menunggu</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-2 rounded text-center" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08);">
                                <div class="text-secondary" style="font-size: 0.7rem;">Standard</div>
                                <div class="fw-bold text-white" id="syncStat_200">Menunggu</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="wishSyncAlert" class="alert d-none border-0 small mb-0 mt-2"></div>
            </div>
            <div class="modal-footer border-secondary border-opacity-25">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal" id="btnCancelWishSync">Tutup</button>
                <button type="button" class="btn btn-outline-danger btn-sm d-none" id="btnAbortWishSync">
                    <i class="bi bi-stop-circle me-1"></i>Hentikan
                </button>
                <button type="button" class="btn btn-success btn-sm fw-bold" id="btnStartWishSync" onclick="startInGameWishSync()"
                        style="background: linear-gradient(135deg, #10b981, #059669); border: none;">
                    <i class="bi bi-cloud-arrow-down-fill me-1"></i>Mulai Sync In-Game
                </button>
            </div>
        </div>
    </div>
</div>
@endif

@push('scripts')
<script>
    function copyWishPsScript(btn) {
        const text = document.getElementById('wishPsScript')?.innerText || '';
        navigator.clipboard.writeText(text).then(() => {
            const orig = btn.innerHTML;
            btn.innerHTML = '<i class="bi bi-check2 me-1"></i>Tersalin!';
            setTimeout(() => { btn.innerHTML = orig; }, 1600);
        });
    }

    let wishSyncAbortController = null;

    async function startInGameWishSync() {
        const urlInput = document.getElementById('inputWishUrl');
        const wishUrl = (urlInput?.value || '').trim();
        const forceFull = document.getElementById('chkForceFullWishSync')?.checked || false;
        const progressBox = document.getElementById('wishSyncProgressBox');
        const statusText = document.getElementById('wishSyncStatusText');
        const percentEl = document.getElementById('wishSyncPercent');
        const progressBar = document.getElementById('wishSyncProgressBar');
        const alertBox = document.getElementById('wishSyncAlert');
        const btnStart = document.getElementById('btnStartWishSync');
        const btnCancel = document.getElementById('btnCancelWishSync');
        const btnClose = document.getElementById('btnCloseSyncWishModal');
        const btnAbort = document.getElementById('btnAbortWishSync');

        function showSyncAlert(type, message) {
            alertBox.className = `alert border-0 small mb-0 mt-2 ${type === 'error' ? 'alert-danger' : 'alert-success'}`;
            alertBox.style.background = type === 'error' ? 'rgba(239, 68, 68, 0.18)' : 'rgba(16, 185, 129, 0.18)';
            alertBox.style.color = type === 'error' ? '#fecaca' : '#a7f3d0';
            alertBox.innerHTML = `<i class="bi ${type === 'error' ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill'} me-2"></i>${message}`;
            alertBox.classList.remove('d-none');
        }

        if (!wishUrl || !wishUrl.includes('authkey=')) {
            showSyncAlert('error', 'URL Wish tidak valid. Pastikan kamu sudah menyalin seluruh URL yang mengandung parameter <code>authkey=</code>.');
            return;
        }

        const banners = [
            { gachaType: '301', bannerType: 'character_event', label: 'Character Event' },
            { gachaType: '302', bannerType: 'weapon_event',    label: 'Weapon Event' },
            { gachaType: '500', bannerType: 'chronicled',      label: 'Chronicled' },
            { gachaType: '200', bannerType: 'standard',        label: 'Standard' },
        ];

        const csrfToken = '{{ csrf_token() }}';
        const accountId = {{ $activeAccount?->id ?? 'null' }};
        const fetchUrl = '{{ route("wish-tracker.sync-url.fetch") }}';
        const saveUrl = '{{ route("wish-tracker.sync-url.save") }}';

        alertBox.classList.add('d-none');
        progressBox.classList.remove('d-none');
        progressBar.classList.remove('bg-danger');
        progressBar.classList.add('bg-success', 'progress-bar-animated');
        progressBar.style.width = '5%';
        percentEl.innerText = '5%';

        banners.forEach(b => {
            const el = document.getElementById(`syncStat_${b.gachaType}`);
            if (el) {
                el.className = 'fw-bold text-secondary';
                el.innerText = 'Menunggu';
            }
        });

        btnStart.disabled = true;
        btnCancel.disabled = true;
        btnClose.disabled = true;
        urlInput.disabled = true;
        btnAbort.classList.remove('d-none');

        wishSyncAbortController = new AbortController();
        btnAbort.onclick = () => wishSyncAbortController?.abort();

        let totalImported = 0;
        let totalSkipped = 0;

        const sleep = (ms) => new Promise(resolve => setTimeout(resolve, ms));

        try {
            for (let i = 0; i < banners.length; i++) {
                const b = banners[i];
                const statEl = document.getElementById(`syncStat_${b.gachaType}`);
                const basePct = Math.round((i / banners.length) * 100);
                const slicePct = Math.round(100 / banners.length);

                let endId = '0';
                let hasMore = true;
                let batchCount = 0;
                const collectedItems = [];

                if (statEl) {
                    statEl.className = 'fw-bold text-warning';
                    statEl.innerText = 'Mengambil...';
                }

                while (hasMore) {
                    if (wishSyncAbortController.signal.aborted) {
                        throw new Error('Sinkronisasi dibatalkan oleh pengguna.');
                    }

                    batchCount++;
                    statusText.innerText = `Mengambil ${b.label} (batch #${batchCount}, ${collectedItems.length} data baru)...`;

                    const resp = await fetch(fetchUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({
                            game_account_id: accountId,
                            wish_url: wishUrl,
                            gacha_type: b.gachaType,
                            end_id: endId,
                            pages: 3,
                            force_full: forceFull,
                        }),
                        signal: wishSyncAbortController.signal,
                    });

                    const data = await resp.json();
                    if (!resp.ok || !data.success) {
                        throw new Error(data.message || `Gagal mengambil data banner ${b.label}.`);
                    }

                    if (Array.isArray(data.items) && data.items.length > 0) {
                        collectedItems.push(...data.items);
                    }

                    endId = data.next_end_id || endId;
                    hasMore = Boolean(data.has_more);

                    const curPct = Math.min(basePct + Math.round(slicePct * 0.8), basePct + Math.min(batchCount * 4, Math.round(slicePct * 0.8)));
                    progressBar.style.width = `${Math.max(5, curPct)}%`;
                    percentEl.innerText = `${Math.max(5, curPct)}%`;

                    if (statEl) {
                        statEl.innerText = `${collectedItems.length} ditemukan`;
                    }

                    if (hasMore) {
                        await sleep(350);
                    }
                }

                // Simpan data banner ini ke database
                if (collectedItems.length > 0) {
                    statusText.innerText = `Menyimpan ${collectedItems.length} wish ${b.label} ke database...`;
                    const saveResp = await fetch(saveUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({
                            game_account_id: accountId,
                            banner_type: b.bannerType,
                            items: collectedItems,
                        }),
                        signal: wishSyncAbortController.signal,
                    });

                    const saveData = await saveResp.json();
                    if (!saveResp.ok || !saveData.success) {
                        throw new Error(saveData.message || `Gagal menyimpan data banner ${b.label}.`);
                    }

                    totalImported += Number(saveData.imported || 0);
                    totalSkipped += Number(saveData.skipped || 0);

                    if (statEl) {
                        statEl.className = 'fw-bold text-success';
                        statEl.innerText = `+${saveData.imported || 0} baru`;
                    }
                } else if (statEl) {
                    statEl.className = 'fw-bold text-info';
                    statEl.innerText = 'Up to date';
                }

                const donePct = Math.round(((i + 1) / banners.length) * 100);
                progressBar.style.width = `${donePct}%`;
                percentEl.innerText = `${donePct}%`;

                if (i < banners.length - 1) {
                    await sleep(350);
                }
            }

            progressBar.classList.remove('progress-bar-animated');
            statusText.innerText = 'Sinkronisasi selesai!';
            showSyncAlert(
                'success',
                `Sync berhasil! <strong>${totalImported}</strong> riwayat wish baru ditambahkan` +
                (totalSkipped > 0 ? ` (${totalSkipped} duplikat dilewati). ` : '. ') +
                'Halaman akan dimuat ulang...'
            );

            setTimeout(() => {
                window.location.reload();
            }, 1400);
        } catch (err) {
            progressBar.classList.remove('bg-success', 'progress-bar-animated');
            progressBar.classList.add('bg-danger');
            const msg = err?.name === 'AbortError' ? 'Sinkronisasi dibatalkan.' : (err?.message || 'Terjadi kesalahan saat sync.');
            statusText.innerText = 'Sinkronisasi dihentikan.';
            showSyncAlert('error', msg);
        } finally {
            btnStart.disabled = false;
            btnCancel.disabled = false;
            btnClose.disabled = false;
            urlInput.disabled = false;
            btnAbort.classList.add('d-none');
            wishSyncAbortController = null;
        }
    }

    function toggleWish5Fields() {
        const val = document.getElementById('wishRaritySelect')?.value;
        const box = document.getElementById('boxWish5Extra');
        if (box) box.style.display = (val === '5') ? '' : 'none';
    }

    function recalcLiveSavings() {
        const targetDateEl = document.getElementById('calcTargetDate');
        if (!targetDateEl) return;

        const today = new Date();
        today.setHours(0, 0, 0, 0);
        const target = new Date(targetDateEl.value + 'T00:00:00');
        const daysLeft = Math.max(0, Math.round((target - today) / (1000 * 60 * 60 * 24)));
        const monthsLeft = daysLeft / 30;

        const primo = parseInt(document.getElementById('calcPrimo')?.value || 0, 10);
        const fates = parseInt(document.getElementById('calcFates')?.value || 0, 10);
        const pity = parseInt(document.getElementById('calcPity')?.value || 0, 10);
        const extra = parseInt(document.getElementById('calcExtra')?.value || 0, 10);
        const copies = Math.max(1, parseInt(document.getElementById('calcCopies')?.value || 1, 10));
        const abyssStars = parseInt(document.getElementById('calcAbyss')?.value || 36, 10);
        const theaterActs = parseInt(document.getElementById('calcTheater')?.value || 10, 10);
        const hasWelkin = document.getElementById('calcWelkin')?.checked;
        const hasBp = document.getElementById('calcBp')?.checked;
        const isGuaranteed = document.getElementById('calcGuaranteed')?.checked;
        const isWeapon = document.getElementById('calcBannerType')?.value === 'weapon_event';

        const dailyP = daysLeft * 60;
        const welkinP = hasWelkin ? daysLeft * 90 : 0;
        const bpP = hasBp ? Math.floor(daysLeft / 42) * (680 + 640) : 0;
        const abyssP = Math.round(monthsLeft * (abyssStars / 36) * 800);
        const theaterP = Math.round(monthsLeft * (theaterActs / 10) * 800);
        const shopEventP = Math.round(monthsLeft * (800 + 1200));

        const totalPrimo = primo + dailyP + welkinP + bpP + abyssP + theaterP + shopEventP + extra;
        const totalPulls = Math.floor(totalPrimo / 160) + fates;
        const effectivePulls = totalPulls + pity;

        const avgPerCopy = isWeapon ? 105 : 94;
        const avgFirst = isWeapon ? 66 : 77;
        const hardPerCopy = isWeapon ? 160 : 180;
        const hardFirst = isWeapon ? 80 : 90;

        const avgNeeded = isGuaranteed ? (avgFirst + (copies - 1) * avgPerCopy) : (copies * avgPerCopy);
        const hardNeeded = isGuaranteed ? (hardFirst + (copies - 1) * hardPerCopy) : (copies * hardPerCopy);

        let pct = 0, badgeClass = 'bg-danger', label = 'Belum Cukup';
        if (effectivePulls >= hardNeeded) {
            pct = 100; badgeClass = 'bg-success'; label = 'Dijamin 100% Aman';
        } else if (effectivePulls >= avgNeeded) {
            pct = Math.min(99, Math.round(60 + ((effectivePulls - avgNeeded) / Math.max(1, hardNeeded - avgNeeded)) * 39));
            badgeClass = 'bg-info text-dark'; label = 'Peluang Sangat Bagus';
        } else if (effectivePulls >= avgNeeded * 0.7) {
            pct = Math.round(25 + ((effectivePulls - avgNeeded * 0.7) / Math.max(1, avgNeeded * 0.3)) * 34);
            badgeClass = 'bg-warning text-dark'; label = 'Cukup Ketat';
        } else {
            pct = Math.max(1, Math.round((effectivePulls / Math.max(1, avgNeeded * 0.7)) * 24));
        }

        document.getElementById('liveEffectivePulls').innerText = `${effectivePulls} Pull (${totalPulls} baru + ${pity} pity)`;
        const badge = document.getElementById('liveChanceBadge');
        badge.className = 'badge ' + badgeClass;
        badge.innerText = `${pct}% — ${label}`;
        document.getElementById('liveBreakdownText').innerText =
            `${daysLeft} hari lagi • Total ~${totalPrimo.toLocaleString('id-ID')} Primogem • Butuh rata-rata ${avgNeeded} pull (Hard: ${hardNeeded} pull).`;
    }

    document.querySelectorAll('#formSavingsCalc input, #formSavingsCalc select').forEach(el => {
        el.addEventListener('input', recalcLiveSavings);
        el.addEventListener('change', recalcLiveSavings);
    });
    recalcLiveSavings();
</script>
@endpush
@endsection
