function perizinanBadge(jenis) {
    const sakit = jenis === 'Sakit';
    return `<span class="pz-kind ${sakit ? 'pz-kind-sakit' : ''}"><i class="fas ${sakit ? 'fa-kit-medical' : 'fa-file-lines'}" aria-hidden="true"></i>${sakit ? 'Sakit' : 'Izin'}</span>`;
}

  const _PZ_PAGE_SIZE = 10;
  const _pzPager = {
    siswa:     { page: 1, rows: [], render: null },
    siswaGuru: { page: 1, rows: [], render: null },
    guru:      { page: 1, rows: [], render: null }
  };
  function pzChangePage(key, delta) {
    const st = _pzPager[key];
    if (!st || !st.render) return;
    st.page = Math.max(1, st.page + delta);
    st.render();
  }
  function _pzPaginate(key, rows, footerId, infoId, prevId, nextId) {
    const st = _pzPager[key];
    const total = rows.length;
    const footerEl = document.getElementById(footerId);
    if (total === 0) {
      if (footerEl) {
        footerEl.classList.remove('hidden');
        const infoEl = document.getElementById(infoId);
        const prevBtn = document.getElementById(prevId);
        const nextBtn = document.getElementById(nextId);
        if (infoEl) infoEl.textContent = '0 dari 0';
        if (prevBtn) prevBtn.disabled = true;
        if (nextBtn) nextBtn.disabled = true;
      }
      return { startIdx: 0, paged: [] };
    }
    const totalPages = Math.max(1, Math.ceil(total / _PZ_PAGE_SIZE));
    if (st.page > totalPages) st.page = totalPages;
    const startIdx = (st.page - 1) * _PZ_PAGE_SIZE;
    const paged = rows.slice(startIdx, startIdx + _PZ_PAGE_SIZE);
    if (footerEl) {
      footerEl.classList.remove('hidden');
      const infoEl = document.getElementById(infoId);
      const prevBtn = document.getElementById(prevId);
      const nextBtn = document.getElementById(nextId);
      if (infoEl) infoEl.textContent = (startIdx + 1) + '–' + (startIdx + paged.length) + ' dari ' + total;
      if (prevBtn) prevBtn.disabled = st.page <= 1;
      if (nextBtn) nextBtn.disabled = st.page >= totalPages;
    }
    return { startIdx, paged };
  }

function _getAuthToken() {
    try {
      const s = localStorage.getItem('absensiAppSession');
      return s ? (JSON.parse(s).token || '') : '';
    } catch(e) { return ''; }
  }
  function _getCurrentUser() {
    try {
      const s = localStorage.getItem('absensiAppSession');
      return s ? JSON.parse(s) : {};
    } catch(e) { return {}; }
  }
  function _namaHariID(dateObj) {
    return ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'][dateObj.getDay()];
  }
  // Format tanggal singkat & konsisten (contoh: "30 Agu 2026") -- dipakai untuk
  // menampilkan pilihan tanggal di form Ajukan Izin (siswa & guru), supaya TIDAK
  // bergantung pada format tanggal bawaan OS/browser yang di sebagian device bisa
  // sangat panjang (mis. "Minggu, 30 Agustus 2026") dan meluber dari kotaknya.
  function _fmtTglSingkat(ymd) {
    if (!ymd) return '-';
    const d = new Date(ymd + 'T00:00:00');
    if (isNaN(d.getTime())) return ymd;
    const bulanShort = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    return `${String(d.getDate()).padStart(2,'0')} ${bulanShort[d.getMonth()]} ${d.getFullYear()}`;
  }
  function _updateIzinTanggalDisplay(inputId, displayId) {
    const input = document.getElementById(inputId);
    const display = document.getElementById(displayId);
    if (input && display) display.textContent = _fmtTglSingkat(input.value);
  }
  function _refreshOpsiMapelIzin(tanggalStr, kelas, selectEl, hariInfoEl) {
    if (!selectEl) return;
    const d = new Date(tanggalStr + 'T00:00');
    const namaHari = _namaHariID(d);
    if (hariInfoEl) hariInfoEl.textContent = namaHari;
    selectEl.innerHTML = '<option value="">⏳ Memuat jadwal...</option>';
    selectEl.disabled = true;
    siakadRun
      .withSuccessHandler(function(res) {
        selectEl.disabled = false;
        const jadwal = (res && res.success && res.data) ? res.data : [];
        let opsiMapel = '';
        if (jadwal.length > 0) {
          jadwal.forEach(j => {
            opsiMapel += `<option value="${j.mapel}">${j.mapel}${j.pengajar ? ' — ' + j.pengajar : ''}${j.jam_mulai ? ' ('+j.jam_mulai+'–'+j.jam_selesai+')' : ''}</option>`;
          });
        } else {
          opsiMapel = `<option value="Umum">Umum (tidak ada jadwal ${namaHari})</option>`;
        }
        selectEl.innerHTML = opsiMapel;
        if (hariInfoEl) hariInfoEl.textContent = namaHari;
      })
      .withFailureHandler(function() {
        selectEl.disabled = false;
        selectEl.innerHTML = '<option value="Umum">Umum (gagal memuat jadwal)</option>';
      })
      .getJadwalByHari(kelas, namaHari);
  }
  function openModalAjukanIzinSiswa() {
    const today = (typeof siakadTodayStr === 'function') ? siakadTodayStr() : new Date().toISOString().split('T')[0];
    const html = `
        <div class="bg-white dark:bg-gray-800 rounded-2xl overflow-hidden max-w-[460px] w-full shadow-lg flex flex-col max-h-[90vh] text-left">
          <div class="bg-[#123c25] dark:bg-gray-900 px-4 py-3.5 flex items-center gap-2.5 shrink-0">
            <div class="w-[34px] h-[34px] bg-white/20 rounded-[10px] flex items-center justify-center shrink-0">
              <i class="fas fa-hand-paper text-white text-sm"></i>
            </div>
            <div class="min-w-0">
              <h3 class="text-[15px] font-extrabold text-white m-0 whitespace-nowrap">Ajukan Izin / Sakit</h3>
              <p class="text-[10px] text-white/75 m-0 mt-0.5 whitespace-nowrap overflow-hidden text-ellipsis">Pengajuan izin kehadiran harian siswa</p>
            </div>
            <button onclick="Swal.close()" class="ml-auto bg-white/20 hover:bg-white/30 border-none text-white w-[30px] h-[30px] rounded-lg cursor-pointer text-base flex items-center justify-center shrink-0 transition">&times;</button>
          </div>
          <div class="p-4 flex flex-col gap-3 overflow-y-auto" style="-webkit-overflow-scrolling:touch;">
            <div>
              <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1.5">Tanggal Izin</label>
              <div class="relative">
                <div id="izinSiswaTanggalDisplay" class="w-full bg-gray-50 dark:bg-gray-700 border-[1.5px] border-gray-200 dark:border-gray-600 text-gray-800 dark:text-gray-200 text-[13px] font-semibold rounded-[10px] px-3 py-2.5 box-border flex items-center justify-between gap-2 whitespace-nowrap overflow-hidden">
                  <span id="izinSiswaTanggalText" class="overflow-hidden text-ellipsis">-</span>
                  <i class="fas fa-chevron-down text-[10px] text-gray-400 dark:text-gray-500 shrink-0"></i>
                </div>
                <input type="date" id="izinSiswaTanggal" value="${today}" max="${today}"
                  onchange="_updateIzinTanggalDisplay('izinSiswaTanggal','izinSiswaTanggalText')"
                  class="absolute inset-0 opacity-0 w-full h-full cursor-pointer box-border" autocomplete="off">
              </div>
            </div>
            <div>
              <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1.5">Jenis</label>
              <div class="grid grid-cols-2 gap-2">
                <label id="lblIzinSiswaIzin" class="flex items-center gap-2 bg-[#e8f1e9] dark:bg-blue-500/10 border-[1.5px] border-[#14532d] dark:border-blue-400 rounded-[10px] px-3 py-2.5 cursor-pointer transition-all">
                  <input type="radio" name="izinSiswaJenis" value="Izin" checked onchange="hlIzinLabel()" class="accent-[#14532d] dark:accent-blue-400 shrink-0" autocomplete="off">
                  <span class="text-[13px] font-bold text-gray-700 dark:text-gray-200">Izin</span>
                </label>
                <label id="lblIzinSiswaSakit" class="flex items-center gap-2 bg-gray-50 dark:bg-gray-700 border-[1.5px] border-gray-200 dark:border-gray-600 rounded-[10px] px-3 py-2.5 cursor-pointer transition-all">
                  <input type="radio" name="izinSiswaJenis" value="Sakit" onchange="hlIzinLabel()" class="accent-[#14532d] dark:accent-blue-400 shrink-0" autocomplete="off">
                  <span class="text-[13px] font-bold text-gray-700 dark:text-gray-200">Sakit</span>
                </label>
              </div>
            </div>
            <div>
              <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1.5">Keterangan <span class="text-gray-400 dark:text-gray-500 font-normal normal-case">(opsional)</span></label>
              <textarea id="izinSiswaKeterangan" rows="2" placeholder="Tulis alasan izin atau kondisi sakit..." class="w-full bg-gray-50 dark:bg-gray-700 border-[1.5px] border-gray-200 dark:border-gray-600 text-gray-800 dark:text-gray-200 text-[13px] rounded-[10px] px-3 py-2 outline-none resize-none box-border placeholder:text-gray-400 dark:placeholder:text-gray-500"></textarea>
            </div>
            <button onclick="submitAjukanIzinSiswa()" class="w-full bg-[#123c25] dark:bg-blue-600 hover:opacity-90 dark:hover:bg-blue-700 text-white text-sm font-bold py-3 rounded-xl border-none cursor-pointer shrink-0 transition">
              Kirim Pengajuan
            </button>
          </div>
        </div>`;
      Swal.fire({ html: html, showConfirmButton: false, background: 'transparent', customClass: { popup: 'siakad-plain-popup' }, showClass: { popup: 'animate__animated animate__fadeInDown animate__faster' } });
      setTimeout(function() {
        _updateIzinTanggalDisplay('izinSiswaTanggal', 'izinSiswaTanggalText');
      }, 150);
  }
  function hlIzinLabel() {
    const val = document.querySelector('input[name="izinSiswaJenis"]:checked')?.value;
    const lblI = document.getElementById('lblIzinSiswaIzin');
    const lblS = document.getElementById('lblIzinSiswaSakit');
    if (!lblI || !lblS) return;
    const ACTIVE = ['bg-[#e8f1e9]','dark:bg-blue-500/10','border-[#14532d]','dark:border-blue-400'];
    const INACTIVE = ['bg-gray-50','dark:bg-gray-700','border-gray-200','dark:border-gray-600'];
    function setActive(el, active) {
      el.classList.remove(...ACTIVE, ...INACTIVE);
      el.classList.add(...(active ? ACTIVE : INACTIVE));
    }
    setActive(lblI, val === 'Izin');
    setActive(lblS, val === 'Sakit');
  }
  function submitAjukanIzinSiswa() {
    const token = _getAuthToken();
    const tanggal = document.getElementById('izinSiswaTanggal')?.value;
    const mapel = 'Harian';
    const jenis = document.querySelector('input[name="izinSiswaJenis"]:checked')?.value;
    const keterangan = document.getElementById('izinSiswaKeterangan')?.value || '';
    if (!tanggal || !jenis) {
      Swal.showValidationMessage('Lengkapi tanggal dan jenis izin.');
      return;
    }
    siakadRun
      .withSuccessHandler(function(res) {
        if (res && res.success) {
          Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message, timer: 2500, showConfirmButton: false });
          loadPerizinanSiswaMilikSaya();
        } else {
          Swal.fire({ icon: 'error', title: 'Gagal', text: (res && res.message) || 'Terjadi kesalahan.' });
        }
      })
      .withFailureHandler(function(err) {
        Swal.fire({ icon: 'error', title: 'Error', text: err.message || 'Terjadi kesalahan server.' });
      })
      .ajukanIzinSiswa(token, tanggal, jenis, keterangan, mapel);
  }
  function loadPerizinanSiswaMilikSaya() {
    const token = _getAuthToken();
    const bulanEl = document.getElementById('filterPzSiswaBulan');
    if (bulanEl && !bulanEl.value) {
      const now = new Date();
      bulanEl.value = now.getFullYear() + '-' + String(now.getMonth()+1).padStart(2,'0');
    }
    const bulan = bulanEl?.value || '';
    const status = document.getElementById('filterPzSiswaStatus')?.value || '';
    const tbody = document.getElementById('tbody-perizinan-siswa');
    const emptyDiv = document.getElementById('perizinan-siswa-empty');
    if (tbody) tbody.innerHTML = '<tr><td colspan="7" style="padding:40px;text-align:center;color:#a8a8a8;"><i class="fas fa-spinner fa-spin" style="margin-right:8px;"></i>Memuat...</td></tr>';
    if (emptyDiv) emptyDiv.classList.add('hidden');
    siakadRun
      .withSuccessHandler(function(res) {
        if (!res || !res.success) {
          if (tbody) tbody.innerHTML = `<tr><td colspan="7" style="padding:30px;text-align:center;color:#ef4444;"><i class="fas fa-exclamation-circle" style="margin-right:6px;"></i>${(res && res.message) || 'Gagal memuat data.'}</td></tr>`;
          return;
        }
        const allData = res.allData || res.data || [];
        document.getElementById('statPzSiswaMenunggu').textContent  = allData.filter(r=>r.status==='Menunggu').length;
        document.getElementById('statPzSiswaDisetujui').textContent = allData.filter(r=>r.status==='Disetujui').length;
        document.getElementById('statPzSiswaDitolak').textContent   = allData.filter(r=>r.status==='Ditolak').length;
        let rows = res.data || [];
        if (status) rows = rows.filter(r => r.status === status);
        _pzPager.siswa.page = 1;
        _pzPager.siswa.rows = rows;
        const statusBadge = {
          'Menunggu':  `<span class="status-label" data-tone="pending"><i class="fas fa-hourglass-half" aria-hidden="true"></i><span>Menunggu</span></span>`,
          'Disetujui': `<span class="status-label" data-tone="positive"><i class="fas fa-check" aria-hidden="true"></i><span>Disetujui</span></span>`,
          'Ditolak':   `<span class="status-label" data-tone="negative"><i class="fas fa-times" aria-hidden="true"></i><span>Ditolak</span></span>`
        };
        const renderSiswaRows = () => {
          const cur = _pzPager.siswa.rows;
          if (cur.length === 0) {
            if (tbody) tbody.innerHTML = '';
            if (emptyDiv) emptyDiv.classList.remove('hidden');
            _pzPaginate('siswa', cur, 'footer-perizinan-siswa', 'info-perizinan-siswa', 'btn-prev-perizinan-siswa', 'btn-next-perizinan-siswa');
            return;
          }
          if (emptyDiv) emptyDiv.classList.add('hidden');
          const { startIdx, paged } = _pzPaginate('siswa', cur, 'footer-perizinan-siswa', 'info-perizinan-siswa', 'btn-prev-perizinan-siswa', 'btn-next-perizinan-siswa');
          if (tbody) tbody.innerHTML = paged.map((r, idx) => `
          <tr class="pz-record border-b border-gray-100 hover:bg-gray-50/50 transition">
            <td data-field="skip" class="px-4 py-3 text-center text-gray-400 text-xs font-medium">${startIdx + idx + 1}</td>
            <td data-label="Tanggal" class="px-4 py-3 font-semibold text-gray-800 whitespace-nowrap">${r.tanggalIzin}</td>
            <td data-field="title" class="px-4 py-3 text-gray-700"><span class="pz-record-name">${escapeHtml(r.mapel || '-')}</span></td>
            <td data-label="Jenis" class="px-4 py-3">
              ${r.jenis === 'Sakit'
                ? '<span class="inline-flex items-center bg-amber-50 text-amber-700 text-xs font-bold px-2.5 py-1 rounded-full border border-amber-200/50">Sakit</span>'
                : '<span class="inline-flex items-center bg-[#e8f1e9] text-[#313131] text-xs font-bold px-2.5 py-1 rounded-full border border-[#bed2c4]/50">Izin</span>'}
            </td>
            <td data-field="wide" data-label="Keterangan" class="px-4 py-3 text-gray-500 text-xs max-w-xs truncate" title="${escapeHtml(r.keterangan || '')}">${escapeHtml(r.keterangan || '—')}</td>
            <td data-label="Status" class="px-4 py-3">${statusBadge[r.status] || r.status}</td>
            <td data-field="wide" data-label="Catatan" class="px-4 py-3 text-gray-500 text-xs max-w-xs truncate" title="${r.catatanGuru || ''}">${r.catatanGuru || '<span class="text-gray-300">—</span>'}</td>
          </tr>`).join('');
        };
        _pzPager.siswa.render = renderSiswaRows;
        renderSiswaRows();
      })
      .withFailureHandler(function(err) {
        if (tbody) tbody.innerHTML = `<tr><td colspan="7" class="p-8 text-center text-red-500"><i class="fas fa-exclamation-circle mr-1"></i>${(err && err.message) || 'Terjadi kesalahan server.'}</td></tr>`;
      })
      .getPerizinanSiswaMilikSaya(token, bulan);
  }
  function loadPerizinanSiswaUntukGuru() {
    const token = _getAuthToken();
    const bulanSGEl = document.getElementById('filterPzSGBulan');
    if (bulanSGEl && !bulanSGEl.value) {
      const now = new Date();
      bulanSGEl.value = now.getFullYear() + '-' + String(now.getMonth()+1).padStart(2,'0');
    }
    const bulan  = bulanSGEl?.value || '';
    const status = document.getElementById('filterPzSGStatus')?.value || '';
    const kelas  = document.getElementById('filterPzSGKelas')?.value || '';
    const tbody  = document.getElementById('tbody-perizinan-siswa-guru');
    const emptyDiv = document.getElementById('perizinan-siswa-guru-empty');
    if (tbody) tbody.innerHTML = '<tr><td colspan="7" class="p-10 text-center text-gray-400"><i class="fas fa-spinner fa-spin mr-2"></i>Memuat...</td></tr>';
    if (emptyDiv) emptyDiv.classList.add('hidden');
    siakadRun
      .withSuccessHandler(function(res) {
        if (!res || !res.success) {
          if (tbody) tbody.innerHTML = `<tr><td colspan="7" class="p-8 text-center text-red-500">${(res && res.message) || 'Gagal memuat data.'}</td></tr>`;
          return;
        }
        const all = res.allData || res.data || [];
        const menungguCount = all.filter(r=>r.status==='Menunggu').length;
        document.getElementById('statPzSGMenunggu').textContent  = menungguCount;
        document.getElementById('statPzSGDisetujui').textContent = all.filter(r=>r.status==='Disetujui').length;
        document.getElementById('statPzSGDitolak').textContent   = all.filter(r=>r.status==='Ditolak').length;
        const badge = document.getElementById('badge-izin-siswa');
        if (badge) {
          if (menungguCount > 0) { badge.textContent = menungguCount > 99 ? '99+' : menungguCount; badge.style.display = 'inline-flex'; }
          else { badge.style.display = 'none'; }
        }
        let rows = res.data || [];
        // Auto-hide HANYA untuk admin: yang sudah Disetujui & tanggalnya terlewat.
        // Role guru/walikelas tetap melihat riwayat perizinan siswa.
        if (['admin', 'kepsek', 'sekretaris'].includes(_getCurrentUser().role) && !status) {
          const _now = new Date();
          const _today = _now.getFullYear() + '-' + String(_now.getMonth()+1).padStart(2,'0') + '-' + String(_now.getDate()).padStart(2,'0');
          rows = rows.filter(r => !(r.status === 'Disetujui' && String(r.tanggalIzin || '') < _today));
        }
        _pzPager.siswaGuru.page = 1;
        _pzPager.siswaGuru.rows = rows;
        const renderSiswaGuruRows = () => {
          const cur = _pzPager.siswaGuru.rows;
          if (cur.length === 0) {
            if (tbody) tbody.innerHTML = '';
            if (emptyDiv) emptyDiv.classList.remove('hidden');
            _pzPaginate('siswaGuru', cur, 'footer-perizinan-siswa-guru', 'info-perizinan-siswa-guru', 'btn-prev-perizinan-siswa-guru', 'btn-next-perizinan-siswa-guru');
            return;
          }
          if (emptyDiv) emptyDiv.classList.add('hidden');
          const { startIdx, paged } = _pzPaginate('siswaGuru', cur, 'footer-perizinan-siswa-guru', 'info-perizinan-siswa-guru', 'btn-prev-perizinan-siswa-guru', 'btn-next-perizinan-siswa-guru');
          if (tbody) tbody.innerHTML = paged.map((r, idx) => `
          <tr class="pz-record border-b border-gray-100 hover:bg-gray-50/50 transition">
            <td data-field="skip" class="px-4 py-3 text-center text-gray-400 text-xs font-medium">${startIdx + idx + 1}</td>
            <td data-label="Tanggal" class="px-4 py-3 text-xs font-bold text-gray-800 whitespace-nowrap">${r.tanggalIzin}</td>
            <td data-field="title" class="px-4 py-3 font-bold text-[13px] text-[#272727]"><div class="pz-identity"><span class="pz-person-icon" aria-hidden="true"><i class="fas fa-user-graduate"></i></span><span class="pz-record-name">${escapeHtml(r.namaSiswa || '-')}</span></div></td>
            <td data-label="Kelas / Mapel" class="px-4 py-3 text-xs text-gray-700"><div class="pz-kelas-mapel"><span class="font-semibold">${escapeHtml(r.kelas || '-')}</span><span>${escapeHtml(r.mapel || '-')}</span></div></td>
            <td data-label="Jenis" class="px-4 py-3">
              ${perizinanBadge(r.jenis)}
            </td>
            <td data-field="wide" data-label="Keterangan" class="px-4 py-3 text-gray-500 text-xs max-w-[220px] truncate" title="${escapeHtml(r.keterangan || '')}">${escapeHtml(r.keterangan || '—')}</td>
            <td data-field="actions" class="px-4 py-3 text-center">
              <div class="flex items-center justify-center gap-1.5 flex-nowrap">
                ${['admin', 'kepsek', 'sekretaris'].includes(_getCurrentUser().role) ? `
                  <button onclick="hapusPzSiswa(${r.rowId},${escapeHtml(JSON.stringify(r.namaSiswa || ''))})" class="record-action-button w-8 h-8 inline-flex items-center justify-center rounded-lg transition shrink-0" title="Hapus riwayat izin ini"><i class="fas fa-trash text-[11px]"></i><span class="pz-action-label">Hapus</span></button>
                ` : ''}
                ${r.status === 'Menunggu' ? `
                  <button type="button" onclick="updatePzSiswa(${r.rowId},'Ditolak')" title="Tolak" class="record-action-button w-8 h-8 inline-flex items-center justify-center rounded-lg transition shrink-0"><i class="fas fa-times text-[11px]"></i><span class="pz-action-label">Tolak</span></button>
                  <button type="button" onclick="updatePzSiswa(${r.rowId},'Disetujui')" title="Setujui" class="record-action-button w-8 h-8 inline-flex items-center justify-center rounded-lg transition shrink-0"><i class="fas fa-check text-[11px]"></i><span class="pz-action-label">Setujui</span></button>
                ` : ''}
              </div>
            </td>
          </tr>`).join('');
        };
        _pzPager.siswaGuru.render = renderSiswaGuruRows;
        renderSiswaGuruRows();
      })
      .withFailureHandler(function(err) {
        if (tbody) tbody.innerHTML = `<tr><td colspan="7" style="padding:30px;text-align:center;color:#ef4444;"><i class="fas fa-exclamation-circle" style="margin-right:6px;"></i>${(err && err.message) || 'Terjadi kesalahan server.'}</td></tr>`;
      })
      .getPerizinanSiswaList(token, status, bulan, kelas);
  }
  // ── Guru setujui / tolak perizinan siswa ──
  function updatePzSiswa(rowId, status) {
    const token = _getAuthToken();
    Swal.fire({
      title: status === 'Disetujui' ? 'Setujui Perizinan?' : 'Tolak Perizinan?',
      html: `<div style="margin-bottom:10px;font-size:13px;color:#797979;">Tambahkan catatan (opsional):</div>
             <textarea id="pzSiswaCatatan" rows="2" placeholder="Catatan untuk siswa..." style="width:100%;border:1.5px solid #e6eae7;border-radius:10px;padding:9px 12px;font-size:13px;resize:vertical;outline:none;box-sizing:border-box;"></textarea>`,
      showCancelButton: true,
      confirmButtonText: status === 'Disetujui' ? '<i class="fas fa-check"></i> Ya, Setujui' : '<i class="fas fa-times"></i> Ya, Tolak',
      cancelButtonText: 'Batal',
      confirmButtonColor: status === 'Disetujui' ? '#14532d' : '#dc2626',
      cancelButtonColor: '#6f7c73',
      reverseButtons: true
    }).then(result => {
      if (!result.isConfirmed) return;
      const catatan = document.getElementById('pzSiswaCatatan')?.value || '';
_pzShowLoading();
      siakadRun
        .withSuccessHandler(function(res) {
_pzHideLoading();
          if (res && res.success) {
            Swal.fire({ icon: 'success', title: 'Berhasil!', text: res.message, timer: 2000, showConfirmButton: false });
            loadPerizinanSiswaUntukGuru();
          } else {
            Swal.fire({ icon: 'error', title: 'Gagal', text: (res && res.message) || 'Terjadi kesalahan.' });
          }
        })
        .withFailureHandler(function(err) {
_pzHideLoading();
          Swal.fire({ icon: 'error', title: 'Error', text: (err && err.message) || 'Terjadi kesalahan.' });
        })
        .updateStatusPerizinanSiswa(token, rowId, status, catatan);
    });
  }
  // ── Admin: hapus riwayat perizinan siswa ──
  function hapusPzSiswa(rowId, namaSiswa) {
    const token = _getAuthToken();
    Swal.fire({
      title: 'Hapus Riwayat Izin?',
      html: `Riwayat izin <b>${namaSiswa}</b> akan dihapus permanen.<br><span style="font-size:12px;color:#797979;">Data absensi terkait tidak ikut terhapus.</span>`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus',
      cancelButtonText: 'Batal',
      confirmButtonColor: '#dc2626',
      cancelButtonColor: '#6f7c73',
      reverseButtons: true
    }).then(result => {
      if (!result.isConfirmed) return;
_pzShowLoading();
      siakadRun
        .withSuccessHandler(function(res) {
_pzHideLoading();
          if (res && res.success) {
            Swal.fire({ icon: 'success', title: 'Terhapus!', text: res.message, timer: 1800, showConfirmButton: false });
            loadPerizinanSiswaUntukGuru();
          } else {
            Swal.fire({ icon: 'error', title: 'Gagal', text: (res && res.message) || 'Terjadi kesalahan.' });
          }
        })
        .withFailureHandler(function(err) {
_pzHideLoading();
          Swal.fire({ icon: 'error', title: 'Error', text: (err && err.message) || 'Terjadi kesalahan.' });
        })
        .deletePerizinanSiswa(token, rowId);
    });
  }
  // ── Loader helper (wrapper — gunakan fungsi global dari JavaScript.html jika sudah ada) ──
  function _pzShowLoading() { if (typeof showLoading === 'function') { showLoading(); return; } const el = document.getElementById('loadingOverlay'); if (el) el.classList.remove('hidden'); }
  function _pzHideLoading() { if (typeof hideLoading === 'function') { hideLoading(); return; } const el = document.getElementById('loadingOverlay'); if (el) el.classList.add('hidden'); }
function openAjukanIzinGuruModal() {
    const now = new Date();
    const pad = n => String(n).padStart(2, '0');
    const todayVal = `${now.getFullYear()}-${pad(now.getMonth()+1)}-${pad(now.getDate())}`;
    showModal(`
    <div style="display:flex;flex-direction:column;max-height:90vh;">
        <button onclick="closeModal()" class="absolute top-3 right-3 text-gray-400 hover:text-gray-600 z-10"><i class="fas fa-times"></i></button>
        <div class="text-center pt-5 pb-3 shrink-0">
            <div class="w-12 h-12 bg-amber-100 text-amber-600 rounded-2xl flex items-center justify-center mx-auto mb-2 text-lg shadow-sm"><i class="fas fa-hand-paper"></i></div>
            <h3 class="font-bold text-base text-gray-800">Ajukan Izin</h3>
            <p class="text-xs text-gray-400 mt-0.5">Pilih tanggal dan jenis izin Anda.</p>
        </div>
        <form id="formAjukanIzinGuru" onsubmit="submitAjukanIzinGuru(event)" style="display:flex;flex-direction:column;min-height:0;" class="flex-1">
            <div class="px-5 overflow-y-auto" style="min-height:0;-webkit-overflow-scrolling:touch;">
                <label class="block mb-1 text-xs font-bold text-gray-500 uppercase">Tanggal Izin</label>
                <div class="relative mb-3">
                    <span class="absolute inset-y-0 left-3 flex items-center pointer-events-none text-amber-500 z-10"><i class="fas fa-calendar-day"></i></span>
                    <div id="izinGuruTanggalDisplay" class="w-full bg-gray-50 border border-gray-200 text-gray-900 text-sm font-semibold rounded-xl pl-9 pr-3 py-2.5 flex items-center justify-between gap-2 overflow-hidden whitespace-nowrap box-border">
                        <span id="izinGuruTanggalText" class="overflow-hidden text-ellipsis">-</span>
                        <i class="fas fa-chevron-down text-[10px] text-gray-400 shrink-0"></i>
                    </div>
                    <input type="date" name="tanggalIzin" id="izinGuruTanggal" value="${todayVal}" required
                        onchange="_updateIzinTanggalDisplay('izinGuruTanggal','izinGuruTanggalText')"
                        class="absolute inset-0 opacity-0 w-full h-full cursor-pointer box-border">
                </div>
                <label class="block mb-1 text-xs font-bold text-gray-500 uppercase">Jenis</label>
                <div class="grid grid-cols-2 gap-2 mb-3">
                    <label class="flex items-center justify-center gap-2 border-2 border-gray-200 rounded-xl py-2.5 px-2 cursor-pointer has-[:checked]:border-yellow-400 has-[:checked]:bg-yellow-50 transition">
                        <input type="radio" name="jenisIzin" value="Sakit" required class="accent-yellow-500">
                        <span class="text-sm font-bold text-gray-700"><i class="fas fa-procedures mr-1 text-yellow-500"></i> Sakit</span>
                    </label>
                    <label class="flex items-center justify-center gap-2 border-2 border-gray-200 rounded-xl py-2.5 px-2 cursor-pointer has-[:checked]:border-blue-400 has-[:checked]:bg-[#e8f1e9] transition">
                        <input type="radio" name="jenisIzin" value="Izin" required class="accent-blue-500">
                        <span class="text-sm font-bold text-gray-700"><i class="fas fa-envelope-open-text mr-1 text-blue-500"></i> Izin</span>
                    </label>
                </div>
                <label class="block mb-1 text-xs font-bold text-gray-500 uppercase">Keterangan (opsional)</label>
                <textarea name="keterangan" rows="2" placeholder="Contoh: Demam sejak semalam" class="w-full bg-gray-50 border border-gray-200 text-gray-900 text-sm rounded-lg focus:ring-amber-500 focus:border-amber-500 block p-2.5 transition-all mb-3" style="resize:none;"></textarea>
            </div>
            <div class="shrink-0 flex gap-3 px-5 py-3 border-t border-gray-100 bg-gray-50/80 rounded-b-2xl">
                <button type="button" onclick="closeModal()" class="flex-1 bg-white border border-gray-200 text-gray-600 py-2.5 rounded-xl font-bold hover:bg-gray-100 transition text-sm">Batal</button>
                <button type="submit" class="flex-1 bg-amber-500 hover:bg-amber-600 text-white py-2.5 rounded-xl font-bold shadow-lg transition transform active:scale-95 text-sm">Kirim</button>
            </div>
        </form>
    </div>`, 'max-w-sm');
}
function submitAjukanIzinGuru(e) {
    e.preventDefault();
    const form = e.target;
    const btn = form.querySelector('button[type="submit"]');
    const originalText = btn.innerHTML;
    const fd = new FormData(form);
    const tanggal = fd.get('tanggalIzin');
    const jenis = fd.get('jenisIzin');
    const keterangan = fd.get('keterangan') || '';
    if (!tanggal) { showAlert('error', 'Pilih tanggal izin terlebih dahulu'); return; }
    if (!jenis) { showAlert('error', 'Pilih jenis izin terlebih dahulu (Sakit/Izin)'); return; }
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-circle-notch fa-spin mr-2"></i> Mengirim...';
    const token = currentUser ? currentUser.token : null;
    siakadRun
        .withSuccessHandler(r => {
            if (r && r.success) {
                closeModal();
                showAlert('success', r.message);
                loadGuruDashboard();
            } else {
                btn.disabled = false; btn.innerHTML = originalText;
                showAlert('error', r ? r.message : 'Terjadi kesalahan tidak diketahui');
            }
        })
        .withFailureHandler(error => {
            btn.disabled = false; btn.innerHTML = originalText;
            showAlert('error', 'Gagal koneksi server: ' + error);
        })
        .ajukanIzinGuru(token, jenis, keterangan, tanggal);
}
    async function renderGuruChart(hadir, sakit, izin, alpa, belumAbsen, libur) {
        const ctx = document.getElementById('guruAttendanceChart');
        if (!ctx) return;
        await ensureLib('chartjs');
        if (guruChartInstance) {
            guruChartInstance.destroy();
        }
        if (typeof ChartDataLabels !== 'undefined') { Chart.register(ChartDataLabels); }
        guruChartInstance = new Chart(ctx, {
            type: 'bar', 
            data: {
                labels: ['Hadir', 'Sakit', 'Izin', 'Alpa', 'Belum Absen', 'Libur'],
                datasets: [{
                    label: 'Jumlah Siswa',
                    data: [hadir, sakit, izin, alpa, belumAbsen, libur || 0],
                    backgroundColor: [
                        '#21804a',
                        '#F59E0B',
                        '#21804a',
                        '#EF4444',
                        '#a0aba3',
                        '#d4e4d7'
                    ],
                    borderRadius: 6,
                    barPercentage: 0.6,
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }, 
                    datalabels: {
                        anchor: 'end',
                        align: 'top',
                        formatter: (value) => value > 0 ? value : '', 
                        font: { weight: 'bold', size: 11 },
                        color: _siakadChartColors().datalabelSoft
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { borderDash: [2, 4], color: _siakadChartColors().gridFaint },
                        ticks: { stepSize: 1 }
                    },
                    x: {
                        grid: { display: false }
                    }
                }
            }
        });
    }
    function animateValue(id, start, end, duration) {
        const obj = document.getElementById(id);
        if(!obj) return;
        let startTimestamp = null;
        const step = (timestamp) => {
            if (!startTimestamp) startTimestamp = timestamp;
            const progress = Math.min((timestamp - startTimestamp) / duration, 1);
            obj.innerHTML = Math.floor(progress * (end - start) + start);
            if (progress < 1) {
                window.requestAnimationFrame(step);
            }
        };
        window.requestAnimationFrame(step);
    }
    function loadSiswaDashboard() {
        stopAndBack(false);
        setActiveMenu('Dashboard');
        showView('view-siswa-dashboard');
        // Grafik rekap nilai di dashboard
        try {
            siakadRun
                .withSuccessHandler(function(res) {
                    if (res && res.success) {
                        nilaiDataFull = Array.isArray(res.data) ? res.data : [];
                        renderNilaiChart(nilaiDataFull);
                    }
                })
                .withFailureHandler(function() {})
                .getNilaiList(currentUser ? currentUser.token : '', '', '');
        } catch (e) {}
        try {
            const safeSetText = (id, text) => {
                const el = document.getElementById(id);
                if (el) el.textContent = text;
            };
            if (currentUser) {
                const firstName = currentUser.nama ? currentUser.nama.split(' ')[0] : 'Siswa';
                safeSetText('dashGreeting', firstName);
                safeSetText('profileNameSidebar', currentUser.nama);
                safeSetText('profileNisnSidebar', currentUser.nisn);
                // Alumni: tampilkan tahun lulus di kolom Kelas, ubah status
                if (currentUser.role === 'alumni') {
                    const tahunLulus = currentUser.tahunLulus || currentUser.tahun_lulus || '';
                    safeSetText('profileKelasSidebar', tahunLulus ? 'Lulus ' + tahunLulus : 'Alumni');
                    const elStatus = document.getElementById('profileStatusSidebar');
                    if (elStatus) {
                        elStatus.className = 'sd-pf-val';
                        elStatus.style.color = '#6f7c73';
                        elStatus.textContent = 'Alumni';
                    }
                    const elKelasLabel = document.querySelector('#view-siswa-dashboard .sd-pf-item:first-child .sd-pf-label');
                    if (elKelasLabel) elKelasLabel.textContent = 'Tahun Lulus';
                } else {
                    safeSetText('profileKelasSidebar', currentUser.kelas);
                    const elStatus = document.getElementById('profileStatusSidebar');
                    if (elStatus) {
                        elStatus.className = 'sd-pf-val val-active';
                        elStatus.style.color = '';
                        elStatus.textContent = 'Aktif';
                    }
                    const elKelasLabel = document.querySelector('#view-siswa-dashboard .sd-pf-item:first-child .sd-pf-label');
                    if (elKelasLabel) elKelasLabel.textContent = 'Kelas';
                }
            }
            const today = new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
            safeSetText('dashDate', today);
        } catch (e) {}
        // Alumni tidak memiliki jadwal/absensi aktif  sembunyikan section terkait
        if (currentUser && currentUser.role === 'alumni') {
            const elBadge = document.getElementById('dashStatusBadge');
            const elAlert = document.getElementById('alertBelumAbsen');
            const elScheduleWrap = document.querySelector('#view-siswa-dashboard .sd-schedule-wrap');
            if (elBadge) {
                elBadge.className = "sd-badge badge-done";
                elBadge.innerHTML = `<i class="fas fa-graduation-cap"></i> Alumni`;
            }
            if (elAlert) { elAlert.classList.add('hidden'); elAlert.classList.remove('flex'); }
            if (elScheduleWrap) elScheduleWrap.style.display = 'none';
            return;
        }
        // Tampilkan kembali schedule wrap jika role bukan alumni
        const elScheduleWrapSiswa = document.querySelector('#view-siswa-dashboard .sd-schedule-wrap');
        if (elScheduleWrapSiswa) elScheduleWrapSiswa.style.display = '';
        loadJadwalSiswaDashboard();
        siakadRun.withSuccessHandler(result => {
            hideLoading();
            try {
                const absensi = result && result.success ? result.data : null;
                const isLibur = result.isLibur; 
                const infoLibur = result.keteranganLibur;
                const elHero = document.getElementById('heroCard');
                const elBadge = document.getElementById('dashStatusBadge');
                const elValMasuk = document.getElementById('valMasuk');
                const elValPulang = document.getElementById('valPulang');
                const elAlert = document.getElementById('alertBelumAbsen');
                // heroCard stays dark always - no class swap needed
                if (isLibur) {
                    if (elBadge) {
                        elBadge.className = "sd-badge badge-holiday";
                        elBadge.innerHTML = `<i class="fas fa-umbrella-beach"></i> Hari Libur`;
                    }
                    if (elAlert) { elAlert.classList.add('hidden'); elAlert.classList.remove('flex'); }
                    return;
                }
                if (!absensi) {
                    if (elBadge) {
                        elBadge.className = "sd-badge badge-absent";
                        elBadge.innerHTML = `<i class="fas fa-circle" style="font-size:7px;"></i> Belum Absen`;
                    }
                } else {
                    if (elAlert) { elAlert.classList.add('hidden'); elAlert.classList.remove('flex'); }
                    if (!absensi.jamPulang) {
                        if (elBadge) {
                            elBadge.className = "sd-badge";
                            elBadge.innerHTML = `<i class="fas fa-clock"></i> Berlangsung`;
                        }
                    } else {
                        if (elBadge) {
                            elBadge.className = "sd-badge badge-done";
                            elBadge.innerHTML = `<i class="fas fa-check-circle"></i> Selesai`;
                        }
                    }
                }
            } catch (err) { console.error("Error rendering dashboard:", err); }
        }).withFailureHandler(error => {
            hideLoading();
            const elBadge = document.getElementById('dashStatusBadge');
            if (elBadge) {
                elBadge.className = "sd-badge badge-absent";
                elBadge.innerHTML = `<i class="fas fa-circle" style="font-size:7px;"></i> Belum Absen`;
            }
        }).getAbsensiToday(currentUser.nisn);
    }
    function loadJadwalSiswaDashboard() {
        const listEl = document.getElementById('jadwalSiswaList');
        const labelEl = document.getElementById('jadwalHariLabel');
        const countEl = document.getElementById('jadwalHariCount');
        if (!listEl) return;
        listEl.innerHTML = `<div style="padding:24px 0;text-align:center;color:#7d7d7d;">
            <i class="fas fa-circle-notch fa-spin" style="font-size:14px;display:block;margin-bottom:6px;"></i>
            <span style="font-size:11px;">Memuat jadwal…</span>
        </div>`;
        const myKelas = currentUser ? (currentUser.kelas || '') : '';
        siakadRun
            .withSuccessHandler(res => {
                const hari = res.hari || '';
                if (labelEl) labelEl.textContent = `${hari} · ${myKelas || 'Kelas tidak diketahui'}`;
                renderJadwalSiswaDashboard(res.data || [], hari, countEl, listEl);
            })
            .withFailureHandler(() => {
                if (listEl) listEl.innerHTML = `<div style="padding:20px;text-align:center;color:#f87171;font-size:11px;"><i class="fas fa-exclamation-circle" style="margin-right:4px;"></i>Gagal memuat jadwal.</div>`;
            })
            .getJadwalHariIni(myKelas || null);
    }
    function renderJadwalSiswaDashboard(data, hari, countEl, listEl) {
        if (!listEl) return;
        if (!data || data.length === 0) {
            if (countEl) { countEl.textContent = ''; }
            listEl.innerHTML = `<div style="padding:28px 20px;text-align:center;color:#7d7d7d;">
                <i class="fas fa-calendar-times" style="font-size:18px;display:block;margin-bottom:8px;opacity:.4;"></i>
                <p style="font-size:12px;font-weight:700;color:#ababab;">Tidak ada jadwal hari ${hari}</p>
                <p style="font-size:10px;color:#7d7d7d;margin-top:3px;">Jadwal akan muncul jika sudah diinput oleh admin.</p>
            </div>`;
            return;
        }
        if (countEl) countEl.textContent = `${data.length} Pelajaran`;
        const nowStr = new Date().toTimeString().slice(0, 5);
        listEl.innerHTML = data.map((m, i) => {
            const sudahSelesai = m.jam_selesai && nowStr > m.jam_selesai;
            const sedangBerlangsung = m.jam_mulai && m.jam_selesai && nowStr >= m.jam_mulai && nowStr <= m.jam_selesai;
            let chip = '';
            let rowClass = 'sched-row';
            if (sedangBerlangsung) {
                chip = `<span class="sched-chip chip-live"><i class="fas fa-circle" style="font-size:5px;margin-right:4px;"></i>Berlangsung</span>`;
                rowClass = 'sched-row sched-active';
            } else if (sudahSelesai) {
                chip = `<span class="sched-chip chip-done">Selesai</span>`;
                rowClass = 'sched-row sched-done';
            }
            return `
            <div class="${rowClass}">
                <div class="sched-num">${i + 1}</div>
                <div class="sched-info">
                    <div style="display:flex;align-items:center;gap:7px;flex-wrap:wrap;">
                        <span class="sched-mapel">${m.mapel}</span>
                        ${chip}
                    </div>
                    <div class="sched-meta">
                        <span style="font-family:monospace;font-weight:600;">${m.jam_mulai || '--:--'} - ${m.jam_selesai || '--:--'}</span>
                        ${m.pengajar ? `<span style="margin-left:8px;"><i class="fas fa-user-tie" style="font-size:8px;margin-right:3px;"></i>${m.pengajar}</span>` : ''}
                    </div>
                </div>
            </div>`;
        }).join('');
    }
function loadPerizinanGuru() {
    setActiveMenu('Perizinan Guru');
    if (!document.getElementById('view-perizinan-guru')) {
        const div = document.createElement('div');
        div.id = 'view-perizinan-guru';
        div.className = 'view-section';
        div.style.display = 'none';
        div.innerHTML = `
        <style>

            #view-perizinan-guru .pz-filter-wrap {
                background: #fff;
                border: 1px solid #d4e4d7;
                border-radius: 16px;
                padding: 16px 20px;
            }
            #view-perizinan-guru .pz-table-wrap {
                background: #fff;
                border: 1px solid #d4e4d7;
                border-radius: 18px;
                overflow: hidden;
                box-shadow: 0 2px 12px rgba(0,0,0,0.04);
            }
            #view-perizinan-guru table thead tr {
                background: #14532d;
            }
            #view-perizinan-guru table thead th {
                padding: 13px 16px;
                font-size: 11px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.6px;
                color: rgba(255,255,255,0.92);
                white-space: nowrap;
            }
            #view-perizinan-guru table tbody tr {
                border-bottom: 1px solid #f0f4f1;
                transition: background 0.15s;
            }
            #view-perizinan-guru table tbody tr:last-child { border-bottom: none; }
            #view-perizinan-guru table tbody tr:hover { background: #f5faf7; }
            #view-perizinan-guru table tbody td {
                padding: 13px 16px;
                vertical-align: middle;
            }
            #view-perizinan-guru .no-col {
                color: #aeaeae;
                font-size: 12px;
                font-weight: 600;
                text-align: center;
                width: 42px;
            }
            #view-perizinan-guru .btn-proses {
                display: inline-flex; align-items: center; gap: 5px;
                background: #ecfdf5; color: #484848;
                border: 1px solid #a7f3d0;
                font-size: 11px; font-weight: 700;
                padding: 5px 12px; border-radius: 8px;
                cursor: pointer; transition: all 0.15s;
                white-space: nowrap;
            }
            #view-perizinan-guru .btn-proses:hover { background: #d1fae5; border-color: #6ee7b7; }
            #view-perizinan-guru .btn-hapus {
                display: inline-flex; align-items: center; justify-content: center;
                background: #fff1f2; color: #dc2626;
                border: 1px solid #fecaca;
                width: 30px; height: 30px; border-radius: 8px;
                cursor: pointer; transition: all 0.15s; font-size: 12px;
            }
            #view-perizinan-guru .btn-hapus:hover { background: #fee2e2; border-color: #fca5a5; }
            #view-perizinan-guru .pz-input {
                width: 100%;
                background: #f5faf7;
                border: 1px solid #d4e4d7;
                color: #2e2e2e;
                font-size: 13px;
                border-radius: 10px;
                padding: 8px 12px;
                outline: none;
                transition: border-color 0.2s, box-shadow 0.2s;
            }
            #view-perizinan-guru .pz-input:focus {
                border-color: #21804a;
                box-shadow: 0 0 0 3px rgba(33,128,74,0.12);
            }
        </style>
        <div style="padding:12px 16px 20px;display:flex;flex-direction:column;gap:12px;" class="animate-fade-in">
            <!-- HEADER BANNER -->
            <div class="summary-panel bg-white p-5 rounded-2xl border border-gray-100 shadow-sm">
                <div>
                    <h3 style="font-size:15px;font-weight:800;color:#1e1e1e;margin:0;line-height:1.2;">Perizinan Guru</h3>
                    <p style="font-size:12px;color:#a8a8a8;margin:3px 0 0 0;">Kelola pengajuan izin &amp; sakit dari guru</p>
                </div>
                <div class="summary-grid" id="statPerizinanWrap">
                  <div class="summary-metric" data-tone="pending">
                    <span class="summary-label"><i class="fas fa-hourglass-half" aria-hidden="true"></i><span>Menunggu</span></span>
                    <strong class="summary-value" id="statPzMenunggu">–</strong>
                  </div>
                  <div class="summary-metric" data-tone="positive">
                    <span class="summary-label"><i class="fas fa-check" aria-hidden="true"></i><span>Disetujui</span></span>
                    <strong class="summary-value" id="statPzDisetujui">–</strong>
                  </div>
                  <div class="summary-metric" data-tone="negative">
                    <span class="summary-label"><i class="fas fa-times" aria-hidden="true"></i><span>Ditolak</span></span>
                    <strong class="summary-value" id="statPzDitolak">–</strong>
                  </div>
                </div>
            </div>
            <!-- FILTER BAR -->
            <div class="pz-filter-wrap">
                <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
                    <div style="flex:1;min-width:140px;">
                        <label style="display:block;font-size:11px;font-weight:700;color:#696969;margin-bottom:5px;text-transform:uppercase;letter-spacing:0.4px;">
                            <i class="fas fa-calendar-alt" style="color:#686868;margin-right:4px;"></i>Bulan
                        </label>
                        <input type="month" id="filterPerizinanBulan" class="pz-input">
                    </div>
                    <div style="flex:1;min-width:130px;">
                        <label style="display:block;font-size:11px;font-weight:700;color:#696969;margin-bottom:5px;text-transform:uppercase;letter-spacing:0.4px;">
                            <i class="fas fa-tag" style="color:#686868;margin-right:4px;"></i>Status
                        </label>
                        <select id="filterPerizinanStatus" class="pz-input" style="cursor:pointer;">
                            <option value="">Semua Status</option>
                            <option value="Menunggu" selected>Menunggu</option>
                            <option value="Disetujui">Disetujui</option>
                            <option value="Ditolak">Ditolak</option>
                        </select>
                    </div>
                    <button onclick="filterAndLoadPerizinan()"
                        style="display:inline-flex;align-items:center;gap:7px;background:#176b3a;color:#fff;font-size:13px;font-weight:700;padding:9px 20px;border-radius:10px;border:none;cursor:pointer;transition:background 0.2s;box-shadow:0 2px 8px rgba(23,107,58,0.25);white-space:nowrap;"
                        onmouseover="this.style.background='#155a31'" onmouseout="this.style.background='#176b3a'">
                        <i class="fas fa-search"></i> Tampilkan
                    </button>
                </div>
            </div>
            <!-- TABEL -->
            <div class="pz-table-wrap">
                <div class="pz-table-scroll" tabindex="0" role="region" aria-label="Tabel Perizinan Guru">
                    <table style="width:100%;border-collapse:collapse;font-size:13px;">
                        <thead>
                            <tr>
                                <th class="no-col" style="padding:13px 8px 13px 16px;color:rgba(255,255,255,0.8);">#</th>
                                <th style="padding:13px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;color:rgba(255,255,255,0.92);">Tanggal Izin</th>
                                <th style="padding:13px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;color:rgba(255,255,255,0.92);">Nama Guru</th>
                                <th style="padding:13px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;color:rgba(255,255,255,0.92);">Jenis</th>
                                <th style="padding:13px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;color:rgba(255,255,255,0.92);">Keterangan</th>
                                <th style="padding:13px 16px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.6px;color:rgba(255,255,255,0.92);" id="thAksiPerizinan">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-perizinan">
                            <tr><td colspan="6" style="padding:40px;text-align:center;color:#aeaeae;"><i class="fas fa-spinner fa-spin" style="margin-right:8px;"></i>Memuat data perizinan...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div id="perizinan-empty" class="hidden" style="padding:56px 20px;text-align:center;color:#aeaeae;">
                    <div style="width:64px;height:64px;background:#e8f1e9;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:26px;color:#cdcdcd;">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <p style="font-size:15px;font-weight:700;color:#3a3a3a;margin:0 0 4px;">Belum ada data perizinan</p>
                    <p style="font-size:12px;color:#aeaeae;margin:0;">Perizinan akan muncul saat guru mengajukan izin</p>
                </div>
                <div id="footer-perizinan-guru" class="hidden p-4 border-t border-gray-100 bg-[#f5faf7]/30 [&:not(.hidden)]:flex flex-wrap gap-2 justify-between items-center text-xs text-[#696969]">
                    <span id="info-perizinan-guru" class="font-medium"></span>
                    <div class="flex gap-1.5">
                        <button type="button" id="btn-prev-perizinan-guru" onclick="pzChangePage('guru', -1)" class="inline-flex items-center gap-1 bg-white border border-[#d4e4d7] hover:bg-[#f5faf7] text-[#313131] px-3 py-1.5 rounded-xl text-xs font-bold transition disabled:opacity-40"><i class="fas fa-chevron-left text-[9px]"></i> Prev</button>
                        <button type="button" id="btn-next-perizinan-guru" onclick="pzChangePage('guru', 1)" class="inline-flex items-center gap-1 bg-white border border-[#d4e4d7] hover:bg-[#f5faf7] text-[#313131] px-3 py-1.5 rounded-xl text-xs font-bold transition disabled:opacity-40">Next <i class="fas fa-chevron-right text-[9px]"></i></button>
                    </div>
                </div>
            </div>
        </div>`;
        const mainContent = document.getElementById('mainContent') || document.querySelector('main') || document.body;
        mainContent.appendChild(div);
    }
    showView('view-perizinan-guru');
    const now = new Date();
    const pad = n => String(n).padStart(2, '0');
    const bulanIni = `${now.getFullYear()}-${pad(now.getMonth()+1)}`;
    const inputBulan = document.getElementById('filterPerizinanBulan');
    if (inputBulan && !inputBulan.value) inputBulan.value = bulanIni;
    filterAndLoadPerizinan();
}
function filterAndLoadPerizinan(reset) {
    const status = document.getElementById('filterPerizinanStatus')?.value || '';
    const bulan  = document.getElementById('filterPerizinanBulan')?.value  || '';
    const tbody  = document.getElementById('tbody-perizinan');
    if (!tbody) return;
    const thAksi = document.getElementById('thAksiPerizinan');
    tbody.innerHTML = '<tr><td colspan="6" style="padding:40px;text-align:center;color:#aeaeae;"><i class="fas fa-spinner fa-spin" style="margin-right:8px;"></i>Memuat data perizinan...</td></tr>';
    siakadRun
        .withSuccessHandler(function(res) {
            if (!res.success) {
                tbody.innerHTML = `<tr><td colspan="6" style="padding:40px;text-align:center;color:#ef4444;"><i class="fas fa-exclamation-triangle" style="margin-right:8px;"></i>${res.message}</td></tr>`;
                return;
            }
            const isAdmin = !!res.canSeeAll;
            if (thAksi) thAksi.style.display = isAdmin ? '' : 'none';
            let data = res.data || [];
            const allData = res.allData || data;
            // Auto-hide HANYA untuk admin: yang sudah Disetujui & tanggalnya terlewat.
            // Role guru tetap melihat riwayat izinnya sendiri.
            if (isAdmin && !status) {
                const _today = (() => { const n = new Date(); return n.getFullYear() + '-' + String(n.getMonth()+1).padStart(2,'0') + '-' + String(n.getDate()).padStart(2,'0'); })();
                data = data.filter(d => !(d.status === 'Disetujui' && String(d.tanggalIzin || '') < _today));
            }
            document.getElementById('statPzMenunggu').textContent  = allData.filter(d => d.status === 'Menunggu').length;
            document.getElementById('statPzDisetujui').textContent = allData.filter(d => d.status === 'Disetujui').length;
            document.getElementById('statPzDitolak').textContent   = allData.filter(d => d.status === 'Ditolak').length;
            if (typeof _setBadgeCount === 'function') {
                _setBadgeCount('badge-perizinan-guru', allData.filter(d => d.status === 'Menunggu').length);
            }
            _pzPager.guru.page = 1;
            _pzPager.guru.rows = data;
            const fmtTgl = (s) => {
                if (!s) return '-';
                try { return new Date(s + 'T00:00:00').toLocaleDateString('id-ID', { day:'numeric', month:'short', year:'numeric' }); }
                catch(e) { return s; }
            };
            const renderGuruPzRows = () => {
                const cur = _pzPager.guru.rows;
                if (cur.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="6" style="padding:48px;text-align:center;color:#aeaeae;"><i class="fas fa-inbox" style="font-size:28px;display:block;margin-bottom:10px;"></i>Tidak ada data perizinan.</td></tr>';
                    _pzPaginate('guru', cur, 'footer-perizinan-guru', 'info-perizinan-guru', 'btn-prev-perizinan-guru', 'btn-next-perizinan-guru');
                    return;
                }
                const { startIdx, paged } = _pzPaginate('guru', cur, 'footer-perizinan-guru', 'info-perizinan-guru', 'btn-prev-perizinan-guru', 'btn-next-perizinan-guru');
                tbody.innerHTML = paged.map((d, idx) => `
                <tr class="pz-record border-b border-gray-100 hover:bg-gray-50/50 transition">
                    <td data-field="skip" class="px-4 py-3 text-center text-gray-400 text-xs font-medium">${startIdx + idx + 1}</td>
                    <td data-label="Tanggal" class="px-4 py-3 whitespace-nowrap">
                        <span class="text-xs font-bold text-gray-800">${fmtTgl(d.tanggalIzin)}</span>
                    </td>
                    <td data-field="title" class="px-4 py-3">
                        <div class="pz-identity"><span class="pz-person-icon" aria-hidden="true"><i class="fas fa-chalkboard-user"></i></span><span class="pz-record-name font-bold text-gray-800 text-[13px]">${escapeHtml(d.nama || '-')}</span></div>
                    </td>
                    <td data-label="Jenis" class="px-4 py-3">${perizinanBadge(d.jenis)}${d.status && d.status !== 'Menunggu' ? `<div class="text-xs text-gray-500 mt-1">${escapeHtml(d.status)}</div>` : ''}</td>
                    <td data-field="wide" data-label="Keterangan" class="px-4 py-3 text-xs text-gray-500">
                        <div class="pz-note" title="${escapeHtml(d.keterangan || '')}">${escapeHtml(d.keterangan || '—')}</div>
                        ${d.catatanAdmin ? `<div class="pz-note mt-0.5" title="${escapeHtml(d.catatanAdmin)}">Admin: ${escapeHtml(d.catatanAdmin)}</div>` : ''}
                    </td>
                    <td data-field="actions" class="px-4 py-3 text-center${!isAdmin ? ' hidden' : ''}">
                        ${isAdmin ? `
                        <div class="flex items-center justify-center gap-1.5 flex-nowrap">
                            <button type="button" class="record-action-button pz-guru-action" onclick="hapusPerizinan(${d.rowId}, ${escapeHtml(JSON.stringify(d.nama || ''))})" title="Hapus" aria-label="Hapus">
                                <i class="fas fa-trash-alt" aria-hidden="true"></i><span class="pz-action-label">Hapus</span>
                            </button>
                            <button type="button" class="record-action-button pz-guru-action" onclick="putuskanPerizinanGuru(${d.rowId}, 'Ditolak', ${escapeHtml(JSON.stringify(d.catatanAdmin || ''))})" title="Tolak" aria-label="Tolak">
                                <i class="fas fa-times" aria-hidden="true"></i><span class="pz-action-label">Tolak</span>
                            </button>
                            <button type="button" class="record-action-button pz-guru-action" onclick="putuskanPerizinanGuru(${d.rowId}, 'Disetujui', ${escapeHtml(JSON.stringify(d.catatanAdmin || ''))})" title="Setujui" aria-label="Setujui">
                                <i class="fas fa-check" aria-hidden="true"></i><span class="pz-action-label">Setujui</span>
                            </button>
                        </div>` : ''}
                    </td>
                </tr>`).join('');
            };
            _pzPager.guru.render = renderGuruPzRows;
            renderGuruPzRows();
        })
        .withFailureHandler(function(err) {
            const tbody = document.getElementById('tbody-perizinan');
            if (tbody) tbody.innerHTML = `<tr><td colspan="6" style="padding:40px;text-align:center;color:#ef4444;">Gagal koneksi: ${err}</td></tr>`;
        })
        .getPerizinanList(currentUser.token, status, bulan);
}
async function putuskanPerizinanGuru(rowId, status, catatanLama) {
    const setuju = status === 'Disetujui';
    const hasil = await Swal.fire({
        title: setuju ? 'Setujui Perizinan Guru?' : 'Tolak Perizinan Guru?',
        input: 'textarea',
        inputLabel: 'Catatan admin (opsional)',
        inputValue: catatanLama,
        showCancelButton: true,
        confirmButtonText: setuju ? 'Setujui' : 'Tolak',
        cancelButtonText: 'Batal',
        confirmButtonColor: setuju ? '#14532d' : '#dc2626',
        reverseButtons: true
    });
    if (!hasil.isConfirmed) return;

    showLoading();
    siakadRun
        .withSuccessHandler(res => {
            hideLoading();
            if (res.success) {
                showAlert('success', res.message);
                filterAndLoadPerizinan();
            } else {
                showAlert('error', res.message);
            }
        })
        .withFailureHandler(err => {
            hideLoading();
            showAlert('error', 'Gagal koneksi: ' + (err.message || err));
        })
        .updateStatusPerizinan(currentUser.token, rowId, status, hasil.value || '');
}

function hapusPerizinan(rowId, nama) {
    Swal.fire({
        title: 'Hapus Perizinan?',
        html: `Data perizinan <b>${nama}</b> akan dihapus permanen.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonText: 'Batal',
        confirmButtonText: 'Ya, Hapus'
    }).then(result => {
        if (result.isConfirmed) {
            showLoading();
            siakadRun
                .withSuccessHandler(function(res) {
                    hideLoading();
                    if (res.success) {
                        Swal.fire({ icon:'success', title:'Terhapus!', timer:1200, showConfirmButton:false });
                        filterAndLoadPerizinan();
                    } else {
                        Swal.fire({ icon:'error', title:'Gagal', text: res.message });
                    }
                })
                .withFailureHandler(function(err) {
                    hideLoading();
                    Swal.fire({ icon:'error', title:'Error', text: err.toString() });
                })
                .deletePerizinan(currentUser.token, rowId);
        }
    });
}