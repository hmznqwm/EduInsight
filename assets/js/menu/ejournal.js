// menu/ejournal.js
// E-Journal Kegiatan & Arsip Dokumen (Admin, Kepala Sekolah, Sekretaris)

(function () {
    var _ejCache = [];
    var _ejFiltered = [];
    var _ejPage = 1;
    var _EJ_PAGE_SIZE = 10;
    var _ejPendingFile = { nama: '', data: '' };

    function _esc(str) {
        if (typeof escapeHtml === 'function') return escapeHtml(str);
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function _fmtDate(ymd) {
        if (!ymd) return '-';
        try {
            var d = new Date(ymd + 'T00:00:00');
            if (isNaN(d.getTime())) return ymd;
            return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
        } catch (e) {
            return ymd;
        }
    }

    function _statusBadge(status) {
        if (status === 'Disetujui') {
            return '<span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-[#14532d]/10 text-[#14532d] dark:bg-[#22c55e]/15 dark:text-[#4ade80]">Disetujui</span>';
        }
        return '<span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300">Menunggu</span>';
    }

    function _renderTable() {
        var kat = (document.getElementById('ejFilterKategori') || {}).value || '';
        var st = (document.getElementById('ejFilterStatus') || {}).value || '';
        var q = ((document.getElementById('ejSearchInput') || {}).value || '').trim().toLowerCase();

        _ejFiltered = _ejCache.filter(function (r) {
            if (kat && r.kategori !== kat) return false;
            if (st && r.status_review !== st) return false;
            if (q) {
                var hay = ((r.judul || '') + ' ' + (r.penulis || '') + ' ' + (r.ringkasan || '')).toLowerCase();
                if (hay.indexOf(q) === -1) return false;
            }
            return true;
        });

        var total = _ejFiltered.length;
        var tbody = document.getElementById('tbody-ejournal');
        var cardsEl = document.getElementById('ejournal-mobile-cards');
        var info = document.getElementById('info-ejournal');
        var prev = document.getElementById('btn-prev-ejournal');
        var next = document.getElementById('btn-next-ejournal');
        if (!tbody && !cardsEl) return;

        if (total === 0) {
            if (tbody) tbody.innerHTML = '<tr><td colspan="7" class="px-4 py-10 text-center text-gray-400">Belum ada data jurnal yang cocok.</td></tr>';
            if (cardsEl) cardsEl.innerHTML = '<div class="py-8 text-center text-xs text-gray-400">Belum ada data jurnal yang cocok.</div>';
            if (info) info.textContent = '0 dari 0';
            if (prev) prev.disabled = true;
            if (next) next.disabled = true;
            return;
        }

        var totalPages = Math.max(1, Math.ceil(total / _EJ_PAGE_SIZE));
        if (_ejPage > totalPages) _ejPage = totalPages;
        var startIdx = (_ejPage - 1) * _EJ_PAGE_SIZE;
        var paged = _ejFiltered.slice(startIdx, startIdx + _EJ_PAGE_SIZE);
        var canReview = currentUser && (currentUser.role === 'admin' || currentUser.role === 'kepsek');

        if (tbody) {
            tbody.innerHTML = paged.map(function (r, idx) {
                var lampIcon = Number(r.has_lampiran) === 1
                    ? ' <i class="fas fa-paperclip text-[#14532d] dark:text-[#4ade80] ml-1" title="Memiliki lampiran"></i>'
                    : '';
                return '<tr class="hover:bg-gray-50/70 dark:hover:bg-[#252c28]/70 transition">' +
                    '<td class="px-4 py-3 text-center text-gray-400 tabular-nums">' + (startIdx + idx + 1) + '</td>' +
                    '<td class="px-4 py-3 font-medium whitespace-nowrap">' + _esc(_fmtDate(r.tanggal)) + '</td>' +
                    '<td class="px-4 py-3 font-semibold text-gray-900 dark:text-white min-w-[200px]">' + _esc(r.judul) + lampIcon + '</td>' +
                    '<td class="px-4 py-3 whitespace-nowrap"><span class="px-2 py-0.5 rounded-md bg-gray-100 dark:bg-[#252c28] text-gray-700 dark:text-gray-300 text-[11px] font-medium">' + _esc(r.kategori) + '</span></td>' +
                    '<td class="px-4 py-3 whitespace-nowrap">' + _esc(r.penulis || '-') + '</td>' +
                    '<td class="px-4 py-3 whitespace-nowrap">' + _statusBadge(r.status_review) + '</td>' +
                    '<td class="px-4 py-3 text-center whitespace-nowrap">' +
                      '<div class="inline-flex items-center gap-1.5">' +
                        '<button type="button" onclick="viewEjournalDetail(' + Number(r.id) + ')" class="btn-aksi-tabel aksi-lihat" title="Lihat Detail"><i class="fas fa-eye"></i></button>' +
                        '<button type="button" onclick="openEjournalFormModal(' + Number(r.id) + ')" class="btn-aksi-tabel aksi-edit" title="Edit Jurnal"><i class="fas fa-edit"></i></button>' +
                        (canReview ? '<button type="button" onclick="openEjournalReviewModal(' + Number(r.id) + ')" class="btn-aksi-tabel aksi-lihat" title="Review / Persetujuan"><i class="fas fa-check-double"></i></button>' : '') +
                        '<button type="button" onclick="deleteEjournalEntry(' + Number(r.id) + ')" class="btn-aksi-tabel aksi-hapus" title="Hapus Jurnal"><i class="fas fa-trash"></i></button>' +
                      '</div>' +
                    '</td>' +
                '</tr>';
            }).join('');
        }

        if (cardsEl) {
            cardsEl.innerHTML = paged.map(function (r) {
                var lampIcon = Number(r.has_lampiran) === 1
                    ? ' <i class="fas fa-paperclip text-[#14532d] dark:text-[#4ade80] ml-1"></i>'
                    : '';
                return '<div class="rounded-xl border border-gray-200/80 dark:border-gray-700/80 bg-gray-50/70 dark:bg-[#252c28] p-3.5 space-y-2.5">' +
                    '<div class="flex items-center justify-between gap-2">' +
                      '<span class="text-[11px] font-medium text-gray-500 dark:text-gray-400">' + _esc(_fmtDate(r.tanggal)) + '</span>' +
                      _statusBadge(r.status_review) +
                    '</div>' +
                    '<h4 class="text-xs font-bold text-gray-900 dark:text-white leading-snug">' + _esc(r.judul) + lampIcon + '</h4>' +
                    '<div class="flex flex-wrap items-center gap-1.5 text-[11px] text-gray-600 dark:text-gray-300">' +
                      '<span class="px-2 py-0.5 rounded-md bg-white dark:bg-[#1e2420] border border-gray-200 dark:border-gray-700 font-medium">' + _esc(r.kategori) + '</span>' +
                      '<span>· ' + _esc(r.penulis || '-') + '</span>' +
                    '</div>' +
                    '<div class="pt-2 border-t border-gray-200/70 dark:border-gray-700/70 flex flex-wrap items-center justify-end gap-1.5">' +
                      '<button type="button" onclick="viewEjournalDetail(' + Number(r.id) + ')" class="btn-aksi-tabel aksi-lihat" title="Lihat Detail"><i class="fas fa-eye"></i></button>' +
                      '<button type="button" onclick="openEjournalFormModal(' + Number(r.id) + ')" class="btn-aksi-tabel aksi-edit" title="Edit Jurnal"><i class="fas fa-edit"></i></button>' +
                      (canReview ? '<button type="button" onclick="openEjournalReviewModal(' + Number(r.id) + ')" class="btn-aksi-tabel aksi-lihat" title="Review / Persetujuan"><i class="fas fa-check-double"></i></button>' : '') +
                      '<button type="button" onclick="deleteEjournalEntry(' + Number(r.id) + ')" class="btn-aksi-tabel aksi-hapus" title="Hapus Jurnal"><i class="fas fa-trash"></i></button>' +
                    '</div>' +
                '</div>';
            }).join('');
        }

        if (info) info.textContent = 'Menampilkan ' + (startIdx + 1) + '–' + (startIdx + paged.length) + ' dari ' + total + ' jurnal (Hal ' + _ejPage + '/' + totalPages + ')';
        if (prev) prev.disabled = _ejPage <= 1;
        if (next) next.disabled = _ejPage >= totalPages;
    }

    window.ejournalFilterChanged = function () {
        _ejPage = 1;
        _renderTable();
    };

    window.ejournalChangePage = function (delta) {
        var total = _ejFiltered.length;
        if (total === 0) return;
        var totalPages = Math.max(1, Math.ceil(total / _EJ_PAGE_SIZE));
        _ejPage = Math.min(totalPages, Math.max(1, _ejPage + delta));
        _renderTable();
    };

    window.loadEjournal = function () {
        if (!currentUser) return;
        showView('view-e-journal');
        setActiveMenu('E-Journal');
        if (typeof closeSidebarMobile === 'function') closeSidebarMobile();

        var tbody = document.getElementById('tbody-ejournal');
        if (tbody) tbody.innerHTML = '<tr><td colspan="7" class="px-4 py-8 text-center text-gray-400"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat data jurnal...</td></tr>';

        siakadRun
            .withSuccessHandler(function (res) {
                if (!res || !res.success) return;
                _ejCache = (res.data || []).map(function (x) {
                    x.status_review = (x.status_review === 'Disetujui') ? 'Disetujui' : 'Menunggu';
                    return x;
                });
                var tot = _ejCache.length;
                var app = _ejCache.filter(function (x) { return x.status_review === 'Disetujui'; }).length;
                var pen = tot - app;
                var eT = document.getElementById('statEjTotal');
                var eA = document.getElementById('statEjApproved');
                var eP = document.getElementById('statEjPending');
                if (eT) eT.textContent = tot;
                if (eA) eA.textContent = app;
                if (eP) eP.textContent = pen;
                _ejPage = 1;
                _renderTable();
            })
            .withFailureHandler(function () {
                if (tbody) tbody.innerHTML = '<tr><td colspan="7" class="px-4 py-8 text-center text-red-500">Gagal memuat data jurnal.</td></tr>';
            })
            .getEjournalList();
    };

    window.viewEjournalDetail = function (id) {
        var item = _ejCache.find(function (x) { return Number(x.id) === Number(id); });
        if (!item || typeof showModal !== 'function') return;
        var hasFile = Number(item.has_lampiran) === 1;
        showModal(
            '<div class="bg-white dark:bg-[#1e2420] rounded-2xl shadow-2xl overflow-hidden border border-gray-100 dark:border-gray-800">' +
              '<div class="px-5 py-4 bg-[#14532d] flex items-center justify-between gap-3">' +
                '<div class="min-w-0">' +
                  '<h3 class="text-sm font-bold text-white truncate">' + _esc(item.judul) + '</h3>' +
                  '<p class="text-[11px] text-white/75">' + _esc(_fmtDate(item.tanggal)) + ' · ' + _esc(item.kategori) + '</p>' +
                '</div>' +
                '<button type="button" onclick="closeModal()" class="text-white/70 hover:text-white p-1.5 rounded-lg hover:bg-white/10 transition"><i class="fas fa-times"></i></button>' +
              '</div>' +
              '<div class="p-5 space-y-3 text-xs bg-white dark:bg-[#1e2420] text-gray-700 dark:text-gray-200">' +
                '<div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-gray-100 dark:border-gray-800">' +
                  '<span>Penulis: <b>' + _esc(item.penulis || '-') + '</b></span>' +
                  _statusBadge(item.status_review) +
                '</div>' +
                '<div class="p-3.5 rounded-xl bg-gray-50 dark:bg-[#252c28] whitespace-pre-line leading-relaxed">' + _esc(item.ringkasan || '-') + '</div>' +
                (item.catatan_review ? '<div class="p-3 rounded-xl bg-amber-50/70 dark:bg-amber-900/20 border border-amber-200/70 dark:border-amber-800/40 text-amber-900 dark:text-amber-200"><b>Catatan Review:</b> ' + _esc(item.catatan_review) + '</div>' : '') +
                (hasFile ? '<div><button type="button" onclick="downloadEjournalAttachment(' + Number(item.id) + ')" class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-[#e8f1e9] dark:bg-[#23392a] text-[#14532d] dark:text-[#d8f3dc] font-semibold hover:opacity-90 transition"><i class="fas fa-download"></i> Unduh Lampiran (' + _esc(item.lampiran_nama || 'file') + ')</button></div>' : '') +
              '</div>' +
              '<div class="px-5 py-3 bg-gray-50 dark:bg-[#252c28] border-t border-gray-100 dark:border-gray-800 flex justify-end">' +
                '<button type="button" onclick="closeModal()" class="px-4 py-1.5 rounded-xl text-xs font-semibold bg-white dark:bg-[#1e2420] border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200">Tutup</button>' +
              '</div>' +
            '</div>',
            'max-w-lg'
        );
    };

    window.downloadEjournalAttachment = function (id) {
        siakadRun
            .withSuccessHandler(function (res) {
                if (!res || !res.success || !res.data) {
                    if (typeof showAlert === 'function') showAlert((res && res.message) || 'Lampiran gagal diunduh.', 'error');
                    return;
                }
                var a = document.createElement('a');
                a.href = res.data;
                a.download = res.nama || 'lampiran';
                document.body.appendChild(a);
                a.click();
                a.remove();
            })
            .getEjournalAttachment(id);
    };

    window.ejournalHandleFile = function (input) {
        _ejPendingFile = { nama: '', data: '' };
        var lbl = document.getElementById('ejLampiranLabel');
        var file = input && input.files && input.files[0];
        if (!file) { if (lbl) lbl.textContent = 'Opsional · PDF / PNG / JPG (maks 3 MB)'; return; }
        if (file.size > 3 * 1024 * 1024) {
            if (typeof showAlert === 'function') showAlert('Ukuran file maksimal 3 MB.', 'error');
            input.value = '';
            return;
        }
        var reader = new FileReader();
        reader.onload = function (ev) {
            _ejPendingFile = { nama: file.name, data: String(ev.target.result || '') };
            if (lbl) lbl.textContent = 'Terpilih: ' + file.name;
        };
        reader.readAsDataURL(file);
    };

    window.openEjournalFormModal = function (id) {
        var item = id ? _ejCache.find(function (x) { return Number(x.id) === Number(id); }) : null;
        _ejPendingFile = { nama: '', data: '' };
        var today = new Date().toISOString().split('T')[0];
        var kats = ['Kegiatan Sekolah', 'Notulensi Rapat', 'Bimbingan & Konseling', 'Surat & Arsip', 'Laporan Administrasi'];
        var katOpts = kats.map(function (k) {
            var sel = (item && item.kategori === k) ? 'selected' : '';
            return '<option value="' + _esc(k) + '" ' + sel + '>' + _esc(k) + '</option>';
        }).join('');
        var defPenulis = item ? (item.penulis || '') : (currentUser && (currentUser.nama || currentUser.username)) || 'Sekretaris';

        showModal(
            '<form onsubmit="submitEjournalForm(event,' + (item ? Number(item.id) : 0) + ')" class="bg-white dark:bg-[#1e2420] rounded-2xl shadow-2xl overflow-hidden border border-gray-100 dark:border-gray-800">' +
              '<div class="px-5 py-4 bg-[#14532d] flex items-center justify-between gap-3">' +
                '<h3 class="text-sm font-bold text-white">' + (item ? 'Edit Jurnal' : 'Tambah Jurnal Baru') + '</h3>' +
                '<button type="button" onclick="closeModal()" class="text-white/70 hover:text-white p-1.5 rounded-lg hover:bg-white/10 transition"><i class="fas fa-times"></i></button>' +
              '</div>' +
              '<div class="p-5 space-y-3 text-xs bg-white dark:bg-[#1e2420]">' +
                '<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">' +
                  '<label class="block font-semibold text-gray-600 dark:text-gray-300">Tanggal<input type="date" id="ejFormTanggal" value="' + _esc(item ? item.tanggal : today) + '" required class="mt-1 w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-800 dark:text-gray-100"></label>' +
                  '<label class="block font-semibold text-gray-600 dark:text-gray-300">Kategori<select id="ejFormKategori" class="mt-1 w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-800 dark:text-gray-100">' + katOpts + '</select></label>' +
                '</div>' +
                '<label class="block font-semibold text-gray-600 dark:text-gray-300">Judul Jurnal<input type="text" id="ejFormJudul" value="' + _esc(item ? item.judul : '') + '" required placeholder="Contoh: Notulensi Rapat Evaluasi..." class="mt-1 w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-800 dark:text-gray-100"></label>' +
                '<label class="block font-semibold text-gray-600 dark:text-gray-300">Penulis / Penanggung Jawab<input type="text" id="ejFormPenulis" value="' + _esc(defPenulis) + '" required class="mt-1 w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-800 dark:text-gray-100"></label>' +
                '<label class="block font-semibold text-gray-600 dark:text-gray-300">Isi / Ringkasan Jurnal<textarea id="ejFormRingkasan" rows="4" required placeholder="Tulis ringkasan kegiatan, hasil rapat, atau arsip..." class="mt-1 w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-800 dark:text-gray-100">' + _esc(item ? item.ringkasan : '') + '</textarea></label>' +
                '<div>' +
                  '<label class="block font-semibold text-gray-600 dark:text-gray-300 mb-1">Lampiran Dokumen</label>' +
                  '<input type="file" accept=".pdf,image/png,image/jpeg,image/webp" onchange="ejournalHandleFile(this)" class="w-full text-xs text-gray-600 dark:text-gray-300">' +
                  '<p id="ejLampiranLabel" class="text-[11px] text-gray-400 mt-1">' + (item && item.lampiran_nama ? ('Saat ini: ' + _esc(item.lampiran_nama)) : 'Opsional · PDF / PNG / JPG (maks 3 MB)') + '</p>' +
                '</div>' +
              '</div>' +
              '<div class="px-5 py-3 bg-gray-50 dark:bg-[#252c28] border-t border-gray-100 dark:border-gray-800 flex justify-end gap-2">' +
                '<button type="button" onclick="closeModal()" class="px-4 py-2 rounded-xl text-xs font-semibold bg-white dark:bg-[#1e2420] border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200">Batal</button>' +
                '<button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-[#14532d] hover:bg-[#123c25] text-white">Simpan</button>' +
              '</div>' +
            '</form>',
            'max-w-lg'
        );
    };

    window.submitEjournalForm = function (e, id) {
        if (e) e.preventDefault();
        var payload = {
            id: id || 0,
            tanggal: (document.getElementById('ejFormTanggal') || {}).value || '',
            kategori: (document.getElementById('ejFormKategori') || {}).value || 'Kegiatan Sekolah',
            judul: ((document.getElementById('ejFormJudul') || {}).value || '').trim(),
            penulis: ((document.getElementById('ejFormPenulis') || {}).value || '').trim(),
            ringkasan: ((document.getElementById('ejFormRingkasan') || {}).value || '').trim(),
            lampiranNama: _ejPendingFile.nama || '',
            lampiranData: _ejPendingFile.data || ''
        };
        siakadRun
            .withSuccessHandler(function (res) {
                if (res && res.success) {
                    if (typeof closeModal === 'function') closeModal();
                    if (typeof showAlert === 'function') showAlert(res.message || 'Jurnal tersimpan.', 'success');
                    window.loadEjournal();
                } else if (typeof showAlert === 'function') {
                    showAlert((res && res.message) || 'Gagal menyimpan jurnal.', 'error');
                }
            })
            .saveEjournal(payload);
    };

    window.openEjournalReviewModal = function (id) {
        var item = _ejCache.find(function (x) { return Number(x.id) === Number(id); });
        if (!item || typeof showModal !== 'function') return;
        var opts = ['Menunggu', 'Disetujui'].map(function (st) {
            return '<option value="' + st + '" ' + (item.status_review === st ? 'selected' : '') + '>' + st + '</option>';
        }).join('');
        showModal(
            '<form onsubmit="submitEjournalReview(event,' + Number(id) + ')" class="bg-white dark:bg-[#1e2420] rounded-2xl shadow-2xl overflow-hidden border border-gray-100 dark:border-gray-800">' +
              '<div class="px-5 py-4 bg-[#14532d] flex items-center justify-between gap-3">' +
                '<h3 class="text-sm font-bold text-white">Review Jurnal</h3>' +
                '<button type="button" onclick="closeModal()" class="text-white/70 hover:text-white p-1.5 rounded-lg hover:bg-white/10 transition"><i class="fas fa-times"></i></button>' +
              '</div>' +
              '<div class="p-5 space-y-3 text-xs bg-white dark:bg-[#1e2420]">' +
                '<p class="font-bold text-gray-900 dark:text-white">' + _esc(item.judul) + '</p>' +
                '<label class="block font-semibold text-gray-600 dark:text-gray-300">Status Review<select id="ejRevStatus" class="mt-1 w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-800 dark:text-gray-100">' + opts + '</select></label>' +
                '<label class="block font-semibold text-gray-600 dark:text-gray-300">Catatan Kepala Sekolah / Admin<textarea id="ejRevCatatan" rows="3" placeholder="Tambahkan catatan arahan atau persetujuan..." class="mt-1 w-full bg-gray-50 dark:bg-[#252c28] border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-800 dark:text-gray-100">' + _esc(item.catatan_review || '') + '</textarea></label>' +
              '</div>' +
              '<div class="px-5 py-3 bg-gray-50 dark:bg-[#252c28] border-t border-gray-100 dark:border-gray-800 flex justify-end gap-2">' +
                '<button type="button" onclick="closeModal()" class="px-4 py-2 rounded-xl text-xs font-semibold bg-white dark:bg-[#1e2420] border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200">Batal</button>' +
                '<button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-[#14532d] hover:bg-[#123c25] text-white">Simpan Status</button>' +
              '</div>' +
            '</form>',
            'max-w-md'
        );
    };

    window.submitEjournalReview = function (e, id) {
        if (e) e.preventDefault();
        var status = (document.getElementById('ejRevStatus') || {}).value || 'Disetujui';
        var catatan = ((document.getElementById('ejRevCatatan') || {}).value || '').trim();
        siakadRun
            .withSuccessHandler(function (res) {
                if (res && res.success) {
                    if (typeof closeModal === 'function') closeModal();
                    if (typeof showAlert === 'function') showAlert(res.message || 'Status review diperbarui.', 'success');
                    window.loadEjournal();
                } else if (typeof showAlert === 'function') {
                    showAlert((res && res.message) || 'Gagal memperbarui status.', 'error');
                }
            })
            .updateStatusEjournal(id, status, catatan);
    };

    window.deleteEjournalEntry = function (id) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Hapus Jurnal?',
                text: 'Data jurnal yang dihapus tidak dapat dikembalikan.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                confirmButtonText: 'Hapus',
                cancelButtonText: 'Batal'
            }).then(function (r) {
                if (!r.isConfirmed) return;
                siakadRun.withSuccessHandler(function (res) {
                    if (res && res.success) {
                        if (typeof showAlert === 'function') showAlert(res.message || 'Jurnal dihapus.', 'success');
                        window.loadEjournal();
                    }
                }).deleteEjournal(id);
            });
        }
    };
})();
