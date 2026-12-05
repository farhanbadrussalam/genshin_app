@extends('layout.main')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
<style>
    body {
        background-color: #0b0e17;
        overflow-x: hidden;
    }

    .imap-shell {
        display: flex;
        height: calc(100vh - 58px);
        min-height: 540px;
        position: relative;
        background: #0b0e17;
        overflow: hidden;
    }

    /* ── Sidebar ──────────────────────────────────────────────────────────── */
    .imap-sidebar {
        width: 365px;
        min-width: 325px;
        max-width: 92vw;
        background: linear-gradient(180deg, #111626 0%, #0d111d 100%);
        border-right: 1px solid rgba(229, 160, 41, 0.22);
        display: flex;
        flex-direction: column;
        z-index: 500;
        transition: transform 0.25s ease, margin-left 0.25s ease;
    }

    .imap-sidebar.collapsed {
        margin-left: -365px;
    }

    .imap-sidebar-header {
        padding: 0.78rem 0.95rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        background: rgba(15, 20, 35, 0.92);
    }

    .imap-sidebar-body {
        flex: 1;
        overflow-y: auto;
        padding: 0.7rem 0.85rem 1.25rem;
    }

    .imap-sidebar-body::-webkit-scrollbar {
        width: 6px;
    }
    .imap-sidebar-body::-webkit-scrollbar-thumb {
        background: rgba(229, 160, 41, 0.35);
        border-radius: 99px;
    }

    .imap-select {
        background-color: #161d31 !important;
        border: 1px solid rgba(229, 160, 41, 0.3) !important;
        color: #f1f5f9 !important;
        font-size: 0.8rem;
    }

    .imap-select:focus {
        box-shadow: 0 0 0 0.18rem rgba(229, 160, 41, 0.25) !important;
        border-color: #e5a029 !important;
    }

    /* ── Area / Region Pills ──────────────────────────────────────────────── */
    .imap-area-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 0.28rem;
        margin-top: 0.35rem;
    }

    .imap-area-pill {
        font-size: 0.7rem;
        padding: 0.18rem 0.5rem;
        border-radius: 99px;
        border: 1px solid rgba(255, 255, 255, 0.13);
        background: rgba(255, 255, 255, 0.04);
        color: #cbd5e1;
        cursor: pointer;
        transition: all 0.15s ease;
        text-decoration: none;
    }

    .imap-area-pill:hover {
        border-color: rgba(229, 160, 41, 0.5);
        color: #fff;
        background: rgba(229, 160, 41, 0.12);
    }

    .imap-area-pill.active {
        background: rgba(229, 160, 41, 0.24);
        border-color: #e5a029;
        color: #ffd700;
        font-weight: 600;
    }

    .imap-tab-btn {
        font-size: 0.76rem;
        padding: 0.32rem 0.55rem;
        border-radius: 8px;
        border: 1px solid rgba(255, 255, 255, 0.12);
        background: rgba(255, 255, 255, 0.04);
        color: #cbd5e1;
        transition: all 0.18s ease;
    }

    .imap-tab-btn.active {
        background: rgba(229, 160, 41, 0.2);
        border-color: #e5a029;
        color: #ffd700;
        font-weight: 600;
    }

    /* ── Category Tree ────────────────────────────────────────────────────── */
    .imap-cat-group {
        background: rgba(255, 255, 255, 0.025);
        border: 1px solid rgba(255, 255, 255, 0.07);
        border-radius: 10px;
        margin-bottom: 0.55rem;
        overflow: hidden;
    }

    .imap-cat-group-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.48rem 0.68rem;
        cursor: pointer;
        user-select: none;
        background: rgba(255, 255, 255, 0.03);
        transition: background 0.15s ease;
    }

    .imap-cat-group-header:hover {
        background: rgba(229, 160, 41, 0.08);
    }

    .imap-group-select-btn {
        font-size: 0.66rem;
        padding: 0.12rem 0.42rem;
        border-radius: 6px;
        border: 1px solid rgba(255, 255, 255, 0.16);
        background: rgba(255, 255, 255, 0.05);
        color: #cbd5e1;
        cursor: pointer;
        transition: all 0.15s ease;
        white-space: nowrap;
    }

    .imap-group-select-btn:hover {
        border-color: #e5a029;
        color: #ffd700;
        background: rgba(229, 160, 41, 0.15);
    }

    .imap-group-select-btn.all-active {
        background: rgba(229, 160, 41, 0.26);
        border-color: #e5a029;
        color: #ffd700;
        font-weight: 600;
    }

    .imap-group-select-btn.partial-active {
        border-color: rgba(229, 160, 41, 0.55);
        color: #fde68a;
    }

    .imap-bulk-done-btn {
        font-size: 0.72rem;
        width: 22px;
        height: 22px;
        padding: 0;
        border-radius: 6px;
        border: 1px solid rgba(34, 197, 94, 0.35);
        background: rgba(34, 197, 94, 0.08);
        color: #86efac;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
        transition: all 0.15s ease;
    }

    .imap-bulk-done-btn:hover {
        background: rgba(34, 197, 94, 0.25);
        border-color: #22c55e;
        color: #fff;
        transform: scale(1.06);
    }

    .imap-bulk-done-btn.is-complete {
        background: rgba(34, 197, 94, 0.28);
        border-color: #22c55e;
        color: #4ade80;
    }

    .imap-cat-group-title {
        font-size: 0.8rem;
        font-weight: 600;
        color: #f8fafc;
        display: flex;
        align-items: center;
        gap: 0.45rem;
    }

    .imap-cat-children {
        padding: 0.38rem 0.42rem 0.48rem;
        display: grid;
        grid-template-columns: 1fr;
        gap: 0.28rem;
    }

    .imap-cat-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.45rem;
        padding: 0.36rem 0.52rem;
        border-radius: 8px;
        border: 1px solid transparent;
        background: rgba(15, 23, 42, 0.55);
        color: #cbd5e1;
        cursor: pointer;
        font-size: 0.77rem;
        transition: all 0.15s ease;
        text-align: left;
        width: 100%;
    }

    .imap-cat-item:hover {
        background: rgba(30, 41, 59, 0.9);
        border-color: rgba(229, 160, 41, 0.35);
    }

    .imap-cat-item.active {
        background: rgba(229, 160, 41, 0.16);
        border-color: #e5a029;
        color: #fff;
    }

    .imap-cat-icon {
        width: 22px;
        height: 22px;
        object-fit: contain;
        flex-shrink: 0;
        border-radius: 4px;
        background: rgba(0, 0, 0, 0.28);
        padding: 1px;
    }

    .imap-cat-badge {
        font-size: 0.69rem;
        padding: 0.12rem 0.42rem;
        border-radius: 99px;
        background: rgba(255, 255, 255, 0.08);
        color: #94a3b8;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .imap-cat-item.active .imap-cat-badge {
        background: rgba(229, 160, 41, 0.25);
        color: #ffd700;
    }

    .imap-cat-badge.complete {
        background: rgba(34, 197, 94, 0.22) !important;
        color: #4ade80 !important;
    }

    /* ── Map Canvas ───────────────────────────────────────────────────────── */
    .imap-canvas-wrap {
        flex: 1;
        position: relative;
        background: #0c1220;
    }

    #leaflet-map {
        width: 100%;
        height: 100%;
        background: #0c1220;
    }

    .imap-top-controls {
        position: absolute;
        top: 12px;
        left: 12px;
        z-index: 600;
        display: flex;
        align-items: center;
        gap: 0.45rem;
    }

    .imap-toggle-sidebar-btn {
        background: rgba(15, 20, 35, 0.92);
        border: 1px solid rgba(229, 160, 41, 0.45);
        color: #ffd700;
        border-radius: 10px;
        padding: 0.4rem 0.65rem;
        font-size: 0.82rem;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.45);
    }

    .imap-multi-btn {
        background: rgba(15, 20, 35, 0.92);
        border: 1px solid rgba(56, 189, 248, 0.45);
        color: #7dd3fc;
        border-radius: 10px;
        padding: 0.4rem 0.7rem;
        font-size: 0.82rem;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.45);
        transition: all 0.16s ease;
    }

    .imap-multi-btn.active {
        background: #0284c7;
        border-color: #38bdf8;
        color: #fff;
        font-weight: 600;
        box-shadow: 0 0 18px rgba(56, 189, 248, 0.55);
    }

    .imap-multi-bar {
        position: absolute;
        left: 50%;
        bottom: 18px;
        transform: translateX(-50%);
        z-index: 650;
        background: rgba(15, 22, 38, 0.96);
        border: 1px solid rgba(56, 189, 248, 0.55);
        border-radius: 14px;
        padding: 0.55rem 0.9rem;
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.7);
        backdrop-filter: blur(8px);
        display: none;
        align-items: center;
        gap: 0.65rem;
        flex-wrap: wrap;
        max-width: 94%;
    }

    .imap-multi-bar.open {
        display: flex;
    }

    .imap-pin.is-multi-selected {
        opacity: 1 !important;
        filter: none !important;
        border-color: #38bdf8 !important;
        box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.45), 0 0 14px rgba(56, 189, 248, 0.85) !important;
        transform: scale(1.14);
    }

    .imap-pin.is-multi-selected::before {
        content: '✓';
        position: absolute;
        left: -5px;
        top: -5px;
        width: 15px;
        height: 15px;
        border-radius: 50%;
        background: #38bdf8;
        color: #082f49;
        font-size: 9px;
        font-weight: 900;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #0f172a;
    }

    .imap-floating-status {
        position: absolute;
        top: 12px;
        right: 12px;
        z-index: 600;
        background: rgba(15, 20, 35, 0.88);
        border: 1px solid rgba(255, 255, 255, 0.12);
        color: #e2e8f0;
        border-radius: 10px;
        padding: 0.35rem 0.75rem;
        font-size: 0.76rem;
        backdrop-filter: blur(6px);
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    /* ── Custom Markers & Region Labels ───────────────────────────────────── */
    .imap-pin {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: rgba(15, 23, 42, 0.88);
        border: 2px solid #e5a029;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.65);
        position: relative;
        transition: transform 0.14s ease, opacity 0.14s ease;
    }

    .imap-pin:hover {
        transform: scale(1.18);
        border-color: #ffd700;
        z-index: 9999 !important;
    }

    .imap-pin img {
        width: 22px;
        height: 22px;
        object-fit: contain;
        pointer-events: none;
    }

    .imap-pin.is-found {
        opacity: 0.38;
        border-color: #22c55e;
        filter: grayscale(30%);
    }

    .imap-pin.is-found::after {
        content: '✓';
        position: absolute;
        right: -4px;
        bottom: -4px;
        width: 14px;
        height: 14px;
        border-radius: 50%;
        background: #22c55e;
        color: #052e16;
        font-size: 9px;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #0f172a;
    }

    .imap-anchor-parent {
        color: #fff8dc;
        font-weight: 700;
        font-size: 13px;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        text-shadow: 0 2px 6px rgba(0, 0, 0, 0.95), 0 0 2px #000;
        white-space: nowrap;
        pointer-events: none;
        transform: translate(-50%, -50%);
    }

    .imap-anchor-child {
        color: rgba(241, 245, 249, 0.88);
        font-weight: 600;
        font-size: 11px;
        text-shadow: 0 1px 5px rgba(0, 0, 0, 0.95), 0 0 2px #000;
        white-space: nowrap;
        pointer-events: none;
        transform: translate(-50%, -50%);
    }

    /* ── Leaflet Popup Dark Theme ─────────────────────────────────────────── */
    .leaflet-popup-content-wrapper {
        background: #13192b;
        color: #f1f5f9;
        border: 1px solid rgba(229, 160, 41, 0.42);
        border-radius: 12px;
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.65);
    }

    .leaflet-popup-tip {
        background: #13192b;
        border: 1px solid rgba(229, 160, 41, 0.42);
    }

    .leaflet-popup-close-button {
        color: #94a3b8 !important;
        padding: 6px 8px 0 0 !important;
    }

    .imap-popup-box {
        width: 280px;
        max-width: 78vw;
    }

    .imap-popup-img-wrap {
        position: relative;
        margin: 0.5rem 0;
        border-radius: 8px;
        overflow: hidden;
        border: 1px solid rgba(255, 255, 255, 0.12);
        background: #0b0f1b;
        cursor: zoom-in;
    }

    .imap-popup-img-wrap img {
        width: 100%;
        max-height: 175px;
        object-fit: cover;
        display: block;
    }

    .imap-popup-img-hint {
        position: absolute;
        right: 6px;
        bottom: 6px;
        background: rgba(0, 0, 0, 0.72);
        color: #ffd700;
        font-size: 0.68rem;
        padding: 2px 6px;
        border-radius: 6px;
    }

    /* ── Lightbox Modal ───────────────────────────────────────────────────── */
    .imap-lightbox {
        position: fixed;
        inset: 0;
        background: rgba(5, 8, 16, 0.92);
        z-index: 9999;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 1.5rem;
        cursor: zoom-out;
    }

    .imap-lightbox.open {
        display: flex;
    }

    .imap-lightbox img {
        max-width: 94vw;
        max-height: 90vh;
        border-radius: 10px;
        border: 2px solid rgba(229, 160, 41, 0.55);
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.85);
    }

    @media (max-width: 991.98px) {
        .imap-sidebar {
            position: absolute;
            top: 0;
            bottom: 0;
            left: 0;
            box-shadow: 8px 0 28px rgba(0, 0, 0, 0.65);
        }
        .imap-sidebar.collapsed {
            margin-left: 0;
            transform: translateX(-105%);
        }
    }
</style>
@endpush

@section('content')
@include('layout.header')

<div class="imap-shell">
    {{-- ── SIDEBAR KIRI ─────────────────────────────────────────────────── --}}
    <aside id="imapSidebar" class="imap-sidebar">
        <div class="imap-sidebar-header">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-compass-fill text-warning fs-5"></i>
                    <div>
                        <div class="fw-bold text-light" style="font-size: 0.9rem; line-height: 1.15;">Peta Interaktif</div>
                        <div class="text-secondary" style="font-size: 0.68rem;">HoYoLAB Official v2 • Fokus Eksplorasi</div>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary d-lg-none" id="btnCloseSidebarMobile" title="Tutup Sidebar">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            {{-- Selector Akun Game --}}
            <div class="mb-2">
                <label class="form-label text-secondary mb-1" style="font-size: 0.69rem;">
                    <i class="bi bi-person-badge me-1 text-warning"></i>Akun Game (Penyimpanan Progres &amp; Filter)
                </label>
                @if($accounts->isNotEmpty())
                    <select id="accountSelector" class="form-select form-select-sm imap-select">
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ $activeAccount && $activeAccount->id === $acc->id ? 'selected' : '' }}>
                                {{ $acc->nickname ?: 'UID ' . $acc->uid }} ({{ $acc->uid }})
                            </option>
                        @endforeach
                    </select>
                @else
                    <div class="alert alert-warning py-1 px-2 mb-0 d-flex align-items-center justify-content-between" style="font-size: 0.74rem;">
                        <span>Belum ada Akun Game.</span>
                        <a href="{{ route('game-accounts.index') }}" class="btn btn-xs btn-warning py-0 px-2 fw-semibold" style="font-size: 0.7rem;">Tambah</a>
                    </div>
                @endif
            </div>

            {{-- Selector Peta + Tombol Sync --}}
            <div class="d-flex gap-1 align-items-end mb-2">
                <div class="flex-grow-1">
                    <label class="form-label text-secondary mb-1" style="font-size: 0.69rem;">
                        <i class="bi bi-globe-asia-australia me-1 text-info"></i>Peta Utama
                    </label>
                    <select id="mapSelector" class="form-select form-select-sm imap-select">
                        @foreach($supportedMaps as $mId => $mLabel)
                            @php
                                $syncedRegion = $regions->firstWhere('hoyolab_map_id', $mId);
                            @endphp
                            <option value="{{ $mId }}"
                                    data-synced="{{ $syncedRegion ? '1' : '0' }}"
                                    {{ $activeRegion && $activeRegion->hoyolab_map_id === $mId ? 'selected' : '' }}>
                                {{ $syncedRegion ? $syncedRegion->name : $mLabel . ' (Belum di-Sync)' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="button" id="btnSyncMap" class="btn btn-sm btn-warning fw-semibold px-2" style="height: 31px;" title="Sync / Update data terbaru dari HoYoLAB">
                    <i class="bi bi-arrow-repeat"></i>
                </button>
            </div>

            {{-- Selector Wilayah Teyvat (Mondstadt, Liyue, Inazuma, Sumeru, Fontaine, Natlan, Nod-Krai, Snezhnaya) --}}
            @if(!empty($areasList) && count($areasList) > 1)
                <div class="mb-2">
                    <label class="form-label text-secondary mb-1 d-flex justify-content-between align-items-center" style="font-size: 0.69rem;">
                        <span><i class="bi bi-signpost-split-fill me-1 text-warning"></i>Pilih Wilayah</span>
                        @if($activeArea)
                            <span class="text-warning fw-semibold">{{ $activeArea['name'] }}</span>
                        @else
                            <span class="text-info">Semua Wilayah</span>
                        @endif
                    </label>
                    <select id="areaSelector" class="form-select form-select-sm imap-select">
                        <option value="0" {{ $selectedAreaId === null ? 'selected' : '' }}>Semua Wilayah ({{ $activeRegion?->name_en ?? 'Teyvat' }})</option>
                        @foreach($areasList as $area)
                            <option value="{{ $area['area_id'] }}" {{ $selectedAreaId === (int) $area['area_id'] ? 'selected' : '' }}>
                                {{ $area['name'] }}
                            </option>
                        @endforeach
                    </select>
                    <div class="imap-area-pills">
                        <button type="button"
                                class="imap-area-pill {{ $selectedAreaId === null ? 'active' : '' }}"
                                data-pick-area="0">Semua</button>
                        @foreach($areasList as $area)
                            <button type="button"
                                    class="imap-area-pill {{ $selectedAreaId === (int) $area['area_id'] ? 'active' : '' }}"
                                    data-pick-area="{{ $area['area_id'] }}">{{ $area['name'] }}</button>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Progress Bar Eksplorasi --}}
            @if($activeRegion)
                @php
                    $expPct = $totalExpMarkers > 0 ? round(($totalExpFound / $totalExpMarkers) * 100, 1) : 0;
                @endphp
                <div class="p-2 rounded-3 mb-2" style="background: rgba(229, 160, 41, 0.08); border: 1px solid rgba(229, 160, 41, 0.22);">
                    <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 0.72rem;">
                        <span class="text-warning fw-semibold">
                            <i class="bi bi-trophy-fill me-1"></i>Eksplorasi{{ $activeArea ? ' — ' . $activeArea['name'] : '' }}
                        </span>
                        <span class="text-light fw-bold" id="expSummaryText">{{ number_format($totalExpFound) }} / {{ number_format($totalExpMarkers) }} ({{ $expPct }}%)</span>
                    </div>
                    <div class="progress" style="height: 6px; background: rgba(255,255,255,0.1);">
                        <div id="expProgressBar" class="progress-bar bg-warning" role="progressbar" style="width: {{ $expPct }}%"></div>
                    </div>

                    {{-- Estimasi Sisa Mora & Primogem (Real-Time sesuai Wilayah Aktif) --}}
                    <div class="mt-2 pt-2 border-top border-warning border-opacity-25">
                        <div class="d-flex justify-content-between align-items-center gap-1" style="font-size: 0.71rem;">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="text-warning" title="Estimasi sisa Mora dari Chest & Peti Mora yang belum diambil">
                                    <i class="bi bi-coin me-1"></i><strong id="estMoraText">~0</strong> <span class="text-secondary">Mora</span>
                                </span>
                                <span class="text-info" title="Estimasi sisa Primogem dari Peti Harta Karun yang belum diambil">
                                    <i class="bi bi-stars me-1"></i><strong id="estPrimoText">~0</strong> <span class="text-secondary">Primo</span>
                                </span>
                            </div>
                            <button type="button" id="btnToggleRewardDetail" class="btn btn-link btn-sm text-secondary p-0 text-decoration-none" style="font-size: 0.68rem;">
                                Rincian <i class="bi bi-chevron-down" id="rewardDetailChevron"></i>
                            </button>
                        </div>
                        <div id="rewardDetailBox" class="mt-1 pt-1 border-top border-secondary border-opacity-25 text-secondary" style="font-size: 0.68rem; display: none; line-height: 1.5;">
                            <div class="d-flex justify-content-between">
                                <span>Peti Harta Karun (<span id="estChestRemain">0</span> sisa):</span>
                                <span class="text-light" id="estChestMora">~0 Mora</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Peti Mora (<span id="estMoraBoxRemain">0</span> sisa):</span>
                                <span class="text-light" id="estMoraBoxMora">~0 Mora</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Rentang Total Mora:</span>
                                <span class="text-warning" id="estMoraRange">0 – 0</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Tab Mode & Search --}}
            <div class="d-flex gap-1 mb-2">
                <button type="button" class="imap-tab-btn active flex-fill" data-mode="exploration">
                    <i class="bi bi-gem me-1"></i>Eksplorasi
                </button>
                <button type="button" class="imap-tab-btn flex-fill" data-mode="all">
                    <i class="bi bi-grid me-1"></i>Semua
                </button>
            </div>

            <div class="input-group input-group-sm mb-2">
                <span class="input-group-text bg-dark border-secondary text-secondary"><i class="bi bi-search"></i></span>
                <input type="text" id="categorySearch" class="form-control imap-select" placeholder="Cari Oculus, Chest, Puzzle, Seelie...">
            </div>

            {{-- Quick Toggles --}}
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2" style="font-size: 0.73rem;">
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" id="toggleHideFound">
                    <label class="form-check-label text-light" for="toggleHideFound">Sembunyikan Ditemukan</label>
                </div>
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" id="toggleAnchors" checked>
                    <label class="form-check-label text-light" for="toggleAnchors">Nama Wilayah</label>
                </div>
            </div>

            {{-- Footer Filter: Counter + Pilih Semua + Simpan Filter + Bersihkan --}}
            <div class="d-flex flex-wrap justify-content-between align-items-center mt-2 pt-2 border-top border-secondary border-opacity-25 gap-1" style="font-size: 0.72rem;">
                <span class="text-secondary">
                    Aktif: <strong id="activeFilterCount" class="text-warning">0</strong>
                    <span id="savePrefBadge" class="ms-1 text-success" style="font-size: 0.67rem; display: none;">• Tersimpan ✓</span>
                </span>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" id="btnSelectAllFilters" class="btn btn-outline-info btn-sm py-0 px-2" style="font-size: 0.69rem;" title="Pilih semua kategori filter yang sedang tampil">
                        <i class="bi bi-check2-all me-1"></i>Pilih Semua
                    </button>
                    @if($activeAccount && $activeRegion)
                        <button type="button" id="btnSaveFilters" class="btn btn-outline-warning btn-sm py-0 px-2" style="font-size: 0.69rem;" title="Simpan filter & wilayah ke akun agar otomatis aktif saat dibuka lagi">
                            <i class="bi bi-bookmark-check-fill me-1"></i>Simpan
                        </button>
                    @endif
                    <button type="button" id="btnClearFilters" class="btn btn-link btn-sm text-danger p-0 text-decoration-none" style="font-size: 0.71rem;">
                        <i class="bi bi-trash3 me-1"></i>Bersihkan
                    </button>
                </div>
            </div>
        </div>

        {{-- Daftar Kategori --}}
        <div class="imap-sidebar-body" id="categoryTreeContainer">
            @if(!$activeRegion)
                <div class="text-center py-4 px-2">
                    <i class="bi bi-cloud-download text-warning" style="font-size: 2.2rem;"></i>
                    <p class="text-light fw-semibold mt-2 mb-1">Data Peta Belum Disinkronkan</p>
                    <p class="text-secondary small mb-3">Klik tombol Sync di bawah untuk mengunduh peta &amp; marker terbaru dari HoYoLAB Public API.</p>
                    <button type="button" class="btn btn-warning btn-sm fw-semibold" id="btnSyncFirstTime">
                        <i class="bi bi-arrow-repeat me-1"></i>Sync Peta Teyvat Sekarang
                    </button>
                </div>
            @else
                @foreach($categoryTree as $group)
                    <div class="imap-cat-group"
                         data-group-exploration="{{ $group['is_exploration'] ? '1' : '0' }}"
                         data-group-id="{{ $group['label_id'] }}">
                        <div class="imap-cat-group-header" data-toggle-group="{{ $group['label_id'] }}">
                            <div class="imap-cat-group-title text-truncate">
                                <i class="bi bi-chevron-down small text-warning group-chevron"></i>
                                <span class="text-truncate">{{ $group['name'] }}</span>
                            </div>
                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                @if($activeAccount)
                                    @php
                                        $groupDone = $group['marker_count'] > 0 && $group['found_count'] >= $group['marker_count'];
                                    @endphp
                                    <button type="button"
                                            class="imap-bulk-done-btn {{ $groupDone ? 'is-complete' : '' }}"
                                            data-bulk-group="{{ $group['label_id'] }}"
                                            data-bulk-title="{{ $group['name'] }}"
                                            title="{{ $groupDone ? 'Reset semua marker di grup ini ke belum selesai' : 'Tandai semua marker di grup ini sudah selesai' }}">
                                        <i class="bi {{ $groupDone ? 'bi-check-circle-fill' : 'bi-check2-circle' }}"></i>
                                    </button>
                                @endif
                                <button type="button"
                                        class="imap-group-select-btn"
                                        data-select-group="{{ $group['label_id'] }}"
                                        title="Pilih / batal pilih semua di {{ $group['name'] }}">
                                    Semua
                                </button>
                                <span class="imap-cat-badge {{ ($group['marker_count'] > 0 && $group['found_count'] >= $group['marker_count']) ? 'complete' : '' }}" data-group-badge="{{ $group['label_id'] }}">{{ $group['found_count'] }}/{{ $group['marker_count'] }}</span>
                            </div>
                        </div>
                        <div class="imap-cat-children" data-group-body="{{ $group['label_id'] }}">
                            @foreach($group['children'] as $child)
                                @php
                                    $isDone = $child['marker_count'] > 0 && $child['found_count'] >= $child['marker_count'];
                                @endphp
                                <div role="button"
                                     tabindex="0"
                                     class="imap-cat-item"
                                     data-group-parent="{{ $group['label_id'] }}"
                                     data-label-id="{{ $child['label_id'] }}"
                                     data-label-name="{{ strtolower($child['name']) }}"
                                     data-label-title="{{ $child['name'] }}"
                                     data-label-icon="{{ $child['icon_url'] }}"
                                     data-is-exploration="{{ $child['is_exploration'] ? '1' : '0' }}"
                                     data-total="{{ $child['marker_count'] }}"
                                     data-found="{{ $child['found_count'] }}">
                                    <span class="d-flex align-items-center gap-2 text-truncate">
                                        @if($child['icon_url'])
                                            <img src="{{ $child['icon_url'] }}" alt="" class="imap-cat-icon" loading="lazy">
                                        @else
                                            <i class="bi bi-geo-alt-fill text-warning"></i>
                                        @endif
                                        <span class="text-truncate">{{ $child['name'] }}</span>
                                    </span>
                                    <span class="d-flex align-items-center gap-1 flex-shrink-0">
                                        @if($activeAccount)
                                            <button type="button"
                                                    class="imap-bulk-done-btn {{ $isDone ? 'is-complete' : '' }}"
                                                    data-bulk-item="{{ $child['label_id'] }}"
                                                    data-bulk-title="{{ $child['name'] }}"
                                                    title="{{ $isDone ? 'Reset item ini ke belum selesai' : 'Tandai semua ' . $child['name'] . ' sudah selesai' }}">
                                                <i class="bi {{ $isDone ? 'bi-check-circle-fill' : 'bi-check2-circle' }}"></i>
                                            </button>
                                        @endif
                                        <span class="imap-cat-badge {{ $isDone ? 'complete' : '' }}" data-badge-label="{{ $child['label_id'] }}">
                                            {{ $child['found_count'] }}/{{ $child['marker_count'] }}
                                        </span>
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </aside>

    {{-- ── CANVAS PETA LEAFLET ─────────────────────────────────────────── --}}
    <main class="imap-canvas-wrap">
        <div class="imap-top-controls">
            <button type="button" class="imap-toggle-sidebar-btn" id="btnToggleSidebar" title="Buka / Tutup Panel Filter">
                <i class="bi bi-layout-sidebar-inset me-1"></i>Filter
            </button>
            @if($activeAccount && $activeRegion)
                <button type="button" class="imap-multi-btn" id="btnToggleMultiSelect" title="Aktifkan Mode Multi Tandai untuk memilih banyak pin sekaligus">
                    <i class="bi bi-ui-checks-grid me-1"></i>Multi Tandai
                </button>
            @endif
        </div>

        <div class="imap-floating-status" id="mapStatusPill">
            <i class="bi bi-geo-alt-fill text-warning"></i>
            <span id="mapStatusText">Pilih kategori di kiri untuk menampilkan marker</span>
        </div>

        {{-- Floating Action Bar untuk Mode Multi Tandai --}}
        @if($activeAccount && $activeRegion)
            <div class="imap-multi-bar" id="multiSelectBar">
                <div class="d-flex align-items-center gap-2 text-light" style="font-size: 0.8rem;">
                    <i class="bi bi-ui-checks-grid text-info"></i>
                    <span>Terpilih: <strong id="multiSelectedCount" class="text-info">0</strong> titik</span>
                </div>
                <div class="d-flex align-items-center gap-1">
                    <button type="button" id="btnMultiMarkDone" class="btn btn-success btn-sm fw-semibold py-1 px-2" style="font-size: 0.76rem;" disabled>
                        <i class="bi bi-check-circle-fill me-1"></i>Tandai Selesai
                    </button>
                    <button type="button" id="btnMultiMarkUndone" class="btn btn-outline-danger btn-sm fw-semibold py-1 px-2" style="font-size: 0.76rem;" disabled>
                        <i class="bi bi-x-circle me-1"></i>Reset
                    </button>
                    <button type="button" id="btnMultiCancel" class="btn btn-outline-secondary btn-sm py-1 px-2" style="font-size: 0.76rem;">
                        Keluar
                    </button>
                </div>
            </div>
        @endif

        <div id="leaflet-map"></div>
    </main>
</div>

{{-- Lightbox Fullscreen untuk Zoom Gambar Panduan Puzzle/Chest --}}
<div id="imapLightbox" class="imap-lightbox" title="Klik di mana saja untuk menutup">
    <img id="imapLightboxImg" src="" alt="Panduan Lokasi">
</div>
@endsection

@push('scripts')
@php
    $activeRegionPayload = $activeRegion ? [
        'id'             => $activeRegion->id,
        'hoyolab_map_id' => $activeRegion->hoyolab_map_id,
        'map_version'    => $activeRegion->map_version,
        'name'           => $activeRegion->name,
        'total_width'    => $activeRegion->total_width,
        'total_height'   => $activeRegion->total_height,
        'origin_x'       => $activeRegion->origin_x,
        'origin_y'       => $activeRegion->origin_y,
        'min_zoom'       => $activeRegion->min_zoom ?? -4,
        'max_zoom'       => $activeRegion->max_zoom ?? 0,
        'slices'         => $activeRegion->slices_json ?? [],
        'anchors'        => $activeRegion->anchors_json ?? [],
        'areas'          => $activeRegion->areas_json ?? [],
    ] : null;

    $savedPrefPayload = $savedPreference ? [
        'selected_area_id' => $savedPreference->selected_area_id,
        'active_label_ids' => $savedPreference->active_label_ids ?? [],
        'tab_mode'         => $savedPreference->tab_mode ?? 'exploration',
        'hide_found'       => (bool) $savedPreference->hide_found,
        'show_anchors'     => (bool) $savedPreference->show_anchors,
    ] : null;
@endphp
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
(function () {
    'use strict';

    const EMPTY_TILE = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

    const CONFIG = {
        csrfToken: @json(csrf_token()),
        activeAccountId: @json($activeAccount?->id),
        activeRegion: @json($activeRegionPayload),
        selectedAreaId: @json($selectedAreaId),
        activeArea: @json($activeArea),
        savedPreference: @json($savedPrefPayload),
        totalExpMarkers: @json($totalExpMarkers),
        totalExpFound: @json($totalExpFound),
        routes: {
            index: @json(route('interactive-map.index')),
            markers: @json(route('interactive-map.markers')),
            pointDetailBase: @json(url('interactive-map/point')),
            toggleFound: @json(route('interactive-map.toggle-found')),
            bulkFound: @json(route('interactive-map.bulk-found')),
            bulkPoints: @json(route('interactive-map.bulk-points')),
            savePreferences: @json(route('interactive-map.save-preferences')),
            sync: @json(route('interactive-map.sync')),
        }
    };

    const STORAGE_KEY_LABELS = CONFIG.activeRegion
        ? `genshin_imap_labels_${CONFIG.activeAccountId || 0}_${CONFIG.activeRegion.hoyolab_map_id}`
        : 'genshin_imap_labels_2';

    // State
    let map = null;
    let markerLayer = null;
    let anchorLayer = null;
    let activeLabels = new Set();
    let labelMeta = {}; // label_id -> { title, icon, total, found, isExploration }
    let loadedMarkers = [];
    let renderedMarkerMap = new Map(); // point_id -> { marker, found, selected }
    let multiSelectMode = false;
    let multiSelectedPoints = new Set();
    let currentTabMode = CONFIG.savedPreference?.tab_mode || 'exploration';
    let hideFound = Boolean(CONFIG.savedPreference?.hide_found ?? false);
    let showAnchors = CONFIG.savedPreference ? Boolean(CONFIG.savedPreference.show_anchors) : true;
    let isV2TileMode = Boolean(CONFIG.activeRegion?.map_version);
    let saveTimer = null;

    // ── Helper UI ──────────────────────────────────────────────────────────
    const sidebarEl       = document.getElementById('imapSidebar');
    const statusTextEl    = document.getElementById('mapStatusText');
    const activeCountEl   = document.getElementById('activeFilterCount');
    const savePrefBadgeEl = document.getElementById('savePrefBadge');
    const searchInputEl   = document.getElementById('categorySearch');
    const toggleHideEl    = document.getElementById('toggleHideFound');
    const toggleAnchorsEl = document.getElementById('toggleAnchors');
    const lightboxEl      = document.getElementById('imapLightbox');
    const lightboxImgEl   = document.getElementById('imapLightboxImg');

    function setStatus(text, isLoading = false) {
        if (!statusTextEl) return;
        statusTextEl.innerHTML = isLoading
            ? `<span class="spinner-border spinner-border-sm text-warning me-1"></span>${text}`
            : text;
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // Lightbox events
    if (lightboxEl) {
        lightboxEl.addEventListener('click', () => lightboxEl.classList.remove('open'));
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') lightboxEl.classList.remove('open');
        });
    }

    window.openImapLightbox = function (imgUrl) {
        if (!imgUrl || !lightboxEl || !lightboxImgEl) return;
        lightboxImgEl.src = imgUrl;
        lightboxEl.classList.add('open');
    };

    // ── Simpan Preferensi Filter ke Database (+ localStorage fallback) ─────
    function scheduleSavePreferences(showToast = false) {
        try {
            localStorage.setItem(STORAGE_KEY_LABELS, JSON.stringify(Array.from(activeLabels)));
        } catch (_) {}

        if (activeCountEl) activeCountEl.textContent = String(activeLabels.size);

        if (!CONFIG.activeAccountId || !CONFIG.activeRegion) return;

        if (saveTimer) clearTimeout(saveTimer);
        saveTimer = setTimeout(() => persistPreferencesToServer(showToast), showToast ? 10 : 550);
    }

    async function persistPreferencesToServer(showToast = false, overrideAreaId = undefined) {
        if (!CONFIG.activeAccountId || !CONFIG.activeRegion) return;

        const areaIdToSave = overrideAreaId !== undefined ? overrideAreaId : CONFIG.selectedAreaId;

        try {
            const res = await fetch(CONFIG.routes.savePreferences, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CONFIG.csrfToken,
                },
                body: JSON.stringify({
                    game_account_id: CONFIG.activeAccountId,
                    map_region_id: CONFIG.activeRegion.id,
                    selected_area_id: areaIdToSave || null,
                    active_label_ids: Array.from(activeLabels),
                    tab_mode: currentTabMode,
                    hide_found: hideFound,
                    show_anchors: showAnchors,
                }),
            });

            if (res.ok) {
                if (savePrefBadgeEl) {
                    savePrefBadgeEl.style.display = 'inline';
                }
                if (showToast) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'Filter & wilayah tersimpan!',
                        showConfirmButton: false,
                        timer: 1800,
                        background: '#13192b',
                        color: '#f1f5f9',
                    });
                }
            }
        } catch (_) {}
    }

    document.getElementById('btnSaveFilters')?.addEventListener('click', () => {
        persistPreferencesToServer(true);
    });

    // ── Sidebar Toggle ─────────────────────────────────────────────────────
    document.getElementById('btnToggleSidebar')?.addEventListener('click', () => {
        sidebarEl?.classList.toggle('collapsed');
        setTimeout(() => map && map.invalidateSize(), 280);
    });
    document.getElementById('btnCloseSidebarMobile')?.addEventListener('click', () => {
        sidebarEl?.classList.add('collapsed');
    });

    // ── Navigasi Akun, Peta, dan Wilayah Teyvat ────────────────────────────
    function navigateMap({ accountId, mapId, areaId }) {
        const url = new URL(CONFIG.routes.index, window.location.origin);
        const acc = accountId !== undefined ? accountId : CONFIG.activeAccountId;
        const mp  = mapId !== undefined ? mapId : CONFIG.activeRegion?.hoyolab_map_id;
        if (acc) url.searchParams.set('account_id', acc);
        if (mp) url.searchParams.set('map_id', mp);
        if (areaId !== undefined) {
            url.searchParams.set('area_id', areaId || 0);
        }
        window.location.href = url.toString();
    }

    document.getElementById('accountSelector')?.addEventListener('change', (e) => {
        navigateMap({ accountId: e.target.value });
    });

    async function switchArea(areaIdNum) {
        const normalized = areaIdNum > 0 ? areaIdNum : null;
        await persistPreferencesToServer(false, normalized);
        navigateMap({ areaId: areaIdNum });
    }

    document.getElementById('areaSelector')?.addEventListener('change', (e) => {
        switchArea(Number(e.target.value));
    });

    document.querySelectorAll('[data-pick-area]').forEach((btn) => {
        btn.addEventListener('click', () => {
            switchArea(Number(btn.dataset.pickArea || 0));
        });
    });

    document.getElementById('mapSelector')?.addEventListener('change', async (e) => {
        const select = e.target;
        const mapId = Number(select.value);
        const opt = select.options[select.selectedIndex];
        const isSynced = opt?.dataset?.synced === '1';

        if (!isSynced) {
            const confirm = await Swal.fire({
                title: 'Peta Belum Disinkronkan',
                text: 'Wilayah ini belum ada di database lokal. Sinkronkan dari HoYoLAB sekarang?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Sync Sekarang',
                cancelButtonText: 'Batal',
                background: '#13192b',
                color: '#f1f5f9',
                confirmButtonColor: '#e5a029',
            });
            if (confirm.isConfirmed) {
                await triggerMapSync(mapId);
            } else if (CONFIG.activeRegion) {
                select.value = String(CONFIG.activeRegion.hoyolab_map_id);
            }
            return;
        }

        navigateMap({ mapId });
    });

    // ── Sync Map Action ────────────────────────────────────────────────────
    async function triggerMapSync(mapId) {
        Swal.fire({
            title: 'Menyinkronkan Peta HoYoLAB...',
            html: 'Mengunduh konfigurasi tile terbaru (termasuk Natlan, Nod-Krai, Snezhnaya), kategori, dan titik marker.<br><small class="text-secondary">Untuk Teyvat (90.000+ marker) bisa memakan waktu 15–30 detik.</small>',
            allowOutsideClick: false,
            allowEscapeKey: false,
            background: '#13192b',
            color: '#f1f5f9',
            didOpen: () => Swal.showLoading(),
        });

        try {
            const res = await fetch(CONFIG.routes.sync, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CONFIG.csrfToken,
                },
                body: JSON.stringify({ hoyolab_map_id: mapId, lang: 'id-id' }),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Sinkronisasi gagal.');
            }

            await Swal.fire({
                title: 'Sync Berhasil!',
                text: data.message,
                icon: 'success',
                background: '#13192b',
                color: '#f1f5f9',
                confirmButtonColor: '#e5a029',
            });

            navigateMap({ mapId });
        } catch (err) {
            Swal.fire({
                title: 'Sync Gagal',
                text: err.message || 'Terjadi kesalahan saat sinkronisasi.',
                icon: 'error',
                background: '#13192b',
                color: '#f1f5f9',
            });
        }
    }

    document.getElementById('btnSyncMap')?.addEventListener('click', () => {
        const sel = document.getElementById('mapSelector');
        const mapId = sel ? Number(sel.value) : (CONFIG.activeRegion?.hoyolab_map_id || 2);
        triggerMapSync(mapId);
    });

    document.getElementById('btnSyncFirstTime')?.addEventListener('click', () => {
        triggerMapSync(2);
    });

    // ── Category Tree & Filtering ──────────────────────────────────────────
    document.querySelectorAll('.imap-cat-item').forEach((btn) => {
        const lid = Number(btn.dataset.labelId);
        labelMeta[lid] = {
            groupId: Number(btn.dataset.groupParent || 0),
            title: btn.dataset.labelTitle || 'Marker',
            icon: btn.dataset.labelIcon || '',
            total: Number(btn.dataset.total || 0),
            found: Number(btn.dataset.found || 0),
            isExploration: btn.dataset.isExploration === '1',
        };

        const toggleItem = () => {
            if (activeLabels.has(lid)) {
                activeLabels.delete(lid);
                btn.classList.remove('active');
            } else {
                activeLabels.add(lid);
                btn.classList.add('active');
            }
            updateGroupSelectStates();
            scheduleSavePreferences(false);
            fetchAndRenderMarkers();
        };

        btn.addEventListener('click', toggleItem);
        btn.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                toggleItem();
            }
        });
    });

    // ── Tandai Selesai Semua / Reset per Grup Kategori & per Item ──────────
    async function executeBulkFound({ labelIds, title, totalMarkers, allCurrentlyDone }) {
        if (!CONFIG.activeAccountId || !CONFIG.activeRegion || !labelIds.length) return;

        const targetFound = !allCurrentlyDone;
        const scopeLabel = CONFIG.activeArea
            ? `khusus wilayah <strong>${escapeHtml(CONFIG.activeArea.name)}</strong>`
            : `di seluruh peta <strong>${escapeHtml(CONFIG.activeRegion.name)}</strong>`;

        const confirm = await Swal.fire({
            title: targetFound ? 'Tandai Semua Sudah Selesai?' : 'Reset Status Selesai?',
            html: targetFound
                ? `Semua titik <strong>${escapeHtml(title)}</strong> (${totalMarkers.toLocaleString('id-ID')} titik) ${scopeLabel} akan ditandai <strong>Sudah Diambil</strong>.`
                : `Semua titik <strong>${escapeHtml(title)}</strong> (${totalMarkers.toLocaleString('id-ID')} titik) ${scopeLabel} akan di-reset menjadi <strong>Belum Diambil</strong>.`,
            icon: targetFound ? 'question' : 'warning',
            showCancelButton: true,
            confirmButtonText: targetFound ? 'Ya, Tandai Selesai' : 'Ya, Reset Semua',
            cancelButtonText: 'Batal',
            background: '#13192b',
            color: '#f1f5f9',
            confirmButtonColor: targetFound ? '#22c55e' : '#ef4444',
        });

        if (!confirm.isConfirmed) return;

        Swal.fire({
            title: targetFound ? 'Menandai Selesai...' : 'Mereset Status...',
            allowOutsideClick: false,
            allowEscapeKey: false,
            background: '#13192b',
            color: '#f1f5f9',
            didOpen: () => Swal.showLoading(),
        });

        try {
            const res = await fetch(CONFIG.routes.bulkFound, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CONFIG.csrfToken,
                },
                body: JSON.stringify({
                    game_account_id: CONFIG.activeAccountId,
                    map_region_id: CONFIG.activeRegion.id,
                    label_ids: labelIds,
                    area_id: CONFIG.selectedAreaId || null,
                    is_found: targetFound,
                }),
            });

            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Gagal memperbarui status massal.');
            }

            const countsByLabel = data.counts_by_label || {};
            const touchedGroupIds = new Set();

            labelIds.forEach((lid) => {
                const meta = labelMeta[lid];
                if (!meta) return;

                const oldFound = meta.found;
                const newFound = Number(countsByLabel[lid] ?? (targetFound ? meta.total : 0));
                meta.found = newFound;

                if (meta.isExploration) {
                    CONFIG.totalExpFound = Math.max(0, CONFIG.totalExpFound + (newFound - oldFound));
                }

                syncItemBadgeAndButton(lid);
                if (meta.groupId) touchedGroupIds.add(meta.groupId);
            });

            touchedGroupIds.forEach((gid) => syncGroupBadgeAndButton(gid));
            syncExplorationProgressBar();

            // Update marker yang sedang tampil di peta
            const labelSet = new Set(labelIds);
            let needRedraw = false;
            for (let i = 0; i < loadedMarkers.length; i++) {
                if (labelSet.has(loadedMarkers[i].label_id)) {
                    loadedMarkers[i].found = targetFound;
                    needRedraw = true;
                }
            }
            if (needRedraw) {
                renderVisibleMarkers();
            }

            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: targetFound
                    ? `${Number(data.affected || 0).toLocaleString('id-ID')} titik ditandai selesai!`
                    : `${Number(data.affected || 0).toLocaleString('id-ID')} titik di-reset!`,
                showConfirmButton: false,
                timer: 2200,
                background: '#13192b',
                color: '#f1f5f9',
            });
        } catch (err) {
            Swal.fire({
                title: 'Gagal Memperbarui',
                text: err.message || 'Terjadi kesalahan.',
                icon: 'error',
                background: '#13192b',
                color: '#f1f5f9',
            });
        }
    }

    document.querySelectorAll('[data-bulk-group]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const gid = btn.dataset.bulkGroup;
            const title = btn.dataset.bulkTitle || 'Grup Kategori';
            const body = document.querySelector(`[data-group-body="${gid}"]`);
            if (!body) return;

            const visibleItems = Array.from(body.querySelectorAll('.imap-cat-item'))
                .filter((el) => el.style.display !== 'none');

            const labelIds = visibleItems.map((el) => Number(el.dataset.labelId));
            let totalMarkers = 0;
            let totalFound = 0;
            labelIds.forEach((lid) => {
                const m = labelMeta[lid];
                if (m) {
                    totalMarkers += m.total;
                    totalFound += m.found;
                }
            });

            executeBulkFound({
                labelIds,
                title,
                totalMarkers,
                allCurrentlyDone: totalMarkers > 0 && totalFound >= totalMarkers,
            });
        });
    });

    document.querySelectorAll('[data-bulk-item]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const lid = Number(btn.dataset.bulkItem);
            const meta = labelMeta[lid];
            if (!meta) return;

            executeBulkFound({
                labelIds: [lid],
                title: meta.title,
                totalMarkers: meta.total,
                allCurrentlyDone: meta.total > 0 && meta.found >= meta.total,
            });
        });
    });

    function syncItemBadgeAndButton(labelId) {
        const meta = labelMeta[labelId];
        if (!meta) return;
        const isDone = meta.total > 0 && meta.found >= meta.total;

        const badge = document.querySelector(`[data-badge-label="${labelId}"]`);
        if (badge) {
            badge.textContent = `${meta.found}/${meta.total}`;
            badge.classList.toggle('complete', isDone);
        }

        const btn = document.querySelector(`[data-bulk-item="${labelId}"]`);
        if (btn) {
            btn.classList.toggle('is-complete', isDone);
            btn.title = isDone
                ? 'Reset item ini ke belum selesai'
                : `Tandai semua ${meta.title} sudah selesai`;
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = isDone ? 'bi bi-check-circle-fill' : 'bi bi-check2-circle';
            }
        }
    }

    function syncGroupBadgeAndButton(groupId) {
        const body = document.querySelector(`[data-group-body="${groupId}"]`);
        if (!body) return;

        let total = 0;
        let found = 0;
        body.querySelectorAll('.imap-cat-item').forEach((el) => {
            const m = labelMeta[Number(el.dataset.labelId)];
            if (m) {
                total += m.total;
                found += m.found;
            }
        });

        const isDone = total > 0 && found >= total;
        const gBadge = document.querySelector(`[data-group-badge="${groupId}"]`);
        if (gBadge) {
            gBadge.textContent = `${found}/${total}`;
            gBadge.classList.toggle('complete', isDone);
        }

        const gBtn = document.querySelector(`[data-bulk-group="${groupId}"]`);
        if (gBtn) {
            gBtn.classList.toggle('is-complete', isDone);
            gBtn.title = isDone
                ? 'Reset semua marker di grup ini ke belum selesai'
                : 'Tandai semua marker di grup ini sudah selesai';
            const icon = gBtn.querySelector('i');
            if (icon) {
                icon.className = isDone ? 'bi bi-check-circle-fill' : 'bi bi-check2-circle';
            }
        }
    }

    function syncExplorationProgressBar() {
        const pct = CONFIG.totalExpMarkers > 0
            ? ((CONFIG.totalExpFound / CONFIG.totalExpMarkers) * 100).toFixed(1)
            : 0;
        const txtEl = document.getElementById('expSummaryText');
        const barEl = document.getElementById('expProgressBar');
        if (txtEl) {
            txtEl.textContent = `${CONFIG.totalExpFound.toLocaleString('id-ID')} / ${CONFIG.totalExpMarkers.toLocaleString('id-ID')} (${pct}%)`;
        }
        if (barEl) {
            barEl.style.width = `${pct}%`;
        }
        syncRewardEstimates();
    }

    // ── Estimasi Sisa Mora & Primogem (Peti Harta Karun + Peti Mora) ───────
    const CHEST_REWARD_RATES = {
        17:  { minMora: 500,  maxMora: 1000, avgMora: 750,  primo: 2 },  // Common Chest
        44:  { minMora: 1000, maxMora: 2000, avgMora: 1500, primo: 5 },  // Exquisite Chest
        45:  { minMora: 2000, maxMora: 3000, avgMora: 2500, primo: 10 }, // Precious Chest
        46:  { minMora: 3000, maxMora: 5000, avgMora: 4000, primo: 10 }, // Luxurious Chest
        269: { minMora: 0,    maxMora: 0,    avgMora: 0,    primo: 5 },  // Remarkable Chest
    };

    const MORA_BOX_LABEL_IDS = new Set([359, 127, 129, 366, 596, 838, 723, 819, 329]);

    function formatShortNumber(num) {
        if (num >= 1000000) {
            return (num / 1000000).toFixed(2).replace('.', ',') + ' Jt';
        }
        if (num >= 10000) {
            return (num / 1000).toFixed(1).replace('.', ',') + ' Rb';
        }
        return num.toLocaleString('id-ID');
    }

    function syncRewardEstimates() {
        let chestRemain = 0;
        let chestMoraAvg = 0;
        let chestMoraMin = 0;
        let chestMoraMax = 0;
        let totalPrimo = 0;

        let moraBoxRemain = 0;
        let moraBoxAvg = 0;
        let moraBoxMin = 0;
        let moraBoxMax = 0;

        Object.keys(labelMeta).forEach((lidStr) => {
            const lid = Number(lidStr);
            const meta = labelMeta[lid];
            if (!meta) return;

            const remain = Math.max(0, meta.total - meta.found);
            if (remain <= 0) return;

            if (CHEST_REWARD_RATES[lid]) {
                const r = CHEST_REWARD_RATES[lid];
                chestRemain += remain;
                chestMoraAvg += remain * r.avgMora;
                chestMoraMin += remain * r.minMora;
                chestMoraMax += remain * r.maxMora;
                totalPrimo += remain * r.primo;
                return;
            }

            const titleLower = (meta.title || '').toLowerCase();
            if (MORA_BOX_LABEL_IDS.has(lid) || titleLower.includes('peti mora') || titleLower === 'mora') {
                moraBoxRemain += remain;
                moraBoxAvg += remain * 15000;
                moraBoxMin += remain * 10000;
                moraBoxMax += remain * 20000;
            }
        });

        const totalMoraAvg = chestMoraAvg + moraBoxAvg;
        const totalMoraMin = chestMoraMin + moraBoxMin;
        const totalMoraMax = chestMoraMax + moraBoxMax;

        const estMoraEl = document.getElementById('estMoraText');
        const estPrimoEl = document.getElementById('estPrimoText');
        const chestRemainEl = document.getElementById('estChestRemain');
        const chestMoraEl = document.getElementById('estChestMora');
        const moraBoxRemainEl = document.getElementById('estMoraBoxRemain');
        const moraBoxMoraEl = document.getElementById('estMoraBoxMora');
        const moraRangeEl = document.getElementById('estMoraRange');

        if (estMoraEl) {
            estMoraEl.textContent = '~' + formatShortNumber(totalMoraAvg);
            estMoraEl.title = `Estimasi rata-rata: ${totalMoraAvg.toLocaleString('id-ID')} Mora (${totalMoraMin.toLocaleString('id-ID')} – ${totalMoraMax.toLocaleString('id-ID')})`;
        }
        if (estPrimoEl) {
            estPrimoEl.textContent = '~' + totalPrimo.toLocaleString('id-ID');
        }
        if (chestRemainEl) chestRemainEl.textContent = chestRemain.toLocaleString('id-ID');
        if (chestMoraEl) chestMoraEl.textContent = `~${formatShortNumber(chestMoraAvg)} Mora`;
        if (moraBoxRemainEl) moraBoxRemainEl.textContent = moraBoxRemain.toLocaleString('id-ID');
        if (moraBoxMoraEl) moraBoxMoraEl.textContent = `~${formatShortNumber(moraBoxAvg)} Mora`;
        if (moraRangeEl) moraRangeEl.textContent = `${formatShortNumber(totalMoraMin)} – ${formatShortNumber(totalMoraMax)}`;
    }

    document.getElementById('btnToggleRewardDetail')?.addEventListener('click', () => {
        const box = document.getElementById('rewardDetailBox');
        const chv = document.getElementById('rewardDetailChevron');
        if (!box) return;
        const isHidden = box.style.display === 'none';
        box.style.display = isHidden ? 'block' : 'none';
        if (chv) {
            chv.className = isHidden ? 'bi bi-chevron-up' : 'bi bi-chevron-down';
        }
    });

    // Select All / Unselect All per Grup Kategori
    document.querySelectorAll('[data-select-group]').forEach((selBtn) => {
        selBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const gid = selBtn.dataset.selectGroup;
            const body = document.querySelector(`[data-group-body="${gid}"]`);
            if (!body) return;

            const visibleItems = Array.from(body.querySelectorAll('.imap-cat-item'))
                .filter((el) => el.style.display !== 'none');

            if (visibleItems.length === 0) return;

            const allSelected = visibleItems.every((el) => activeLabels.has(Number(el.dataset.labelId)));

            visibleItems.forEach((el) => {
                const lid = Number(el.dataset.labelId);
                if (allSelected) {
                    activeLabels.delete(lid);
                    el.classList.remove('active');
                } else {
                    activeLabels.add(lid);
                    el.classList.add('active');
                }
            });

            updateGroupSelectStates();
            scheduleSavePreferences(false);
            fetchAndRenderMarkers();
        });
    });

    function updateGroupSelectStates() {
        document.querySelectorAll('[data-select-group]').forEach((selBtn) => {
            const gid = selBtn.dataset.selectGroup;
            const body = document.querySelector(`[data-group-body="${gid}"]`);
            if (!body) return;

            const visibleItems = Array.from(body.querySelectorAll('.imap-cat-item'))
                .filter((el) => el.style.display !== 'none');

            const selectedCount = visibleItems.filter((el) => activeLabels.has(Number(el.dataset.labelId))).length;
            const isAll = visibleItems.length > 0 && selectedCount === visibleItems.length;
            const isPartial = selectedCount > 0 && selectedCount < visibleItems.length;

            selBtn.classList.toggle('all-active', isAll);
            selBtn.classList.toggle('partial-active', isPartial);
            selBtn.textContent = isAll ? '✓ Semua' : (isPartial ? `${selectedCount}/${visibleItems.length}` : 'Semua');
        });
    }

    // Accordion collapse
    document.querySelectorAll('.imap-cat-group-header').forEach((hdr) => {
        hdr.addEventListener('click', () => {
            const gid = hdr.dataset.toggleGroup;
            const body = document.querySelector(`[data-group-body="${gid}"]`);
            const icon = hdr.querySelector('.group-chevron');
            if (!body) return;
            const isHidden = body.style.display === 'none';
            body.style.display = isHidden ? '' : 'none';
            if (icon) {
                icon.className = isHidden
                    ? 'bi bi-chevron-down small text-warning group-chevron'
                    : 'bi bi-chevron-right small text-secondary group-chevron';
            }
        });
    });

    // Tab Eksplorasi vs Semua
    document.querySelectorAll('.imap-tab-btn').forEach((tabBtn) => {
        tabBtn.addEventListener('click', () => {
            document.querySelectorAll('.imap-tab-btn').forEach((b) => b.classList.remove('active'));
            tabBtn.classList.add('active');
            currentTabMode = tabBtn.dataset.mode || 'exploration';
            applySidebarFilter();
            scheduleSavePreferences(false);
        });
    });

    searchInputEl?.addEventListener('input', applySidebarFilter);

    function applySidebarFilter() {
        const q = (searchInputEl?.value || '').trim().toLowerCase();

        document.querySelectorAll('.imap-cat-group').forEach((groupEl) => {
            let visibleChildren = 0;

            groupEl.querySelectorAll('.imap-cat-item').forEach((itemEl) => {
                const isExp = itemEl.dataset.isExploration === '1';
                const name = itemEl.dataset.labelName || '';
                const matchMode = currentTabMode === 'all' || isExp;
                const matchQuery = q === '' || name.includes(q);
                const show = matchMode && matchQuery;
                itemEl.style.display = show ? '' : 'none';
                if (show) visibleChildren++;
            });

            groupEl.style.display = visibleChildren > 0 ? '' : 'none';
        });

        updateGroupSelectStates();
    }

    toggleHideEl?.addEventListener('change', (e) => {
        hideFound = e.target.checked;
        renderVisibleMarkers();
        scheduleSavePreferences(false);
    });

    toggleAnchorsEl?.addEventListener('change', (e) => {
        showAnchors = e.target.checked;
        renderAnchors();
        scheduleSavePreferences(false);
    });

    document.getElementById('btnSelectAllFilters')?.addEventListener('click', () => {
        const visibleItems = Array.from(document.querySelectorAll('.imap-cat-item'))
            .filter((el) => el.style.display !== 'none' && el.closest('.imap-cat-group')?.style.display !== 'none');

        if (visibleItems.length === 0) return;

        visibleItems.forEach((el) => {
            const lid = Number(el.dataset.labelId);
            activeLabels.add(lid);
            el.classList.add('active');
        });

        updateGroupSelectStates();
        scheduleSavePreferences(false);
        fetchAndRenderMarkers();
    });

    document.getElementById('btnClearFilters')?.addEventListener('click', () => {
        activeLabels.clear();
        document.querySelectorAll('.imap-cat-item.active').forEach((el) => el.classList.remove('active'));
        updateGroupSelectStates();
        scheduleSavePreferences(false);
        loadedMarkers = [];
        if (markerLayer) markerLayer.clearLayers();
        renderedMarkerMap.clear();
        setStatus('Pilih kategori di kiri untuk menampilkan marker');
    });

    function restorePreferencesUI() {
        // Sync tab mode UI
        document.querySelectorAll('.imap-tab-btn').forEach((b) => {
            b.classList.toggle('active', (b.dataset.mode || 'exploration') === currentTabMode);
        });
        if (toggleHideEl) toggleHideEl.checked = hideFound;
        if (toggleAnchorsEl) toggleAnchorsEl.checked = showAnchors;

        // Prioritaskan filter tersimpan dari Database, fallback ke localStorage
        let savedIds = [];
        if (CONFIG.savedPreference && Array.isArray(CONFIG.savedPreference.active_label_ids)) {
            savedIds = CONFIG.savedPreference.active_label_ids;
            if (savePrefBadgeEl && savedIds.length > 0) {
                savePrefBadgeEl.style.display = 'inline';
            }
        } else {
            try {
                const raw = localStorage.getItem(STORAGE_KEY_LABELS);
                if (raw) {
                    const parsed = JSON.parse(raw);
                    if (Array.isArray(parsed)) savedIds = parsed;
                }
            } catch (_) {}
        }

        savedIds.forEach((lid) => {
            const idNum = Number(lid);
            if (labelMeta[idNum]) {
                activeLabels.add(idNum);
                document.querySelector(`.imap-cat-item[data-label-id="${idNum}"]`)?.classList.add('active');
            }
        });
        if (activeCountEl) activeCountEl.textContent = String(activeLabels.size);
    }

    // ── Inisialisasi Leaflet Map (WebP Tile Pyramid v2 + Fallback Slices) ──
    function initLeafletMap() {
        const region = CONFIG.activeRegion;
        if (!region) {
            setStatus('Belum ada data peta — klik tombol Sync di sidebar');
            return;
        }

        const originX = region.origin_x;
        const originY = region.origin_y;
        const minX = -originX;
        const maxX = region.total_width - originX;
        const minY = -originY;
        const maxY = region.total_height - originY;
        const mapBounds = [[-maxY, minX], [-minY, maxX]];

        if (region.map_version) {
            // Mode V2 WebP Tile Pyramid (Memuat penuh Natlan, Nod-Krai, Snezhnaya, dst.)
            isV2TileMode = true;
            const minZoom = Number(region.min_zoom ?? -4);
            const maxNativeZoom = Number(region.max_zoom ?? 0);

            const HoYoCRS = L.extend({}, L.CRS.Simple, {
                transformation: new L.Transformation(1, originX, -1, originY),
            });

            map = L.map('leaflet-map', {
                crs: HoYoCRS,
                center: [0, 0],
                zoom: Math.max(minZoom, -2),
                minZoom: minZoom,
                maxZoom: maxNativeZoom + 2,
                zoomSnap: 0.5,
                zoomDelta: 0.5,
                attributionControl: false,
                maxBounds: [
                    [-maxY - 3500, minX - 3500],
                    [-minY + 3500, maxX + 3500],
                ],
                maxBoundsViscosity: 0.8,
            });

            const HoYoTileLayer = L.TileLayer.extend({
                getTileUrl: function (coords) {
                    const z = coords.z;
                    const scale = Math.pow(2, z);
                    const maxTileX = Math.ceil((region.total_width * scale) / 256) - 1;
                    const maxTileY = Math.ceil((region.total_height * scale) / 256) - 1;

                    if (coords.x < 0 || coords.y < 0 || coords.x > maxTileX || coords.y > maxTileY) {
                        return EMPTY_TILE;
                    }

                    const zToken = z < 0 ? 'N' + Math.abs(z) : 'P' + z;
                    return `https://act-webstatic.hoyoverse.com/map_manage/map/${region.hoyolab_map_id}/${region.map_version}/${coords.x}_${coords.y}_${zToken}.webp`;
                },
            });

            new HoYoTileLayer('', {
                tileSize: 256,
                minZoom: minZoom,
                maxNativeZoom: maxNativeZoom,
                maxZoom: maxNativeZoom + 2,
                noWrap: true,
                errorTileUrl: EMPTY_TILE,
            }).addTo(map);
        } else if (region.slices && region.slices.length > 0) {
            // Fallback mode v1 slices
            isV2TileMode = false;
            const SCALE = 1 / 32;
            const HoYoCRS = L.extend({}, L.CRS.Simple, {
                transformation: new L.Transformation(SCALE, 0, -SCALE, 0),
            });

            map = L.map('leaflet-map', {
                crs: HoYoCRS,
                center: [0, 0],
                zoom: 2,
                minZoom: 0,
                maxZoom: 6,
                zoomSnap: 0.5,
                zoomDelta: 0.5,
                attributionControl: false,
                maxBounds: [
                    [-maxY - 2500, minX - 2500],
                    [-minY + 2500, maxX + 2500],
                ],
                maxBoundsViscosity: 0.8,
            });

            const rows = region.slices.length;
            const cols = region.slices[0]?.length || 1;
            const sliceW = region.total_width / cols;
            const sliceH = region.total_height / rows;

            for (let r = 0; r < rows; r++) {
                const rowSlices = region.slices[r] || [];
                for (let c = 0; c < rowSlices.length; c++) {
                    const url = rowSlices[c];
                    if (!url) continue;
                    const xMin = c * sliceW - originX;
                    const xMax = (c + 1) * sliceW - originX;
                    const yMin = r * sliceH - originY;
                    const yMax = (r + 1) * sliceH - originY;
                    L.imageOverlay(url, [[-yMax, xMin], [-yMin, xMax]], { interactive: false }).addTo(map);
                }
            }
        } else {
            setStatus('Belum ada data peta — klik tombol Sync di sidebar');
            return;
        }

        // Fokuskan kamera ke wilayah yang dipilih (misal Mondstadt / Liyue / Natlan / Nod-Krai / Snezhnaya)
        if (CONFIG.activeArea) {
            const a = CONFIG.activeArea;
            const areaBounds = [[-a.max_y, a.min_x], [-a.min_y, a.max_x]];
            map.fitBounds(areaBounds, { padding: [45, 45] });
        } else if (region.hoyolab_map_id === 2) {
            map.setView([0, 0], isV2TileMode ? -2 : 2);
        } else {
            map.fitBounds(mapBounds);
        }

        anchorLayer = L.layerGroup().addTo(map);
        markerLayer = L.layerGroup().addTo(map);

        map.on('moveend zoomend', () => {
            renderAnchors();
            renderVisibleMarkers();
        });

        renderAnchors();
    }

    // ── Render Nama Wilayah (Anchors) ──────────────────────────────────────
    function renderAnchors() {
        if (!map || !anchorLayer) return;
        anchorLayer.clearLayers();
        if (!showAnchors || !CONFIG.activeRegion?.anchors) return;

        const z = map.getZoom();
        const bounds = map.getBounds().pad(0.2);
        const childMinZoom = isV2TileMode ? -1.5 : 3;
        const parentMaxZoom = isV2TileMode ? -0.5 : 4.5;

        CONFIG.activeRegion.anchors.forEach((a) => {
            if (CONFIG.selectedAreaId && a.area_id && Number(a.area_id) !== Number(CONFIG.selectedAreaId)) {
                return;
            }
            if (!a.is_parent && z < childMinZoom) return;
            if (a.is_parent && z > parentMaxZoom) return;

            const latlng = L.latLng(-a.y, a.x);
            if (!bounds.contains(latlng)) return;

            const cls = a.is_parent ? 'imap-anchor-parent' : 'imap-anchor-child';
            const icon = L.divIcon({
                className: '',
                html: `<div class="${cls}">${escapeHtml(a.name)}</div>`,
                iconSize: [0, 0],
            });

            L.marker(latlng, { icon, interactive: false, keyboard: false }).addTo(anchorLayer);
        });
    }

    // ── Fetch & Render Markers ─────────────────────────────────────────────
    async function fetchAndRenderMarkers() {
        if (!CONFIG.activeRegion) return;

        if (activeLabels.size === 0) {
            loadedMarkers = [];
            if (markerLayer) markerLayer.clearLayers();
            renderedMarkerMap.clear();
            const areaTxt = CONFIG.activeArea ? ` (${CONFIG.activeArea.name})` : '';
            setStatus(`Pilih kategori di kiri untuk menampilkan marker${areaTxt}`);
            return;
        }

        setStatus('Memuat marker...', true);

        try {
            const url = new URL(CONFIG.routes.markers, window.location.origin);
            url.searchParams.set('map_region_id', CONFIG.activeRegion.id);
            url.searchParams.set('label_ids', Array.from(activeLabels).join(','));
            if (CONFIG.activeAccountId) {
                url.searchParams.set('account_id', CONFIG.activeAccountId);
            }
            if (CONFIG.selectedAreaId) {
                url.searchParams.set('area_id', CONFIG.selectedAreaId);
            }

            const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error('Gagal memuat marker');
            const data = await res.json();

            loadedMarkers = Array.isArray(data.markers) ? data.markers : [];
            renderVisibleMarkers();
        } catch (err) {
            setStatus('Gagal memuat marker: ' + err.message);
        }
    }

    function createPinIcon(meta, isFound, isSelected = false) {
        const iconHtml = meta?.icon
            ? `<img src="${escapeHtml(meta.icon)}" alt="" loading="lazy">`
            : `<i class="bi bi-geo-alt-fill text-warning"></i>`;

        return L.divIcon({
            className: '',
            html: `<div class="imap-pin ${isFound ? 'is-found' : ''} ${isSelected ? 'is-multi-selected' : ''}">${iconHtml}</div>`,
            iconSize: [30, 30],
            iconAnchor: [15, 15],
            popupAnchor: [0, -16],
        });
    }

    // ── Mode Multi Tandai (Floating Toolbar & Batch Update) ────────────────
    const btnToggleMultiEl   = document.getElementById('btnToggleMultiSelect');
    const multiBarEl         = document.getElementById('multiSelectBar');
    const multiCountEl       = document.getElementById('multiSelectedCount');
    const btnMultiDoneEl     = document.getElementById('btnMultiMarkDone');
    const btnMultiUndoneEl   = document.getElementById('btnMultiMarkUndone');
    const btnMultiCancelEl   = document.getElementById('btnMultiCancel');

    function updateMultiSelectUI() {
        const count = multiSelectedPoints.size;
        if (multiCountEl) multiCountEl.textContent = String(count);
        if (btnMultiDoneEl) btnMultiDoneEl.disabled = count === 0;
        if (btnMultiUndoneEl) btnMultiUndoneEl.disabled = count === 0;
        if (btnToggleMultiEl) btnToggleMultiEl.classList.toggle('active', multiSelectMode);
        if (multiBarEl) multiBarEl.classList.toggle('open', multiSelectMode);
    }

    function setMultiSelectMode(enabled) {
        multiSelectMode = Boolean(enabled);
        if (!multiSelectMode) {
            multiSelectedPoints.clear();
        } else if (map) {
            map.closePopup();
        }
        updateMultiSelectUI();
        renderVisibleMarkers();
    }

    btnToggleMultiEl?.addEventListener('click', () => setMultiSelectMode(!multiSelectMode));
    btnMultiCancelEl?.addEventListener('click', () => setMultiSelectMode(false));

    async function applyMultiSelectAction(targetFound) {
        if (!CONFIG.activeAccountId || !CONFIG.activeRegion || multiSelectedPoints.size === 0) return;

        const pointIds = Array.from(multiSelectedPoints);
        if (btnMultiDoneEl) btnMultiDoneEl.disabled = true;
        if (btnMultiUndoneEl) btnMultiUndoneEl.disabled = true;

        try {
            const res = await fetch(CONFIG.routes.bulkPoints, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CONFIG.csrfToken,
                },
                body: JSON.stringify({
                    game_account_id: CONFIG.activeAccountId,
                    map_region_id: CONFIG.activeRegion.id,
                    point_ids: pointIds,
                    area_id: CONFIG.selectedAreaId || null,
                    is_found: targetFound,
                }),
            });

            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Gagal menyimpan multi tandai.');
            }

            const countsByLabel = data.counts_by_label || {};
            const touchedGroupIds = new Set();

            Object.keys(countsByLabel).forEach((lidStr) => {
                const lid = Number(lidStr);
                const meta = labelMeta[lid];
                if (!meta) return;

                const oldFound = meta.found;
                const newFound = Number(countsByLabel[lidStr]);
                meta.found = newFound;

                if (meta.isExploration) {
                    CONFIG.totalExpFound = Math.max(0, CONFIG.totalExpFound + (newFound - oldFound));
                }

                syncItemBadgeAndButton(lid);
                if (meta.groupId) touchedGroupIds.add(meta.groupId);
            });

            touchedGroupIds.forEach((gid) => syncGroupBadgeAndButton(gid));
            syncExplorationProgressBar();

            const selectedSet = new Set(pointIds);
            for (let i = 0; i < loadedMarkers.length; i++) {
                if (selectedSet.has(loadedMarkers[i].point_id)) {
                    loadedMarkers[i].found = targetFound;
                }
            }

            multiSelectedPoints.clear();
            updateMultiSelectUI();
            renderVisibleMarkers();

            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: targetFound
                    ? `${Number(data.affected || 0)} titik ditandai selesai!`
                    : `${Number(data.affected || 0)} titik di-reset!`,
                showConfirmButton: false,
                timer: 2000,
                background: '#13192b',
                color: '#f1f5f9',
            });
        } catch (err) {
            updateMultiSelectUI();
            Swal.fire({
                title: 'Gagal Menyimpan',
                text: err.message || 'Terjadi kesalahan.',
                icon: 'error',
                background: '#13192b',
                color: '#f1f5f9',
            });
        }
    }

    btnMultiDoneEl?.addEventListener('click', () => applyMultiSelectAction(true));
    btnMultiUndoneEl?.addEventListener('click', () => applyMultiSelectAction(false));

    // Incremental / Diff-Based Marker Renderer agar menggeser & zoom peta TIDAK menutup popup
    function renderVisibleMarkers() {
        if (!map || !markerLayer) return;

        if (loadedMarkers.length === 0) {
            markerLayer.clearLayers();
            renderedMarkerMap.clear();
            if (activeLabels.size > 0) setStatus('Tidak ada marker di wilayah ini untuk kategori terpilih');
            return;
        }

        const bounds = map.getBounds().pad(0.25);
        const useCulling = loadedMarkers.length > 350;
        const desiredIds = new Set();
        let visibleCount = 0;
        let foundCount = 0;

        for (let i = 0; i < loadedMarkers.length; i++) {
            const m = loadedMarkers[i];
            if (m.found) foundCount++;

            const existing = renderedMarkerMap.get(m.point_id);
            const hasOpenPopup = existing && existing.marker.isPopupOpen();

            if (hideFound && m.found && !hasOpenPopup) continue;

            const latlng = L.latLng(-m.y, m.x);
            if (useCulling && !bounds.contains(latlng) && !hasOpenPopup) continue;

            desiredIds.add(m.point_id);
            visibleCount++;

            const isSelected = multiSelectMode && multiSelectedPoints.has(m.point_id);
            const meta = labelMeta[m.label_id] || { title: 'Marker', icon: '' };

            if (existing) {
                if (existing.found !== m.found || existing.selected !== isSelected) {
                    existing.marker.setIcon(createPinIcon(meta, m.found, isSelected));
                    existing.found = m.found;
                    existing.selected = isSelected;
                }
            } else {
                const leafletMarker = L.marker(latlng, {
                    icon: createPinIcon(meta, m.found, isSelected),
                });

                leafletMarker.on('click', () => {
                    if (multiSelectMode) {
                        if (multiSelectedPoints.has(m.point_id)) {
                            multiSelectedPoints.delete(m.point_id);
                        } else {
                            multiSelectedPoints.add(m.point_id);
                        }
                        const nowSel = multiSelectedPoints.has(m.point_id);
                        leafletMarker.setIcon(createPinIcon(meta, m.found, nowSel));
                        const entry = renderedMarkerMap.get(m.point_id);
                        if (entry) entry.selected = nowSel;
                        updateMultiSelectUI();
                        return;
                    }
                    openMarkerPopup(leafletMarker, m, meta);
                });

                leafletMarker.addTo(markerLayer);
                renderedMarkerMap.set(m.point_id, {
                    marker: leafletMarker,
                    found: m.found,
                    selected: isSelected,
                });
            }
        }

        // Hapus hanya marker yang keluar dari viewport / kategori yang dimatikan (kecuali yang popup-nya terbuka)
        for (const [pid, entry] of renderedMarkerMap.entries()) {
            if (!desiredIds.has(pid) && !entry.marker.isPopupOpen()) {
                markerLayer.removeLayer(entry.marker);
                renderedMarkerMap.delete(pid);
            }
        }

        const remaining = loadedMarkers.length - foundCount;
        const areaPrefix = CONFIG.activeArea ? `[${CONFIG.activeArea.name}] ` : '';
        setStatus(`${areaPrefix}Tampil ${visibleCount.toLocaleString('id-ID')} • Total ${loadedMarkers.length.toLocaleString('id-ID')} (${remaining.toLocaleString('id-ID')} tersisa)`);
    }

    // ── Popup Detail Marker (Gambar Panduan Puzzle/Chest + Toggle Found) ───
    function buildPopupShell(m, meta, detail = null, isLoading = true) {
        const foundBadge = m.found
            ? `<span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:0.68rem;">Sudah Diambil</span>`
            : `<span class="badge bg-warning-subtle text-warning border border-warning-subtle" style="font-size:0.68rem;">Belum Diambil</span>`;

        let bodyHtml = '';
        if (isLoading) {
            bodyHtml = `
                <div class="text-center py-3 text-secondary small">
                    <div class="spinner-border spinner-border-sm text-warning mb-1"></div>
                    <div>Memuat gambar &amp; panduan dari HoYoLAB...</div>
                </div>
            `;
        } else {
            const imgBlock = detail?.img
                ? `<div class="imap-popup-img-wrap" onclick="window.openImapLightbox('${escapeHtml(detail.img)}')">
                       <img src="${escapeHtml(detail.img)}" alt="Panduan lokasi">
                       <span class="imap-popup-img-hint"><i class="bi bi-arrows-fullscreen me-1"></i>Perbesar</span>
                   </div>`
                : `<div class="text-secondary small fst-italic py-2 px-2 rounded mb-2" style="background:rgba(255,255,255,0.04);">
                       <i class="bi bi-image me-1"></i>Belum ada gambar panduan untuk titik ini.
                   </div>`;

            const contentBlock = detail?.content
                ? `<div class="small text-light mb-2" style="line-height:1.45; white-space:pre-line;">${escapeHtml(detail.content)}</div>`
                : `<div class="small text-secondary fst-italic mb-2">Belum ada deskripsi tambahan.</div>`;

            const videoBlock = detail?.video
                ? `<a href="${escapeHtml(detail.video)}" target="_blank" rel="noopener" class="btn btn-outline-info btn-sm w-100 mb-2 py-1" style="font-size:0.75rem;">
                       <i class="bi bi-play-circle me-1"></i>Lihat Video Panduan
                   </a>`
                : '';

            bodyHtml = imgBlock + contentBlock + videoBlock;
        }

        const actionBtn = CONFIG.activeAccountId
            ? `<button type="button"
                       class="btn btn-sm w-100 fw-semibold ${m.found ? 'btn-outline-danger' : 'btn-success'}"
                       data-toggle-found-btn="${m.point_id}">
                   <i class="bi ${m.found ? 'bi-x-circle' : 'bi-check-circle-fill'} me-1"></i>
                   ${m.found ? 'Batal Tandai (Belum Diambil)' : 'Tandai Sudah Diambil'}
               </button>`
            : `<a href="{{ route('game-accounts.index') }}" class="btn btn-sm btn-warning w-100 fw-semibold">
                   Tambah Akun Game untuk Simpan Progres
               </a>`;

        return `
            <div class="imap-popup-box">
                <div class="d-flex align-items-center justify-content-between gap-2 pb-2 mb-2 border-bottom border-secondary border-opacity-25">
                    <div class="d-flex align-items-center gap-2 text-truncate">
                        ${meta?.icon ? `<img src="${escapeHtml(meta.icon)}" style="width:24px;height:24px;object-fit:contain;" alt="">` : ''}
                        <div class="text-truncate">
                            <div class="fw-bold text-light text-truncate" style="font-size:0.86rem;">${escapeHtml(meta?.title || 'Marker')}</div>
                            <div class="text-secondary" style="font-size:0.68rem;">ID #${m.point_id} • (${Math.round(m.x)}, ${Math.round(m.y)})</div>
                        </div>
                    </div>
                    ${foundBadge}
                </div>
                ${bodyHtml}
                <div class="mt-2 pt-2 border-top border-secondary border-opacity-25">
                    ${actionBtn}
                </div>
            </div>
        `;
    }

    async function openMarkerPopup(leafletMarker, m, meta) {
        leafletMarker.bindPopup(buildPopupShell(m, meta, null, true), {
            maxWidth: 320,
            closeOnClick: false,
            autoClose: true,
        }).openPopup();

        try {
            const url = new URL(`${CONFIG.routes.pointDetailBase}/${m.id}/detail`, window.location.origin);
            url.searchParams.set('lang', 'id-id');
            if (CONFIG.activeAccountId) {
                url.searchParams.set('account_id', CONFIG.activeAccountId);
            }

            const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
            const detail = res.ok ? await res.json() : null;

            if (detail && typeof detail.is_found === 'boolean') {
                m.found = detail.is_found;
            }

            leafletMarker.setPopupContent(buildPopupShell(m, meta, detail, false));
            attachPopupToggleHandler(leafletMarker, m, meta, detail);
        } catch (_) {
            leafletMarker.setPopupContent(buildPopupShell(m, meta, null, false));
            attachPopupToggleHandler(leafletMarker, m, meta, null);
        }
    }

    function attachPopupToggleHandler(leafletMarker, m, meta, detail) {
        setTimeout(() => {
            const btn = document.querySelector(`[data-toggle-found-btn="${m.point_id}"]`);
            if (!btn) return;
            btn.onclick = async () => {
                if (!CONFIG.activeAccountId || !CONFIG.activeRegion) return;
                btn.disabled = true;

                try {
                    const res = await fetch(CONFIG.routes.toggleFound, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': CONFIG.csrfToken,
                        },
                        body: JSON.stringify({
                            game_account_id: CONFIG.activeAccountId,
                            map_region_id: CONFIG.activeRegion.id,
                            hoyolab_point_id: m.point_id,
                            area_id: CONFIG.selectedAreaId || null,
                            is_found: !m.found,
                        }),
                    });
                    const data = await res.json();
                    if (!res.ok || !data.ok) throw new Error(data.message || 'Gagal menyimpan status');

                    const wasFound = m.found;
                    m.found = Boolean(data.is_found);

                    leafletMarker.setIcon(createPinIcon(meta, m.found));
                    const entry = renderedMarkerMap.get(m.point_id);
                    if (entry) entry.found = m.found;
                    updateSidebarCounter(m.label_id, data.label_found_count, wasFound, m.found);

                    if (hideFound && m.found) {
                        leafletMarker.closePopup();
                        renderVisibleMarkers();
                    } else {
                        leafletMarker.setPopupContent(buildPopupShell(m, meta, detail, false));
                        attachPopupToggleHandler(leafletMarker, m, meta, detail);
                    }
                } catch (err) {
                    btn.disabled = false;
                    Swal.fire({
                        title: 'Gagal Menyimpan',
                        text: err.message,
                        icon: 'error',
                        background: '#13192b',
                        color: '#f1f5f9',
                    });
                }
            };
        }, 30);
    }

    function updateSidebarCounter(labelId, newFoundCount, wasFound, isNowFound) {
        const meta = labelMeta[labelId];
        if (!meta) return;

        meta.found = Number(newFoundCount || 0);
        syncItemBadgeAndButton(labelId);
        if (meta.groupId) {
            syncGroupBadgeAndButton(meta.groupId);
        }

        if (meta.isExploration && wasFound !== isNowFound) {
            CONFIG.totalExpFound = Math.max(0, CONFIG.totalExpFound + (isNowFound ? 1 : -1));
            syncExplorationProgressBar();
        } else {
            syncRewardEstimates();
        }
    }

    // ── Boot ───────────────────────────────────────────────────────────────
    restorePreferencesUI();
    applySidebarFilter();
    syncRewardEstimates();
    initLeafletMap();
    if (activeLabels.size > 0) {
        fetchAndRenderMarkers();
    }
})();
</script>
@endpush
