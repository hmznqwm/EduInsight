// ===== PENDAFTARAN SISWA BARU (admin) =====
let pendaftarFilter = 'Menunggu';
let pendaftarSearch = '';
let pendaftarAllRows = [];
let pendaftarSelected = new Set();
let pendaftarPage = 1;
const PENDAFTAR_PAGE_SIZE = 10;
let pendaftarFilteredRows = [];

function pendaftarChangePage(delta) {
    pendaftarPage = Math.max(1, pendaftarPage + delta);
    renderPendaftarRows(pendaftarFilteredRows);
}

function loadPendaftaranSiswa() {
    const token = (typeof currentUser !== 'undefined' && currentUser) ? currentUser.token : (localStorage.getItem('absensiAppSession') ? '' : '');
    updateFilterButtons();
    showView('view-pendaftar');
    setActiveMenu('Pendaftaran Siswa');
    const tbody = document.getElementById('tbody-pendaftar');
    if (tbody) {
        tbody.innerHTML = '<tr class="pendaftar-mobile-state"><td colspan="10" class="p-10 text-center text-gray-400"><i class="fas fa-spinner fa-spin mr-2"></i>Memuat...</td></tr>';
    }
    siakadRun
        .withSuccessHandler(function(res) {
            if (!res || !res.success) {
                if (tbody) tbody.innerHTML = `<tr class="pendaftar-mobile-state"><td colspan="10" class="p-8 text-center text-red-500">${escapeHtml((res && res.message) || 'Gagal memuat data.')}</td></tr>`;
                return;
            }
            const rows = res.data || [];
            pendaftarAllRows = rows;
            const countMenunggu = rows.filter(r => r.status === 'Menunggu').length;
            const stat = document.getElementById('statPendaftarMenunggu');
            if (stat) stat.textContent = countMenunggu;
            document.getElementById('statPendaftarDiterima').textContent = rows.filter(r => r.status === 'Diterima').length;
            document.getElementById('statPendaftarDitolak').textContent = rows.filter(r => r.status === 'Ditolak').length;
            document.getElementById('statPendaftarTotal').textContent = rows.length;
            const filtered = pendaftarAllRows.filter(r => {
                const okStatus = !pendaftarFilter || r.status === pendaftarFilter;
                const q = pendaftarSearch.trim().toLowerCase();
                const okSearch = !q || ['nama', 'nisn', 'email', 'no_hp', 'kelas_minat'].some(k => String(r[k] || '').toLowerCase().includes(q));
                return okStatus && okSearch;
            });
            if (filtered.length === 0) {
                pendaftarFilteredRows = [];
                if (tbody) tbody.innerHTML = '<tr class="pendaftar-mobile-state"><td colspan="10" class="p-14 text-center"><div class="flex flex-col items-center gap-3"><i class="fas fa-user-plus text-5xl text-gray-200"></i><p class="font-semibold text-sm text-gray-400">Belum ada data pendaftar</p><p class="text-xs text-gray-300">Bagikan link formulir ke calon siswa baru</p></div></td></tr>';
                const pfFooter = document.getElementById('footer-pendaftar');
                const pfInfo = document.getElementById('info-pendaftar');
                const pfPrev = document.getElementById('btn-prev-pendaftar');
                const pfNext = document.getElementById('btn-next-pendaftar');
                if (pfFooter) pfFooter.classList.remove('hidden');
                if (pfInfo) pfInfo.textContent = '0 dari 0';
                if (pfPrev) pfPrev.disabled = true;
                if (pfNext) pfNext.disabled = true;
                return;
            }
            pendaftarFilteredRows = filtered;
            renderPendaftarRows(filtered);
        })
        .withFailureHandler(function(err) {
            if (tbody) tbody.innerHTML = `<tr class="pendaftar-mobile-state"><td colspan="10" class="p-8 text-center text-red-500"><i class="fas fa-exclamation-circle mr-1"></i>${escapeHtml((err && err.message) || 'Terjadi kesalahan server.')}</td></tr>`;
        })
        .getPendaftarList(token, '');
}

function renderPendaftarRows(rows) {
    const tbody = document.getElementById('tbody-pendaftar');
    if (!tbody) return;
    pendaftarFilteredRows = rows;
    const totalPages = Math.max(1, Math.ceil(rows.length / PENDAFTAR_PAGE_SIZE));
    if (pendaftarPage > totalPages) pendaftarPage = totalPages;
    const startIdx = (pendaftarPage - 1) * PENDAFTAR_PAGE_SIZE;
    const pagedRows = rows.slice(startIdx, startIdx + PENDAFTAR_PAGE_SIZE);
    const footerEl = document.getElementById('footer-pendaftar');
    if (footerEl) {
        footerEl.classList.remove('hidden');
        const infoEl = document.getElementById('info-pendaftar');
        const prevBtn = document.getElementById('btn-prev-pendaftar');
        const nextBtn = document.getElementById('btn-next-pendaftar');
        if (infoEl) infoEl.textContent = (startIdx + 1) + '–' + (startIdx + pagedRows.length) + ' dari ' + rows.length;
        if (prevBtn) prevBtn.disabled = pendaftarPage <= 1;
        if (nextBtn) nextBtn.disabled = pendaftarPage >= totalPages;
    }
    tbody.innerHTML = pagedRows.map((r, idx) => {
        const isSelected = pendaftarSelected.has(String(r.id));
        const initial = escapeHtml(String(r.nama || '?').replace(/^\[Demo\]\s*/i, '').charAt(0).toUpperCase() || '?');
        const pid = Number(r.id) || 0;
        return `
        <tr class="${idx % 2 === 0 ? 'bg-white' : 'bg-gray-50/30'} hover:bg-blue-50/20 transition-colors select-row-target mobile-pendaftar-card ${isSelected ? 'bg-blue-50/60 selected-row' : ''}" tabindex="0" data-id="${escapeHtml(r.id)}" data-type="pendaftar">
            <td class="p-3 text-center hidden md:table-cell"><input type="checkbox" hidden tabindex="-1" class="pf-check accent-[#14532d] w-3.5 h-3.5 cursor-pointer" value="${escapeHtml(r.id)}" ${isSelected ? 'checked' : ''} onchange="pendaftarUpdateSelection()"></td>
            <td class="p-2 text-center text-gray-400 text-[10px] sm:text-xs font-semibold">${startIdx + idx + 1}</td>
            <td class="pendaftar-identity p-2 sm:p-3 min-w-0">
                <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                    <div class="relative shrink-0 avatar-badge-slot">
                        <div class="pendaftar-avatar w-8 h-8 sm:w-9 sm:h-9 rounded-full flex items-center justify-center text-xs font-bold" data-initial="${initial}">
                            ${isSelected ? '<i class="fas fa-check text-[11px]"></i>' : initial}
                        </div>
                    </div>
                    <div class="min-w-0">
                        <div class="pendaftar-name font-bold text-gray-900 text-xs">${escapeHtml(r.nama || '-')}</div>
                        <div class="text-xs text-gray-500 mt-0.5 break-words">NISN ${escapeHtml(r.nisn || '-')}</div>
                    </div>
                </div>
            </td>
            <td class="p-3 text-xs text-gray-600 font-medium hidden sm:table-cell">${escapeHtml(r.no_hp || '-')}</td>
            <td class="p-3 text-center hidden sm:table-cell">
                <span class="inline-block px-2 py-0.5 bg-[#e8f1e9] text-[#434343] rounded-md text-[10px] font-bold">${escapeHtml(r.assigned_kelas || (r.status === 'Menunggu' ? 'Belum ditentukan' : '-'))}</span>
            </td>
            <td class="pendaftar-actions p-2 sm:p-3 text-center">
                <div class="flex flex-col sm:flex-row justify-center items-stretch gap-1 sm:gap-1.5">
                    <button type="button" onclick="viewPendaftarById(${pid})" class="record-action-button px-2 sm:px-2.5 py-1 rounded-lg text-xs font-semibold transition"><i class="fas fa-eye" aria-hidden="true"></i> Lihat detail</button>
                    ${r.status === 'Menunggu' ? `
                    <button type="button" onclick="bukaModalTerimaById(${pid})" class="record-action-button px-2 sm:px-2.5 py-1 rounded-lg text-xs font-semibold transition"><i class="fas fa-check" aria-hidden="true"></i> Terima</button>
                    ` : ''}
                </div>
            </td>
        </tr>`;
    }).join('');
    pendaftarSyncSelection();
}


function filterPendaftar(status) {
    pendaftarFilter = status;
    pendaftarPage = 1;
    updateFilterButtons();
    loadPendaftaranSiswa();
}

function searchPendaftar(q) {
    pendaftarSearch = q;
    pendaftarPage = 1;
    const filtered = pendaftarAllRows.filter(r => {
        const okStatus = !pendaftarFilter || r.status === pendaftarFilter;
        const s = pendaftarSearch.trim().toLowerCase();
        const okSearch = !s || ['nama', 'nisn', 'email', 'no_hp', 'kelas_minat'].some(k => String(r[k] || '').toLowerCase().includes(s));
        return okStatus && okSearch;
    });
    if (filtered.length === 0) {
        pendaftarFilteredRows = [];
        const tbody = document.getElementById('tbody-pendaftar');
        if (tbody) tbody.innerHTML = '<tr class="pendaftar-mobile-state"><td colspan="10" class="p-14 text-center"><div class="flex flex-col items-center gap-3"><i class="fas fa-search text-5xl text-gray-200"></i><p class="font-semibold text-sm text-gray-400">Pendaftar tidak ditemukan</p><p class="text-xs text-gray-300">Coba kata kunci lain</p></div></td></tr>';
        const pfFooter = document.getElementById('footer-pendaftar');
        if (pfFooter) pfFooter.classList.add('hidden');
        return;
    }
    renderPendaftarRows(filtered);
}

function updateFilterButtons() {
    const el = document.getElementById('pfDropdown');
    if (el) el.value = pendaftarFilter || '';
}

// ---------- Seleksi Massal ----------
function pendaftarUpdateSelection() {
    pendaftarSelected = new Set();
    const rows = [...document.querySelectorAll('.pf-check')];
    rows.forEach(cb => {
        if (cb.checked) pendaftarSelected.add(String(cb.value));
        const row = cb.closest('tr');
        row.classList.toggle('selected-row', cb.checked);
        row.setAttribute('aria-selected', String(cb.checked));
        const avatar = row.querySelector('.avatar-badge-slot > div');
        if (!avatar) return;
        if (cb.checked) avatar.innerHTML = '<i class="fas fa-check text-[11px]"></i>';
        else avatar.textContent = avatar.dataset.initial || '';
    });
    const selectAll = document.getElementById('pfCheckAll');
    syncSelectAllIndicator(selectAll, rows);
    const bar = document.getElementById('pendaftarBulkBar');
    const count = document.getElementById('pendaftarSelectedCount');
    if (count) count.textContent = pendaftarSelected.size;
    if (bar) {
        if (pendaftarSelected.size === 0) {
            bar.classList.add('hidden');
            bar.classList.remove('flex');
        } else {
            bar.classList.remove('hidden');
            bar.classList.add('flex');
        }
    }
}

function pendaftarToggleAll(el) {
    document.querySelectorAll('.pf-check').forEach(cb => { cb.checked = el.checked; });
    pendaftarUpdateSelection();
}

function pendaftarClearSelection() {
    pendaftarSelected.clear();
    document.querySelectorAll('.pf-check').forEach(cb => { cb.checked = false; });
    const all = document.getElementById('pfCheckAll');
    if (all) all.checked = false;
    pendaftarUpdateSelection();
}

function pendaftarMasal(status) {
    if (pendaftarSelected.size === 0) { pendaftarUpdateSelection(); return; }
    const ids = Array.from(pendaftarSelected);
    const tipe = status === 'Diterima' ? 'Terima' : 'Tolak';
    Swal.fire({
        title: tipe + ' ' + ids.length + ' Pendaftar?',
        html: status === 'Diterima'
            ? 'Data terpilih akan dibuat sebagai <b>siswa baru</b> (akun login otomatis).'
            : 'Pendaftaran terpilih akan <b>ditolak</b>.',
        icon: status === 'Diterima' ? 'question' : 'warning',
        showCancelButton: true,
        confirmButtonText: '<i class="fas fa-check"></i> Ya, ' + tipe,
        cancelButtonText: 'Batal',
        confirmButtonColor: status === 'Diterima' ? '#059669' : '#dc2626',
        reverseButtons: true
    }).then(result => {
        if (!result.isConfirmed) return;
        const token = (typeof currentUser !== 'undefined' && currentUser) ? currentUser.token : (localStorage.getItem('absensiAppSession') ? '' : '');
        showLoading();
        siakadRun
            .withSuccessHandler(function(res) {
                hideLoading();
                showAlert(res && res.success ? 'success' : 'error', (res && res.message) || 'Gagal');
                if (res && res.success) { pendaftarClearSelection(); loadPendaftaranSiswa(); }
            })
            .withFailureHandler(function(err) {
                hideLoading();
                showAlert('error', 'Gagal server: ' + (err && err.message));
            })
            .setStatusPendaftarMasal(token, ids, status);
    });
}

function pendaftarHapusMasal() {
    if (pendaftarSelected.size === 0) { pendaftarUpdateSelection(); return; }
    const ids = Array.from(pendaftarSelected);
    Swal.fire({
        title: 'Hapus ' + ids.length + ' Pendaftar?',
        html: 'Data pendaftaran terpilih akan <b>dihapus permanen</b>.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#dc2626',
        reverseButtons: true
    }).then(result => {
        if (!result.isConfirmed) return;
        const token = (typeof currentUser !== 'undefined' && currentUser) ? currentUser.token : (localStorage.getItem('absensiAppSession') ? '' : '');
        showLoading();
        siakadRun
            .withSuccessHandler(function(res) {
                hideLoading();
                showAlert(res && res.success ? 'success' : 'error', (res && res.message) || 'Gagal');
                if (res && res.success) { pendaftarClearSelection(); loadPendaftaranSiswa(); }
            })
            .withFailureHandler(function(err) {
                hideLoading();
                showAlert('error', 'Gagal server: ' + (err && err.message));
            })
            .hapusPendaftarMasal(token, ids);
    });
}

// Dipakai oleh mode-pilih tekan-tahan (long press) di HP -- lihat ui-fixes.js
function togglePendaftarRow(id, checked) {
    const cb = document.querySelector('.pf-check[value="' + id + '"]');
    if (cb) cb.checked = checked;
    pendaftarUpdateSelection();
}

function pendaftarSyncSelection() {
    pendaftarSelected.forEach(id => {
        const cb = document.querySelector('.pf-check[value="' + id + '"]');
        if (cb) cb.checked = true;
    });
    pendaftarUpdateSelection();
}

function viewPendaftarById(id) {
    const p = (pendaftarAllRows || []).find(x => Number(x.id) === Number(id));
    if (p) viewPendaftar(p);
}
function setStatusPendaftarById(id, status) {
    const p = (pendaftarAllRows || []).find(x => Number(x.id) === Number(id));
    setStatusPendaftar(id, status, p ? p.nama : '');
}
function bukaModalTerimaById(id) {
    const p = (pendaftarAllRows || []).find(x => Number(x.id) === Number(id));
    if (p) bukaModalTerima(p);
}

function viewPendaftar(p) {
    const row = (lbl, val, isRawHtml = false) => `
        <div class="flex items-center justify-between gap-3 px-3 py-1.5">
            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wide shrink-0">${escapeHtml(lbl)}</span>
            <span class="text-xs font-bold text-gray-800 text-right break-words min-w-0">${isRawHtml ? (val || '-') : (escapeHtml(val) || '-')}</span>
        </div>`;
    const section = (icon, title, bodyRows) => `
        <div class="rounded-xl border border-gray-200 overflow-hidden bg-white">
            <div class="px-3 py-2 bg-gray-50 border-b border-gray-100 flex items-center gap-1.5">
                <i class="fas ${icon} text-[#434343] text-[10px]"></i>
                <span class="text-[10px] font-extrabold text-[#313131] uppercase tracking-wider">${escapeHtml(title)}</span>
            </div>
            <div class="divide-y divide-gray-50">${bodyRows}</div>
        </div>`;
    const berkasRaw = String(p.berkas || '').trim();
    const berkasSafeUrl = /^(uploads\/|https?:\/\/)/i.test(berkasRaw) ? escapeHtml(berkasRaw) : '#';
    const pid = Number(p.id) || 0;
    showModal(`
            <div class="pendaftar-modal-header px-4 py-3 bg-gradient-to-r from-[#14532d] to-[#123c25] flex justify-between items-start gap-2 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-lg bg-white/15 flex items-center justify-center ring-1 ring-white/20 shrink-0"><i class="fas fa-user-graduate text-white text-sm"></i></div>
                    <div class="min-w-0">
                        <h3 class="text-sm font-extrabold text-white break-words">${escapeHtml(p.nama)}</h3>
                        <p class="text-xs text-white/75 flex flex-wrap items-center gap-1.5">Daftar ${escapeHtml(p.created_at || '-')}</p>
                    </div>
                </div>
                <button type="button" aria-label="Tutup detail pendaftar" onclick="closeModal()" class="shrink-0 text-white hover:text-white p-2.5 rounded-lg hover:bg-white/10 transition"><i class="fas fa-times" aria-hidden="true"></i></button>
            </div>
            <div class="p-3 grid grid-cols-1 sm:grid-cols-2 gap-3 overflow-y-auto">
                ${section('fa-id-card', 'Data Pendaftaran', `
                    ${row('NISN', p.nisn)}
                    ${row('Kelas Penempatan', p.assigned_kelas || 'Belum ditentukan')}
                    ${row('Kelas Ditentukan', p.assigned_kelas ? `<span class="font-bold text-emerald-700">${escapeHtml(p.assigned_kelas)}</span>` : '-', true)}
                `)}
                ${section('fa-user', 'Data Pribadi', `
                    ${row('Jenis Kelamin', p.jenis_kelamin)}
                    ${row('Tempat / Tgl Lahir', (p.tempat_lahir || '') + (p.tanggal_lahir ? ' / ' + p.tanggal_lahir : ''))}
                    ${row('Agama', p.agama)}
                `)}
                ${section('fa-users', 'Orang Tua & Kontak', `
                    ${row('Nama Ayah', p.nama_ayah)}
                    ${row('Nama Ibu', p.nama_ibu)}
                    ${row('No. HP', p.no_hp)}
                    ${row('Email', p.email)}
                `)}
                ${section('fa-map-marker-alt', 'Alamat', `
                    <div class="px-3 py-2 text-xs text-gray-700 leading-relaxed font-medium break-words whitespace-pre-line">${escapeHtml(p.alamat) || '-'}</div>
                `)}
            </div>
            ${p.berkas ? `
            <div class="px-3 pb-3">
                <div class="p-2 bg-[#e8f1e9]/60 border border-[#d4e4d7] rounded-xl flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <div class="w-7 h-7 rounded-lg bg-white flex items-center justify-center text-[#434343] shrink-0 shadow-sm text-xs"><i class="fas fa-paperclip"></i></div>
                        <p class="text-[11px] font-bold text-[#313131] truncate">${escapeHtml(berkasRaw.split('/').pop())}</p>
                    </div>
                    <a href="${berkasSafeUrl}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 bg-[#14532d] hover:bg-[#123c25] text-white text-[10px] font-bold px-2.5 py-1.5 rounded-lg transition shrink-0"><i class="fas fa-download text-[9px]"></i> Lihat</a>
                </div>
            </div>` : ''}
            ${p.status === 'Menunggu' ? `
            <div class="px-4 pb-3 pt-2.5 border-t border-gray-100 bg-gray-50 grid grid-cols-2 gap-2 shrink-0">
                <button onclick="closeModal(); setStatusPendaftarById(${pid}, 'Ditolak')" class="w-full inline-flex items-center justify-center gap-1.5 bg-rose-600 hover:bg-rose-700 text-white font-bold px-3.5 py-2.5 rounded-lg transition text-xs"><i class="fas fa-times"></i> Tolak</button>
                <button onclick="closeModal(); bukaModalTerimaById(${pid})" class="w-full inline-flex items-center justify-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-3.5 py-2.5 rounded-lg transition text-xs"><i class="fas fa-check"></i> Terima</button>
            </div>` : ''}
    `, 'max-w-2xl');
}

function setStatusPendaftar(id, status, nama) {
    const token = (typeof currentUser !== 'undefined' && currentUser) ? currentUser.token : (localStorage.getItem('absensiAppSession') ? '' : '');
    const safeNama = escapeHtml(nama);
    Swal.fire({
        title: status === 'Diterima' ? 'Terima Pendaftar?' : 'Tolak Pendaftar?',
        html: status === 'Diterima'
            ? `Data <b>${safeNama}</b> akan dibuat sebagai <b>siswa baru</b> (akun login otomatis).`
            : `Pendaftaran <b>${safeNama}</b> akan ditolak.`,
        icon: status === 'Diterima' ? 'question' : 'warning',
        showCancelButton: true,
        confirmButtonText: status === 'Diterima' ? '<i class="fas fa-check"></i> Ya, Terima' : '<i class="fas fa-times"></i> Ya, Tolak',
        cancelButtonText: 'Batal',
        confirmButtonColor: status === 'Diterima' ? '#059669' : '#dc2626',
        reverseButtons: true
    }).then(result => {
        if (!result.isConfirmed) return;
        showLoading();
        siakadRun
            .withSuccessHandler(function(res) {
                hideLoading();
                if (res && res.success) {
                    showAlert('success', res.message);
                    loadPendaftaranSiswa();
                } else {
                    showAlert('error', (res && res.message) || 'Gagal');
                }
            })
            .withFailureHandler(function(err) {
                hideLoading();
                showAlert('error', 'Gagal server: ' + (err && err.message));
            })
            .setStatusPendaftar(token, id, status);
    });
}

function hapusPendaftar(id, nama) {
    const token = (typeof currentUser !== 'undefined' && currentUser) ? currentUser.token : (localStorage.getItem('absensiAppSession') ? '' : '');
    Swal.fire({
        title: 'Hapus Data Pendaftar?',
        html: `Data pendaftaran <b>${escapeHtml(nama)}</b> akan dihapus permanen.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#dc2626',
        reverseButtons: true
    }).then(result => {
        if (!result.isConfirmed) return;
        showLoading();
        siakadRun
            .withSuccessHandler(function(res) {
                hideLoading();
                showAlert(res && res.success ? 'success' : 'error', (res && res.message) || 'Gagal');
                if (res && res.success) loadPendaftaranSiswa();
            })
            .withFailureHandler(function(err) {
                hideLoading();
                showAlert('error', 'Gagal server: ' + (err && err.message));
            })
            .hapusPendaftar(token, id);
    });
}

// ─── MODAL TENTUKAN KELAS & TERIMA PENDAFTAR ───
function bukaModalTerima(p) {
    const token = (typeof currentUser !== 'undefined' && currentUser) ? currentUser.token : (localStorage.getItem('absensiAppSession') ? '' : '');
    fetch('api.php?action=getKelasList', {
        headers: token ? { 'Authorization': 'Bearer ' + token } : {}
    })
        .then(r => r.json())
        .then(json => {
            const kelasList = (json && Array.isArray(json.data)) ? json.data.map(k => k.nama || k) : [];
            const defaultKelas = p.assigned_kelas || '';
            const opts = kelasList.map(k =>
                `<option value="${escapeHtml(k)}" ${defaultKelas === k ? 'selected' : ''}>${escapeHtml(k)}</option>`
            ).join('');
            const pid = Number(p.id) || 0;
            showModal(`
                <div class="px-6 py-5 bg-gradient-to-r from-[#14532d] to-[#123c25] flex justify-between items-center">
                    <div>
                        <h3 class="text-base font-extrabold text-white">Tentukan Kelas</h3>
                        <p class="text-[11px] text-[#bcbcbc]">${escapeHtml(p.nama)}</p>
                    </div>
                    <button onclick="closeModal()" class="text-white/60 hover:text-white p-2 rounded-xl hover:bg-white/10 transition"><i class="fas fa-times"></i></button>
                </div>
                <div class="p-6">
                    <div class="mb-5">
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">
                            <i class="fas fa-door-open mr-1 text-[#434343]"></i>Tempatkan ke Kelas
                        </label>
                        <div class="relative">
                            <select id="modalKelasSelect" class="w-full pl-4 pr-10 py-3 rounded-xl border-2 border-gray-200 focus:border-[#14532d] focus:outline-none text-sm font-bold text-gray-800 bg-white appearance-none transition">
                                <option value="">— Pilih Kelas —</option>
                                ${opts}
                            </select>
                            <i class="fas fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none"></i>
                        </div>
                        ${kelasList.length === 0
                            ? '<p class="text-[11px] text-rose-500 mt-2"><i class="fas fa-exclamation-triangle mr-1"></i>Belum ada kelas. Buat dulu di menu <b>Manajemen Kelas</b>.</p>'
                            : '<p class="text-[11px] text-gray-400 mt-2">Kelas dikelola di menu <b>Manajemen Kelas</b>. Pilih kelas penempatan untuk siswa ini.</p>'
                        }
                    </div>
                    <div class="flex gap-3 pt-1">
                        <button onclick="closeModal()" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-3 rounded-xl transition text-sm">Batal</button>
                        <button data-pid="${pid}" data-nama="${escapeHtml(p.nama || '')}" onclick="konfirmasiTerima(this.dataset.pid, this.dataset.nama)" class="flex-1 bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-3 rounded-xl transition text-sm shadow-sm">
                            <i class="fas fa-check mr-1"></i> Terima & Masukkan
                        </button>
                    </div>
                </div>`, 'max-w-md');
        })
        .catch(() => { showAlert('error', 'Gagal memuat daftar kelas. Coba lagi.'); });
}

function konfirmasiTerima(id, nama) {
    const token = (typeof currentUser !== 'undefined' && currentUser) ? currentUser.token : (localStorage.getItem('absensiAppSession') ? '' : '');
    const kelas = (document.getElementById('modalKelasSelect') || {}).value || '';
    if (!kelas) {
        showAlert('error', 'Pilih kelas terlebih dahulu sebelum menerima pendaftar.');
        return;
    }
    showLoading();
    siakadRun
        .withSuccessHandler(function(res1) {
            if (!res1 || !res1.success) {
                hideLoading();
                showAlert('error', (res1 && res1.message) || 'Gagal menyimpan kelas.');
                return;
            }
            siakadRun
                .withSuccessHandler(function(res2) {
                    hideLoading();
                    closeModal();
                    if (res2 && res2.success) {
                        showAlert('success', `${escapeHtml(nama)} diterima dan ditempatkan di kelas <b>${escapeHtml(kelas)}</b>.`);
                        loadPendaftaranSiswa();
                    } else {
                        showAlert('error', (res2 && res2.message) || 'Gagal menerima pendaftar.');
                    }
                })
                .withFailureHandler(function(err) { hideLoading(); showAlert('error', 'Gagal server: ' + (err && err.message)); })
                .setStatusPendaftar(token, id, 'Diterima');
        })
        .withFailureHandler(function(err) { hideLoading(); showAlert('error', 'Gagal server: ' + (err && err.message)); })
        .assignKelasPendaftar(token, id, kelas);
}
