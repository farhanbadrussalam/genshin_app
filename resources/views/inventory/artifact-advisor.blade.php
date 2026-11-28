@extends('layout.main')

@section('content')
@include('layout.header')

@push('styles')
<style>
    .advisor-page { padding-top: 1.5rem; padding-bottom: 5rem; }
    .advisor-panel {
        background: rgba(19, 23, 42, 0.88);
        border: 1px solid rgba(200, 170, 110, 0.25);
        border-radius: 16px;
        backdrop-filter: blur(10px);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
    }
    .kpi-filter-card {
        background: rgba(15, 19, 34, 0.88);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 14px;
        padding: 1rem;
        transition: all 0.2s ease;
    }
    .kpi-filter-card:hover, .kpi-filter-card.active-kpi {
        border-color: rgba(200, 170, 110, 0.65);
        transform: translateY(-2px);
    }
    .strongbox-rec-card {
        background: rgba(15, 19, 34, 0.85);
        border: 1px solid rgba(200, 170, 110, 0.22);
        border-radius: 12px;
        padding: 0.95rem;
    }
</style>
@endpush

<main class="page-container advisor-page">
    {{-- Header --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h3 font-display text-gold mb-1 d-flex align-items-center">
                <i class="bi bi-recycle me-2"></i>Artifact Strongbox & Trash Advisor
            </h1>
            <p class="small mb-0" style="color: #cbd5e1;">
                Deteksi otomatis artifact yang wajib di-Lock, layak dicoba upgrade, atau aman dilebur ke Strongbox & EXP Fodder.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('artifact-scoring.index', ['account_id' => $activeAccount?->id]) }}" class="btn btn-outline-warning btn-sm">
                <i class="bi bi-trophy-fill me-1"></i>Artifact Scoring
            </a>
            <a href="{{ route('inventory.artifacts.index', ['account_id' => $activeAccount?->id]) }}" class="btn btn-outline-info btn-sm">
                <i class="bi bi-flower1 me-1"></i>Inventori Artifact
            </a>
        </div>
    </div>

    {{-- Account Switcher --}}
    <div class="advisor-panel p-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="d-flex align-items-center justify-content-center"
                 style="width: 44px; height: 44px; border-radius: 12px; background: rgba(200,170,110,0.18); border: 1px solid rgba(200,170,110,0.45); color: #ffd700; font-size: 1.3rem;">
                <i class="bi bi-controller"></i>
            </div>
            <div>
                <div class="fw-bold text-white">{{ $activeAccount?->nickname ?? 'Belum Ada Akun Game' }}</div>
                <div class="small" style="color: #94a3b8;">
                    @if($activeAccount)
                        Total {{ $summary['total'] }} artifact dianalisis pada akun ini.
                    @else
                        <a href="{{ route('game-accounts.index') }}" class="text-gold text-decoration-underline">Tambahkan akun game terlebih dahulu</a>
                    @endif
                </div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-1">
            @foreach($accounts as $acc)
                <a href="{{ route('artifact-advisor.index', ['account_id' => $acc->id]) }}"
                   class="btn btn-sm {{ ($activeAccount && $activeAccount->id === $acc->id) ? 'btn-warning fw-bold text-dark' : 'btn-outline-secondary text-light' }}"
                   style="border-radius: 8px; {{ ($activeAccount && $activeAccount->id === $acc->id) ? 'background: linear-gradient(135deg, #c8aa6e, #dfc085); border: none;' : '' }}">
                    <i class="bi bi-person-fill me-1"></i>{{ $acc->nickname }}
                </a>
            @endforeach
        </div>
    </div>

    @if($activeAccount)
    {{-- 4 KPI Filter Cards --}}
    <div class="row g-3 mb-4">
        @php
            $kpis = [
                'keep_lock'    => ['title' => 'Keep & Lock', 'icon' => 'bi-lock-fill', 'color' => 'text-success', 'desc' => 'Wajib disimpan / sedang dipakai'],
                'upgrade_test' => ['title' => 'Coba Upgrade (+4/+8)', 'icon' => 'bi-arrow-up-circle-fill', 'color' => 'text-info', 'desc' => 'Potensi bagus (Double Crit / 3-liner)'],
                'strongbox'    => ['title' => 'Aman untuk Strongbox', 'icon' => 'bi-box2-heart-fill', 'color' => 'text-warning', 'desc' => '5★ kurang optimal — tukar di Crafting'],
                'fodder'       => ['title' => 'EXP Fodder', 'icon' => 'bi-trash3-fill', 'color' => 'text-secondary', 'desc' => '≤4★ atau 5★ gagal roll'],
            ];
        @endphp
        @foreach($kpis as $kKey => $kMeta)
            <div class="col-6 col-lg-3">
                <a href="{{ route('artifact-advisor.index', ['account_id' => $activeAccount->id, 'category' => $categoryFilter === $kKey ? 'all' : $kKey, 'slot' => $slotFilter]) }}"
                   class="text-decoration-none d-block h-100">
                    <div class="kpi-filter-card h-100 {{ $categoryFilter === $kKey ? 'active-kpi' : '' }}">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-semibold {{ $kMeta['color'] }}"><i class="bi {{ $kMeta['icon'] }} me-1"></i>{{ $kMeta['title'] }}</span>
                        </div>
                        <div class="fs-2 fw-bold text-white">{{ $summary[$kKey] ?? 0 }}</div>
                        <div class="small" style="color: #94a3b8; font-size: 0.72rem;">{{ $kMeta['desc'] }}</div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    {{-- Top Strongbox Recommendations --}}
    <div class="advisor-panel p-3 p-md-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h5 class="text-gold font-display mb-0">
                    <i class="bi bi-stars me-2"></i>Rekomendasi Set Strongbox Terbaik untuk Akunmu
                </h5>
                <div class="small" style="color: #94a3b8;">
                    Dihitung otomatis dari daftar karakter milikmu, prioritas Task Tracker aktif, dan stok artifact 5★ bagus saat ini.
                </div>
            </div>
            @if(($summary['strongbox'] ?? 0) >= 3)
                <span class="badge bg-warning bg-opacity-25 text-warning border border-warning border-opacity-50 px-3 py-2">
                    <i class="bi bi-box-seam me-1"></i>Bisa tukar ~{{ intdiv($summary['strongbox'], 3) }}x Mystic Offering sekarang!
                </span>
            @endif
        </div>

        <div class="row g-3">
            @foreach($strongboxRecs as $idx => $rec)
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="strongbox-rec-card h-100">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <div class="fw-bold text-white">
                                <span class="badge bg-gold text-dark me-1">#{{ $idx + 1 }}</span>{{ $rec['set_name'] }}
                            </div>
                            @if($rec['has_active_task'])
                                <span class="badge bg-success bg-opacity-25 text-success" style="font-size: 0.68rem;">Task Aktif</span>
                            @endif
                        </div>
                        <p class="small mb-2" style="color: #94a3b8; font-size: 0.78rem;">{{ $rec['reason'] }}</p>
                        <div class="small" style="font-size: 0.75rem;">
                            <span class="text-secondary">Cocok untuk:</span>
                            @if(!empty($rec['matched_chars']))
                                <span class="text-warning fw-semibold">{{ implode(', ', array_slice($rec['matched_chars'], 0, 5)) }}</span>
                            @else
                                <span class="text-light">Set universal untuk banyak tim</span>
                            @endif
                        </div>
                        <div class="small text-secondary mt-1" style="font-size: 0.72rem;">
                            Stok piece 5★ bagus (CV ≥ 20 / A+): <strong class="text-light">{{ $rec['existing_good'] }} piece</strong>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Filter Bar + Artifact Advisory Table --}}
    <div class="advisor-panel p-3 p-md-4">
        <form method="GET" action="{{ route('artifact-advisor.index') }}" class="row g-2 align-items-center mb-3">
            <input type="hidden" name="account_id" value="{{ $activeAccount->id }}">
            <div class="col-12 col-md-4">
                <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm genshin-select"
                       placeholder="Cari nama set, main stat, atau karakter...">
            </div>
            <div class="col-6 col-md-3">
                <select name="category" class="form-select form-select-sm genshin-select" onchange="this.form.submit()">
                    <option value="all" {{ $categoryFilter === 'all' ? 'selected' : '' }}>Semua Rekomendasi ({{ $summary['total'] }})</option>
                    <option value="keep_lock" {{ $categoryFilter === 'keep_lock' ? 'selected' : '' }}>Keep & Lock ({{ $summary['keep_lock'] }})</option>
                    <option value="upgrade_test" {{ $categoryFilter === 'upgrade_test' ? 'selected' : '' }}>Coba Upgrade ({{ $summary['upgrade_test'] }})</option>
                    <option value="strongbox" {{ $categoryFilter === 'strongbox' ? 'selected' : '' }}>Aman Strongbox ({{ $summary['strongbox'] }})</option>
                    <option value="fodder" {{ $categoryFilter === 'fodder' ? 'selected' : '' }}>EXP Fodder ({{ $summary['fodder'] }})</option>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <select name="slot" class="form-select form-select-sm genshin-select" onchange="this.form.submit()">
                    <option value="all" {{ $slotFilter === 'all' ? 'selected' : '' }}>Semua Slot</option>
                    <option value="flower" {{ $slotFilter === 'flower' ? 'selected' : '' }}>Flower</option>
                    <option value="plume" {{ $slotFilter === 'plume' ? 'selected' : '' }}>Plume</option>
                    <option value="sands" {{ $slotFilter === 'sands' ? 'selected' : '' }}>Sands</option>
                    <option value="goblet" {{ $slotFilter === 'goblet' ? 'selected' : '' }}>Goblet</option>
                    <option value="circlet" {{ $slotFilter === 'circlet' ? 'selected' : '' }}>Circlet</option>
                </select>
            </div>
            <div class="col-12 col-md-2">
                <button type="submit" class="btn btn-warning btn-sm fw-bold w-100" style="background: linear-gradient(135deg, #c8aa6e, #dfc085); border: none; color: #111827;">
                    <i class="bi bi-funnel-fill me-1"></i>Filter
                </button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-dark table-hover align-middle mb-0" style="background: transparent;">
                <thead>
                    <tr class="small text-secondary border-secondary">
                        <th>Set & Slot</th>
                        <th>Main Stat</th>
                        <th>Substat & CV</th>
                        <th>Dipakai Oleh</th>
                        <th>Rekomendasi & Alasan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $row)
                        @php $art = $row['artifact']; @endphp
                        <tr>
                            <td>
                                <div class="fw-bold text-white small">{{ $art->artifactSet?->name ?? 'Unknown Set' }}</div>
                                <div class="small text-secondary" style="font-size: 0.74rem;">
                                    <i class="bi {{ $art->slot_icon }} me-1 text-gold"></i>{{ $art->slot_label }}
                                    &bull; <span class="text-warning">{{ $art->rarity }}★</span> +{{ $art->level }}
                                </div>
                            </td>
                            <td class="small">
                                <span class="fw-semibold text-light">{{ $art->main_stat_label }}</span>
                                @if($art->main_stat_value)
                                    <div class="text-secondary" style="font-size: 0.72rem;">{{ $art->main_stat_value }}</div>
                                @endif
                            </td>
                            <td class="small">
                                <div class="d-flex flex-wrap gap-1 mb-1">
                                    <span class="badge bg-dark border border-warning border-opacity-50 text-warning">CV: {{ $row['cv'] }}</span>
                                    @if($art->score_rating)
                                        <span class="badge bg-info bg-opacity-25 text-info">Tier {{ $art->score_rating }}</span>
                                    @endif
                                </div>
                                <div class="text-secondary" style="font-size: 0.72rem;">
                                    @php
                                        $subs = is_array($art->sub_stats) ? $art->sub_stats : [];
                                        $subLabels = [];
                                        foreach ($subs as $sk => $sv) {
                                            if (is_array($sv)) {
                                                $subLabels[] = ($sv['key'] ?? '') . ': ' . ($sv['value'] ?? '');
                                            } else {
                                                $subLabels[] = str_replace('_', ' ', $sk) . ': ' . $sv;
                                            }
                                        }
                                    @endphp
                                    {{ !empty($subLabels) ? implode(' • ', $subLabels) : 'Belum ada data substat' }}
                                </div>
                            </td>
                            <td class="small">
                                @if($art->equippedCharacter)
                                    <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50">
                                        {{ $art->equippedCharacter->name }}
                                    </span>
                                @else
                                    <span class="text-secondary">Tidak dipakai</span>
                                @endif
                            </td>
                            <td class="small" style="max-width: 320px;">
                                <span class="badge bg-{{ $row['badge'] }} {{ in_array($row['badge'], ['warning', 'info']) ? 'text-dark' : '' }} mb-1">
                                    {{ $row['label'] }}
                                </span>
                                <div style="color: #cbd5e1; font-size: 0.76rem;">{{ $row['reason'] }}</div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-secondary small">
                                Tidak ada artifact yang cocok dengan filter saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif
</main>
@endsection
