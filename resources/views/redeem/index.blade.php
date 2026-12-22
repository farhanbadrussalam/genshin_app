@extends('layout.main')

@section('content')
@include('layout.header')

@push('styles')
<style>
    .redeem-page { padding-top: 1.5rem; padding-bottom: 5rem; }
    .redeem-panel {
        background: rgba(19, 23, 42, 0.88);
        border: 1px solid rgba(200, 170, 110, 0.25);
        border-radius: 16px;
        backdrop-filter: blur(10px);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
    }
    .code-card {
        background: rgba(15, 19, 34, 0.9);
        border: 1px solid rgba(200, 170, 110, 0.25);
        border-radius: 14px;
        padding: 1rem 1.15rem;
        transition: all 0.2s ease;
    }
    .code-card.code-claimed {
        border-color: rgba(34, 197, 94, 0.35);
        background: rgba(16, 28, 36, 0.78);
        opacity: 0.88;
    }
    .code-card.code-expired {
        border-color: rgba(148, 163, 184, 0.2);
        opacity: 0.65;
    }
    .code-pill {
        font-family: 'Consolas', 'Courier New', monospace;
        font-size: 1.05rem;
        font-weight: 800;
        letter-spacing: 0.08em;
        color: #ffd700;
        background: rgba(200, 170, 110, 0.12);
        border: 1px dashed rgba(200, 170, 110, 0.5);
        padding: 0.25rem 0.7rem;
        border-radius: 8px;
    }
    .code-card.code-selected {
        border-color: #e5a029 !important;
        box-shadow: 0 0 0 2px rgba(229, 160, 41, 0.28), 0 8px 20px rgba(0, 0, 0, 0.35);
        background: rgba(28, 30, 52, 0.95);
        opacity: 1;
    }
    .redeem-select-checkbox {
        width: 1.15rem;
        height: 1.15rem;
        cursor: pointer;
        accent-color: #e5a029;
        border-color: rgba(200, 170, 110, 0.6);
        background-color: rgba(15, 19, 34, 0.9);
        flex-shrink: 0;
        margin-top: 0;
    }
    .redeem-select-checkbox:checked {
        background-color: #e5a029;
        border-color: #e5a029;
    }
    .bulk-claim-toolbar {
        position: fixed;
        bottom: 1.25rem;
        left: 50%;
        transform: translateX(-50%) translateY(120%);
        z-index: 1045;
        width: max-content;
        max-width: calc(100vw - 1.5rem);
        background: rgba(15, 19, 34, 0.96);
        border: 1px solid rgba(229, 160, 41, 0.55);
        border-radius: 14px;
        padding: 0.65rem 1rem;
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.65);
        backdrop-filter: blur(12px);
        transition: transform 0.22s ease, opacity 0.22s ease;
        opacity: 0;
        pointer-events: none;
    }
    .bulk-claim-toolbar.is-visible {
        transform: translateX(-50%) translateY(0);
        opacity: 1;
        pointer-events: auto;
    }
</style>
@endpush

<main class="page-container redeem-page">
    {{-- Header --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h3 font-display text-gold mb-1 d-flex align-items-center">
                <i class="bi bi-gift-fill me-2"></i>Redeem Code Tracker &amp; Vercel Auto Check-In
            </h1>
            <p class="small mb-0" style="color: #cbd5e1;">
                Klaim kode redeem Primogem dengan 1 klik (auto-fill ke website resmi HoYoverse) dan pantau status Auto Check-In otomatis di Vercel.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <form action="{{ route('redeem-codes.sync') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-info btn-sm">
                    <i class="bi bi-cloud-download me-1"></i>Sync Kode Aktif Online
                </button>
            </form>
            <button type="button" class="btn btn-warning btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalAddCode"
                    style="background: linear-gradient(135deg, #c8aa6e, #dfc085); border: none; color: #111827;">
                <i class="bi bi-plus-lg me-1"></i>Tambah Kode
            </button>
        </div>
    </div>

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
    <div class="redeem-panel p-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="d-flex align-items-center justify-content-center"
                 style="width: 44px; height: 44px; border-radius: 12px; background: rgba(200,170,110,0.18); border: 1px solid rgba(200,170,110,0.45); color: #ffd700; font-size: 1.3rem;">
                <i class="bi bi-controller"></i>
            </div>
            <div>
                <div class="fw-bold text-white">{{ $activeAccount?->nickname ?? 'Belum Ada Akun Game' }}</div>
                <div class="small" style="color: #94a3b8;">
                    @if($activeAccount)
                        Belum diklaim akun ini: <strong class="text-warning">{{ $unclaimedCount }} kode aktif</strong>
                    @else
                        <a href="{{ route('game-accounts.index') }}" class="text-gold text-decoration-underline">Tambahkan akun game terlebih dahulu</a>
                    @endif
                </div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-1">
            @foreach($accounts as $acc)
                <a href="{{ route('redeem-codes.index', ['account_id' => $acc->id, 'filter' => $filter]) }}"
                   class="btn btn-sm {{ ($activeAccount && $activeAccount->id === $acc->id) ? 'btn-warning fw-bold text-dark' : 'btn-outline-secondary text-light' }}"
                   style="border-radius: 8px; {{ ($activeAccount && $activeAccount->id === $acc->id) ? 'background: linear-gradient(135deg, #c8aa6e, #dfc085); border: none;' : '' }}">
                    <i class="bi bi-person-fill me-1"></i>{{ $acc->nickname }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- Vercel Auto Check-In Status Card --}}
    <div class="redeem-panel p-3 p-md-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <h5 class="text-gold font-display mb-1">
                    <i class="bi bi-robot me-2 text-info"></i>Status HoYoLAB Auto Check-In (Vercel Cron)
                </h5>
                <p class="small mb-2" style="color: #cbd5e1;">
                    Endpoint <code>GET /api/cron/auto-checkin</code> sudah terdaftar di <code>vercel.json</code> dan dijadwalkan otomatis setiap hari pukul <strong>00:15 WIB</strong> (17:15 UTC) — tetap jalan meski halaman web tidak dibuka.
                </p>
                <div class="d-flex flex-wrap gap-2 small">
                    <span class="badge {{ $cronConfigured ? 'bg-success bg-opacity-25 text-success border border-success border-opacity-50' : 'bg-warning bg-opacity-25 text-warning border border-warning border-opacity-50' }}">
                        <i class="bi {{ $cronConfigured ? 'bi-shield-lock-fill' : 'bi-exclamation-triangle-fill' }} me-1"></i>
                        {{ $cronConfigured ? 'CRON_SECRET Terkonfigurasi' : 'Set CRON_SECRET di Vercel Environment Variables' }}
                    </span>
                    <span class="badge bg-info bg-opacity-25 text-info border border-info border-opacity-50">
                        <i class="bi bi-people-fill me-1"></i>{{ $autoCheckinAccounts->count() }} Akun Auto Check-In Aktif
                    </span>
                </div>
            </div>
            <a href="{{ route('daily-resin.index', ['account_id' => $activeAccount?->id]) }}" class="btn btn-outline-warning btn-sm">
                <i class="bi bi-sliders me-1"></i>Atur Toggle Auto Check-In
            </a>
        </div>
    </div>

    {{-- Filter Tabs & Multi-Select Quick Actions --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="btn-group btn-group-sm">
            <a href="{{ route('redeem-codes.index', ['account_id' => $activeAccount?->id, 'filter' => 'active']) }}"
               class="btn {{ $filter === 'active' ? 'btn-warning text-dark fw-bold' : 'btn-outline-secondary text-light' }}">
                Aktif ({{ $activeCount }})
            </a>
            <a href="{{ route('redeem-codes.index', ['account_id' => $activeAccount?->id, 'filter' => 'expired']) }}"
               class="btn {{ $filter === 'expired' ? 'btn-warning text-dark fw-bold' : 'btn-outline-secondary text-light' }}">
                Expired ({{ $expiredCount }})
            </a>
            <a href="{{ route('redeem-codes.index', ['account_id' => $activeAccount?->id, 'filter' => 'all']) }}"
               class="btn {{ $filter === 'all' ? 'btn-warning text-dark fw-bold' : 'btn-outline-secondary text-light' }}">
                Semua
            </a>
        </div>

        @if($activeAccount && $codes->isNotEmpty())
            <div class="d-flex flex-wrap align-items-center gap-2">
                <button type="button" class="btn btn-outline-warning btn-sm" id="btnSelectUnclaimed">
                    <i class="bi bi-check2-square me-1"></i>Pilih Belum Diklaim
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm text-light" id="btnSelectAllCodes">
                    <i class="bi bi-list-check me-1"></i>Pilih Semua
                </button>
            </div>
        @endif
    </div>

    {{-- List Redeem Codes --}}
    <div class="row g-3">
        @forelse($codes as $c)
            @php $claimed = $c->isClaimedBy($activeAccount?->id); @endphp
            <div class="col-12 col-md-6">
                <div class="code-card h-100 {{ $claimed ? 'code-claimed' : '' }} {{ !$c->is_active ? 'code-expired' : '' }}" data-code-card="{{ $c->id }}">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            @if($activeAccount)
                                <input type="checkbox"
                                       class="form-check-input redeem-select-checkbox"
                                       value="{{ $c->id }}"
                                       data-claimed="{{ $claimed ? '1' : '0' }}"
                                       aria-label="Pilih kode {{ $c->code }}"
                                       title="Pilih kode untuk tandai diklaim sekaligus">
                            @endif
                            <span class="code-pill">{{ $c->code }}</span>
                            @if($claimed)
                                <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50">
                                    <i class="bi bi-check2-circle me-1"></i>Sudah Diklaim
                                </span>
                            @endif
                            @if(!$c->is_active)
                                <span class="badge bg-secondary">Expired</span>
                            @endif
                        </div>
                        <div class="d-flex gap-1">
                            <form action="{{ route('redeem-codes.toggle-active', $c->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-outline-secondary btn-sm py-0 px-2" title="Ubah status Aktif/Expired">
                                    <i class="bi {{ $c->is_active ? 'bi-archive' : 'bi-arrow-counterclockwise' }}"></i>
                                </button>
                            </form>
                            <form action="{{ route('redeem-codes.destroy', $c->id) }}" method="POST" onsubmit="return confirm('Hapus kode {{ $c->code }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" title="Hapus kode">
                                    <i class="bi bi-trash-fill"></i>
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="small text-white fw-semibold mb-1">
                        <i class="bi bi-gem text-info me-1"></i>{{ $c->rewards ?? 'Primogems / Rewards' }}
                    </div>
                    <div class="small mb-3" style="color: #94a3b8; font-size: 0.76rem;">
                        Sumber: {{ $c->source }}
                        @if($c->expires_at) &bull; Berlaku s/d {{ $c->expires_at->format('d M Y') }} @endif
                        @if($c->notes) &bull; {{ $c->notes }} @endif
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-outline-warning btn-sm" onclick="copyRedeemCode('{{ $c->code }}', this)">
                            <i class="bi bi-clipboard me-1"></i>Copy Kode
                        </button>
                        <a href="{{ $c->redeem_url }}" target="_blank" rel="noopener" class="btn btn-outline-info btn-sm">
                            <i class="bi bi-box-arrow-up-right me-1"></i>Klaim di HoYoverse
                        </a>
                        @if($activeAccount)
                            <form action="{{ route('redeem-codes.toggle-claimed', $c->id) }}" method="POST" class="ms-auto">
                                @csrf
                                <input type="hidden" name="game_account_id" value="{{ $activeAccount->id }}">
                                <button type="submit" class="btn btn-sm {{ $claimed ? 'btn-outline-secondary text-light' : 'btn-success fw-bold' }}">
                                    <i class="bi {{ $claimed ? 'bi-x-circle' : 'bi-check-lg' }} me-1"></i>
                                    {{ $claimed ? 'Batal Klaim' : 'Tandai Diklaim' }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="redeem-panel p-5 text-center small" style="color: #94a3b8;">
                    Belum ada redeem code pada kategori ini. Klik <strong>Sync Kode Aktif Online</strong> atau <strong>Tambah Kode</strong>.
                </div>
            </div>
        @endforelse
    </div>
</main>

{{-- Modal Tambah Redeem Code --}}
<div class="modal fade" id="modalAddCode" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('redeem-codes.store') }}" method="POST" class="w-100">
            @csrf
            <div class="modal-content" style="background: #121524; border: 1px solid rgba(200,170,110,0.4); border-radius: 16px;">
                <div class="modal-header border-secondary border-opacity-25">
                    <h5 class="modal-title text-gold font-display"><i class="bi bi-gift-fill me-2"></i>Tambah Redeem Code</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small text-gold fw-bold">Kode Redeem</label>
                        <input type="text" name="code" class="form-control form-control-sm genshin-select text-uppercase" placeholder="Contoh: GENSHINGIFT" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small text-secondary">Hadiah (Rewards)</label>
                        <input type="text" name="rewards" class="form-control form-control-sm genshin-select" placeholder="Contoh: 100 Primogems, 10 Mystic Enhancement Ore">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small text-secondary">Sumber</label>
                            <input type="text" name="source" class="form-control form-control-sm genshin-select" value="Livestream / Event">
                        </div>
                        <div class="col-6">
                            <label class="form-label small text-secondary">Kadaluarsa (Opsional)</label>
                            <input type="date" name="expires_at" class="form-control form-control-sm genshin-select">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small text-secondary">Catatan (Opsional)</label>
                        <input type="text" name="notes" class="form-control form-control-sm genshin-select" placeholder="Catatan singkat...">
                    </div>
                </div>
                <div class="modal-footer border-secondary border-opacity-25">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning btn-sm fw-bold" style="background: linear-gradient(135deg, #c8aa6e, #dfc085); border: none; color: #111827;">
                        Simpan Kode
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Floating Bulk Action Toolbar (Multi-Select) --}}
@if($activeAccount && $codes->isNotEmpty())
<div class="bulk-claim-toolbar" id="bulkClaimToolbar" aria-live="polite">
    <form action="{{ route('redeem-codes.bulk-claim') }}" method="POST" id="formBulkClaim" class="d-flex flex-wrap align-items-center justify-content-center gap-2">
        @csrf
        <input type="hidden" name="game_account_id" value="{{ $activeAccount->id }}">
        <input type="hidden" name="action" id="bulkClaimActionInput" value="claim">
        <div id="bulkCodeIdsContainer"></div>

        <span class="badge bg-warning text-dark fw-bold px-2 py-1" style="font-size: 0.78rem;">
            <span id="bulkSelectedCount">0</span> kode dipilih
        </span>

        <button type="button" class="btn btn-success btn-sm fw-bold" id="btnBulkMarkClaimed">
            <i class="bi bi-check2-all me-1"></i>Tandai Diklaim
        </button>
        <button type="button" class="btn btn-outline-secondary btn-sm text-light" id="btnBulkMarkUnclaimed">
            <i class="bi bi-x-circle me-1"></i>Batal Klaim
        </button>
        <button type="button" class="btn btn-link btn-sm text-secondary text-decoration-none px-1" id="btnClearSelection" title="Bersihkan pilihan">
            <i class="bi bi-x-lg"></i>
        </button>
    </form>
</div>
@endif

@push('scripts')
<script>
    function copyRedeemCode(code, btn) {
        navigator.clipboard.writeText(code).then(() => {
            const orig = btn.innerHTML;
            btn.innerHTML = '<i class="bi bi-check2 me-1"></i>Tersalin!';
            setTimeout(() => { btn.innerHTML = orig; }, 1500);
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        const checkboxes = Array.from(document.querySelectorAll('.redeem-select-checkbox'));
        const toolbar = document.getElementById('bulkClaimToolbar');
        const countEl = document.getElementById('bulkSelectedCount');
        const btnSelectUnclaimed = document.getElementById('btnSelectUnclaimed');
        const btnSelectAll = document.getElementById('btnSelectAllCodes');
        const btnClear = document.getElementById('btnClearSelection');
        const btnMarkClaimed = document.getElementById('btnBulkMarkClaimed');
        const btnMarkUnclaimed = document.getElementById('btnBulkMarkUnclaimed');
        const formBulk = document.getElementById('formBulkClaim');
        const actionInput = document.getElementById('bulkClaimActionInput');
        const idsContainer = document.getElementById('bulkCodeIdsContainer');

        if (!checkboxes.length || !toolbar) return;

        function syncSelectionUI() {
            const selected = checkboxes.filter(cb => cb.checked);
            checkboxes.forEach(cb => {
                const card = cb.closest('[data-code-card]');
                if (card) card.classList.toggle('code-selected', cb.checked);
            });

            countEl.textContent = selected.length;
            toolbar.classList.toggle('is-visible', selected.length > 0);

            if (btnSelectAll) {
                const allChecked = selected.length === checkboxes.length;
                btnSelectAll.innerHTML = allChecked
                    ? '<i class="bi bi-x-square me-1"></i>Batal Pilih Semua'
                    : '<i class="bi bi-list-check me-1"></i>Pilih Semua';
            }
        }

        checkboxes.forEach(cb => cb.addEventListener('change', syncSelectionUI));

        if (btnSelectUnclaimed) {
            btnSelectUnclaimed.addEventListener('click', function () {
                const unclaimed = checkboxes.filter(cb => cb.dataset.claimed === '0');
                if (!unclaimed.length) return;
                const allUnclaimedChecked = unclaimed.every(cb => cb.checked);
                checkboxes.forEach(cb => {
                    cb.checked = !allUnclaimedChecked && cb.dataset.claimed === '0';
                });
                syncSelectionUI();
            });
        }

        if (btnSelectAll) {
            btnSelectAll.addEventListener('click', function () {
                const allChecked = checkboxes.every(cb => cb.checked);
                checkboxes.forEach(cb => { cb.checked = !allChecked; });
                syncSelectionUI();
            });
        }

        if (btnClear) {
            btnClear.addEventListener('click', function () {
                checkboxes.forEach(cb => { cb.checked = false; });
                syncSelectionUI();
            });
        }

        function submitBulk(action) {
            const selected = checkboxes.filter(cb => cb.checked);
            if (!selected.length) return;

            actionInput.value = action;
            idsContainer.innerHTML = '';
            selected.forEach(cb => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'code_ids[]';
                input.value = cb.value;
                idsContainer.appendChild(input);
            });

            btnMarkClaimed.disabled = true;
            btnMarkUnclaimed.disabled = true;
            formBulk.submit();
        }

        btnMarkClaimed?.addEventListener('click', () => submitBulk('claim'));
        btnMarkUnclaimed?.addEventListener('click', () => submitBulk('unclaim'));
    });
</script>
@endpush
@endsection
