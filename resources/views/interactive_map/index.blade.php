@extends('layout.main')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css" crossorigin="" />
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css" crossorigin="" />
<style>
    html, body {
        height: 100%;
        height: 100dvh;
        height: var(--imap-vh, 100dvh);
        margin: 0;
        overflow: hidden;
    }

    body {
        display: flex;
        flex-direction: column;
        background-color: #0b0e17;
        overflow-x: hidden;
    }

    .imap-shell {
        display: flex;
        flex: 1 1 auto;
        min-height: 0;
        height: auto;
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

    .imap-dashboard-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        background: rgba(15, 20, 35, 0.92);
        border: 1px solid rgba(148, 163, 184, 0.42);
        color: #f1f5f9;
        border-radius: 10px;
        padding: 0.4rem 0.68rem;
        font-size: 0.82rem;
        font-weight: 500;
        text-decoration: none;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.45);
        transition: all 0.16s ease;
    }

    .imap-dashboard-btn:hover {
        background: rgba(30, 41, 59, 0.98);
        border-color: rgba(229, 160, 41, 0.72);
        color: #ffd700;
    }

    .imap-back-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.28rem;
        padding: 0.28rem 0.55rem;
        border-radius: 8px;
        border: 1px solid rgba(229, 160, 41, 0.38);
        background: rgba(229, 160, 41, 0.1);
        color: #ffd700;
        font-size: 0.73rem;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        flex-shrink: 0;
        transition: all 0.15s ease;
    }

    .imap-back-btn:hover {
        background: rgba(229, 160, 41, 0.22);
        border-color: rgba(255, 215, 0, 0.7);
        color: #fff;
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
        bottom: calc(18px + env(safe-area-inset-bottom, 0px));
        transform: translateX(-50%);
        z-index: 700;
        background: rgba(15, 22, 38, 0.96);
        border: 1px solid rgba(56, 189, 248, 0.55);
        border-radius: 14px;
        padding: 0.55rem 0.9rem;
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.7);
        backdrop-filter: blur(8px);
        display: none;
        align-items: center;
        justify-content: space-between;
        gap: 0.65rem;
        flex-wrap: wrap;
        max-width: calc(100% - 24px);
    }

    .imap-multi-bar.open {
        display: flex;
    }

    .imap-multi-bar-meta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }

    .imap-multi-bar-hint {
        display: none;
        font-size: 0.69rem;
        color: #94a3b8;
    }

    .imap-multi-bar-actions {
        display: flex;
        align-items: center;
        gap: 0.35rem;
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

    /* ── Altitude Filter & Layered Exploration UI ────────────────────────── */
    .imap-alt-group {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 0.28rem;
        margin-bottom: 0.5rem;
    }

    .imap-alt-btn {
        font-size: 0.69rem;
        padding: 0.26rem 0.35rem;
        border-radius: 7px;
        border: 1px solid rgba(255, 255, 255, 0.12);
        background: rgba(255, 255, 255, 0.04);
        color: #cbd5e1;
        cursor: pointer;
        transition: all 0.15s ease;
        white-space: nowrap;
        text-align: center;
    }

    .imap-alt-btn:hover {
        border-color: rgba(167, 139, 250, 0.55);
        color: #fff;
    }

    .imap-alt-btn.active {
        background: rgba(139, 92, 246, 0.24);
        border-color: #a78bfa;
        color: #ede9fe;
        font-weight: 600;
    }

    .imap-layer-btn {
        background: rgba(15, 20, 35, 0.92);
        border: 1px solid rgba(167, 139, 250, 0.52);
        color: #ddd6fe;
        border-radius: 10px;
        padding: 0.4rem 0.7rem;
        font-size: 0.82rem;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.45);
        transition: all 0.16s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
    }

    .imap-layer-btn:hover {
        border-color: #c4b5fd;
        color: #fff;
        background: rgba(109, 40, 217, 0.35);
    }

    .imap-layer-btn.active {
        background: linear-gradient(135deg, #6d28d9, #0ea5e9);
        border-color: #c4b5fd;
        color: #fff;
        font-weight: 600;
        box-shadow: 0 0 18px rgba(139, 92, 246, 0.55);
    }

    .imap-layer-btn .badge {
        font-size: 0.66rem;
        background: rgba(255, 255, 255, 0.16);
        color: #f8fafc;
    }

    /* Dim overworld tiles cleanly when an underground floor overlay is active */
    #leaflet-map.imap-layered-active .leaflet-tile-pane {
        opacity: 0.38;
        filter: saturate(0.58) brightness(0.7);
        transition: opacity 0.25s ease, filter 0.25s ease;
    }

    /* Corner badge on underground / underwater regular pins */
    .imap-pin-layer-tag {
        position: absolute;
        left: -5px;
        bottom: -5px;
        width: 15px;
        height: 15px;
        border-radius: 50%;
        font-size: 8px;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1.5px solid #0f172a;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.7);
    }

    .imap-pin-layer-tag.sign-underground {
        background: #8b5cf6;
        color: #f5f3ff;
    }

    .imap-pin-layer-tag.sign-underwater {
        background: #06b6d4;
        color: #ecfeff;
    }

    .imap-pin-layer-tag.sign-submerged {
        background: #0284c7;
        color: #e0f2fe;
    }

    .imap-pin.is-other-floor {
        opacity: 0.24 !important;
        filter: grayscale(65%);
        transform: scale(0.86);
    }

    .imap-pin.is-active-floor {
        box-shadow: 0 0 0 2px rgba(167, 139, 250, 0.55), 0 3px 10px rgba(0, 0, 0, 0.75);
    }

    /* On-map clickable Layered Zone badge */
    .imap-zone-pin {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        padding: 3px 7px;
        border-radius: 99px;
        background: rgba(15, 23, 42, 0.92);
        border: 1.5px solid #a78bfa;
        color: #ede9fe;
        font-size: 10px;
        font-weight: 700;
        white-space: nowrap;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.75), 0 0 10px rgba(139, 92, 246, 0.35);
        transform: translate(-50%, -50%);
        cursor: pointer;
        transition: transform 0.15s ease, border-color 0.15s ease, background 0.15s ease;
    }

    .imap-zone-pin:hover {
        transform: translate(-50%, -50%) scale(1.12);
        background: #5b21b6;
        border-color: #ffd700;
        color: #fff;
        z-index: 9500 !important;
    }

    .imap-zone-pin.is-current-zone {
        background: linear-gradient(135deg, #6d28d9, #0284c7);
        border-color: #ffd700;
        color: #fff;
    }

    /* Drawer Daftar Zona Berlapis */
    .imap-layer-drawer {
        position: absolute;
        top: 58px;
        left: 12px;
        width: 340px;
        max-width: calc(100% - 24px);
        max-height: calc(100% - 82px);
        z-index: 640;
        background: rgba(14, 19, 34, 0.96);
        border: 1px solid rgba(167, 139, 250, 0.45);
        border-radius: 14px;
        box-shadow: 0 16px 40px rgba(0, 0, 0, 0.78);
        backdrop-filter: blur(10px);
        display: none;
        flex-direction: column;
        overflow: hidden;
    }

    .imap-layer-drawer.open {
        display: flex;
    }

    .imap-layer-drawer-header {
        padding: 0.65rem 0.8rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.09);
        background: rgba(109, 40, 217, 0.14);
    }

    .imap-layer-drawer-list {
        flex: 1;
        overflow-y: auto;
        padding: 0.45rem;
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
    }

    .imap-layer-drawer-list::-webkit-scrollbar,
    .imap-entrance-body::-webkit-scrollbar,
    .imap-floor-list::-webkit-scrollbar {
        width: 5px;
    }
    .imap-layer-drawer-list::-webkit-scrollbar-thumb,
    .imap-entrance-body::-webkit-scrollbar-thumb,
    .imap-floor-list::-webkit-scrollbar-thumb {
        background: rgba(167, 139, 250, 0.4);
        border-radius: 99px;
    }

    .imap-zone-card {
        width: 100%;
        text-align: left;
        padding: 0.5rem 0.65rem;
        border-radius: 9px;
        border: 1px solid rgba(255, 255, 255, 0.08);
        background: rgba(255, 255, 255, 0.035);
        color: #e2e8f0;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .imap-zone-card:hover {
        background: rgba(139, 92, 246, 0.16);
        border-color: rgba(167, 139, 250, 0.55);
    }

    .imap-zone-card.active {
        background: rgba(139, 92, 246, 0.26);
        border-color: #c4b5fd;
    }

    /* Floating Floor Switcher Dock (Genshin Impact multi-layer style) */
    .imap-floor-dock {
        position: absolute;
        right: 14px;
        bottom: 18px;
        width: 285px;
        max-width: calc(100% - 28px);
        z-index: 650;
        background: rgba(13, 19, 34, 0.95);
        border: 1px solid rgba(167, 139, 250, 0.52);
        border-radius: 14px;
        box-shadow: 0 14px 36px rgba(0, 0, 0, 0.78);
        backdrop-filter: blur(10px);
        display: none;
        flex-direction: column;
        overflow: hidden;
    }

    .imap-floor-dock.open {
        display: flex;
    }

    .imap-floor-dock-head {
        padding: 0.6rem 0.75rem;
        background: linear-gradient(135deg, rgba(109, 40, 217, 0.34), rgba(14, 165, 233, 0.18));
        border-bottom: 1px solid rgba(255, 255, 255, 0.09);
    }

    .imap-floor-list {
        max-height: 225px;
        overflow-y: auto;
        padding: 0.45rem;
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
    }

    .imap-floor-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.45rem;
        width: 100%;
        padding: 0.42rem 0.58rem;
        border-radius: 8px;
        border: 1px solid rgba(255, 255, 255, 0.09);
        background: rgba(255, 255, 255, 0.04);
        color: #cbd5e1;
        font-size: 0.76rem;
        cursor: pointer;
        text-align: left;
        transition: all 0.15s ease;
    }

    .imap-floor-item:hover {
        border-color: rgba(167, 139, 250, 0.55);
        background: rgba(139, 92, 246, 0.14);
        color: #fff;
    }

    .imap-floor-item.active {
        background: rgba(139, 92, 246, 0.3);
        border-color: #c4b5fd;
        color: #fff;
        font-weight: 600;
    }

    .imap-floor-code {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 28px;
        padding: 0.1rem 0.32rem;
        border-radius: 6px;
        font-size: 0.67rem;
        font-weight: 700;
        background: rgba(167, 139, 250, 0.22);
        color: #ddd6fe;
        flex-shrink: 0;
    }

    .imap-floor-item.active .imap-floor-code {
        background: #ffd700;
        color: #111827;
    }

    .imap-floor-dock-foot {
        padding: 0.5rem 0.7rem 0.6rem;
        border-top: 1px solid rgba(255, 255, 255, 0.08);
        background: rgba(10, 14, 25, 0.72);
    }

    /* Panel Petunjuk Akses Masuk (Entrance Guidance) */
    .imap-entrance-panel {
        position: absolute;
        top: 56px;
        right: 14px;
        width: 345px;
        max-width: calc(100% - 28px);
        max-height: calc(100% - 80px);
        z-index: 660;
        background: rgba(13, 19, 34, 0.97);
        border: 1px solid rgba(56, 189, 248, 0.55);
        border-radius: 14px;
        box-shadow: 0 16px 42px rgba(0, 0, 0, 0.82);
        backdrop-filter: blur(10px);
        display: none;
        flex-direction: column;
        overflow: hidden;
    }

    .imap-entrance-panel.open {
        display: flex;
    }

    .imap-entrance-head {
        padding: 0.65rem 0.8rem;
        background: linear-gradient(135deg, rgba(2, 132, 199, 0.34), rgba(109, 40, 217, 0.24));
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .imap-entrance-body {
        flex: 1;
        overflow-y: auto;
        padding: 0.55rem 0.65rem 0.75rem;
        display: flex;
        flex-direction: column;
        gap: 0.55rem;
    }

    .imap-entrance-card {
        background: rgba(255, 255, 255, 0.035);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 10px;
        padding: 0.58rem 0.68rem;
        transition: border-color 0.15s ease, background 0.15s ease;
    }

    .imap-entrance-card.is-selected {
        border-color: #38bdf8;
        background: rgba(56, 189, 248, 0.1);
    }

    .imap-entrance-num {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 22px;
        height: 22px;
        border-radius: 50%;
        background: #0284c7;
        color: #fff;
        font-size: 0.68rem;
        font-weight: 800;
        flex-shrink: 0;
    }

    /* Pulsing Entrance & Waypoint Guide Pins on Map */
    @keyframes imapPulseRing {
        0% { box-shadow: 0 0 0 0 rgba(56, 189, 248, 0.75), 0 3px 12px rgba(0, 0, 0, 0.8); }
        70% { box-shadow: 0 0 0 12px rgba(56, 189, 248, 0), 0 3px 12px rgba(0, 0, 0, 0.8); }
        100% { box-shadow: 0 0 0 0 rgba(56, 189, 248, 0), 0 3px 12px rgba(0, 0, 0, 0.8); }
    }

    .imap-entrance-pin {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: linear-gradient(135deg, #0369a1, #4f46e5);
        border: 2.5px solid #38bdf8;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        animation: imapPulseRing 1.9s infinite;
        cursor: pointer;
    }

    .imap-entrance-pin img {
        width: 22px;
        height: 22px;
        object-fit: contain;
    }

    .imap-entrance-pin-tag {
        position: absolute;
        top: -7px;
        right: -7px;
        background: #ffd700;
        color: #0f172a;
        font-size: 9px;
        font-weight: 900;
        padding: 1px 4px;
        border-radius: 99px;
        border: 1.5px solid #0f172a;
        line-height: 1.1;
    }

    .imap-wp-guide-pin {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: rgba(15, 23, 42, 0.94);
        border: 2px solid #ffd700;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        box-shadow: 0 0 14px rgba(255, 215, 0, 0.65);
    }

    .imap-wp-guide-pin img {
        width: 20px;
        height: 20px;
        object-fit: contain;
    }

    .imap-wp-guide-pin-tag {
        position: absolute;
        bottom: -7px;
        left: 50%;
        transform: translateX(-50%);
        background: #ffd700;
        color: #111827;
        font-size: 8px;
        font-weight: 900;
        padding: 0 4px;
        border-radius: 4px;
        white-space: nowrap;
    }

    /* ── Collapsible Sidebar Sections & Grouping Toolbar ─────────────────── */
    .imap-sidebar-topbar {
        padding: 0.62rem 0.9rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        background: rgba(15, 20, 35, 0.96);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        flex-shrink: 0;
    }

    .imap-section-card {
        background: rgba(18, 25, 43, 0.78);
        border: 1px solid rgba(255, 255, 255, 0.09);
        border-radius: 10px;
        margin-bottom: 0.6rem;
        overflow: hidden;
    }

    .imap-section-header {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.45rem;
        padding: 0.5rem 0.7rem;
        background: rgba(255, 255, 255, 0.035);
        border: 0;
        color: #f1f5f9;
        cursor: pointer;
        text-align: left;
        transition: background 0.15s ease;
    }

    .imap-section-header:hover {
        background: rgba(229, 160, 41, 0.1);
    }

    .imap-section-title {
        display: inline-flex;
        align-items: center;
        gap: 0.42rem;
        font-size: 0.77rem;
        font-weight: 700;
        color: #f8fafc;
        white-space: nowrap;
    }

    .imap-section-summary {
        font-size: 0.67rem;
        color: #fbbf24;
        background: rgba(229, 160, 41, 0.13);
        border: 1px solid rgba(229, 160, 41, 0.28);
        padding: 0.1rem 0.45rem;
        border-radius: 99px;
        max-width: 155px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .imap-section-chevron {
        font-size: 0.72rem;
        color: #94a3b8;
        transition: transform 0.18s ease;
        flex-shrink: 0;
    }

    .imap-section-card.is-collapsed .imap-section-chevron {
        transform: rotate(-90deg);
    }

    .imap-section-body {
        padding: 0.62rem 0.7rem 0.7rem;
        border-top: 1px solid rgba(255, 255, 255, 0.07);
    }

    .imap-section-card.is-collapsed .imap-section-body {
        display: none;
    }

    .imap-groups-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        padding: 0.25rem 0.1rem 0.45rem;
        margin-bottom: 0.15rem;
    }

    .imap-collapse-all-btn {
        font-size: 0.69rem;
        padding: 0.16rem 0.52rem;
        border-radius: 7px;
        border: 1px solid rgba(229, 160, 41, 0.35);
        background: rgba(229, 160, 41, 0.09);
        color: #fde68a;
        cursor: pointer;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        white-space: nowrap;
    }

    .imap-collapse-all-btn:hover {
        background: rgba(229, 160, 41, 0.22);
        border-color: #e5a029;
        color: #fff;
    }

    /* ── Marker Clustering (Akasha Hub Dark-Gold Theme) ───────────────────── */
    .imap-cluster-icon {
        background: transparent !important;
        border: 0 !important;
    }

    .imap-cluster-bubble {
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        font-weight: 800;
        color: #fff;
        box-shadow: 0 3px 12px rgba(0, 0, 0, 0.72);
        transition: transform 0.15s ease;
    }

    .imap-cluster-bubble:hover {
        transform: scale(1.1);
    }

    .imap-cluster-sm {
        width: 34px;
        height: 34px;
        font-size: 11px;
        background: radial-gradient(circle at 35% 35%, #d97706, #78350f);
        border: 2px solid #fbbf24;
        box-shadow: 0 0 0 4px rgba(251, 191, 36, 0.22), 0 3px 10px rgba(0, 0, 0, 0.7);
    }

    .imap-cluster-md {
        width: 40px;
        height: 40px;
        font-size: 12px;
        background: radial-gradient(circle at 35% 35%, #0284c7, #1e3a8a);
        border: 2px solid #38bdf8;
        box-shadow: 0 0 0 5px rgba(56, 189, 248, 0.24), 0 4px 14px rgba(0, 0, 0, 0.75);
    }

    .imap-cluster-lg {
        width: 46px;
        height: 46px;
        font-size: 12px;
        background: radial-gradient(circle at 35% 35%, #7c3aed, #3b0764);
        border: 2.5px solid #c4b5fd;
        box-shadow: 0 0 0 6px rgba(167, 139, 250, 0.28), 0 4px 16px rgba(0, 0, 0, 0.8);
    }

    /* ── Marker Note Badge & Popup Note Box ───────────────────────────────── */
    .imap-pin-note-tag {
        position: absolute;
        right: -5px;
        top: -5px;
        width: 15px;
        height: 15px;
        border-radius: 50%;
        background: #f59e0b;
        color: #111827;
        font-size: 8px;
        font-weight: 900;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1.5px solid #0f172a;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.75);
    }

    .imap-note-box {
        background: rgba(245, 158, 11, 0.08);
        border: 1px solid rgba(245, 158, 11, 0.28);
        border-radius: 8px;
        padding: 0.45rem 0.55rem;
        margin-top: 0.45rem;
    }

    .imap-note-input {
        width: 100%;
        background: rgba(11, 15, 27, 0.92);
        border: 1px solid rgba(255, 255, 255, 0.14);
        border-radius: 6px;
        color: #f8fafc;
        font-size: 0.74rem;
        line-height: 1.4;
        padding: 0.34rem 0.48rem;
        resize: vertical;
        min-height: 44px;
        max-height: 110px;
    }

    .imap-note-input:focus {
        outline: none;
        border-color: #f59e0b;
        box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.2);
    }

    .imap-popup-meta-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.35rem;
        margin-bottom: 0.45rem;
    }

    .imap-tr-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        font-size: 0.64rem;
        font-weight: 600;
        padding: 0.14rem 0.42rem;
        border-radius: 999px;
        background: rgba(56, 189, 248, 0.14);
        border: 1px solid rgba(56, 189, 248, 0.38);
        color: #7dd3fc;
    }

    .imap-tr-badge.is-original {
        background: rgba(148, 163, 184, 0.14);
        border-color: rgba(148, 163, 184, 0.38);
        color: #cbd5e1;
    }

    .imap-popup-mini-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.24rem;
        font-size: 0.66rem;
        font-weight: 600;
        padding: 0.14rem 0.45rem;
        border-radius: 6px;
        border: 1px solid rgba(255, 255, 255, 0.18);
        background: rgba(255, 255, 255, 0.06);
        color: #e2e8f0;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .imap-popup-mini-btn:hover {
        background: rgba(229, 160, 41, 0.2);
        border-color: rgba(255, 215, 0, 0.55);
        color: #ffd700;
    }

    @media (max-width: 991.98px) {
        .imap-sidebar {
            position: absolute;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 950;
            box-shadow: 8px 0 28px rgba(0, 0, 0, 0.65);
        }
        .imap-sidebar.collapsed {
            margin-left: 0;
            transform: translateX(-105%);
        }
        .imap-floor-dock {
            width: 260px;
            bottom: calc(12px + env(safe-area-inset-bottom, 0px));
            right: 10px;
        }
        .imap-entrance-panel {
            top: 54px;
            right: 10px;
            left: 10px;
            width: auto;
            max-height: 55vh;
        }
    }

    @media (max-width: 767.98px) {
        .imap-top-controls {
            top: 8px;
            left: 8px;
            right: 8px;
            gap: 0.32rem;
        }
        .imap-dashboard-btn,
        .imap-toggle-sidebar-btn,
        .imap-layer-btn,
        .imap-multi-btn {
            padding: 0.34rem 0.55rem;
            font-size: 0.75rem;
            border-radius: 9px;
        }
        .imap-floating-status {
            top: auto;
            left: 52px;
            right: 8px;
            bottom: calc(10px + env(safe-area-inset-bottom, 0px));
            font-size: 0.7rem;
            padding: 0.3rem 0.55rem;
            max-width: calc(100% - 60px);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .imap-floating-status span {
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .leaflet-bottom.leaflet-left {
            bottom: calc(6px + env(safe-area-inset-bottom, 0px)) !important;
            transition: bottom 0.18s ease;
        }

        /* Multi Tandai Bar di HP: fixed ke viewport nyata + safe-area agar tidak pernah terpotong di bawah */
        .imap-multi-bar {
            position: fixed;
            left: 10px;
            right: 10px;
            bottom: calc(12px + env(safe-area-inset-bottom, 0px));
            transform: none;
            width: auto;
            max-width: none;
            z-index: 900;
            flex-direction: column;
            align-items: stretch;
            gap: 0.45rem;
            padding: 0.55rem 0.7rem;
            border-radius: 13px;
        }
        .imap-multi-bar-hint {
            display: inline;
        }
        .imap-multi-bar-actions {
            width: 100%;
            gap: 0.38rem;
        }
        .imap-multi-bar-actions .btn {
            min-height: 34px;
            font-size: 0.75rem !important;
            white-space: nowrap;
        }
        .imap-multi-bar-actions #btnMultiMarkDone {
            flex: 1 1 auto;
        }

        /* Saat Multi Tandai aktif di HP, angkat kontrol zoom & dock lapisan agar tidak bertumpuk */
        .imap-canvas-wrap.multi-select-active .leaflet-bottom.leaflet-left {
            bottom: calc(104px + env(safe-area-inset-bottom, 0px)) !important;
        }
        .imap-canvas-wrap.multi-select-active .imap-floor-dock {
            bottom: calc(108px + env(safe-area-inset-bottom, 0px));
        }
        .imap-canvas-wrap.multi-select-active .imap-floating-status {
            display: none;
        }
    }
</style>
@endpush

@section('content')
<div class="imap-shell">
    {{-- ── SIDEBAR KIRI ─────────────────────────────────────────────────── --}}
    <aside id="imapSidebar" class="imap-sidebar">
        {{-- Sticky Compact Header --}}
        <div class="imap-sidebar-topbar">
            <div class="d-flex align-items-center gap-2 text-truncate min-w-0">
                <i class="bi bi-compass-fill text-warning fs-5 flex-shrink-0"></i>
                <div class="text-truncate">
                    <div class="fw-bold text-light text-truncate" style="font-size: 0.9rem; line-height: 1.15;">Peta Interaktif</div>
                    <div class="text-secondary text-truncate" style="font-size: 0.67rem;">HoYoLAB Official v2 • Fokus Eksplorasi</div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                <a href="{{ route('inventory.dashboard') }}" class="imap-back-btn" id="btnBackToDashboardSidebar" title="Kembali ke Dashboard">
                    <i class="bi bi-arrow-left"></i>
                    <span>Dashboard</span>
                </a>
                <button type="button" class="btn btn-sm btn-outline-secondary d-lg-none" id="btnCloseSidebarMobile" title="Tutup Sidebar">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        </div>

        {{-- Scrollable Body: Section 1 + Section 2 + Daftar Grup Kategori --}}
        <div class="imap-sidebar-body">
            @php
                $sec1Parts = [];
                if ($activeAccount) {
                    $sec1Parts[] = $activeAccount->nickname ?: ('UID ' . $activeAccount->uid);
                }
                if ($activeArea) {
                    $sec1Parts[] = $activeArea['name'];
                } elseif ($activeRegion) {
                    $sec1Parts[] = $activeRegion->name_en ?: $activeRegion->name;
                }
                $sec1Summary = !empty($sec1Parts) ? implode(' • ', $sec1Parts) : 'Belum diatur';
                $expPct = ($activeRegion && $totalExpMarkers > 0) ? round(($totalExpFound / $totalExpMarkers) * 100, 1) : 0;
            @endphp

            {{-- ── SECTION 1: Akun Game, Peta Utama, & Pilih Wilayah ────────── --}}
            <section class="imap-section-card {{ $activeRegion ? 'is-collapsed' : '' }}" id="sidebarSection1" data-collapsible-section="setup">
                <button type="button" class="imap-section-header" data-toggle-section="setup" aria-expanded="{{ $activeRegion ? 'false' : 'true' }}">
                    <span class="imap-section-title">
                        <i class="bi bi-sliders2 text-warning"></i>
                        <span>1. Akun, Peta &amp; Wilayah</span>
                    </span>
                    <span class="d-flex align-items-center gap-1 min-w-0">
                        <span class="imap-section-summary" title="{{ $sec1Summary }}">{{ $sec1Summary }}</span>
                        <i class="bi bi-chevron-down imap-section-chevron"></i>
                    </span>
                </button>
                <div class="imap-section-body">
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
                    <div class="d-flex gap-1 align-items-end {{ (!empty($areasList) && count($areasList) > 1) ? 'mb-2' : '' }}">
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
                        <div>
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

                    {{-- Backup Progres (Export / Import JSON) --}}
                    @if($activeAccount)
                        <div class="mt-2 pt-2 border-top border-secondary border-opacity-25">
                            <div class="d-flex align-items-center justify-content-between mb-1" style="font-size: 0.69rem;">
                                <span class="text-secondary"><i class="bi bi-cloud-arrow-up-down me-1 text-info"></i>Backup Progres &amp; Catatan</span>
                                <span class="text-secondary" style="font-size: 0.64rem;">JSON</span>
                            </div>
                            <div class="d-flex gap-1">
                                <button type="button" id="btnExportProgress" class="btn btn-outline-info btn-sm flex-fill py-1" style="font-size: 0.72rem;" title="Unduh backup progres &amp; catatan marker dalam format JSON">
                                    <i class="bi bi-download me-1"></i>Export
                                </button>
                                <button type="button" id="btnImportProgress" class="btn btn-outline-warning btn-sm flex-fill py-1" style="font-size: 0.72rem;" title="Impor file backup JSON (gabungkan atau timpa progres)">
                                    <i class="bi bi-upload me-1"></i>Import
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            </section>

            {{-- ── SECTION 2: Progres Eksplorasi, Pencarian, & Filter ───────── --}}
            <section class="imap-section-card" id="sidebarSection2" data-collapsible-section="filters">
                <button type="button" class="imap-section-header" data-toggle-section="filters" aria-expanded="true">
                    <span class="imap-section-title">
                        <i class="bi bi-funnel-fill text-info"></i>
                        <span>2. Progres &amp; Filter</span>
                    </span>
                    <span class="d-flex align-items-center gap-1 min-w-0">
                        <span class="imap-section-summary" id="sec2SummaryBadge">{{ $expPct }}% • 0 aktif</span>
                        <i class="bi bi-chevron-down imap-section-chevron"></i>
                    </span>
                </button>
                <div class="imap-section-body">
                    {{-- Progress Bar Eksplorasi --}}
                    @if($activeRegion)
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

                    {{-- Filter Ketinggian / Lapisan --}}
                    <div class="imap-alt-group" role="group" aria-label="Filter lapisan ketinggian">
                        <button type="button" class="imap-alt-btn active" data-altitude="all" title="Tampilkan semua marker (permukaan &amp; bawah tanah)">
                            <i class="bi bi-layers me-1"></i>Semua
                        </button>
                        <button type="button" class="imap-alt-btn" data-altitude="surface" title="Hanya marker di permukaan">
                            <i class="bi bi-sun me-1"></i>Permukaan
                        </button>
                        <button type="button" class="imap-alt-btn" data-altitude="underground" title="Hanya marker bawah tanah / bawah air / berlapis">
                            <i class="bi bi-arrow-down-circle me-1"></i>Berlapis
                        </button>
                    </div>

                    {{-- Quick Toggles --}}
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2" style="font-size: 0.72rem;">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" id="toggleHideFound">
                            <label class="form-check-label text-light" for="toggleHideFound">Sembunyikan Ditemukan</label>
                        </div>
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" id="toggleAnchors" checked>
                            <label class="form-check-label text-light" for="toggleAnchors">Nama Wilayah</label>
                        </div>
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" id="toggleLayerBadges" checked>
                            <label class="form-check-label text-light" for="toggleLayerBadges">Ikon Area Berlapis</label>
                        </div>
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" id="toggleClustering" checked>
                            <label class="form-check-label text-light" for="toggleClustering">Clustering Marker</label>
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
            </section>

            {{-- ── DAFTAR GRUP KATEGORI + COLLAPSE ALL ──────────────────────── --}}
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
                <div class="imap-groups-toolbar">
                    <span class="text-secondary fw-semibold" style="font-size: 0.73rem;">
                        <i class="bi bi-collection-fill text-warning me-1"></i>Grup Kategori
                        <span class="text-light ms-1" id="visibleGroupCountBadge">({{ count($categoryTree) }})</span>
                    </span>
                    <button type="button" class="imap-collapse-all-btn" id="btnToggleCollapseAllGroups" title="Tutup / buka semua grup kategori sekaligus">
                        <i class="bi bi-arrows-collapse" id="collapseAllGroupsIcon"></i>
                        <span id="collapseAllGroupsLabel">Collapse All</span>
                    </button>
                </div>

                <div id="categoryTreeContainer">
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
                </div>
            @endif
        </div>
    </aside>

    {{-- ── CANVAS PETA LEAFLET ─────────────────────────────────────────── --}}
    <main class="imap-canvas-wrap" id="imapCanvasWrap">
        <div class="imap-top-controls flex-wrap">
            <a href="{{ route('inventory.dashboard') }}" class="imap-dashboard-btn" id="btnBackToDashboard" title="Kembali ke Dashboard">
                <i class="bi bi-arrow-left"></i>
                <span class="d-none d-sm-inline">Dashboard</span>
            </a>
            <button type="button" class="imap-toggle-sidebar-btn" id="btnToggleSidebar" title="Buka / Tutup Panel Filter">
                <i class="bi bi-layout-sidebar-inset me-1"></i>Filter
            </button>
            @if($activeRegion)
                <button type="button" class="imap-layer-btn" id="btnToggleLayerDrawer" title="Penjelajahan Berlapis — Jelajahi peta bawah tanah, gua, dan petunjuk akses masuk">
                    <i class="bi bi-layers-fill"></i>
                    <span>Penjelajahan Berlapis</span>
                    <span class="badge rounded-pill" id="layerZoneCountBadge">0</span>
                </button>
            @endif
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

        {{-- Drawer Daftar Zona Penjelajahan Berlapis --}}
        @if($activeRegion)
            <section class="imap-layer-drawer" id="layerDrawer" aria-label="Daftar Area Penjelajahan Berlapis">
                <div class="imap-layer-drawer-header">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-layers-fill text-info"></i>
                            <div>
                                <div class="fw-bold text-light" style="font-size: 0.84rem; line-height: 1.15;">Penjelajahan Berlapis</div>
                                <div class="text-secondary" style="font-size: 0.67rem;">Peta bawah tanah, gua, &amp; akses masuk</div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-link text-secondary p-0" id="btnCloseLayerDrawer" title="Tutup Panel">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                    <div class="input-group input-group-sm mb-1">
                        <span class="input-group-text bg-dark border-secondary text-secondary"><i class="bi bi-search"></i></span>
                        <input type="text" id="layerZoneSearch" class="form-control imap-select" placeholder="Cari gua, reruntuhan, Meropide, Abdju...">
                    </div>
                    <div class="d-flex align-items-center justify-content-between mt-1" style="font-size: 0.68rem;">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" id="toggleOnlyOverlayZones" checked>
                            <label class="form-check-label text-secondary" for="toggleOnlyOverlayZones">Hanya yang punya peta lapisan</label>
                        </div>
                        <span class="text-info fw-semibold" id="layerDrawerSummary">0 zona</span>
                    </div>
                </div>
                <div class="imap-layer-drawer-list" id="layerZoneList"></div>
            </section>

            {{-- Floating Floor Switcher Dock (Aktif saat masuk Mode Penjelajahan Berlapis) --}}
            <aside class="imap-floor-dock" id="floorSwitcherDock" aria-label="Pemilih Lapisan Peta">
                <div class="imap-floor-dock-head">
                    <div class="d-flex align-items-start justify-content-between gap-2">
                        <div class="text-truncate">
                            <div class="text-uppercase text-info fw-bold" style="font-size: 0.63rem; letter-spacing: 0.06em;">
                                <i class="bi bi-layers-half me-1"></i>Penjelajahan Berlapis
                            </div>
                            <div class="fw-bold text-light text-truncate" id="floorDockTitle" style="font-size: 0.85rem;">-</div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-light border-0 py-0 px-1" id="btnExitLayeredMode" title="Keluar dari Penjelajahan Berlapis">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                </div>

                <div class="imap-floor-list" id="floorDockList"></div>

                <div class="imap-floor-dock-foot">
                    <div class="d-flex align-items-center justify-content-between mb-2" style="font-size: 0.7rem;">
                        <label for="overlayOpacityRange" class="text-secondary mb-0">Opasitas Peta Lapisan</label>
                        <span class="text-warning fw-semibold" id="overlayOpacityLabel">95%</span>
                    </div>
                    <input type="range" class="form-range mb-2" id="overlayOpacityRange" min="35" max="100" step="5" value="95">

                    <div class="form-check form-switch mb-2" style="font-size: 0.71rem;">
                        <input class="form-check-input" type="checkbox" id="toggleFocusFloorMarkers" checked>
                        <label class="form-check-label text-light" for="toggleFocusFloorMarkers">Fokuskan marker lapisan ini</label>
                    </div>

                    <div class="d-flex gap-1">
                        <button type="button" id="btnDockAccessGuide" class="btn btn-info btn-sm fw-semibold flex-grow-1 py-1" style="font-size: 0.74rem;">
                            <i class="bi bi-signpost-2-fill me-1"></i>Petunjuk Akses Masuk
                        </button>
                        <button type="button" id="btnDockRecenter" class="btn btn-outline-warning btn-sm py-1 px-2" style="font-size: 0.74rem;" title="Pusatkan kamera ke peta lapisan">
                            <i class="bi bi-crosshair"></i>
                        </button>
                    </div>
                </div>
            </aside>

            {{-- Floating Panel Petunjuk Akses Masuk (Entrance Guidance) --}}
            <aside class="imap-entrance-panel" id="entranceGuidePanel" aria-label="Petunjuk Akses Masuk">
                <div class="imap-entrance-head">
                    <div class="d-flex align-items-start justify-content-between gap-2">
                        <div class="text-truncate">
                            <div class="text-info fw-bold text-uppercase" style="font-size: 0.64rem; letter-spacing: 0.06em;">
                                <i class="bi bi-signpost-2-fill me-1"></i>Petunjuk Akses Masuk
                            </div>
                            <div class="fw-bold text-light text-truncate" id="entrancePanelTitle" style="font-size: 0.85rem;">-</div>
                            <div class="text-secondary text-truncate" id="entrancePanelSubtitle" style="font-size: 0.69rem;">-</div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-light border-0 py-0 px-1" id="btnCloseEntrancePanel" title="Tutup Petunjuk Akses Masuk">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                </div>
                <div class="imap-entrance-body" id="entrancePanelBody"></div>
            </aside>
        @endif

        {{-- Floating Action Bar untuk Mode Multi Tandai --}}
        @if($activeAccount && $activeRegion)
            <div class="imap-multi-bar" id="multiSelectBar">
                <div class="imap-multi-bar-meta">
                    <div class="d-flex align-items-center gap-2 text-light" style="font-size: 0.8rem;">
                        <i class="bi bi-ui-checks-grid text-info"></i>
                        <span>Terpilih: <strong id="multiSelectedCount" class="text-info">0</strong> titik</span>
                    </div>
                    <span class="imap-multi-bar-hint">Ketuk pin untuk pilih</span>
                </div>
                <div class="imap-multi-bar-actions">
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
        'point_groups'   => $activeRegion->point_groups_json ?? [],
    ] : null;

    $savedPrefPayload = $savedPreference ? [
        'selected_area_id'  => $savedPreference->selected_area_id,
        'active_label_ids'  => $savedPreference->active_label_ids ?? [],
        'tab_mode'          => $savedPreference->tab_mode ?? 'exploration',
        'hide_found'        => (bool) $savedPreference->hide_found,
        'show_anchors'      => (bool) $savedPreference->show_anchors,
        'altitude_filter'   => $savedPreference->altitude_filter ?? 'all',
        'show_layer_badges' => $savedPreference->show_layer_badges !== null ? (bool) $savedPreference->show_layer_badges : true,
        'enable_clustering' => $savedPreference->enable_clustering !== null ? (bool) $savedPreference->enable_clustering : true,
    ] : null;
@endphp
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js" crossorigin=""></script>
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
            accessGuide: @json(route('interactive-map.access-guide')),
            pointDetailBase: @json(url('interactive-map/point')),
            toggleFound: @json(route('interactive-map.toggle-found')),
            saveNote: @json(route('interactive-map.save-note')),
            bulkFound: @json(route('interactive-map.bulk-found')),
            bulkPoints: @json(route('interactive-map.bulk-points')),
            savePreferences: @json(route('interactive-map.save-preferences')),
            exportProgress: @json(route('interactive-map.export-progress')),
            importProgress: @json(route('interactive-map.import-progress')),
            sync: @json(route('interactive-map.sync')),
        }
    };

    const STORAGE_KEY_LABELS = CONFIG.activeRegion
        ? `genshin_imap_labels_${CONFIG.activeAccountId || 0}_${CONFIG.activeRegion.hoyolab_map_id}`
        : 'genshin_imap_labels_2';

    // Lookup cepat zona berlapis (point_groups) & lantai (floors)
    const ALL_POINT_GROUPS = Array.isArray(CONFIG.activeRegion?.point_groups)
        ? CONFIG.activeRegion.point_groups
        : [];
    const pointGroupById = new Map();
    const floorLookup = new Map();
    ALL_POINT_GROUPS.forEach((g) => {
        pointGroupById.set(Number(g.group_id), g);
        (g.floors || []).forEach((fl, idx) => {
            if (fl.floor_id) {
                floorLookup.set(Number(fl.floor_id), { group: g, floor: fl, floorIndex: idx });
            }
        });
    });

    // State
    let map = null;
    let markerLayer = null;
    let anchorLayer = null;
    let overlayLayer = null;
    let layerZoneLayer = null;
    let entranceGuideLayer = null;
    let activeLabels = new Set();
    let labelMeta = {}; // label_id -> { title, icon, total, found, isExploration }
    let loadedMarkers = [];
    let renderedMarkerMap = new Map(); // point_id -> { marker, found, selected, layerState, hasNote }
    let multiSelectMode = false;
    let multiSelectedPoints = new Set();
    let currentTabMode = CONFIG.savedPreference?.tab_mode || 'exploration';
    let hideFound = Boolean(CONFIG.savedPreference?.hide_found ?? false);
    let showAnchors = CONFIG.savedPreference ? Boolean(CONFIG.savedPreference.show_anchors) : true;
    let altitudeFilter = CONFIG.savedPreference?.altitude_filter || 'all';
    let showLayerBadges = CONFIG.savedPreference ? Boolean(CONFIG.savedPreference.show_layer_badges) : true;
    let enableClustering = CONFIG.savedPreference ? Boolean(CONFIG.savedPreference.enable_clustering) : true;
    let isV2TileMode = Boolean(CONFIG.activeRegion?.map_version);
    let saveTimer = null;

    // Standalone Popup State (mencegah bug Leaflet bindPopup click-toggle saat close & buka lagi)
    let activeMarkerPopup = null;
    let activePopupPointId = null;
    let popupRequestSeq = 0;

    // Layered Exploration & Entrance Guidance State
    let activeLayeredGroup = null;
    let activeFloorIndex = -1; // -1 = sedang mengintip Permukaan sambil dock terbuka
    let activeOverlayInstance = null;
    let overlayOpacity = 0.95;
    let focusFloorMarkers = true;
    let activeGuideData = null;
    let selectedEntranceIdx = 0;
    const accessGuideCache = new Map();
    const entranceDetailCache = new Map();

    // ── Helper UI ──────────────────────────────────────────────────────────
    const sidebarEl           = document.getElementById('imapSidebar');
    const statusTextEl        = document.getElementById('mapStatusText');
    const activeCountEl       = document.getElementById('activeFilterCount');
    const savePrefBadgeEl     = document.getElementById('savePrefBadge');
    const searchInputEl       = document.getElementById('categorySearch');
    const toggleHideEl        = document.getElementById('toggleHideFound');
    const toggleAnchorsEl     = document.getElementById('toggleAnchors');
    const toggleLayerBadgesEl = document.getElementById('toggleLayerBadges');
    const toggleClusteringEl  = document.getElementById('toggleClustering');
    const lightboxEl          = document.getElementById('imapLightbox');
    const lightboxImgEl       = document.getElementById('imapLightboxImg');
    const leafletMapEl        = document.getElementById('leaflet-map');
    const btnToggleLayerEl    = document.getElementById('btnToggleLayerDrawer');
    const layerZoneCountEl    = document.getElementById('layerZoneCountBadge');
    const layerDrawerEl       = document.getElementById('layerDrawer');
    const layerZoneSearchEl   = document.getElementById('layerZoneSearch');
    const toggleOnlyOvZonesEl = document.getElementById('toggleOnlyOverlayZones');
    const layerDrawerSummaryEl = document.getElementById('layerDrawerSummary');
    const layerZoneListEl     = document.getElementById('layerZoneList');
    const floorDockEl         = document.getElementById('floorSwitcherDock');
    const floorDockTitleEl    = document.getElementById('floorDockTitle');
    const floorDockListEl     = document.getElementById('floorDockList');
    const overlayOpacityEl    = document.getElementById('overlayOpacityRange');
    const overlayOpacityLblEl = document.getElementById('overlayOpacityLabel');
    const toggleFocusFloorEl  = document.getElementById('toggleFocusFloorMarkers');
    const entrancePanelEl     = document.getElementById('entranceGuidePanel');
    const entranceTitleEl     = document.getElementById('entrancePanelTitle');
    const entranceSubEl       = document.getElementById('entrancePanelSubtitle');
    const entranceBodyEl      = document.getElementById('entrancePanelBody');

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
            if (e.key !== 'Escape') return;
            if (lightboxEl.classList.contains('open')) {
                lightboxEl.classList.remove('open');
            } else if (entrancePanelEl?.classList.contains('open')) {
                closeAccessGuide();
            } else if (layerDrawerEl?.classList.contains('open')) {
                layerDrawerEl.classList.remove('open');
            }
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
        syncSection2SummaryBadge();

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
                    altitude_filter: altitudeFilter,
                    show_layer_badges: showLayerBadges,
                    enable_clustering: enableClustering,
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
            html: 'Mengunduh konfigurasi tile terbaru (termasuk Natlan, Nod-Krai, Snezhnaya), peta berlapis bawah tanah, titik pintu masuk, kategori, dan marker.<br><small class="text-secondary">Untuk Teyvat (90.000+ marker) bisa memakan waktu 15–30 detik.</small>',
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

    function syncSection2SummaryBadge() {
        const badgeEl = document.getElementById('sec2SummaryBadge');
        if (!badgeEl) return;
        const pct = CONFIG.totalExpMarkers > 0
            ? ((CONFIG.totalExpFound / CONFIG.totalExpMarkers) * 100).toFixed(1)
            : '0';
        badgeEl.textContent = `${pct}% • ${activeLabels.size} aktif`;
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
        syncSection2SummaryBadge();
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

    // ── Collapsible Sidebar Sections (Section 1: Akun/Peta/Wilayah, Section 2: Progres/Filter) ──
    function setSidebarSectionCollapsed(secKey, collapsed, persist = true) {
        const card = document.querySelector(`[data-collapsible-section="${secKey}"]`);
        const btn = document.querySelector(`[data-toggle-section="${secKey}"]`);
        if (!card) return;
        card.classList.toggle('is-collapsed', collapsed);
        if (btn) btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        if (persist) {
            try {
                localStorage.setItem(`genshin_imap_sec_${secKey}`, collapsed ? '1' : '0');
            } catch (_) {}
        }
    }

    document.querySelectorAll('[data-toggle-section]').forEach((btn) => {
        const secKey = btn.dataset.toggleSection;
        // Pulihkan state tersimpan dari localStorage (jika ada)
        try {
            const saved = localStorage.getItem(`genshin_imap_sec_${secKey}`);
            if (saved === '1' || saved === '0') {
                // Jika peta belum pernah di-sync, paksa Section 1 terbuka agar user bisa klik Sync
                if (!(secKey === 'setup' && !CONFIG.activeRegion)) {
                    setSidebarSectionCollapsed(secKey, saved === '1', false);
                }
            }
        } catch (_) {}

        btn.addEventListener('click', () => {
            const card = document.querySelector(`[data-collapsible-section="${secKey}"]`);
            if (!card) return;
            const willCollapse = !card.classList.contains('is-collapsed');
            setSidebarSectionCollapsed(secKey, willCollapse, true);
        });
    });

    // ── Accordion Grup Kategori & Tombol Collapse All / Expand All ─────────
    const btnCollapseAllGroupsEl = document.getElementById('btnToggleCollapseAllGroups');
    const collapseAllIconEl      = document.getElementById('collapseAllGroupsIcon');
    const collapseAllLabelEl     = document.getElementById('collapseAllGroupsLabel');
    const visibleGroupCountEl    = document.getElementById('visibleGroupCountBadge');

    function setCategoryGroupCollapsed(groupEl, collapsed) {
        const gid = groupEl?.dataset?.groupId;
        if (!gid) return;
        const body = document.querySelector(`[data-group-body="${gid}"]`);
        const icon = groupEl.querySelector('.group-chevron');
        if (!body) return;
        body.style.display = collapsed ? 'none' : '';
        if (icon) {
            icon.className = collapsed
                ? 'bi bi-chevron-right small text-secondary group-chevron'
                : 'bi bi-chevron-down small text-warning group-chevron';
        }
    }

    function syncCollapseAllGroupsButton() {
        const visibleGroups = Array.from(document.querySelectorAll('.imap-cat-group'))
            .filter((el) => el.style.display !== 'none');

        if (visibleGroupCountEl) {
            visibleGroupCountEl.textContent = `(${visibleGroups.length})`;
        }

        if (!btnCollapseAllGroupsEl) return;

        const hasAnyOpen = visibleGroups.some((el) => {
            const body = document.querySelector(`[data-group-body="${el.dataset.groupId}"]`);
            return body && body.style.display !== 'none';
        });

        if (collapseAllIconEl) {
            collapseAllIconEl.className = hasAnyOpen ? 'bi bi-arrows-collapse' : 'bi bi-arrows-expand';
        }
        if (collapseAllLabelEl) {
            collapseAllLabelEl.textContent = hasAnyOpen ? 'Collapse All' : 'Expand All';
        }
        btnCollapseAllGroupsEl.title = hasAnyOpen
            ? 'Tutup semua grup kategori sekaligus'
            : 'Buka semua grup kategori sekaligus';
    }

    document.querySelectorAll('.imap-cat-group-header').forEach((hdr) => {
        hdr.addEventListener('click', () => {
            const gid = hdr.dataset.toggleGroup;
            const groupEl = hdr.closest('.imap-cat-group');
            const body = document.querySelector(`[data-group-body="${gid}"]`);
            if (!body || !groupEl) return;
            const isHidden = body.style.display === 'none';
            setCategoryGroupCollapsed(groupEl, !isHidden);
            syncCollapseAllGroupsButton();
        });
    });

    btnCollapseAllGroupsEl?.addEventListener('click', () => {
        const visibleGroups = Array.from(document.querySelectorAll('.imap-cat-group'))
            .filter((el) => el.style.display !== 'none');

        const hasAnyOpen = visibleGroups.some((el) => {
            const body = document.querySelector(`[data-group-body="${el.dataset.groupId}"]`);
            return body && body.style.display !== 'none';
        });

        visibleGroups.forEach((el) => setCategoryGroupCollapsed(el, hasAnyOpen));
        syncCollapseAllGroupsButton();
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

            // Saat mengetik pencarian, otomatis buka grup yang cocok agar hasil langsung terlihat
            if (q !== '' && visibleChildren > 0) {
                setCategoryGroupCollapsed(groupEl, false);
            }
        });

        updateGroupSelectStates();
        syncCollapseAllGroupsButton();
    }

    document.querySelectorAll('[data-altitude]').forEach((btn) => {
        btn.addEventListener('click', () => {
            altitudeFilter = btn.dataset.altitude || 'all';
            document.querySelectorAll('[data-altitude]').forEach((b) => {
                b.classList.toggle('active', (b.dataset.altitude || 'all') === altitudeFilter);
            });
            renderVisibleMarkers();
            scheduleSavePreferences(false);
        });
    });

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

    toggleLayerBadgesEl?.addEventListener('change', (e) => {
        showLayerBadges = e.target.checked;
        renderLayerZones();
        scheduleSavePreferences(false);
    });

    toggleClusteringEl?.addEventListener('change', (e) => {
        enableClustering = e.target.checked;
        rebuildMarkerLayer();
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
        closeActiveMarkerPopup();
        if (markerLayer) markerLayer.clearLayers();
        renderedMarkerMap.clear();
        setStatus('Pilih kategori di kiri untuk menampilkan marker');
    });

    function restorePreferencesUI() {
        // Sync tab mode UI
        document.querySelectorAll('.imap-tab-btn').forEach((b) => {
            b.classList.toggle('active', (b.dataset.mode || 'exploration') === currentTabMode);
        });
        document.querySelectorAll('[data-altitude]').forEach((b) => {
            b.classList.toggle('active', (b.dataset.altitude || 'all') === altitudeFilter);
        });
        if (toggleHideEl) toggleHideEl.checked = hideFound;
        if (toggleAnchorsEl) toggleAnchorsEl.checked = showAnchors;
        if (toggleLayerBadgesEl) toggleLayerBadgesEl.checked = showLayerBadges;
        if (toggleClusteringEl) toggleClusteringEl.checked = enableClustering;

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
        syncSection2SummaryBadge();
    }

    // ── Helper Layer Container Marker (Clustering vs LayerGroup biasa) ─────
    function createMarkerContainerLayer() {
        if (enableClustering && typeof L.markerClusterGroup === 'function') {
            return L.markerClusterGroup({
                maxClusterRadius: 48,
                disableClusteringAtZoom: isV2TileMode ? 0 : 5,
                spiderfyOnMaxZoom: true,
                showCoverageOnHover: false,
                zoomToBoundsOnClick: true,
                chunkedLoading: true,
                chunkInterval: 100,
                chunkDelay: 16,
                iconCreateFunction: function (cluster) {
                    const count = cluster.getChildCount();
                    const tier = count >= 100 ? 'imap-cluster-lg' : (count >= 20 ? 'imap-cluster-md' : 'imap-cluster-sm');
                    const sz = count >= 100 ? 46 : (count >= 20 ? 40 : 34);
                    const display = count >= 1000 ? `${(count / 1000).toFixed(1)}k` : String(count);
                    return L.divIcon({
                        className: 'imap-cluster-icon',
                        html: `<div class="imap-cluster-bubble ${tier}" title="${count} marker di area ini (klik untuk zoom)">${display}</div>`,
                        iconSize: L.point(sz, sz),
                    });
                },
            });
        }
        return L.layerGroup();
    }

    function rebuildMarkerLayer() {
        if (!map) return;
        closeActiveMarkerPopup();
        if (markerLayer) {
            markerLayer.clearLayers();
            map.removeLayer(markerLayer);
        }
        renderedMarkerMap.clear();
        markerLayer = createMarkerContainerLayer().addTo(map);
        renderVisibleMarkers();
    }

    function isPointPopupOpen(pointId) {
        return Boolean(activeMarkerPopup && map && map.hasLayer(activeMarkerPopup) && Number(activePopupPointId) === Number(pointId));
    }

    function closeActiveMarkerPopup() {
        const popupToClose = activeMarkerPopup;
        activeMarkerPopup = null;
        activePopupPointId = null;
        if (popupToClose && map && map.hasLayer(popupToClose)) {
            map.closePopup(popupToClose);
        }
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
                zoomControl: false,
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
                zoomControl: false,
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

        // Posisikan tombol zoom (+ / -) di kiri bawah agar tidak bertumpuk dengan tombol Filter & Penjelajahan Berlapis
        L.control.zoom({ position: 'bottomleft' }).addTo(map);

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

        overlayLayer = L.layerGroup().addTo(map);
        anchorLayer = L.layerGroup().addTo(map);
        layerZoneLayer = L.layerGroup().addTo(map);
        markerLayer = createMarkerContainerLayer().addTo(map);
        entranceGuideLayer = L.layerGroup().addTo(map);

        map.on('popupclose', (e) => {
            if (e.popup === activeMarkerPopup) {
                activeMarkerPopup = null;
                activePopupPointId = null;
            }
        });

        map.on('moveend zoomend', () => {
            renderAnchors();
            renderLayerZones();
            if (!enableClustering) {
                renderVisibleMarkers();
            }
        });

        renderAnchors();
        renderLayerZones();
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

    function getLayerBadgeMeta(iconSign, hasGroup = false) {
        const sign = Number(iconSign || 0);
        if (sign === 2) {
            return { label: 'Bawah Air', cls: 'sign-underwater', icon: 'bi-droplet-fill', pillCls: 'bg-info-subtle text-info border-info-subtle' };
        }
        if (sign === 3) {
            return { label: 'Gua Bawah Air', cls: 'sign-submerged', icon: 'bi-water', pillCls: 'bg-primary-subtle text-info border-primary-subtle' };
        }
        if (sign === 1 || hasGroup) {
            return { label: 'Bawah Tanah', cls: 'sign-underground', icon: 'bi-layers-fill', pillCls: 'bg-secondary-subtle text-light border-secondary' };
        }
        return null;
    }

    function computeMarkerLayerState(m) {
        if (!activeLayeredGroup || activeFloorIndex < 0) return 'normal';
        const activeFloor = activeLayeredGroup.floors?.[activeFloorIndex];
        if (!activeFloor) return 'normal';

        const activeGroupId = Number(activeLayeredGroup.group_id);
        const activeFloorId = Number(activeFloor.floor_id);
        const mGroupId = m.group_id ? Number(m.group_id) : 0;
        const mFloorId = m.floor_id ? Number(m.floor_id) : 0;

        if (mGroupId === activeGroupId && (activeFloorId === 0 || mFloorId === activeFloorId)) {
            return 'active';
        }
        return focusFloorMarkers ? 'other' : 'normal';
    }

    function createPinIcon(meta, m, isSelected = false, layerState = 'normal') {
        const isFound = Boolean(m?.found);
        const iconSign = Number(m?.icon_sign || 0);
        const badgeMeta = getLayerBadgeMeta(iconSign, Boolean(m?.group_id));
        const hasNote = Boolean(m?.notes && String(m.notes).trim() !== '');
        const iconHtml = meta?.icon
            ? `<img src="${escapeHtml(meta.icon)}" alt="" loading="lazy">`
            : `<i class="bi bi-geo-alt-fill text-warning"></i>`;

        const layerTagHtml = badgeMeta
            ? `<span class="imap-pin-layer-tag ${badgeMeta.cls}" title="${badgeMeta.label}"><i class="bi ${badgeMeta.icon}"></i></span>`
            : '';

        const noteTagHtml = hasNote
            ? `<span class="imap-pin-note-tag" title="Catatan: ${escapeHtml(String(m.notes).slice(0, 120))}"><i class="bi bi-sticky-fill"></i></span>`
            : '';

        const stateCls = layerState === 'active'
            ? 'is-active-floor'
            : (layerState === 'other' ? 'is-other-floor' : '');

        return L.divIcon({
            className: '',
            html: `<div class="imap-pin ${isFound ? 'is-found' : ''} ${isSelected ? 'is-multi-selected' : ''} ${stateCls}">${iconHtml}${layerTagHtml}${noteTagHtml}</div>`,
            iconSize: [30, 30],
            iconAnchor: [15, 15],
            popupAnchor: [0, -16],
        });
    }

    // ── Mode Multi Tandai (Floating Toolbar & Batch Update) ────────────────
    const canvasWrapEl       = document.getElementById('imapCanvasWrap');
    const btnToggleMultiEl   = document.getElementById('btnToggleMultiSelect');
    const multiBarEl         = document.getElementById('multiSelectBar');
    const multiCountEl       = document.getElementById('multiSelectedCount');
    const btnMultiDoneEl     = document.getElementById('btnMultiMarkDone');
    const btnMultiUndoneEl   = document.getElementById('btnMultiMarkUndone');
    const btnMultiCancelEl   = document.getElementById('btnMultiCancel');

    if (multiBarEl && typeof L !== 'undefined' && L.DomEvent) {
        L.DomEvent.disableClickPropagation(multiBarEl);
        L.DomEvent.disableScrollPropagation(multiBarEl);
    }

    function updateMultiSelectUI() {
        const count = multiSelectedPoints.size;
        if (multiCountEl) multiCountEl.textContent = String(count);
        if (btnMultiDoneEl) btnMultiDoneEl.disabled = count === 0;
        if (btnMultiUndoneEl) btnMultiUndoneEl.disabled = count === 0;
        if (btnToggleMultiEl) btnToggleMultiEl.classList.toggle('active', multiSelectMode);
        if (multiBarEl) multiBarEl.classList.toggle('open', multiSelectMode);
        if (canvasWrapEl) canvasWrapEl.classList.toggle('multi-select-active', multiSelectMode);
    }

    function setMultiSelectMode(enabled) {
        multiSelectMode = Boolean(enabled);
        if (!multiSelectMode) {
            multiSelectedPoints.clear();
        } else {
            if (map) closeActiveMarkerPopup();
            if (window.innerWidth <= 991.98 && sidebarEl && !sidebarEl.classList.contains('collapsed')) {
                sidebarEl.classList.add('collapsed');
            }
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

    // Incremental / Diff-Based Marker Renderer (mendukung MarkerClusterGroup & non-clustering)
    function renderVisibleMarkers() {
        if (!map || !markerLayer) return;

        if (loadedMarkers.length === 0) {
            markerLayer.clearLayers();
            renderedMarkerMap.clear();
            if (activeLabels.size > 0) setStatus('Tidak ada marker di wilayah ini untuk kategori terpilih');
            return;
        }

        const isClusterLayer = typeof markerLayer.addLayers === 'function';
        const bounds = map.getBounds().pad(0.25);
        const useCulling = !isClusterLayer && loadedMarkers.length > 350;
        const desiredIds = new Set();
        const toAddBatch = [];
        const toRemoveBatch = [];
        let visibleCount = 0;
        let foundCount = 0;
        let matchingAltitudeCount = 0;

        for (let i = 0; i < loadedMarkers.length; i++) {
            const m = loadedMarkers[i];
            if (m.found) foundCount++;

            const existing = renderedMarkerMap.get(m.point_id);
            const hasOpenPopup = isPointPopupOpen(m.point_id);

            // Filter ketinggian / lapisan (Semua / Permukaan / Berlapis)
            const isUndergroundLike = Number(m.icon_sign || 0) > 0 || Boolean(m.group_id);
            if (altitudeFilter === 'surface' && isUndergroundLike && !hasOpenPopup) continue;
            if (altitudeFilter === 'underground' && !isUndergroundLike && !hasOpenPopup) continue;
            matchingAltitudeCount++;

            if (hideFound && m.found && !hasOpenPopup) continue;

            const latlng = L.latLng(-m.y, m.x);
            if (useCulling && !bounds.contains(latlng) && !hasOpenPopup) continue;

            desiredIds.add(m.point_id);
            visibleCount++;

            const isSelected = multiSelectMode && multiSelectedPoints.has(m.point_id);
            const layerState = computeMarkerLayerState(m);
            const hasNote = Boolean(m.notes && String(m.notes).trim() !== '');
            const zOffset = layerState === 'active' ? 400 : (layerState === 'other' ? -100 : 0);
            const meta = labelMeta[m.label_id] || { title: 'Marker', icon: '' };

            if (existing) {
                if (existing.found !== m.found || existing.selected !== isSelected || existing.layerState !== layerState || existing.hasNote !== hasNote) {
                    existing.marker.setIcon(createPinIcon(meta, m, isSelected, layerState));
                    existing.marker.setZIndexOffset(zOffset);
                    existing.found = m.found;
                    existing.selected = isSelected;
                    existing.layerState = layerState;
                    existing.hasNote = hasNote;
                }
            } else {
                const leafletMarker = L.marker(latlng, {
                    icon: createPinIcon(meta, m, isSelected, layerState),
                    zIndexOffset: zOffset,
                });

                leafletMarker.on('click', (ev) => {
                    if (ev?.originalEvent) {
                        L.DomEvent.stopPropagation(ev.originalEvent);
                    }
                    if (multiSelectMode) {
                        if (multiSelectedPoints.has(m.point_id)) {
                            multiSelectedPoints.delete(m.point_id);
                        } else {
                            multiSelectedPoints.add(m.point_id);
                        }
                        const nowSel = multiSelectedPoints.has(m.point_id);
                        const curLayerState = computeMarkerLayerState(m);
                        leafletMarker.setIcon(createPinIcon(meta, m, nowSel, curLayerState));
                        const entry = renderedMarkerMap.get(m.point_id);
                        if (entry) {
                            entry.selected = nowSel;
                            entry.layerState = curLayerState;
                        }
                        updateMultiSelectUI();
                        return;
                    }
                    openMarkerPopup(leafletMarker, m, meta);
                });

                if (isClusterLayer) {
                    toAddBatch.push(leafletMarker);
                } else {
                    leafletMarker.addTo(markerLayer);
                }

                renderedMarkerMap.set(m.point_id, {
                    marker: leafletMarker,
                    found: m.found,
                    selected: isSelected,
                    layerState: layerState,
                    hasNote: hasNote,
                });
            }
        }

        // Hapus hanya marker yang keluar dari viewport / kategori yang dimatikan (kecuali yang popup-nya terbuka)
        for (const [pid, entry] of renderedMarkerMap.entries()) {
            if (!desiredIds.has(pid) && !isPointPopupOpen(pid)) {
                if (isClusterLayer) {
                    toRemoveBatch.push(entry.marker);
                } else {
                    markerLayer.removeLayer(entry.marker);
                }
                renderedMarkerMap.delete(pid);
            }
        }

        if (isClusterLayer) {
            if (toRemoveBatch.length > 0 && typeof markerLayer.removeLayers === 'function') {
                markerLayer.removeLayers(toRemoveBatch);
            }
            if (toAddBatch.length > 0) {
                markerLayer.addLayers(toAddBatch);
            }
        }

        const remaining = loadedMarkers.length - foundCount;
        const areaPrefix = CONFIG.activeArea ? `[${CONFIG.activeArea.name}] ` : '';
        const layerPrefix = (activeLayeredGroup && activeFloorIndex >= 0)
            ? `[Lapisan: ${activeLayeredGroup.floors?.[activeFloorIndex]?.short_name || 'B1'}] `
            : (altitudeFilter === 'underground' ? '[Berlapis] ' : (altitudeFilter === 'surface' ? '[Permukaan] ' : ''));
        const totalDisplay = altitudeFilter === 'all' ? loadedMarkers.length : matchingAltitudeCount;
        const clusterTag = isClusterLayer ? ' • Cluster' : '';
        setStatus(`${areaPrefix}${layerPrefix}Tampil ${visibleCount.toLocaleString('id-ID')} • Total ${totalDisplay.toLocaleString('id-ID')} (${remaining.toLocaleString('id-ID')} tersisa)${clusterTag}`);
    }

    // ── Popup Detail Marker (Gambar Panduan + Lapisan + Akses Masuk + Catatan Pribadi) ──
    function resolveMarkerLayerInfo(m, detail = null) {
        const groupId = Number(detail?.group_id || m.group_id || 0) || null;
        const floorId = Number(detail?.floor_id || m.floor_id || 0) || null;
        const iconSign = Number(detail?.icon_sign ?? m.icon_sign ?? 0);

        let groupTitle = detail?.group_title || null;
        let floorName = detail?.floor_name || null;
        let hasOverlay = Boolean(detail?.has_overlay);
        let entranceCount = Number(detail?.entrance_count || 0);

        if (floorId && floorLookup.has(floorId)) {
            const hit = floorLookup.get(floorId);
            groupTitle = groupTitle || hit.group.title;
            floorName = floorName || hit.floor.name;
            hasOverlay = hasOverlay || Boolean(hit.group.has_overlay);
            entranceCount = entranceCount || Number(hit.group.total_entrances || 0);
        } else if (groupId && pointGroupById.has(groupId)) {
            const grp = pointGroupById.get(groupId);
            groupTitle = groupTitle || grp.title;
            hasOverlay = hasOverlay || Boolean(grp.has_overlay);
            entranceCount = entranceCount || Number(grp.total_entrances || 0);
        }

        return { groupId, floorId, iconSign, groupTitle, floorName, hasOverlay, entranceCount };
    }

    function buildPopupShell(m, meta, detail = null, isLoading = true, draftNote = undefined) {
        const foundBadge = m.found
            ? `<span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:0.68rem;">Sudah Diambil</span>`
            : `<span class="badge bg-warning-subtle text-warning border border-warning-subtle" style="font-size:0.68rem;">Belum Diambil</span>`;

        const layerInfo = resolveMarkerLayerInfo(m, detail);
        const badgeMeta = getLayerBadgeMeta(layerInfo.iconSign, Boolean(layerInfo.groupId));
        const isLayeredMarker = Boolean(badgeMeta || layerInfo.groupId);

        let layerBannerHtml = '';
        if (isLayeredMarker) {
            const locText = layerInfo.floorName || layerInfo.groupTitle || (badgeMeta ? badgeMeta.label : 'Area Berlapis');
            const badgeTag = badgeMeta
                ? `<span class="badge ${badgeMeta.pillCls} border me-1" style="font-size:0.64rem;"><i class="bi ${badgeMeta.icon} me-1"></i>${badgeMeta.label}</span>`
                : '';

            const openLayerBtn = (layerInfo.groupId && pointGroupById.has(layerInfo.groupId))
                ? `<button type="button"
                           class="btn btn-outline-light btn-sm flex-fill py-1 fw-semibold"
                           style="font-size:0.7rem; border-color:rgba(167,139,250,0.65); color:#ddd6fe;"
                           data-open-layer-btn="${m.point_id}">
                       <i class="bi bi-layers-fill me-1"></i>Peta Berlapis
                   </button>`
                : '';

            const entSuffix = layerInfo.entranceCount > 0 ? ` (${layerInfo.entranceCount})` : '';
            const openGuideBtn = `<button type="button"
                                          class="btn btn-info btn-sm flex-fill py-1 fw-semibold text-dark"
                                          style="font-size:0.7rem;"
                                          data-open-guide-btn="${m.point_id}">
                                      <i class="bi bi-signpost-2-fill me-1"></i>Petunjuk Masuk${entSuffix}
                                  </button>`;

            layerBannerHtml = `
                <div class="p-2 rounded-3 mb-2" style="background:rgba(109,40,217,0.16); border:1px solid rgba(167,139,250,0.35);">
                    <div class="d-flex align-items-center flex-wrap gap-1 mb-1" style="font-size:0.71rem;">
                        ${badgeTag}
                        <span class="text-light fw-semibold text-truncate" title="${escapeHtml(locText)}">${escapeHtml(locText)}</span>
                    </div>
                    <div class="d-flex gap-1 mt-1">
                        ${openLayerBtn}
                        ${openGuideBtn}
                    </div>
                </div>
            `;
        }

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

            const isTranslated = Boolean(detail?.is_translated && detail?.original_content);
            const showingOriginal = Boolean(isTranslated && detail?._showOriginal);
            const activeContentText = showingOriginal ? detail.original_content : detail?.content;

            const contentBlock = activeContentText
                ? `<div class="small text-light mb-2" style="line-height:1.45; white-space:pre-line;">${escapeHtml(activeContentText)}</div>`
                : `<div class="small text-secondary fst-italic mb-2">Belum ada deskripsi tambahan.</div>`;

            const providerLabel = detail?.translation_provider === 'gemini'
                ? 'Gemini'
                : (detail?.translation_provider === 'google_translate' ? 'Google' : 'Auto');

            const trBadgeHtml = isTranslated
                ? (showingOriginal
                    ? `<span class="imap-tr-badge is-original"><i class="bi bi-globe2"></i>Teks Asli</span>`
                    : `<span class="imap-tr-badge"><i class="bi bi-translate"></i>Terjemahan • ${providerLabel}</span>`)
                : `<span></span>`;

            const toggleOriginalBtnHtml = isTranslated
                ? `<button type="button" class="imap-popup-mini-btn" data-toggle-original-btn="${m.point_id}" title="${showingOriginal ? 'Kembali ke terjemahan Bahasa Indonesia' : 'Lihat deskripsi asli sebelum diterjemahkan'}">
                       <i class="bi bi-translate"></i>${showingOriginal ? 'Lihat ID' : 'Lihat Asli'}
                   </button>`
                : '';

            const refreshDetailBtnHtml = `<button type="button" class="imap-popup-mini-btn" data-refresh-detail-btn="${m.point_id}" title="Muat ulang foto & deskripsi terbaru dari HoYoLAB">
                    <i class="bi bi-arrow-clockwise"></i>Refresh
                </button>`;

            const detailToolbarBlock = `
                <div class="imap-popup-meta-bar">
                    ${trBadgeHtml}
                    <div class="d-flex align-items-center gap-1 ms-auto">
                        ${toggleOriginalBtnHtml}
                        ${refreshDetailBtnHtml}
                    </div>
                </div>
            `;

            const videoBlock = detail?.video
                ? `<a href="${escapeHtml(detail.video)}" target="_blank" rel="noopener" class="btn btn-outline-info btn-sm w-100 mb-2 py-1" style="font-size:0.75rem;">
                       <i class="bi bi-play-circle me-1"></i>Lihat Video Panduan
                   </a>`
                : '';

            bodyHtml = imgBlock + contentBlock + detailToolbarBlock + videoBlock;
        }

        const currentNoteText = draftNote !== undefined
            ? String(draftNote)
            : String(m.notes || detail?.notes || '');
        const hasSavedNote = Boolean(m.notes && String(m.notes).trim() !== '');

        const noteBlock = CONFIG.activeAccountId
            ? `<div class="imap-note-box">
                   <div class="d-flex align-items-center justify-content-between mb-1" style="font-size:0.7rem;">
                       <span class="text-warning fw-semibold"><i class="bi bi-sticky-fill me-1"></i>Catatan Pribadi</span>
                       <span class="text-success" id="noteStatus-${m.point_id}" style="font-size:0.66rem;"></span>
                   </div>
                   <textarea id="noteInput-${m.point_id}"
                             class="imap-note-input"
                             rows="2"
                             maxlength="500"
                             placeholder="Tulis catatan (mis. butuh quest, bawa Pyro, dll.)...">${escapeHtml(currentNoteText)}</textarea>
                   <div class="d-flex align-items-center justify-content-end gap-1 mt-1">
                       ${hasSavedNote ? `<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size:0.68rem;" data-clear-note-btn="${m.point_id}">Hapus</button>` : ''}
                       <button type="button" class="btn btn-warning btn-sm fw-semibold py-0 px-2" style="font-size:0.68rem;" data-save-note-btn="${m.point_id}">
                           <i class="bi bi-floppy me-1"></i>Simpan Catatan
                       </button>
                   </div>
               </div>`
            : '';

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
            <div class="imap-popup-box" data-popup-point="${m.point_id}">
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
                ${layerBannerHtml}
                ${bodyHtml}
                ${noteBlock}
                <div class="mt-2 pt-2 border-top border-secondary border-opacity-25">
                    ${actionBtn}
                </div>
            </div>
        `;
    }

    const pointDetailCache = new Map();

    async function openMarkerPopup(leafletMarker, m, meta, opts = {}) {
        if (!map) return;

        const forceRefresh = Boolean(opts.forceRefresh);
        const preservedDraft = opts.draftNote;
        const reqSeq = ++popupRequestSeq;
        closeActiveMarkerPopup();

        const popup = L.popup({
            maxWidth: 330,
            closeOnClick: false,
            autoClose: true,
            offset: [0, -16],
        });

        activeMarkerPopup = popup;
        activePopupPointId = m.point_id;

        if (!forceRefresh && pointDetailCache.has(m.id)) {
            const cachedDetail = pointDetailCache.get(m.id);
            popup
                .setLatLng(leafletMarker.getLatLng())
                .setContent(buildPopupShell(m, meta, cachedDetail, false, preservedDraft))
                .openOn(map);
            attachPopupToggleHandler(leafletMarker, m, meta, cachedDetail);
            return;
        }

        popup
            .setLatLng(leafletMarker.getLatLng())
            .setContent(buildPopupShell(m, meta, null, true, preservedDraft))
            .openOn(map);

        attachPopupToggleHandler(leafletMarker, m, meta, null);

        try {
            const url = new URL(`${CONFIG.routes.pointDetailBase}/${m.id}/detail`, window.location.origin);
            url.searchParams.set('lang', 'id-id');
            if (forceRefresh) {
                url.searchParams.set('refresh', '1');
            }
            if (CONFIG.activeAccountId) {
                url.searchParams.set('account_id', CONFIG.activeAccountId);
            }

            const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
            const detail = res.ok ? await res.json() : null;

            // Abaikan respons jika user sudah menutup popup atau membuka marker lain
            if (reqSeq !== popupRequestSeq || !isPointPopupOpen(m.point_id)) {
                return;
            }

            // Pertahankan draft catatan jika user sudah mulai mengetik saat detail masih dimuat
            const existingInput = document.getElementById(`noteInput-${m.point_id}`);
            const currentDraft = existingInput && document.activeElement === existingInput
                ? existingInput.value
                : preservedDraft;

            if (detail) {
                detail._showOriginal = false;
                if (typeof detail.is_found === 'boolean') m.found = detail.is_found;
                if (detail.notes !== undefined) m.notes = detail.notes;
                if (detail.group_id && !m.group_id) m.group_id = detail.group_id;
                if (detail.floor_id && !m.floor_id) m.floor_id = detail.floor_id;
                if (typeof detail.icon_sign === 'number') m.icon_sign = detail.icon_sign;
                pointDetailCache.set(m.id, detail);
            }

            activeMarkerPopup.setContent(buildPopupShell(m, meta, detail, false, currentDraft));
            attachPopupToggleHandler(leafletMarker, m, meta, detail);
        } catch (_) {
            if (reqSeq !== popupRequestSeq || !isPointPopupOpen(m.point_id)) {
                return;
            }
            activeMarkerPopup.setContent(buildPopupShell(m, meta, null, false, preservedDraft));
            attachPopupToggleHandler(leafletMarker, m, meta, null);
        }
    }

    function attachPopupToggleHandler(leafletMarker, m, meta, detail) {
        setTimeout(() => {
            const boxEl = document.querySelector(`.imap-popup-box[data-popup-point="${m.point_id}"]`);
            if (boxEl && typeof L !== 'undefined' && L.DomEvent) {
                L.DomEvent.disableClickPropagation(boxEl);
                L.DomEvent.disableScrollPropagation(boxEl);
            }

            const layerInfo = resolveMarkerLayerInfo(m, detail);

            const openLayerBtn = document.querySelector(`[data-open-layer-btn="${m.point_id}"]`);
            if (openLayerBtn && layerInfo.groupId) {
                openLayerBtn.onclick = () => {
                    enterLayeredGroup(layerInfo.groupId, layerInfo.floorId, { fitBounds: false });
                };
            }

            const openGuideBtn = document.querySelector(`[data-open-guide-btn="${m.point_id}"]`);
            if (openGuideBtn) {
                openGuideBtn.onclick = () => {
                    if (layerInfo.groupId && pointGroupById.has(layerInfo.groupId) && (!activeLayeredGroup || Number(activeLayeredGroup.group_id) !== layerInfo.groupId)) {
                        enterLayeredGroup(layerInfo.groupId, layerInfo.floorId, { fitBounds: false });
                    }
                    openAccessGuide({
                        groupId: layerInfo.groupId,
                        floorId: layerInfo.floorId,
                        markerId: m.id,
                        targetTitle: meta?.title || `Marker #${m.point_id}`,
                        targetX: m.x,
                        targetY: m.y,
                    });
                };
            }

            // Toggle Lihat Asli / Lihat Terjemahan ID
            const toggleOriginalBtn = document.querySelector(`[data-toggle-original-btn="${m.point_id}"]`);
            if (toggleOriginalBtn && detail && detail.is_translated && detail.original_content) {
                toggleOriginalBtn.onclick = () => {
                    const draftEl = document.getElementById(`noteInput-${m.point_id}`);
                    const draftVal = draftEl ? draftEl.value : undefined;
                    detail._showOriginal = !detail._showOriginal;
                    if (isPointPopupOpen(m.point_id)) {
                        activeMarkerPopup.setContent(buildPopupShell(m, meta, detail, false, draftVal));
                        attachPopupToggleHandler(leafletMarker, m, meta, detail);
                    }
                };
            }

            // Refresh foto & deskripsi terbaru dari HoYoLAB (+ terjemahkan ulang jika Inggris)
            const refreshDetailBtn = document.querySelector(`[data-refresh-detail-btn="${m.point_id}"]`);
            if (refreshDetailBtn) {
                refreshDetailBtn.onclick = () => {
                    const draftEl = document.getElementById(`noteInput-${m.point_id}`);
                    const draftVal = draftEl ? draftEl.value : undefined;
                    pointDetailCache.delete(m.id);
                    openMarkerPopup(leafletMarker, m, meta, { forceRefresh: true, draftNote: draftVal });
                };
            }

            // Simpan / Hapus Catatan Pribadi
            const saveNoteBtn = document.querySelector(`[data-save-note-btn="${m.point_id}"]`);
            const clearNoteBtn = document.querySelector(`[data-clear-note-btn="${m.point_id}"]`);
            const noteInput = document.getElementById(`noteInput-${m.point_id}`);
            const noteStatusEl = document.getElementById(`noteStatus-${m.point_id}`);

            const persistMarkerNote = async (noteText) => {
                if (!CONFIG.activeAccountId || !CONFIG.activeRegion) return;
                if (saveNoteBtn) saveNoteBtn.disabled = true;
                if (clearNoteBtn) clearNoteBtn.disabled = true;
                if (noteStatusEl) noteStatusEl.textContent = 'Menyimpan...';

                try {
                    const res = await fetch(CONFIG.routes.saveNote, {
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
                            notes: noteText,
                        }),
                    });
                    const data = await res.json();
                    if (!res.ok || !data.ok) throw new Error(data.message || 'Gagal menyimpan catatan');

                    m.notes = data.notes || null;
                    if (detail) detail.notes = m.notes;

                    const curLayerState = computeMarkerLayerState(m);
                    leafletMarker.setIcon(createPinIcon(meta, m, false, curLayerState));
                    const entry = renderedMarkerMap.get(m.point_id);
                    if (entry) {
                        entry.hasNote = Boolean(m.notes);
                        entry.layerState = curLayerState;
                    }

                    if (isPointPopupOpen(m.point_id)) {
                        activeMarkerPopup.setContent(buildPopupShell(m, meta, detail, false));
                        attachPopupToggleHandler(leafletMarker, m, meta, detail);
                        setTimeout(() => {
                            const st = document.getElementById(`noteStatus-${m.point_id}`);
                            if (st) st.textContent = m.notes ? 'Tersimpan ✓' : 'Catatan dihapus';
                        }, 45);
                    }
                } catch (err) {
                    if (saveNoteBtn) saveNoteBtn.disabled = false;
                    if (clearNoteBtn) clearNoteBtn.disabled = false;
                    if (noteStatusEl) noteStatusEl.textContent = '';
                    Swal.fire({
                        title: 'Gagal Menyimpan Catatan',
                        text: err.message,
                        icon: 'error',
                        background: '#13192b',
                        color: '#f1f5f9',
                    });
                }
            };

            if (saveNoteBtn && noteInput) {
                saveNoteBtn.onclick = () => persistMarkerNote(noteInput.value);
            }
            if (clearNoteBtn) {
                clearNoteBtn.onclick = () => persistMarkerNote('');
            }

            const btn = document.querySelector(`[data-toggle-found-btn="${m.point_id}"]`);
            if (!btn) return;
            btn.onclick = async () => {
                if (!CONFIG.activeAccountId || !CONFIG.activeRegion) return;
                btn.disabled = true;

                try {
                    const currentDraftNote = noteInput ? noteInput.value : undefined;
                    const payloadBody = {
                        game_account_id: CONFIG.activeAccountId,
                        map_region_id: CONFIG.activeRegion.id,
                        hoyolab_point_id: m.point_id,
                        area_id: CONFIG.selectedAreaId || null,
                        is_found: !m.found,
                    };
                    if (currentDraftNote !== undefined) {
                        payloadBody.notes = currentDraftNote;
                    }

                    const res = await fetch(CONFIG.routes.toggleFound, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': CONFIG.csrfToken,
                        },
                        body: JSON.stringify(payloadBody),
                    });
                    const data = await res.json();
                    if (!res.ok || !data.ok) throw new Error(data.message || 'Gagal menyimpan status');

                    const wasFound = m.found;
                    m.found = Boolean(data.is_found);
                    if (data.notes !== undefined) {
                        m.notes = data.notes;
                        if (detail) detail.notes = data.notes;
                    }

                    const curLayerState = computeMarkerLayerState(m);
                    leafletMarker.setIcon(createPinIcon(meta, m, false, curLayerState));
                    const entry = renderedMarkerMap.get(m.point_id);
                    if (entry) {
                        entry.found = m.found;
                        entry.hasNote = Boolean(m.notes);
                        entry.layerState = curLayerState;
                    }
                    updateSidebarCounter(m.label_id, data.label_found_count, wasFound, m.found);

                    if (hideFound && m.found) {
                        closeActiveMarkerPopup();
                        renderVisibleMarkers();
                    } else if (isPointPopupOpen(m.point_id)) {
                        activeMarkerPopup.setContent(buildPopupShell(m, meta, detail, false));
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

    // ── Export & Import Backup Progres (JSON) ──────────────────────────────
    document.getElementById('btnExportProgress')?.addEventListener('click', async () => {
        if (!CONFIG.activeAccountId) return;

        let scope = 'all';
        if (CONFIG.activeRegion) {
            const choice = await Swal.fire({
                title: 'Export Backup Progres',
                html: `<div class="text-start small text-secondary">
                           Pilih cakupan data progres &amp; catatan marker yang ingin diunduh sebagai file <code>.json</code>:
                       </div>`,
                icon: 'question',
                showDenyButton: true,
                showCancelButton: true,
                confirmButtonText: 'Semua Peta (Disarankan)',
                denyButtonText: `Hanya ${escapeHtml(CONFIG.activeRegion.name)}`,
                cancelButtonText: 'Batal',
                background: '#13192b',
                color: '#f1f5f9',
                confirmButtonColor: '#0284c7',
                denyButtonColor: '#e5a029',
            });
            if (choice.isDismissed) return;
            scope = choice.isDenied ? 'current' : 'all';
        }

        const url = new URL(CONFIG.routes.exportProgress, window.location.origin);
        url.searchParams.set('game_account_id', CONFIG.activeAccountId);
        url.searchParams.set('scope', scope);
        if (scope === 'current' && CONFIG.activeRegion) {
            url.searchParams.set('map_region_id', CONFIG.activeRegion.id);
        }

        window.location.href = url.toString();

        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: 'Mengunduh file backup JSON...',
            showConfirmButton: false,
            timer: 2200,
            background: '#13192b',
            color: '#f1f5f9',
        });
    });

    document.getElementById('btnImportProgress')?.addEventListener('click', async () => {
        if (!CONFIG.activeAccountId) return;

        let parsedBackup = null;

        const result = await Swal.fire({
            title: 'Import Backup Progres',
            html: `
                <div class="text-start" style="font-size:0.8rem;">
                    <label class="form-label text-secondary mb-1">Pilih File Backup (.json)</label>
                    <input type="file" id="swalImportFile" accept=".json,application/json" class="form-control form-control-sm imap-select mb-2">
                    <div id="swalImportPreview" class="p-2 rounded mb-2 text-secondary" style="background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.1); font-size:0.74rem; display:none;"></div>
                    <label class="form-label text-secondary mb-1">Mode Impor</label>
                    <div class="d-flex flex-column gap-1">
                        <label class="d-flex align-items-start gap-2 p-2 rounded" style="background:rgba(56,189,248,0.08); border:1px solid rgba(56,189,248,0.25); cursor:pointer;">
                            <input type="radio" name="swalImportMode" value="merge" checked class="mt-1">
                            <span>
                                <strong class="text-info d-block">Gabungkan (Merge) — Aman</strong>
                                <span class="text-secondary" style="font-size:0.7rem;">Menambahkan titik &amp; catatan dari file tanpa menghapus progres yang sudah ada.</span>
                            </span>
                        </label>
                        <label class="d-flex align-items-start gap-2 p-2 rounded" style="background:rgba(239,68,68,0.08); border:1px solid rgba(239,68,68,0.25); cursor:pointer;">
                            <input type="radio" name="swalImportMode" value="replace" class="mt-1">
                            <span>
                                <strong class="text-danger d-block">Timpa (Replace)</strong>
                                <span class="text-secondary" style="font-size:0.7rem;">Menghapus progres lama pada peta yang ada di file, lalu menggantinya dengan isi backup.</span>
                            </span>
                        </label>
                    </div>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Impor Sekarang',
            cancelButtonText: 'Batal',
            background: '#13192b',
            color: '#f1f5f9',
            confirmButtonColor: '#e5a029',
            didOpen: () => {
                const fileEl = document.getElementById('swalImportFile');
                const prevEl = document.getElementById('swalImportPreview');
                fileEl?.addEventListener('change', async () => {
                    parsedBackup = null;
                    const f = fileEl.files?.[0];
                    if (!f || !prevEl) return;
                    try {
                        const txt = await f.text();
                        const obj = JSON.parse(txt);
                        parsedBackup = obj;

                        let totalRecs = 0;
                        let mapsLabel = [];
                        if (Array.isArray(obj?.maps)) {
                            obj.maps.forEach((mp) => {
                                const cnt = Array.isArray(mp.markers) ? mp.markers.length : 0;
                                totalRecs += cnt;
                                mapsLabel.push(`${mp.name || ('Map #' + mp.hoyolab_map_id)} (${cnt})`);
                            });
                        } else if (Array.isArray(obj?.point_ids)) {
                            totalRecs = obj.point_ids.length;
                            mapsLabel.push(`Daftar titik (${totalRecs})`);
                        } else if (Array.isArray(obj)) {
                            totalRecs = obj.length;
                            mapsLabel.push(`Daftar titik (${totalRecs})`);
                        }

                        prevEl.style.display = 'block';
                        if (totalRecs === 0) {
                            prevEl.innerHTML = `<span class="text-warning"><i class="bi bi-exclamation-triangle me-1"></i>File JSON tidak berisi data marker.</span>`;
                        } else {
                            const accTxt = obj?.account?.uid ? `<div>Akun asal: <strong class="text-light">${escapeHtml(obj.account.nickname || '')} (${escapeHtml(obj.account.uid)})</strong></div>` : '';
                            prevEl.innerHTML = `
                                <div class="text-success fw-semibold mb-1"><i class="bi bi-check-circle-fill me-1"></i>File Valid — ${totalRecs.toLocaleString('id-ID')} titik siap diimpor</div>
                                ${accTxt}
                                <div>Peta: <span class="text-light">${escapeHtml(mapsLabel.join(', '))}</span></div>
                            `;
                        }
                    } catch (_) {
                        prevEl.style.display = 'block';
                        prevEl.innerHTML = `<span class="text-danger"><i class="bi bi-x-circle me-1"></i>File bukan format JSON yang valid.</span>`;
                    }
                });
            },
            preConfirm: () => {
                if (!parsedBackup) {
                    Swal.showValidationMessage('Silakan pilih file backup .json yang valid terlebih dahulu.');
                    return false;
                }
                const mode = document.querySelector('input[name="swalImportMode"]:checked')?.value || 'merge';
                return { mode, backup: parsedBackup };
            },
        });

        if (!result.isConfirmed || !result.value) return;

        Swal.fire({
            title: 'Mengimpor Backup Progres...',
            allowOutsideClick: false,
            allowEscapeKey: false,
            background: '#13192b',
            color: '#f1f5f9',
            didOpen: () => Swal.showLoading(),
        });

        try {
            const res = await fetch(CONFIG.routes.importProgress, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CONFIG.csrfToken,
                },
                body: JSON.stringify({
                    game_account_id: CONFIG.activeAccountId,
                    mode: result.value.mode,
                    fallback_map_id: CONFIG.activeRegion?.hoyolab_map_id || 2,
                    backup: result.value.backup,
                }),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) throw new Error(data.message || 'Gagal mengimpor backup progres.');

            await Swal.fire({
                title: 'Import Berhasil!',
                text: data.message,
                icon: 'success',
                background: '#13192b',
                color: '#f1f5f9',
                confirmButtonColor: '#e5a029',
            });

            window.location.reload();
        } catch (err) {
            Swal.fire({
                title: 'Import Gagal',
                text: err.message || 'Terjadi kesalahan saat mengimpor backup.',
                icon: 'error',
                background: '#13192b',
                color: '#f1f5f9',
            });
        }
    });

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

    // ════════════════════════════════════════════════════════════════════════
    // ── PENJELAJAHAN BERLAPIS (MULTI-LAYERED EXPLORATION) ──────────────────
    // ════════════════════════════════════════════════════════════════════════
    function getScopedPointGroups() {
        if (!CONFIG.selectedAreaId) return ALL_POINT_GROUPS;
        return ALL_POINT_GROUPS.filter((g) => !g.area_id || Number(g.area_id) === Number(CONFIG.selectedAreaId));
    }

    function updateLayerZoneCounter() {
        if (!layerZoneCountEl) return;
        const scoped = getScopedPointGroups();
        layerZoneCountEl.textContent = String(scoped.length);
    }

    function renderLayerZoneDrawer() {
        if (!layerZoneListEl) return;

        const scoped = getScopedPointGroups();
        if (ALL_POINT_GROUPS.length === 0) {
            if (layerDrawerSummaryEl) layerDrawerSummaryEl.textContent = '0 zona';
            layerZoneListEl.innerHTML = `
                <div class="text-center py-4 px-2">
                    <i class="bi bi-layers text-info" style="font-size: 2rem;"></i>
                    <div class="fw-semibold text-light mt-2" style="font-size: 0.82rem;">Data Peta Berlapis Belum Tersedia</div>
                    <p class="text-secondary mt-1 mb-3" style="font-size: 0.72rem;">
                        Sinkronkan ulang peta ini dari HoYoLAB untuk mengunduh peta lapisan bawah tanah, gua, dan titik pintu masuk resmi.
                    </p>
                    <button type="button" class="btn btn-warning btn-sm fw-semibold" id="btnSyncForLayers">
                        <i class="bi bi-arrow-repeat me-1"></i>Sync Data Peta Berlapis
                    </button>
                </div>
            `;
            document.getElementById('btnSyncForLayers')?.addEventListener('click', () => {
                triggerMapSync(CONFIG.activeRegion?.hoyolab_map_id || 2);
            });
            return;
        }

        const q = (layerZoneSearchEl?.value || '').trim().toLowerCase();
        const onlyOv = Boolean(toggleOnlyOvZonesEl?.checked);

        const filtered = scoped.filter((g) => {
            if (onlyOv && !g.has_overlay) return false;
            if (!q) return true;
            if ((g.title || '').toLowerCase().includes(q)) return true;
            if ((g.surface_name || '').toLowerCase().includes(q)) return true;
            return (g.floors || []).some((fl) => (fl.name || '').toLowerCase().includes(q));
        });

        if (layerDrawerSummaryEl) {
            layerDrawerSummaryEl.textContent = `${filtered.length} zona`;
        }

        if (filtered.length === 0) {
            layerZoneListEl.innerHTML = `
                <div class="text-center text-secondary py-4 small">
                    Tidak ada zona berlapis yang cocok dengan pencarian.
                </div>
            `;
            return;
        }

        const activeGid = activeLayeredGroup ? Number(activeLayeredGroup.group_id) : 0;

        layerZoneListEl.innerHTML = filtered.map((g) => {
            const floorsCount = (g.floors || []).length;
            const entCount = Number(g.total_entrances || 0);
            const isAct = Number(g.group_id) === activeGid;
            const subFloors = (g.floors || []).slice(0, 2).map((fl) => escapeHtml(fl.name)).join(' • ');

            return `
                <div class="imap-zone-card ${isAct ? 'active' : ''}" data-open-zone="${g.group_id}">
                    <div class="d-flex align-items-start justify-content-between gap-2">
                        <div class="text-truncate">
                            <div class="fw-semibold text-light text-truncate" style="font-size: 0.79rem;">
                                ${escapeHtml(g.title)}
                            </div>
                            <div class="text-secondary text-truncate" style="font-size: 0.67rem;" title="${subFloors}">
                                ${subFloors || escapeHtml(g.surface_name || 'Area Bawah Tanah')}
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                            <span class="badge bg-secondary-subtle text-light border border-secondary" style="font-size: 0.64rem;">
                                ${floorsCount}L
                            </span>
                            ${entCount > 0 ? `<span class="badge bg-info-subtle text-info border border-info-subtle" style="font-size: 0.64rem;" title="${entCount} Pintu Masuk"><i class="bi bi-door-open-fill me-1"></i>${entCount}</span>` : ''}
                        </div>
                    </div>
                    <div class="d-flex align-items-center justify-content-between mt-2 pt-1 border-top border-secondary border-opacity-25">
                        <span class="text-secondary" style="font-size: 0.66rem;">
                            ${g.has_overlay ? '<i class="bi bi-map-fill text-info me-1"></i>Peta Lapisan Resmi' : '<i class="bi bi-compass me-1"></i>Area Gua'}
                        </span>
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-outline-info btn-sm py-0 px-2" style="font-size: 0.66rem;" data-zone-guide-btn="${g.group_id}">
                                <i class="bi bi-signpost-2 me-1"></i>Akses Masuk
                            </button>
                            <button type="button" class="btn btn-warning btn-sm py-0 px-2 fw-semibold" style="font-size: 0.66rem;" data-zone-enter-btn="${g.group_id}">
                                Jelajahi
                            </button>
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        layerZoneListEl.querySelectorAll('[data-zone-enter-btn]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                enterLayeredGroup(Number(btn.dataset.zoneEnterBtn), null, { fitBounds: true });
            });
        });

        layerZoneListEl.querySelectorAll('[data-zone-guide-btn]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const gid = Number(btn.dataset.zoneGuideBtn);
                enterLayeredGroup(gid, null, { fitBounds: true });
                const grp = pointGroupById.get(gid);
                const defFloor = grp?.floors?.[grp.default_floor_index || 0];
                openAccessGuide({
                    groupId: gid,
                    floorId: defFloor?.floor_id || null,
                    targetTitle: grp?.title || 'Zona Berlapis',
                });
            });
        });

        layerZoneListEl.querySelectorAll('[data-open-zone]').forEach((card) => {
            card.addEventListener('click', () => {
                enterLayeredGroup(Number(card.dataset.openZone), null, { fitBounds: true });
            });
        });
    }

    function renderLayerZones() {
        if (!map || !layerZoneLayer) return;
        layerZoneLayer.clearLayers();
        if (!showLayerBadges || ALL_POINT_GROUPS.length === 0) return;

        const z = map.getZoom();
        const minZoomForBadges = CONFIG.selectedAreaId
            ? (isV2TileMode ? -3.5 : 1)
            : (isV2TileMode ? -2.5 : 2);
        if (z < minZoomForBadges) return;

        const bounds = map.getBounds().pad(0.18);
        const scoped = getScopedPointGroups();
        const activeGid = activeLayeredGroup ? Number(activeLayeredGroup.group_id) : 0;

        scoped.forEach((g) => {
            if (!g.has_overlay && Number(g.total_entrances || 0) === 0) return;
            if (!g.anchor_x && !g.anchor_y) return;

            const latlng = L.latLng(-g.anchor_y, g.anchor_x);
            if (!bounds.contains(latlng)) return;

            const floorsCount = (g.floors || []).length;
            const isCurrent = Number(g.group_id) === activeGid;
            const shortLabel = floorsCount > 1 ? `${floorsCount} Lapisan` : 'Bawah Tanah';

            const icon = L.divIcon({
                className: '',
                html: `<div class="imap-zone-pin ${isCurrent ? 'is-current-zone' : ''}" title="${escapeHtml(g.title)} (${shortLabel} • ${g.total_entrances || 0} Pintu Masuk)">
                           <i class="bi bi-layers-fill"></i>
                           <span>${floorsCount > 1 ? floorsCount + 'L' : 'BT'}</span>
                       </div>`,
                iconSize: [0, 0],
            });

            const mkr = L.marker(latlng, { icon, zIndexOffset: isCurrent ? 500 : 120 });
            mkr.bindTooltip(
                `<strong>${escapeHtml(g.title)}</strong><br><span style="font-size:11px; color:#cbd5e1;">${floorsCount} Lapisan • ${g.total_entrances || 0} Pintu Masuk (Klik untuk jelajahi)</span>`,
                { direction: 'top', offset: [0, -10] }
            );
            mkr.on('click', () => {
                enterLayeredGroup(Number(g.group_id), null, { fitBounds: true });
            });
            mkr.addTo(layerZoneLayer);
        });
    }

    function enterLayeredGroup(groupId, targetFloorId = null, options = { fitBounds: true }) {
        const grp = pointGroupById.get(Number(groupId));
        if (!grp || !map) return;

        activeLayeredGroup = grp;

        let targetIdx = Number(grp.default_floor_index || 0);
        if (targetFloorId !== null && targetFloorId !== undefined) {
            const foundIdx = (grp.floors || []).findIndex((fl) => Number(fl.floor_id) === Number(targetFloorId));
            if (foundIdx >= 0) targetIdx = foundIdx;
        }
        if (targetIdx < 0 || targetIdx >= (grp.floors || []).length) {
            targetIdx = 0;
        }

        if (floorDockEl) floorDockEl.classList.add('open');
        if (floorDockTitleEl) floorDockTitleEl.textContent = grp.title || 'Zona Berlapis';
        if (btnToggleLayerEl) btnToggleLayerEl.classList.add('active');

        if (window.innerWidth < 992 && layerDrawerEl) {
            layerDrawerEl.classList.remove('open');
        }

        switchActiveFloor(targetIdx, options);
        renderLayerZoneDrawer();
    }

    function switchActiveFloor(floorIdx, options = { fitBounds: true }) {
        if (!activeLayeredGroup || !map || !overlayLayer) return;

        activeFloorIndex = Number(floorIdx);
        overlayLayer.clearLayers();
        activeOverlayInstance = null;

        const floors = activeLayeredGroup.floors || [];
        const fl = activeFloorIndex >= 0 ? floors[activeFloorIndex] : null;

        if (fl && fl.overlay && fl.overlay.url) {
            const ov = fl.overlay;
            const ovBounds = [[-ov.max_y, ov.min_x], [-ov.min_y, ov.max_x]];
            activeOverlayInstance = L.imageOverlay(ov.url, ovBounds, {
                opacity: overlayOpacity,
                interactive: false,
            }).addTo(overlayLayer);

            leafletMapEl?.classList.add('imap-layered-active');

            if (options?.fitBounds) {
                map.fitBounds(ovBounds, { padding: [70, 70], maxZoom: isV2TileMode ? 1 : 5 });
            }
        } else {
            leafletMapEl?.classList.remove('imap-layered-active');
            if (options?.fitBounds && activeFloorIndex >= 0 && (activeLayeredGroup.anchor_x || activeLayeredGroup.anchor_y)) {
                map.setView([-activeLayeredGroup.anchor_y, activeLayeredGroup.anchor_x], isV2TileMode ? -0.5 : 4);
            }
        }

        renderFloorDockList();
        renderLayerZones();
        renderVisibleMarkers();

        // Jika panel Petunjuk Akses Masuk sedang terbuka untuk group ini, segarkan ke lantai baru
        if (entrancePanelEl?.classList.contains('open') && activeGuideData?.group?.group_id === activeLayeredGroup.group_id && fl) {
            openAccessGuide({
                groupId: activeLayeredGroup.group_id,
                floorId: fl.floor_id,
                targetTitle: fl.name || activeLayeredGroup.title,
                keepView: true,
            });
        }
    }

    function renderFloorDockList() {
        if (!floorDockListEl || !activeLayeredGroup) return;

        const floors = activeLayeredGroup.floors || [];
        const surfaceName = activeLayeredGroup.surface_name || 'Permukaan';

        let html = `
            <button type="button" class="imap-floor-item ${activeFloorIndex === -1 ? 'active' : ''}" data-pick-floor="-1">
                <span class="d-flex align-items-center gap-2 text-truncate">
                    <span class="imap-floor-code"><i class="bi bi-sun-fill"></i></span>
                    <span class="text-truncate">Permukaan (${escapeHtml(surfaceName)})</span>
                </span>
                <span class="text-secondary" style="font-size: 0.65rem;">Intip</span>
            </button>
        `;

        floors.forEach((fl, idx) => {
            const isAct = idx === activeFloorIndex;
            const entCount = (fl.entrance_ids || []).length;
            const code = escapeHtml(fl.short_name || `L${idx + 1}`);
            html += `
                <button type="button" class="imap-floor-item ${isAct ? 'active' : ''}" data-pick-floor="${idx}">
                    <span class="d-flex align-items-center gap-2 text-truncate">
                        <span class="imap-floor-code">${code}</span>
                        <span class="text-truncate" title="${escapeHtml(fl.name)}">${escapeHtml(fl.name)}</span>
                    </span>
                    <span class="d-flex align-items-center gap-1 flex-shrink-0" style="font-size: 0.65rem;">
                        ${entCount > 0 ? `<span class="text-info" title="${entCount} Pintu Masuk"><i class="bi bi-door-open-fill"></i> ${entCount}</span>` : ''}
                    </span>
                </button>
            `;
        });

        floorDockListEl.innerHTML = html;

        floorDockListEl.querySelectorAll('[data-pick-floor]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const idx = Number(btn.dataset.pickFloor);
                switchActiveFloor(idx, { fitBounds: idx >= 0 });
            });
        });
    }

    function exitLayeredMode() {
        activeLayeredGroup = null;
        activeFloorIndex = -1;
        activeOverlayInstance = null;
        if (overlayLayer) overlayLayer.clearLayers();
        leafletMapEl?.classList.remove('imap-layered-active');
        floorDockEl?.classList.remove('open');
        if (btnToggleLayerEl && !layerDrawerEl?.classList.contains('open')) {
            btnToggleLayerEl.classList.remove('active');
        }
        renderLayerZoneDrawer();
        renderLayerZones();
        renderVisibleMarkers();
    }

    // Event listeners untuk Drawer & Floor Switcher Dock
    btnToggleLayerEl?.addEventListener('click', () => {
        if (!layerDrawerEl) return;
        const willOpen = !layerDrawerEl.classList.contains('open');
        layerDrawerEl.classList.toggle('open', willOpen);
        btnToggleLayerEl.classList.toggle('active', willOpen || Boolean(activeLayeredGroup));
        if (willOpen) {
            renderLayerZoneDrawer();
            layerZoneSearchEl?.focus();
        }
    });

    document.getElementById('btnCloseLayerDrawer')?.addEventListener('click', () => {
        layerDrawerEl?.classList.remove('open');
        if (btnToggleLayerEl && !activeLayeredGroup) {
            btnToggleLayerEl.classList.remove('active');
        }
    });

    layerZoneSearchEl?.addEventListener('input', renderLayerZoneDrawer);
    toggleOnlyOvZonesEl?.addEventListener('change', renderLayerZoneDrawer);

    document.getElementById('btnExitLayeredMode')?.addEventListener('click', () => {
        exitLayeredMode();
    });

    overlayOpacityEl?.addEventListener('input', (e) => {
        const pct = Number(e.target.value || 95);
        overlayOpacity = Math.max(0.35, Math.min(1, pct / 100));
        if (overlayOpacityLblEl) overlayOpacityLblEl.textContent = `${pct}%`;
        if (activeOverlayInstance) {
            activeOverlayInstance.setOpacity(overlayOpacity);
        }
    });

    toggleFocusFloorEl?.addEventListener('change', (e) => {
        focusFloorMarkers = e.target.checked;
        renderVisibleMarkers();
    });

    document.getElementById('btnDockRecenter')?.addEventListener('click', () => {
        if (!activeLayeredGroup || !map) return;
        const fl = activeFloorIndex >= 0 ? activeLayeredGroup.floors?.[activeFloorIndex] : activeLayeredGroup.floors?.[0];
        if (fl?.overlay) {
            const ov = fl.overlay;
            map.fitBounds([[-ov.max_y, ov.min_x], [-ov.min_y, ov.max_x]], { padding: [70, 70], maxZoom: isV2TileMode ? 1 : 5 });
        } else if (activeLayeredGroup.anchor_x || activeLayeredGroup.anchor_y) {
            map.setView([-activeLayeredGroup.anchor_y, activeLayeredGroup.anchor_x], isV2TileMode ? -0.5 : 4);
        }
    });

    document.getElementById('btnDockAccessGuide')?.addEventListener('click', () => {
        if (!activeLayeredGroup) return;
        const fl = activeFloorIndex >= 0
            ? activeLayeredGroup.floors?.[activeFloorIndex]
            : activeLayeredGroup.floors?.[activeLayeredGroup.default_floor_index || 0];

        openAccessGuide({
            groupId: activeLayeredGroup.group_id,
            floorId: fl?.floor_id || null,
            targetTitle: fl?.name || activeLayeredGroup.title,
        });
    });

    // ════════════════════════════════════════════════════════════════════════
    // ── PETUNJUK AKSES MASUK (ENTRANCE GUIDANCE + RUTE + FOTO PINTU MASUK) ─
    // ════════════════════════════════════════════════════════════════════════
    async function openAccessGuide({ groupId = null, floorId = null, markerId = null, targetTitle = '', targetX = null, targetY = null, keepView = false }) {
        if (!CONFIG.activeRegion || !entrancePanelEl || !entranceBodyEl) return;

        entrancePanelEl.classList.add('open');
        if (entranceTitleEl) entranceTitleEl.textContent = targetTitle || 'Petunjuk Akses Masuk';
        if (entranceSubEl) entranceSubEl.textContent = 'Memuat jalur pintu masuk & Teleport Waypoint terdekat...';
        entranceBodyEl.innerHTML = `
            <div class="text-center py-4 text-secondary small">
                <div class="spinner-border spinner-border-sm text-info mb-2"></div>
                <div>Mencari pintu masuk &amp; rute terbaik...</div>
            </div>
        `;

        const cacheKey = `${CONFIG.activeRegion.id}|${groupId || 0}|${floorId || 0}|${markerId || 0}`;

        try {
            let data = accessGuideCache.get(cacheKey);
            if (!data) {
                const url = new URL(CONFIG.routes.accessGuide, window.location.origin);
                url.searchParams.set('map_region_id', CONFIG.activeRegion.id);
                if (groupId) url.searchParams.set('group_id', groupId);
                if (floorId) url.searchParams.set('floor_id', floorId);
                if (markerId) url.searchParams.set('marker_id', markerId);

                const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
                if (!res.ok) throw new Error('Gagal memuat petunjuk akses masuk.');
                data = await res.json();
                accessGuideCache.set(cacheKey, data);
            }

            // Override target coordinates jika diberikan dari marker yang diklik
            if (targetX !== null && targetY !== null && !data.target) {
                data.target = { id: markerId, x: targetX, y: targetY };
            }

            activeGuideData = data;
            selectedEntranceIdx = 0;

            const headTitle = data.active_floor?.name || data.group?.title || targetTitle || 'Area Bawah Tanah';
            const entCount = (data.entrances || []).length;
            if (entranceTitleEl) entranceTitleEl.textContent = headTitle;
            if (entranceSubEl) {
                entranceSubEl.textContent = entCount > 0
                    ? `${entCount} titik akses ditemukan${data.is_nearby_fallback ? ' (estimasi sekitar)' : ' (resmi HoYoLAB)'}`
                    : 'Gunakan Teleport Waypoint terdekat untuk mengakses area ini';
            }

            renderEntrancePanelBody();
            renderEntranceGuideOnMap(!keepView);
        } catch (err) {
            entranceBodyEl.innerHTML = `
                <div class="alert alert-danger py-2 px-3 small mb-0">
                    <i class="bi bi-exclamation-triangle me-1"></i>${escapeHtml(err.message || 'Gagal memuat petunjuk akses masuk.')}
                </div>
            `;
        }
    }

    function renderEntrancePanelBody() {
        if (!entranceBodyEl || !activeGuideData) return;

        const entrances = activeGuideData.entrances || [];
        if (entrances.length === 0) {
            const fbWp = activeGuideData.fallback_waypoint;
            entranceBodyEl.innerHTML = `
                <div class="p-3 rounded-3 text-center" style="background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.08);">
                    <i class="bi bi-compass text-info fs-4"></i>
                    <div class="fw-semibold text-light mt-1" style="font-size:0.8rem;">Tidak ada titik mulut gua khusus pada lapisan ini</div>
                    <p class="text-secondary small mt-1 mb-2">
                        Area ini kemungkinan diakses melalui quest dunia, lift/portal mekanisme, atau langsung dari Teleport Waypoint terdekat.
                    </p>
                    ${fbWp ? `
                        <button type="button" class="btn btn-outline-warning btn-sm w-100 fw-semibold" id="btnFocusFallbackWp" style="font-size:0.74rem;">
                            <i class="bi bi-geo-alt-fill me-1"></i>Lihat ${escapeHtml(fbWp.label_name)} Terdekat (~${fbWp.distance} unit)
                        </button>
                    ` : ''}
                </div>
            `;
            document.getElementById('btnFocusFallbackWp')?.addEventListener('click', () => {
                if (fbWp && map) {
                    map.setView([-fbWp.y, fbWp.x], isV2TileMode ? -0.5 : 4, { animate: true });
                }
            });
            return;
        }

        entranceBodyEl.innerHTML = entrances.map((ent, idx) => {
            const isSel = idx === selectedEntranceIdx;
            const wp = ent.nearest_waypoint;
            const floorBadge = ent.is_active_floor
                ? `<span class="badge bg-info-subtle text-info border border-info-subtle" style="font-size:0.62rem;">Lapisan Ini</span>`
                : `<span class="badge bg-secondary-subtle text-secondary border border-secondary" style="font-size:0.62rem;">Lapisan Penghubung</span>`;
            const nearestBadge = idx === 0
                ? `<span class="badge bg-warning text-dark fw-bold" style="font-size:0.62rem;">Terdekat</span>`
                : '';

            const connectedFloorsText = (ent.floor_names || []).length > 0
                ? `<div class="text-info mt-1" style="font-size:0.67rem;"><i class="bi bi-layers me-1"></i>Menuju: ${escapeHtml(ent.floor_names.join(' • '))}</div>`
                : '';

            const distMeta = ent.distance_to_target !== null && ent.distance_to_target !== undefined
                ? `<span class="text-secondary" style="font-size:0.66rem;">• ~${ent.distance_to_target} unit (${escapeHtml(ent.direction_from_target || '-')})</span>`
                : '';

            return `
                <div class="imap-entrance-card ${isSel ? 'is-selected' : ''}" data-entrance-card="${idx}">
                    <div class="d-flex align-items-start gap-2">
                        <span class="imap-entrance-num">P${idx + 1}</span>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex align-items-center flex-wrap gap-1">
                                ${ent.icon_url ? `<img src="${escapeHtml(ent.icon_url)}" style="width:18px;height:18px;object-fit:contain;" alt="">` : ''}
                                <span class="fw-bold text-light" style="font-size:0.78rem;">${escapeHtml(ent.label_name)}</span>
                                ${nearestBadge}
                                ${floorBadge}
                            </div>
                            <div class="text-secondary" style="font-size:0.66rem;">
                                ID #${ent.point_id} (${Math.round(ent.x)}, ${Math.round(ent.y)}) ${distMeta}
                            </div>
                            ${connectedFloorsText}
                        </div>
                    </div>

                    <p class="text-light mt-2 mb-2" style="font-size:0.73rem; line-height:1.45;">
                        <i class="bi bi-info-circle-fill text-info me-1"></i>${escapeHtml(ent.access_hint)}
                    </p>

                    <div class="d-flex flex-wrap gap-1">
                        <button type="button" class="btn btn-info btn-sm fw-semibold text-dark py-0 px-2" style="font-size:0.69rem;" data-focus-entrance="${idx}">
                            <i class="bi bi-crosshair me-1"></i>Fokus Pintu
                        </button>
                        ${wp ? `
                            <button type="button" class="btn btn-outline-warning btn-sm py-0 px-2" style="font-size:0.69rem;" data-focus-wp="${idx}" title="Arahkan ke ${escapeHtml(wp.label_name)} terdekat (~${wp.distance} unit)">
                                <i class="bi bi-geo-alt me-1"></i>Waypoint Terdekat
                            </button>
                        ` : ''}
                        <button type="button" class="btn btn-outline-light btn-sm py-0 px-2" style="font-size:0.69rem;" data-load-ent-photo="${idx}">
                            <i class="bi bi-image me-1"></i>Foto &amp; Panduan
                        </button>
                    </div>

                    <div class="mt-2" id="entranceDetailSlot-${idx}" style="display:none;"></div>
                </div>
            `;
        }).join('');

        entranceBodyEl.querySelectorAll('[data-focus-entrance]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                selectEntrance(Number(btn.dataset.focusEntrance), 'entrance');
            });
        });

        entranceBodyEl.querySelectorAll('[data-focus-wp]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                selectEntrance(Number(btn.dataset.focusWp), 'waypoint');
            });
        });

        entranceBodyEl.querySelectorAll('[data-load-ent-photo]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                toggleEntrancePhoto(Number(btn.dataset.loadEntPhoto));
            });
        });

        entranceBodyEl.querySelectorAll('[data-entrance-card]').forEach((card) => {
            card.addEventListener('click', () => {
                selectEntrance(Number(card.dataset.entranceCard), 'entrance');
            });
        });
    }

    function selectEntrance(idx, focusMode = 'entrance') {
        if (!activeGuideData || !activeGuideData.entrances?.[idx]) return;
        selectedEntranceIdx = idx;

        entranceBodyEl?.querySelectorAll('[data-entrance-card]').forEach((el) => {
            el.classList.toggle('is-selected', Number(el.dataset.entranceCard) === idx);
        });

        renderEntranceGuideOnMap(false);

        const ent = activeGuideData.entrances[idx];
        if (!map) return;

        if (focusMode === 'waypoint' && ent.nearest_waypoint) {
            const wp = ent.nearest_waypoint;
            const bounds = L.latLngBounds([
                L.latLng(-wp.y, wp.x),
                L.latLng(-ent.y, ent.x),
            ]);
            map.fitBounds(bounds, { padding: [90, 90], maxZoom: isV2TileMode ? 0.5 : 4.5 });
        } else {
            map.setView([-ent.y, ent.x], Math.max(map.getZoom(), isV2TileMode ? -0.5 : 4), { animate: true });
        }
    }

    async function toggleEntrancePhoto(idx) {
        const ent = activeGuideData?.entrances?.[idx];
        const slot = document.getElementById(`entranceDetailSlot-${idx}`);
        if (!ent || !slot) return;

        if (slot.style.display === 'block') {
            slot.style.display = 'none';
            return;
        }

        slot.style.display = 'block';
        slot.innerHTML = `
            <div class="text-center py-2 text-secondary" style="font-size:0.7rem;">
                <span class="spinner-border spinner-border-sm text-info me-1"></span>Memuat foto pintu masuk dari HoYoLAB...
            </div>
        `;

        try {
            let detail = entranceDetailCache.get(ent.id);
            if (!detail) {
                const url = new URL(`${CONFIG.routes.pointDetailBase}/${ent.id}/detail`, window.location.origin);
                url.searchParams.set('lang', 'id-id');
                const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
                if (!res.ok) throw new Error('Gagal memuat detail pintu masuk.');
                detail = await res.json();
                entranceDetailCache.set(ent.id, detail);
            }

            const imgHtml = detail?.img
                ? `<div class="imap-popup-img-wrap mt-1 mb-1" onclick="window.openImapLightbox('${escapeHtml(detail.img)}')">
                       <img src="${escapeHtml(detail.img)}" alt="Foto pintu masuk">
                       <span class="imap-popup-img-hint"><i class="bi bi-arrows-fullscreen me-1"></i>Perbesar</span>
                   </div>`
                : `<div class="text-secondary fst-italic py-1 px-2 rounded" style="font-size:0.69rem; background:rgba(255,255,255,0.04);">
                       Belum ada screenshot pintu masuk dari HoYoLAB untuk titik ini.
                   </div>`;

            const textHtml = detail?.content
                ? `<div class="text-light mt-1" style="font-size:0.71rem; line-height:1.4; white-space:pre-line;">${escapeHtml(detail.content)}</div>`
                : '';

            const videoHtml = detail?.video
                ? `<a href="${escapeHtml(detail.video)}" target="_blank" rel="noopener" class="btn btn-outline-info btn-sm w-100 mt-1 py-0" style="font-size:0.7rem;">
                       <i class="bi bi-play-circle me-1"></i>Video Panduan Pintu Masuk
                   </a>`
                : '';

            slot.innerHTML = imgHtml + textHtml + videoHtml;
        } catch (err) {
            slot.innerHTML = `<div class="text-danger small">${escapeHtml(err.message)}</div>`;
        }
    }

    function renderEntranceGuideOnMap(fitToRoute = false) {
        if (!map || !entranceGuideLayer) return;
        entranceGuideLayer.clearLayers();
        if (!activeGuideData) return;

        const target = activeGuideData.target;
        const entrances = activeGuideData.entrances || [];
        const fitPoints = [];

        if (target && target.x !== undefined && target.y !== undefined) {
            const targetLatLng = L.latLng(-target.y, target.x);
            fitPoints.push(targetLatLng);

            L.circleMarker(targetLatLng, {
                radius: 13,
                color: '#ffd700',
                weight: 2.5,
                fillColor: '#ffd700',
                fillOpacity: 0.14,
                dashArray: '4 4',
                interactive: false,
            }).addTo(entranceGuideLayer);
        }

        entrances.forEach((ent, idx) => {
            const isSel = idx === selectedEntranceIdx;
            const entLatLng = L.latLng(-ent.y, ent.x);
            if (isSel || idx === 0) fitPoints.push(entLatLng);

            // Garis rute putus-putus dari Pintu Masuk menuju Target
            if (target && target.x !== undefined && target.y !== undefined) {
                L.polyline([entLatLng, L.latLng(-target.y, target.x)], {
                    color: isSel ? '#38bdf8' : '#a78bfa',
                    weight: isSel ? 3.5 : 2,
                    opacity: isSel ? 0.92 : 0.45,
                    dashArray: isSel ? '8 6' : '4 6',
                    interactive: false,
                }).addTo(entranceGuideLayer);
            }

            // Garis rute emas putus-putus dari Teleport Waypoint terdekat menuju Pintu Masuk terpilih
            if (isSel && ent.nearest_waypoint) {
                const wp = ent.nearest_waypoint;
                const wpLatLng = L.latLng(-wp.y, wp.x);
                L.polyline([wpLatLng, entLatLng], {
                    color: '#ffd700',
                    weight: 2.5,
                    opacity: 0.85,
                    dashArray: '5 7',
                    interactive: false,
                }).addTo(entranceGuideLayer);

                const wpIconHtml = wp.icon_url
                    ? `<img src="${escapeHtml(wp.icon_url)}" alt="">`
                    : `<i class="bi bi-geo-alt-fill text-warning"></i>`;

                const wpMarker = L.marker(wpLatLng, {
                    icon: L.divIcon({
                        className: '',
                        html: `<div class="imap-wp-guide-pin">${wpIconHtml}<span class="imap-wp-guide-pin-tag">TP</span></div>`,
                        iconSize: [32, 32],
                        iconAnchor: [16, 16],
                    }),
                    zIndexOffset: 900,
                });
                wpMarker.bindTooltip(
                    `<strong>${escapeHtml(wp.label_name)} Terdekat</strong><br>Arah ke Pintu P${idx + 1}: <strong>${escapeHtml(wp.direction_to_entrance)}</strong> (~${wp.distance} unit)`,
                    { direction: 'top', offset: [0, -16] }
                );
                wpMarker.addTo(entranceGuideLayer);
            }

            // Pin Pintu Masuk bercahaya (P1, P2, ...)
            const entIconHtml = ent.icon_url
                ? `<img src="${escapeHtml(ent.icon_url)}" alt="">`
                : `<i class="bi bi-door-open-fill text-light"></i>`;

            const entMarker = L.marker(entLatLng, {
                icon: L.divIcon({
                    className: '',
                    html: `<div class="imap-entrance-pin" style="${isSel ? 'border-color:#ffd700; transform:scale(1.1);' : 'opacity:0.85;'}">${entIconHtml}<span class="imap-entrance-pin-tag">P${idx + 1}</span></div>`,
                    iconSize: [36, 36],
                    iconAnchor: [18, 18],
                }),
                zIndexOffset: isSel ? 1100 : 950,
            });

            entMarker.bindTooltip(
                `<strong>P${idx + 1} • ${escapeHtml(ent.label_name)}</strong><br><span style="font-size:11px;">Klik untuk fokus &amp; lihat foto pintu masuk</span>`,
                { direction: 'top', offset: [0, -18] }
            );

            entMarker.on('click', () => {
                selectEntrance(idx, 'entrance');
                toggleEntrancePhoto(idx);
                const cardEl = entranceBodyEl?.querySelector(`[data-entrance-card="${idx}"]`);
                cardEl?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            });

            entMarker.addTo(entranceGuideLayer);
        });

        // Jika tidak ada pintu masuk khusus, tampilkan fallback waypoint terdekat di peta
        if (entrances.length === 0 && activeGuideData.fallback_waypoint) {
            const wp = activeGuideData.fallback_waypoint;
            const wpLatLng = L.latLng(-wp.y, wp.x);
            fitPoints.push(wpLatLng);
            if (target && target.x !== undefined && target.y !== undefined) {
                L.polyline([wpLatLng, L.latLng(-target.y, target.x)], {
                    color: '#ffd700',
                    weight: 2.5,
                    opacity: 0.85,
                    dashArray: '5 7',
                    interactive: false,
                }).addTo(entranceGuideLayer);
            }
            const wpIconHtml = wp.icon_url
                ? `<img src="${escapeHtml(wp.icon_url)}" alt="">`
                : `<i class="bi bi-geo-alt-fill text-warning"></i>`;
            L.marker(wpLatLng, {
                icon: L.divIcon({
                    className: '',
                    html: `<div class="imap-wp-guide-pin">${wpIconHtml}<span class="imap-wp-guide-pin-tag">TP</span></div>`,
                    iconSize: [32, 32],
                    iconAnchor: [16, 16],
                }),
                zIndexOffset: 900,
            }).addTo(entranceGuideLayer);
        }

        if (fitToRoute && fitPoints.length >= 2) {
            map.fitBounds(L.latLngBounds(fitPoints), { padding: [95, 95], maxZoom: isV2TileMode ? 0.5 : 4.5 });
        } else if (fitToRoute && fitPoints.length === 1) {
            map.setView(fitPoints[0], Math.max(map.getZoom(), isV2TileMode ? -0.5 : 4), { animate: true });
        }
    }

    function closeAccessGuide() {
        activeGuideData = null;
        if (entranceGuideLayer) entranceGuideLayer.clearLayers();
        entrancePanelEl?.classList.remove('open');
    }

    document.getElementById('btnCloseEntrancePanel')?.addEventListener('click', closeAccessGuide);

    // ── Sinkronisasi Tinggi Viewport Dinamis (HP: address bar / rotasi layar) ──
    let vpResizeTimer = null;
    function syncViewportHeight() {
        const vv = window.visualViewport;
        const useVV = vv && Math.abs((vv.scale || 1) - 1) < 0.05;
        const vh = useVV ? vv.height : window.innerHeight;
        if (vh && vh > 200) {
            document.documentElement.style.setProperty('--imap-vh', `${Math.round(vh)}px`);
        }
        clearTimeout(vpResizeTimer);
        vpResizeTimer = setTimeout(() => {
            if (map) map.invalidateSize();
        }, 120);
    }

    syncViewportHeight();
    window.addEventListener('resize', syncViewportHeight, { passive: true });
    window.addEventListener('orientationchange', () => setTimeout(syncViewportHeight, 150), { passive: true });
    if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', syncViewportHeight, { passive: true });
    }

    // ── Boot ───────────────────────────────────────────────────────────────
    restorePreferencesUI();
    applySidebarFilter();
    syncRewardEstimates();
    updateLayerZoneCounter();
    initLeafletMap();
    if (activeLabels.size > 0) {
        fetchAndRenderMarkers();
    }
})();
</script>
@endpush
