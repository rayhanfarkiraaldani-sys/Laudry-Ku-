<?php
/**
 * Laundry-ku · Halaman Status Pesanan Pelanggan
 * ============================================================
 * Query: SELECT kode_resi, nama_pelanggan, berat_kg, deadline, status
 *          FROM transaksi WHERE no_hp = ? ORDER BY created_at DESC;
 * Hanya data yang diizinkan — tidak ada kolom sensitif lain.
 * Rate-limit diwariskan dari sesi index.php.
 * ============================================================
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';

session_name(SESSION_NAME);
session_start();

$pageTitle   = 'Status Pesanan';
$isAdminPage = false;

// ── Ambil & validasi nomor HP ────────────────────────────────
$hp = preg_replace('/\D/', '', trim($_GET['hp'] ?? ''));

if ($hp === '' || strlen($hp) < 7 || strlen($hp) > 15) {
    redirect('public/index.php');
}

// ── Rate-limit (sisi status.php, bagi yang langsung akses URL) ─
if (empty($_SESSION['rl_count']) || time() > ($_SESSION['rl_reset'] ?? 0)) {
    $_SESSION['rl_count'] = 0;
    $_SESSION['rl_reset'] = time() + 600;
}
if ($_SESSION['rl_count'] < 20) {
    $_SESSION['rl_count']++;
}

// ── Query (hanya kolom yang diizinkan) ───────────────────────
$pdo  = db();
$stmt = $pdo->prepare(
    "SELECT t.id_transaksi, t.kode_resi, t.nama_pelanggan,
            t.berat_kg, t.deadline, t.status
       FROM transaksi t
      WHERE t.no_hp = ?
      ORDER BY t.created_at DESC"
);
$stmt->execute([$hp]);
$pesanan = $stmt->fetchAll();

// Simpan HP di session untuk dipakai di form komplain
$_SESSION['pelanggan_hp'] = $hp;
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Status cucian laundry Anda.">
  <title><?= e($pageTitle) ?> | Laundry-ku</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            brand: {
              50:'#f0fdfa',100:'#ccfbf1',200:'#99f6e4',300:'#5eead4',
              400:'#2dd4bf',500:'#14b8a6',600:'#0d9488',700:'#0f766e',
              800:'#115e59',900:'#134e4a',
            }
          },
          fontFamily: { sans:['"Nunito"','ui-rounded','system-ui','sans-serif'] }
        }
      }
    }
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/app.css">
  <link rel="icon" href="<?= BASE_URL ?>/assets/favicon.svg" type="image/svg+xml">
</head>
<body class="font-sans antialiased bg-gray-50 min-h-screen">

<!-- NAV -->
<header class="sticky top-0 z-50 bg-white/90 backdrop-blur-md shadow-sm">
  <div class="max-w-5xl mx-auto px-4 py-3 flex items-center justify-between">
    <a href="<?= BASE_URL ?>/public/index.php"
       class="flex items-center gap-2.5 text-brand-700 hover:text-brand-600 transition-colors">
      <img src="<?= BASE_URL ?>/assets/images/logo.jpg" alt="Logo Laundryku"
           class="w-9 h-9 rounded-xl object-contain border border-brand-100 shadow-sm bg-white">
      <span class="text-xl font-extrabold text-gray-800">laundry<span class="text-brand-600">ku</span></span>
    </a>
    <a href="<?= BASE_URL ?>/public/index.php"
       class="flex items-center gap-2 text-sm font-semibold text-gray-600
              hover:text-brand-700 transition-colors px-3 py-2 rounded-lg hover:bg-brand-50">
      ← Cek Nomor Lain
    </a>
  </div>
</header>

<main class="max-w-3xl mx-auto px-4 py-8">

  <?php if (empty($pesanan)): ?>
    <!-- ══ 404: Tidak Ditemukan ══ -->
    <div class="text-center py-16 animate-fade-in-up">
      <div class="inline-flex items-center justify-center w-24 h-24 bg-red-50 rounded-3xl mb-6">
        <span class="text-5xl">🔍</span>
      </div>
      <h1 class="text-3xl font-black text-gray-800 mb-3">
        Error 404: Pesanan Tidak Ditemukan
      </h1>
      <p class="text-gray-500 text-base mb-3 max-w-sm mx-auto leading-relaxed">
        Nomor HP <strong class="text-gray-700"><?= e($hp) ?></strong> belum terdaftar
        di sistem kami.
      </p>
      <p class="text-gray-400 text-sm mb-8">
        Pastikan nomor yang Anda masukkan sama dengan yang didaftarkan saat menitipkan cucian.
      </p>
      <a href="<?= BASE_URL ?>/public/index.php"
         class="inline-flex items-center gap-2 bg-brand-600 hover:bg-brand-700
                text-white font-extrabold px-8 py-4 rounded-2xl transition-all active:scale-95
                shadow-lg shadow-brand-200">
        ← Coba Lagi
      </a>

      <!-- Hubungi admin -->
      <div class="mt-8">
        <a href="https://wa.me/<?= e(WA_ADMIN_NUMBER) ?>?text=<?= urlencode('Halo admin, saya tidak menemukan pesanan dengan HP ' . $hp) ?>"
           target="_blank" rel="noopener"
           class="inline-flex items-center gap-2 text-green-600 font-semibold text-sm
                  hover:underline">
          💬 Hubungi Admin via WhatsApp
        </a>
      </div>
    </div>

  <?php else: ?>
    <!-- ══ Hasil Ditemukan ══ -->
    <div class="animate-fade-in-up space-y-5">

      <!-- Header -->
      <div class="text-center mb-4">
        <h1 class="text-2xl sm:text-3xl font-black text-gray-800">📦 Status Cucian Anda</h1>
        <p class="text-gray-500 mt-1 text-sm">
          Nomor HP: <strong class="text-gray-700"><?= e($hp) ?></strong>
          · <?= count($pesanan) ?> pesanan ditemukan
        </p>
      </div>

      <?php foreach ($pesanan as $idx => $p):
        $idxCurrent = array_search($p['status'], STATUS_ORDER, true);
        $isLate     = ($p['status'] !== 'Selesai' && strtotime($p['deadline']) < strtotime('today'));
        $bolehKomplain = can_komplain($p['status']);
      ?>

        <!-- Kartu Pesanan -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100
                    hover:shadow-md transition-all overflow-hidden">

          <!-- Header Kartu -->
          <div class="bg-gradient-to-r
                      <?= $p['status'] === 'Selesai' ? 'from-teal-600 to-brand-500' : 'from-brand-600 to-blue-500' ?>
                      px-5 py-4 flex items-center justify-between gap-3">
            <div>
              <p class="text-white/75 text-xs font-semibold uppercase tracking-widest">Kode Resi</p>
              <p class="text-xl font-black font-mono text-white tracking-wider">
                <?= e($p['kode_resi']) ?>
              </p>
            </div>
            <span class="flex-shrink-0 bg-white/20 text-white px-3 py-1.5 rounded-xl
                         text-sm font-extrabold border border-white/30">
              <?= status_icon($p['status']) ?> <?= e($p['status']) ?>
            </span>
          </div>

          <!-- Body Kartu -->
          <div class="px-5 py-4">

            <!-- Info Singkat -->
            <dl class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-5 text-sm">
              <div>
                <dt class="text-gray-400 text-xs font-bold uppercase">Nama</dt>
                <dd class="font-extrabold text-gray-800 mt-0.5 text-base"><?= e($p['nama_pelanggan']) ?></dd>
              </div>
              <div>
                <dt class="text-gray-400 text-xs font-bold uppercase">Berat</dt>
                <dd class="font-bold text-gray-700 mt-0.5"><?= e($p['berat_kg']) ?> kg</dd>
              </div>
              <div class="col-span-2 sm:col-span-1">
                <dt class="text-gray-400 text-xs font-bold uppercase <?= $isLate ? 'text-red-400' : '' ?>">Deadline</dt>
                <dd class="font-bold mt-0.5 <?= $isLate ? 'text-red-600' : 'text-gray-700' ?>">
                  <?= format_tanggal($p['deadline']) ?>
                  <?= $isLate ? ' <span class="text-xs">⚠️ Terlambat</span>' : '' ?>
                </dd>
              </div>
            </dl>

            <!-- Progress Stepper -->
            <div class="bg-gray-50 rounded-xl p-4 mb-4">
              <p class="text-xs text-gray-400 font-bold uppercase mb-3">Progres Cucian</p>
              <div class="flex items-start justify-between" role="list" aria-label="Progres status">
                <?php foreach (STATUS_ORDER as $si => $s):
                  $isDone   = $si < $idxCurrent;
                  $isActive = $si === $idxCurrent;
                  $cls      = $isDone ? 'done' : ($isActive ? 'active' : '');
                ?>
                  <div class="progress-step <?= $cls ?>" role="listitem">
                    <div class="progress-step-icon"><?= status_icon($s) ?></div>
                    <span class="progress-step-label"><?= e($s) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>

            <!-- Status Banner -->
            <?php if ($p['status'] === 'Selesai'): ?>
              <div class="bg-teal-50 border border-teal-200 rounded-xl px-4 py-3 mb-4
                          flex items-center gap-3 text-teal-800 text-sm">
                <span class="text-xl">🎉</span>
                <span>Cucian Anda sudah selesai dan siap diambil!</span>
              </div>
            <?php elseif ($p['status'] === 'Siap Diambil'): ?>
              <div class="bg-green-50 border border-green-200 rounded-xl px-4 py-3 mb-4
                          flex items-center gap-3 text-green-800 text-sm">
                <span class="text-xl">✅</span>
                <span>Cucian Anda sudah siap! Silakan diambil di toko.</span>
              </div>
            <?php else: ?>
              <div class="bg-blue-50 border border-blue-100 rounded-xl px-4 py-3 mb-4
                          flex items-center gap-3 text-blue-800 text-sm">
                <span class="text-xl"><?= status_icon($p['status']) ?></span>
                <span>Cucian sedang dalam proses <strong><?= e($p['status']) ?></strong>. Sabar ya! 😊</span>
              </div>
            <?php endif; ?>

            <!-- Tombol Komplain (HANYA jika can_komplain) -->
            <?php if ($bolehKomplain): ?>
              <a href="<?= BASE_URL ?>/public/komplain.php?resi=<?= urlencode($p['kode_resi']) ?>&id=<?= $p['id_transaksi'] ?>"
                 class="flex items-center justify-center gap-2 w-full
                        bg-red-50 hover:bg-red-100 text-red-700 font-extrabold
                        border border-red-200 rounded-xl py-3.5 transition-all active:scale-95 text-sm">
                📋 Ada Masalah? Ajukan Komplain
              </a>
            <?php else: ?>
              <!-- Tersembunyi saat belum Selesai -->
              <p class="text-center text-xs text-gray-400 mt-1">
                Tombol komplain tersedia setelah status <strong>Selesai</strong>.
              </p>
            <?php endif; ?>

          </div><!-- /body -->
        </div><!-- /card -->

      <?php endforeach; ?>

      <!-- Hubungi Admin -->
      <div class="text-center pt-2">
        <a href="https://wa.me/<?= e(WA_ADMIN_NUMBER) ?>?text=<?= urlencode('Halo admin Laundry-ku, saya butuh bantuan (HP: '.$hp.')') ?>"
           target="_blank" rel="noopener"
           class="inline-flex items-center gap-2 text-green-600 font-semibold text-sm hover:underline">
          💬 Butuh bantuan? Hubungi Admin
        </a>
      </div>

    </div>
  <?php endif; ?>

</main>

<!-- Footer -->
<footer class="border-t border-gray-100 bg-white py-6 mt-10">
  <p class="text-center text-xs text-gray-400">
    &copy; <?= date('Y') ?> Laundry-ku · Cek status kapan saja 📱
  </p>
</footer>

</body>
</html>
