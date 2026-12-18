<?php
/**
 * Laundry-ku · CSRF Protection
 * ============================================================
 * Penggunaan di form HTML:
 *   <?= csrf_field() ?>
 *
 * Penggunaan di handler (POST):
 *   csrf_verify();    // otomatis redirect jika token tidak valid
 *
 * Atau manual:
 *   if (!csrf_check()) { /* tolak *\/ }
 * ============================================================
 */

declare(strict_types=1);

/** Pastikan session sudah aktif sebelum memanggil fungsi ini. */

// ── Generate / Ambil Token ────────────────────────────────────
function csrf_token(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

// ── Hidden Input HTML ─────────────────────────────────────────
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf_token" value="'
         . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8')
         . '">';
}

// ── Verifikasi Token ──────────────────────────────────────────
/**
 * Mengembalikan true jika token dari POST cocok dengan session.
 * Menggunakan hash_equals untuk mencegah timing attack.
 */
function csrf_check(): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $submitted = $_POST['_csrf_token'] ?? '';
    $stored    = $_SESSION['_csrf_token'] ?? '';

    if (empty($submitted) || empty($stored)) {
        return false;
    }

    return hash_equals($stored, $submitted);
}

/**
 * Verifikasi CSRF; jika gagal tampilkan pesan error dan hentikan eksekusi.
 */
function csrf_verify(): void
{
    if (!csrf_check()) {
        http_response_code(403);
        echo '403 – Permintaan tidak valid (token CSRF salah). '
           . '<a href="javascript:history.back()">Kembali</a>';
        exit;
    }
}
