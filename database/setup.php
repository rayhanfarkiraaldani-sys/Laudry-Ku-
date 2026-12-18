<?php
/**
 * Laundry-ku · Setup Wizard (All-in-One)
 * ============================================================
 * Jalankan file ini SATU KALI via browser setelah Laragon aktif:
 *   http://localhost/CAPSTONE PROJECT/database/setup.php
 *
 * Skrip ini akan:
 *   1. Membuat database laundry_tracker
 *   2. Membuat semua tabel
 *   3. Menjalankan migrasi bukti_path
 *   4. Memasukkan data awal (admin + transaksi contoh)
 *
 * ⚠️  HAPUS atau rename file ini setelah setup selesai!
 * ============================================================
 */

declare(strict_types=1);

// ── Konfigurasi DB ────────────────────────────────────────────
$host   = '127.0.0.1';
$port   = '3306';
$dbname = 'laundry_tracker';
$user   = 'root';
$pass   = '';  // kosong di Laragon/XAMPP default
// ─────────────────────────────────────────────────────────────

$log = [];

function log_msg(string $type, string $msg): void {
    global $log;
    $log[] = ['type' => $type, 'msg' => $msg];
}

$sqlSchema = <<<SQL
CREATE TABLE IF NOT EXISTS admin (
  id_admin      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  username      VARCHAR(50)   NOT NULL,
  password_hash VARCHAR(255)  NOT NULL,
  nama          VARCHAR(100)      NULL,
  created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_admin),
  UNIQUE KEY uq_admin_username (username)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS transaksi (
  id_transaksi    INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  kode_resi       VARCHAR(20)   NOT NULL,
  nama_pelanggan  VARCHAR(100)  NOT NULL,
  no_hp           VARCHAR(15)   NOT NULL,
  berat_kg        DECIMAL(5,2)  NOT NULL,
  deadline        DATE          NOT NULL,
  status          ENUM('Antre','Dicuci','Disetrika','Siap Diambil','Selesai')
                                NOT NULL DEFAULT 'Antre',
  id_admin        INT UNSIGNED  NOT NULL,
  created_at      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_transaksi),
  UNIQUE KEY uq_transaksi_resi (kode_resi),
  KEY idx_transaksi_hp (no_hp),
  CONSTRAINT chk_berat CHECK (berat_kg > 0),
  CONSTRAINT fk_transaksi_admin
    FOREIGN KEY (id_admin) REFERENCES admin (id_admin)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS riwayat_status (
  id_riwayat    INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  id_transaksi  INT UNSIGNED  NOT NULL,
  status        ENUM('Antre','Dicuci','Disetrika','Siap Diambil','Selesai') NOT NULL,
  waktu         TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_riwayat),
  KEY idx_riwayat_transaksi (id_transaksi),
  CONSTRAINT fk_riwayat_transaksi
    FOREIGN KEY (id_transaksi) REFERENCES transaksi (id_transaksi)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS komplain (
  id_komplain   INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  id_transaksi  INT UNSIGNED  NOT NULL,
  jenis         ENUM('Barang kurang','Barang tertukar','Rusak','Lainnya') NOT NULL,
  deskripsi     TEXT          NOT NULL,
  bukti_path    VARCHAR(255)      NULL,
  status_tiket  ENUM('Baru','Diproses','Selesai') NOT NULL DEFAULT 'Baru',
  created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_komplain),
  KEY idx_komplain_transaksi (id_transaksi),
  CONSTRAINT fk_komplain_transaksi
    FOREIGN KEY (id_transaksi) REFERENCES transaksi (id_transaksi)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;
SQL;

$setupDone  = false;
$setupError = null;

if (isset($_POST['run_setup'])) {
    try {
        // Koneksi tanpa database terlebih dahulu
        $dsnRoot = "mysql:host={$host};port={$port};charset=utf8mb4";
        $pdo = new PDO($dsnRoot, $user, $pass, [
            PDO::ATTR_ERRMODE          => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        log_msg('success', "Koneksi ke MySQL berhasil ({$host}:{$port}).");

        // Buat database
        $pdo->exec(
            "CREATE DATABASE IF NOT EXISTS `{$dbname}`
             CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
        log_msg('success', "Database '{$dbname}' siap.");
        $pdo->exec("USE `{$dbname}`");

        // Jalankan schema (split per statement)
        foreach (array_filter(array_map('trim', explode(';', $sqlSchema))) as $sql) {
            if ($sql !== '') {
                $pdo->exec($sql);
            }
        }
        log_msg('success', "Semua tabel berhasil dibuat/sudah ada.");

        // Seed admin
        $cekAdmin = $pdo->prepare("SELECT id_admin FROM admin WHERE username = ?");
        $cekAdmin->execute(['kasir1']);
        $adminRow = $cekAdmin->fetch(PDO::FETCH_ASSOC);

        if ($adminRow) {
            $idAdmin = (int) $adminRow['id_admin'];
            log_msg('info', "Admin 'kasir1' sudah ada (id_admin={$idAdmin}).");
        } else {
            $hash = password_hash('admin123', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                "INSERT INTO admin (username, password_hash, nama) VALUES (?,?,?)"
            );
            $stmt->execute(['kasir1', $hash, 'Kasir Utama']);
            $idAdmin = (int) $pdo->lastInsertId();
            log_msg('success', "Admin 'kasir1' dibuat (id_admin={$idAdmin}).");
        }

        // Seed transaksi
        $kodeResi = 'LDY-20261001-001';
        $cekResi  = $pdo->prepare("SELECT id_transaksi FROM transaksi WHERE kode_resi = ?");
        $cekResi->execute([$kodeResi]);
        $resiRow = $cekResi->fetch(PDO::FETCH_ASSOC);

        if ($resiRow) {
            $idTrx = (int) $resiRow['id_transaksi'];
            log_msg('info', "Transaksi '{$kodeResi}' sudah ada (id_transaksi={$idTrx}).");
        } else {
            $stmtTrx = $pdo->prepare(
                "INSERT INTO transaksi
                   (kode_resi,nama_pelanggan,no_hp,berat_kg,deadline,status,id_admin)
                 VALUES (?,?,?,?,?,?,?)"
            );
            $stmtTrx->execute([
                $kodeResi,'Budi Santoso','081234567890',
                3.50,'2026-10-03','Antre',$idAdmin
            ]);
            $idTrx = (int) $pdo->lastInsertId();
            log_msg('success', "Transaksi '{$kodeResi}' dibuat (id_transaksi={$idTrx}).");

            $stmtRwt = $pdo->prepare(
                "INSERT INTO riwayat_status (id_transaksi,status) VALUES (?,?)"
            );
            $stmtRwt->execute([$idTrx,'Antre']);
            log_msg('success', "Riwayat status 'Antre' dibuat.");
        }

        $setupDone = true;

    } catch (PDOException $e) {
        $setupError = $e->getMessage();
        log_msg('error', "PDOException: {$setupError}");
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Setup Laundry-ku</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
  <style>body{font-family:'Nunito',sans-serif;}</style>
</head>
<body class="min-h-screen bg-gradient-to-br from-teal-50 to-white flex items-center justify-center p-6">
<div class="w-full max-w-xl">

  <div class="text-center mb-8">
    <div class="inline-flex items-center justify-center w-16 h-16 bg-teal-600 rounded-2xl shadow-lg mb-4">
      <span class="text-3xl">🧺</span>
    </div>
    <h1 class="text-2xl font-extrabold text-gray-800">Setup Laundry-ku</h1>
    <p class="text-sm text-gray-500 mt-1">Inisialisasi database &amp; data awal</p>
  </div>

  <div class="bg-white rounded-2xl shadow-lg p-6 space-y-4">

    <?php if (!$setupDone && !isset($_POST['run_setup'])): ?>
      <!-- Form konfirmasi -->
      <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-sm text-amber-800">
        <strong>⚠️ Perhatian:</strong> Skrip ini akan membuat database dan memasukkan data awal.
        Jalankan hanya sekali. Hapus file ini setelah selesai.
      </div>
      <dl class="text-sm space-y-1 text-gray-600">
        <div class="flex gap-2"><dt class="font-bold w-24">Host:</dt><dd><?= htmlspecialchars($host) ?>:<?= htmlspecialchars($port) ?></dd></div>
        <div class="flex gap-2"><dt class="font-bold w-24">Database:</dt><dd><?= htmlspecialchars($dbname) ?></dd></div>
        <div class="flex gap-2"><dt class="font-bold w-24">User:</dt><dd><?= htmlspecialchars($user) ?></dd></div>
      </dl>
      <form method="POST">
        <button type="submit" name="run_setup" value="1"
                class="w-full bg-teal-600 text-white font-bold py-3 rounded-xl
                       hover:bg-teal-700 active:scale-95 transition-all">
          🚀 Jalankan Setup
        </button>
      </form>

    <?php elseif ($setupDone): ?>
      <!-- Berhasil -->
      <div class="bg-green-50 border border-green-300 rounded-xl p-4 text-center">
        <div class="text-4xl mb-2">🎉</div>
        <h2 class="text-lg font-extrabold text-green-800">Setup Berhasil!</h2>
        <p class="text-sm text-green-700 mt-1">Database dan data awal sudah siap.</p>
      </div>

    <?php else: ?>
      <!-- Error -->
      <div class="bg-red-50 border border-red-300 rounded-xl p-4">
        <h2 class="font-bold text-red-700">❌ Setup Gagal</h2>
        <p class="text-sm text-red-600 mt-1"><?= htmlspecialchars($setupError ?? '') ?></p>
      </div>
    <?php endif; ?>

    <!-- Log -->
    <?php if (!empty($log)): ?>
      <div class="border border-gray-100 rounded-xl overflow-hidden">
        <div class="bg-gray-50 px-4 py-2 text-xs font-bold text-gray-500 uppercase tracking-widest">Log</div>
        <ul class="divide-y divide-gray-50 text-sm">
          <?php foreach ($log as $entry): ?>
            <?php
              $cls = match($entry['type']) {
                'success' => 'text-green-700 bg-green-50',
                'error'   => 'text-red-700 bg-red-50',
                default   => 'text-blue-700 bg-blue-50',
              };
              $icon = match($entry['type']) {
                'success' => '✅', 'error' => '❌', default => 'ℹ️',
              };
            ?>
            <li class="px-4 py-2 <?= $cls ?>">
              <?= $icon ?> <?= htmlspecialchars($entry['msg']) ?>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <?php if ($setupDone): ?>
      <div class="bg-gray-50 rounded-xl p-4 text-sm space-y-1">
        <p class="font-bold text-gray-700">Akun Admin:</p>
        <p>👤 Username: <strong class="font-mono">kasir1</strong></p>
        <p>🔑 Password: <strong class="font-mono">admin123</strong></p>
        <p>🎫 Resi contoh: <strong class="font-mono">LDY-20261001-001</strong></p>
      </div>
      <div class="flex gap-3">
        <a href="../admin/login.php"
           class="flex-1 text-center bg-teal-600 text-white font-bold py-2 rounded-xl
                  hover:bg-teal-700 transition-all">
          → Login Admin
        </a>
        <a href="../public/cek-status.php"
           class="flex-1 text-center bg-gray-100 text-gray-700 font-bold py-2 rounded-xl
                  hover:bg-gray-200 transition-all">
          🔍 Cek Status
        </a>
      </div>
      <p class="text-xs text-center text-red-500 font-semibold">
        ⚠️ Hapus file <code>database/setup.php</code> setelah selesai untuk keamanan!
      </p>
    <?php endif; ?>

  </div>
</div>
</body>
</html>
