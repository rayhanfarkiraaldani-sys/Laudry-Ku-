<?php
/**
 * Laundry-ku · Konfigurasi Aplikasi
 * ============================================================
 * Sesuaikan nilai-nilai di bawah sebelum menjalankan aplikasi.
 * JANGAN commit file ini ke repository publik.
 * ============================================================
 */

declare(strict_types=1);

// ── Database ─────────────────────────────────────────────────
define('DB_HOST',    'sql110.infinityfree.com');
define('DB_PORT',    '3306');
define('DB_NAME',    'if0_43722105_LaundryKu12');
define('DB_USER',    'if0_43722105');
define('DB_PASS',    '3WwhYb9fsWA9');
define('DB_CHARSET', 'utf8mb4');

// ── WhatsApp Admin ───────────────────────────────────────────
// Nomor tanpa tanda + dan spasi, diawali kode negara (62 = Indonesia)
define('WA_ADMIN_NUMBER', '6281377969836');

// ── Base URL (tanpa trailing slash) ─────────────────────────
// Otomatis mendeteksi host, HTTPS (termasuk di balik reverse proxy/ngrok), & subfolder
$forwardedProto = strtolower(trim(explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')[0]));
$isHttps  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $forwardedProto === 'https';
$protocol = $isHttps ? 'https://' : 'http://';
$rawHost  = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost';
$host     = trim(explode(',', $rawHost)[0]);
$script   = $_SERVER['SCRIPT_NAME'] ?? '';
$basePath = (str_starts_with($script, '/CAPSTONE PROJECT/') || str_starts_with($script, '/CAPSTONE%20PROJECT/'))
    ? '/CAPSTONE%20PROJECT'
    : '';
define('BASE_URL', $protocol . $host . $basePath);

// ── Upload Settings ──────────────────────────────────────────
define('UPLOAD_DIR',      __DIR__ . '/../uploads/');
define('UPLOAD_MAX_MB',   5);   // Batas upload bukti komplain dalam MB
define('UPLOAD_ALLOWED',  ['image/jpeg', 'image/png', 'image/webp', 'application/pdf']);

// ── Session ──────────────────────────────────────────────────
define('SESSION_NAME',    'laundry_ku_sess');
define('SESSION_LIFETIME', 7200);  // detik (2 jam)

// ── Timezone ─────────────────────────────────────────────────
date_default_timezone_set('Asia/Jakarta');
