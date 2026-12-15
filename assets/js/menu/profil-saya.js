/* ============================================================
   profil-saya.js — Menu Profil Saya & Jadwal Mengajar (role guru)
   Desain flat & konsisten dengan halaman tabel lain.
   Dark mode otomatis via remap global di assets/css/style.css.
   ============================================================ */

function _profilSayaInjectViews() {
    const area = document.getElementById('mainContentArea');
    if (!area) return;
    if (!document.getElementById('view-profil-saya')) {
        const div = document.createElement('div');
        div.innerHTML = `<div id="view-profil-saya" class="view-section animate-fade-in hidden"></div>`;
        area.appendChild(div.firstElementChild);
    }
    if (!document.getElementById('view-jadwal-mengajar')) {
        const div = document.createElement('div');
        div.innerHTML = `<div id="view-jadwal-mengajar" class="view-section animate-fade-in hidden"></div>`;
        area.appendChild(div.firstElementChild);
    }
}

function _psRow(icon, label, value) {
    const kosong = (value === null || value === undefined || String(value).trim() === '');
    const v = kosong ? 'Belum diisi' : escapeHtml(String(value));
    return `<div class="flex items-center gap-3 px-4 py-3">
        <span class="w-8 h-8 rounded-lg bg-[#e8f1e9] flex items-center justify-center shrink-0"><i class="fas ${icon} text-[#434343] text-xs"></i></span>
        <div class="min-w-0 flex-1">
            <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wide">${escapeHtml(label)}</div>
            <div class="text-sm font-semibold ${kosong ? 'text-gray-300 italic' : 'text-gray-800'} break-words">${v}</div>
        </div>
    </div>`;
}

function _psSection(icon, title, body) {
    return `<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="px-4 py-2.5 border-b border-gray-100 flex items-center gap-2">
            <i class="fas ${icon} text-[#434343] text-xs w-4 text-center"></i>
            <h3 class="text-[11px] font-extrabold text-gray-500 uppercase tracking-wider">${title}</h3>
        </div>
        <div class="divide-y divide-gray-100">${body}</div>
    </div>`;
}

function _psPageHeader(kicker, title, subtitleHtml, btnLabel, btnIcon, btnOnclick) {
    return `<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 mb-4 flex items-center gap-4">
        <div class="min-w-0 flex-1">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">${kicker}</p>
            <h2 class="text-base font-bold text-gray-900 tracking-tight truncate mt-0.5">${title}</h2>
            <div class="mt-1.5 text-xs text-gray-500 flex items-center gap-2 flex-wrap">${subtitleHtml}</div>
        </div>
        <button onclick="${btnOnclick}" class="hidden sm:flex items-center gap-1.5 px-3.5 py-2 bg-white border border-gray-200 hover:border-[#14532d] text-gray-600 rounded-lg text-xs font-bold transition shrink-0">
            <i class="fas ${btnIcon} text-[#434343]"></i> ${btnLabel}
        </button>
    </div>`;
}

function _psChip(text) {
    return `<span class="inline-flex items-center text-[10px] font-bold px-2 py-0.5 rounded-md bg-[#e8f1e9] text-[#313131]">${escapeHtml(text)}</span>`;
}

function _psLoading(msg) {
    return '<div class="p-10 text-center text-gray-400 dark:text-gray-500"><i class="fas fa-circle-notch fa-spin mr-2"></i>' + escapeHtml(msg) + '</div>';
}
function _psError(msg) {
    return '<div class="p-10 text-center text-red-500 dark:text-red-400">' + escapeHtml(msg) + '</div>';
}

// ---------- PROFIL SAYA ----------
function loadProfilSaya() {
    stopAndBack(false);
    setActiveMenu('Profil Saya');
    _profilSayaInjectViews();
    showView('view-profil-saya');
    const el = document.getElementById('view-profil-saya');
    el.innerHTML = _psLoading('Memuat profil...');

    const token = currentUser ? currentUser.token : '';
    siakadRun.withSuccessHandler(function(res) {
        if (!res || !res.success) {
            el.innerHTML = _psError((res && res.message) || 'Gagal memuat profil');
            return;
        }
        const d = res.data;
        const initial = escapeHtml((d.nama || '-').charAt(0).toUpperCase());
        const roleNow = (currentUser && currentUser.role) || d.role || '';
        if (roleNow === 'siswa' || roleNow === 'alumni') {
            const avatarHtml = d.foto
                ? `<img src="${escapeHtml(d.foto)}" alt="${escapeHtml(d.nama || 'Foto Siswa')}" class="w-14 h-14 rounded-xl object-cover border border-[#d4e4d7] shrink-0">`
                : `<div class="w-14 h-14 rounded-xl bg-[#e8f1e9] border border-[#d4e4d7] flex items-center justify-center text-xl font-black text-[#434343] shrink-0">${initial}</div>`;
            let chipsSiswa = '';
            if (d.kelas) chipsSiswa += _psChip('Kelas ' + d.kelas);
            if (d.statusSiswa) chipsSiswa += (chipsSiswa ? ' ' : '') + _psChip(String(d.statusSiswa).toUpperCase());
            el.innerHTML = `
            <div class="max-w-4xl mx-auto">
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 mb-4 flex items-center gap-4">
                    ${avatarHtml}
                    <div class="min-w-0 flex-1">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Profil Saya</p>
                        <h2 class="text-base font-bold text-gray-900 tracking-tight truncate mt-0.5">${escapeHtml(d.nama || '-')}</h2>
                        <div class="mt-1.5 flex items-center gap-2 flex-wrap">
                            <span class="text-[11px] font-semibold text-gray-500 font-mono">NISN ${escapeHtml(d.nisn || '-')}</span>
                            ${chipsSiswa}
                        </div>
                    </div>
                    <button onclick="loadQRCodeSiswa()" class="hidden sm:flex items-center gap-1.5 px-3.5 py-2 bg-white border border-gray-200 hover:border-[#14532d] text-gray-600 rounded-lg text-xs font-bold transition shrink-0">
                        <i class="fas fa-id-card text-[#434343]"></i> Kartu Saya
                    </button>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    ${_psSection('fa-graduation-cap', 'Data Akademik', `
                        ${_psRow('fa-id-card', 'NISN', d.nisn)}
                        ${_psRow('fa-user', 'Nama Lengkap', d.nama)}
                        ${_psRow('fa-door-open', 'Kelas', d.kelas)}
                        ${_psRow('fa-circle-check', 'Status Siswa', d.statusSiswa ? String(d.statusSiswa).toUpperCase() : '')}
                    `)}
                    ${_psSection('fa-user-circle', 'Data Pribadi', `
                        ${_psRow('fa-venus-mars', 'Jenis Kelamin', d.jenisKelamin)}
                        ${_psRow('fa-map-pin', 'Tempat Lahir', d.tempatLahir)}
                        ${_psRow('fa-cake-candles', 'Tanggal Lahir', d.tanggalLahir)}
                        ${_psRow('fa-mosque', 'Agama', d.agama)}
                        ${_psRow('fa-location-dot', 'Alamat', d.alamat)}
                    `)}
                </div>
                <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                    ${_psSection('fa-people-roof', 'Orang Tua & Kontak', `
                        ${_psRow('fa-person', 'Nama Ayah', d.namaAyah)}
                        ${_psRow('fa-person-dress', 'Nama Ibu', d.namaIbu)}
                        ${_psRow('fa-phone', 'No. Handphone', d.noHp)}
                        ${_psRow('fa-envelope', 'Email', d.email)}
                    `)}
                    ${_psSection('fa-shield-halved', 'Akun', `
                        ${_psRow('fa-user-shield', 'Username / NISN', d.username)}
                        ${_psRow('fa-tag', 'Role', (d.role || '').toUpperCase())}
                    `)}
                </div>
            </div>`;
            return;
        }
        let chips = _psChip(d.jabatan || 'Guru');
        if (d.kelasWali) chips += ' ' + _psChip('Wali Kelas ' + d.kelasWali);
        if (d.mapel) chips += ' ' + _psChip(d.mapel);

        let html = `
        <div class="max-w-4xl mx-auto">
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 mb-4 flex items-center gap-4">
                <div class="w-14 h-14 rounded-xl bg-[#e8f1e9] border border-[#d4e4d7] flex items-center justify-center text-xl font-black text-[#434343] shrink-0">${initial}</div>
                <div class="min-w-0 flex-1">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Profil Saya</p>
                    <h2 class="text-base font-bold text-gray-900 tracking-tight truncate mt-0.5">${escapeHtml(d.nama || '-')}</h2>
                    <div class="mt-1.5 flex items-center gap-2 flex-wrap">
                        <span class="text-[11px] font-semibold text-gray-500 font-mono">NIP ${escapeHtml(d.nip || '-')}</span>
                        ${chips}
                    </div>
                </div>
                <button onclick="loadJadwalMengajar()" class="hidden sm:flex items-center gap-1.5 px-3.5 py-2 bg-white border border-gray-200 hover:border-[#14532d] text-gray-600 rounded-lg text-xs font-bold transition shrink-0">
                    <i class="far fa-calendar text-[#434343]"></i> Jadwal Mengajar
                </button>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                ${_psSection('fa-briefcase', 'Data Kepegawaian', `
                    ${_psRow('fa-id-card', 'NIP', d.nip)}
                    ${_psRow('fa-user', 'Nama Lengkap', d.nama)}
                    ${_psRow('fa-user-tie', 'Jabatan', d.jabatan)}
                    ${_psRow('fa-stamp', 'Status Kepegawaian', d.statusKepegawaian)}
                    ${_psRow('fa-book', 'Mata Pelajaran', d.mapel)}
                    ${_psRow('fa-users', 'Kelas Wali', d.kelasWali)}
                `)}
                ${_psSection('fa-user-circle', 'Data Pribadi', `
                    ${_psRow('fa-venus-mars', 'Jenis Kelamin', d.jenisKelamin)}
                    ${_psRow('fa-cake-candles', 'Tanggal Lahir', d.tanggalLahir)}
                    ${_psRow('fa-mosque', 'Agama', d.agama)}
                    ${_psRow('fa-location-dot', 'Alamat', d.alamat)}
                `)}
            </div>
            <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                ${_psSection('fa-address-book', 'Kontak', `
                    ${_psRow('fa-phone', 'No. Handphone', d.noHp)}
                    ${_psRow('fa-envelope', 'Email', d.email)}
                `)}
                ${_psSection('fa-shield-halved', 'Akun', `
                    ${_psRow('fa-user-shield', 'Username', d.username)}
                    ${_psRow('fa-tag', 'Role', (d.role || '').toUpperCase())}
                `)}
            </div>
            <div class="mt-4" id="psMengajarWrap"></div>
        </div>`;

        // Penugasan kelas+mapel
        siakadRun.withSuccessHandler(function(res2) {
            const wrap = document.getElementById('psMengajarWrap');
            if (!wrap) return;
            const list = (res2 && res2.success && Array.isArray(res2.data)) ? res2.data : [];
            const rows = list.length
                ? list.map(function(m, i) {
                    return `<tr class="border-b border-gray-100 last:border-0 hover:bg-[#f5faf7] transition">
                        <td class="px-4 py-2.5 text-xs text-gray-400 w-12">${i + 1}</td>
                        <td class="px-4 py-2.5"><span class="text-xs font-bold bg-[#e8f1e9] text-[#313131] px-2 py-0.5 rounded-md">${escapeHtml(m.kelas || 'Belum diisi')}</span></td>
                        <td class="px-4 py-2.5 text-sm font-semibold text-gray-800">${m.mata_pelajaran ? escapeHtml(m.mata_pelajaran) : '<span class="text-gray-300 italic">Belum diisi</span>'}</td>
                    </tr>`;
                }).join('')
                : '<tr><td colspan="3" class="px-4 py-6 text-center text-sm text-gray-300 italic">Belum ada penugasan mengajar.</td></tr>';
            wrap.innerHTML = _psSection('fa-clipboard-list', 'Penugasan Mengajar', `
                <table class="w-full">
                    <thead><tr class="bg-gray-50 text-[10px] uppercase text-gray-400 font-bold border-b border-gray-100">
                        <th class="px-4 py-2 text-left w-12">No</th>
                        <th class="px-4 py-2 text-left">Kelas</th>
                        <th class="px-4 py-2 text-left">Mata Pelajaran</th>
                    </tr></thead>
                    <tbody>${rows}</tbody>
                </table>
            `);
        }).withFailureHandler(function() {}).getGuruMengajarList(token, d.nip || d.username || '');
        el.innerHTML = html;
    })
    .withFailureHandler(function(err) {
        el.innerHTML = _psError('Gagal koneksi: ' + err);
    })
    .getProfilSaya(token);
}

// ---------- JADWAL MENGAJAR ----------
function loadJadwalMengajar() {
    stopAndBack(false);
    setActiveMenu('Jadwal Mengajar');
    _profilSayaInjectViews();
    showView('view-jadwal-mengajar');
    const el = document.getElementById('view-jadwal-mengajar');
    el.innerHTML = _psLoading('Memuat jadwal...');

    const token = currentUser ? currentUser.token : '';
    siakadRun.withSuccessHandler(function(res) {
        if (!res || !res.success) {
            el.innerHTML = _psError((res && res.message) || 'Gagal memuat jadwal');
            return;
        }
        const list = res.data || [];
        const hariOrder = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        let hariIni = '';
        try { hariIni = new Date().toLocaleDateString('id-ID', { weekday: 'long' }).toLowerCase(); } catch(e) {}
        const byHari = {};
        list.forEach(function(j) {
            const h = j.hari || '-';
            if (!byHari[h]) byHari[h] = [];
            byHari[h].push(j);
        });
        const sub = `<span>Total <b class="text-[#434343]">${list.length}</b> jam pelajaran per pekan</span>`;
        let html = `<div class="max-w-4xl mx-auto">` +
            _psPageHeader('Agenda', 'Jadwal Mengajar', sub, 'Profil Saya', 'fa-user', 'loadProfilSaya()');

        if (list.length === 0) {
            html += `<div class="bg-white rounded-xl border border-gray-200 shadow-sm p-12 text-center">
                <i class="far fa-calendar-xmark text-3xl block mb-3 text-gray-300"></i>
                <p class="text-sm text-gray-400 font-semibold">Belum ada jadwal mengajar yang terdaftar.</p>
                <p class="text-xs text-gray-400 mt-1">Jadwal diatur oleh admin di menu Manajemen Kelas &amp; Jadwal.</p>
            </div>`;
        } else {
            hariOrder.forEach(function(h) {
                if (!byHari[h]) return;
                const isToday = hariIni === h.toLowerCase();
                const rows = byHari[h].map(function(j) {
                    return `<tr class="hover:bg-[#f5faf7] transition border-b border-gray-100 last:border-0">
                        <td class="px-4 py-2.5 text-center w-16"><span class="inline-flex w-7 h-7 items-center justify-center rounded-md bg-[#e8f1e9] text-[10px] font-black text-[#313131]">${escapeHtml(j.jam_ke || '-')}</span></td>
                        <td class="px-4 py-2.5 text-xs font-mono text-gray-600 whitespace-nowrap">${escapeHtml(j.jam_mulai || '-')} - ${escapeHtml(j.jam_selesai || '-')}</td>
                        <td class="px-4 py-2.5 text-sm font-semibold text-gray-800">${escapeHtml(j.mapel || '-')}</td>
                        <td class="px-4 py-2.5"><span class="px-2 py-0.5 bg-[#e8f1e9] text-[#434343] rounded-md text-xs font-bold">${escapeHtml(j.kelas || '-')}</span></td>
                    </tr>`;
                }).join('');
                html += `<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden mb-4">
                    <div class="px-4 py-3 border-b border-gray-100 flex items-center gap-2">
                        <i class="far fa-calendar text-[#434343] text-xs"></i>
                        <h3 class="text-xs font-extrabold text-gray-700 uppercase tracking-wider">${h}</h3>
                        ${isToday ? '<span class="text-[9px] font-extrabold uppercase tracking-wider bg-[#14532d] dark:bg-blue-600 text-white px-2 py-0.5 rounded-full">Hari Ini</span>' : ''}
                        <span class="ml-auto text-[10px] font-bold bg-[#e8f1e9] text-[#313131] px-2 py-0.5 rounded-full">${byHari[h].length} jam</span>
                    </div>
                    <table class="w-full">
                        <thead><tr class="bg-gray-50 text-[10px] uppercase text-gray-400 font-bold border-b border-gray-100">
                            <th class="px-4 py-2 text-center w-16">Jam ke</th>
                            <th class="px-4 py-2 text-left">Waktu</th>
                            <th class="px-4 py-2 text-left">Mata Pelajaran</th>
                            <th class="px-4 py-2 text-left">Kelas</th>
                        </tr></thead>
                        <tbody>${rows}</tbody>
                    </table>
                </div>`;
            });
        }
        html += '</div>';
        el.innerHTML = html;
    })
    .withFailureHandler(function(err) {
        el.innerHTML = _psError('Gagal koneksi: ' + err);
    })
    .getJadwalMengajarSaya(token);
}

// ---------- KARTU ABSENSI (GURU, WALI KELAS, BENDAHARA) ----------
function loadKartuAbsensi() {
    if (typeof stopAndBack === 'function') stopAndBack(false);
    setActiveMenu('Kartu Absensi');
    showView('view-kartu-absensi');
    const cardView = document.getElementById('view-kartu-absensi');
    const cardContainer = document.getElementById('kartuAbsensiContainer');
    if (!cardView || !cardContainer) return;

    const loadingCard = document.createElement('p');
    loadingCard.setAttribute('role', 'status');
    loadingCard.className = 'text-sm text-gray-500';
    loadingCard.textContent = 'Memuat kartu…';
    cardContainer.replaceChildren(loadingCard);

    const token = currentUser ? currentUser.token : '';
    const roleDefaultLabel = currentUser && currentUser.role === 'bendahara'
        ? 'Bendahara'
        : (currentUser && currentUser.role === 'walikelas' ? 'Wali Kelas' : 'Guru');

    siakadRun.withSuccessHandler(function(res) {
        if (!cardView.classList.contains('active') || loadingCard.parentNode !== cardContainer) return;
        const d = (res && res.success && res.data) ? res.data : (currentUser || {});
        const namaPegawai = d.nama || (currentUser ? currentUser.nama : '') || d.username || '-';
        const rawKode = d.nip || d.username || (currentUser ? (currentUser.nip || currentUser.username) : '') || '';
        const cleanKode = String(rawKode).replace(/[^a-zA-Z0-9]/g, '').trim();
        const tglLahir = d.tanggalLahir
            ? (function() {
                try {
                    const t = new Date(d.tanggalLahir);
                    if (isNaN(t)) return d.tanggalLahir;
                    return t.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
                } catch(e) { return d.tanggalLahir; }
              })()
            : '-';
        const fotoPegawai = d.foto || (currentUser ? currentUser.foto : null) || null;
        const jabatan = d.jabatan || roleDefaultLabel;
        const statusPegawai = d.statusKepegawaian || 'Aktif';
        const fotoHtml = fotoPegawai
            ? `<button type="button" class="w-full h-full cursor-pointer" aria-label="Ganti foto profil" onclick="document.getElementById('fotoPegawaiInput').click()">
                 <img src="${escapeHtml(fotoPegawai)}" class="kartu-foto" alt="Foto pegawai">
               </button>`
            : `<button type="button" aria-label="Tambahkan foto profil" onclick="document.getElementById('fotoPegawaiInput').click()" class="kartu-avatar w-full h-full flex items-center justify-center bg-gray-100 hover:bg-gray-200 transition cursor-pointer">
                 <i class="fas fa-camera text-gray-400 text-2xl" aria-hidden="true"></i>
               </button>`;
        const tombolCetak = `
            <button type="button" onclick="window.print()" class="bg-[#14532d] text-white px-5 py-2.5 rounded-lg font-bold text-xs shadow hover:bg-[#123c25] transition inline-flex items-center justify-center gap-1.5">
                <i class="fas fa-print text-xs" aria-hidden="true"></i> Cetak
            </button>`;

        cardContainer.innerHTML = `
            <div class="kartu-front-wrap">
                <div class="kartu-landscape kartu-saya-card bg-white dark:bg-[#1b2920] rounded-2xl shadow-xl ring-1 ring-gray-100 dark:ring-white/10 overflow-hidden relative mx-auto">
                    <div class="kartu-header">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <img src="assets/img/logo-eduinsight-white.png?v=2" class="kartu-logo-madrasah" width="44" height="44" alt="Logo EduInsight">
                            <div class="min-w-0">
                                <h2 class="text-white font-black tracking-wide leading-none">KARTU ABSENSI</h2>
                                <p class="kartu-nama-madrasah">EDUINSIGHT ACADEMY</p>
                            </div>
                        </div>
                        <div class="absolute left-0 right-0 bottom-0 h-1 bg-gradient-to-r from-yellow-300 via-yellow-400 to-yellow-300"></div>
                    </div>
                    <div class="kartu-body">
                        <div class="kartu-info-row">
                            <div class="kartu-foto-wrap relative">
                                ${fotoHtml}
                            </div>
                            <div class="kartu-biodata flex-1 min-w-0">
                                <p class="text-[9px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-wider mb-0.5">Nama Lengkap</p>
                                <h3 class="kartu-name">${escapeHtml(namaPegawai)}</h3>
                                <div class="kartu-id mt-1.5">
                                    <p class="text-[8px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-wider">NIP / ID</p>
                                    <p class="kartu-nisn font-mono">${escapeHtml(cleanKode || '-')}</p>
                                </div>
                                <div class="kartu-tgl mt-1.5">
                                    <p class="text-[8px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-wider">Tanggal Lahir</p>
                                    <p class="kartu-tgl-val">${escapeHtml(tglLahir)}</p>
                                </div>
                                <div class="kartu-identitas-meta mt-1.5">
                                    <div>
                                        <p class="text-[8px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-wider">Jabatan</p>
                                        <p class="kartu-tgl-val">${escapeHtml(jabatan)}</p>
                                    </div>
                                    <div>
                                        <p class="text-[8px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-wider">Agama</p>
                                        <p class="kartu-tgl-val">${escapeHtml(d.agama || '—')}</p>
                                    </div>
                                    <div>
                                        <p class="text-[8px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-wider">Status</p>
                                        <p class="kartu-tgl-val">${escapeHtml(statusPegawai)}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="kartu-qr-zone kartu-qr-pelajar">
                            <div id="myQrcodePegawai" role="status">Memuat QR…</div>
                        </div>
                        <div class="kartu-alamat">
                            <p class="text-[8px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-wider">Alamat</p>
                            <p class="kartu-tgl-val">${escapeHtml(d.alamat || '—')}</p>
                        </div>
                    </div>
                    <input type="file" id="fotoPegawaiInput" accept="image/jpeg,image/png,image/webp" class="hidden" onchange="uploadFotoProfilPegawai(this)">
                </div>
            </div>
            <div class="kartu-back">
                <div class="kartu-back-brand">
                    <img src="assets/img/logo-eduinsight-nobg.png?v=2" width="100" height="100" alt="">
                    <div class="kartu-back-wordmark">
                        <strong>Kartu Absensi</strong>
                        <span>EDUINSIGHT ACADEMY</span>
                    </div>
                </div>
            </div>
            <div class="kartu-siswa-actions kartu-saya-actions">${tombolCetak}</div>
        `;

        const qrElement = cardContainer.querySelector('#myQrcodePegawai');
        if (!qrElement) return;
        if (!cleanKode) {
            qrElement.textContent = 'NIP belum tersedia.';
            return;
        }
        ensureLib('qrcodejs').then(function() {
            if (!qrElement.isConnected) return;
            qrElement.textContent = '';
            new QRCode(qrElement, {
                text: cleanKode,
                width: 120,
                height: 120,
                colorDark: '#243228',
                colorLight: 'rgba(0, 0, 0, 0)',
                correctLevel: QRCode.CorrectLevel.L
            });
        }).catch(function() {
            if (qrElement.isConnected) qrElement.textContent = 'QR belum bisa dimuat.';
        });
    })
    .withFailureHandler(function(err) {
        if (!cardView.classList.contains('active') || loadingCard.parentNode !== cardContainer) return;
        cardContainer.innerHTML = _psError('Gagal memuat kartu: ' + err);
    })
    .getProfilSaya(token);
}

function uploadFotoProfilPegawai(input) {
    const file = input && input.files && input.files[0];
    if (!file) return;
    const token = (currentUser && currentUser.token) || '';
    if (!currentUser) { showAlert('error', 'Sesi login tidak ditemukan'); return; }
    compressFotoKartu(file, function(fotoBase64) {
        showLoading();
        siakadRun
            .withSuccessHandler(function(res) {
                hideLoading();
                if (res && res.success) {
                    if (currentUser) {
                        currentUser.foto = res.foto || fotoBase64;
                        try { localStorage.setItem('absensiAppSession', JSON.stringify(currentUser)); } catch(err) {}
                    }
                    showAlert('success', 'Foto profil diperbarui!');
                    loadKartuAbsensi();
                } else {
                    showAlert('error', (res && res.message) || 'Gagal simpan foto');
                }
            })
            .withFailureHandler(function(err) {
                hideLoading();
                showAlert('error', 'Gagal simpan foto: ' + (err && err.message ? err.message : ''));
            })
            .updateFotoPegawai(token, fotoBase64);
    }, function(msg) {
        showAlert('error', msg);
    });
    input.value = '';
}
