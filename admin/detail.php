<?php
/**
 * Laundry-ku · Detail Pesanan + Timeline Riwayat Status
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
$pageTitle   = 'Detail Pesanan';
$isAdminPage = true;

$idTrx = (int) ($_GET['id'] ?? 0);
if ($idTrx <= 0) {
    flash_set('Pesanan tidak ditemukan.', 'error');
    redirect('admin/index.php');
}

// ── Ambil transaksi ──────────────────────────────────────────
$stmt = $pdo->prepare(
    "SELECT t.*, a.nama AS nama_kasir, a.username
       FROM transaksi t
       JOIN admin a ON a.id_admin = t.id_admin
      WHERE t.id_transaksi = ?
      LIMIT 1"
);
$stmt->execute([$idTrx]);
$trx = $stmt->fetch();

if (!$trx) {
    flash_set('Pesanan tidak ditemukan.', 'error');
    redirect('admin/index.php');
}

// ── Ambil riwayat status ─────────────────────────────────────
$rwt = $pdo->prepare(
    "SELECT status, waktu FROM riwayat_status
      WHERE id_transaksi = ?
      ORDER BY waktu ASC"
);
$rwt->execute([$idTrx]);
$riwayat = $rwt->fetchAll();

// ── Ambil komplain terkait ───────────────────────────────────
$kmpStmt = $pdo->prepare(
    "SELECT id_komplain, jenis, deskripsi, bukti_path, status_tiket, created_at
       FROM komplain
      WHERE id_transaksi = ?
      ORDER BY created_at DESC"
);
$kmpStmt->execute([$idTrx]);
$komplainList = $kmpStmt->fetchAll();

// ── Handler: Naikkan Status dari halaman ini ─────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'naik_status') {
    csrf_verify();

    $statusSek = trim($_POST['status_sekarang'] ?? '');
    $idxSek    = array_search($statusSek, STATUS_ORDER, true);
    $idxNext   = $idxSek + 1;

    if ($idxSek === false || $idxNext >= count(STATUS_ORDER)) {
        flash_set('Tidak dapat menaikkan status.', 'warning');
        redirect("admin/detail.php?id={$idTrx}");
    }

    $statusBaru = STATUS_ORDER[$idxNext];

    try {
        $pdo->beginTransaction();

        $cek = $pdo->prepare("SELECT status FROM transaksi WHERE id_transaksi = ?");
        $cek->execute([$idTrx]);
        $row = $cek->fetch();

        if ($row['status'] !== $statusSek) {
            $pdo->rollBack();
            flash_set('Status sudah berubah, silakan refresh.', 'warning');
            redirect("admin/detail.php?id={$idTrx}");
        }

        $upd = $pdo->prepare("UPDATE transaksi SET status = ? WHERE id_transaksi = ?");
        $upd->execute([$statusBaru, $idTrx]);

        $ins = $pdo->prepare("INSERT INTO riwayat_status (id_transaksi, status) VALUES (?, ?)");
        $ins->execute([$idTrx, $statusBaru]);

        $pdo->commit();
        flash_set("Status diubah ke <strong>" . e($statusBaru) . "</strong> " . status_icon($statusBaru), 'success');

    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash_set('Error database: gagal mengubah status.', 'error');
    }

    redirect("admin/detail.php?id={$idTrx}");
}

// Hitung progress
$idxCurrent = array_search($trx['status'], STATUS_ORDER, true);
$adaNext    = $idxCurrent !== false && $idxCurrent < count(STATUS_ORDER) - 1;
$nextStatus = $adaNext ? STATUS_ORDER[$idxCurrent + 1] : null;
$isLate     = $trx['status'] !== 'Selesai' && strtotime($trx['deadline']) < strtotime('today');
$trackingUrl = BASE_URL . '/public/cek-status.php?q=' . urlencode($trx['kode_resi']);

require_once __DIR__ . '/../includes/layout/header.php';
?>

<div class="max-w-3xl mx-auto animate-fade-in-up space-y-6">

  <!-- Back + Title -->
  <div class="flex items-center gap-3">
    <a href="<?= BASE_URL ?>/admin/index.php"
       class="text-gray-400 hover:text-brand-600 transition-colors" title="Kembali ke daftar">
      <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
      </svg>
    </a>
    <div class="flex-1">
      <h1 class="text-xl sm:text-2xl font-extrabold text-gray-800">
        📄 Detail Pesanan
        <span class="font-mono text-brand-600 ml-2"><?= e($trx['kode_resi']) ?></span>
      </h1>
    </div>
    <a href="<?= BASE_URL ?>/admin/resi.php?id=<?= $idTrx ?>"
       class="btn btn-secondary text-sm">🖨️ Lihat Resi</a>
  </div>

  <!-- Info Pesanan -->
  <div class="card">
    <div class="flex flex-wrap items-start justify-between gap-3 mb-5">
      <h2 class="text-base font-extrabold text-gray-700">📋 Informasi Pesanan</h2>
      <span class="badge-status <?= status_badge_class($trx['status']) ?>">
        <?= status_icon($trx['status']) ?> <?= e($trx['status']) ?>
      </span>
    </div>

    <dl class="grid grid-cols-2 sm:grid-cols-3 gap-x-6 gap-y-4 text-sm">
      <div>
        <dt class="text-gray-400 text-xs font-bold uppercase">Nama Pelanggan</dt>
        <dd class="font-bold text-gray-800 mt-0.5 text-base"><?= e($trx['nama_pelanggan']) ?></dd>
      </div>
      <div>
        <dt class="text-gray-400 text-xs font-bold uppercase">Nomor HP</dt>
        <dd class="font-semibold text-gray-700 mt-0.5"><?= e($trx['no_hp']) ?></dd>
      </div>
      <div>
        <dt class="text-gray-400 text-xs font-bold uppercase">Berat</dt>
        <dd class="font-bold text-gray-800 mt-0.5 text-base"><?= e($trx['berat_kg']) ?> kg</dd>
      </div>
      <div>
        <dt class="text-gray-400 text-xs font-bold uppercase">Tanggal Masuk</dt>
        <dd class="font-semibold text-gray-700 mt-0.5"><?= format_tanggal($trx['created_at']) ?></dd>
      </div>
      <div>
        <dt class="text-gray-400 text-xs font-bold uppercase <?= $isLate ? 'text-red-400' : '' ?>">Deadline</dt>
        <dd class="font-bold mt-0.5 <?= $isLate ? 'text-red-600' : 'text-gray-800' ?>">
          <?= format_tanggal($trx['deadline']) ?>
          <?= $isLate ? '<span class="ml-1 text-xs">⚠️ Terlambat</span>' : '' ?>
        </dd>
      </div>
      <div>
        <dt class="text-gray-400 text-xs font-bold uppercase">Dicatat oleh</dt>
        <dd class="font-semibold text-gray-700 mt-0.5"><?= e($trx['nama_kasir']) ?></dd>
      </div>
    </dl>

    <!-- Link Tracking -->
    <div class="mt-5 pt-4 border-t border-gray-100">
      <p class="text-xs text-gray-500 font-semibold mb-2">🔗 Link Pelacakan Pelanggan</p>
      <div class="flex gap-2">
        <input type="text" readonly value="<?= e($trackingUrl) ?>"
               id="tracking-url-detail"
               class="form-input text-xs font-mono flex-1 bg-gray-50 cursor-pointer"
               onclick="this.select()">
        <button type="button" onclick="copyLink('tracking-url-detail', this)"
                class="btn btn-secondary text-xs px-4 flex-shrink-0">📋 Salin</button>
      </div>
    </div>
  </div>

  <!-- Progress Tracker Visual -->
  <div class="card">
    <h2 class="text-base font-extrabold text-gray-700 mb-4">🔄 Progres Status</h2>
    <div class="flex items-start justify-between px-2 py-2" role="list">
      <?php foreach (STATUS_ORDER as $idx => $s):
        $isDone   = $idx < $idxCurrent;
        $isActive = $idx === $idxCurrent;
        $stateClass = $isDone ? 'done' : ($isActive ? 'active' : '');
      ?>
        <div class="progress-step <?= $stateClass ?>" role="listitem" aria-label="<?= e($s) ?>">
          <div class="progress-step-icon"><?= status_icon($s) ?></div>
          <span class="progress-step-label"><?= e($s) ?></span>
          <?php if ($isActive && !empty($riwayat)): ?>
            <?php
              // Cari waktu status aktif ini dari riwayat
              $waktuAktif = '';
              foreach (array_reverse($riwayat) as $r) {
                  if ($r['status'] === $s) { $waktuAktif = $r['waktu']; break; }
              }
            ?>
            <?php if ($waktuAktif): ?>
              <span class="text-[10px] text-brand-600 font-semibold mt-0.5 text-center leading-tight">
                <?= date('d/m H:i', strtotime($waktuAktif)) ?>
              </span>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Tombol Naikkan Status -->
    <?php if ($adaNext): ?>
      <div class="mt-4 pt-4 border-t border-gray-100">
        <form method="POST" action=""
              onsubmit="return confirm('Naikkan status ke <?= e($nextStatus) ?>?')">
          <?= csrf_field() ?>
          <input type="hidden" name="action"          value="naik_status">
          <input type="hidden" name="status_sekarang" value="<?= e($trx['status']) ?>">
          <button type="submit" class="btn btn-primary w-full sm:w-auto py-3">
            <?= status_icon($nextStatus) ?> Naikkan ke <strong class="ml-1"><?= e($nextStatus) ?></strong>
          </button>
        </form>
      </div>
    <?php else: ?>
      <div class="mt-4 pt-4 border-t border-gray-100 text-center text-sm text-gray-400">
        ✔ Pesanan telah selesai sepenuhnya.
      </div>
    <?php endif; ?>
  </div>

  <!-- Timeline Riwayat Status -->
  <div class="card">
    <h2 class="text-base font-extrabold text-gray-700 mb-5">🕐 Riwayat Status</h2>

    <?php if (empty($riwayat)): ?>
      <p class="text-gray-400 text-sm text-center py-6">Belum ada riwayat status.</p>
    <?php else: ?>
      <ol class="relative border-l-2 border-brand-100 ml-4 space-y-0">
        <?php foreach (array_reverse($riwayat) as $ri): ?>
          <li class="mb-6 ml-6">
            <span class="absolute -left-[1.1rem] flex items-center justify-center w-9 h-9
                         rounded-full border-2 border-brand-200 bg-white text-base shadow-sm">
              <?= status_icon($ri['status']) ?>
            </span>
            <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
              <span class="badge-status <?= status_badge_class($ri['status']) ?> mb-2">
                <?= status_icon($ri['status']) ?> <?= e($ri['status']) ?>
              </span>
              <time class="block text-xs text-gray-400 mt-2">
                🕐 <?= date('l, d F Y — H:i', strtotime($ri['waktu'])) ?> WIB
              </time>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>
  </div>

  <!-- Komplain Terkait -->
  <?php if (!empty($komplainList)): ?>
  <div class="card">
    <h2 class="text-base font-extrabold text-gray-700 mb-4">📋 Komplain Terkait</h2>
    <div class="space-y-4">
      <?php foreach ($komplainList as $km): ?>
        <div class="border border-gray-100 rounded-xl p-4 bg-gray-50">
          <div class="flex items-start justify-between gap-3 mb-2">
            <span class="font-bold text-gray-800"><?= e($km['jenis']) ?></span>
            <span class="badge-status <?= match($km['status_tiket']) {
              'Baru'     => 'bg-red-100 text-red-700 border-red-300',
              'Diproses' => 'bg-yellow-100 text-yellow-700 border-yellow-300',
              default    => 'bg-green-100 text-green-700 border-green-300',
            } ?>">
              <?= e($km['status_tiket']) ?>
            </span>
          </div>
          <p class="text-sm text-gray-600"><?= e($km['deskripsi']) ?></p>
          <?php if ($km['bukti_path']): ?>
            <div class="mt-3">
              <p class="text-xs text-gray-400 mb-1">📎 Bukti:</p>
              <?php
                $ext = strtolower(pathinfo($km['bukti_path'], PATHINFO_EXTENSION));
                $buktiUrl = BASE_URL . '/uploads/' . e(basename($km['bukti_path']));
              ?>
              <?php if (in_array($ext, ['jpg','jpeg','png','webp'])): ?>
                <img src="<?= $buktiUrl ?>" alt="Bukti komplain"
                     class="max-h-40 rounded-lg border border-gray-200 object-cover">
              <?php else: ?>
                <a href="<?= $buktiUrl ?>" target="_blank"
                   class="text-brand-600 text-sm font-semibold hover:underline">
                  📄 Lihat Lampiran
                </a>
              <?php endif; ?>
            </div>
          <?php endif; ?>
          <p class="text-xs text-gray-400 mt-2">
            Diajukan: <?= format_tanggal($km['created_at']) ?>
          </p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

</div>

<script>
function copyLink(inputId, btn) {
  const input = document.getElementById(inputId);
  navigator.clipboard.writeText(input.value).then(() => {
    const orig = btn.textContent;
    btn.textContent = '✅ Tersalin!';
    setTimeout(() => { btn.textContent = orig; }, 2000);
  });
}
</script>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>
