<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>EduInsight: Dashboard Deteksi Dini Risiko Kehadiran dan Penurunan Akademik Siswa Berbasis Data Terpadu</title>
  <link rel="icon" type="image/png" href="assets/img/logo-eduinsight-nobg.png?v=1">
  <style>
    /* Sidebar brand dark mode */
    html.dark #sidebarBrand h1 { color: #ffffff; }
  </style>
  <meta name="theme-color" content="#14532d" id="themeColorMeta">

  <!-- Preconnect: kurangi 1 round-trip DNS+TLS ke Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <!-- Google Fonts dimuat non-blocking (preload+swap ke stylesheet media=all),
       sama seperti pola Font Awesome di bawah. Aman karena font-family sudah
       punya fallback 'sans-serif' di tailwind.config.js, jadi tidak ada FOUC
       yang mengganggu, hanya font-swap super singkat saat font tiba. -->
  <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" media="print" data-async-style="1">
  <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap"></noscript>

  <!-- theme-init sinkron sebelum <body> dirender agar tidak ada kedipan tema gelap/terang. -->
  <script src="assets/js/core/theme-init.js?v=2"></script>
  <!-- Tailwind sudah di-build jadi CSS statis lewat `npm run build:css` (lihat
       tailwind.config.js). Tidak ada lagi CDN JIT compiler yang jalan di
       browser, jadi tidak ada FOUC dan tidak ada script blocking di sini. -->
  <link rel="stylesheet" href="assets/css/tailwind-build.css?v=29">
  <!-- html5-qrcode, qrcodejs, Chart.js+datalabels, XLSX, dan jsPDF SEKARANG
       dimuat sesuai kebutuhan (lazy) lewat assets/js/core/lazy-libs.js,
       bukan di setiap halaman. Lihat file itu untuk daftar lib & pemicunya. -->
  <script src="assets/js/core/lazy-libs.js?v=17" defer></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" defer></script>
  <script src="assets/js/core/url-cleanup.js?v=15" defer></script>

  <!-- Font Awesome: load non-blocking, baru diterapkan setelah selesai -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" media="print" data-async-style="1">
  <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"></noscript>

  <!-- CSS aplikasi digabung jadi satu berkas minified (assets/css/app.min.css)
       untuk mengurangi jumlah request. Urutan asal (login, style, menu
       siswa-dashboard, menu manajemen-kelas, dashboard, qr-camera) tetap
       dipertahankan persis di dalam berkas gabungan agar urutan cascade CSS
       tidak berubah. Sumber asli tiap berkas TETAP ADA untuk diedit; jalankan
       `npm run build:css:app` setelah mengubahnya. -->
  <link rel="stylesheet" href="assets/css/app.min.css?v=80">
  <link rel="stylesheet" href="assets/css/tabungan-mobile.css?v=3">
  <link rel="stylesheet" href="assets/css/perizinan-mobile.css?v=12">
  <link rel="stylesheet" href="assets/css/master-mobile-cards-v25.css?v=33">

  <!-- session-init sinkron untuk mencegah flash login saat refresh. -->
  <script src="assets/js/core/session-init.js?v=<?php echo filemtime(__DIR__ . '/../../assets/js/core/session-init.js'); ?>" data-server-logged-in="<?php echo !empty($isLoggedIn) ? '1' : '0'; ?>"></script>
</head>
