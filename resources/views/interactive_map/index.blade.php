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
        width: 355px;
        min-width: 320px;
        max-width: 90vw;
        background: linear-gradient(180deg, #111626 0%, #0d111d 100%);
        border-right: 1px solid rgba(229, 160, 41, 0.22);
        display: flex;
        flex-direction: column;
        z-index: 500;
        transition: transform 0.25s ease, margin-left 0.25s ease;
    }

    .imap-sidebar.collapsed {
        margin-left: -355px;
    }

    .imap-sidebar-header {
        padding: 0.85rem 1rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        background: rgba(15, 20, 35, 0.9);
    }

    .imap-sidebar-body {
        flex: 1;
        overflow-y: auto;
        padding: 0.75rem 0.85rem 1.25rem;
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
        font-size: 0.82rem;
    }

    .imap-select:focus {
        box-shadow: 0 0 0 0.18rem rgba(229, 160, 41, 0.25) !important;
        border-color: #e5a029 !important;
    }

    .imap-tab-btn {
        font-size: 0.78rem;
        padding: 0.35rem 0.6rem;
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
        margin-bottom: 0.6rem;
        overflow: hidden;
    }

    .imap-cat-group-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.52rem 0.7rem;
        cursor: pointer;
        user-select: none;
        background: rgba(255, 255, 255, 0.03);
        transition: background 0.15s ease;
    }

    .imap-cat-group-header:hover {
        background: rgba(229, 160, 41, 0.08);
    }

    .imap-cat-group-title {
        font-size: 0.82rem;
        font-weight: 600;
        color: #f8fafc;
        display: flex;
        align-items: center;
        gap: 0.45rem;
    }

    .imap-cat-children {
        padding: 0.4rem 0.45rem 0.5rem;
        display: grid;
        grid-template-columns: 1fr;
        gap: 0.3rem;
    }

    .imap-cat-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.45rem;
        padding: 0.38rem 0.55rem;
        border-radius: 8px;
        border: 1px solid transparent;
        background: rgba(15, 23, 42, 0.55);
        color: #cbd5e1;
        cursor: pointer;
        font-size: 0.78rem;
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
        font-size: 0.7rem;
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

    .imap-toggle-sidebar-btn {
        position: absolute;
        top: 12px;
        left: 12px;
        z-index: 600;
        background: rgba(15, 20, 35, 0.92);
        border: 1px solid rgba(229, 160, 41, 0.45);
        color: #ffd700;
        border-radius: 10px;
        padding: 0.4rem 0.65rem;
        font-size: 0.82rem;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.45);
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
                        <div class="fw-bold text-light" style="font-size: 0.92rem; line-height: 1.15;">Peta Interaktif</div>
                        <div class="text-secondary" style="font-size: 0.7rem;">HoYoLAB Official Data • Fokus Eksplorasi</div>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary d-lg-none" id="btnCloseSidebarMobile" title="Tutup Sidebar">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            {{-- Selector Akun Game --}}
            <div class="mb-2">
                <label class="form-label text-secondary mb-1" style="font-size: 0.7rem;">
                    <i class="bi bi-person-badge me-1 text-warning"></i>Akun Game (Penyimpanan Progres)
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
                    <label class="form-label text-secondary mb-1" style="font-size: 0.7rem;">
                        <i class="bi bi-globe-asia-australia me-1 text-info"></i>Wilayah Peta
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

            {{-- Progress Bar Eksplorasi --}}
            @if($activeRegion)
                @php
                    $expPct = $totalExpMarkers > 0 ? round(($totalExpFound / $totalExpMarkers) * 100, 1) : 0;
                @endphp
                <div class="p-2 rounded-3 mb-2" style="background: rgba(229, 160, 41, 0.08); border: 1px solid rgba(229, 160, 41, 0.22);">
                    <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 0.73rem;">
                        <span class="text-warning fw-semibold"><i class="bi bi-trophy-fill me-1"></i>Progres Eksplorasi</span>
                        <span class="text-light fw-bold" id="expSummaryText">{{ number_format($totalExpFound) }} / {{ number_format($totalExpMarkers) }} ({{ $expPct }}%)</span>
                    </div>
                    <div class="progress" style="height: 6px; background: rgba(255,255,255,0.1);">
                        <div id="expProgressBar" class="progress-bar bg-warning" role="progressbar" style="width: {{ $expPct }}%"></div>
                    </div>
                    @if($activeRegion->last_synced_at)
                        <div class="text-secondary mt-1" style="font-size: 0.66rem;">
                            Terakhir sync: {{ $activeRegion->last_synced_at->diffForHumans() }}
                        </div>
                    @endif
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
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2" style="font-size: 0.74rem;">
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" id="toggleHideFound">
                    <label class="form-check-label text-light" for="toggleHideFound">Sembunyikan Ditemukan</label>
                </div>
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" id="toggleAnchors" checked>
                    <label class="form-check-label text-light" for="toggleAnchors">Nama Wilayah</label>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top border-secondary border-opacity-25" style="font-size: 0.72rem;">
                <span class="text-secondary">Aktif: <strong id="activeFilterCount" class="text-warning">0</strong> kategori</span>
                <button type="button" id="btnClearFilters" class="btn btn-link btn-sm text-danger p-0 text-decoration-none" style="font-size: 0.72rem;">
                    <i class="bi bi-trash3 me-1"></i>Bersihkan
                </button>
            </div>
        </div>

        {{-- Daftar Kategori --}}
        <div class="imap-sidebar-body" id="categoryTreeContainer">
            @if(!$activeRegion)
                <div class="text-center py-4 px-2">
                    <i class="bi bi-cloud-download text-warning" style="font-size: 2.2rem;"></i>
                    <p class="text-light fw-semibold mt-2 mb-1">Data Peta Belum Disinkronkan</p>
                    <p class="text-secondary small mb-3">Klik tombol Sync di bawah untuk mengunduh peta & marker terbaru dari HoYoLAB Public API.</p>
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
                            <div class="imap-cat-group-title">
                                <i class="bi bi-chevron-down small text-warning group-chevron"></i>
                                <span>{{ $group['name'] }}</span>
                            </div>
                            <span class="imap-cat-badge">{{ $group['found_count'] }}/{{ $group['marker_count'] }}</span>
                        </div>
                        <div class="imap-cat-children" data-group-body="{{ $group['label_id'] }}">
                            @foreach($group['children'] as $child)
                                @php
                                    $isDone = $child['marker_count'] > 0 && $child['found_count'] >= $child['marker_count'];
                                @endphp
                                <button type="button"
                                        class="imap-cat-item"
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
                                    <span class="imap-cat-badge {{ $isDone ? 'complete' : '' }}" data-badge-label="{{ $child['label_id'] }}">
                                        {{ $child['found_count'] }}/{{ $child['marker_count'] }}
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </aside>

    {{-- ── CANVAS PETA LEAFLET ─────────────────────────────────────────── --}}
    <main class="imap-canvas-wrap">
        <button type="button" class="imap-toggle-sidebar-btn" id="btnToggleSidebar" title="Buka / Tutup Panel Filter">
            <i class="bi bi-layout-sidebar-inset me-1"></i>Filter
        </button>

        <div class="imap-floating-status" id="mapStatusPill">
            <i class="bi bi-geo-alt-fill text-warning"></i>
            <span id="mapStatusText">Pilih kategori di kiri untuk menampilkan marker</span>
        </div>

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
        'name'           => $activeRegion->name,
        'total_width'    => $activeRegion->total_width,
        'total_height'   => $activeRegion->total_height,
        'origin_x'       => $activeRegion->origin_x,
        'origin_y'       => $activeRegion->origin_y,
        'slices'         => $activeRegion->slices_json ?? [],
        'anchors'        => $activeRegion->anchors_json ?? [],
    ] : null;
@endphp
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
(function () {
    'use strict';

    const CONFIG = {
        csrfToken: @json(csrf_token()),
        activeAccountId: @json($activeAccount?->id),
        activeRegion: @json($activeRegionPayload),
        totalExpMarkers: @json($totalExpMarkers),
        totalExpFound: @json($totalExpFound),
        routes: {
            index: @json(route('interactive-map.index')),
            markers: @json(route('interactive-map.markers')),
            pointDetailBase: @json(url('interactive-map/point')),
            toggleFound: @json(route('interactive-map.toggle-found')),
            sync: @json(route('interactive-map.sync')),
        }
    };

    const STORAGE_KEY_LABELS = CONFIG.activeRegion
        ? `genshin_imap_labels_${CONFIG.activeRegion.hoyolab_map_id}`
        : 'genshin_imap_labels_2';

    // State
    let map = null;
    let markerLayer = null;
    let anchorLayer = null;
    let activeLabels = new Set();
    let labelMeta = {}; // label_id -> { title, icon, total, found, isExploration }
    let loadedMarkers = []; // semua marker untuk activeLabels saat ini
    let renderedMarkerMap = new Map(); // point_id -> L.Marker
    let currentTabMode = 'exploration';
    let hideFound = false;
    let showAnchors = true;

    // ── Helper UI ──────────────────────────────────────────────────────────
    const sidebarEl       = document.getElementById('imapSidebar');
    const statusTextEl    = document.getElementById('mapStatusText');
    const activeCountEl   = document.getElementById('activeFilterCount');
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

    // ── Sidebar Toggle ─────────────────────────────────────────────────────
    document.getElementById('btnToggleSidebar')?.addEventListener('click', () => {
        sidebarEl?.classList.toggle('collapsed');
        setTimeout(() => map && map.invalidateSize(), 280);
    });
    document.getElementById('btnCloseSidebarMobile')?.addEventListener('click', () => {
        sidebarEl?.classList.add('collapsed');
    });

    // ── Account & Map Selectors ────────────────────────────────────────────
    document.getElementById('accountSelector')?.addEventListener('change', (e) => {
        const url = new URL(CONFIG.routes.index, window.location.origin);
        url.searchParams.set('account_id', e.target.value);
        if (CONFIG.activeRegion) {
            url.searchParams.set('map_id', CONFIG.activeRegion.hoyolab_map_id);
        }
        window.location.href = url.toString();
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

        const url = new URL(CONFIG.routes.index, window.location.origin);
        url.searchParams.set('map_id', mapId);
        if (CONFIG.activeAccountId) {
            url.searchParams.set('account_id', CONFIG.activeAccountId);
        }
        window.location.href = url.toString();
    });

    // ── Sync Map Action ────────────────────────────────────────────────────
    async function triggerMapSync(mapId) {
        Swal.fire({
            title: 'Menyinkronkan Peta HoYoLAB...',
            html: 'Mengunduh potongan peta, kategori, dan titik marker terbaru.<br><small class="text-secondary">Untuk Teyvat (90.000+ marker) bisa memakan waktu 15–30 detik.</small>',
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

            const url = new URL(CONFIG.routes.index, window.location.origin);
            url.searchParams.set('map_id', mapId);
            if (CONFIG.activeAccountId) {
                url.searchParams.set('account_id', CONFIG.activeAccountId);
            }
            window.location.href = url.toString();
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
            title: btn.dataset.labelTitle || 'Marker',
            icon: btn.dataset.labelIcon || '',
            total: Number(btn.dataset.total || 0),
            found: Number(btn.dataset.found || 0),
            isExploration: btn.dataset.isExploration === '1',
        };

        btn.addEventListener('click', () => {
            if (activeLabels.has(lid)) {
                activeLabels.delete(lid);
                btn.classList.remove('active');
            } else {
                activeLabels.add(lid);
                btn.classList.add('active');
            }
            saveActiveLabels();
            fetchAndRenderMarkers();
        });
    });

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
    }

    toggleHideEl?.addEventListener('change', (e) => {
        hideFound = e.target.checked;
        renderVisibleMarkers();
    });

    toggleAnchorsEl?.addEventListener('change', (e) => {
        showAnchors = e.target.checked;
        renderAnchors();
    });

    document.getElementById('btnClearFilters')?.addEventListener('click', () => {
        activeLabels.clear();
        document.querySelectorAll('.imap-cat-item.active').forEach((el) => el.classList.remove('active'));
        saveActiveLabels();
        loadedMarkers = [];
        if (markerLayer) markerLayer.clearLayers();
        renderedMarkerMap.clear();
        if (activeCountEl) activeCountEl.textContent = '0';
        setStatus('Pilih kategori di kiri untuk menampilkan marker');
    });

    function saveActiveLabels() {
        try {
            localStorage.setItem(STORAGE_KEY_LABELS, JSON.stringify(Array.from(activeLabels)));
        } catch (_) {}
        if (activeCountEl) activeCountEl.textContent = String(activeLabels.size);
    }

    function restoreActiveLabels() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY_LABELS);
            if (!raw) return;
            const arr = JSON.parse(raw);
            if (!Array.isArray(arr)) return;
            arr.forEach((lid) => {
                const idNum = Number(lid);
                if (labelMeta[idNum]) {
                    activeLabels.add(idNum);
                    document.querySelector(`.imap-cat-item[data-label-id="${idNum}"]`)?.classList.add('active');
                }
            });
            if (activeCountEl) activeCountEl.textContent = String(activeLabels.size);
        } catch (_) {}
    }

    // ── Inisialisasi Leaflet Map ───────────────────────────────────────────
    function initLeafletMap() {
        const region = CONFIG.activeRegion;
        if (!region || !region.slices || region.slices.length === 0) {
            setStatus('Belum ada data peta — klik tombol Sync di sidebar');
            return;
        }

        // Custom CRS Simple dengan skala 1/32 agar zoom level 0..6 mulus & presisi
        const SCALE = 1 / 32;
        const HoYoCRS = L.extend({}, L.CRS.Simple, {
            transformation: new L.Transformation(SCALE, 0, -SCALE, 0),
        });

        const rows = region.slices.length;
        const cols = region.slices[0]?.length || 1;
        const sliceW = region.total_width / cols;
        const sliceH = region.total_height / rows;
        const originX = region.origin_x;
        const originY = region.origin_y;

        // Batas total peta dalam koordinat [lat = -y, lng = x]
        const minX = -originX;
        const maxX = region.total_width - originX;
        const minY = -originY;
        const maxY = region.total_height - originY;
        const mapBounds = [[-maxY, minX], [-minY, maxX]];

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

        // Render seluruh potongan gambar (slices) HoYoLAB
        for (let r = 0; r < rows; r++) {
            const rowSlices = region.slices[r] || [];
            for (let c = 0; c < rowSlices.length; c++) {
                const url = rowSlices[c];
                if (!url) continue;

                const xMin = c * sliceW - originX;
                const xMax = (c + 1) * sliceW - originX;
                const yMin = r * sliceH - originY;
                const yMax = (r + 1) * sliceH - originY;

                // [south, west], [north, east] -> lat = -y, lng = x
                const bounds = [[-yMax, xMin], [-yMin, xMax]];
                L.imageOverlay(url, bounds, { interactive: false }).addTo(map);
            }
        }

        // Pusatkan peta ke origin (atau tengah peta jika di luar)
        map.fitBounds(mapBounds);
        if (region.hoyolab_map_id === 2) {
            map.setView([0, 0], 2);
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

        CONFIG.activeRegion.anchors.forEach((a) => {
            if (!a.is_parent && z < 3) return;
            if (a.is_parent && z > 4.5) return;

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
            setStatus('Pilih kategori di kiri untuk menampilkan marker');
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

            const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error('Gagal memuat marker');
            const data = await res.json();

            loadedMarkers = Array.isArray(data.markers) ? data.markers : [];
            renderVisibleMarkers();
        } catch (err) {
            setStatus('Gagal memuat marker: ' + err.message);
        }
    }

    function createPinIcon(meta, isFound) {
        const iconHtml = meta?.icon
            ? `<img src="${escapeHtml(meta.icon)}" alt="" loading="lazy">`
            : `<i class="bi bi-geo-alt-fill text-warning"></i>`;

        return L.divIcon({
            className: '',
            html: `<div class="imap-pin ${isFound ? 'is-found' : ''}">${iconHtml}</div>`,
            iconSize: [30, 30],
            iconAnchor: [15, 15],
            popupAnchor: [0, -16],
        });
    }

    function renderVisibleMarkers() {
        if (!map || !markerLayer) return;

        markerLayer.clearLayers();
        renderedMarkerMap.clear();

        if (loadedMarkers.length === 0) {
            if (activeLabels.size > 0) setStatus('Tidak ada marker untuk kategori ini');
            return;
        }

        const bounds = map.getBounds().pad(0.25);
        const useCulling = loadedMarkers.length > 350;
        let visibleCount = 0;
        let foundCount = 0;

        for (let i = 0; i < loadedMarkers.length; i++) {
            const m = loadedMarkers[i];
            if (m.found) foundCount++;
            if (hideFound && m.found) continue;

            const latlng = L.latLng(-m.y, m.x);
            if (useCulling && !bounds.contains(latlng)) continue;

            const meta = labelMeta[m.label_id] || { title: 'Marker', icon: '' };
            const leafletMarker = L.marker(latlng, {
                icon: createPinIcon(meta, m.found),
            });

            leafletMarker.on('click', () => openMarkerPopup(leafletMarker, m, meta));
            leafletMarker.addTo(markerLayer);
            renderedMarkerMap.set(m.point_id, leafletMarker);
            visibleCount++;
        }

        const remaining = loadedMarkers.length - foundCount;
        setStatus(`Menampilkan ${visibleCount.toLocaleString('id-ID')} di layar • Total ${loadedMarkers.length.toLocaleString('id-ID')} (${remaining.toLocaleString('id-ID')} tersisa)`);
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
        leafletMarker.bindPopup(buildPopupShell(m, meta, null, true), { maxWidth: 320 }).openPopup();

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
                            is_found: !m.found,
                        }),
                    });
                    const data = await res.json();
                    if (!res.ok || !data.ok) throw new Error(data.message || 'Gagal menyimpan status');

                    const wasFound = m.found;
                    m.found = Boolean(data.is_found);

                    // Update ikon marker di peta
                    leafletMarker.setIcon(createPinIcon(meta, m.found));

                    // Update badge jumlah found di sidebar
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
        const badge = document.querySelector(`[data-badge-label="${labelId}"]`);
        if (badge) {
            badge.textContent = `${meta.found}/${meta.total}`;
            badge.classList.toggle('complete', meta.total > 0 && meta.found >= meta.total);
        }

        // Update total progres eksplorasi di atas sidebar jika kategori eksplorasi
        if (meta.isExploration && wasFound !== isNowFound) {
            CONFIG.totalExpFound = Math.max(0, CONFIG.totalExpFound + (isNowFound ? 1 : -1));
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
        }
    }

    // ── Boot ───────────────────────────────────────────────────────────────
    applySidebarFilter();
    initLeafletMap();
    restoreActiveLabels();
    if (activeLabels.size > 0) {
        fetchAndRenderMarkers();
    }
})();
</script>
@endpush
