// core/script/ui-fixes.js
// Perbaikan UI responsif, pemulihan sesi, dan seleksi baris.
// Dipecah dari assets/js/script.js -- urutan file HARUS tetap seperti di scripts.php
// (core-api, state, table-state, navigation, auth, dashboard, ui-fixes, account-modal)
// karena beberapa bagian saling bergantung dan file ini TIDAK dibungkus IIFE (scope global).

(function initSessionSafe() {
      let ready = false;
      function startSession() {
        ready = true;
        checkSession();
      }

      // "interactive" juga berlaku saat skrip defer lain masih dimuat.
      if (document.readyState === 'complete') {
        startSession();
      } else {
        document.addEventListener('DOMContentLoaded', startSession, { once: true });
      }

      document.addEventListener('visibilitychange', function() {
        if (ready && document.visibilityState === 'visible' && !currentUser) checkSession();
      });
      window.addEventListener('pageshow', function(e) {
        if (ready && e.persisted && !currentUser) checkSession();
      });
    })();

  document.addEventListener('click', function(e) {
    if (window.innerWidth >= 768) return;
    const menuLink = e.target.closest('#sidebarMenu a');
    if (menuLink) {
      const sidebar = document.getElementById('sidebar');
      const overlay = document.getElementById('mobileOverlay');
      if (sidebar) sidebar.classList.remove('open');
      if (overlay) { overlay.style.opacity = '0'; setTimeout(() => overlay.classList.add('hidden'), 300); }
    }
  });
  window.addEventListener('resize', function() {
    if (window.innerWidth >= 768) {
      const sidebar = document.getElementById('sidebar');
      const overlay = document.getElementById('mobileOverlay');
      if (sidebar) sidebar.classList.remove('open');
      if (overlay) overlay.classList.add('hidden');
    }
  }, { passive: true });

// Seleksi baris dan kartu dengan satu gestur per interaksi.
(function initRowSelection() {
  const selectionRegistry = {
    siswa:      { getSet: function() { return selectedSiswaIds; },      toggle: function(id, c) { toggleSiswaRow(id, c); } },
    guru:       { getSet: function() { return selectedGuruIds; },       toggle: function(id, c) { toggleGuruRow(id, c); } },
    alumni:     { getSet: function() { return selectedAlumniIds; },     toggle: function(id, c) { toggleAlumniRow(id, c); } },
    guruprofil: { getSet: function() { return selectedProfilGuruIds; }, toggle: function(id, c) { toggleProfilGuruRow(id, c); } },
    prestasi:   { getSet: function() { return selectedPrestasiIds; },   toggle: function(id, c) { togglePrestasiRow(id, c); } },
    inventaris: { getSet: function() { return selectedInventarisIds; }, toggle: function(id, c) { toggleInventarisRow(id, c); } },
    nilai:      { getSet: function() { return selectedNilaiIds; },      toggle: function(id, c) { toggleNilaiRow(id, c); } },
    jadwal:     { getSet: function() { return (typeof selectedJadwalRows !== 'undefined') ? selectedJadwalRows : new Set(); }, toggle: function(id, c) { if (typeof toggleJadwalRow === 'function') toggleJadwalRow(parseInt(id, 10), c); } },
    pendaftar:  { getSet: function() { return (typeof pendaftarSelected !== 'undefined') ? pendaftarSelected : new Set(); }, toggle: function(id, c) { if (typeof togglePendaftarRow === 'function') togglePendaftarRow(id, c); } },
    tabungan:   { getSet: function() { return (typeof tabunganSelected !== 'undefined') ? tabunganSelected : new Set(); }, toggle: function(id, c) { if (typeof toggleTabunganRow === 'function') toggleTabunganRow(id, c); } },
    riwayat:    { getSet: function() { return (typeof _sikasSelectedRiwayat !== 'undefined') ? _sikasSelectedRiwayat : new Set(); }, toggle: function(id, c) { if (typeof sikasToggleRiwayatRow === 'function') sikasToggleRiwayatRow(id, c); } },
    tagihan: {
      getSet() { return new Set(Object.keys(sikasSelectedBills)); },
      toggle(id, checked) { sikasSelectDetailBill(id, checked); }
    }
  };

  const interactive = 'input, button, a, select, textarea, label, [contenteditable], .btn-aksi-tabel, .btn-aksi-siswa';
  let press = null;
  let suppressClick = null;

  function getRow(event) {
    if (event.target.closest(interactive)) return null;
    return event.target.closest('.select-row-target');
  }

  function toggleRow(row) {
    const {type, id} = row.dataset;
    const entry = selectionRegistry[type];
    if (!entry) return;
    const key = type === 'jadwal' ? Number(id) : id;
    const selected = !entry.getSet().has(key);
    entry.toggle(id, selected);
    row.setAttribute('aria-selected', String(selected));
  }

  function cancelPress() {
    if (press) clearTimeout(press.timer);
    press = null;
  }

  document.addEventListener('pointerdown', event => {
    cancelPress();
    suppressClick = null;
    if (!event.isPrimary || event.button !== 0) return;
    if (innerWidth >= 768 && event.pointerType !== 'touch') return;
    const row = getRow(event);
    if (!row || !selectionRegistry[row.dataset.type]) return;
    const {clientX: x, clientY: y, pointerId} = event;
    press = {x, y, pointerId, timer: setTimeout(() => {
      if (!row.isConnected) return;
      suppressClick = row;
      toggleRow(row);
      navigator.vibrate?.(18);
    }, 500)};
  }, {passive: true});

  document.addEventListener('pointermove', event => {
    if (press?.pointerId !== event.pointerId) return;
    if (Math.abs(event.clientX - press.x) > 8 || Math.abs(event.clientY - press.y) > 8) cancelPress();
  }, {passive: true});
  document.addEventListener('pointerup', cancelPress);
  document.addEventListener('pointercancel', cancelPress);
  document.addEventListener('scroll', cancelPress, {capture: true, passive: true});

  document.addEventListener('click', event => {
    const row = getRow(event);
    if (!row) return;
    if (row === suppressClick) {
      suppressClick = null;
      event.preventDefault();
      event.stopImmediatePropagation();
      return;
    }
    const entry = selectionRegistry[row.dataset.type];
    if (!entry) return;
    const mobile = innerWidth < 768 || event.pointerType === 'touch';
    if (mobile && !entry.getSet().size &&
        !event.target.closest('.avatar-badge-slot, .jadwal-mobile-card__number, .row-selection-hint')) return;
    if (document.getSelection()?.toString()) return;
    toggleRow(row);
  }, true);

  document.addEventListener('keydown', event => {
    if (event.key !== ' ' && event.key !== 'Enter') return;
    const row = event.target;
    if (!row.matches('.select-row-target')) return;
    event.preventDefault();
    toggleRow(row);
  });

  document.addEventListener('contextmenu', event => {
    if (innerWidth < 768 && getRow(event)) event.preventDefault();
  });
})();

// =====================================================
// GANTI PASSWORD - Siswa & Guru/Pengajar
// =====================================================

