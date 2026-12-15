// menu/statistika.js
// 4 Menu Statistika Terpisah di Role Admin:
// 1. Tren Kehadiran & Keterlambatan Harian
// 2. Perbandingan Kehadiran & Nilai per Kelas
// 3. Rata-rata Nilai & Ketuntasan per Mata Pelajaran
// 4. Distribusi Segmen Risiko Siswa

(function () {
    var _PAGE_SIZE = 10;
    var _charts = {};
    var _kelasLoaded = false;
    var _state = {
        tren:   { rows: [], page: 1, data: null },
        kelas:  { rows: [], page: 1, data: null },
        mapel:  { rows: [], page: 1, data: null },
        risiko: { rows: [], page: 1, data: null }
    };

    var _tabMeta = {
        tren:   { viewId: 'view-stat-tren',   menuName: 'Tren Kehadiran' },
        kelas:  { viewId: 'view-stat-kelas',  menuName: 'Perbandingan Kelas' },
        mapel:  { viewId: 'view-stat-mapel',  menuName: 'Ketuntasan Mapel' },
        risiko: { viewId: 'view-stat-risiko', menuName: 'Segmen Risiko' }
    };

    function _esc(str) {
        if (typeof escapeHtml === 'function') return escapeHtml(str);
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function _isDark() {
        return document.documentElement.classList.contains('dark');
    }

    function _destroyChart(key) {
        if (_charts[key] && typeof _charts[key].destroy === 'function') {
            _charts[key].destroy();
        }
        _charts[key] = null;
    }

    function _populateKelasSelects(options) {
        var waliLock = (typeof currentUser !== 'undefined' && currentUser && (currentUser.role === 'guru' || currentUser.role === 'walikelas'))
            ? String(currentUser.kelasWali || '').split(',')[0].trim()
            : '';
        if (waliLock) {
            ['statTrenKelas', 'statMapelKelas', 'statRisikoKelas'].forEach(function (id) {
                var sel = document.getElementById(id);
                if (!sel) return;
                sel.innerHTML = '<option value="' + _esc(waliLock) + '">' + _esc(waliLock) + ' (Kelas Wali)</option>';
                sel.value = waliLock;
                sel.disabled = true;
            });
            _kelasLoaded = true;
            return;
        }
        if (_kelasLoaded || !Array.isArray(options)) return;
        ['statTrenKelas', 'statMapelKelas', 'statRisikoKelas'].forEach(function (id) {
            var sel = document.getElementById(id);
            if (!sel) return;
            sel.disabled = false;
            options.forEach(function (kl) {
                var opt = document.createElement('option');
                opt.value = kl;
                opt.textContent = kl;
                sel.appendChild(opt);
            });
        });
        _kelasLoaded = true;
    }

    function _updateFooter(key, total, shownLen, startIdx) {
        var infoEl = document.getElementById('info-stat-' + key);
        var prevBtn = document.getElementById('btn-prev-stat-' + key);
        var nextBtn = document.getElementById('btn-next-stat-' + key);
        var totalPages = Math.max(1, Math.ceil(total / _PAGE_SIZE));
        var page = _state[key].page;

        if (infoEl) {
            infoEl.textContent = total === 0
                ? '0 dari 0'
                : ('Menampilkan ' + (startIdx + 1) + '–' + (startIdx + shownLen) + ' dari ' + total + ' data (Hal ' + page + '/' + totalPages + ')');
        }
        if (prevBtn) prevBtn.disabled = (total === 0 || page <= 1);
        if (nextBtn) nextBtn.disabled = (total === 0 || page >= totalPages);
    }

    function _renderTren(res) {
        var t = (res.charts && res.charts.trendKehadiran) || {};
        var dates = t.dates || [];
        var labels = t.labels || [];
        var hadir = t.hadir || [];
        var telat = t.terlambat || [];
        var absen = t.tidakHadir || [];

        var sumH = hadir.reduce(function (a, b) { return a + Number(b || 0); }, 0);
        var sumT = telat.reduce(function (a, b) { return a + Number(b || 0); }, 0);
        var sumA = absen.reduce(function (a, b) { return a + Number(b || 0); }, 0);
        var totalLog = sumH + sumT + sumA;
        var rate = totalLog > 0 ? Math.round(((sumH + sumT) / totalLog) * 1000) / 10 : 0;

        var eH = document.getElementById('statTrenKpiHadir');
        var eT = document.getElementById('statTrenKpiTelat');
        var eA = document.getElementById('statTrenKpiAbsen');
        var eR = document.getElementById('statTrenKpiRate');
        if (eH) eH.textContent = sumH.toLocaleString('id-ID');
        if (eT) eT.textContent = sumT.toLocaleString('id-ID');
        if (eA) eA.textContent = sumA.toLocaleString('id-ID');
        if (eR) eR.textContent = rate + '%';

        // Chart (persis tampilan awal: line chart Hadir filled, Terlambat, Tidak Hadir)
        var canvas = document.getElementById('adminChartTren');
        if (canvas && typeof Chart !== 'undefined') {
            _destroyChart('tren');
            var dark = _isDark();
            var gridColor = dark ? 'rgba(255,255,255,0.07)' : 'rgba(0,0,0,0.06)';
            var tickColor = dark ? '#9ca3af' : '#6b7280';
            _charts.tren = new Chart(canvas.getContext('2d'), {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Hadir Tepat Waktu',
                            data: hadir,
                            borderColor: '#14532d',
                            backgroundColor: 'rgba(20, 83, 45, 0.12)',
                            fill: true,
                            tension: 0.3,
                            borderWidth: 2
                        },
                        {
                            label: 'Terlambat',
                            data: telat,
                            borderColor: '#d97706',
                            backgroundColor: 'transparent',
                            tension: 0.3,
                            borderWidth: 2
                        },
                        {
                            label: 'Tidak Hadir',
                            data: absen,
                            borderColor: '#dc2626',
                            backgroundColor: 'transparent',
                            tension: 0.3,
                            borderWidth: 2
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { color: tickColor, boxWidth: 12, font: { size: 11 } } },
                        datalabels: { display: false }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: tickColor, maxRotation: 0, autoSkip: true, maxTicksLimit: 8, font: { size: 10 } } },
                        y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: tickColor, font: { size: 10 } } }
                    }
                }
            });
        }

        // Tabel terbaru di atas
        var rows = [];
        for (var i = labels.length - 1; i >= 0; i--) {
            var h = Number(hadir[i] || 0);
            var l = Number(telat[i] || 0);
            var a = Number(absen[i] || 0);
            var tot = h + l + a;
            var pct = tot > 0 ? Math.round(((h + l) / tot) * 1000) / 10 : 0;
            rows.push({ tanggalRaw: dates[i] || '', tanggal: labels[i], hadir: h, terlambat: l, tidakHadir: a, pct: pct });
        }
        _state.tren.rows = rows;
        _state.tren.page = 1;
        _renderTrenTable();
    }

    function _renderTrenTable() {
        var rows = _state.tren.rows;
        var total = rows.length;
        var tbody = document.getElementById('tbody-stat-tren');
        var cnt = document.getElementById('statTrenCount');
        if (cnt) cnt.textContent = total + ' hari';
        if (!tbody) return;

        if (total === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">Belum ada data kehadiran untuk filter ini.</td></tr>';
            _updateFooter('tren', 0, 0, 0);
            return;
        }

        var totalPages = Math.max(1, Math.ceil(total / _PAGE_SIZE));
        if (_state.tren.page > totalPages) _state.tren.page = totalPages;
        var startIdx = (_state.tren.page - 1) * _PAGE_SIZE;
        var paged = rows.slice(startIdx, startIdx + _PAGE_SIZE);

        tbody.innerHTML = paged.map(function (r, idx) {
            var tglRaw = _esc(r.tanggalRaw || '');
            var tglLbl = _esc(r.tanggal || '');
            return '<tr class="hover:bg-gray-50/70 dark:hover:bg-[#252c28]/70 transition">' +
                '<td class="px-4 py-2.5 text-center text-gray-400 tabular-nums">' + (startIdx + idx + 1) + '</td>' +
                '<td class="px-4 py-2.5 font-semibold text-gray-900 dark:text-white whitespace-nowrap">' + tglLbl + '</td>' +
                '<td class="px-4 py-2.5 text-right tabular-nums"><button type="button" onclick="openStatistikaTrenDetail(\'' + tglRaw + '\',\'' + tglLbl + '\',\'hadir\')" class="inline-flex items-center px-2.5 py-0.5 rounded-lg font-semibold text-[#14532d] dark:text-[#4ade80] hover:bg-[#14532d]/10 dark:hover:bg-[#4ade80]/15 transition cursor-pointer" title="Lihat daftar siswa hadir tepat waktu">' + r.hadir + '</button></td>' +
                '<td class="px-4 py-2.5 text-right tabular-nums"><button type="button" onclick="openStatistikaTrenDetail(\'' + tglRaw + '\',\'' + tglLbl + '\',\'terlambat\')" class="inline-flex items-center px-2.5 py-0.5 rounded-lg font-semibold text-amber-600 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-900/30 transition cursor-pointer" title="Lihat daftar siswa terlambat">' + r.terlambat + '</button></td>' +
                '<td class="px-4 py-2.5 text-right tabular-nums"><button type="button" onclick="openStatistikaTrenDetail(\'' + tglRaw + '\',\'' + tglLbl + '\',\'tidakHadir\')" class="inline-flex items-center px-2.5 py-0.5 rounded-lg font-semibold text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/30 transition cursor-pointer" title="Lihat daftar siswa tidak hadir">' + r.tidakHadir + '</button></td>' +
                '<td class="px-4 py-2.5 text-right tabular-nums font-bold">' + r.pct + '%</td>' +
            '</tr>';
        }).join('');
        _updateFooter('tren', total, paged.length, startIdx);
    }

    function _renderKelas(res) {
        var k = (res.charts && res.charts.perKelas) || {};
        var labels = k.labels || [];
        var kehadiran = k.kehadiran || [];
        var rataNilai = k.rataNilai || [];

        var allRows = labels.map(function (lbl, i) {
            return {
                kelas: lbl,
                kehadiran: Number(kehadiran[i] || 0),
                rataNilai: Number(rataNilai[i] || 0)
            };
        });
        _state.kelas.data = allRows;

        var eTotal = document.getElementById('statKelasKpiTotal');
        var eBestAtt = document.getElementById('statKelasKpiBestAtt');
        var eBestAttSub = document.getElementById('statKelasKpiBestAttSub');
        var eBestNil = document.getElementById('statKelasKpiBestNil');
        var eBestNilSub = document.getElementById('statKelasKpiBestNilSub');
        var eLow = document.getElementById('statKelasKpiLow');

        if (eTotal) eTotal.textContent = allRows.length;
        if (allRows.length > 0) {
            var bestAtt = allRows.reduce(function (a, b) { return b.kehadiran > a.kehadiran ? b : a; }, allRows[0]);
            var bestNil = allRows.reduce(function (a, b) { return b.rataNilai > a.rataNilai ? b : a; }, allRows[0]);
            var lowCount = allRows.filter(function (x) { return x.kehadiran < 85 || x.rataNilai < 75; }).length;
            if (eBestAtt) eBestAtt.textContent = bestAtt.kehadiran + '%';
            if (eBestAttSub) eBestAttSub.textContent = 'Kelas ' + bestAtt.kelas;
            if (eBestNil) eBestNil.textContent = String(bestNil.rataNilai);
            if (eBestNilSub) eBestNilSub.textContent = 'Kelas ' + bestNil.kelas;
            if (eLow) eLow.textContent = lowCount + ' kelas';
        } else {
            if (eBestAtt) eBestAtt.textContent = '–';
            if (eBestAttSub) eBestAttSub.textContent = '–';
            if (eBestNil) eBestNil.textContent = '–';
            if (eBestNilSub) eBestNilSub.textContent = '–';
            if (eLow) eLow.textContent = '0 kelas';
        }

        // Chart (persis tampilan awal: bar chart Kehadiran (%) + Rata-rata Nilai)
        var canvas = document.getElementById('adminChartKelas');
        if (canvas && typeof Chart !== 'undefined') {
            _destroyChart('kelas');
            var dark = _isDark();
            var gridColor = dark ? 'rgba(255,255,255,0.07)' : 'rgba(0,0,0,0.06)';
            var tickColor = dark ? '#9ca3af' : '#6b7280';
            _charts.kelas = new Chart(canvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        { label: 'Kehadiran (%)', data: kehadiran, backgroundColor: '#14532d', borderRadius: 6 },
                        { label: 'Rata-rata Nilai', data: rataNilai, backgroundColor: '#6b7280', borderRadius: 6 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { color: tickColor, boxWidth: 12, font: { size: 11 } } },
                        datalabels: {
                            color: '#ffffff',
                            anchor: 'center',
                            align: 'center',
                            font: { weight: 'bold', size: 11 },
                            formatter: function (val, ctx) {
                                return ctx.datasetIndex === 0 ? (val + '%') : val;
                            }
                        }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: tickColor, font: { size: 11 } } },
                        y: { beginAtZero: true, max: 100, grid: { color: gridColor }, ticks: { color: tickColor, font: { size: 10 } } }
                    }
                }
            });
        }

        _state.kelas.page = 1;
        window.renderStatistikaKelasTable();
    }

    window.renderStatistikaKelasTable = function () {
        var q = ((document.getElementById('statKelasSearch') || {}).value || '').trim().toLowerCase();
        var base = _state.kelas.data || [];
        var filtered = q ? base.filter(function (r) { return r.kelas.toLowerCase().indexOf(q) !== -1; }) : base;
        _state.kelas.rows = filtered;

        var total = filtered.length;
        var tbody = document.getElementById('tbody-stat-kelas');
        var cnt = document.getElementById('statKelasCount');
        if (cnt) cnt.textContent = total + ' kelas';
        if (!tbody) return;

        if (total === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">Tidak ada data kelas yang cocok.</td></tr>';
            _updateFooter('kelas', 0, 0, 0);
            return;
        }

        var totalPages = Math.max(1, Math.ceil(total / _PAGE_SIZE));
        if (_state.kelas.page > totalPages) _state.kelas.page = totalPages;
        var startIdx = (_state.kelas.page - 1) * _PAGE_SIZE;
        var paged = filtered.slice(startIdx, startIdx + _PAGE_SIZE);

        tbody.innerHTML = paged.map(function (r, idx) {
            var ok = r.kehadiran >= 85 && r.rataNilai >= 75;
            var badge = ok
                ? '<span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#14532d]/10 text-[#14532d] dark:bg-[#22c55e]/15 dark:text-[#4ade80]">Optimal</span>'
                : '<span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300">Perlu Pembinaan</span>';
            return '<tr class="hover:bg-gray-50/70 dark:hover:bg-[#252c28]/70 transition">' +
                '<td class="px-4 py-2.5 text-center text-gray-400 tabular-nums">' + (startIdx + idx + 1) + '</td>' +
                '<td class="px-4 py-2.5 font-semibold text-gray-900 dark:text-white whitespace-nowrap">' + _esc(r.kelas) + '</td>' +
                '<td class="px-4 py-2.5 text-right tabular-nums font-medium text-[#14532d] dark:text-[#4ade80]">' + r.kehadiran + '%</td>' +
                '<td class="px-4 py-2.5 text-right tabular-nums font-medium">' + r.rataNilai + '</td>' +
                '<td class="px-4 py-2.5 whitespace-nowrap">' + badge + '</td>' +
            '</tr>';
        }).join('');
        _updateFooter('kelas', total, paged.length, startIdx);
    };

    function _renderMapel(res) {
        var m = (res.charts && res.charts.perMapel) || {};
        var labels = m.labels || [];
        var rataNilai = m.rataNilai || [];
        var tuntasPct = m.tuntasPct || [];

        var allRows = labels.map(function (lbl, i) {
            return {
                mapel: lbl,
                rataNilai: Number(rataNilai[i] || 0),
                tuntasPct: Number(tuntasPct[i] || 0)
            };
        });
        _state.mapel.data = allRows;

        var eTotal = document.getElementById('statMapelKpiTotal');
        var eAvg = document.getElementById('statMapelKpiAvg');
        var eBest = document.getElementById('statMapelKpiBest');
        var eBestSub = document.getElementById('statMapelKpiBestSub');
        var eLow = document.getElementById('statMapelKpiLow');

        if (eTotal) eTotal.textContent = allRows.length;
        if (allRows.length > 0) {
            var avg = Math.round((allRows.reduce(function (s, r) { return s + r.rataNilai; }, 0) / allRows.length) * 10) / 10;
            var best = allRows.reduce(function (a, b) { return b.rataNilai > a.rataNilai ? b : a; }, allRows[0]);
            var low = allRows.filter(function (r) { return r.rataNilai < 75; }).length;
            if (eAvg) eAvg.textContent = String(avg);
            if (eBest) eBest.textContent = String(best.rataNilai);
            if (eBestSub) eBestSub.textContent = best.mapel;
            if (eLow) eLow.textContent = low + ' mapel';
        } else {
            if (eAvg) eAvg.textContent = '–';
            if (eBest) eBest.textContent = '–';
            if (eBestSub) eBestSub.textContent = '–';
            if (eLow) eLow.textContent = '0 mapel';
        }

        // Chart (persis tampilan awal: horizontal bar Rata-rata Nilai + Ketuntasan KKM)
        var canvas = document.getElementById('adminChartMapel');
        if (canvas && typeof Chart !== 'undefined') {
            _destroyChart('mapel');
            var dark = _isDark();
            var gridColor = dark ? 'rgba(255,255,255,0.07)' : 'rgba(0,0,0,0.06)';
            var tickColor = dark ? '#9ca3af' : '#6b7280';
            _charts.mapel = new Chart(canvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        { label: 'Rata-rata Nilai', data: rataNilai, backgroundColor: '#14532d', borderRadius: 6 },
                        { label: 'Ketuntasan KKM (%)', data: tuntasPct, backgroundColor: '#6b7280', borderRadius: 6 }
                    ]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { color: tickColor, boxWidth: 12, font: { size: 11 } } },
                        datalabels: {
                            color: '#ffffff',
                            anchor: 'center',
                            align: 'center',
                            font: { weight: 'bold', size: 11 },
                            formatter: function (val, ctx) {
                                return ctx.datasetIndex === 1 ? (val + '%') : val;
                            }
                        }
                    },
                    scales: {
                        x: { beginAtZero: true, max: 100, grid: { color: gridColor }, ticks: { color: tickColor, font: { size: 10 } } },
                        y: { grid: { display: false }, ticks: { color: tickColor, font: { size: 11 } } }
                    }
                }
            });
        }

        _state.mapel.page = 1;
        window.renderStatistikaMapelTable();
    }

    window.renderStatistikaMapelTable = function () {
        var q = ((document.getElementById('statMapelSearch') || {}).value || '').trim().toLowerCase();
        var base = _state.mapel.data || [];
        var filtered = q ? base.filter(function (r) { return r.mapel.toLowerCase().indexOf(q) !== -1; }) : base;
        _state.mapel.rows = filtered;

        var total = filtered.length;
        var tbody = document.getElementById('tbody-stat-mapel');
        var cnt = document.getElementById('statMapelCount');
        if (cnt) cnt.textContent = total + ' mapel';
        if (!tbody) return;

        if (total === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">Tidak ada data mata pelajaran yang cocok.</td></tr>';
            _updateFooter('mapel', 0, 0, 0);
            return;
        }

        var totalPages = Math.max(1, Math.ceil(total / _PAGE_SIZE));
        if (_state.mapel.page > totalPages) _state.mapel.page = totalPages;
        var startIdx = (_state.mapel.page - 1) * _PAGE_SIZE;
        var paged = filtered.slice(startIdx, startIdx + _PAGE_SIZE);

        tbody.innerHTML = paged.map(function (r, idx) {
            var tuntas = r.rataNilai >= 75;
            var badge = tuntas
                ? '<span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#14532d]/10 text-[#14532d] dark:bg-[#22c55e]/15 dark:text-[#4ade80]">Di Atas KKM</span>'
                : '<span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-300">Di Bawah KKM</span>';
            return '<tr class="hover:bg-gray-50/70 dark:hover:bg-[#252c28]/70 transition">' +
                '<td class="px-4 py-2.5 text-center text-gray-400 tabular-nums">' + (startIdx + idx + 1) + '</td>' +
                '<td class="px-4 py-2.5 font-semibold text-gray-900 dark:text-white">' + _esc(r.mapel) + '</td>' +
                '<td class="px-4 py-2.5 text-right tabular-nums font-bold">' + r.rataNilai + '</td>' +
                '<td class="px-4 py-2.5 text-right tabular-nums font-medium text-[#14532d] dark:text-[#4ade80]">' + r.tuntasPct + '%</td>' +
                '<td class="px-4 py-2.5 whitespace-nowrap">' + badge + '</td>' +
            '</tr>';
        }).join('');
        _updateFooter('mapel', total, paged.length, startIdx);
    };

    function _renderRisiko(res) {
        var r = (res.charts && res.charts.distribusiRisiko) || {};
        var baik = Number(r.baik || 0);
        var pantauan = Number(r.pantauan || 0);
        var tinggi = Number(r.tinggi || 0);

        var eTot = document.getElementById('statRisikoKpiTotal');
        var eBaik = document.getElementById('statRisikoKpiBaik');
        var ePan = document.getElementById('statRisikoKpiPantauan');
        var eTin = document.getElementById('statRisikoKpiTinggi');
        if (eTot) eTot.textContent = (baik + pantauan + tinggi).toLocaleString('id-ID');
        if (eBaik) eBaik.textContent = baik.toLocaleString('id-ID');
        if (ePan) ePan.textContent = pantauan.toLocaleString('id-ID');
        if (eTin) eTin.textContent = tinggi.toLocaleString('id-ID');

        // Chart (persis tampilan awal: doughnut Baik, Perlu Pantauan, Risiko Tinggi)
        var canvas = document.getElementById('adminChartRisiko');
        if (canvas && typeof Chart !== 'undefined') {
            _destroyChart('risiko');
            var dark = _isDark();
            var tickColor = dark ? '#9ca3af' : '#6b7280';
            _charts.risiko = new Chart(canvas.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: ['Baik', 'Perlu Pantauan', 'Risiko Tinggi'],
                    datasets: [{
                        data: [baik, pantauan, tinggi],
                        backgroundColor: ['#14532d', '#d97706', '#dc2626'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '64%',
                    plugins: {
                        legend: { position: 'bottom', labels: { color: tickColor, boxWidth: 12, font: { size: 11 } } },
                        datalabels: {
                            color: '#ffffff',
                            font: { weight: 'bold', size: 11 },
                            formatter: function (val, ctx) {
                                var sum = (ctx.dataset.data || []).reduce(function (a, b) { return a + Number(b || 0); }, 0);
                                return val > 0 && sum > 0 ? (Math.round((val / sum) * 100) + '%') : '';
                            }
                        }
                    }
                }
            });
        }

        // Ringkasan temuan & rekomendasi
        var insBox = document.getElementById('statRisikoInsights');
        if (insBox) {
            var recs = (res.recommendations || []).slice(0, 3);
            if (recs.length === 0) {
                insBox.innerHTML = '<div class="p-3 rounded-xl bg-gray-50 dark:bg-[#252c28] text-gray-500">Tidak ada rekomendasi khusus untuk filter saat ini.</div>';
            } else {
                insBox.innerHTML = recs.map(function (item, idx) {
                    return '<div class="p-3.5 rounded-xl bg-gray-50 dark:bg-[#252c28] border border-gray-100 dark:border-gray-700/70">' +
                        '<div class="font-semibold text-gray-900 dark:text-white">' + (idx + 1) + '. ' + _esc(item.judul) + '</div>' +
                        '<p class="text-gray-600 dark:text-gray-300 mt-1 leading-relaxed">' + _esc(item.aksi) + '</p>' +
                    '</div>';
                }).join('');
            }
        }

        _state.risiko.data = res.earlyWarningRows || [];
        _state.risiko.page = 1;
        window.renderStatistikaRisikoTable();
    }

    window.renderStatistikaRisikoTable = function () {
        var q = ((document.getElementById('statRisikoSearch') || {}).value || '').trim().toLowerCase();
        var base = _state.risiko.data || [];
        var filtered = q ? base.filter(function (r) {
            return String(r.kode || '').toLowerCase().indexOf(q) !== -1 ||
                String(r.kelas || '').toLowerCase().indexOf(q) !== -1;
        }) : base;
        _state.risiko.rows = filtered;

        var total = filtered.length;
        var tbody = document.getElementById('tbody-stat-risiko');
        var cnt = document.getElementById('statRisikoCount');
        if (cnt) cnt.textContent = total + ' siswa';
        if (!tbody) return;

        if (total === 0) {
            tbody.innerHTML = '<tr><td colspan="9" class="px-4 py-8 text-center text-gray-400">Tidak ada data siswa untuk filter ini.</td></tr>';
            _updateFooter('risiko', 0, 0, 0);
            return;
        }

        var totalPages = Math.max(1, Math.ceil(total / _PAGE_SIZE));
        if (_state.risiko.page > totalPages) _state.risiko.page = totalPages;
        var startIdx = (_state.risiko.page - 1) * _PAGE_SIZE;
        var paged = filtered.slice(startIdx, startIdx + _PAGE_SIZE);

        tbody.innerHTML = paged.map(function (r, idx) {
            var badgeClass = r.risiko === 'tinggi'
                ? 'bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-300'
                : (r.risiko === 'pantauan'
                    ? 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300'
                    : 'bg-[#14532d]/10 text-[#14532d] dark:bg-[#22c55e]/15 dark:text-[#4ade80]');
            var badgeLabel = r.risiko === 'tinggi' ? 'Risiko Tinggi' : (r.risiko === 'pantauan' ? 'Perlu Pantauan' : 'Baik');
            return '<tr class="hover:bg-gray-50/70 dark:hover:bg-[#252c28]/70 transition">' +
                '<td class="px-4 py-2.5 text-center text-gray-400 tabular-nums">' + (startIdx + idx + 1) + '</td>' +
                '<td class="px-4 py-2.5 font-mono font-semibold text-gray-900 dark:text-white whitespace-nowrap">' + _esc(r.kode) + '</td>' +
                '<td class="px-4 py-2.5 whitespace-nowrap">' + _esc(r.kelas) + '</td>' +
                '<td class="px-4 py-2.5 text-right tabular-nums">' + _esc(r.kehadiranPct) + '%</td>' +
                '<td class="px-4 py-2.5 text-right tabular-nums">' + _esc(r.terlambat) + 'x</td>' +
                '<td class="px-4 py-2.5 text-right tabular-nums font-medium">' + _esc(r.rataNilai) + '</td>' +
                '<td class="px-4 py-2.5 text-right tabular-nums">' + _esc(r.belumLunas) + '</td>' +
                '<td class="px-4 py-2.5 whitespace-nowrap"><span class="px-2 py-0.5 rounded-md text-[11px] font-medium ' + badgeClass + '">' + badgeLabel + '</span></td>' +
                '<td class="px-4 py-2.5 text-gray-600 dark:text-gray-300 min-w-[220px]">' + _esc(r.rekomendasi) + '</td>' +
            '</tr>';
        }).join('');
        _updateFooter('risiko', total, paged.length, startIdx);
    };

    var _trenDetCache = [];
    var _trenDetFiltered = [];
    var _trenDetPage = 1;

    window.renderTrenDetailModalRows = function () {
        var q = ((document.getElementById('statTrenDetSearch') || {}).value || '').trim().toLowerCase();
        _trenDetFiltered = q ? _trenDetCache.filter(function (r) {
            return String(r.nama || '').toLowerCase().indexOf(q) !== -1 ||
                String(r.nisn || '').toLowerCase().indexOf(q) !== -1 ||
                String(r.kelas || '').toLowerCase().indexOf(q) !== -1;
        }) : _trenDetCache;

        var total = _trenDetFiltered.length;
        var tbody = document.getElementById('statTrenDetTbody');
        var info = document.getElementById('statTrenDetInfo');
        var prev = document.getElementById('statTrenDetPrev');
        var next = document.getElementById('statTrenDetNext');
        if (!tbody) return;

        if (total === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="py-10 text-center text-gray-400 text-xs">Tidak ada data siswa.</td></tr>';
            if (info) info.textContent = '0 dari 0';
            if (prev) prev.disabled = true;
            if (next) next.disabled = true;
            return;
        }

        var totalPages = Math.max(1, Math.ceil(total / _PAGE_SIZE));
        if (_trenDetPage > totalPages) _trenDetPage = totalPages;
        var startIdx = (_trenDetPage - 1) * _PAGE_SIZE;
        var paged = _trenDetFiltered.slice(startIdx, startIdx + _PAGE_SIZE);

        tbody.innerHTML = paged.map(function (r, idx) {
            var ket = r.keterangan_waktu || r.status || '-';
            return '<tr class="border-b border-gray-100 dark:border-gray-800 last:border-b-0 hover:bg-gray-50/70 dark:hover:bg-[#252c28]/70">' +
                '<td class="px-3 py-2.5 text-center text-gray-400 tabular-nums">' + (startIdx + idx + 1) + '</td>' +
                '<td class="px-3 py-2.5 font-semibold text-gray-900 dark:text-white whitespace-nowrap">' + _esc(r.nama || r.nisn || '-') + '</td>' +
                '<td class="px-3 py-2.5 whitespace-nowrap">' + _esc(r.kelas || '-') + '</td>' +
                '<td class="px-3 py-2.5 text-right tabular-nums whitespace-nowrap">' + _esc(r.jam_datang || '-') + '</td>' +
                '<td class="px-3 py-2.5 text-gray-600 dark:text-gray-300">' + _esc(ket) + '</td>' +
            '</tr>';
        }).join('');

        if (info) info.textContent = 'Menampilkan ' + (startIdx + 1) + '–' + (startIdx + paged.length) + ' dari ' + total + ' siswa';
        if (prev) prev.disabled = _trenDetPage <= 1;
        if (next) next.disabled = _trenDetPage >= totalPages;
    };

    window.changeTrenDetailPage = function (delta) {
        var total = _trenDetFiltered.length;
        if (total === 0) return;
        var totalPages = Math.max(1, Math.ceil(total / _PAGE_SIZE));
        _trenDetPage = Math.min(totalPages, Math.max(1, _trenDetPage + delta));
        window.renderTrenDetailModalRows();
    };

    window.openStatistikaTrenDetail = function (tanggalRaw, tanggalLabel, kategori) {
        if (!tanggalRaw || typeof showModal !== 'function') return;
        var kelas = (document.getElementById('statTrenKelas') || {}).value || '';
        var titleMap = {
            hadir: 'Daftar Hadir Tepat Waktu',
            terlambat: 'Daftar Siswa Terlambat',
            tidakHadir: 'Daftar Siswa Tidak Hadir'
        };
        var sub = tanggalLabel + (kelas ? (' · Kelas ' + kelas) : ' · Semua Kelas');

        siakadRun
            .withSuccessHandler(function (res) {
                if (!res || !res.success) {
                    if (typeof showAlert === 'function') showAlert((res && res.message) || 'Gagal memuat detail.', 'error');
                    return;
                }
                _trenDetCache = res.data || [];
                _trenDetPage = 1;
                showModal(
                    '<div class="bg-white dark:bg-[#1e2420] rounded-2xl shadow-2xl overflow-hidden">' +
                      '<div class="px-5 py-4 bg-[#14532d] flex justify-between items-center gap-3">' +
                        '<div>' +
                          '<h3 class="text-sm font-bold text-white">' + _esc(titleMap[kategori] || 'Detail Kehadiran') + '</h3>' +
                          '<p class="text-[11px] text-white/75">' + _esc(sub) + '</p>' +
                        '</div>' +
                        '<button type="button" onclick="closeModal()" class="text-white/70 hover:text-white p-1.5 rounded-lg hover:bg-white/10 transition"><i class="fas fa-times"></i></button>' +
                      '</div>' +
                      '<div class="p-3 border-b border-gray-100 dark:border-gray-800 bg-gray-50/70 dark:bg-[#252c28]/60">' +
                        '<input type="text" id="statTrenDetSearch" oninput="_trenDetPage=1;renderTrenDetailModalRows()" placeholder="Cari nama atau kelas..." class="w-full bg-white dark:bg-[#1e2420] border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-2 text-xs text-gray-800 dark:text-gray-100 outline-none focus:border-[#14532d]">' +
                      '</div>' +
                      '<div class="overflow-x-auto max-h-[50vh] overflow-y-auto">' +
                        '<table class="w-full text-left text-xs">' +
                          '<thead class="bg-[#e8f1e9] dark:bg-[#252c28] text-[#636363] dark:text-gray-300 text-[10px] uppercase font-bold sticky top-0 z-10">' +
                            '<tr>' +
                              '<th class="px-3 py-2.5 text-center w-10">No</th>' +
                              '<th class="px-3 py-2.5">Nama Siswa</th>' +
                              '<th class="px-3 py-2.5">Kelas</th>' +
                              '<th class="px-3 py-2.5 text-right">Jam Datang</th>' +
                              '<th class="px-3 py-2.5">Keterangan</th>' +
                            '</tr>' +
                          '</thead>' +
                          '<tbody id="statTrenDetTbody" class="bg-white dark:bg-[#1e2420] text-gray-700 dark:text-gray-200"></tbody>' +
                        '</table>' +
                      '</div>' +
                      '<div class="px-4 py-3 border-t border-gray-100 dark:border-gray-800 bg-[#f5faf7]/40 dark:bg-[#252c28]/40 flex flex-wrap gap-2 justify-between items-center text-xs text-gray-500 dark:text-gray-400">' +
                        '<span id="statTrenDetInfo" class="font-medium tabular-nums">0 dari 0</span>' +
                        '<div class="flex gap-1.5">' +
                          '<button type="button" id="statTrenDetPrev" onclick="changeTrenDetailPage(-1)" class="inline-flex items-center gap-1 bg-white dark:bg-[#252c28] border border-[#d4e4d7] dark:border-gray-700 hover:bg-[#f5faf7] text-[#313131] dark:text-gray-200 px-3 py-1.5 rounded-xl text-xs font-bold transition disabled:opacity-40"><i class="fas fa-chevron-left text-[9px]"></i> Prev</button>' +
                          '<button type="button" id="statTrenDetNext" onclick="changeTrenDetailPage(1)" class="inline-flex items-center gap-1 bg-white dark:bg-[#252c28] border border-[#d4e4d7] dark:border-gray-700 hover:bg-[#f5faf7] text-[#313131] dark:text-gray-200 px-3 py-1.5 rounded-xl text-xs font-bold transition disabled:opacity-40">Next <i class="fas fa-chevron-right text-[9px]"></i></button>' +
                        '</div>' +
                      '</div>' +
                    '</div>',
                    'max-w-2xl'
                );
                window.renderTrenDetailModalRows();
            })
            .withFailureHandler(function () {
                if (typeof showAlert === 'function') showAlert('Gagal memuat detail kehadiran.', 'error');
            })
            .getStatistikaTrenDetail(tanggalRaw, kategori, kelas);
    };

    window.statistikaChangePage = function (key, delta) {
        var st = _state[key];
        if (!st) return;
        var total = st.rows.length;
        if (total === 0) return;
        var totalPages = Math.max(1, Math.ceil(total / _PAGE_SIZE));
        var next = Math.min(totalPages, Math.max(1, st.page + delta));
        if (next === st.page) return;
        st.page = next;
        if (key === 'tren') _renderTrenTable();
        else if (key === 'kelas') window.renderStatistikaKelasTable();
        else if (key === 'mapel') window.renderStatistikaMapelTable();
        else if (key === 'risiko') window.renderStatistikaRisikoTable();
    };

    window.resetStatistikaFilter = function (key) {
        var isWali = (typeof currentUser !== 'undefined' && currentUser && (currentUser.role === 'guru' || currentUser.role === 'walikelas') && currentUser.kelasWali);
        if (key === 'tren') {
            var tk = document.getElementById('statTrenKelas');
            var tp = document.getElementById('statTrenPeriode');
            if (tk && !isWali) tk.value = '';
            if (tp) tp.value = 'all';
        } else if (key === 'kelas') {
            var ks = document.getElementById('statKelasSearch');
            var kp = document.getElementById('statKelasPeriode');
            if (ks) ks.value = '';
            if (kp) kp.value = 'all';
        } else if (key === 'mapel') {
            var ms = document.getElementById('statMapelSearch');
            var mk = document.getElementById('statMapelKelas');
            if (ms) ms.value = '';
            if (mk && !isWali) mk.value = '';
        } else if (key === 'risiko') {
            var rs = document.getElementById('statRisikoSearch');
            var rk = document.getElementById('statRisikoKelas');
            var rp = document.getElementById('statRisikoPeriode');
            var rc = document.getElementById('statRisikoKategori');
            if (rs) rs.value = '';
            if (rk && !isWali) rk.value = '';
            if (rp) rp.value = 'all';
            if (rc) rc.value = '';
        }
        window.loadAdminStatistika(key);
    };

    window.loadAdminStatistika = async function (key) {
        var tab = _tabMeta[key] ? key : 'tren';
        var meta = _tabMeta[tab];
        showView(meta.viewId);
        setActiveMenu(meta.menuName);
        if (typeof closeSidebarMobile === 'function') closeSidebarMobile();

        var kelas = '';
        var periode = 'all';
        var risiko = '';
        if (tab === 'tren') {
            kelas = (document.getElementById('statTrenKelas') || {}).value || '';
            periode = (document.getElementById('statTrenPeriode') || {}).value || 'all';
        } else if (tab === 'kelas') {
            periode = (document.getElementById('statKelasPeriode') || {}).value || 'all';
        } else if (tab === 'mapel') {
            kelas = (document.getElementById('statMapelKelas') || {}).value || '';
        } else if (tab === 'risiko') {
            kelas = (document.getElementById('statRisikoKelas') || {}).value || '';
            periode = (document.getElementById('statRisikoPeriode') || {}).value || 'all';
            risiko = (document.getElementById('statRisikoKategori') || {}).value || '';
        }

        if (typeof ensureLib === 'function') {
            try { await ensureLib('chartjs'); } catch (e) {}
        }

        siakadRun
            .withSuccessHandler(function (res) {
                if (!res || !res.success) return;
                _populateKelasSelects(res.kelasOptions || []);
                if (tab === 'tren') _renderTren(res);
                else if (tab === 'kelas') _renderKelas(res);
                else if (tab === 'mapel') _renderMapel(res);
                else if (tab === 'risiko') _renderRisiko(res);
            })
            .withFailureHandler(function () {
                if (typeof showAlert === 'function') showAlert('Gagal memuat data statistika.', 'error');
            })
            .getAdminStatistika(kelas, periode, risiko);
    };
})();
