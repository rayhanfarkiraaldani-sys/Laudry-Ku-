<?php
/**
 * Laundry-ku · Dashboard / Daftar Pesanan Admin
 * ============================================================
 * Fitur:
 *   - Statistik ringkas (4 kartu)
 *   - Pencarian (resi / nama / HP)
 *   - Filter status
 *   - Tabel pesanan dengan tombol Naikkan Status
 *   - Naikkan Status via POST (transaksi DB + riwayat_status)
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
$pageTitle   = 'Dasbor Admin';
$isAdminPage = true;

// ── Handler: Naikkan Status ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'naik_status') {
    csrf_verify();

    $idTrx     = (int) ($_POST['id_transaksi'] ?? 0);
    $statusSek = trim($_POST['status_sekarang'] ?? '');

    // Validasi ID
    if ($idTrx <= 0 || !in_array($statusSek, STATUS_ORDER, true)) {
        flash_set('Error: data permintaan tidak valid.', 'error');
        redirect('admin/index.php');
    }

    // Cari indeks status saat ini dan tentukan status berikutnya
    $idxSek  = array_search($statusSek, STATUS_ORDER, true);
    $idxNext = $idxSek + 1;

    if ($idxNext >= count(STATUS_ORDER)) {
        flash_set('Pesanan sudah di status terakhir (Selesai).', 'warning');
        redirect('admin/index.php');
    }

    $statusBaru = STATUS_ORDER[$idxNext];

    // Verifikasi status saat ini di DB (hindari race condition)
    $cek = $pdo->prepare("SELECT status FROM transaksi WHERE id_transaksi = ? FOR UPDATE");
    // Jalankan dalam transaksi
    try {
        $pdo->beginTransaction();

        $cek = $pdo->prepare("SELECT status FROM transaksi WHERE id_transaksi = ?");
        $cek->execute([$idTrx]);
        $row = $cek->fetch();

        if (!$row) {
            $pdo->rollBack();
            flash_set('Error: pesanan tidak ditemukan.', 'error');
            redirect('admin/index.php');
        }

        if ($row['status'] !== $statusSek) {
            $pdo->rollBack();
            flash_set('Error: status pesanan sudah berubah, silakan refresh halaman.', 'warning');
            redirect('admin/index.php');
        }

        // UPDATE transaksi
        $upd = $pdo->prepare("UPDATE transaksi SET status = ? WHERE id_transaksi = ?");
        $upd->execute([$statusBaru, $idTrx]);

        // INSERT riwayat_status
        $ins = $pdo->prepare("INSERT INTO riwayat_status (id_transaksi, status) VALUES (?, ?)");
        $ins->execute([$idTrx, $statusBaru]);

        $pdo->commit();
        flash_set("Status berhasil diubah ke <strong>" . e($statusBaru) . "</strong> " . status_icon($statusBaru), 'success');

    } catch (PDOException $e) {
        $pdo->rollBack();
        flash_set('Error database: gagal mengubah status. Coba lagi.', 'error');
    }

    redirect('admin/index.php');
}

// ── Query: Daftar Pesanan ────────────────────────────────────
$q           = trim($_GET['q']      ?? '');
$filterStatus = trim($_GET['status'] ?? '');

$where  = [];
$params = [];

if ($q !== '') {
    $where[]  = "(t.kode_resi LIKE ? OR t.nama_pelanggan LIKE ? OR t.no_hp LIKE ?)";
    $like     = "%{$q}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($filterStatus !== '' && in_array($filterStatus, STATUS_ORDER, true)) {
    $where[]  = "t.status = ?";
    $params[] = $filterStatus;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare(
    "SELECT t.id_transaksi, t.kode_resi, t.nama_pelanggan, t.no_hp,
            t.berat_kg, t.deadline, t.status, t.created_at,
            a.nama AS nama_kasir
       FROM transaksi t
       JOIN admin a ON a.id_admin = t.id_admin
       {$whereSql}
      ORDER BY t.created_at DESC
      LIMIT 200"
);
$stmt->execute($params);
$pesanan = $stmt->fetchAll();

// ── Statistik ────────────────────────────────────────────────
$statQ = fn(string $sql, array $p = []) => (function() use ($pdo, $sql, $p) {
    $s = $pdo->prepare($sql); $s->execute($p); return (int) $s->fetchColumn();
});

$stats = [
    'hari_ini' => (function() use ($pdo) {
        $s = $pdo->prepare("SELECT COUNT(*) FROM transaksi WHERE DATE(created_at) = ?");
        $s->execute([date('Y-m-d')]); return (int) $s->fetchColumn();
    })(),
    'aktif' => (function() use ($pdo) {
        $s = $pdo->query("SELECT COUNT(*) FROM transaksi WHERE status NOT IN ('Selesai')");
        return (int) $s->fetchColumn();
    })(),
    'siap' => (function() use ($pdo) {
        $s = $pdo->query("SELECT COUNT(*) FROM transaksi WHERE status = 'Siap Diambil'");
        return (int) $s->fetchColumn();
    })(),
    'komplain' => (function() use ($pdo) {
        $s = $pdo->query("SELECT COUNT(*) FROM komplain WHERE status_tiket <> 'Selesai'");
        return (int) $s->fetchColumn();
    })(),
];

require_once __DIR__ . '/../includes/layout/header.php';
?>

<div class="space-y-6 animate-fade-in-up">

  <!-- Page Header -->
  <div class="flex flex-wrap items-center justify-between gap-4">
    <div>
      <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-800">📦 Daftar Pesanan</h1>
      <p class="text-gray-500 text-sm mt-0.5"><?= date('l, d F Y') ?></p>
    </div>
    <a href="<?= BASE_URL ?>/admin/pesanan_baru.php"
       class="btn btn-primary flex-shrink-0">
      ＋ Pesanan Baru
    </a>
  </div>

  <!-- Stat Cards -->
  <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
    <?php
    $cards = [
      ['label'=>'Transaksi Hari Ini', 'value'=>$stats['hari_ini'], 'color'=>'text-brand-600', 'icon'=>'📋'],
      ['label'=>'Sedang Diproses',    'value'=>$stats['aktif'],    'color'=>'text-blue-600',  'icon'=>'🫧'],
      ['label'=>'Siap Diambil',       'value'=>$stats['siap'],     'color'=>'text-green-600', 'icon'=>'✅'],
      ['label'=>'Komplain Aktif',     'value'=>$stats['komplain'], 'color'=>'text-red-500',   'icon'=>'📋'],
    ];
    foreach ($cards as $c): ?>
      <div class="card text-center py-5">
        <div class="text-2xl mb-1"><?= $c['icon'] ?></div>
        <div class="text-3xl font-extrabold <?= $c['color'] ?>"><?= $c['value'] ?></div>
        <div class="text-xs text-gray-500 mt-1 font-semibold leading-tight"><?= $c['label'] ?></div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Filter + Cari -->
  <form method="GET" action=""
        class="flex flex-wrap gap-3 items-end bg-white rounded-2xl p-4 shadow-sm border border-gray-100">
    <div class="flex-1 min-w-[200px]">
      <label class="form-label" for="q">🔍 Cari (Resi / Nama / HP)</label>
      <input type="search" id="q" name="q" value="<?= e($q) ?>"
             class="form-input" placeholder="Ketik lalu Enter…">
    </div>
    <div class="w-44">
      <label class="form-label" for="status">Status</label>
      <select id="status" name="status" class="form-input">
        <option value="">Semua Status</option>
        <?php foreach (STATUS_ORDER as $s): ?>
          <option value="<?= e($s) ?>" <?= $filterStatus === $s ? 'selected' : '' ?>>
            <?= status_icon($s) ?> <?= e($s) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="flex gap-2">
      <button type="submit" class="btn btn-primary">Terapkan</button>
      <?php if ($q || $filterStatus): ?>
        <a href="<?= BASE_URL ?>/admin/index.php" class="btn btn-secondary">Reset</a>
      <?php endif; ?>
    </div>
  </form>

  <!-- Tabel Pesanan -->
  <div class="card p-0 overflow-hidden">
    <?php if (empty($pesanan)): ?>
      <!-- Empty State -->
      <div class="text-center py-16 px-4">
        <div class="text-5xl mb-4">🧺</div>
        <h3 class="text-lg font-bold text-gray-600 mb-2">Belum Ada Pesanan</h3>
        <p class="text-gray-400 text-sm mb-6">
          <?= ($q || $filterStatus) ? 'Tidak ada pesanan yang cocok dengan filter.' : 'Mulai dengan membuat pesanan baru.' ?>
        </p>
        <a href="<?= BASE_URL ?>/admin/pesanan_baru.php" class="btn btn-primary">＋ Pesanan Baru</a>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="tbl" id="tbl-pesanan">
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
            <?php foreach ($pesanan as $p):
              $idxSek  = array_search($p['status'], STATUS_ORDER, true);
              $adaNext = $idxSek !== false && $idxSek < count(STATUS_ORDER) - 1;
              $nextSt  = $adaNext ? STATUS_ORDER[$idxSek + 1] : null;
              $isLate  = ($p['status'] !== 'Selesai' && strtotime($p['deadline']) < strtotime('today'));
            ?>
              <tr class="<?= $isLate ? 'bg-red-50' : '' ?>">
                <td>
                  <a href="<?= BASE_URL ?>/admin/detail.php?id=<?= $p['id_transaksi'] ?>"
                     class="font-mono font-bold text-brand-700 hover:underline text-sm">
                    <?= e($p['kode_resi']) ?>
                  </a>
                  <?php if ($isLate): ?>
                    <span class="ml-1 text-xs text-red-500 font-bold">⚠️ Terlambat</span>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="font-semibold text-gray-800"><?= e($p['nama_pelanggan']) ?></div>
                  <div class="text-xs text-gray-400"><?= e($p['no_hp']) ?></div>
                </td>
                <td class="font-semibold"><?= e($p['berat_kg']) ?> kg</td>
                <td class="text-sm">
                  <span class="<?= $isLate ? 'text-red-600 font-bold' : 'text-gray-700' ?>">
                    <?= format_tanggal($p['deadline']) ?>
                  </span>
                </td>
                <td>
                  <span class="badge-status <?= status_badge_class($p['status']) ?>">
                    <?= status_icon($p['status']) ?> <?= e($p['status']) ?>
                  </span>
                </td>
                <td>
                  <div class="flex items-center gap-2 flex-wrap">
                    <a href="<?= BASE_URL ?>/admin/detail.php?id=<?= $p['id_transaksi'] ?>"
                       class="text-brand-600 text-sm font-semibold hover:underline">Detail</a>

                    <?php if ($adaNext): ?>
                      <form method="POST" action="<?= BASE_URL ?>/admin/index.php"
                            class="inline" onsubmit="return confirm('Naikkan ke <?= e($nextSt) ?>?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action"          value="naik_status">
                        <input type="hidden" name="id_transaksi"    value="<?= $p['id_transaksi'] ?>">
                        <input type="hidden" name="status_sekarang" value="<?= e($p['status']) ?>">
                        <button type="submit"
                                class="text-xs font-bold px-3 py-1.5 rounded-lg bg-brand-50 text-brand-700
                                       border border-brand-200 hover:bg-brand-100 transition-all active:scale-95"
                                title="Naikkan ke <?= e($nextSt) ?>">
                          <?= status_icon($nextSt) ?> → <?= e($nextSt) ?>
                        </button>
                      </form>
                    <?php else: ?>
                      <span class="text-xs text-gray-400 font-semibold">✔ Selesai</span>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="px-5 py-3 text-xs text-gray-400 border-t border-gray-50">
        Menampilkan <?= count($pesanan) ?> pesanan.
        <?php if ($q || $filterStatus): ?>
          Filter aktif: <?= $q ? '"'.e($q).'"' : '' ?> <?= $filterStatus ? e($filterStatus) : '' ?>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div><!-- /card -->

</div>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>
