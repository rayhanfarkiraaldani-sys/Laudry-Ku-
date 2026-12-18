<?php
/**
 * Laundry-ku · Pusat Resolusi Komplain
 * ============================================================
 * Query persis sesuai spesifikasi:
 *   SELECT k.id_komplain, t.kode_resi, t.nama_pelanggan, t.no_hp,
 *          k.jenis, k.deskripsi, k.status_tiket, k.created_at
 *     FROM komplain k JOIN transaksi t ON t.id_transaksi = k.id_transaksi
 *    WHERE k.status_tiket <> 'Selesai'
 *    ORDER BY k.created_at ASC;
 *
 * Fitur:
 *   - Tampilkan bukti_path (gambar/PDF)
 *   - Tombol ubah status: Baru → Diproses → Selesai
 *   - Setelah Selesai, tiket hilang dari daftar
 * ============================================================
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/helpers.php';

auth_check();
auth_start();

$pdo         = db();
$pageTitle   = 'Pusat Resolusi Komplain';
$isAdminPage = true;

// ── Konstanta urutan status tiket ────────────────────────────
const TIKET_ORDER = ['Baru', 'Diproses', 'Selesai'];

// ── Handler: Ubah Status Tiket ───────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'ubah_tiket') {
    csrf_verify();

    $idKomplain = (int) ($_POST['id_komplain']   ?? 0);
    $statusSek  = trim($_POST['status_sekarang'] ?? '');

    if ($idKomplain <= 0 || !in_array($statusSek, TIKET_ORDER, true)) {
        flash_set('Error: data permintaan tidak valid.', 'error');
        redirect('admin/resolusi.php');
    }

    $idxSek  = array_search($statusSek, TIKET_ORDER, true);
    $idxNext = $idxSek + 1;

    if ($idxNext >= count(TIKET_ORDER)) {
        flash_set('Tiket sudah berstatus Selesai.', 'warning');
        redirect('admin/resolusi.php');
    }

    $statusBaru = TIKET_ORDER[$idxNext];

    try {
        $pdo->beginTransaction();

        // Verifikasi status terkini
        $cek = $pdo->prepare("SELECT status_tiket FROM komplain WHERE id_komplain = ?");
        $cek->execute([$idKomplain]);
        $row = $cek->fetch();

        if (!$row) {
            $pdo->rollBack();
            flash_set('Tiket komplain tidak ditemukan.', 'error');
            redirect('admin/resolusi.php');
        }

        if ($row['status_tiket'] !== $statusSek) {
            $pdo->rollBack();
            flash_set('Status tiket sudah berubah, silakan refresh halaman.', 'warning');
            redirect('admin/resolusi.php');
        }

        $upd = $pdo->prepare("UPDATE komplain SET status_tiket = ? WHERE id_komplain = ?");
        $upd->execute([$statusBaru, $idKomplain]);

        $pdo->commit();

        if ($statusBaru === 'Selesai') {
            flash_set("✅ Tiket #$idKomplain ditandai <strong>Selesai</strong> dan dihapus dari daftar.", 'success');
        } else {
            flash_set("Tiket #$idKomplain diubah ke <strong>" . e($statusBaru) . "</strong>.", 'success');
        }

    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash_set('Error database: gagal mengubah status tiket.', 'error');
    }

    redirect('admin/resolusi.php');
}

// ── Query: Komplain Belum Selesai ────────────────────────────
$komplainList = $pdo->query(
    "SELECT k.id_komplain, t.id_transaksi, t.kode_resi, t.nama_pelanggan, t.no_hp,
            k.jenis, k.deskripsi, k.bukti_path, k.status_tiket, k.created_at
       FROM komplain k
       JOIN transaksi t ON t.id_transaksi = k.id_transaksi
      WHERE k.status_tiket <> 'Selesai'
      ORDER BY k.created_at ASC"
)->fetchAll();

// ── Statistik Tiket ──────────────────────────────────────────
$statBaru     = 0;
$statDiproses = 0;
foreach ($komplainList as $km) {
    if ($km['status_tiket'] === 'Baru')     $statBaru++;
    if ($km['status_tiket'] === 'Diproses') $statDiproses++;
}

require_once __DIR__ . '/../includes/layout/header.php';
?>

<div class="space-y-6 animate-fade-in-up">

  <!-- Page Header -->
  <div class="flex flex-wrap items-center justify-between gap-4">
    <div>
      <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-800">📋 Pusat Resolusi Komplain</h1>
      <p class="text-gray-500 text-sm mt-0.5">Daftar komplain yang belum diselesaikan</p>
    </div>
    <a href="<?= BASE_URL ?>/admin/index.php" class="btn btn-secondary text-sm">← Kembali</a>
  </div>

  <!-- Stat Tiket -->
  <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
    <div class="card text-center py-5">
      <div class="text-3xl font-extrabold text-red-500"><?= $statBaru ?></div>
      <div class="text-xs text-gray-500 mt-1 font-semibold">🔴 Tiket Baru</div>
    </div>
    <div class="card text-center py-5">
      <div class="text-3xl font-extrabold text-yellow-500"><?= $statDiproses ?></div>
      <div class="text-xs text-gray-500 mt-1 font-semibold">🟡 Sedang Diproses</div>
    </div>
    <div class="card text-center py-5 col-span-2 sm:col-span-1">
      <div class="text-3xl font-extrabold text-brand-600"><?= count($komplainList) ?></div>
      <div class="text-xs text-gray-500 mt-1 font-semibold">📋 Total Aktif</div>
    </div>
  </div>

  <!-- Daftar Komplain -->
  <?php if (empty($komplainList)): ?>
    <!-- Empty State -->
    <div class="card text-center py-16">
      <div class="text-6xl mb-4">🎉</div>
      <h2 class="text-xl font-extrabold text-gray-700 mb-2">Tidak Ada Komplain Aktif</h2>
      <p class="text-gray-400 text-sm">Semua komplain telah diselesaikan. Kerja bagus!</p>
    </div>

  <?php else: ?>
    <div class="space-y-4">
      <?php foreach ($komplainList as $km):
        $tiketBadge = match($km['status_tiket']) {
          'Baru'     => 'bg-red-100 text-red-700 border-red-300',
          'Diproses' => 'bg-yellow-100 text-yellow-700 border-yellow-300',
          default    => 'bg-green-100 text-green-700 border-green-300',
        };
        $tiketIcon = match($km['status_tiket']) {
          'Baru'     => '🔴',
          'Diproses' => '🟡',
          default    => '🟢',
        };

        $idxSek  = array_search($km['status_tiket'], TIKET_ORDER, true);
        $adaNext = $idxSek !== false && $idxSek < count(TIKET_ORDER) - 1;
        $nextTiket = $adaNext ? TIKET_ORDER[$idxSek + 1] : null;

        $ext      = $km['bukti_path'] ? strtolower(pathinfo($km['bukti_path'], PATHINFO_EXTENSION)) : '';
        $buktiUrl = $km['bukti_path'] ? BASE_URL . '/uploads/' . basename($km['bukti_path']) : '';
      ?>
        <div class="card hover:shadow-lg transition-shadow">
          <!-- Header Tiket -->
          <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-xl bg-brand-50 flex items-center justify-center text-xl
                          flex-shrink-0">📋</div>
              <div>
                <p class="text-xs text-gray-400 font-semibold uppercase tracking-widest">
                  Tiket #<?= $km['id_komplain'] ?>
                </p>
                <a href="<?= BASE_URL ?>/admin/detail.php?id=<?= $km['id_transaksi'] ?>"
                   class="font-extrabold text-brand-700 hover:underline font-mono text-base">
                  <?= e($km['kode_resi']) ?>
                </a>
              </div>
            </div>
            <span class="badge-status <?= $tiketBadge ?>">
              <?= $tiketIcon ?> <?= e($km['status_tiket']) ?>
            </span>
          </div>

          <!-- Info Pelanggan -->
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4 text-sm">
            <div>
              <p class="text-xs text-gray-400 font-bold uppercase">Pelanggan</p>
              <p class="font-semibold text-gray-800"><?= e($km['nama_pelanggan']) ?></p>
            </div>
            <div>
              <p class="text-xs text-gray-400 font-bold uppercase">No. HP</p>
              <p class="font-semibold text-gray-700"><?= e($km['no_hp']) ?></p>
            </div>
            <div>
              <p class="text-xs text-gray-400 font-bold uppercase">Jenis Komplain</p>
              <p class="font-bold text-red-700"><?= e($km['jenis']) ?></p>
            </div>
            <div>
              <p class="text-xs text-gray-400 font-bold uppercase">Dilaporkan</p>
              <p class="font-semibold text-gray-700"><?= format_tanggal($km['created_at']) ?></p>
            </div>
          </div>

          <!-- Deskripsi -->
          <div class="bg-gray-50 rounded-xl p-4 mb-4 border border-gray-100">
            <p class="text-xs text-gray-400 font-bold uppercase mb-1">📝 Deskripsi Keluhan</p>
            <p class="text-sm text-gray-700 leading-relaxed"><?= e($km['deskripsi']) ?></p>
          </div>

          <!-- Bukti -->
          <?php if ($km['bukti_path']): ?>
            <div class="mb-4">
              <p class="text-xs text-gray-400 font-bold uppercase mb-2">📎 Bukti Lampiran</p>
              <?php if (in_array($ext, ['jpg','jpeg','png','webp'])): ?>
                <a href="<?= e($buktiUrl) ?>" target="_blank" rel="noopener">
                  <img src="<?= e($buktiUrl) ?>" alt="Bukti komplain <?= $km['id_komplain'] ?>"
                       class="max-h-56 rounded-xl border border-gray-200 object-cover
                              hover:opacity-90 transition-opacity cursor-zoom-in">
                </a>
                <p class="text-xs text-gray-400 mt-1">Klik gambar untuk membuka ukuran penuh.</p>
              <?php elseif ($ext === 'pdf'): ?>
                <a href="<?= e($buktiUrl) ?>" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-2 text-brand-600 font-semibold text-sm
                          hover:underline bg-brand-50 px-4 py-2 rounded-lg border border-brand-100">
                  📄 Buka PDF Bukti
                </a>
              <?php else: ?>
                <a href="<?= e($buktiUrl) ?>" target="_blank"
                   class="text-brand-600 text-sm font-semibold hover:underline">
                  📎 Buka Lampiran
                </a>
              <?php endif; ?>
            </div>
          <?php else: ?>
            <div class="mb-4">
              <p class="text-xs text-gray-300 italic">Tidak ada bukti yang dilampirkan.</p>
            </div>
          <?php endif; ?>

          <!-- Footer Aksi -->
          <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-gray-100">
            <a href="<?= BASE_URL ?>/admin/detail.php?id=<?= $km['id_transaksi'] ?>"
               class="text-brand-600 text-sm font-semibold hover:underline">
              🔍 Lihat Detail Pesanan
            </a>

            <?php if ($adaNext): ?>
              <form method="POST" action=""
                    onsubmit="return confirm('Ubah status tiket ke <?= e($nextTiket) ?>?')">
                <?= csrf_field() ?>
                <input type="hidden" name="action"          value="ubah_tiket">
                <input type="hidden" name="id_komplain"     value="<?= $km['id_komplain'] ?>">
                <input type="hidden" name="status_sekarang" value="<?= e($km['status_tiket']) ?>">
                <button type="submit"
                        class="btn <?= $nextTiket === 'Selesai' ? 'btn-primary' : 'btn-secondary' ?> text-sm">
                  <?php if ($nextTiket === 'Diproses'): ?>
                    🟡 Tandai Diproses
                  <?php else: ?>
                    ✅ Tandai Selesai
                  <?php endif; ?>
                </button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

  <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>
