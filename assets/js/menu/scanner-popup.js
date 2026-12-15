// Cek autentikasi — scanner hanya bisa dibuka setelah login (verifikasi server via HttpOnly cookie atau session client)
(function checkAuth() {
  var isAuth = document.body && document.body.dataset && document.body.dataset.auth === '1';
  if (!isAuth) {
    try {
      var raw = localStorage.getItem('absensiAppSession');
      var parsed = raw ? JSON.parse(raw) : null;
      if (parsed && parsed.success === true && parsed.role) isAuth = true;
    } catch (e) {}
  }
  if (!isAuth) {
    document.body.style.display = 'flex';
    document.body.innerHTML = '<div style="color:#f87171;text-align:center;margin:auto;padding:40px;font-family:sans-serif"><p style="font-size:16px;font-weight:700">⛔ Sesi tidak valid</p><p style="font-size:13px;margin-top:8px;opacity:.7">Silakan login terlebih dahulu.</p></div>';
    setTimeout(function() { if (window.opener) window.close(); }, 2500);
    throw new Error('Unauthorized');
  }
})();

var SCANNER_ORIGIN = window.location.origin; // dipakai untuk postMessage yang aman
var LS_KEY = 'siakad_qr_result';
var stream = null, facing = 'environment', scanLoop = null, isSendingResult = false;
var recentCodes = {};
var DUPLICATE_WINDOW = 3500;
var torchOn = false, torchTrack = null;
var retryCount = 0, retryTimer = null;

var video    = document.getElementById('video');
var canvas   = document.getElementById('canvas');
var ctx      = canvas.getContext('2d', { willReadFrequently: true });
var statusEl = document.getElementById('status');
var loading  = document.getElementById('loading');
var loadText = document.getElementById('loadingText');
var wrap     = document.getElementById('videoWrap');
var tipBox   = document.getElementById('tipBox');
var aimBox   = document.getElementById('aimBox');
var btnsEl   = document.getElementById('btns');
var canvas2  = document.createElement('canvas');
var ctx2     = canvas2.getContext('2d', { willReadFrequently: true });

if (btnsEl) {
  btnsEl.addEventListener('click', function(ev) {
    var btn = ev.target && ev.target.closest ? ev.target.closest('button[data-action]') : null;
    if (!btn) return;
    var act = btn.dataset.action;
    if (act === 'switch') switchCam();
    else if (act === 'torch') toggleTorch();
    else if (act === 'close') window.close();
    else if (act === 'retry') { retryCount = 0; startCam(facing); }
  });
}

function showTip(m) { tipBox.style.display = 'block'; tipBox.innerHTML = m; }
function hideTip() { tipBox.style.display = 'none'; }

function resetBtns() {
  document.getElementById('btns').innerHTML =
    '<button class="btn" data-action="switch">' +
    '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-2px;margin-right:5px;"><path d="M23 4v6h-6"></path><path d="M1 20v-6h6"></path><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path></svg>Ganti Kamera</button>' +
    '<button class="btn sec" id="torchBtn" data-action="torch" style="display:none">' +
    '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-2px;margin-right:5px;"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8Z"></path></svg>Senter</button>' +
    '<button class="btn sec" data-action="close">' +
    '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-2px;margin-right:5px;"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>Tutup</button>';
}

async function startCam(f) {
  try {
    if (retryTimer) { clearTimeout(retryTimer); retryTimer = null; }
    if (stream) stream.getTracks().forEach(function(t) { t.stop(); });
    if (scanLoop) { clearInterval(scanLoop); scanLoop = null; }
    loading.style.display = 'block'; wrap.style.display = 'none';
    document.getElementById('spinnerEl').style.display = 'block';
    if (loadText) loadText.style.display = 'block';
    statusEl.className = ''; statusEl.textContent = 'Memulai kamera...';
    hideTip();

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      throw { name: 'NotSupportedError', message: 'Browser tidak mendukung akses kamera. Gunakan Chrome/Edge/Brave terbaru.' };
    }

    var constraintsList = [
      { video: { facingMode: f === 'environment' ? { ideal: 'environment' } : 'user', width: { ideal: 1280 }, height: { ideal: 720 } } },
      { video: { facingMode: f === 'environment' ? { ideal: 'environment' } : 'user' } },
      { video: true }
    ];

    var lastErr = null;
    for (var ci = 0; ci < constraintsList.length; ci++) {
      try {
        stream = await Promise.race([
          navigator.mediaDevices.getUserMedia(constraintsList[ci]),
          new Promise(function(_, reject) { setTimeout(function() { reject({ name: 'TimeoutError', message: 'Kamera timeout' }); }, 10000); })
        ]);
        break;
      } catch (e) {
        lastErr = e;
        if (e.name === 'NotAllowedError' || e.name === 'PermissionDeniedError' || e.name === 'NotFoundError') throw e;
      }
    }
    if (!stream) throw lastErr;

    torchTrack = stream.getVideoTracks()[0];
    if (torchTrack) {
      var caps = torchTrack.getCapabilities ? torchTrack.getCapabilities() : {};
      var torchBtnEl = document.getElementById('torchBtn');
      if (caps.torch && torchBtnEl) torchBtnEl.style.display = '';
    }
    video.srcObject = stream;
    await new Promise(function(res, rej) {
      var _done = false;
      function _tryPlay() { if (_done) return; _done = true; video.play().then(res).catch(rej); }
      video.onloadedmetadata = _tryPlay;
      video.oncanplay = _tryPlay;
      if (video.readyState >= video.HAVE_METADATA) _tryPlay();
      setTimeout(function() { if (!_done) { _done = true; rej(new Error('Video timeout')); } }, 8000);
    });
    retryCount = 0;
    loading.style.display = 'none'; wrap.style.display = 'block';
    statusEl.textContent = 'Arahkan QR ke kamera';
    resetBtns();
    beginScan();
  } catch (e) {
    loading.style.display = 'none';
    statusEl.className = 'err';

    var isPermanent = (e.name === 'NotAllowedError' || e.name === 'PermissionDeniedError' || e.name === 'NotFoundError' || e.name === 'DevicesNotFoundError' || e.name === 'NotSupportedError');

    if (!isPermanent && retryCount < 5) {
      retryCount++;
      var delay = retryCount * 1000;
      statusEl.textContent = 'Kamera gagal, mencoba ulang (' + (delay / 1000) + 's)...';
      retryTimer = setTimeout(function() { startCam(facing); }, delay);
      return;
    }

    statusEl.innerHTML = 'Kamera gagal: ' + (e.name || 'Error') + '<br><small>' + (e.message || '') + '</small>';
    var tips = '';
    if (e.name === 'NotAllowedError' || e.name === 'PermissionDeniedError')
      tips = 'Izin kamera ditolak. Klik ikon kunci/info di address bar → Izinkan kamera → Refresh halaman ini.';
    else if (e.name === 'NotFoundError' || e.name === 'DevicesNotFoundError')
      tips = 'Kamera tidak ditemukan di perangkat ini.';
    else if (e.name === 'NotReadableError')
      tips = 'Kamera sedang dipakai aplikasi lain. Tutup aplikasi kamera lain lalu coba lagi.';
    else if (e.name === 'TimeoutError')
      tips = e.message || 'Kamera timeout.';
    if (tips) showTip('⚠️ ' + tips);

    document.getElementById('btns').innerHTML =
      '<button class="btn retry" data-action="retry">Coba Lagi</button>' +
      '<button class="btn" data-action="switch">Ganti Kamera</button>' +
      '<button class="btn sec" data-action="close">Tutup</button>';
  }
}

function switchCam() { facing = facing === 'environment' ? 'user' : 'environment'; retryCount = 0; startCam(facing); }

async function toggleTorch() {
  if (!torchTrack) return;
  torchOn = !torchOn;
  try {
    await torchTrack.applyConstraints({ advanced: [{ torch: torchOn }] });
    var btn = document.getElementById('torchBtn');
    var svg = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-2px;margin-right:5px;"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8Z"></path></svg>';
    btn.innerHTML = svg + (torchOn ? 'Senter ON' : 'Senter');
    btn.className = torchOn ? 'btn torch-on' : 'btn sec';
  } catch (e) { torchOn = !torchOn; }
}

function beginScan() {
  if (typeof ZXing !== 'undefined') { runWithZXing(); }
  else {
    var s = document.createElement('script');
    s.src = 'https://cdn.jsdelivr.net/npm/@zxing/library@0.19.1/umd/index.min.js';
    s.onload = function() { runWithZXing(); };
    s.onerror = function() { loadJsQR(); };
    document.head.appendChild(s);
  }
}

function loadJsQR() {
  if (typeof jsQR !== 'undefined') { runWithJsQR(); return; }
  var s = document.createElement('script');
  s.src = 'https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js';
  s.onload = function() { runWithJsQR(); };
  s.onerror = function() {
    statusEl.className = 'err';
    statusEl.textContent = 'Gagal memuat library scanner. Cek koneksi internet.';
  };
  document.head.appendChild(s);
}

function runWithZXing() {
  try {
    var hints = new Map();
    hints.set(ZXing.DecodeHintType.TRY_HARDER, true);
    hints.set(ZXing.DecodeHintType.ALSO_INVERTED, true);
    var reader = new ZXing.BrowserQRCodeReader(hints);
    scanLoop = setInterval(function() {
      if (video.readyState < video.HAVE_ENOUGH_DATA) return;
      var W = video.videoWidth, H = video.videoHeight;
      if (!W || !H) return;
      canvas.width = W; canvas.height = H;
      ctx.drawImage(video, 0, 0, W, H);
      tryZXing(reader, canvas, W, H) ||
      tryZXingFilter(reader, W, H, 'contrast(2) brightness(1.15)') ||
      tryZXingCrop(reader, W, H);
    }, 100);
  } catch (e) { loadJsQR(); }
}

function tryZXing(reader, cvs, W, H) {
  try {
    var lum = new ZXing.HTMLCanvasElementLuminanceSource(cvs);
    var bmp = new ZXing.BinaryBitmap(new ZXing.HybridBinarizer(lum));
    var result = reader.decodeBitmap(bmp);
    if (result && result.getText()) { onDetected(result.getText()); return true; }
  } catch (e) {}
  return false;
}

function tryZXingFilter(reader, W, H, filter) {
  try {
    canvas2.width = W; canvas2.height = H;
    ctx2.filter = filter; ctx2.drawImage(video, 0, 0, W, H); ctx2.filter = 'none';
    return tryZXing(reader, canvas2, W, H);
  } catch (e) { return false; }
}

function tryZXingCrop(reader, W, H) {
  try {
    var cw = Math.round(W * 0.65), ch = Math.round(H * 0.65);
    var cx = Math.round((W - cw) / 2), cy = Math.round((H - ch) / 2);
    canvas2.width = cw; canvas2.height = ch;
    ctx2.filter = 'none'; ctx2.drawImage(video, cx, cy, cw, ch, 0, 0, cw, ch);
    return tryZXing(reader, canvas2, cw, ch);
  } catch (e) { return false; }
}

function runWithJsQR() {
  scanLoop = setInterval(function() {
    if (video.readyState < video.HAVE_ENOUGH_DATA) return;
    var W = video.videoWidth, H = video.videoHeight;
    if (!W || !H) return;
    canvas.width = W; canvas.height = H;
    ctx.drawImage(video, 0, 0, W, H);
    var d = ctx.getImageData(0, 0, W, H);
    var r = jsQR(d.data, W, H, { inversionAttempts: 'attemptBoth' });
    if (r && r.data) onDetected(r.data);
  }, 100);
}

function onDetected(text) {
  var t = String(text).trim();
  if (!t) return;
  var now = Date.now();
  var last = recentCodes[t];
  if (last && (now - last) < DUPLICATE_WINDOW) return;
  recentCodes[t] = now;
  for (var k in recentCodes) { if (now - recentCodes[k] > DUPLICATE_WINDOW) delete recentCodes[k]; }
  aimBox.classList.add('found');
  setTimeout(function() { aimBox.classList.remove('found'); }, 400);
  handleResult(t);
}

function handleResult(text) {
  if (!text || text.trim() === '') return;
  isSendingResult = true;
  statusEl.className = 'ok';
  statusEl.textContent = 'Terdeteksi! Mengirim...';
  var payload = { nisn: text.trim(), ts: Date.now() };
  try {
    if (window.opener && !window.opener.closed)
      window.opener.postMessage({ type: 'QR_SCAN_RESULT', nisn: text.trim(), ts: Date.now() }, SCANNER_ORIGIN);
  } catch (e) {}
  try { localStorage.setItem(LS_KEY, JSON.stringify(payload)); } catch (e) {}
  setTimeout(function() {
    statusEl.className = '';
    statusEl.textContent = 'Siap scan berikutnya...';
    isSendingResult = false;
  }, 500);
}

window.addEventListener('message', function(ev) {
  if (!ev.data) return;
  if (ev.data.type === 'SCAN_SUCCESS')
    showScanNotif('ok', ev.data.nama, (ev.data.kelas || '') + ' \u2022 Berhasil ditambahkan');
  else if (ev.data.type === 'SCAN_DUPLICATE')
    showScanNotif('dup', ev.data.nama || 'Sudah terscan', (ev.data.kelas ? ev.data.kelas + ' \u2022 ' : '') + 'Sudah ada di antrian');
  else if (ev.data.type === 'SCAN_ERROR')
    showScanNotif('err', 'Id Tidak Dikenal', ev.data.message || 'Tidak ditemukan');
});

function iconSVG(type) {
  if (type === 'ok') return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>';
  if (type === 'dup') return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"></path></svg>';
  return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>';
}

function showScanNotif(type, nama, detail) {
  var n = document.getElementById('scanNotif');
  var f = document.getElementById('flashOverlay');
  if (!n) return;
  document.getElementById('nIcon').innerHTML = iconSVG(type);
  document.getElementById('nNama').textContent = nama;
  document.getElementById('nDetail').textContent = detail;
  n.className = ''; void n.offsetWidth; n.className = type + ' pop';
  if (f) { f.className = ''; void f.offsetWidth; f.className = type === 'ok' ? 'ok' : 'err'; setTimeout(function() { f.className = ''; }, 550); }
}

// Langsung nyalakan kamera tanpa perlu klik apapun
startCam(facing);
