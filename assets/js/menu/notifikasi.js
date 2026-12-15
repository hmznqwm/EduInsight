// menu/notifikasi.js
// Halaman Notifikasi (semua role) dan Kirim Pesan (khusus admin)

(function() {
    var _allNotif = [];
    var _currentFilter = 'all';
    var _recipientsCache = [];
    var _badgeTimer = null;

    var _kategoriMeta = {
        pesan:      { label: 'Pesan',       icon: 'fa-envelope' },
        pengumuman: { label: 'Pengumuman',  icon: 'fa-bullhorn' },
        libur:      { label: 'Hari Libur',  icon: 'fa-calendar-xmark' },
        spp:        { label: 'SPP',         icon: 'fa-file-invoice-dollar' },
        tabungan:   { label: 'Tabungan',    icon: 'fa-piggy-bank' },
        izin:       { label: 'Perizinan',   icon: 'fa-hand-paper' },
        nilai:      { label: 'Nilai',       icon: 'fa-star-half-stroke' },
        absensi:    { label: 'Absensi',     icon: 'fa-clipboard-check' },
        umum:       { label: 'Sistem',      icon: 'fa-bell' }
    };

    function _formatWaktu(str) {
        if (!str) return '-';
        var normalized = String(str).replace(' ', 'T');
        var d = new Date(normalized);
        if (isNaN(d.getTime())) return str;
        return d.toLocaleDateString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    function _updateBadgeUI(unreadCount) {
        var count = parseInt(unreadCount, 10) || 0;
        var badgeEl = document.getElementById('badge-notifikasi');
        if (badgeEl) {
            if (count > 0) {
                badgeEl.textContent = count > 99 ? '99+' : String(count);
                badgeEl.style.display = 'inline-flex';
            } else {
                badgeEl.style.display = 'none';
            }
        }
        var topbarBadgeEl = document.getElementById('topbarNotifBadge');
        if (topbarBadgeEl) {
            if (count > 0) {
                topbarBadgeEl.textContent = count > 99 ? '99+' : String(count);
                topbarBadgeEl.classList.remove('hidden');
            } else {
                topbarBadgeEl.classList.add('hidden');
            }
        }
        var pillEl = document.getElementById('notifikasiUnreadCountPill');
        if (pillEl) {
            if (count > 0) {
                pillEl.textContent = count + ' baru';
                pillEl.classList.remove('hidden');
            } else {
                pillEl.classList.add('hidden');
            }
        }
        var markAllBtn = document.getElementById('btnMarkAllNotifRead');
        if (markAllBtn) {
            markAllBtn.disabled = count === 0;
            markAllBtn.classList.toggle('opacity-50', count === 0);
            markAllBtn.classList.toggle('cursor-not-allowed', count === 0);
        }
    }

    function _renderNotifikasiList() {
        var container = document.getElementById('notifikasiListContainer');
        if (!container) return;

        var items = _allNotif.filter(function(item) {
            if (_currentFilter === 'all') return true;
            if (_currentFilter === 'unread') return !item.is_read;
            return (item.kategori || 'umum') === _currentFilter;
        });

        if (items.length === 0) {
            container.innerHTML =
                '<div class="bg-white dark:bg-[#1e2420] p-8 rounded-2xl border border-gray-100 dark:border-gray-800 text-center">' +
                    '<div class="w-10 h-10 rounded-full bg-gray-100 dark:bg-gray-800 text-gray-400 flex items-center justify-center mx-auto mb-3">' +
                        '<i class="fas fa-bell-slash text-sm"></i>' +
                    '</div>' +
                    '<p class="text-sm font-medium text-gray-700 dark:text-gray-200">Belum ada notifikasi</p>' +
                    '<p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Pemberitahuan baru akan muncul di halaman ini.</p>' +
                '</div>';
            return;
        }

        var html = '';
        items.forEach(function(item) {
            var meta = _kategoriMeta[item.kategori] || _kategoriMeta.umum;
            var unread = !item.is_read;
            var cardClass = unread
                ? 'bg-white dark:bg-[#1e2420] border-[#14532d]/30 dark:border-[#22c55e]/30'
                : 'bg-white dark:bg-[#1e2420] border-gray-100 dark:border-gray-800 opacity-90';
            var dotHtml = unread
                ? '<span class="w-2 h-2 rounded-full bg-[#14532d] dark:bg-[#4ade80] shrink-0" title="Belum dibaca"></span>'
                : '';

            html +=
                '<div class="p-3.5 sm:p-4 rounded-2xl border shadow-sm transition min-w-0 ' + cardClass + '">' +
                    '<div class="flex items-start gap-3 min-w-0">' +
                        '<div class="w-9 h-9 rounded-xl bg-gray-100 dark:bg-[#252c28] text-gray-600 dark:text-gray-300 flex items-center justify-center shrink-0 mt-0.5">' +
                            '<i class="fas ' + meta.icon + ' text-sm"></i>' +
                        '</div>' +
                        '<div class="flex-1 min-w-0">' +
                            '<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-2 min-w-0">' +
                                '<div class="flex items-center gap-2 min-w-0">' +
                                    dotHtml +
                                    '<h4 class="text-sm font-semibold text-gray-900 dark:text-gray-100 break-words">' + escapeHtml(item.judul || 'Notifikasi') + '</h4>' +
                                '</div>' +
                                '<span class="text-[11px] font-medium text-gray-500 dark:text-gray-400 tabular-nums shrink-0">' + escapeHtml(_formatWaktu(item.created_at)) + '</span>' +
                            '</div>' +
                            '<p class="text-xs text-gray-600 dark:text-gray-300 mt-1.5 leading-relaxed whitespace-pre-line break-words">' + escapeHtml(item.pesan || '') + '</p>' +
                            '<div class="flex flex-wrap items-center justify-between gap-2 mt-3 pt-2.5 border-t border-gray-100 dark:border-gray-800">' +
                                '<div class="flex items-center gap-2 text-[11px] text-gray-500 dark:text-gray-400">' +
                                    '<span class="px-2 py-0.5 rounded-md bg-gray-100 dark:bg-[#252c28] text-gray-700 dark:text-gray-300 font-medium">' + escapeHtml(meta.label) + '</span>' +
                                    '<span>Dari: ' + escapeHtml(item.pengirim || 'Sistem') + '</span>' +
                                '</div>' +
                                (unread
                                    ? '<button type="button" onclick="markSingleNotifikasiRead(' + Number(item.id) + ')" class="text-xs font-medium text-[#14532d] dark:text-[#4ade80] hover:underline">Tandai dibaca</button>'
                                    : '<span class="text-[11px] text-gray-400">Sudah dibaca</span>') +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>';
        });

        container.innerHTML = html;
    }

    window.setNotifikasiFilter = function(filter) {
        _currentFilter = filter || 'all';
        var tabs = document.querySelectorAll('#notifikasiFilterTabs .notif-tab-btn');
        tabs.forEach(function(btn) {
            var isMatch = btn.getAttribute('data-filter') === _currentFilter;
            btn.classList.toggle('bg-[#14532d]', isMatch);
            btn.classList.toggle('text-white', isMatch);
            btn.classList.toggle('text-gray-600', !isMatch);
            btn.classList.toggle('dark:text-gray-300', !isMatch);
        });
        _renderNotifikasiList();
    };

    window.refreshNotifikasiBadge = function() {
        if (!currentUser) return;
        siakadRun
            .withSuccessHandler(function(res) {
                if (res && res.success) {
                    _updateBadgeUI(res.unreadCount || 0);
                }
            })
            .withFailureHandler(function() {})
            .getNotifikasiSaya(currentUser.token || '', 1);
    };

    window.startNotifikasiPolling = function() {
        if (_badgeTimer) clearInterval(_badgeTimer);
        window.refreshNotifikasiBadge();
        _badgeTimer = setInterval(function() {
            if (currentUser) {
                window.refreshNotifikasiBadge();
            }
        }, 60000);
    };

    window.loadNotifikasi = function() {
        if (!currentUser) return;
        showView('view-notifikasi');
        setActiveMenu('Notifikasi');
        if (typeof closeSidebarMobile === 'function') closeSidebarMobile();

        var container = document.getElementById('notifikasiListContainer');
        if (container && _allNotif.length === 0) {
            container.innerHTML = '<div class="bg-white dark:bg-[#1e2420] p-8 rounded-2xl border border-gray-100 dark:border-gray-800 text-center text-xs text-gray-500">Memuat notifikasi...</div>';
        }

        siakadRun
            .withSuccessHandler(function(res) {
                if (!res || !res.success) {
                    if (container) {
                        container.innerHTML = '<div class="bg-white dark:bg-[#1e2420] p-6 rounded-2xl border border-gray-100 dark:border-gray-800 text-center text-xs text-red-600">' + escapeHtml((res && res.message) || 'Gagal memuat notifikasi') + '</div>';
                    }
                    return;
                }
                _allNotif = res.data || [];
                _updateBadgeUI(res.unreadCount || 0);
                _renderNotifikasiList();
            })
            .withFailureHandler(function(err) {
                if (container) {
                    container.innerHTML = '<div class="bg-white dark:bg-[#1e2420] p-6 rounded-2xl border border-gray-100 dark:border-gray-800 text-center text-xs text-red-600">' + escapeHtml(err && err.message ? err.message : 'Gagal menghubungi server') + '</div>';
                }
            })
            .getNotifikasiSaya(currentUser.token || '', 100);
    };

    window.markSingleNotifikasiRead = function(id) {
        if (!currentUser) return;
        siakadRun
            .withSuccessHandler(function(res) {
                if (res && res.success) {
                    _allNotif = _allNotif.map(function(n) {
                        if (Number(n.id) === Number(id)) n.is_read = true;
                        return n;
                    });
                    var unread = _allNotif.filter(function(n) { return !n.is_read; }).length;
                    _updateBadgeUI(unread);
                    _renderNotifikasiList();
                }
            })
            .withFailureHandler(function() {})
            .markNotifikasiRead(currentUser.token || '', id, false);
    };

    window.markAllNotifikasiRead = function() {
        if (!currentUser) return;
        siakadRun
            .withSuccessHandler(function(res) {
                if (res && res.success) {
                    _allNotif = _allNotif.map(function(n) {
                        n.is_read = true;
                        return n;
                    });
                    _updateBadgeUI(0);
                    _renderNotifikasiList();
                    if (typeof showAlert === 'function') showAlert('Semua notifikasi ditandai dibaca.', 'success');
                }
            })
            .withFailureHandler(function() {
                if (typeof showAlert === 'function') showAlert('Gagal memperbarui status notifikasi.', 'error');
            })
            .markNotifikasiRead(currentUser.token || '', null, true);
    };

    function _renderRecipientsOptions(filterText) {
        var select = document.getElementById('pesanTargetUser');
        if (!select) return;
        var q = String(filterText || '').trim().toLowerCase();
        var filtered = _recipientsCache.filter(function(u) {
            if (!q) return true;
            var hay = ((u.nama || '') + ' ' + (u.identifier || '') + ' ' + (u.role || '') + ' ' + (u.detail || '')).toLowerCase();
            return hay.indexOf(q) !== -1;
        });

        if (filtered.length === 0) {
            select.innerHTML = '<option value="">Tidak ada pengguna cocok</option>';
            return;
        }

        var html = '';
        filtered.slice(0, 150).forEach(function(u) {
            var label = (u.nama || u.identifier) + ' (' + u.role + (u.detail ? ' - ' + u.detail : '') + ') [' + u.identifier + ']';
            html += '<option value="' + escapeHtml(u.identifier) + '">' + escapeHtml(label) + '</option>';
        });
        select.innerHTML = html;
    }

    window.filterPesanRecipients = function() {
        var input = document.getElementById('pesanUserSearch');
        _renderRecipientsOptions(input ? input.value : '');
    };

    window.onPesanTargetTypeChange = function() {
        var typeEl = document.getElementById('pesanTargetType');
        var roleWrap = document.getElementById('pesanTargetRoleWrap');
        var userWrap = document.getElementById('pesanTargetUserWrap');
        if (!typeEl || !roleWrap || !userWrap) return;

        var val = typeEl.value;
        roleWrap.classList.toggle('hidden', val !== 'role');
        userWrap.classList.toggle('hidden', val !== 'user');

        if (val === 'user' && _recipientsCache.length === 0 && currentUser) {
            siakadRun
                .withSuccessHandler(function(res) {
                    if (res && res.success) {
                        _recipientsCache = res.data || [];
                        window.filterPesanRecipients();
                    }
                })
                .withFailureHandler(function() {})
                .getNotifikasiRecipients(currentUser.token || '');
        }
    };

    var _sentHistoryCache = [];
    var _sentHistoryPage = 1;
    var _SENT_HISTORY_PAGE_SIZE = 10;

    window.pesanTerkirimChangePage = function(delta) {
        var total = _sentHistoryCache.length;
        if (total === 0) return;
        var totalPages = Math.max(1, Math.ceil(total / _SENT_HISTORY_PAGE_SIZE));
        _sentHistoryPage = Math.min(Math.max(1, _sentHistoryPage + delta), totalPages);
        _renderSentHistory(_sentHistoryCache, true);
    };

    function _renderSentHistory(rows, keepPage) {
        var list = document.getElementById('pesanTerkirimList');
        var countEl = document.getElementById('pesanTerkirimCount');
        var footer = document.getElementById('footer-pesan-terkirim');
        var infoEl = document.getElementById('info-pesan-terkirim');
        var prevBtn = document.getElementById('btn-prev-pesan-terkirim');
        var nextBtn = document.getElementById('btn-next-pesan-terkirim');
        if (!list) return;

        if (!keepPage) {
            _sentHistoryCache = (rows || []).slice().sort(function(a, b) {
                var ta = String(a.created_at || '');
                var tb = String(b.created_at || '');
                if (tb !== ta) return tb > ta ? 1 : -1;
                return (Number(b.id) || 0) - (Number(a.id) || 0);
            });
            _sentHistoryPage = 1;
        }

        var items = _sentHistoryCache;
        if (countEl) countEl.textContent = items.length + ' pesan';

        if (items.length === 0) {
            list.innerHTML = '<div class="p-6 text-center text-xs text-gray-500">Belum ada pesan yang dikirim oleh admin.</div>';
            if (footer) footer.classList.remove('hidden');
            if (infoEl) infoEl.textContent = '0 pesan';
            if (prevBtn) prevBtn.disabled = true;
            if (nextBtn) nextBtn.disabled = true;
            return;
        }

        var totalPages = Math.max(1, Math.ceil(items.length / _SENT_HISTORY_PAGE_SIZE));
        if (_sentHistoryPage > totalPages) _sentHistoryPage = totalPages;
        var startIdx = (_sentHistoryPage - 1) * _SENT_HISTORY_PAGE_SIZE;
        var pagedItems = items.slice(startIdx, startIdx + _SENT_HISTORY_PAGE_SIZE);

        var html = '';
        pagedItems.forEach(function(row) {
            var meta = _kategoriMeta[row.kategori] || _kategoriMeta.pesan;
            var targetLabel = row.target_type === 'all'
                ? 'Semua Pengguna'
                : (row.target_type === 'role' ? 'Role: ' + row.target_identifier : 'User: ' + row.target_identifier);

            html +=
                '<div class="p-3.5 rounded-xl border border-gray-100 dark:border-gray-800 bg-gray-50/70 dark:bg-[#252c28]/60 min-w-0">' +
                    '<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-2 min-w-0">' +
                        '<h5 class="text-sm font-semibold text-gray-900 dark:text-gray-100 break-words">' + escapeHtml(row.judul || '-') + '</h5>' +
                        '<span class="text-[11px] text-gray-500 dark:text-gray-400 tabular-nums shrink-0">' + escapeHtml(_formatWaktu(row.created_at)) + '</span>' +
                    '</div>' +
                    '<p class="text-xs text-gray-600 dark:text-gray-300 mt-1.5 whitespace-pre-line break-words">' + escapeHtml(row.pesan || '') + '</p>' +
                    '<div class="flex flex-wrap items-center gap-2 mt-2.5 text-[11px] text-gray-500 dark:text-gray-400">' +
                        '<span class="px-2 py-0.5 rounded-md bg-white dark:bg-[#1e2420] border border-gray-200 dark:border-gray-700 font-medium text-gray-700 dark:text-gray-300">' + escapeHtml(meta.label) + '</span>' +
                        '<span class="px-2 py-0.5 rounded-md bg-[#14532d]/10 text-[#14532d] dark:bg-[#22c55e]/15 dark:text-[#4ade80] font-medium">' + escapeHtml(targetLabel) + '</span>' +
                        '<span>Pengirim: ' + escapeHtml(row.pengirim || 'Admin') + '</span>' +
                    '</div>' +
                '</div>';
        });

        list.innerHTML = html;
        if (footer) footer.classList.remove('hidden');
        if (infoEl) infoEl.textContent = 'Menampilkan ' + (startIdx + 1) + '-' + Math.min(startIdx + _SENT_HISTORY_PAGE_SIZE, items.length) + ' dari ' + items.length + ' pesan (Hal ' + _sentHistoryPage + '/' + totalPages + ')';
        if (prevBtn) prevBtn.disabled = _sentHistoryPage <= 1;
        if (nextBtn) nextBtn.disabled = _sentHistoryPage >= totalPages;
    }

    window.loadKirimPesan = function() {
        if (!currentUser) return;
        showView('view-kirim-pesan');
        setActiveMenu('Kirim Pesan');
        if (typeof closeSidebarMobile === 'function') closeSidebarMobile();

        var list = document.getElementById('pesanTerkirimList');
        if (list) list.innerHTML = '<div class="p-6 text-center text-xs text-gray-500">Memuat riwayat pesan...</div>';

        siakadRun
            .withSuccessHandler(function(res) {
                if (res && res.success) {
                    _renderSentHistory(res.data || []);
                } else if (list) {
                    list.innerHTML = '<div class="p-6 text-center text-xs text-red-600">Gagal memuat riwayat pesan.</div>';
                }
            })
            .withFailureHandler(function() {
                if (list) list.innerHTML = '<div class="p-6 text-center text-xs text-red-600">Gagal menghubungi server.</div>';
            })
            .getPesanTerkirim(currentUser.token || '');
    };

    window.submitKirimPesan = function(e) {
        if (e) e.preventDefault();
        if (!currentUser) return;

        var targetType = (document.getElementById('pesanTargetType') || {}).value || 'all';
        var targetIdentifier = '';
        if (targetType === 'role') {
            targetIdentifier = (document.getElementById('pesanTargetRole') || {}).value || '';
        } else if (targetType === 'user') {
            targetIdentifier = (document.getElementById('pesanTargetUser') || {}).value || '';
        }
        var kategori = (document.getElementById('pesanKategori') || {}).value || 'pesan';
        var judul = ((document.getElementById('pesanJudul') || {}).value || '').trim();
        var pesan = ((document.getElementById('pesanIsi') || {}).value || '').trim();

        if (targetType !== 'all' && !targetIdentifier) {
            if (typeof showAlert === 'function') showAlert('Pilih penerima pesan terlebih dahulu.', 'error');
            return;
        }
        if (!judul || !pesan) {
            if (typeof showAlert === 'function') showAlert('Judul dan isi pesan wajib diisi.', 'error');
            return;
        }

        var btn = document.getElementById('btnSubmitKirimPesan');
        if (btn) {
            btn.disabled = true;
            btn.classList.add('opacity-60');
        }

        siakadRun
            .withSuccessHandler(function(res) {
                if (btn) {
                    btn.disabled = false;
                    btn.classList.remove('opacity-60');
                }
                if (res && res.success) {
                    var jEl = document.getElementById('pesanJudul');
                    var pEl = document.getElementById('pesanIsi');
                    if (jEl) jEl.value = '';
                    if (pEl) pEl.value = '';
                    if (typeof showAlert === 'function') showAlert(res.message || 'Pesan berhasil dikirim.', 'success');
                    window.loadKirimPesan();
                    window.refreshNotifikasiBadge();
                } else {
                    if (typeof showAlert === 'function') showAlert((res && res.message) || 'Gagal mengirim pesan.', 'error');
                }
            })
            .withFailureHandler(function(err) {
                if (btn) {
                    btn.disabled = false;
                    btn.classList.remove('opacity-60');
                }
                if (typeof showAlert === 'function') showAlert((err && err.message) || 'Gagal menghubungi server.', 'error');
            })
            .sendPesanNotifikasi(currentUser.token || '', targetType, targetIdentifier, kategori, judul, pesan);
    };
})();
