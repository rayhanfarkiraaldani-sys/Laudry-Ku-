<?php
/**
 * Laundry-ku · Autentikasi Admin
 * ============================================================
 * Fungsi:
 *   auth_start()        – inisialisasi session
 *   auth_login($u,$p)   – verifikasi kredensial, simpan session
 *   auth_logout()       – hapus session
 *   auth_check()        – redirect ke login jika belum login
 *   auth_is_logged_in() – cek status login (bool)
 *   auth_user()         – ambil data admin yg sedang login
 * ============================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/db.php';

// ── Inisialisasi Session ──────────────────────────────────────
function auth_start(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'secure'   => false,   // ubah ke true jika pakai HTTPS
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

// ── Login ─────────────────────────────────────────────────────
/**
 * Memverifikasi username & password.
 * Mengembalikan true jika berhasil, false jika gagal.
 */
function auth_login(string $username, string $password): bool
{
    $pdo  = db();
    $stmt = $pdo->prepare(
        "SELECT id_admin, username, password_hash, nama
           FROM admin
          WHERE username = ?
          LIMIT 1"
    );
    $stmt->execute([$username]);
    $row = $stmt->fetch();

    if ($row && password_verify($password, $row['password_hash'])) {
        // Regenerate session ID untuk mencegah session fixation
        session_regenerate_id(true);

        $_SESSION['admin'] = [
            'id_admin' => $row['id_admin'],
            'username' => $row['username'],
            'nama'     => $row['nama'],
        ];
        return true;
    }

    return false;
}

// ── Logout ────────────────────────────────────────────────────
function auth_logout(): void
{
    auth_start();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

// ── Guard ─────────────────────────────────────────────────────
/**
 * Hanya izinkan admin yang sudah login.
 * Jika belum, redirect ke halaman login.
 */
function auth_check(): void
{
    auth_start();
    if (empty($_SESSION['admin'])) {
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }
}

// ── Helper ───────────────────────────────────────────────────
function auth_is_logged_in(): bool
{
    auth_start();
    return !empty($_SESSION['admin']);
}

function auth_user(): array
{
    auth_start();
    return $_SESSION['admin'] ?? [];
}
