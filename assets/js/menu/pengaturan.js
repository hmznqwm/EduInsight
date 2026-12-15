function loadPengaturanAbsensi() {
    setActiveMenu('Pengaturan');
    showView('view-pengaturan');
    bukaPetaPengaturanGps();

    siakadRun
        .withSuccessHandler(res => {
            const cfg = (res && (res.config || res.data)) || {};
            const timeEnabled = cfg.scan_time_enabled === '1' || cfg.scan_time_enabled === true;
            const gpsEnabled = cfg.gps_radius_enabled === '1' || cfg.gps_radius_enabled === true;
            const pendaftaranEnabled = cfg.pendaftaran_enabled !== '0' && cfg.pendaftaran_enabled !== false;
            const pendaftaranGoogle = cfg.pendaftaran_require_google !== '0' && cfg.pendaftaran_require_google !== false;

            const elTimeEn = document.getElementById('cfgScanTimeEnabled');
            const elGpsEn = document.getElementById('cfgGpsEnabled');
            const elPendEn = document.getElementById('cfgPendaftaranEnabled');
            const elPendGoogle = document.getElementById('cfgPendaftaranGoogle');
            if (elTimeEn) elTimeEn.checked = timeEnabled;
            if (elGpsEn) elGpsEn.checked = gpsEnabled;
            if (elPendEn) elPendEn.checked = pendaftaranEnabled;
            if (elPendGoogle) elPendGoogle.checked = pendaftaranGoogle;

            const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v ?? ''; };
            setVal('cfgMasukMulai', cfg.scan_masuk_mulai || '06:00');
            setVal('cfgMasukAkhir', cfg.scan_masuk_akhir || '08:00');
            setVal('cfgPulangMulai', cfg.scan_pulang_mulai || '12:00');
            setVal('cfgPulangAkhir', cfg.scan_pulang_akhir || '17:00');
            setVal('cfgGpsLat', cfg.gps_lat ?? '');
            setVal('cfgGpsLng', cfg.gps_lng ?? '');
            setVal('cfgGpsRadius', cfg.gps_radius_meters || '100');
            setVal('cfgPendaftaranTahun', cfg.pendaftaran_tahun || '2026/2027');

            toggleCfgSection('cfgScanTimeFields', timeEnabled);
            toggleCfgSection('cfgPendaftaranFields', pendaftaranEnabled);
            renderCfgGpsMap();
        })
        .getAppConfig();
}

function toggleCfgSection(containerId, enabled) {
    const el = document.getElementById(containerId);
    if (!el) return;
    el.classList.toggle('opacity-50', !enabled);
}

const cfgGps = { map: null, layers: null, boundaries: null, detail: null, detailRequest: null, fix: null, stop: null };

function cfgGpsNumber(value, min, max) {
    if (!/^[+-]?(?:\d+(?:\.\d*)?|\.\d+)$/.test(value.trim())) return null;
    const number = Number(value);
    return number >= min && number <= max ? number : null;
}

function bacaTitikSekolahGps() {
    const lat = cfgGpsNumber(document.getElementById('cfgGpsLat').value, -90, 90);
    const lng = cfgGpsNumber(document.getElementById('cfgGpsLng').value, -180, 180);
    return lat === null || lng === null ? null : [lat, lng];
}

async function bukaPetaPengaturanGps() {
    const container = document.getElementById('cfgGpsMap');
    try {
        await ensureLib('leaflet');
        if (!cfgGps.map) {
            cfgGps.map = L.map(container, { minZoom: 7, maxZoom: 19, scrollWheelZoom: false, dragging: !L.Browser.touch })
                .setView([-7.6, 112.2], 8);
            cfgGps.map.attributionControl.setPrefix(false);
            L.control.scale({ imperial: false, maxWidth: 110 }).addTo(cfgGps.map);

            cfgGps.layers = L.featureGroup().addTo(cfgGps.map);
            cfgGps.map.createPane('localDetail').style.zIndex = '350';
            cfgGps.map.on('moveend', perbaruiDetailPetaGps);
        }
        muatBatasJawaTimurGps();
        cfgGps.map.invalidateSize();
        renderCfgGpsMap();
        perbaruiDetailPetaGps();
    } catch {
        container.textContent = 'Peta gagal dimuat. Koordinat dan radius tetap bisa diatur. Buka ulang Pengaturan untuk mencoba lagi.';
    }
}

function muatBatasJawaTimurGps() {
    if (cfgGps.boundaries) return;
    const status = document.getElementById('cfgGpsMapStatus');
    cfgGps.boundaries = fetch('assets/maps/jawa-timur.json?v=1')
        .then(response => {
            if (!response.ok) throw new Error('Batas Jawa Timur gagal dimuat.');
            return response.json();
        })
        .then(data => {
            const boundaries = L.geoJSON(data, {
                pane: 'tilePane',
                attribution: '<a href="https://www.geoboundaries.org/api/current/gbOpen/IDN/ADM2/" title="BPS, WFP, OCHA ROAP · CC BY 3.0 IGO · batas 2020 disederhanakan">geoBoundaries</a>',
                interactive: false,
                style: feature => ({
                    color: '#758877',
                    weight: 1,
                    fillColor: ['Lamongan', 'Kota Malang', 'Malang'].includes(feature.properties.name) ? '#b8d7bd' : '#d9e6d9',
                    fillOpacity: 0.86
                })
            }).addTo(cfgGps.map);
            boundaries.eachLayer(district => {
                const name = district.feature.properties.name;
                if (name === 'Lamongan' || name === 'Kota Malang') {
                    district.bindTooltip(name, { permanent: true, direction: 'center', opacity: 0.9 });
                }
            });
            status.textContent = '';
        })
        .catch(() => {
            cfgGps.boundaries = null;
            status.textContent = 'Batas wilayah gagal dimuat. Radius dan akurasi tetap tampil di kisi.';
        });
}

function tampilkanJawaTimurGps() {
    cfgGps.map?.setView([-7.6, 112.2], 8);
}

function fokusPetaSekolahGps() {
    if (!cfgGps.map) return;
    const bounds = cfgGps.layers.getBounds();
    document.getElementById('cfgGpsFocus').disabled = !bounds.isValid();
    if (bounds.isValid() && cfgGps.map.getContainer().offsetWidth) {
        cfgGps.map.fitBounds(bounds, { padding: [20, 20], maxZoom: 18, animate: false });
    }
}

function perbaruiDetailPetaGps() {
    const map = cfgGps.map;
    const coverage = L.latLngBounds([-7.948, 112.602], [-7.937, 112.613]);
    const closeUp = map.getZoom() >= 15;
    const show = closeUp && map.getBounds().intersects(coverage);
    const status = document.getElementById('cfgGpsDetailStatus');
    status.textContent = closeUp && !show ? 'Detail jalan lokal tersedia di sekitar titik sekolah di Malang.' : '';
    if (cfgGps.detail) {
        if (show) cfgGps.detail.addTo(map);
        else cfgGps.detail.remove();
        return;
    }
    if (!show || cfgGps.detailRequest) return;

    const styles = {
        building: { color: '#a69a86', weight: 0.6, fillColor: '#ded3c4', fillOpacity: 0.85 },
        water: { color: '#6aafb7', weight: 2 },
        path: { color: '#f7f2e8', weight: 1.4, dashArray: '3 3' },
        road: { color: '#fffdf7', weight: 3 },
        main: { color: '#efc578', weight: 4 }
    };
    cfgGps.detailRequest = fetch('assets/maps/malang-detail.json?v=1')
        .then(response => {
            if (!response.ok) throw new Error('Detail jalan gagal dimuat.');
            return response.json();
        })
        .then(data => {
            cfgGps.detail = L.geoJSON(data, {
                pane: 'localDetail',
                attribution: '<a href="https://www.openstreetmap.org/copyright">© OpenStreetMap</a> · <a href="assets/maps/malang-detail.json" download>ODbL</a>',
                style: feature => styles[feature.properties.kind],
                onEachFeature: (feature, layer) => {
                    if (!feature.properties.name) return;
                    const label = document.createElement('span');
                    label.textContent = feature.properties.name;
                    layer.bindTooltip(label, { sticky: true });
                }
            });
            perbaruiDetailPetaGps();
        })
        .catch(() => {
            status.textContent = 'Detail jalan gagal dimuat. Radius dan akurasi tetap tersedia.';
        })
        .finally(() => { cfgGps.detailRequest = null; });
}

function renderCfgGpsMap() {
    const titik = bacaTitikSekolahGps();
    const radius = cfgGpsNumber(document.getElementById('cfgGpsRadius').value, 10, 10000);
    const enabled = document.getElementById('cfgGpsEnabled').checked;
    const fix = cfgGps.fix;

    if (cfgGps.map) {
        cfgGps.layers.clearLayers();
        if (titik) {
            L.circleMarker(titik, { radius: 5, color: '#14532d', fillOpacity: 1 })
                .bindTooltip('Titik sekolah').addTo(cfgGps.layers);
            if (radius !== null) {
                L.circle(titik, {
                    radius, color: '#14532d', fillOpacity: 0.14,
                    dashArray: enabled ? null : '5 5'
                }).bindTooltip('Radius ' + radius + ' m' + (enabled ? '' : ' (belum diterapkan)'))
                    .addTo(cfgGps.layers);
            }
        }
        if (fix) {
            L.circle(fix.point, { radius: fix.accuracy, color: '#b45309', dashArray: '5 5', fillOpacity: 0.08 })
                .bindTooltip('Perkiraan akurasi GPS').addTo(cfgGps.layers);
            L.circleMarker(fix.point, { radius: 4, color: '#b45309', fillOpacity: 1 })
                .bindTooltip('Posisi perangkat').addTo(cfgGps.layers);
        }
        fokusPetaSekolahGps();
    }

    if (fix && !cfgGps.stop) {
        let detail = 'Perkiraan akurasi GPS ±' + Math.ceil(fix.accuracy) + ' m.';
        if (radius !== null && fix.accuracy >= radius) {
            detail += ' Ketidakpastian sebesar radius absensi atau lebih. Coba ambil GPS lagi di area terbuka.';
        } else if (titik && radius !== null && cfgGps.map) {
            const distance = cfgGps.map.distance(fix.point, titik);
            const posisi = distance + fix.accuracy <= radius ? 'Cakupan GPS di dalam radius.'
                : distance - fix.accuracy > radius ? 'Cakupan GPS di luar radius.'
                : 'Cakupan GPS menyentuh batas radius.';
            detail += ' ' + posisi;
        }
        document.getElementById('cfgGpsStatus').textContent = detail;
    }
}

function ambilLokasiSekarang() {
    if (cfgGps.stop) return;
    const status = document.getElementById('cfgGpsStatus');
    if (!window.isSecureContext || !navigator.geolocation) {
        status.textContent = 'GPS memerlukan browser yang mendukung lokasi dan akses melalui HTTPS atau localhost.';
        return;
    }
    const locate = document.getElementById('cfgGpsLocate');
    const latInput = document.getElementById('cfgGpsLat');
    const lngInput = document.getElementById('cfgGpsLng');
    let autoLat = latInput.value;
    let autoLng = lngInput.value;
    locate.disabled = true;
    cfgGps.fix = null;
    status.textContent = 'Mencari lokasi GPS dengan akurasi tinggi…';

    let watchId;
    let timer;
    const finish = (message) => {
        clearTimeout(timer);
        if (watchId !== undefined) navigator.geolocation.clearWatch(watchId);
        cfgGps.stop = null;
        locate.disabled = false;
        status.textContent = message;
        renderCfgGpsMap();
    };
    cfgGps.stop = finish;
    renderCfgGpsMap();
    timer = setTimeout(() => finish('Lokasi belum ditemukan. Aktifkan lokasi perangkat dan coba kembali di area terbuka.'), 15000);
    watchId = navigator.geolocation.watchPosition(position => {
        if (cfgGps.stop !== finish) return;
        const { latitude, longitude, accuracy } = position.coords;
        if (!Number.isFinite(accuracy) || accuracy <= 0 || (cfgGps.fix && accuracy >= cfgGps.fix.accuracy)) return;
        cfgGps.fix = { point: [latitude, longitude], accuracy };
        if (latInput.value === autoLat && lngInput.value === autoLng) {
            autoLat = latitude.toFixed(7);
            autoLng = longitude.toFixed(7);
            latInput.value = autoLat;
            lngInput.value = autoLng;
        }
        if (accuracy <= 15) {
            finish('');
        } else {
            status.textContent = 'Akurasi sementara ±' + Math.ceil(accuracy) + ' m. Mencari hasil yang lebih presisi…';
            renderCfgGpsMap();
        }
    }, error => {
        if (cfgGps.stop !== finish) return;
        if (error.code === 1) {
            finish('Izin lokasi diblokir. Izinkan akses lokasi SIAKAD di pengaturan browser dan aktifkan lokasi perangkat.');
        }
    }, { enableHighAccuracy: true, maximumAge: 0, timeout: 14000 });
}

function simpanPengaturanAbsensi() {
    const payload = {
        scan_time_enabled: document.getElementById('cfgScanTimeEnabled')?.checked ? '1' : '0',
        scan_masuk_mulai: document.getElementById('cfgMasukMulai')?.value || '06:00',
        scan_masuk_akhir: document.getElementById('cfgMasukAkhir')?.value || '08:00',
        scan_pulang_mulai: document.getElementById('cfgPulangMulai')?.value || '12:00',
        scan_pulang_akhir: document.getElementById('cfgPulangAkhir')?.value || '17:00',
        gps_radius_enabled: document.getElementById('cfgGpsEnabled')?.checked ? '1' : '0',
        gps_lat: (document.getElementById('cfgGpsLat')?.value || '').trim(),
        gps_lng: (document.getElementById('cfgGpsLng')?.value || '').trim(),
        gps_radius_meters: document.getElementById('cfgGpsRadius')?.value || '100',
        pendaftaran_enabled: document.getElementById('cfgPendaftaranEnabled')?.checked ? '1' : '0',
        pendaftaran_require_google: document.getElementById('cfgPendaftaranGoogle')?.checked ? '1' : '0',
        pendaftaran_tahun: (document.getElementById('cfgPendaftaranTahun')?.value || '').trim()
    };

    if (!payload.pendaftaran_tahun) {
        showAlert('error', 'Tahun ajaran pendaftaran wajib diisi (mis. 2026/2027).');
        return;
    }

    if ((payload.gps_radius_enabled === '1' || payload.gps_lat || payload.gps_lng) && !bacaTitikSekolahGps()) {
        showAlert('error', 'Isi latitude antara -90 dan 90 serta longitude antara -180 dan 180.');
        return;
    }
    if (cfgGpsNumber(payload.gps_radius_meters, 10, 10000) === null) {
        showAlert('error', 'Isi radius antara 10 dan 10.000 meter.');
        return;
    }

    showLoading();
    siakadRun
        .withSuccessHandler(res => {
            hideLoading();
            if (res && res.success) {
                showAlert('success', res.message || 'Pengaturan berhasil disimpan!');
            } else {
                showAlert('error', (res && res.message) || 'Gagal menyimpan pengaturan.');
            }
        })
        .withFailureHandler(err => {
            hideLoading();
            showAlert('error', 'Error: ' + String((err && err.message) || err));
        })
        .saveAppConfig(payload);
}
