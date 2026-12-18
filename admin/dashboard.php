<?php
/**
 * Laundry-ku · Dashboard Admin
 * ============================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

auth_check(); // redirect ke login jika belum login

$pdo         = db();
$pageTitle   = 'Dashboard Admin';
$isAdminPage = true;

// ── Statistik Ringkas ─────────────────────────────────────────
$stats = [];

// Total transaksi aktif (belum Selesai)
$s = $pdo->query("SELECT COUNT(*) FROM transaksi WHERE status != 'Selesai'");
$stats['aktif'] = (int) $s->fetchColumn();

// Siap diambil hari ini
$s = $pdo->query("SELECT COUNT(*) FROM transaksi WHERE status = 'Siap Diambil'");
$stats['siap'] = (int) $s->fetchColumn();

// Komplain baru (Baru / Diproses)
$s = $pdo->query("SELECT COUNT(*) FROM komplain WHERE status_tiket IN ('Baru','Diproses')");
$stats['komplain'] = (int) $s->fetchColumn();

// Total transaksi hari ini
$s = $pdo->prepare("SELECT COUNT(*) FROM transaksi WHERE DATE(created_at) = ?");
$s->execute([date('Y-m-d')]);
$stats['hari_ini'] = (int) $s->fetchColumn();

// ── Transaksi Terbaru (10) ────────────────────────────────────
$recent = $pdo->query(
    "SELECT t.*, a.nama AS nama_kasir
       FROM transaksi t
       JOIN admin a ON a.id_admin = t.id_admin
      ORDER BY t.updated_at DESC
      LIMIT 10"
)->fetchAll();

require_once __DIR__ . '/../includes/layout/header.php';
?>

<div class="animate-fade-in-up space-y-8">

  <!-- Greeting -->
  <div>
    <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-800">
      👋 Halo, <?= e(auth_user()['nama'] ?? auth_user()['username']) ?>!
    </h1>
    <p class="text-gray-500 mt-1"><?= date('l, d F Y') ?> – Selamat bekerja!</p>
  </div>

  <!-- Stat Cards -->
  <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
    <div class="card text-center">
      <div class="text-3xl font-extrabold text-brand-600"><?= $stats['hari_ini'] ?></div>
      <div class="text-xs text-gray-500 mt-1 font-semibold">Transaksi Hari Ini</div>
    </div>
    <div class="card text-center">
      <div class="text-3xl font-extrabold text-blue-600"><?= $stats['aktif'] ?></div>
      <div class="text-xs text-gray-500 mt-1 font-semibold">Sedang Diproses</div>
    </div>
    <div class="card text-center">
      <div class="text-3xl font-extrabold text-green-600"><?= $stats['siap'] ?></div>
      <div class="text-xs text-gray-500 mt-1 font-semibold">Siap Diambil</div>
    </div>
    <div class="card text-center">
      <div class="text-3xl font-extrabold text-red-500"><?= $stats['komplain'] ?></div>
      <div class="text-xs text-gray-500 mt-1 font-semibold">Komplain Aktif</div>
    </div>
  </div>

  <!-- Quick Actions -->
  <div class="flex flex-wrap gap-3">
    <a href="<?= BASE_URL ?>/admin/transaksi.php?action=baru"
       class="btn btn-primary">+ Transaksi Baru</a>
    <a href="<?= BASE_URL ?>/admin/komplain.php"
       class="btn btn-secondary">📋 Lihat Komplain</a>
  </div>

  <!-- Tabel Terbaru -->
  <div class="card">
    <h2 class="text-lg font-extrabold text-gray-700 mb-4">🕐 Transaksi Terbaru</h2>
    <?php if (empty($recent)): ?>
      <p class="text-gray-400 text-sm text-center py-8">Belum ada transaksi.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="tbl">
          <thead>
            <tr>
              <th>Kode Resi</th>
              <th>Pelanggan</th>
              <th>Berat</th>
              <th>Deadline</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recent as $trx): ?>
              <tr>
                <td class="font-mono font-bold text-brand-700"><?= e($trx['kode_resi']) ?></td>
                <td>
                  <div class="font-semibold"><?= e($trx['nama_pelanggan']) ?></div>
                  <div class="text-xs text-gray-400"><?= e($trx['no_hp']) ?></div>
                </td>
                <td><?= e($trx['berat_kg']) ?> kg</td>
                <td><?= format_tanggal($trx['deadline']) ?></td>
                <td>
                  <span class="badge-status <?= status_badge_class($trx['status']) ?>">
                    <?= status_icon($trx['status']) ?> <?= e($trx['status']) ?>
                  </span>
                </td>
                <td>
                  <a href="<?= BASE_URL ?>/admin/transaksi.php?id=<?= $trx['id_transaksi'] ?>"
                     class="text-brand-600 text-sm font-semibold hover:underline">Detail</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

</div>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>
