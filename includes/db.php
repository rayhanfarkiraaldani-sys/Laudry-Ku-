<?php
/**
 * Laundry-ku · Koneksi Database (PDO Singleton)
 * ============================================================
 * Penggunaan:
 *   require_once __DIR__ . '/../config/config.php';
 *   require_once __DIR__ . '/db.php';
 *   $pdo = db();
 * ============================================================
 */

declare(strict_types=1);

/**
 * Mengembalikan instance PDO tunggal (singleton).
 * Melempar PDOException apabila koneksi gagal.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
        );

        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            // Lempar exception saat ada error SQL
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // Gunakan prepared statement native MySQL (WAJIB)
            PDO::ATTR_EMULATE_PREPARES   => false,
            // Kembalikan hasil sebagai array asosiatif secara default
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Pastikan charset header koneksi konsisten
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ]);
    }

    return $pdo;
}
