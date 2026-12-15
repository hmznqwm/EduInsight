  <?php if (!$isLoggedIn && GOOGLE_CLIENT_ID !== ''): ?>
  <script id="gsiClientScript" src="https://accounts.google.com/gsi/client" async defer data-google-client-id="<?php echo htmlspecialchars(GOOGLE_CLIENT_ID, ENT_QUOTES, 'UTF-8'); ?>"></script>
  <?php endif; ?>
  <?php if (!$isLoggedIn && file_exists(__DIR__ . '/../../assets/js/login.min.js')): ?>
  <script src="assets/js/login.min.js?v=<?php echo filemtime(__DIR__ . '/../../assets/js/login.min.js'); ?>" defer></script>
  <?php elseif ($isLoggedIn && file_exists(__DIR__ . '/../../assets/js/app.min.js')): ?>
  <script src="assets/js/app.min.js?v=<?php echo filemtime(__DIR__ . '/../../assets/js/app.min.js'); ?>" defer></script>
  <?php else: ?>
  <?php if ($isLoggedIn): ?>
  <script src="assets/js/sikas/util.js?v=7" defer></script>
  <script src="assets/js/sikas/views-template.js?v=50" defer></script>
  <script src="assets/js/sikas/dashboard.js?v=49" defer></script>
  <script src="assets/js/sikas/tagihan.js?v=10" defer></script>
  <script src="assets/js/sikas/kasir.js?v=7" defer></script>
  <script src="assets/js/sikas/riwayat.js?v=46" defer></script>
  <script src="assets/js/sikas/pengaturan.js?v=7" defer></script>
  <script src="assets/js/sikas/init.js?v=2" defer></script>
  <script src="assets/js/tabungan.js?v=52" defer></script>
  <script src="assets/js/pendaftar.js?v=51" defer></script>
  <?php endif; ?>
  <script src="assets/js/core/script/core-api.js?v=54" defer></script>
  <script src="assets/js/core/script/state.js?v=3" defer></script>
  <?php if ($isLoggedIn): ?>
  <script src="assets/js/core/script/table-state.js?v=38" defer></script>
  <?php endif; ?>
  <?php if ($isLoggedIn): ?>
  <script src="assets/js/core/script/navigation.js?v=10" defer></script>
  <?php endif; ?>
  <script src="assets/js/core/script/auth.js?v=50" defer></script>
  <script src="assets/js/core/script/dashboard.js?v=46" defer></script>
  <script src="assets/js/core/script/ui-fixes.js?v=38" defer></script>
  <?php if ($isLoggedIn): ?>
  <script src="assets/js/core/script/account-modal.js?v=3" defer></script>
  <?php endif; ?>
  <?php if (!$isLoggedIn): ?>
  <script src="assets/js/menu/login.js?v=5" defer></script>
  <script src="assets/js/menu/public-analytics.js?v=1" defer></script>
  <?php else: ?>
  <script src="assets/js/menu/dashboard-admin.js?v=11" defer></script>
  <script src="assets/js/menu/daftar-hadir.js?v=16" defer></script>
  <script src="assets/js/menu/perizinan.js?v=18" defer></script>
  <script src="assets/js/menu/jadwal-pelajaran.js?v=34" defer></script>
  <script src="assets/js/menu/kelola-absen.js?v=10" defer></script>
  <script src="assets/js/menu/data-master/core.js?v=6" defer></script>
  <script src="assets/js/menu/data-master/siswa.js?v=7" defer></script>
  <script src="assets/js/menu/data-master/alumni.js?v=39" defer></script>
  <script src="assets/js/menu/data-master/guru.js?v=40" defer></script>
  <script src="assets/js/menu/data-master/user.js?v=41" defer></script>
  <script src="assets/js/menu/data-master/prestasi.js?v=29" defer></script>
  <script src="assets/js/menu/data-master/inventaris.js?v=30" defer></script>
  <script src="assets/js/menu/monitoring.js?v=8" defer></script>
  <script src="assets/js/menu/qr-camera.js?v=43" defer></script>
  <script src="assets/js/menu/scanner.js?v=27" defer></script>
  <script src="assets/js/menu/rekap-bulanan.js?v=15" defer></script>
  <script src="assets/js/menu/kenaikan-kelas.js?v=6" defer></script>
  <script src="assets/js/menu/nilai.js?v=40" defer></script>
  <script src="assets/js/menu/jadwal-siswa.js?v=6" defer></script>
  <script src="assets/js/menu/profil-saya.js?v=11" defer></script>
  <script src="assets/js/menu/pengaturan.js?v=9" defer></script>
  <script src="assets/js/menu/notifikasi.js?v=1" defer></script>
  <script src="assets/js/menu/statistika.js?v=1" defer></script>
  <script src="assets/js/menu/ejournal.js?v=1" defer></script>
  <?php endif; ?>
  <?php endif; ?>
