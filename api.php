<?php
// api.php - REST API Endpoint untuk SIAKAD MySQL (Synchronized, Multi-Role Login, Rekap & Kenaikan Kelas)
error_reporting(0);
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
require_once 'includes/config.php';

// ============================================================
// AUTO-MIGRATION: Tambah kolom baru jika belum ada di database
// Dijalankan hanya sekali (cek file flag) untuk menghemat kuota query MySQL di hosting
// ============================================================
(function() use ($pdo) {
    $flagFile = __DIR__ . '/includes/.migrated';
    if (file_exists($flagFile)) {
        if (!isset($_GET['force_migrate'])) {
            return;
        }
        if (PHP_SAPI !== 'cli') {
            $migToken = $_COOKIE['siakad_token'] ?? '';
            if ($migToken === '' && !empty($_SERVER['HTTP_AUTHORIZATION'])) {
                $ah = $_SERVER['HTTP_AUTHORIZATION'];
                $migToken = str_starts_with($ah, 'Bearer ') ? substr($ah, 7) : $ah;
            }
            $migToken = trim($migToken);
            if (!preg_match('/^[a-f0-9]{32,128}$/', $migToken)) {
                return;
            }
            $migStmt = $pdo->prepare("SELECT role FROM sessions WHERE token = ? AND expiry > NOW() LIMIT 1");
            $migStmt->execute([$migToken]);
            if ($migStmt->fetchColumn() !== 'admin') {
                return;
            }
        }
    }
    $db = $pdo->query("SELECT DATABASE()")->fetchColumn();
    $migrations = [
        ['users',           'kelas_wali',    "VARCHAR(50)  DEFAULT NULL COMMENT 'Kelas yang diwalikan (homeroom)'"],
        ['users',           'nama',          "VARCHAR(150) DEFAULT NULL"],
        ['perizinan_siswa', 'jenis',         "VARCHAR(50)  DEFAULT 'Izin'"],
        ['kelas_master',    'wali_kelas',    "VARCHAR(100) DEFAULT NULL COMMENT 'username dari tabel users'"],
        ['profil_guru',     'jenis_kelamin', "VARCHAR(20)  DEFAULT NULL"],
        ['profil_guru',     'tanggal_lahir', "DATE         DEFAULT NULL"],
        ['profil_guru',     'agama',         "VARCHAR(30)  DEFAULT NULL"],
        ['profil_guru',     'alamat',        "TEXT         DEFAULT NULL"],
        ['profil_guru',     'nama_ayah',     "VARCHAR(100) DEFAULT NULL"],
        ['profil_guru',     'nama_ibu',      "VARCHAR(100) DEFAULT NULL"],
        ['siswa',           'foto',          "LONGTEXT DEFAULT NULL COMMENT 'Foto profil siswa (base64 atau path)'"],
        ['siswa',           'tempat_lahir',  "VARCHAR(100) DEFAULT NULL"],
        ['siswa',           'password_custom', "VARCHAR(255) DEFAULT NULL COMMENT 'Password custom hasil reset (jika ada)'"],
        ['siswa',           'email',           "VARCHAR(100) DEFAULT NULL COMMENT 'Email untuk login Google'"],
        ['profil_guru',     'email',           "VARCHAR(100) DEFAULT NULL COMMENT 'Email untuk login Google'"],
        ['profil_guru',     'foto',            "LONGTEXT DEFAULT NULL COMMENT 'Foto profil guru/pegawai (base64 atau path)'"],
        ['users',           'email',           "VARCHAR(100) DEFAULT NULL COMMENT 'Email untuk login Google (admin/bendahara/staff)'"],
        ['users',           'foto',            "LONGTEXT DEFAULT NULL COMMENT 'Foto profil user (base64 atau path)'"],
    ];
    $check = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?"
    );
    foreach ($migrations as [$tbl, $col, $def]) {
        $check->execute([$db, $tbl, $col]);
        if ((int)$check->fetchColumn() === 0) {
            try {
                $pdo->exec("ALTER TABLE `$tbl` ADD COLUMN `$col` $def");
            } catch (Exception $e) {
                // Kolom mungkin sudah ditambah secara paralel; abaikan.
            }
        }
    }
    // Tabel tabungan siswa (auto-create aman dijalankan berulang)
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `tabungan` (
            `id` VARCHAR(40) NOT NULL PRIMARY KEY,
            `siswa_id` VARCHAR(20) NOT NULL,
            `saldo` DECIMAL(12,2) NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY `uq_tabungan_siswa` (`siswa_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Exception $e) {}
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `tabungan_transaksi` (
            `id` VARCHAR(40) NOT NULL PRIMARY KEY,
            `tabungan_id` VARCHAR(40) NOT NULL,
            `tipe` VARCHAR(10) NOT NULL DEFAULT 'setor',
            `nominal` DECIMAL(12,2) NOT NULL DEFAULT 0,
            `keterangan` VARCHAR(200) DEFAULT NULL,
            `tanggal` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `petugas` VARCHAR(100) DEFAULT NULL,
            KEY `idx_tabungan_transaksi` (`tabungan_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Exception $e) {}
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `password_resets` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `identifier` VARCHAR(100) NOT NULL,
            `role` VARCHAR(20) NOT NULL DEFAULT 'siswa',
            `email` VARCHAR(255) NOT NULL,
            `otp` VARCHAR(10) NOT NULL,
            `expires_at` DATETIME NOT NULL,
            `used` TINYINT(1) NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY `idx_resets_identifier` (`identifier`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Exception $e) {}
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `pendaftar` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `nama` VARCHAR(150) NOT NULL,
            `nisn` VARCHAR(50) DEFAULT NULL,
            `jenis_kelamin` VARCHAR(20) DEFAULT NULL,
            `tempat_lahir` VARCHAR(100) DEFAULT NULL,
            `tanggal_lahir` DATE DEFAULT NULL,
            `agama` VARCHAR(30) DEFAULT NULL,
            `nama_ayah` VARCHAR(150) DEFAULT NULL,
            `nama_ibu` VARCHAR(150) DEFAULT NULL,
            `no_hp` VARCHAR(30) DEFAULT NULL,
            `email` VARCHAR(255) DEFAULT NULL,
            `alamat` TEXT DEFAULT NULL,
            `kelas_minat` VARCHAR(50) DEFAULT NULL,
            `berkas` VARCHAR(500) DEFAULT NULL,
            `status` VARCHAR(20) NOT NULL DEFAULT 'Menunggu',
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY `idx_pendaftar_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (Exception $e) {}
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `ref_nisn` (
            `nisn` VARCHAR(50) NOT NULL PRIMARY KEY,
            `nama_ibu` VARCHAR(150) NOT NULL,
            `nama_siswa` VARCHAR(150) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        
        $checkRef = $pdo->query("SELECT COUNT(*) FROM `ref_nisn`")->fetchColumn();
        if ((int)$checkRef === 0) {
            $seeds = [
                ['0123456789', 'Siti', 'Ahmad Fauzi'],
                ['0098765432', 'Budi', 'Budi Handoko']
            ];
            $stmt = $pdo->prepare("INSERT INTO `ref_nisn` (nisn, nama_ibu, nama_siswa) VALUES (?, ?, ?)");
            foreach ($seeds as $s) {
                $stmt->execute($s);
            }
        }
    } catch (Exception $e) {}
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM pendaftar")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('berkas', $cols)) {
            $pdo->exec("ALTER TABLE `pendaftar` ADD COLUMN `berkas` VARCHAR(500) DEFAULT NULL AFTER `kelas_minat`");
        }
        if (!in_array('assigned_kelas', $cols)) {
            $pdo->exec("ALTER TABLE `pendaftar` ADD COLUMN `assigned_kelas` VARCHAR(50) DEFAULT NULL COMMENT 'Kelas yang ditentukan admin sebelum menerima' AFTER `berkas`");
        }
    } catch (Exception $e) {}
    @file_put_contents($flagFile, date('Y-m-d H:i:s'));
})();
// ============================================================

// ── Batasi ukuran request body (cegah DoS via body besar) ──
$rawInput = '';
$contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
if ($contentLength > 2 * 1024 * 1024) { // Maks 2MB
    http_response_code(413);
    echo json_encode(['success' => false, 'message' => 'Request terlalu besar.']);
    exit;
}
$rawInput = file_get_contents('php://input');

// Tolak jika JSON tidak valid (kecuali multipart/form-data)
$input = [];
if ($rawInput !== '') {
    $input = json_decode($rawInput, true);
    if (!is_array($input)) {
        $input = []; // Abaikan body rusak, jangan error
    }
}

// Bersihkan semua nilai string di input dari whitespace ekstra
array_walk_recursive($input, function(&$val) {
    if (is_string($val)) $val = trim($val);
});

// Tentukan action yang dipanggil — HANYA dari sumber terpercaya
$action = '';
if (isset($_GET['action'])) {
    $action = trim($_GET['action']);
} elseif (isset($input['action'])) {
    $action = trim($input['action']);
} elseif (isset($_POST['action'])) {
    $action = trim($_POST['action']);
}

// Validasi action: hanya huruf, angka, underscore — cegah path traversal / injection
if (!preg_match('/^[a-zA-Z0-9_]{1,60}$/', $action)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Action tidak valid.']);
    exit;
}

// PERBAIKAN KEAMANAN: Validasi CSRF via Origin header
// Dilewati di localhost/XAMPP, aktif di production hosting
(function() use ($action) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $hostOnly = strtolower(preg_replace('/:\d+$/', '', $host));
    // Deteksi lingkungan lokal (XAMPP, Laragon, dll) — skip CSRF check
    $isLocal = in_array($hostOnly, ['localhost', '127.0.0.1', '[::1]', '::1'], true);
    if ($isLocal) return;

    $publicActions = ['login', 'loginGoogle', 'requestResetPassword', 'verifyResetOtp',
                      'setNewPassword', 'daftarPendaftar', 'getAppConfig', 'submitPendaftaran',
                      'validateNisn'];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $origin     = $_SERVER['HTTP_ORIGIN'] ?? '';
        $referer    = $_SERVER['HTTP_REFERER'] ?? '';
        $originHost = strtolower(parse_url($origin, PHP_URL_HOST) ?? '');
        $refererHost = strtolower(parse_url($referer, PHP_URL_HOST) ?? '');

        // Untuk loginGoogle, pastikan request berasal dari domain yang sama persis jika Origin dikirimkan browser
        if ($action === 'loginGoogle' && $origin !== '') {
            if ($originHost !== $hostOnly) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Permintaan ditolak: origin tidak valid.']);
                exit;
            }
        }

        // Blokir action non-publik jika origin/referer ada dan tidak cocok persis dengan host
        if (!in_array($action, $publicActions, true)) {
            if (($origin !== '' && $originHost !== $hostOnly) || ($origin === '' && $referer !== '' && $refererHost !== $hostOnly)) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Permintaan ditolak: origin tidak valid.']);
                exit;
            }
        }
    }
})();


require_once __DIR__ . '/includes/api/helpers.php';

// ============================================================
// CENTRAL AUTHENTICATION & UNIFIED RBAC POLICY
// Semua kontrol akses role per action didefinisikan terpusat di sini.
// Handler tetap bertanggung jawab atas kepemilikan/scope data (row-level).
// ============================================================
$publicApiActions = [
    'login', 'loginGoogle', 'logout',
    'requestResetPassword', 'verifyResetOtp', 'setNewPassword',
    'getAppConfig', 'getModeAbsen', 'validateNisn',
    'submitPendaftaran',
    'getAnalyticsShowcase', 'exportAnalyticsCsv', 'demoLogin',
];

$adminRoles           = ['admin'];
$adminOrKepsek        = ['admin', 'kepsek'];
$adminKepsekSekre     = ['admin', 'kepsek', 'sekretaris'];
$keuanganRoles        = ['admin', 'kepsek', 'bendahara'];
$kasirRoles           = ['admin', 'bendahara'];
$akademikRoles        = ['admin', 'kepsek', 'guru', 'walikelas'];
$absensiManageRoles   = ['admin', 'kepsek', 'sekretaris', 'guru', 'walikelas'];
$scanRoles            = ['admin', 'kepsek', 'sekretaris', 'guru', 'walikelas', 'scanner'];
$inventarisRoles      = ['admin', 'kepsek', 'pencatat', 'inventaris'];

$rbacPolicy = [
    // Auth & Profil Akun
    'verifyUser'               => null,
    'gantiPassword'            => null,
    'myGoogleEmail'            => null,

    // Siswa & Alumni
    'getSiswaList'             => ['admin', 'guru', 'walikelas', 'kepsek', 'sekretaris', 'wakel'],
    'getSiswaByKelas'          => ['admin', 'guru', 'walikelas', 'kepsek', 'sekretaris', 'wakel'],
    'getSiswaByNisn'           => ['admin', 'guru', 'walikelas', 'kepsek', 'sekretaris', 'wakel', 'siswa', 'alumni'],
    'getSiswaForScanCache'     => $scanRoles,
    'updateFotoSiswa'          => ['admin', 'kepsek', 'sekretaris', 'guru', 'walikelas', 'siswa'],
    'addSiswa'                 => $adminKepsekSekre,
    'updateSiswa'              => $adminKepsekSekre,
    'deleteSiswa'              => $adminKepsekSekre,
    'deleteMultipleSiswa'      => $adminKepsekSekre,
    'importSiswaBulk'          => $adminKepsekSekre,
    'processIndividualPromotion' => $adminOrKepsek,
    'processGradePromotion'    => $adminOrKepsek,
    'getAlumniList'            => $adminKepsekSekre,
    'getAlumniDetail'          => $adminKepsekSekre,
    'getDaftarTahunLulus'      => ['admin', 'kepsek', 'sekretaris', 'wakel'],
    'deleteAlumni'             => $adminKepsekSekre,
    'deleteMultipleAlumni'     => $adminKepsekSekre,

    // Guru & User
    'getGuruList'              => ['admin', 'kepsek', 'sekretaris', 'guru', 'walikelas'],
    'getProfilGuruList'        => ['admin', 'guru', 'walikelas', 'kepsek', 'sekretaris', 'wakel'],
    'getGuruForScanCache'      => ['admin', 'guru', 'walikelas', 'kepsek', 'sekretaris', 'wakel', 'scanner'],
    'getManagedUsers'          => $adminRoles,
    'getGuruMengajarList'      => ['admin', 'guru', 'walikelas', 'kepsek', 'sekretaris', 'wakel'],
    'getInfoGuru'              => ['admin', 'guru', 'walikelas', 'kepsek', 'sekretaris', 'wakel', 'siswa', 'alumni'],
    'getProfilSaya'            => null,
    'updateFotoPegawai'        => ['admin', 'guru', 'walikelas', 'kepsek', 'sekretaris', 'wakel', 'pencatat', 'inventaris', 'bendahara', 'scanner'],
    'getJadwalMengajarSaya'    => ['admin', 'guru', 'walikelas'],
    'addGuru'                  => $adminRoles,
    'updateGuru'               => $adminRoles,
    'deleteGuru'               => $adminRoles,
    'deleteMultipleGuru'       => $adminRoles,
    'importGuruBulk'           => $adminRoles,
    'addProfilGuru'            => $adminKepsekSekre,
    'updateProfilGuru'         => $adminKepsekSekre,
    'deleteProfilGuru'         => $adminKepsekSekre,
    'deleteMultipleProfilGuru' => $adminKepsekSekre,
    'importProfilGuruBulk'     => $adminKepsekSekre,
    'setGuruMengajarList'      => $adminKepsekSekre,
    'setKelasWali'             => $adminKepsekSekre,
    'syncGuruRoles'            => $adminKepsekSekre,

    // Kelas, Mapel, Jadwal
    'getKelasList'             => null,
    'getDaftarKelas'           => null,
    'getKelasMaster'           => null,
    'addKelas'                 => $adminKepsekSekre,
    'updateKelas'              => $adminKepsekSekre,
    'setWaliKelas'             => $adminKepsekSekre,
    'deleteKelas'              => $adminKepsekSekre,
    'getDaftarMapel'           => null,
    'getMapelDariGuru'         => null,
    'getMapelMaster'           => null,
    'addMapel'                 => $adminKepsekSekre,
    'updateMapel'              => $adminKepsekSekre,
    'deleteMapel'              => $adminKepsekSekre,
    'getJadwalList'            => null,
    'getJadwalHariIni'         => null,
    'getJadwalByHari'          => null,
    'addJadwal'                => $adminKepsekSekre,
    'updateJadwal'             => $adminKepsekSekre,
    'deleteMultipleJadwal'     => $adminKepsekSekre,
    'bersihkanDuplikatJadwal'  => $adminKepsekSekre,
    'importJadwalBulk'         => $adminKepsekSekre,

    // Absensi & Hari Libur & Konfigurasi
    'scanAbsensi'              => $scanRoles,
    'scanAbsensiGuru'          => $scanRoles,
    'scanUniversal'            => $scanRoles,
    'batchScanAbsensi'         => $scanRoles,
    'getAbsensiToday'          => ['admin', 'guru', 'walikelas', 'kepsek', 'sekretaris', 'wakel', 'scanner', 'siswa'],
    'getAbsensiList'           => ['admin', 'guru', 'walikelas', 'kepsek', 'sekretaris', 'wakel', 'scanner'],
    'getAbsensiGuruList'       => ['admin', 'guru', 'walikelas', 'kepsek', 'sekretaris', 'wakel', 'scanner'],
    'getDaftarHadirByKelasAndTanggal' => ['admin', 'guru', 'walikelas', 'kepsek', 'sekretaris', 'wakel'],
    'getMonitoringRealtime'    => ['admin', 'guru', 'walikelas', 'kepsek', 'sekretaris', 'wakel'],
    'getRekapAbsensiRange'     => ['admin', 'guru', 'walikelas', 'kepsek', 'sekretaris', 'wakel'],
    'getAttendanceStats'       => null,
    'getAttendanceStatsGuru'   => ['admin', 'guru', 'walikelas', 'kepsek', 'sekretaris', 'wakel'],
    'getAdminDashboardCounts'  => ['admin', 'kepsek', 'sekretaris', 'wakel', 'superadmin'],
    'submitDaftarHadirGuru'    => ['admin', 'guru', 'walikelas', 'kepsek', 'sekretaris', 'wakel', 'scanner'],
    'updateAbsensiStatus'      => $absensiManageRoles,
    'updateAbsensiEntryByDate' => $absensiManageRoles,
    'deleteAbsensiEntry'       => $absensiManageRoles,
    'updateAbsensiGuruEntryByDate' => $adminKepsekSekre,
    'deleteAbsensiGuruEntry'   => $adminKepsekSekre,
    'getHariLibur'             => null,
    'addHariLiburRange'        => $adminKepsekSekre,
    'addHariLibur'             => $adminKepsekSekre,
    'updateHariLibur'          => $adminKepsekSekre,
    'deleteHariLibur'          => $adminKepsekSekre,
    'importHariLiburBulk'      => $adminKepsekSekre,
    'saveAppConfig'            => $adminOrKepsek,
    'setModeAbsen'             => $adminOrKepsek,

    // Nilai
    'getNilaiList'             => ['admin', 'guru', 'walikelas', 'kepsek', 'wakel', 'siswa', 'alumni'],
    'addNilai'                 => $akademikRoles,
    'updateNilai'              => $akademikRoles,
    'deleteNilai'              => $akademikRoles,
    'deleteMultipleNilai'      => $akademikRoles,
    'importNilaiBulk'          => $akademikRoles,
    'getNilaiKolom'            => $akademikRoles,
    'addNilaiKolom'            => $akademikRoles,
    'deleteNilaiKolom'         => $akademikRoles,

    // Perizinan
    'ajukanIzinSiswa'            => ['admin', 'kepsek', 'sekretaris', 'guru', 'walikelas', 'siswa'],
    'getPerizinanSiswaList'      => ['admin', 'guru', 'walikelas', 'kepsek', 'sekretaris', 'wakel'],
    'getPerizinanSiswaMilikSaya' => ['admin', 'kepsek', 'sekretaris', 'guru', 'walikelas', 'siswa'],
    'updateStatusPerizinanSiswa' => $absensiManageRoles,
    'deletePerizinanSiswa'       => ['admin', 'kepsek', 'sekretaris', 'guru', 'walikelas', 'siswa'],
    'ajukanIzinGuru'             => $absensiManageRoles,
    'getPerizinanList'           => ['admin', 'guru', 'walikelas', 'kepsek', 'sekretaris', 'wakel'],
    'updateStatusPerizinan'      => $adminKepsekSekre,
    'deletePerizinan'            => $absensiManageRoles,

    // Prestasi & Inventaris
    'getPrestasiList'          => $inventarisRoles,
    'addPrestasi'              => $inventarisRoles,
    'updatePrestasi'           => $inventarisRoles,
    'deletePrestasi'           => $inventarisRoles,
    'deleteMultiplePrestasi'   => $inventarisRoles,
    'importPrestasiBulk'       => $inventarisRoles,
    'getInventarisList'        => $inventarisRoles,
    'addInventaris'            => $inventarisRoles,
    'updateInventaris'         => $inventarisRoles,
    'deleteInventaris'         => $inventarisRoles,
    'deleteMultipleInventaris' => $inventarisRoles,
    'importInventarisBulk'     => $inventarisRoles,

    // Pendaftaran Siswa Baru
    'getPendaftarList'         => $adminKepsekSekre,
    'setStatusPendaftar'       => $adminKepsekSekre,
    'assignKelasPendaftar'     => $adminKepsekSekre,
    'setStatusPendaftarMasal'  => $adminKepsekSekre,
    'hapusPendaftar'           => $adminKepsekSekre,
    'hapusPendaftarMasal'      => $adminKepsekSekre,

    // Statistika & Analitik Admin / Kepsek / Sekretaris / Wali Kelas
    'getAdminStatistika'       => ['admin', 'kepsek', 'sekretaris', 'guru', 'walikelas'],
    'getStatistikaTrenDetail'  => ['admin', 'kepsek', 'sekretaris', 'guru', 'walikelas'],

    // Keuangan & Tabungan (SIKAS)
    'getStudents'              => $keuanganRoles,
    'getBills'                 => ['admin', 'kepsek', 'bendahara', 'siswa', 'alumni'],
    'getTransactions'          => $keuanganRoles,
    'addStudent'               => $keuanganRoles,
    'updateStudent'            => $keuanganRoles,
    'deleteStudent'            => $keuanganRoles,
    'deleteStudentsBulk'       => $keuanganRoles,
    'addBill'                  => $keuanganRoles,
    'updateBillStatus'         => $keuanganRoles,
    'deleteBill'               => $keuanganRoles,
    'deleteTransaction'        => $keuanganRoles,
    'getMasterTagihan'         => $keuanganRoles,
    'addMasterTagihan'         => $keuanganRoles,
    'updateMasterTagihan'      => $keuanganRoles,
    'deleteMasterTagihan'      => $keuanganRoles,
    'generateBulkBills'        => $keuanganRoles,
    'processPayment'           => $kasirRoles,
    'getDashboardStats'        => $keuanganRoles,
    'getTabunganList'          => $keuanganRoles,
    'getTabunganSaya'          => ['siswa'],
    'tabunganTransaksi'        => $keuanganRoles,
    'getTabunganRiwayat'       => $keuanganRoles,
    'hapusTabungan'            => $keuanganRoles,
    'hapusTabunganMasal'       => $keuanganRoles,

    // Tahun Ajaran & Laporan
    'getMonthlyReportData'     => ['admin', 'guru', 'walikelas', 'kepsek', 'sekretaris', 'wakel'],
    'archiveAndResetYear'      => $adminOrKepsek,

    // E-Journal (Admin, Kepala Sekolah, Sekretaris)
    'getEjournalList'          => $adminKepsekSekre,
    'getEjournalAttachment'    => $adminKepsekSekre,
    'saveEjournal'             => $adminKepsekSekre,
    'updateStatusEjournal'     => $adminOrKepsek,
    'deleteEjournal'           => $adminKepsekSekre,

    // Notifikasi & Pesan
    'getNotifikasiSaya'        => ['admin', 'guru', 'walikelas', 'kepsek', 'sekretaris', 'wakel', 'pencatat', 'inventaris', 'bendahara', 'siswa', 'alumni', 'scanner'],
    'markNotifikasiRead'       => ['admin', 'guru', 'walikelas', 'kepsek', 'sekretaris', 'wakel', 'pencatat', 'inventaris', 'bendahara', 'siswa', 'alumni', 'scanner'],
    'sendPesanNotifikasi'      => $adminKepsekSekre,
    'getPesanTerkirim'         => $adminKepsekSekre,
    'getNotifikasiRecipients'  => $adminKepsekSekre,
];

if (!in_array($action, $publicApiActions, true)) {
    // Fail-closed: action yang tidak terdaftar di $rbacPolicy ditolak.
    if (!array_key_exists($action, $rbacPolicy)) {
        sendJson(['success' => false, 'message' => 'Akses ditolak: aksi tidak terdaftar.']);
    }
    $allowedRoles = $rbacPolicy[$action];
    $currentSession = requireAuth($pdo, $input, $allowedRoles);
}

try {
    $apiGroupMap = [
        'login' => 'auth',
        'logout' => 'auth',
        'loginGoogle' => 'auth',
        'verifyUser' => 'auth',
        'gantiPassword' => 'auth',
        'myGoogleEmail' => 'auth',
        'requestResetPassword' => 'auth',
        'verifyResetOtp' => 'auth',
        'setNewPassword' => 'auth',
        'getSiswaList' => 'siswa',
        'getSiswaByKelas' => 'siswa',
        'getSiswaByNisn' => 'siswa',
        'updateFotoSiswa' => 'siswa',
        'addSiswa' => 'siswa',
        'updateSiswa' => 'siswa',
        'deleteSiswa' => 'siswa',
        'deleteMultipleSiswa' => 'siswa',
        'importSiswaBulk' => 'siswa',
        'getSiswaForScanCache' => 'siswa',
        'processIndividualPromotion' => 'alumni',
        'processGradePromotion' => 'alumni',
        'getAlumniList' => 'alumni',
        'getAlumniDetail' => 'alumni',
        'getDaftarTahunLulus' => 'alumni',
        'deleteAlumni' => 'alumni',
        'deleteMultipleAlumni' => 'alumni',
        'getGuruList' => 'guru',
        'getManagedUsers' => 'guru',
        'addGuru' => 'guru',
        'updateGuru' => 'guru',
        'deleteGuru' => 'guru',
        'deleteMultipleGuru' => 'guru',
        'getProfilGuruList' => 'guru',
        'addProfilGuru' => 'guru',
        'updateProfilGuru' => 'guru',
        'deleteProfilGuru' => 'guru',
        'deleteMultipleProfilGuru' => 'guru',
        'getGuruMengajarList' => 'guru',
        'setGuruMengajarList' => 'guru',
        'setKelasWali' => 'guru',
        'syncGuruRoles' => 'guru',
        'importGuruBulk' => 'guru',
        'importProfilGuruBulk' => 'guru',
        'getInfoGuru' => 'guru',
        'getProfilSaya' => 'guru',
        'updateFotoPegawai' => 'guru',
        'getJadwalMengajarSaya' => 'guru',
        'getGuruForScanCache' => 'guru',
        'getKelasList' => 'kelas-mapel',
        'getDaftarKelas' => 'kelas-mapel',
        'getKelasMaster' => 'kelas-mapel',
        'addKelas' => 'kelas-mapel',
        'updateKelas' => 'kelas-mapel',
        'setWaliKelas' => 'kelas-mapel',
        'deleteKelas' => 'kelas-mapel',
        'getDaftarMapel' => 'kelas-mapel',
        'getMapelDariGuru' => 'kelas-mapel',
        'getMapelMaster' => 'kelas-mapel',
        'addMapel' => 'kelas-mapel',
        'updateMapel' => 'kelas-mapel',
        'deleteMapel' => 'kelas-mapel',
        'getJadwalList' => 'kelas-mapel',
        'getJadwalHariIni' => 'kelas-mapel',
        'getJadwalByHari' => 'kelas-mapel',
        'addJadwal' => 'kelas-mapel',
        'updateJadwal' => 'kelas-mapel',
        'deleteMultipleJadwal' => 'kelas-mapel',
        'bersihkanDuplikatJadwal' => 'kelas-mapel',
        'importJadwalBulk' => 'kelas-mapel',
        'scanAbsensi' => 'absensi',
        'scanAbsensiGuru' => 'absensi',
        'scanUniversal' => 'absensi',
        'getAbsensiToday' => 'absensi',
        'getAbsensiList' => 'absensi',
        'getAbsensiGuruList' => 'absensi',
        'updateAbsensiStatus' => 'absensi',
        'updateAbsensiEntryByDate' => 'absensi',
        'deleteAbsensiEntry' => 'absensi',
        'updateAbsensiGuruEntryByDate' => 'absensi',
        'deleteAbsensiGuruEntry' => 'absensi',
        'getDaftarHadirByKelasAndTanggal' => 'absensi',
        'submitDaftarHadirGuru' => 'absensi',
        'getHariLibur' => 'absensi',
        'addHariLiburRange' => 'absensi',
        'addHariLibur' => 'absensi',
        'updateHariLibur' => 'absensi',
        'importHariLiburBulk' => 'absensi',
        'deleteHariLibur' => 'absensi',
        'getAppConfig' => 'absensi',
        'getModeAbsen' => 'absensi',
        'saveAppConfig' => 'absensi',
        'setModeAbsen' => 'absensi',
        'getMonitoringRealtime' => 'absensi',
        'getRekapAbsensiRange' => 'absensi',
        'getAttendanceStats' => 'absensi',
        'getAttendanceStatsGuru' => 'absensi',
        'batchScanAbsensi' => 'absensi',
        'getNilaiList' => 'nilai',
        'addNilai' => 'nilai',
        'updateNilai' => 'nilai',
        'deleteNilai' => 'nilai',
        'deleteMultipleNilai' => 'nilai',
        'importNilaiBulk' => 'nilai',
        'getNilaiKolom' => 'nilai',
        'addNilaiKolom' => 'nilai',
        'deleteNilaiKolom' => 'nilai',
        'ajukanIzinSiswa' => 'perizinan',
        'getPerizinanSiswaList' => 'perizinan',
        'getPerizinanSiswaMilikSaya' => 'perizinan',
        'updateStatusPerizinanSiswa' => 'perizinan',
        'deletePerizinanSiswa' => 'perizinan',
        'ajukanIzinGuru' => 'perizinan',
        'getPerizinanList' => 'perizinan',
        'updateStatusPerizinan' => 'perizinan',
        'deletePerizinan' => 'perizinan',
        'getPrestasiList' => 'prestasi-inventaris',
        'addPrestasi' => 'prestasi-inventaris',
        'updatePrestasi' => 'prestasi-inventaris',
        'deletePrestasi' => 'prestasi-inventaris',
        'deleteMultiplePrestasi' => 'prestasi-inventaris',
        'importPrestasiBulk' => 'prestasi-inventaris',
        'getInventarisList' => 'prestasi-inventaris',
        'addInventaris' => 'prestasi-inventaris',
        'updateInventaris' => 'prestasi-inventaris',
        'deleteInventaris' => 'prestasi-inventaris',
        'deleteMultipleInventaris' => 'prestasi-inventaris',
        'importInventarisBulk' => 'prestasi-inventaris',
        'getStudents' => 'keuangan',
        'getBills' => 'keuangan',
        'getTransactions' => 'keuangan',
        'addStudent' => 'keuangan',
        'updateStudent' => 'keuangan',
        'deleteStudent' => 'keuangan',
        'deleteStudentsBulk' => 'keuangan',
        'addBill' => 'keuangan',
        'updateBillStatus' => 'keuangan',
        'deleteBill' => 'keuangan',
        'deleteTransaction' => 'keuangan',
        'getMasterTagihan' => 'keuangan',
        'addMasterTagihan' => 'keuangan',
        'updateMasterTagihan' => 'keuangan',
        'deleteMasterTagihan' => 'keuangan',
        'generateBulkBills' => 'keuangan',
        'processPayment' => 'keuangan',
        'getDashboardStats' => 'keuangan',
        'getAdminDashboardCounts' => 'absensi',
        'getTabunganList' => 'keuangan',
        'getTabunganSaya' => 'keuangan',
        'tabunganTransaksi' => 'keuangan',
        'getTabunganRiwayat' => 'keuangan',
        'hapusTabungan' => 'keuangan',
        'hapusTabunganMasal' => 'keuangan',
        'getMonthlyReportData' => 'laporan',
        'archiveAndResetYear' => 'laporan',
        'submitPendaftaran' => 'pendaftaran',
        'getPendaftarList' => 'pendaftaran',
        'setStatusPendaftar' => 'pendaftaran',
        'assignKelasPendaftar' => 'pendaftaran',
        'setStatusPendaftarMasal' => 'pendaftaran',
        'hapusPendaftar' => 'pendaftaran',
        'hapusPendaftarMasal' => 'pendaftaran',
        'getNotifikasiSaya' => 'notifikasi',
        'markNotifikasiRead' => 'notifikasi',
        'sendPesanNotifikasi' => 'notifikasi',
        'getPesanTerkirim' => 'notifikasi',
        'getNotifikasiRecipients' => 'notifikasi',
        'getAdminStatistika' => 'analytics',
        'getStatistikaTrenDetail' => 'analytics',
        'getEjournalList' => 'ejournal',
        'getEjournalAttachment' => 'ejournal',
        'saveEjournal' => 'ejournal',
        'updateStatusEjournal' => 'ejournal',
        'deleteEjournal' => 'ejournal',
        'getAnalyticsShowcase' => 'analytics',
        'exportAnalyticsCsv' => 'analytics',
        'demoLogin' => 'analytics',
    ];
    if (isset($apiGroupMap[$action])) {
        include __DIR__ . '/includes/api/handlers-' . $apiGroupMap[$action] . '.php';
    } else {
        sendJson(['success' => true, 'message' => 'OK']);
    }
} catch (Throwable $e) {
    error_log('[SIAKAD API] ' . $action . ': ' . $e->getMessage());
    sendJson([
        'success' => false,
        'message' => APP_IS_LOCAL ? 'Server Error: ' . $e->getMessage()
            : 'Permintaan belum dapat diproses. Silakan coba lagi.',
    ]);
}
