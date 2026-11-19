{{-- =========================================================================
     MODAL DETAIL SKILL (TALENTS) & KONSTELASI KARAKTER (BAHASA INDONESIA)
     Opsi A: Database Lokal + Lazy Sync dari Project Amber API
     ========================================================================= --}}
<div class="modal fade" id="modalCharacterSkillConstDetail" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content char-detail-modal-content">

      {{-- Modal Header --}}
      <div class="modal-header char-detail-modal-header py-3 px-4" id="charDetailHeaderBar">
        <div class="d-flex align-items-center gap-3 flex-grow-1 overflow-hidden">
          <div class="position-relative flex-shrink-0">
            <img src="" alt="" id="cdModalAvatar" class="char-detail-avatar">
            <span class="badge position-absolute bottom-0 end-0 rounded-pill px-2 py-1" id="cdModalElementBadge" style="font-size: 0.65rem;"></span>
          </div>
          <div class="overflow-hidden">
            <div class="d-flex flex-wrap align-items-center gap-2">
              <h4 class="font-display mb-0 text-white fw-bold" id="cdModalName" style="font-size: 1.35rem; letter-spacing: 0.04em;">-</h4>
              <span id="cdModalStars" class="text-warning small"></span>
              <span class="badge bg-dark border border-secondary text-light" id="cdModalWeapon" style="font-size: 0.72rem;"></span>
              <span class="badge bg-dark border border-secondary text-info d-none" id="cdModalRegion" style="font-size: 0.72rem;"></span>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 mt-1 small" style="color: #cbd5e1; font-size: 0.8rem;">
              <span id="cdModalTitle" class="text-warning fw-semibold"></span>
              <span id="cdModalConstName" class="text-white-50"></span>
            </div>
          </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-2">
          <button type="button" class="btn btn-sm btn-outline-warning" id="btnRefreshCharDetails" title="Perbarui ulang data Skill & Konstelasi dari server">
            <i class="bi bi-arrow-repeat me-1"></i>Perbarui Data
          </button>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
      </div>

      {{-- Modal Body --}}
      <div class="modal-body p-3 p-md-4" style="background: #0c0f1a;">

        {{-- Owned Character Progress Banner (Muncul jika dibuka dari Inventori / Party) --}}
        <div id="cdOwnedProgressBanner" class="d-none mb-3 p-3 rounded-3" style="background: linear-gradient(135deg, rgba(251, 191, 36, 0.12), rgba(15, 23, 42, 0.95)); border: 1px solid rgba(251, 191, 36, 0.4);">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
              <i class="bi bi-person-check-fill text-warning fs-5"></i>
              <div>
                <div class="fw-bold text-white small" style="font-size: 0.86rem;">Status Karakter di Akunmu</div>
                <div class="small" style="color: #cbd5e1; font-size: 0.76rem;" id="cdOwnedSubtitle">
                  Konstelasi dan level talent otomatis disesuaikan dengan progres karakter milikmu.
                </div>
              </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
              <span class="badge bg-dark border border-warning text-warning px-2 py-1" id="cdOwnedLevelBadge">Lv. 90</span>
              <span class="badge bg-warning text-dark fw-bold px-2 py-1" id="cdOwnedConstBadge">C0 Terbuka</span>
              <span class="badge bg-dark border border-info text-info px-2 py-1" id="cdOwnedTalentBadge">Talent: 1 / 1 / 1</span>
            </div>
          </div>
        </div>

        {{-- Loading State --}}
        <div id="cdLoadingState" class="text-center py-5">
          <div class="spinner-border text-warning mb-3" style="width: 3rem; height: 3rem;" role="status"></div>
          <h6 class="text-warning font-display mb-1">Memuat Detail Skill & Konstelasi (Bahasa Indonesia)...</h6>
          <p class="small mb-0" style="color: #94a3b8;">Mengambil data dari database lokal atau menyinkronkan otomatis jika belum tersedia.</p>
        </div>

        {{-- Error State --}}
        <div id="cdErrorState" class="d-none text-center py-5">
          <i class="bi bi-exclamation-triangle-fill text-danger" style="font-size: 2.5rem;"></i>
          <h6 class="text-white mt-2 mb-1">Gagal Memuat Detail Karakter</h6>
          <p class="small mb-3" style="color: #94a3b8;" id="cdErrorMessage">-</p>
          <button type="button" class="btn btn-sm btn-outline-warning" id="btnRetryCharDetails">
            <i class="bi bi-arrow-clockwise me-1"></i>Coba Lagi
          </button>
        </div>

        {{-- Main Content --}}
        <div id="cdMainContent" class="d-none">
          {{-- Lore Description --}}
          <p id="cdModalDescription" class="small mb-3 p-2 px-3 rounded d-none" style="background: rgba(255,255,255,0.03); border-left: 3px solid #fbbf24; color: #cbd5e1; font-size: 0.82rem;"></p>

          {{-- Navigation Tabs --}}
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom border-secondary border-opacity-25 pb-2 mb-3">
            <ul class="nav nav-pills gap-2" id="cdNavTabs" role="tablist">
              <li class="nav-item" role="presentation">
                <button class="nav-link active cd-tab-btn" id="tabBtnTalents" data-bs-toggle="pill" data-bs-target="#paneCharTalents" type="button" role="tab">
                  <i class="bi bi-lightning-charge-fill me-1"></i>Skill & Talenta (<span id="cdCountTalents">0</span>)
                </button>
              </li>
              <li class="nav-item" role="presentation">
                <button class="nav-link cd-tab-btn" id="tabBtnConstellations" data-bs-toggle="pill" data-bs-target="#paneCharConstellations" type="button" role="tab">
                  <i class="bi bi-stars me-1"></i>Konstelasi C1 – C6 (<span id="cdCountConsts">6</span>)
                </button>
              </li>
            </ul>

            <div class="small" style="color: #64748b; font-size: 0.74rem;">
              <i class="bi bi-database-check text-success me-1"></i><span id="cdSyncStatusText">Tersimpan di Database Lokal (Bahasa Indonesia)</span>
            </div>
          </div>

          <div class="tab-content cd-tab-scroll-pane pe-1">
            {{-- TAB 1: TALENTA & SKILL --}}
            <div class="tab-pane fade show active" id="paneCharTalents" role="tabpanel">
              <h6 class="text-warning font-display small fw-bold text-uppercase mb-3" style="letter-spacing: 0.06em;">
                <i class="bi bi-crosshair me-1"></i>1. Skill Tempur Aktif (Combat Talents)
              </h6>
              <div class="row g-3 mb-4" id="cdCombatTalentsGrid"></div>

              <h6 class="text-info font-display small fw-bold text-uppercase mb-3 pt-2 border-top border-secondary border-opacity-25" style="letter-spacing: 0.06em;">
                <i class="bi bi-shield-plus me-1"></i>2. Talenta Pasif (Ascension & Eksplorasi)
              </h6>
              <div class="row g-3" id="cdPassiveTalentsGrid"></div>
            </div>

            {{-- TAB 2: KONSTELASI C1 - C6 --}}
            <div class="tab-pane fade" id="paneCharConstellations" role="tabpanel">
              <div class="row g-3" id="cdConstellationsGrid"></div>
            </div>
          </div>
        </div>

      </div>

      {{-- Modal Footer --}}
      <div class="modal-footer py-2 px-4" style="background: #101424; border-top: 1px solid rgba(200, 170, 110, 0.25);">
        <span class="small me-auto" style="color: #94a3b8; font-size: 0.75rem;">
          <i class="bi bi-translate text-warning me-1"></i>Bahasa: <strong class="text-white">Indonesia (Resmi In-Game)</strong>
        </span>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal" style="color: #cbd5e1;">Tutup</button>
      </div>

    </div>
  </div>
</div>

<style>
  .char-detail-modal-content {
    background-color: #131726 !important;
    border: 1px solid rgba(200, 170, 110, 0.4) !important;
    border-radius: 16px !important;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.85) !important;
    color: #f8fafc !important;
    overflow: hidden;
  }

  .char-detail-modal-header {
    background: linear-gradient(135deg, rgba(20, 26, 46, 0.98), rgba(12, 15, 26, 0.98));
    border-bottom: 1px solid rgba(200, 170, 110, 0.3);
  }

  .char-detail-avatar {
    width: 64px;
    height: 64px;
    border-radius: 50%;
    object-fit: cover;
    background: #0b0e17;
    border: 2px solid #fbbf24;
    box-shadow: 0 0 15px rgba(251, 191, 36, 0.3);
  }

  .cd-tab-btn {
    background: rgba(255, 255, 255, 0.04) !important;
    border: 1px solid rgba(255, 255, 255, 0.12) !important;
    color: #cbd5e1 !important;
    font-size: 0.84rem;
    font-weight: 600;
    border-radius: 8px !important;
    padding: 0.45rem 1rem;
    transition: all 0.2s ease;
  }

  .cd-tab-btn:hover {
    border-color: rgba(251, 191, 36, 0.5) !important;
    color: #ffffff !important;
  }

  .cd-tab-btn.active {
    background: linear-gradient(135deg, #fbbf24, #d97706) !important;
    border-color: #fde047 !important;
    color: #0b0e17 !important;
    font-weight: 700;
    box-shadow: 0 4px 14px rgba(251, 191, 36, 0.3);
  }

  .cd-skill-card {
    background: #131829;
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 12px;
    padding: 1rem;
    height: 100%;
    transition: border-color 0.2s ease;
  }

  .cd-skill-card:hover {
    border-color: rgba(200, 170, 110, 0.45);
  }

  .cd-skill-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(255,255,255,0.12) 0%, #090c15 80%);
    border: 2px solid rgba(251, 191, 36, 0.5);
    padding: 4px;
    object-fit: contain;
    flex-shrink: 0;
  }

  .cd-tab-scroll-pane {
    max-height: 62vh;
    overflow-y: auto;
    overflow-x: hidden;
    scrollbar-width: thin;
    scrollbar-color: rgba(251, 191, 36, 0.4) rgba(10, 13, 23, 0.5);
  }

  .cd-tab-scroll-pane::-webkit-scrollbar,
  .cd-skill-desc::-webkit-scrollbar,
  .cd-attr-table::-webkit-scrollbar {
    width: 6px;
  }

  .cd-tab-scroll-pane::-webkit-scrollbar-track,
  .cd-skill-desc::-webkit-scrollbar-track,
  .cd-attr-table::-webkit-scrollbar-track {
    background: rgba(10, 13, 23, 0.6);
    border-radius: 4px;
  }

  .cd-tab-scroll-pane::-webkit-scrollbar-thumb,
  .cd-skill-desc::-webkit-scrollbar-thumb,
  .cd-attr-table::-webkit-scrollbar-thumb {
    background: rgba(200, 170, 110, 0.45);
    border-radius: 4px;
  }

  .cd-tab-scroll-pane::-webkit-scrollbar-thumb:hover,
  .cd-skill-desc::-webkit-scrollbar-thumb:hover,
  .cd-attr-table::-webkit-scrollbar-thumb:hover {
    background: #fbbf24;
  }

  .cd-skill-desc {
    color: #e2e8f0;
    font-size: 0.8rem;
    line-height: 1.55;
    min-height: 200px;
    max-height: 200px;
    overflow-y: auto;
    padding: 0.55rem 0.65rem;
    background: rgba(10, 13, 23, 0.45);
    border: 1px solid rgba(255, 255, 255, 0.06);
    border-radius: 8px;
    scrollbar-width: thin;
    scrollbar-color: rgba(200, 170, 110, 0.45) rgba(10, 13, 23, 0.6);
  }

  .cd-skill-desc.passive-desc {
    min-height: 130px;
    max-height: 150px;
  }

  .gi-rich-link {
    color: #fde047;
    font-weight: 600;
  }

  .cd-attr-table {
    background: #0a0d17;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 8px;
    max-height: 165px;
    overflow-y: auto;
    scrollbar-width: thin;
    scrollbar-color: rgba(200, 170, 110, 0.45) rgba(10, 13, 23, 0.6);
  }

  .cd-attr-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.75rem;
    padding: 0.35rem 0.65rem;
    font-size: 0.74rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
  }

  .cd-attr-row:last-child {
    border-bottom: none;
  }

  .cd-attr-row:nth-child(even) {
    background: rgba(255, 255, 255, 0.02);
  }

  .cd-const-card {
    background: #131829;
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 12px;
    padding: 1rem;
    height: 100%;
    transition: all 0.2s ease;
  }

  .cd-const-card.const-unlocked {
    background: linear-gradient(180deg, rgba(251, 191, 36, 0.12) 0%, rgba(19, 24, 41, 0.98) 100%);
    border: 1.5px solid #fbbf24 !important;
    box-shadow: 0 0 16px rgba(251, 191, 36, 0.18);
  }

  .cd-const-card.const-locked {
    opacity: 0.68;
    background: #0e1220;
  }

  .cd-const-card.const-locked:hover {
    opacity: 0.95;
  }
</style>

<script>
  window.CharacterDetailModal = (function () {
    let currentCharacterId = null;
    let currentOwnedContext = null;
    let bsModal = null;

    function getModalInstance() {
      const el = document.getElementById('modalCharacterSkillConstDetail');
      if (!el) return null;
      if (!bsModal) {
        bsModal = new bootstrap.Modal(el);
      }
      return bsModal;
    }

    /**
     * Buka modal detail karakter
     * @param {number} characterId ID dari tabel characters
     * @param {object|null} ownedContext Opsional: { level: 90, max_level: 90, constellation: 2, talent_attack: 9, talent_skill: 10, talent_burst: 10 }
     */
    function open(characterId, ownedContext = null) {
      if (!characterId) return;
      currentCharacterId = characterId;
      currentOwnedContext = ownedContext;

      const modal = getModalInstance();
      if (modal) modal.show();

      renderOwnedBanner(ownedContext);
      fetchDetails(characterId, false);
    }

    function renderOwnedBanner(ctx) {
      const banner = document.getElementById('cdOwnedProgressBanner');
      if (!banner) return;

      if (!ctx || ctx.constellation === undefined) {
        banner.classList.add('d-none');
        return;
      }

      banner.classList.remove('d-none');
      document.getElementById('cdOwnedLevelBadge').textContent = `Lv. ${ctx.level || 1}/${ctx.max_level || 90}`;
      document.getElementById('cdOwnedConstBadge').textContent = `Konstelasi Aktif: C${ctx.constellation || 0}`;
      document.getElementById('cdOwnedTalentBadge').textContent = `Talent: ${ctx.talent_attack || 1} / ${ctx.talent_skill || 1} / ${ctx.talent_burst || 1}`;
    }

    function fetchDetails(characterId, forceRefresh = false) {
      const loadingEl = document.getElementById('cdLoadingState');
      const errorEl = document.getElementById('cdErrorState');
      const mainEl = document.getElementById('cdMainContent');
      const btnRefresh = document.getElementById('btnRefreshCharDetails');

      if (loadingEl) loadingEl.classList.remove('d-none');
      if (errorEl) errorEl.classList.add('d-none');
      if (mainEl) mainEl.classList.add('d-none');
      if (btnRefresh) btnRefresh.disabled = true;

      const url = `/character/${characterId}/details` + (forceRefresh ? '?refresh=1' : '');

      fetch(url, {
        headers: { 'Accept': 'application/json' }
      })
      .then(async res => {
        const data = await res.json();
        if (!res.ok || !data.success) {
          throw new Error(data.message || 'Gagal memuat detail karakter.');
        }
        return data;
      })
      .then(data => {
        renderCharacterDetails(data.character, data.cached);
      })
      .catch(err => {
        if (errorEl) {
          errorEl.classList.remove('d-none');
          document.getElementById('cdErrorMessage').textContent = err.message || 'Terjadi kesalahan jaringan.';
        }
      })
      .finally(() => {
        if (loadingEl) loadingEl.classList.add('d-none');
        if (btnRefresh) btnRefresh.disabled = false;
      });
    }

    function renderCharacterDetails(char, isCached) {
      const mainEl = document.getElementById('cdMainContent');
      if (mainEl) mainEl.classList.remove('d-none');

      const elemColor = char.element_color || '#fbbf24';
      const avatarEl = document.getElementById('cdModalAvatar');
      if (avatarEl) {
        avatarEl.src = char.icon_url || '';
        avatarEl.style.borderColor = elemColor;
      }

      const elemBadge = document.getElementById('cdModalElementBadge');
      if (elemBadge) {
        elemBadge.textContent = char.element || '';
        elemBadge.style.backgroundColor = elemColor;
        elemBadge.style.color = '#fff';
      }

      document.getElementById('cdModalName').textContent = char.name || '-';
      document.getElementById('cdModalStars').innerHTML = '★'.repeat(char.rarity || 4);
      document.getElementById('cdModalWeapon').textContent = char.weapon_type || '-';

      const regEl = document.getElementById('cdModalRegion');
      if (char.region) {
        regEl.textContent = char.region;
        regEl.classList.remove('d-none');
      } else {
        regEl.classList.add('d-none');
      }

      const talentsData = char.talents_data || {};
      const constsData = char.constellations_data || [];

      const titleEl = document.getElementById('cdModalTitle');
      titleEl.textContent = talentsData.title ? `✦ ${talentsData.title}` : '';

      const constNameEl = document.getElementById('cdModalConstName');
      constNameEl.textContent = talentsData.constellation_name ? `• Rasi Bintang: ${talentsData.constellation_name}` : '';

      const descEl = document.getElementById('cdModalDescription');
      if (char.description) {
        descEl.textContent = char.description;
        descEl.classList.remove('d-none');
      } else {
        descEl.classList.add('d-none');
      }

      const syncText = document.getElementById('cdSyncStatusText');
      if (syncText) {
        syncText.textContent = isCached
          ? `Tersimpan di Database Lokal (${char.details_synced_at || 'Aktif'})`
          : `Baru saja disinkronkan & disimpan ke Database Lokal`;
      }

      const combatList = talentsData.combat || [];
      const passiveList = talentsData.passive || [];
      document.getElementById('cdCountTalents').textContent = combatList.length + passiveList.length;
      document.getElementById('cdCountConsts').textContent = constsData.length;

      renderCombatTalents(combatList, elemColor);
      renderPassiveTalents(passiveList, elemColor);
      renderConstellations(constsData, elemColor);
    }

    function renderCombatTalents(combatList, elemColor) {
      const container = document.getElementById('cdCombatTalentsGrid');
      if (!container) return;
      container.innerHTML = '';

      if (combatList.length === 0) {
        container.innerHTML = `<div class="col-12 text-center py-3 small" style="color:#94a3b8;">Belum ada data combat talent.</div>`;
        return;
      }

      combatList.forEach((t, idx) => {
        // Tentukan default level dari progres karakter user (jika ada), atau Lv. 9/10
        let defaultLvl = 10;
        let userOwnedLvl = null;
        if (currentOwnedContext) {
          if (t.slot === 'na' && currentOwnedContext.talent_attack) {
            defaultLvl = currentOwnedContext.talent_attack;
            userOwnedLvl = currentOwnedContext.talent_attack;
          } else if (t.slot === 'es' && currentOwnedContext.talent_skill) {
            defaultLvl = currentOwnedContext.talent_skill;
            userOwnedLvl = currentOwnedContext.talent_skill;
          } else if (t.slot === 'eb' && currentOwnedContext.talent_burst) {
            defaultLvl = currentOwnedContext.talent_burst;
            userOwnedLvl = currentOwnedContext.talent_burst;
          }
        }

        const levelsMap = t.levels || {};
        const availableLvls = Object.keys(levelsMap).map(Number).sort((a, b) => a - b);
        if (availableLvls.length > 0 && !levelsMap[String(defaultLvl)]) {
          defaultLvl = availableLvls[availableLvls.length - 1];
        }

        const badgeOwnedHtml = userOwnedLvl !== null
          ? `<span class="badge bg-warning text-dark fw-bold" style="font-size: 0.68rem;">Levelmu: Lv.${userOwnedLvl}${userOwnedLvl >= 10 ? ' 👑' : ''}</span>`
          : '';

        const metaPills = [];
        if (t.cooldown) metaPills.push(`<span class="badge bg-dark border border-secondary text-info" style="font-size:0.66rem;"><i class="bi bi-hourglass-split me-1"></i>CD: ${t.cooldown}d</span>`);
        if (t.energy_cost) metaPills.push(`<span class="badge bg-dark border border-secondary text-warning" style="font-size:0.66rem;"><i class="bi bi-battery-charging me-1"></i>Energy: ${t.energy_cost}</span>`);

        let multiplierSectionHtml = '';
        if (availableLvls.length > 0) {
          const minL = availableLvls[0];
          const maxL = availableLvls[availableLvls.length - 1];
          multiplierSectionHtml = `
            <div class="mt-3 pt-2 border-top border-secondary border-opacity-25">
              <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="small fw-bold" style="color: #fbbf24; font-size: 0.75rem;">
                  <i class="bi bi-calculator me-1"></i>Multiplier Atribut Skill
                </span>
                <div class="d-flex align-items-center gap-2">
                  <span class="badge bg-dark border border-warning text-warning" id="cdTalentLvlBadge_${idx}" style="font-size: 0.72rem;">Lv. ${defaultLvl}</span>
                </div>
              </div>
              ${maxL > 1 ? `
                <input type="range" class="form-range mb-2 cd-talent-lvl-slider" 
                       data-idx="${idx}" min="${minL}" max="${maxL}" step="1" value="${defaultLvl}">
              ` : ''}
              <div class="cd-attr-table" id="cdTalentAttrBox_${idx}"></div>
            </div>
          `;
        }

        const colClass = combatList.length === 4 ? 'col-12 col-md-6' : 'col-12 col-lg-4';
        const col = document.createElement('div');
        col.className = colClass;
        col.innerHTML = `
          <div class="cd-skill-card d-flex flex-column justify-content-between">
            <div>
              <div class="d-flex align-items-start gap-3 mb-2">
                ${t.icon_url ? `<img src="${t.icon_url}" alt="${escapeHtml(t.name)}" class="cd-skill-icon" style="border-color: ${elemColor};" referrerpolicy="no-referrer">` : ''}
                <div class="flex-grow-1 overflow-hidden">
                  <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-1">
                    <span class="badge" style="background: ${elemColor}25; color: ${elemColor}; border: 1px solid ${elemColor}60; font-size: 0.66rem;">
                      ${escapeHtml(t.type_label || 'Combat Skill')}
                    </span>
                    ${badgeOwnedHtml}
                  </div>
                  <h6 class="text-white fw-bold mb-1" style="font-size: 0.95rem;">${escapeHtml(t.name)}</h6>
                  <div class="d-flex flex-wrap gap-1">${metaPills.join('')}</div>
                </div>
              </div>
              <div class="cd-skill-desc mt-2">${t.description_html || ''}</div>
            </div>
            ${multiplierSectionHtml}
          </div>
        `;
        container.appendChild(col);

        if (availableLvls.length > 0) {
          renderTalentAttrRows(idx, levelsMap, defaultLvl);
        }
      });

      container.querySelectorAll('.cd-talent-lvl-slider').forEach(slider => {
        slider.addEventListener('input', function () {
          const idx = parseInt(this.dataset.idx);
          const lvl = this.value;
          const badge = document.getElementById(`cdTalentLvlBadge_${idx}`);
          if (badge) badge.textContent = `Lv. ${lvl}`;
          if (combatList[idx] && combatList[idx].levels) {
            renderTalentAttrRows(idx, combatList[idx].levels, lvl);
          }
        });
      });
    }

    function renderTalentAttrRows(idx, levelsMap, lvl) {
      const box = document.getElementById(`cdTalentAttrBox_${idx}`);
      if (!box) return;
      const rows = levelsMap[String(lvl)] || [];
      if (rows.length === 0) {
        box.innerHTML = `<div class="p-2 text-center small text-muted">Data level tidak tersedia.</div>`;
        return;
      }
      box.innerHTML = rows.map(r => `
        <div class="cd-attr-row">
          <span style="color: #94a3b8;">${escapeHtml(r.label)}</span>
          <strong class="text-warning text-end">${escapeHtml(r.value)}</strong>
        </div>
      `).join('');
    }

    function renderPassiveTalents(passiveList, elemColor) {
      const container = document.getElementById('cdPassiveTalentsGrid');
      if (!container) return;
      container.innerHTML = '';

      if (passiveList.length === 0) {
        container.innerHTML = `<div class="col-12 text-center py-3 small" style="color:#94a3b8;">Tidak ada data talenta pasif.</div>`;
        return;
      }

      passiveList.forEach(p => {
        const col = document.createElement('div');
        col.className = 'col-12 col-md-4';
        col.innerHTML = `
          <div class="cd-skill-card">
            <div class="d-flex align-items-center gap-3 mb-2">
              ${p.icon_url ? `<img src="${p.icon_url}" alt="${escapeHtml(p.name)}" class="cd-skill-icon" style="width:42px;height:42px;border-color:${elemColor};" referrerpolicy="no-referrer">` : ''}
              <div>
                <span class="badge bg-dark border border-secondary text-info mb-1" style="font-size: 0.64rem;">
                  ${escapeHtml(p.type_label || 'Pasif')}
                </span>
                <h6 class="text-white fw-bold mb-0" style="font-size: 0.9rem;">${escapeHtml(p.name)}</h6>
              </div>
            </div>
            <div class="cd-skill-desc passive-desc mt-2">${p.description_html || ''}</div>
          </div>
        `;
        container.appendChild(col);
      });
    }

    function renderConstellations(constsData, elemColor) {
      const container = document.getElementById('cdConstellationsGrid');
      if (!container) return;
      container.innerHTML = '';

      if (constsData.length === 0) {
        container.innerHTML = `<div class="col-12 text-center py-4 small" style="color:#94a3b8;">Belum ada data konstelasi.</div>`;
        return;
      }

      const ownedConst = (currentOwnedContext && currentOwnedContext.constellation !== undefined)
        ? parseInt(currentOwnedContext.constellation)
        : null;

      constsData.forEach(c => {
        const isUnlocked = ownedConst !== null && c.level <= ownedConst;
        const isLocked = ownedConst !== null && c.level > ownedConst;

        let statusBadgeHtml = '';
        if (ownedConst !== null) {
          statusBadgeHtml = isUnlocked
            ? `<span class="badge bg-warning text-dark fw-bold" style="font-size: 0.68rem;"><i class="bi bi-check-circle-fill me-1"></i>AKTIF (TERBUKA)</span>`
            : `<span class="badge bg-dark border border-secondary text-secondary" style="font-size: 0.68rem;"><i class="bi bi-lock-fill me-1"></i>TERKUNCI</span>`;
        }

        const col = document.createElement('div');
        col.className = 'col-12 col-md-6';
        col.innerHTML = `
          <div class="cd-const-card ${isUnlocked ? 'const-unlocked' : (isLocked ? 'const-locked' : '')}">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
              <div class="d-flex align-items-center gap-3">
                ${c.icon_url ? `<img src="${c.icon_url}" alt="${escapeHtml(c.name)}" class="cd-skill-icon" style="width:46px;height:46px;border-color:${isUnlocked ? '#fbbf24' : elemColor};" referrerpolicy="no-referrer">` : ''}
                <div>
                  <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge" style="background:${elemColor}; color:#fff; font-size:0.7rem;">
                      Konstelasi Lv. ${c.level} (${escapeHtml(c.code)})
                    </span>
                    ${statusBadgeHtml}
                  </div>
                  <h6 class="text-white fw-bold mb-0" style="font-size: 0.94rem;">${escapeHtml(c.name)}</h6>
                </div>
              </div>
            </div>
            <div class="cd-skill-desc mt-2">${c.description_html || ''}</div>
          </div>
        `;
        container.appendChild(col);
      });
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

    document.addEventListener('DOMContentLoaded', function () {
      const btnRefresh = document.getElementById('btnRefreshCharDetails');
      if (btnRefresh) {
        btnRefresh.addEventListener('click', function () {
          if (currentCharacterId) fetchDetails(currentCharacterId, true);
        });
      }

      const btnRetry = document.getElementById('btnRetryCharDetails');
      if (btnRetry) {
        btnRetry.addEventListener('click', function () {
          if (currentCharacterId) fetchDetails(currentCharacterId, true);
        });
      }

      // Event listener global untuk tombol .btn-open-char-details di halaman manapun
      document.addEventListener('click', function (e) {
        const trigger = e.target.closest('.btn-open-char-details');
        if (!trigger) return;
        e.preventDefault();
        e.stopPropagation();

        const charId = trigger.dataset.characterId;
        let ownedCtx = null;
        if (trigger.dataset.ownedConstellation !== undefined && trigger.dataset.ownedConstellation !== '') {
          ownedCtx = {
            level: parseInt(trigger.dataset.ownedLevel || 90),
            max_level: parseInt(trigger.dataset.ownedMaxLevel || 90),
            constellation: parseInt(trigger.dataset.ownedConstellation || 0),
            talent_attack: parseInt(trigger.dataset.ownedNa || 1),
            talent_skill: parseInt(trigger.dataset.ownedEs || 1),
            talent_burst: parseInt(trigger.dataset.ownedEb || 1),
          };
        }
        open(charId, ownedCtx);
      });
    });

    return { open };
  })();
</script>
