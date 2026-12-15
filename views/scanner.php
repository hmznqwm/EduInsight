<?php
define('SIAKAD_NO_JSON_ERROR', true);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/api/helpers.php';
$scannerSess = verifyToken($pdo, $_COOKIE['siakad_token'] ?? '');
$isScannerAuthed = !empty($scannerSess);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Scan QR - SIAKAD</title>
<link rel="icon" type="image/png" href="../assets/img/logo-madrasah.png?v=2">
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{background:#142519;color:white;font-family:'Segoe UI',system-ui,sans-serif;
  display:flex;flex-direction:column;align-items:center;
  min-height:100vh;padding:16px;gap:12px;overflow-x:hidden;}
h2{font-size:14px;font-weight:700;color:#ebebeb;letter-spacing:1px;margin-top:4px;}

#scanNotif{display:none;position:fixed;top:0;left:0;right:0;z-index:999;
  padding:11px 18px 13px;text-align:center;
  border-bottom:1px solid rgba(255,255,255,.1);
  box-shadow:0 4px 20px rgba(0,0,0,.5);}
#scanNotif.ok {background:linear-gradient(135deg,#065f46,#047857);display:block;}
#scanNotif.dup{background:linear-gradient(135deg,#78350f,#b45309);display:block;}
#scanNotif.err{background:linear-gradient(135deg,#7f1d1d,#b91c1c);display:block;}
#scanNotif.pop{animation:popIn .3s cubic-bezier(.4,0,.2,1);}
@keyframes popIn{0%{transform:translateY(-30px);opacity:0}100%{transform:translateY(0);opacity:1}}
.n-label{font-size:9px;text-transform:uppercase;letter-spacing:1.5px;opacity:.5;color:#fff;margin-bottom:3px;}
.n-icon{display:flex;align-items:center;justify-content:center;margin-bottom:2px;color:#fff;}
.n-icon svg{width:22px;height:22px;}
.n-nama{font-size:15px;font-weight:800;color:#fff;}
.n-detail{font-size:11px;margin-top:2px;opacity:.85;color:#fff;}

#flashOverlay{display:none;position:fixed;inset:0;z-index:998;pointer-events:none;border:5px solid transparent;}
#flashOverlay.ok {display:block;border-color:#10b981;animation:ff .5s ease forwards;}
#flashOverlay.err{display:block;border-color:#ef4444;animation:ff .5s ease forwards;}
@keyframes ff{0%{opacity:1}100%{opacity:0}}

#videoWrap{position:relative;width:100%;max-width:440px;}
video{width:100%;border-radius:14px;display:block;background:#000;min-height:220px;object-fit:cover;}
canvas{display:none;}
.overlay{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;pointer-events:none;}
.box{width:220px;height:220px;position:relative;}
.corner{position:absolute;width:28px;height:28px;border-color:#7fd59a;border-style:solid;}
.tl{top:0;left:0;border-width:4px 0 0 4px;border-radius:6px 0 0 0;}
.tr{top:0;right:0;border-width:4px 4px 0 0;border-radius:0 6px 0 0;}
.bl{bottom:0;left:0;border-width:0 0 4px 4px;border-radius:0 0 0 6px;}
.br{bottom:0;right:0;border-width:0 4px 4px 0;border-radius:0 0 6px 0;}
.scanline{position:absolute;left:4px;right:4px;height:3px;
  background:linear-gradient(90deg,transparent,#98e1af,#7fd59a,#98e1af,transparent);
  top:10px;border-radius:2px;animation:scan 1.6s ease-in-out infinite;}
@keyframes scan{0%{top:6px;opacity:1}100%{top:214px;opacity:.2}}
.box.found .corner{border-color:#4ade80;}
.box.found .scanline{background:linear-gradient(90deg,transparent,#4ade80,transparent);}

#status{font-size:13px;color:#ababab;text-align:center;max-width:360px;min-height:36px;line-height:1.6;padding:0 8px;}
#status.ok{color:#b8b8b8;font-weight:700;font-size:15px;}
#status.err{color:#f87171;}

#loading{color:#7d7d7d;font-size:13px;text-align:center;}
.spinner{width:34px;height:34px;border:3px solid #243529;border-top:3px solid #7fd59a;
  border-radius:50%;animation:spin .8s linear infinite;margin:0 auto 12px;}
@keyframes spin{to{transform:rotate(360deg);}}
#loadingText{display:none;margin-top:8px;font-size:12px;color:#7d7d7d;}

.btns{display:flex;gap:8px;flex-wrap:wrap;justify-content:center;width:100%;max-width:440px;}
.btn{flex:1;min-width:100px;background:#46bb6b;color:white;border:none;
  padding:11px 14px;border-radius:12px;font-size:12px;font-weight:700;cursor:pointer;transition:background .2s;}
.btn:hover{background:#489661;}
.btn.sec{background:#243529;border:1px solid #3a4e40;}
.btn.sec:hover{background:#3a4e40;}
.btn.retry{background:#059669;}
.btn.retry:hover{background:#047857;}
.btn.torch-on{background:#ca8a04!important;}

#tipBox{background:#243529;border:1px solid #3a4e40;border-radius:10px;
  padding:10px 14px;font-size:11px;color:#ababab;max-width:400px;line-height:1.6;display:none;}
</style>
</head>
<body data-auth="<?php echo $isScannerAuthed ? '1' : '0'; ?>">

<div id="scanNotif">
  <div class="n-label">Terakhir Di-scan</div>
  <span class="n-icon" id="nIcon">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
  </span>
  <div class="n-nama" id="nNama"></div>
  <div class="n-detail" id="nDetail"></div>
</div>

<div id="flashOverlay"></div>

<h2>
  <span style="display:inline-flex;align-items:center;gap:6px;vertical-align:middle;">
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2Z"></path>
      <circle cx="12" cy="13" r="4"></circle>
    </svg>
    SCAN QR ABSENSI
  </span>
</h2>

<div id="loading">
  <div class="spinner" id="spinnerEl"></div>
  <div id="loadingText">Memulai kamera...</div>
</div>

<div id="videoWrap" style="display:none">
  <video id="video" autoplay playsinline muted></video>
  <canvas id="canvas"></canvas>
  <div class="overlay">
    <div class="box" id="aimBox">
      <div class="corner tl"></div><div class="corner tr"></div>
      <div class="corner bl"></div><div class="corner br"></div>
      <div class="scanline"></div>
    </div>
  </div>
</div>

<div id="status">Memulai kamera...</div>
<div id="tipBox"></div>

<div class="btns" id="btns">
  <button class="btn" data-action="switch">
    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-2px;margin-right:5px;">
      <path d="M23 4v6h-6"></path><path d="M1 20v-6h6"></path>
      <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
    </svg>Ganti Kamera
  </button>
  <button class="btn sec" id="torchBtn" data-action="torch" style="display:none">
    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-2px;margin-right:5px;">
      <path d="M13 2 3 14h9l-1 8 10-12h-9l1-8Z"></path>
    </svg>Senter
  </button>
  <button class="btn sec" data-action="close">
    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-2px;margin-right:5px;">
      <line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line>
    </svg>Tutup
  </button>
</div>

<script src="../assets/js/menu/scanner-popup.js?v=1" defer></script>
</body>
</html>
