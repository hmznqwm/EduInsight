<?php
// ============================================================
// SECURITY HEADERS & CONTENT SECURITY POLICY (CSP)
// ============================================================
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff', true);
    header('X-Frame-Options: SAMEORIGIN', true);
    header('X-XSS-Protection: 1; mode=block', true);
    header('Referrer-Policy: strict-origin-when-cross-origin', true);
    header('Permissions-Policy: geolocation=(self), microphone=(self), camera=(self)', true);
    header("Content-Security-Policy: default-src 'self'; script-src 'self' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://cdn.sheetjs.com https://accounts.google.com; script-src-attr 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; font-src 'self' data: https://fonts.gstatic.com https://cdnjs.cloudflare.com; img-src 'self' data: blob: https:; connect-src 'self' https://accounts.google.com https://oauth2.googleapis.com https://www.googleapis.com; frame-src 'self' https://accounts.google.com; object-src 'none'; base-uri 'self';", true);
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains', true);
    }
}

// ============================================================
// KONFIGURASI DATABASE - SIAKAD
// ============================================================
// CARA PAKAI (pilih salah satu):
//
// [A] LOKAL (XAMPP/Laragon): tidak perlu ubah apa-apa.
//     File ini otomatis memakai host lokal dan akun root tanpa password.
//
// [B] HOSTING (disarankan — lebih aman):
//     Set variabel environment berikut di panel hosting
//     (cPanel → Softaculous / PHP Config, atau .env via file manager):
//       DB_HOST  = nama host database dari cPanel
//       DB_NAME  = nama database
//       DB_USER  = username database
//       DB_PASS  = password database
//     Jika env sudah diisi, nilai di bawah TIDAK akan dipakai.
//
// [C] HOSTING tanpa env (isi langsung di bawah — JANGAN commit ke repo publik):
//     Isi $_prod_db_* di bagian "NILAI FALLBACK" di bawah.
// ============================================================

// ── Muat file .env jika tersedia (aman untuk shared hosting) ─
$_dotEnv = [];
$_envFile = dirname(__DIR__) . '/.env';
if (is_file($_envFile) && is_readable($_envFile)) {
    foreach (file($_envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $_line) {
        $_line = trim($_line);
        if ($_line === '' || str_starts_with($_line, '#') || !str_contains($_line, '=')) {
            continue;
        }
        [$_k, $_v] = explode('=', $_line, 2);
        $_k = trim($_k);
        $_v = trim($_v);
        if (strlen($_v) >= 2 && (($_v[0] === '"' && $_v[-1] === '"') || ($_v[0] === "'" && $_v[-1] === "'"))) {
            $_v = substr($_v, 1, -1);
        }
        if ($_k !== '') {
            $_dotEnv[$_k] = $_v;
            $_ENV[$_k] = $_v;
            $_SERVER[$_k] = $_v;
            if (function_exists('putenv')) {
                @putenv("$_k=$_v");
            }
        }
    }
    unset($_line, $_k, $_v);
}
unset($_envFile);

$_envGet = static function (string $key, string $default = '') use ($_dotEnv): string {
    $val = $_dotEnv[$key] ?? $_ENV[$key] ?? $_SERVER[$key] ?? (getenv($key) !== false ? getenv($key) : null);
    return ($val !== null && $val !== '') ? (string)$val : $default;
};

// ── Deteksi lingkungan ──────────────────────────────────────
$_host = $_SERVER['HTTP_HOST']   ?? '';
$_addr = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$_appEnv = strtolower($_envGet('APP_ENV'));

$_localHost = preg_match('/^(?:localhost|127\.0\.0\.1|\[::1\])(?::\d+)?$/i', $_host)
    || preg_match('/\.(?:test|local)(?::\d+)?$/i', $_host);
$_isLocal = php_sapi_name() === 'cli'
    || $_appEnv === 'local'
    || ($_localHost && in_array($_addr, ['127.0.0.1', '::1'], true))
    || ($_appEnv !== 'production' && ($_localHost
        || in_array($_addr, ['127.0.0.1', '::1'], true)
        || preg_match('/^(10\.|172\.(1[6-9]|2\d|3[01])\.\d|192\.168\.)/', $_addr)));

unset($_host, $_addr, $_localHost);

// ── NILAI FALLBACK (dipakai jika env tidak disetel) ─────────
// Lokal
// MySQL Laragon mendengarkan di IPv4. Hindari percobaan koneksi IPv6
// sebelum fallback ke IPv4, sambil tetap mendukung socket lokal di Unix.
$_local_db_host = PHP_OS_FAMILY === 'Windows' ? '127.0.0.1' : 'localhost';
$_local_db_user = 'root';
$_local_db_pass = '';
$_local_db_name = 'siakad_db';

// Hosting — ganti nilai di bawah ini dengan kredensial dari cPanel
// PERBAIKAN KEAMANAN: hardcoded credential dihapus. Wajib isi via env
// atau ganti string kosong di bawah dengan nilai aktual Anda.
// JANGAN commit file ini ke repository publik jika sudah diisi.
$_prod_db_host = $_envGet('DB_HOST');   // contoh: 'sql211.infinityfree.com'
$_prod_db_user = $_envGet('DB_USER');   // contoh: 'if0_12345678'
$_prod_db_pass = $_envGet('DB_PASS');   // isi via env — JANGAN hardcode
$_prod_db_name = $_envGet('DB_NAME');   // contoh: 'if0_12345678_siakad_db'

// ── Resolusi nilai aktif ─────────────────────────────────────
$db_driver = strtolower($_envGet('DB_DRIVER'));
$db_url    = $_envGet('DATABASE_URL');
$db_schema = $_envGet('DB_SCHEMA', 'eduinsight');
$db_port   = $_envGet('DB_PORT', '5432');

if ($db_url !== '' && (str_starts_with($db_url, 'postgres://') || str_starts_with($db_url, 'postgresql://'))) {
    $parts = parse_url($db_url);
    $db_driver = 'pgsql';
    $db_host   = $parts['host'] ?? '';
    $db_port   = (string)($parts['port'] ?? '5432');
    $db_user   = isset($parts['user']) ? urldecode($parts['user']) : '';
    $db_pass   = isset($parts['pass']) ? urldecode($parts['pass']) : '';
    $db_name   = isset($parts['path']) ? ltrim($parts['path'], '/') : 'postgres';
} else {
    $db_host = $_isLocal ? $_local_db_host : $_prod_db_host;
    $db_user = $_isLocal ? $_local_db_user : $_prod_db_user;
    $db_pass = $_isLocal ? $_local_db_pass : $_prod_db_pass;
    $db_name = $_isLocal ? $_local_db_name : $_prod_db_name;
    if ($db_driver === '' && ($db_host !== '' && (str_contains($db_host, 'supabase.') || $db_port === '6543'))) {
        $db_driver = 'pgsql';
    }
}
if ($db_driver === '') {
    $db_driver = 'mysql';
}

// Cegah startup production tanpa konfigurasi database
if (!$_isLocal && ($db_host === '' || $db_name === '' || $db_user === '')) {
    error_log('[SIAKAD] Konfigurasi database production belum diisi (DB_HOST/DB_NAME/DB_USER atau DATABASE_URL).');
    if (!defined('SIAKAD_NO_JSON_ERROR')) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(503);
        echo json_encode(['success' => false, 'message' => 'Konfigurasi server belum lengkap.']);
    } else {
        http_response_code(503);
        echo 'Konfigurasi server belum lengkap.';
    }
    exit;
}

unset($_local_db_host, $_local_db_user, $_local_db_pass, $_local_db_name,
      $_prod_db_host,  $_prod_db_user,  $_prod_db_pass,  $_prod_db_name, $db_url);

// ============================================================
// GOOGLE LOGIN
// Isi dengan Client ID dari Google Cloud Console:
// https://console.cloud.google.com/apis/credentials
// Kosongkan string ('') untuk menonaktifkan fitur ini.
// PERBAIKAN KEAMANAN: set via env, jangan hardcode di sini.
// ============================================================
define('GOOGLE_CLIENT_ID', $_envGet('GOOGLE_CLIENT_ID'));

// ============================================================
// SMTP GMAIL — pengirim email OTP (Lupa Password)
// SMTP_PASS = App Password Gmail (16 huruf tanpa spasi).
// Cara buat: Google Account → Keamanan → Verifikasi 2 Langkah
//            → Sandi Aplikasi → buat sandi khusus "Mail"
// PERBAIKAN KEAMANAN: WAJIB set via environment variable.
// Jangan hardcode credential SMTP di sini.
// ============================================================
define('SMTP_USER', $_envGet('SMTP_USER'));
define('SMTP_PASS', $_envGet('SMTP_PASS'));
define('SMTP_HOST', $_envGet('SMTP_HOST', 'smtp.gmail.com'));
define('SMTP_PORT', (int)$_envGet('SMTP_PORT', '587'));
define('SMTP_SECURE', strtolower($_envGet('SMTP_SECURE', 'tls')));

// ============================================================
// MODE APLIKASI (set APP_ENV=production di hosting)
// Dipakai untuk mencegah info debug bocor ke response
// ============================================================
define('APP_IS_LOCAL', $_isLocal);

unset($_dotEnv, $_envGet, $_appEnv, $_isLocal);

// ============================================================
// KONEKSI DATABASE
// ============================================================
try {
    if ($db_driver === 'pgsql') {
        require_once __DIR__ . '/pg-compat.php';
        $pdo = new PgCompatPDO(
            "pgsql:host=$db_host;port=$db_port;dbname=$db_name;sslmode=require",
            $db_user,
            $db_pass,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => true,
            ]
        );
        $safeSchema = preg_replace('/[^a-zA-Z0-9_]/', '', $db_schema) ?: 'eduinsight';
        $pdo->exec("SET search_path TO \"$safeSchema\", public");
    } else {
        $pdo = new PDO(
            "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4",
            $db_user,
            $db_pass,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }
} catch (PDOException $e) {
    // Catat error ke log server — JANGAN tampilkan detail ke browser
    error_log('[SIAKAD] Koneksi database gagal: ' . $e->getMessage());

    if (!defined('SIAKAD_NO_JSON_ERROR')) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(503);
        echo json_encode([
            'success' => false,
            'message' => 'Layanan sementara tidak tersedia. Silakan coba beberapa saat lagi.',
        ]);
    } else {
        http_response_code(503);
        echo 'Layanan sementara tidak tersedia. Silakan coba beberapa saat lagi.';
    }
    exit;
}
