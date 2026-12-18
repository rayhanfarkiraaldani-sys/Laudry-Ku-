<?php
/**
 * Laundry-ku · Cek Status Cucian (Halaman Publik)
 * ============================================================
 * Halaman ini adalah entry-point utama pelanggan.
 * Pelanggan memasukkan nomor HP atau kode resi untuk melihat
 * status cucian mereka.
 * ============================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';

session_name(SESSION_NAME);
session_start();

$pageTitle   = 'Cek Status Cucian';
$isAdminPage = false;
$transaksi   = [];
$searched    = false;
$query       = trim($_GET['q'] ?? '');

if ($query !== '') {
    $searched = true;
    $pdo      = db();

    // Cari berdasarkan kode resi ATAU nomor HP
    $stmt = $pdo->prepare(
        "SELECT t.*, a.nama AS nama_kasir
           FROM transaksi t
           JOIN admin a ON a.id_admin = t.id_admin
          WHERE t.kode_resi = ? OR t.no_hp = ?
          ORDER BY t.created_at DESC
          LIMIT 20"
    );
    $stmt->execute([$query, $query]);
    $transaksi = $stmt->fetchAll();
}

require_once __DIR__ . '/../includes/layout/header.php';
?>

<!-- Hero / Search -->
<section class="text-center py-8 sm:py-12 animate-fade-in-up">
  <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-800 mb-2">
    🔍 Cek Status Cucian
  </h1>
  <p class="text-gray-500 mb-8 text-base sm:text-lg max-w-md mx-auto">
    Masukkan <strong>nomor HP</strong> atau <strong>kode resi</strong> untuk melihat progres cucian Anda.
  </p>

  <!-- Form Pencarian -->
  <form method="GET" action="" class="max-w-lg mx-auto flex gap-3">
    <input
      type="search"
      name="q"
      value="<?= e($query) ?>"
      placeholder="Contoh: 081234567890 atau LDY-20261001-001"
      class="form-input flex-1 text-center sm:text-left"
      autocomplete="off"
      required
      aria-label="Nomor HP atau kode resi"
      id="input-cari"
    >
    <button type="submit" class="btn btn-primary flex-shrink-0">
      Cari
    </button>
  </form>
</section>

<!-- Hasil Pencarian -->
<?php if ($searched): ?>
  <?php if (empty($transaksi)): ?>
    <!-- Tidak ditemukan -->
    <div class="card max-w-lg mx-auto text-center py-12 animate-fade-in-up">
      <div class="text-5xl mb-4">🤷</div>
      <h2 class="text-xl font-bold text-gray-700 mb-2">Data Tidak Ditemukan</h2>
      <p class="text-gray-500 text-sm">
        Pastikan nomor HP atau kode resi yang Anda masukkan sudah benar.
      </p>
    </div>

  <?php else: ?>
    <div class="space-y-6 animate-fade-in-up">
      <?php foreach ($transaksi as $trx): ?>
        <?php
          $badgeClass = status_badge_class($trx['status']);
          $icon       = status_icon($trx['status']);
        ?>
        <div class="card">
          <!-- Header Kartu -->
          <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
            <div>
              <p class="text-xs text-gray-400 font-semibold uppercase tracking-widest mb-1">Kode Resi</p>
              <h2 class="text-xl font-extrabold text-brand-700"><?= e($trx['kode_resi']) ?></h2>
            </div>
            <span class="badge-status <?= $badgeClass ?>">
              <?= $icon ?> <?= e($trx['status']) ?>
            </span>
          </div>

          <!-- Info Pelanggan -->
          <dl class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm mb-6">
            <div>
              <dt class="text-gray-400 font-semibold text-xs uppercase">Nama</dt>
              <dd class="font-bold text-gray-800 mt-0.5"><?= e($trx['nama_pelanggan']) ?></dd>
            </div>
            <div>
              <dt class="text-gray-400 font-semibold text-xs uppercase">Berat</dt>
              <dd class="font-bold text-gray-800 mt-0.5"><?= e($trx['berat_kg']) ?> kg</dd>
            </div>
            <div>
              <dt class="text-gray-400 font-semibold text-xs uppercase">Deadline</dt>
              <dd class="font-bold text-gray-800 mt-0.5"><?= format_tanggal($trx['deadline']) ?></dd>
            </div>
            <div>
              <dt class="text-gray-400 font-semibold text-xs uppercase">Masuk</dt>
              <dd class="font-bold text-gray-800 mt-0.5"><?= format_tanggal($trx['created_at']) ?></dd>
            </div>
          </dl>

          <!-- Progress Tracker -->
          <div class="bg-gray-50 rounded-xl p-4 mb-4"
               id="progress-tracker-<?= e($trx['id_transaksi']) ?>"
               data-status="<?= e($trx['status']) ?>">
          </div>

          <!-- Tombol Komplain -->
          <?php if (can_komplain($trx['status'])): ?>
            <a href="<?= BASE_URL ?>/public/komplain.php?resi=<?= urlencode($trx['kode_resi']) ?>&id=<?= (int) $trx['id_transaksi'] ?>"
               class="btn btn-secondary w-full sm:w-auto">
              📋 Ajukan Komplain
            </a>
          <?php else: ?>
            <p class="text-xs text-gray-400">
              Tombol komplain tersedia setelah status <strong>Selesai</strong>.
            </p>
          <?php endif; ?>

        </div>
      <?php endforeach; ?>
    </div>

    <script>
      // Render semua progress tracker di halaman ini
      document.querySelectorAll('[id^="progress-tracker-"]').forEach(el => {
        const ORDER = ['Antre', 'Dicuci', 'Disetrika', 'Siap Diambil', 'Selesai'];
        const ICONS = {
          'Antre': '🕐', 'Dicuci': '🫧', 'Disetrika': '♨️',
          'Siap Diambil': '✅', 'Selesai': '🎉',
        };
        const currentStatus = el.dataset.status;
        const currentIdx    = ORDER.indexOf(currentStatus);
        const steps = ORDER.map((s, i) => {
          let state = i < currentIdx ? 'done' : (i === currentIdx ? 'active' : '');
          return `<div class="progress-step ${state}">
            <div class="progress-step-icon">${ICONS[s]}</div>
            <span class="progress-step-label">${s}</span>
          </div>`;
        }).join('');
        el.innerHTML = `<div class="flex items-start justify-between px-2 py-2">${steps}</div>`;
      });
    </script>
  <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>
