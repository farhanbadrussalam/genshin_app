@extends('layout.main')

@section('content')
@php $title = 'Spiral Abyss Aktif & Progres Akun'; @endphp
@include('layout.header')

@php
  $floors = $schedule->floors_data ?? [];
  $daysLeft = $schedule->days_remaining;
  $f12Data = collect($floors)->firstWhere('floor', 12) ?? [];
  $f12Chambers = collect($f12Data['chambers'] ?? [])->keyBy('chamber');
  $joinNames = fn($list) => implode(', ', array_map(fn($m) => $m['name'] ?? '', $list ?? []));
@endphp

<div class="page-container abyss-page" style="padding-top: 1.5rem; padding-bottom: 5rem;">

  @if(session('success'))
    <div class="alert alert-success border-success alert-dismissible fade show mb-4" style="background: #0c1a14; color: #4ade80; border-color: #22c55e;">
      <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
    </div>
  @endif

  {{-- PAGE HEADER --}}
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 animate-fade-in-up">
    <div>
      <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
        <h1 class="font-display mb-0" style="font-size: 1.55rem; letter-spacing: 0.08em; color: #fbbf24;">
          <i class="bi bi-moon-stars-fill me-2" style="color: #c084fc;"></i>Spiral Abyss Aktif
        </h1>
        <span class="badge px-2 py-1" style="background: rgba(168, 85, 247, 0.2); border: 1px solid rgba(192, 132, 252, 0.5); color: #e9d5ff;">
          {{ $schedule->period_name }}
        </span>
        @if($daysLeft !== null)
          <span class="badge {{ $daysLeft <= 3 ? 'bg-danger' : 'bg-dark border border-warning text-warning' }} px-2 py-1">
            <i class="bi bi-clock-history me-1"></i>
            {{ $daysLeft >= 0 ? "Reset dalam {$daysLeft} hari" : "Periode Selesai" }}
          </span>
        @endif
      </div>
      <p style="color: #94a3b8; font-size: 0.86rem; margin-bottom: 0;">
        Pantau lineup musuh Lantai 9–12, Blessing of the Abyssal Moon, progres bintang akun HoYoLAB kamu, dan racik 2 tim counter dengan Gemini AI.
      </p>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
      {{-- Pemilih Akun --}}
      @if($accounts->isNotEmpty())
        <form method="GET" action="{{ route('spiral-abyss.index') }}" class="d-inline">
          <select name="account_id" class="form-select form-select-sm abyss-select" onchange="this.form.submit()" style="min-width: 190px;">
            @foreach($accounts as $acc)
              <option value="{{ $acc->id }}" {{ $activeAccount && $activeAccount->id === $acc->id ? 'selected' : '' }}>
                {{ $acc->nickname }} (UID: {{ $acc->uid }})
              </option>
            @endforeach
          </select>
        </form>
      @endif

      @if($activeAccount)
        <button type="button" class="btn btn-sm btn-abyss-ai" id="btnOpenAbyssAiAdvisor">
          <i class="bi bi-stars me-1"></i>Racik 2 Tim Counter (AI)
        </button>
        <button type="button" class="btn btn-sm btn-outline-info" id="btnSyncHoyoAbyss" data-account-id="{{ $activeAccount->id }}">
          <i class="bi bi-arrow-repeat me-1"></i>Sync HoYoLAB
        </button>
      @endif

      <a href="{{ route('spiral-abyss.export-md', ['account_id' => $activeAccount?->id]) }}" class="btn btn-sm btn-outline-warning">
        <i class="bi bi-file-earmark-markdown me-1"></i>Export .md
      </a>

      <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalManageSchedule" style="color: #cbd5e1;">
        <i class="bi bi-pencil-square me-1"></i>Update Jadwal
      </button>
    </div>
  </div>

  {{-- BLESSING OF THE ABYSSAL MOON BANNER --}}
  <div class="abyss-blessing-card p-3 p-md-4 mb-4 animate-fade-in-up">
    <div class="d-flex flex-wrap align-items-start gap-3">
      <div class="abyss-moon-orb flex-shrink-0">
        <i class="bi bi-moon-stars-fill"></i>
      </div>
      <div class="flex-grow-1">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
          <span class="small fw-bold text-uppercase" style="color: #c084fc; letter-spacing: 0.08em; font-size: 0.72rem;">
            ✦ Blessing of the Abyssal Moon
          </span>
          <span class="small" style="color: #94a3b8; font-size: 0.76rem;">
            <i class="bi bi-calendar-range me-1 text-warning"></i>
            {{ $schedule->start_date ? $schedule->start_date->format('d M Y') : '-' }} — {{ $schedule->end_date ? $schedule->end_date->format('d M Y') : '-' }}
          </span>
        </div>
        <h5 class="font-display mb-1" style="color: #fbbf24; font-size: 1.1rem;">
          {{ $schedule->blessing_name ?: 'Blessing of the Abyssal Moon' }}
        </h5>
        <p class="mb-0" style="color: #e2e8f0; font-size: 0.86rem; line-height: 1.55;">
          {{ $schedule->blessing_desc }}
        </p>
      </div>
    </div>
  </div>

  {{-- MAIN TABS: LINEUP GLOBAL VS PROGRES AKUN --}}
  <ul class="nav nav-pills gap-2 mb-4" id="abyssMainTabs" role="tablist">
    <li class="nav-item" role="presentation">
      <button class="nav-link active abyss-main-tab" id="tab-lineup-btn" data-bs-toggle="pill" data-bs-target="#pane-lineup" type="button" role="tab">
        <i class="bi bi-layers-fill me-1"></i>Lineup Musuh & Ley Line (Lantai 9–12)
      </button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link abyss-main-tab" id="tab-progress-btn" data-bs-toggle="pill" data-bs-target="#pane-progress" type="button" role="tab">
        <i class="bi bi-trophy-fill me-1"></i>Progres Akun Saya (HoYoLAB)
        @if($currentRecord)
          <span class="badge bg-warning text-dark ms-1">{{ $currentRecord->total_stars }}/36 ★</span>
        @endif
      </button>
    </li>
  </ul>

  <div class="tab-content">

    {{-- ==================== TAB 1: LINEUP MUSUH FLOOR 9-12 ==================== --}}
    <div class="tab-pane fade show active" id="pane-lineup" role="tabpanel">
      {{-- Floor Selector Pills --}}
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <ul class="nav nav-pills gap-2" id="floorSubTabs" role="tablist">
          @foreach(array_reverse($floors) as $fl)
            @php $isF12 = ((int)$fl['floor'] === 12); @endphp
            <li class="nav-item" role="presentation">
              <button class="nav-link abyss-floor-pill {{ $isF12 ? 'active' : '' }}"
                      data-bs-toggle="pill"
                      data-bs-target="#floorPane_{{ $fl['floor'] }}"
                      type="button" role="tab">
                <i class="bi bi-shield-fill-exclamation me-1"></i>Lantai {{ $fl['floor'] }}
                <span class="small opacity-75 ms-1">(Lv.{{ $fl['monster_level'] ?? 95 }})</span>
              </button>
            </li>
          @endforeach
        </ul>

        <div class="small" style="color: #94a3b8; font-size: 0.76rem;">
          Sumber data: <span class="badge bg-dark border border-secondary text-light">{{ strtoupper($schedule->source) }}</span>
        </div>
      </div>

      <div class="tab-content">
        @foreach(array_reverse($floors) as $fl)
          @php $isF12 = ((int)$fl['floor'] === 12); @endphp
          <div class="tab-pane fade {{ $isF12 ? 'show active' : '' }}" id="floorPane_{{ $fl['floor'] }}" role="tabpanel">
            {{-- Ley Line Disorder Box --}}
            <div class="abyss-panel-card p-3 mb-3" style="border-left: 4px solid #c084fc !important;">
              <div class="d-flex align-items-start gap-2">
                <i class="bi bi-lightning-charge-fill text-warning mt-1"></i>
                <div>
                  <div class="small fw-bold text-uppercase" style="color: #c084fc; font-size: 0.72rem; letter-spacing: 0.06em;">
                    Ley Line Disorder — Lantai {{ $fl['floor'] }}
                  </div>
                  <div style="color: #f1f5f9; font-size: 0.86rem;">
                    {{ $fl['ley_line_disorder'] ?? 'Tidak ada Ley Line Disorder khusus.' }}
                  </div>
                </div>
              </div>
            </div>

            {{-- Chambers 1 - 3 --}}
            <div class="d-flex flex-column gap-3">
              @foreach($fl['chambers'] ?? [] as $ch)
                <div class="abyss-panel-card overflow-hidden">
                  <div class="px-3 py-2 d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: rgba(10, 13, 24, 0.9); border-bottom: 1px solid rgba(200, 170, 110, 0.2);">
                    <div class="d-flex align-items-center gap-2">
                      <span class="badge bg-warning text-dark fw-bold">Ruang {{ $ch['chamber'] }}</span>
                      <span class="small fw-semibold text-white">Level Musuh: Lv.{{ $ch['monster_level'] ?? $fl['monster_level'] }}</span>
                    </div>
                    <span class="small" style="color: #94a3b8; font-size: 0.76rem;">
                      <i class="bi bi-stopwatch me-1 text-info"></i>{{ $ch['target'] ?? 'Sisa waktu > 180 / 300 / 420 detik' }}
                    </span>
                  </div>

                  <div class="p-3">
                    <div class="row g-3">
                      {{-- Babak 1 (First Half) --}}
                      <div class="col-12 col-md-6">
                        <div class="abyss-half-box h-100">
                          <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom border-secondary border-opacity-25">
                            <span class="fw-bold small" style="color: #38bdf8;">
                              <i class="bi bi-1-circle-fill me-1"></i>Babak 1 (First Half)
                            </span>
                            <span class="badge bg-dark text-info border border-info border-opacity-25" style="font-size: 0.68rem;">Tim 1</span>
                          </div>
                          <div class="d-flex flex-column gap-2">
                            @forelse($ch['first_half'] ?? [] as $m)
                              <div class="abyss-monster-item">
                                @if(!empty($m['icon_url']))
                                  <img src="{{ $m['icon_url'] }}" alt="{{ $m['name'] }}" class="abyss-monster-icon" referrerpolicy="no-referrer" onerror="this.style.display='none'">
                                @else
                                  <div class="abyss-monster-icon-fallback"><i class="bi bi-bug-fill"></i></div>
                                @endif
                                <div class="flex-grow-1">
                                  <div class="fw-semibold text-white small" style="font-size: 0.85rem;">
                                    {{ $m['name'] }}
                                    @if(($m['count'] ?? 1) > 1)
                                      <span class="badge bg-dark border border-secondary text-warning ms-1">x{{ $m['count'] }}</span>
                                    @endif
                                  </div>
                                  @if(!empty($m['note']))
                                    <div class="small mt-1" style="color: #94a3b8; font-size: 0.74rem;">
                                      <i class="bi bi-lightbulb text-warning me-1"></i>{{ $m['note'] }}
                                    </div>
                                  @endif
                                </div>
                              </div>
                            @empty
                              <div class="small text-muted">Belum ada data musuh.</div>
                            @endforelse
                          </div>
                        </div>
                      </div>

                      {{-- Babak 2 (Second Half) --}}
                      <div class="col-12 col-md-6">
                        <div class="abyss-half-box h-100">
                          <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom border-secondary border-opacity-25">
                            <span class="fw-bold small" style="color: #f472b6;">
                              <i class="bi bi-2-circle-fill me-1"></i>Babak 2 (Second Half)
                            </span>
                            <span class="badge bg-dark border border-secondary" style="color: #f472b6; font-size: 0.68rem;">Tim 2</span>
                          </div>
                          <div class="d-flex flex-column gap-2">
                            @forelse($ch['second_half'] ?? [] as $m)
                              <div class="abyss-monster-item">
                                @if(!empty($m['icon_url']))
                                  <img src="{{ $m['icon_url'] }}" alt="{{ $m['name'] }}" class="abyss-monster-icon" referrerpolicy="no-referrer" onerror="this.style.display='none'">
                                @else
                                  <div class="abyss-monster-icon-fallback" style="color: #f472b6;"><i class="bi bi-fire"></i></div>
                                @endif
                                <div class="flex-grow-1">
                                  <div class="fw-semibold text-white small" style="font-size: 0.85rem;">
                                    {{ $m['name'] }}
                                    @if(($m['count'] ?? 1) > 1)
                                      <span class="badge bg-dark border border-secondary text-warning ms-1">x{{ $m['count'] }}</span>
                                    @endif
                                  </div>
                                  @if(!empty($m['note']))
                                    <div class="small mt-1" style="color: #94a3b8; font-size: 0.74rem;">
                                      <i class="bi bi-lightbulb text-warning me-1"></i>{{ $m['note'] }}
                                    </div>
                                  @endif
                                </div>
                              </div>
                            @empty
                              <div class="small text-muted">Belum ada data musuh.</div>
                            @endforelse
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              @endforeach
            </div>
          </div>
        @endforeach
      </div>
    </div>

    {{-- ==================== TAB 2: PROGRES AKUN SAYA (HOYOLAB) ==================== --}}
    <div class="tab-pane fade" id="pane-progress" role="tabpanel">
      @if(!$activeAccount)
        <div class="abyss-panel-card p-5 text-center">
          <i class="bi bi-person-exclamation text-warning" style="font-size: 2.8rem;"></i>
          <h5 class="text-white mt-2">Belum Ada Akun Game Terdaftar</h5>
          <p class="small" style="color: #94a3b8;">Tambahkan akun game beserta cookie HoYoLAB di menu Akun Game terlebih dahulu.</p>
          <a href="{{ route('game-accounts.index') }}" class="btn btn-sm btn-warning text-dark fw-bold">Kelola Akun Game</a>
        </div>
      @else
        {{-- Sub-tab Current vs Previous --}}
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
          <ul class="nav nav-pills gap-2" role="tablist">
            <li class="nav-item">
              <button class="nav-link active abyss-floor-pill" data-bs-toggle="pill" data-bs-target="#recPaneCurrent" type="button">
                Periode Saat Ini @if($currentRecord) ({{ $currentRecord->total_stars }}/36 ★) @endif
              </button>
            </li>
            <li class="nav-item">
              <button class="nav-link abyss-floor-pill" data-bs-toggle="pill" data-bs-target="#recPanePrevious" type="button">
                Periode Sebelumnya @if($previousRecord) ({{ $previousRecord->total_stars }}/36 ★) @endif
              </button>
            </li>
          </ul>

          <button type="button" class="btn btn-sm btn-outline-info btn-sync-both-abyss" data-account-id="{{ $activeAccount->id }}">
            <i class="bi bi-cloud-arrow-down me-1"></i>Sync Periode Aktif & Sebelumnya
          </button>
        </div>

        <div class="tab-content">
          @foreach(['current' => $currentRecord, 'previous' => $previousRecord] as $rKey => $rec)
            <div class="tab-pane fade {{ $rKey === 'current' ? 'show active' : '' }}" id="recPane{{ ucfirst($rKey) }}">
              @if(!$rec)
                <div class="abyss-panel-card p-5 text-center">
                  <i class="bi bi-cloud-slash text-info" style="font-size: 2.5rem; opacity: 0.7;"></i>
                  <h5 class="text-white mt-2">Belum Ada Data Progres ({{ $rKey === 'current' ? 'Periode Saat Ini' : 'Periode Sebelumnya' }})</h5>
                  <p class="small mx-auto mb-3" style="color: #94a3b8; max-width: 480px;">
                    Klik tombol <strong>Sync HoYoLAB</strong> untuk menarik data bintang, rekor damage, dan riwayat tim Spiral Abyss dari akun <strong>{{ $activeAccount->nickname }}</strong>.
                  </p>
                  <button type="button" class="btn btn-sm btn-info text-dark fw-bold btn-sync-single-abyss" data-account-id="{{ $activeAccount->id }}" data-type="{{ $rKey }}">
                    <i class="bi bi-arrow-repeat me-1"></i>Sync Sekarang dari HoYoLAB
                  </button>
                </div>
              @else
                {{-- Top Summary Metrics --}}
                <div class="row g-3 mb-4">
                  <div class="col-6 col-md-3">
                    <div class="abyss-stat-card text-center">
                      <div class="small text-uppercase" style="color: #94a3b8; font-size: 0.7rem;">Total Bintang</div>
                      <div class="font-display fw-bold fs-3" style="color: #fbbf24;">{{ $rec->total_stars }} <span class="fs-6 text-white-50">/ 36 ★</span></div>
                    </div>
                  </div>
                  <div class="col-6 col-md-3">
                    <div class="abyss-stat-card text-center">
                      <div class="small text-uppercase" style="color: #94a3b8; font-size: 0.7rem;">Lantai Terdalam</div>
                      <div class="font-display fw-bold fs-3 text-info">{{ $rec->max_floor }}</div>
                    </div>
                  </div>
                  <div class="col-6 col-md-3">
                    <div class="abyss-stat-card text-center">
                      <div class="small text-uppercase" style="color: #94a3b8; font-size: 0.7rem;">Pertarungan / Menang</div>
                      <div class="font-display fw-bold fs-3 text-white">{{ $rec->total_battles }} <span class="fs-6 text-success">/ {{ $rec->total_wins }}</span></div>
                    </div>
                  </div>
                  <div class="col-6 col-md-3">
                    <div class="abyss-stat-card text-center">
                      <div class="small text-uppercase" style="color: #94a3b8; font-size: 0.7rem;">Terakhir Disinkronkan</div>
                      <div class="fw-bold text-white mt-2 small">{{ $rec->synced_at ? $rec->synced_at->diffForHumans() : '-' }}</div>
                      <div class="small" style="color: #64748b; font-size: 0.7rem;">Season #{{ $rec->season }}</div>
                    </div>
                  </div>
                </div>

                {{-- Battle Records (Strongest Strike, Most Kills, dll) --}}
                @php $ranks = $rec->ranks_data ?? []; @endphp
                @if(!empty($ranks))
                  <div class="abyss-panel-card p-3 mb-4">
                    <h6 class="font-display text-warning small fw-bold text-uppercase mb-3">
                      <i class="bi bi-award-fill me-1"></i>Rekor Pertarungan Terbaik
                    </h6>
                    <div class="row g-2">
                      @php
                        $rankMeta = [
                          'strongest_strike'  => ['label' => 'Serangan Terkuat', 'suffix' => ' DMG', 'color' => '#fbbf24'],
                          'most_kills'        => ['label' => 'Kalahkan Musuh Terbanyak', 'suffix' => ' musuh', 'color' => '#4ade80'],
                          'most_bursts_used'  => ['label' => 'Elemental Burst Terbanyak', 'suffix' => 'x', 'color' => '#c084fc'],
                          'most_skills_used'  => ['label' => 'Elemental Skill Terbanyak', 'suffix' => 'x', 'color' => '#38bdf8'],
                        ];
                      @endphp
                      @foreach($rankMeta as $rkKey => $rkCfg)
                        @if(!empty($ranks[$rkKey][0]))
                          @php $topItem = $ranks[$rkKey][0]; @endphp
                          <div class="col-12 col-sm-6 col-lg-3">
                            <div class="p-2 rounded d-flex align-items-center gap-2" style="background: #0b0e18; border: 1px solid rgba(255,255,255,0.08);">
                              @if(!empty($topItem['icon']))
                                <img src="{{ $topItem['icon'] }}" alt="{{ $topItem['name'] }}" style="width: 42px; height: 42px; border-radius: 50%; object-fit: cover; border: 1px solid {{ $rkCfg['color'] }};" referrerpolicy="no-referrer">
                              @endif
                              <div class="overflow-hidden">
                                <div class="small" style="color: #94a3b8; font-size: 0.68rem;">{{ $rkCfg['label'] }}</div>
                                <div class="fw-bold text-white small text-truncate">{{ $topItem['name'] }}</div>
                                <div class="fw-bold" style="color: {{ $rkCfg['color'] }}; font-size: 0.8rem;">
                                  {{ number_format((int)$topItem['value'], 0, ',', '.') }}{{ $rkCfg['suffix'] }}
                                </div>
                              </div>
                            </div>
                          </div>
                        @endif
                      @endforeach
                    </div>
                  </div>
                @endif

                {{-- Clear History per Floor --}}
                <div class="d-flex flex-column gap-3">
                  @forelse(array_reverse($rec->floors_data ?? []) as $rFl)
                    <div class="abyss-panel-card overflow-hidden">
                      <div class="px-3 py-2 d-flex align-items-center justify-content-between" style="background: rgba(10, 13, 24, 0.9); border-bottom: 1px solid rgba(200, 170, 110, 0.2);">
                        <strong class="text-warning font-display">Lantai {{ $rFl['floor'] }}</strong>
                        <span class="badge bg-dark border border-warning text-warning">{{ $rFl['stars'] }} / {{ $rFl['max_stars'] }} ★</span>
                      </div>
                      <div class="p-3 d-flex flex-column gap-2">
                        @foreach($rFl['chambers'] ?? [] as $rCh)
                          <div class="p-2 rounded" style="background: #0b0e18; border: 1px solid rgba(255,255,255,0.07);">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                              <span class="small fw-bold text-white">Ruang {{ $rCh['chamber'] }}</span>
                              <span class="text-warning small">{{ str_repeat('★', (int)$rCh['stars']) }}{{ str_repeat('☆', max(0, (int)$rCh['max_stars'] - (int)$rCh['stars'])) }}</span>
                            </div>
                            <div class="row g-2">
                              @foreach($rCh['battles'] ?? [] as $bt)
                                <div class="col-12 col-md-6">
                                  <div class="small mb-1" style="color: {{ ($bt['half'] ?? 1) == 1 ? '#38bdf8' : '#f472b6' }}; font-size: 0.72rem; font-weight: 600;">
                                    Babak {{ $bt['half'] ?? 1 }}
                                  </div>
                                  <div class="d-flex flex-wrap gap-2">
                                    @foreach($bt['characters'] ?? [] as $bc)
                                      <div class="d-flex align-items-center gap-1 px-2 py-1 rounded" style="background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08);">
                                        @if(!empty($bc['icon']))
                                          <img src="{{ $bc['icon'] }}" alt="{{ $bc['name'] }}" style="width: 24px; height: 24px; border-radius: 50%; object-fit: cover;" referrerpolicy="no-referrer">
                                        @endif
                                        <span class="small text-white" style="font-size: 0.74rem;">{{ $bc['name'] }}</span>
                                        <span class="small text-warning" style="font-size: 0.68rem;">Lv.{{ $bc['level'] }}</span>
                                      </div>
                                    @endforeach
                                  </div>
                                </div>
                              @endforeach
                            </div>
                          </div>
                        @endforeach
                      </div>
                    </div>
                  @empty
                    <div class="abyss-panel-card p-4 text-center small" style="color: #94a3b8;">
                      Belum ada riwayat lantai yang diselesaikan pada periode ini.
                    </div>
                  @endforelse
                </div>
              @endif
            </div>
          @endforeach
        </div>
      @endif
    </div>

  </div>
</div>

{{-- ==================== MODAL: RACIK 2 TIM COUNTER ABYSS (AI) ==================== --}}
<div class="modal fade" id="modalAbyssAiAdvisor" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content abyss-modal-content">
      <div class="modal-header py-3 px-4" style="background: linear-gradient(135deg, #1b1433, #0e1120); border-bottom: 1px solid rgba(192, 132, 252, 0.35);">
        <div>
          <h5 class="modal-title font-display text-warning mb-0">
            <i class="bi bi-stars me-2" style="color: #c084fc;"></i>AI Spiral Abyss Counter Team Builder
          </h5>
          <div class="small" style="color: #cbd5e1; font-size: 0.78rem;">
            Meracik 2 tim unik (8 karakter berbeda dari inventorimu) khusus untuk meng-counter musuh {{ $schedule->period_name }}.
          </div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4" style="background: #0c0f1a;">
        <div class="row g-2 align-items-end mb-3">
          <div class="col-12 col-md-3">
            <label class="form-label small text-warning fw-bold mb-1">Target Lantai</label>
            <select id="aiAbyssFloorSelect" class="form-select form-select-sm abyss-select">
              <option value="12" selected>Lantai 12 (Endgame)</option>
              <option value="11">Lantai 11</option>
              <option value="10">Lantai 10</option>
              <option value="9">Lantai 9</option>
            </select>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label small text-warning fw-bold mb-1">Catatan Tambahan (Opsional)</label>
            <input type="text" id="aiAbyssCustomNote" class="form-control form-control-sm abyss-input" placeholder="Contoh: Wajib pakai Hu Tao di Babak 2, atau utamakan tim nyaman pakai Shielder...">
          </div>
          <div class="col-12 col-md-3">
            <button type="button" class="btn btn-sm btn-abyss-ai w-100 py-2" id="btnRunAbyssAi">
              <i class="bi bi-magic me-1"></i>Racik 2 Tim Sekarang
            </button>
          </div>
        </div>

        <div id="abyssAiLoading" class="d-none text-center py-5">
          <div class="spinner-border text-warning mb-3" style="width: 3rem; height: 3rem;"></div>
          <h6 class="text-warning font-display">Gemini AI sedang menganalisis musuh Lantai 12 & roster karaktermu...</h6>
          <p class="small mb-0" style="color: #94a3b8;">Menyusun 8 karakter unik (Babak 1 & Babak 2) dengan counter elemen & rotasi terbaik.</p>
        </div>

        <div id="abyssAiResultBox" class="d-none"></div>
      </div>
    </div>
  </div>
</div>

{{-- ==================== MODAL: KELOLA / UPDATE JADWAL ABYSS ==================== --}}
<div class="modal fade" id="modalManageSchedule" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content abyss-modal-content">
      <div class="modal-header py-3 px-4" style="background: #101424; border-bottom: 1px solid rgba(200, 170, 110, 0.3);">
        <h5 class="modal-title font-display text-warning mb-0">
          <i class="bi bi-calendar-event me-2"></i>Kelola / Perbarui Jadwal Spiral Abyss
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4" style="background: #0c0f1a;">
        <div class="p-3 rounded mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: rgba(56, 189, 248, 0.08); border: 1px solid rgba(56, 189, 248, 0.3);">
          <div>
            <div class="fw-bold text-info small">Sinkronisasi Otomatis via Project Amber API</div>
            <div class="small" style="color: #94a3b8; font-size: 0.75rem;">Tarik jadwal & daftar monster terbaru dari server Project Amber (`gi.yatta.moe`).</div>
          </div>
          <button type="button" class="btn btn-sm btn-outline-info" id="btnSyncAmberSchedule">
            <i class="bi bi-cloud-download me-1"></i>Tarik dari Project Amber
          </button>
        </div>

        <form action="{{ route('spiral-abyss.save-schedule') }}" method="POST">
          @csrf
          <input type="hidden" name="schedule_id" value="{{ $schedule->id }}">

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label small text-warning fw-bold">Nama Periode</label>
              <input type="text" name="period_name" class="form-control form-control-sm abyss-input" value="{{ $schedule->period_name }}" required>
            </div>
            <div class="col-md-3">
              <label class="form-label small text-warning fw-bold">Mulai</label>
              <input type="date" name="start_date" class="form-control form-control-sm abyss-input" value="{{ $schedule->start_date?->format('Y-m-d') }}">
            </div>
            <div class="col-md-3">
              <label class="form-label small text-warning fw-bold">Reset / Berakhir</label>
              <input type="date" name="end_date" class="form-control form-control-sm abyss-input" value="{{ $schedule->end_date?->format('Y-m-d') }}">
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label small text-warning fw-bold">Nama Blessing of the Abyssal Moon</label>
            <input type="text" name="blessing_name" class="form-control form-control-sm abyss-input" value="{{ $schedule->blessing_name }}">
          </div>
          <div class="mb-3">
            <label class="form-label small text-warning fw-bold">Deskripsi Blessing</label>
            <textarea name="blessing_desc" rows="2" class="form-control form-control-sm abyss-input">{{ $schedule->blessing_desc }}</textarea>
          </div>

          <hr class="border-secondary opacity-25">
          <h6 class="text-warning small fw-bold mb-2">Lineup Lantai 12 (Pisahkan beberapa musuh dengan koma)</h6>
          <div class="mb-2">
            <label class="form-label small text-white-50">Ley Line Disorder Lantai 12</label>
            <input type="text" name="f12_leyline" class="form-control form-control-sm abyss-input" value="{{ $f12Data['ley_line_disorder'] ?? '' }}">
          </div>
          <div class="row g-2 mb-2">
            <div class="col-md-6">
              <label class="form-label small text-info">Ruang 12-1 Babak 1</label>
              <input type="text" name="f12_c1_first" class="form-control form-control-sm abyss-input" value="{{ $joinNames($f12Chambers[1]['first_half'] ?? []) }}">
            </div>
            <div class="col-md-6">
              <label class="form-label small" style="color: #f472b6;">Ruang 12-1 Babak 2</label>
              <input type="text" name="f12_c1_second" class="form-control form-control-sm abyss-input" value="{{ $joinNames($f12Chambers[1]['second_half'] ?? []) }}">
            </div>
          </div>
          <div class="row g-2 mb-2">
            <div class="col-md-6">
              <label class="form-label small text-info">Ruang 12-2 Babak 1</label>
              <input type="text" name="f12_c2_first" class="form-control form-control-sm abyss-input" value="{{ $joinNames($f12Chambers[2]['first_half'] ?? []) }}">
            </div>
            <div class="col-md-6">
              <label class="form-label small" style="color: #f472b6;">Ruang 12-2 Babak 2</label>
              <input type="text" name="f12_c2_second" class="form-control form-control-sm abyss-input" value="{{ $joinNames($f12Chambers[2]['second_half'] ?? []) }}">
            </div>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-md-6">
              <label class="form-label small text-info">Ruang 12-3 Babak 1</label>
              <input type="text" name="f12_c3_first" class="form-control form-control-sm abyss-input" value="{{ $joinNames($f12Chambers[3]['first_half'] ?? []) }}">
            </div>
            <div class="col-md-6">
              <label class="form-label small" style="color: #f472b6;">Ruang 12-3 Babak 2</label>
              <input type="text" name="f12_c3_second" class="form-control form-control-sm abyss-input" value="{{ $joinNames($f12Chambers[3]['second_half'] ?? []) }}">
            </div>
          </div>

          <div class="d-flex justify-content-end gap-2 pt-2">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-sm btn-warning text-dark fw-bold px-3">
              <i class="bi bi-check-circle me-1"></i>Simpan Jadwal Aktif
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

@push('styles')
<style>
  .abyss-page {
    color: #f8fafc;
  }
  .abyss-panel-card {
    background-color: #131726 !important;
    border: 1px solid rgba(200, 170, 110, 0.25) !important;
    border-radius: 14px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.45);
  }
  .abyss-blessing-card {
    background: linear-gradient(135deg, rgba(88, 28, 135, 0.35) 0%, rgba(19, 23, 38, 0.96) 65%);
    border: 1px solid rgba(192, 132, 252, 0.45);
    border-radius: 14px;
    box-shadow: 0 8px 28px rgba(88, 28, 135, 0.25);
  }
  .abyss-moon-orb {
    width: 54px;
    height: 54px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(192, 132, 252, 0.35) 0%, #131026 80%);
    border: 2px solid #c084fc;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: #fbbf24;
    box-shadow: 0 0 20px rgba(192, 132, 252, 0.45);
  }
  .abyss-main-tab {
    background: rgba(255, 255, 255, 0.04) !important;
    border: 1px solid rgba(255, 255, 255, 0.12) !important;
    color: #cbd5e1 !important;
    font-weight: 600;
    font-size: 0.88rem;
    border-radius: 10px !important;
    padding: 0.55rem 1.15rem;
  }
  .abyss-main-tab.active {
    background: linear-gradient(135deg, #fbbf24, #d97706) !important;
    color: #0b0e17 !important;
    border-color: #fde047 !important;
    font-weight: 700;
  }
  .abyss-floor-pill {
    background: #101424 !important;
    border: 1px solid rgba(255, 255, 255, 0.12) !important;
    color: #cbd5e1 !important;
    font-size: 0.8rem;
    font-weight: 600;
    border-radius: 8px !important;
    padding: 0.4rem 0.9rem;
  }
  .abyss-floor-pill.active {
    background: linear-gradient(135deg, #7e22ce, #4c1d95) !important;
    border-color: #c084fc !important;
    color: #ffffff !important;
    box-shadow: 0 0 14px rgba(168, 85, 247, 0.4);
  }
  .abyss-half-box {
    background: #0c101c;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 10px;
    padding: 0.85rem;
  }
  .abyss-monster-item {
    display: flex;
    align-items: flex-start;
    gap: 0.7rem;
    padding: 0.55rem 0.65rem;
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.06);
    border-radius: 8px;
  }
  .abyss-monster-icon {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    object-fit: cover;
    background: #080b14;
    border: 1px solid rgba(251, 191, 36, 0.35);
    flex-shrink: 0;
  }
  .abyss-monster-icon-fallback {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    background: rgba(56, 189, 248, 0.12);
    border: 1px solid rgba(56, 189, 248, 0.3);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #38bdf8;
    flex-shrink: 0;
  }
  .abyss-stat-card {
    background: #131726;
    border: 1px solid rgba(200, 170, 110, 0.25);
    border-radius: 12px;
    padding: 1rem;
  }
  .abyss-select, .abyss-input {
    background-color: #0c0f1a !important;
    border: 1px solid rgba(200, 170, 110, 0.3) !important;
    color: #f8fafc !important;
    border-radius: 8px;
  }
  .btn-abyss-ai {
    background: linear-gradient(135deg, #7e22ce 0%, #c084fc 50%, #d97706 100%) !important;
    color: #ffffff !important;
    font-weight: 700;
    border: 1px solid rgba(251, 191, 36, 0.5) !important;
    box-shadow: 0 4px 15px rgba(126, 34, 206, 0.35);
  }
  .btn-abyss-ai:hover {
    opacity: 0.94;
    transform: translateY(-1px);
  }
  .abyss-modal-content {
    background: #131726 !important;
    border: 1px solid rgba(200, 170, 110, 0.4) !important;
    border-radius: 14px;
    color: #f8fafc;
  }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const csrfToken = '{{ csrf_token() }}';
  const activeAccountId = '{{ $activeAccount?->id ?? "" }}';

  function triggerHoyoSync(accountId, scheduleType, btnEl) {
    if (!accountId) return;
    const orig = btnEl.innerHTML;
    btnEl.disabled = true;
    btnEl.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span>Menyinkronkan...`;

    fetch('{{ route("spiral-abyss.sync-progress") }}', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrfToken
      },
      body: JSON.stringify({ game_account_id: accountId, schedule_type: scheduleType })
    })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        Swal.fire('Berhasil!', data.message, 'success').then(() => window.location.reload());
      } else {
        Swal.fire('Gagal Sync HoYoLAB', data.message || 'Gagal mengambil data Spiral Abyss.', 'error');
      }
    })
    .catch(() => Swal.fire('Error', 'Gagal menghubungi server.', 'error'))
    .finally(() => {
      btnEl.disabled = false;
      btnEl.innerHTML = orig;
    });
  }

  document.getElementById('btnSyncHoyoAbyss')?.addEventListener('click', function () {
    triggerHoyoSync(this.dataset.accountId, 'current', this);
  });

  document.querySelectorAll('.btn-sync-both-abyss').forEach(btn => {
    btn.addEventListener('click', function () {
      triggerHoyoSync(this.dataset.accountId, 'both', this);
    });
  });

  document.querySelectorAll('.btn-sync-single-abyss').forEach(btn => {
    btn.addEventListener('click', function () {
      triggerHoyoSync(this.dataset.accountId, this.dataset.type || 'current', this);
    });
  });

  // Sync Project Amber Schedule
  document.getElementById('btnSyncAmberSchedule')?.addEventListener('click', function () {
    const btn = this;
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span>Mengambil...`;

    fetch('{{ route("spiral-abyss.sync-amber") }}', {
      method: 'POST',
      headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
    })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        Swal.fire('Berhasil!', data.message, 'success').then(() => window.location.reload());
      } else {
        Swal.fire('Gagal', data.message || 'Gagal mengambil data dari Project Amber.', 'error');
      }
    })
    .catch(() => Swal.fire('Error', 'Gagal menghubungi server.', 'error'))
    .finally(() => {
      btn.disabled = false;
      btn.innerHTML = orig;
    });
  });

  // Open AI Abyss Counter Advisor Modal
  document.getElementById('btnOpenAbyssAiAdvisor')?.addEventListener('click', function () {
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAbyssAiAdvisor')).show();
  });

  document.getElementById('btnRunAbyssAi')?.addEventListener('click', function () {
    if (!activeAccountId) return;
    const btn = this;
    const floor = document.getElementById('aiAbyssFloorSelect').value;
    const customNote = document.getElementById('aiAbyssCustomNote').value.trim();
    const loadingEl = document.getElementById('abyssAiLoading');
    const resultEl = document.getElementById('abyssAiResultBox');

    btn.disabled = true;
    loadingEl.classList.remove('d-none');
    resultEl.classList.add('d-none');

    fetch('{{ route("spiral-abyss.recommend-teams") }}', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrfToken
      },
      body: JSON.stringify({
        game_account_id: activeAccountId,
        floor: parseInt(floor),
        custom_note: customNote || null
      })
    })
    .then(r => r.json())
    .then(res => {
      if (!res.success || !res.data) {
        throw new Error(res.message || 'Gagal meracik tim Spiral Abyss.');
      }
      renderAiResult(res.data, res.model_used, res.floor);
      resultEl.classList.remove('d-none');
    })
    .catch(err => {
      Swal.fire('Gagal Meracik Tim', err.message || 'Terjadi kesalahan saat menghubungi Gemini AI.', 'error');
    })
    .finally(() => {
      btn.disabled = false;
      loadingEl.classList.add('d-none');
    });
  });

  function renderAiResult(data, modelUsed, floor) {
    const box = document.getElementById('abyssAiResultBox');
    const renderTeamCard = (team, label, accentColor) => {
      const membersHtml = (team.members || []).map(m => `
        <div class="col-6 col-sm-3">
          <div class="p-2 rounded text-center h-100 d-flex flex-column align-items-center overflow-hidden" style="background: #0b0e18; border: 1px solid ${m.element_color || '#c8aa6e'}66;">
            ${m.icon_url ? `<img src="${m.icon_url}" alt="${escapeHtml(m.name)}" style="width:46px;height:46px;border-radius:50%;object-fit:cover;border:2px solid ${m.element_color || '#fbbf24'};" class="mb-1 flex-shrink-0">` : ''}
            <div class="fw-bold text-white small text-truncate w-100" title="${escapeHtml(m.name)}">${escapeHtml(m.name)}</div>
            <div class="small text-warning" style="font-size:0.68rem;">Lv.${m.level} C${m.constellation}</div>
            <span class="badge bg-dark border border-secondary text-info mt-1 text-wrap w-100" style="font-size:0.62rem; white-space: normal; word-break: break-word; line-height: 1.3;" title="${escapeHtml(m.role)}">${escapeHtml(m.role)}</span>
          </div>
        </div>
      `).join('');

      const rotHtml = (team.rotation || []).map(r => `<li class="small mb-1" style="color:#e2e8f0;">${escapeHtml(r)}</li>`).join('');

      return `
        <div class="col-12 col-lg-6">
          <div class="p-3 rounded h-100 overflow-hidden" style="background: #131829; border: 1px solid ${accentColor}66;">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
              <span class="badge" style="background:${accentColor}; color:#0b0e17; font-weight:700;">${label}</span>
              <span class="badge bg-dark border border-secondary text-light">${escapeHtml(team.archetype || '')}</span>
            </div>
            <h6 class="font-display text-warning mb-2">${escapeHtml(team.team_name)}</h6>
            <div class="row g-2 mb-3">${membersHtml}</div>
            <div class="small mb-2 p-2 rounded" style="background: rgba(255,255,255,0.03); color: #cbd5e1;">
              <strong class="text-white">Kenapa Efektif:</strong> ${escapeHtml(team.why_it_works)}
            </div>
            <div class="small fw-bold text-warning mb-1">Urutan Rotasi:</div>
            <ol class="ps-3 mb-0">${rotHtml}</ol>
          </div>
        </div>
      `;
    };

    const tipsHtml = (data.chamber_tips || []).map(t => `
      <div class="col-12 col-md-4">
        <div class="p-2 rounded h-100" style="background: #0b0e18; border: 1px solid rgba(255,255,255,0.08);">
          <div class="badge bg-warning text-dark mb-1">Ruang ${floor}-${t.chamber}</div>
          <div class="small" style="color:#cbd5e1; font-size:0.78rem;">${escapeHtml(t.tip)}</div>
        </div>
      </div>
    `).join('');

    box.innerHTML = `
      <div class="p-3 rounded mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: rgba(168,85,247,0.12); border: 1px solid rgba(192,132,252,0.4);">
        <div class="small" style="color:#f1f5f9;"><strong>Strategi Lantai ${floor}:</strong> ${escapeHtml(data.strategy_overview)}</div>
        <span class="badge bg-dark border border-warning text-warning">Model: ${escapeHtml(modelUsed)}</span>
      </div>
      <div class="row g-3 mb-3">
        ${renderTeamCard(data.first_half_team, 'Babak 1 (First Half)', '#38bdf8')}
        ${renderTeamCard(data.second_half_team, 'Babak 2 (Second Half)', '#f472b6')}
      </div>
      <div class="row g-2">${tipsHtml}</div>
    `;
  }

  function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }
});
</script>
@endpush
@endsection
