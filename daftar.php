<?php
define('SIAKAD_NO_JSON_ERROR', true);
require_once __DIR__ . '/includes/config.php';

$ppdbCfg = [];
try {
    $ppdbCfg = $pdo->query("SELECT key_name, value_name FROM konfigurasi WHERE key_name IN ('pendaftaran_enabled', 'pendaftaran_require_google', 'pendaftaran_tahun')")
        ->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (Throwable $e) {}
$ppdbEnabled = ($ppdbCfg['pendaftaran_enabled'] ?? '1') === '1';
$ppdbRequireGoogle = ($ppdbCfg['pendaftaran_require_google'] ?? '1') === '1';
$ppdbTahun = trim((string)($ppdbCfg['pendaftaran_tahun'] ?? ''));
if ($ppdbTahun === '') $ppdbTahun = '2026/2027';
$ppdbGoogleClientId = defined('GOOGLE_CLIENT_ID') ? GOOGLE_CLIENT_ID : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Formulir Pendaftaran Siswa Baru</title>
<link rel="icon" type="image/png" href="assets/img/logo-eduinsight-nobg.png?v=1">
<meta name="description" content="Formulir pendaftaran siswa baru. Isi data dengan lengkap dan wajib mengunggah berkas.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" data-async-style="1">
<noscript><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet"></noscript>
<link rel="stylesheet" href="assets/css/daftar.min.css?v=3">
<script src="assets/js/core/theme-init.js?v=2"></script>
<?php if ($ppdbEnabled && $ppdbRequireGoogle && $ppdbGoogleClientId !== ''): ?>
<script src="https://accounts.google.com/gsi/client" async defer></script>
<?php endif; ?>
</head>
<body
  data-pendaftaran-enabled="<?php echo $ppdbEnabled ? '1' : '0'; ?>"
  data-pendaftaran-google="<?php echo $ppdbRequireGoogle ? '1' : '0'; ?>"
  data-pendaftaran-tahun="<?php echo htmlspecialchars($ppdbTahun, ENT_QUOTES, 'UTF-8'); ?>"
  data-google-client-id="<?php echo htmlspecialchars($ppdbGoogleClientId, ENT_QUOTES, 'UTF-8'); ?>"
>
<?php include __DIR__ . '/views/pendaftaran/page.php'; ?>
<script src="assets/js/menu/pendaftaran.js?v=8"></script>
</body>
</html>

