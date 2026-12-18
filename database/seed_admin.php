<?php
/**
 * Laundry-ku · Seed Data
 * ============================================================
 * Memasukkan:
 *   - 1 akun admin  : kasir1 / admin123
 *   - 1 transaksi   : LDY-20261001-001 (Budi Santoso)
 *   - 1 riwayat     : status 'Antre'
 *
 * Jalankan sekali saja dari CLI atau browser:
 *   php database/seed_admin.php
 * ============================================================
 */

declare(strict_types=1);

// ── Konfigurasi koneksi (sesuaikan jika perlu) ──────────────
$host    = '127.0.0.1';
$port    = '3306';
$dbname  = 'laundry_tracker';
$user    = 'root';
$pass    = '';          // kosong di XAMPP/Laragon default
// ────────────────────────────────────────────────────────────

try {
    $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    echo "✅  Koneksi database berhasil.\n\n";

    // ── 1. Insert admin ──────────────────────────────────────
    $username      = 'kasir1';
    $passwordPlain = 'admin123';
    $passwordHash  = password_hash($passwordPlain, PASSWORD_DEFAULT);
    $nama          = 'Kasir Utama';

    // Cek apakah sudah ada, hindari duplikat saat seed dijalankan ulang
    $cekAdmin = $pdo->prepare("SELECT id_admin FROM admin WHERE username = ?");
    $cekAdmin->execute([$username]);
    $adminRow = $cekAdmin->fetch();

    if ($adminRow) {
        $idAdmin = (int) $adminRow['id_admin'];
        echo "ℹ️   Admin '{$username}' sudah ada (id_admin={$idAdmin}), lewati insert.\n";
    } else {
        $stmtAdmin = $pdo->prepare(
            "INSERT INTO admin (username, password_hash, nama) VALUES (?, ?, ?)"
        );
        $stmtAdmin->execute([$username, $passwordHash, $nama]);
        $idAdmin = (int) $pdo->lastInsertId();
        echo "✅  Admin '{$username}' berhasil dibuat (id_admin={$idAdmin}).\n";
    }

    // ── 2. Insert transaksi contoh ───────────────────────────
    $kodeResi      = 'LDY-20261001-001';
    $namaPelanggan = 'Budi Santoso';
    $noHp          = '081234567890';
    $beratKg       = 3.50;
    $deadline      = '2026-10-03';
    $status        = 'Antre';

    $cekResi = $pdo->prepare("SELECT id_transaksi FROM transaksi WHERE kode_resi = ?");
    $cekResi->execute([$kodeResi]);
    $resiRow = $cekResi->fetch();

    if ($resiRow) {
        $idTransaksi = (int) $resiRow['id_transaksi'];
        echo "ℹ️   Transaksi '{$kodeResi}' sudah ada (id_transaksi={$idTransaksi}), lewati insert.\n";
    } else {
        $stmtTrx = $pdo->prepare(
            "INSERT INTO transaksi
               (kode_resi, nama_pelanggan, no_hp, berat_kg, deadline, status, id_admin)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmtTrx->execute([
            $kodeResi, $namaPelanggan, $noHp,
            $beratKg, $deadline, $status, $idAdmin,
        ]);
        $idTransaksi = (int) $pdo->lastInsertId();
        echo "✅  Transaksi '{$kodeResi}' berhasil dibuat (id_transaksi={$idTransaksi}).\n";

        // ── 3. Insert riwayat_status 'Antre' ─────────────────
        $stmtRiwayat = $pdo->prepare(
            "INSERT INTO riwayat_status (id_transaksi, status) VALUES (?, ?)"
        );
        $stmtRiwayat->execute([$idTransaksi, 'Antre']);
        $idRiwayat = (int) $pdo->lastInsertId();
        echo "✅  Riwayat status 'Antre' berhasil dibuat (id_riwayat={$idRiwayat}).\n";
    }

    echo "\n========================================\n";
    echo "  Seed selesai!\n";
    echo "  Akun uji → username: kasir1 | password: admin123\n";
    echo "  Resi contoh → {$kodeResi}\n";
    echo "========================================\n";

} catch (PDOException $e) {
    echo "❌  Gagal: " . $e->getMessage() . "\n";
    exit(1);
}
