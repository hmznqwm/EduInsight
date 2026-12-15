// menu/public-analytics.js
// Dashboard Analitik Publik EduInsight & Akses Demo Juri 1-Klik

(function() {
    var _pubCharts = {};
    var _kelasPopulated = false;
    var _pubTableRows = [];
    var _pubTablePage = 1;
    var _pubTablePageSize = 10;

    function _esc(str) {
        if (typeof escapeHtml === 'function') return escapeHtml(str);
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function _destroyChart(key) {
        if (_pubCharts[key] && typeof _pubCharts[key].destroy === 'function') {
            _pubCharts[key].destroy();
        }
        _pubCharts[key] = null;
    }

    function _isDark() {
        return document.documentElement.classList.contains('dark');
    }

    function _renderCharts(chartsData) {
        if (typeof Chart === 'undefined') return;
        var dark = _isDark();
        var gridColor = dark ? 'rgba(255,255,255,0.07)' : 'rgba(0,0,0,0.06)';
        var tickColor = dark ? '#9ca3af' : '#6b7280';

        // 1. Tren Kehadiran Harian
        var c1 = document.getElementById('pubChartTrend');
        if (c1 && chartsData.trendKehadiran) {
            _destroyChart('trend');
            var t = chartsData.trendKehadiran;
            _pubCharts.trend = new Chart(c1.getContext('2d'), {
                type: 'line',
                data: {
                    labels: t.labels || [],
                    datasets: [
                        {
                            label: 'Hadir Tepat Waktu',
                            data: t.hadir || [],
                            borderColor: '#14532d',
                            backgroundColor: 'rgba(20, 83, 45, 0.12)',
                            fill: true,
                            tension: 0.3,
                            borderWidth: 2
                        },
                        {
                            label: 'Terlambat',
                            data: t.terlambat || [],
                            borderColor: '#d97706',
                            backgroundColor: 'transparent',
                            tension: 0.3,
                            borderWidth: 2
                        },
                        {
                            label: 'Tidak Hadir',
                            data: t.tidakHadir || [],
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
                    plugins: { legend: { position: 'bottom', labels: { color: tickColor, boxWidth: 12, font: { size: 11 } } } },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: tickColor, maxRotation: 0, autoSkip: true, maxTicksLimit: 8, font: { size: 10 } } },
                        y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: tickColor, font: { size: 10 } } }
                    }
                }
            });
        }

        // 2. Perbandingan Kehadiran & Nilai per Kelas
        var c2 = document.getElementById('pubChartKelas');
        if (c2 && chartsData.perKelas) {
            _destroyChart('kelas');
            var k = chartsData.perKelas;
            _pubCharts.kelas = new Chart(c2.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: k.labels || [],
                    datasets: [
                        {
                            label: 'Kehadiran (%)',
                            data: k.kehadiran || [],
                            backgroundColor: '#14532d',
                            borderRadius: 6
                        },
                        {
                            label: 'Rata-rata Nilai',
                            data: k.rataNilai || [],
                            backgroundColor: '#6b7280',
                            borderRadius: 6
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { color: tickColor, boxWidth: 12, font: { size: 11 } } } },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: tickColor, font: { size: 11 } } },
                        y: { beginAtZero: true, max: 100, grid: { color: gridColor }, ticks: { color: tickColor, font: { size: 10 } } }
                    }
                }
            });
        }

        // 3. Rata-rata Nilai & Ketuntasan per Mapel
        var c3 = document.getElementById('pubChartMapel');
        if (c3 && chartsData.perMapel) {
            _destroyChart('mapel');
            var m = chartsData.perMapel;
            _pubCharts.mapel = new Chart(c3.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: m.labels || [],
                    datasets: [
                        {
                            label: 'Rata-rata Nilai',
                            data: m.rataNilai || [],
                            backgroundColor: '#14532d',
                            borderRadius: 6
                        },
                        {
                            label: 'Ketuntasan KKM (%)',
                            data: m.tuntasPct || [],
                            backgroundColor: '#9ca3af',
                            borderRadius: 6
                        }
                    ]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { color: tickColor, boxWidth: 12, font: { size: 11 } } } },
                    scales: {
                        x: { beginAtZero: true, max: 100, grid: { color: gridColor }, ticks: { color: tickColor, font: { size: 10 } } },
                        y: { grid: { display: false }, ticks: { color: tickColor, font: { size: 11 } } }
                    }
                }
            });
        }

        // 4. Distribusi Segmen Risiko
        var c4 = document.getElementById('pubChartRisiko');
        if (c4 && chartsData.distribusiRisiko) {
            _destroyChart('risiko');
            var r = chartsData.distribusiRisiko;
            _pubCharts.risiko = new Chart(c4.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: ['Baik', 'Perlu Pantauan', 'Risiko Tinggi'],
                    datasets: [{
                        data: [r.baik || 0, r.pantauan || 0, r.tinggi || 0],
                        backgroundColor: ['#14532d', '#d97706', '#dc2626'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '64%',
                    plugins: {
                        legend: { position: 'bottom', labels: { color: tickColor, boxWidth: 12, font: { size: 11 } } }
                    }
                }
            });
        }
    }

    function _renderInsightsAndRecs(insights, recs) {
        var insEl = document.getElementById('pubInsightsList');
        if (insEl) {
            insEl.innerHTML = (insights || []).map(function(item, idx) {
                return '<div class="p-3.5 rounded-xl bg-gray-50 dark:bg-[#1e2621] border border-gray-100 dark:border-gray-800">' +
                    '<div class="font-semibold text-gray-900 dark:text-white">' + (idx + 1) + '. ' + _esc(item.judul) + '</div>' +
                    '<p class="text-gray-600 dark:text-gray-300 mt-1 leading-relaxed">' + _esc(item.detail) + '</p>' +
                '</div>';
            }).join('');
        }

        var recEl = document.getElementById('pubRecommendationsList');
        if (recEl) {
            recEl.innerHTML = (recs || []).map(function(item, idx) {
                return '<div class="p-3.5 rounded-xl bg-gray-50 dark:bg-[#1e2621] border border-gray-100 dark:border-gray-800">' +
                    '<div class="font-semibold text-gray-900 dark:text-white">' + (idx + 1) + '. ' + _esc(item.judul) + '</div>' +
                    '<p class="text-gray-600 dark:text-gray-300 mt-1 leading-relaxed">' + _esc(item.aksi) + '</p>' +
                '</div>';
            }).join('');
        }
    }

    function _renderTable() {
        var tbody = document.getElementById('pubEarlyWarningBody');
        var cntEl = document.getElementById('pubTableCount');
        var infoEl = document.getElementById('pubTablePageInfo');
        var numEl = document.getElementById('pubTablePageNum');
        var btnPrev = document.getElementById('btnPubPrev');
        var btnNext = document.getElementById('btnPubNext');
        var list = _pubTableRows || [];
        var total = list.length;
        if (cntEl) cntEl.textContent = total + ' siswa';
        if (!tbody) return;

        if (total === 0) {
            tbody.innerHTML = '<tr><td colspan="8" class="px-4 py-6 text-center text-gray-400">Tidak ada data siswa untuk filter ini.</td></tr>';
            if (infoEl) infoEl.textContent = 'Menampilkan 0 data';
            if (numEl) numEl.textContent = '0 / 0';
            if (btnPrev) btnPrev.disabled = true;
            if (btnNext) btnNext.disabled = true;
            return;
        }

        var totalPages = Math.max(1, Math.ceil(total / _pubTablePageSize));
        if (_pubTablePage > totalPages) _pubTablePage = totalPages;
        if (_pubTablePage < 1) _pubTablePage = 1;

        var startIdx = (_pubTablePage - 1) * _pubTablePageSize;
        var paged = list.slice(startIdx, startIdx + _pubTablePageSize);

        if (infoEl) infoEl.textContent = 'Menampilkan ' + (startIdx + 1) + '–' + (startIdx + paged.length) + ' dari ' + total + ' siswa';
        if (numEl) numEl.textContent = _pubTablePage + ' / ' + totalPages;
        if (btnPrev) btnPrev.disabled = (_pubTablePage <= 1);
        if (btnNext) btnNext.disabled = (_pubTablePage >= totalPages);

        tbody.innerHTML = paged.map(function(r) {
            var badgeClass = r.risiko === 'tinggi'
                ? 'bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-300'
                : (r.risiko === 'pantauan'
                    ? 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300'
                    : 'bg-[#14532d]/10 text-[#14532d] dark:bg-[#22c55e]/15 dark:text-[#4ade80]');
            var badgeLabel = r.risiko === 'tinggi' ? 'Risiko Tinggi' : (r.risiko === 'pantauan' ? 'Perlu Pantauan' : 'Baik');

            return '<tr class="hover:bg-gray-50/70 dark:hover:bg-[#1e2621]/70 transition">' +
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
    }

    window.loadPublicAnalytics = async function() {
        var showcase = document.getElementById('publicShowcase');
        if (!showcase || showcase.classList.contains('hidden')) return;

        var kelas = (document.getElementById('pubFilterKelas') || {}).value || '';
        var periode = (document.getElementById('pubFilterPeriode') || {}).value || 'all';
        var risiko = (document.getElementById('pubFilterRisiko') || {}).value || '';

        var csvUrl = 'api.php?action=exportAnalyticsCsv&kelas=' + encodeURIComponent(kelas) + '&periode=' + encodeURIComponent(periode) + '&risiko=' + encodeURIComponent(risiko);
        var btnCsv1 = document.getElementById('btnExportDatasetCsv');
        var btnCsv2 = document.getElementById('btnExportDatasetCsvMobile');
        if (btnCsv1) btnCsv1.href = csvUrl;
        if (btnCsv2) btnCsv2.href = csvUrl;

        if (typeof _renderCharts === 'function') { /* charts moved to Admin Statistika */ }

        siakadRun
            .withSuccessHandler(function(res) {
                if (!res || !res.success) return;

                if (!_kelasPopulated && Array.isArray(res.kelasOptions)) {
                    var sel = document.getElementById('pubFilterKelas');
                    if (sel) {
                        res.kelasOptions.forEach(function(kl) {
                            var opt = document.createElement('option');
                            opt.value = kl;
                            opt.textContent = kl;
                            sel.appendChild(opt);
                        });
                    }
                    _kelasPopulated = true;
                }

                var meta = res.datasetMeta || {};
                var volEl = document.getElementById('metaVolume');
                if (volEl) {
                    volEl.textContent = (meta.jumlahSiswa || 0) + ' Siswa, ' + (meta.jumlahAbsensi || 0) + ' Log Absen, ' + (meta.jumlahNilai || 0) + ' Nilai';
                }

                var kpi = res.kpis || {};
                var eAtt = document.getElementById('pubKpiAtt');
                var eNil = document.getElementById('pubKpiNilai');
                var eSpp = document.getElementById('pubKpiSpp');
                var eRis = document.getElementById('pubKpiRisiko');
                var eRisSub = document.getElementById('pubKpiRisikoSub');
                if (eAtt) eAtt.textContent = (kpi.kehadiranRate ?? 0) + '%';
                if (eNil) eNil.textContent = String(kpi.rataNilai ?? 0);
                if (eSpp) eSpp.textContent = (kpi.kepatuhanSppRate ?? 0) + '%';
                if (eRis) eRis.textContent = (kpi.siswaBerisikoCount ?? 0) + ' siswa';
                if (eRisSub) eRisSub.textContent = (kpi.siswaBerisikoPct ?? 0) + '% dari ' + (kpi.totalSiswaFiltered ?? 0) + ' siswa terfilter';

                // Render 4 grafik visualisasi di halaman publik
                var chartsPayload = res.charts || {};
                if (typeof Chart !== 'undefined') {
                    _renderCharts(chartsPayload);
                } else if (typeof ensureLib === 'function') {
                    ensureLib('chartjs').then(function() { _renderCharts(chartsPayload); }).catch(function() {});
                }
                _renderInsightsAndRecs(res.insights || [], res.recommendations || []);
                _pubTableRows = res.earlyWarningRows || [];
                _pubTablePage = 1;
                _renderTable();
            })
            .withFailureHandler(function() {})
            .getAnalyticsShowcase(kelas, periode, risiko);
    };

    window.changePublicTablePage = function(delta) {
        var total = _pubTableRows.length;
        if (total === 0) return;
        var totalPages = Math.max(1, Math.ceil(total / _pubTablePageSize));
        var next = Math.min(totalPages, Math.max(1, _pubTablePage + delta));
        if (next === _pubTablePage) return;
        _pubTablePage = next;
        _renderTable();
    };

    window.resetPublicAnalyticsFilters = function() {
        var k = document.getElementById('pubFilterKelas');
        var p = document.getElementById('pubFilterPeriode');
        var r = document.getElementById('pubFilterRisiko');
        if (k) k.value = '';
        if (p) p.value = 'all';
        if (r) r.value = '';
        window.loadPublicAnalytics();
    };

    window.triggerDemoLogin = function(role) {
        siakadRun
            .withSuccessHandler(function(res) {
                if (!res || !res.success) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('Gagal', (res && res.message) || 'Tidak dapat masuk mode demo.', 'error');
                    }
                    return;
                }
                if (res.token) delete res.token;
                try { localStorage.setItem('absensiAppSession', JSON.stringify(res)); } catch (e) {}
                window.location.reload();
            })
            .withFailureHandler(function() {
                if (typeof Swal !== 'undefined') {
                    Swal.fire('Gagal', 'Tidak dapat menghubungi server.', 'error');
                }
            })
            .demoLogin(role);
    };

    document.addEventListener('DOMContentLoaded', function() {
        var showcase = document.getElementById('publicShowcase');
        if (showcase && !showcase.classList.contains('hidden')) {
            window.loadPublicAnalytics();
        }
    });
})();
