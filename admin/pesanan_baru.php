<?php
/**
 * Laundry-ku · Pesanan Baru
 * ============================================================
 * Validasi server-side:
 *   - nama_pelanggan : wajib, 2–100 karakter
 *   - no_hp          : wajib, hanya angka, 7–15 karakter
 *   - berat_kg       : wajib, angka desimal > 0
 *   - deadline       : wajib, tidak boleh sebelum hari ini
 *
 * Kode resi format : LDY-YYYYMMDD-NNN (atomic, aman race-condition)
 * id_admin         : dari sesi admin yang login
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
$pageTitle   = 'Pesanan Baru';
$isAdminPage = true;
$errors      = [];
$old         = [];   // repopulate form

// ── Handler POST ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    // Ambil & sanitasi input
    $old['nama_pelanggan'] = trim($_POST['nama_pelanggan'] ?? '');
    $old['no_hp']          = trim($_POST['no_hp']          ?? '');
    $old['berat_kg']       = trim($_POST['berat_kg']       ?? '');
    $old['deadline']       = trim($_POST['deadline']       ?? '');

    // ── Validasi ─────────────────────────────────────────────
    if ($old['nama_pelanggan'] === '') {
        $errors['nama_pelanggan'] = 'Nama pelanggan wajib diisi.';
    } elseif (mb_strlen($old['nama_pelanggan']) < 2 || mb_strlen($old['nama_pelanggan']) > 100) {
        $errors['nama_pelanggan'] = 'Nama pelanggan harus 2–100 karakter.';
    }

    if ($old['no_hp'] === '') {
        $errors['no_hp'] = 'Nomor HP wajib diisi.';
    } elseif (!ctype_digit($old['no_hp'])) {
        $errors['no_hp'] = 'Nomor HP hanya boleh berisi angka.';
    } elseif (strlen($old['no_hp']) < 7 || strlen($old['no_hp']) > 15) {
        $errors['no_hp'] = 'Nomor HP harus 7–15 digit.';
    }

    $beratFloat = filter_var($old['berat_kg'], FILTER_VALIDATE_FLOAT);
    if ($old['berat_kg'] === '') {
        $errors['berat_kg'] = 'Berat wajib diisi.';
    } elseif ($beratFloat === false || $beratFloat <= 0) {
        $errors['berat_kg'] = 'Berat harus lebih dari 0 kg.';
    }

    if ($old['deadline'] === '') {
        $errors['deadline'] = 'Deadline wajib diisi.';
    } elseif ($old['deadline'] < date('Y-m-d')) {
        $errors['deadline'] = 'Deadline tidak boleh sebelum hari ini.';
    }

    // ── Simpan ke DB jika tidak ada error ────────────────────
    if (empty($errors)) {
        $idAdmin = (int) auth_user()['id_admin'];

        try {
            $pdo->beginTransaction();

            // Generate kode resi aman dari race-condition dengan LOCK
            // Hitung jumlah resi hari ini dalam transaksi terkunci
            $today  = date('Ymd');
            $like   = "LDY-{$today}-%";
            $cntStmt = $pdo->prepare(
                "SELECT COUNT(*) FROM transaksi WHERE kode_resi LIKE ? FOR UPDATE"
            );
            // Jika FOR UPDATE tidak didukung tanpa transaksi aktif, ini tetap aman
            // karena kita sudah beginTransaction()
            $cntStmt->execute([$like]);
            $urutan   = (int) $cntStmt->fetchColumn() + 1;
            $kodeResi = 'LDY-' . $today . '-' . str_pad((string) $urutan, 3, '0', STR_PAD_LEFT);

            // Pastikan kode resi unik (antisipasi edge case)
            $cekResi = $pdo->prepare("SELECT id_transaksi FROM transaksi WHERE kode_resi = ?");
            $cekResi->execute([$kodeResi]);
            if ($cekResi->fetch()) {
                // Coba urutan berikutnya
                $urutan++;
                $kodeResi = 'LDY-' . $today . '-' . str_pad((string) $urutan, 3, '0', STR_PAD_LEFT);
            }

            // INSERT transaksi
            $ins = $pdo->prepare(
                "INSERT INTO transaksi
                   (kode_resi, nama_pelanggan, no_hp, berat_kg, deadline, status, id_admin)
                 VALUES (?, ?, ?, ?, ?, 'Antre', ?)"
            );
            $ins->execute([
                $kodeResi,
                $old['nama_pelanggan'],
                $old['no_hp'],
                $beratFloat,
                $old['deadline'],
                $idAdmin,
            ]);
            $idTrx = (int) $pdo->lastInsertId();

            // INSERT riwayat_status awal
            $rwt = $pdo->prepare(
                "INSERT INTO riwayat_status (id_transaksi, status) VALUES (?, 'Antre')"
            );
            $rwt->execute([$idTrx]);

            $pdo->commit();

            // Redirect ke halaman resi
            redirect("admin/resi.php?id={$idTrx}");

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors['_db'] = 'Error database: data tidak tersimpan. Silakan coba lagi.';
        }
    }
}

require_once __DIR__ . '/../includes/layout/header.php';
?>

<div class="max-w-2xl mx-auto animate-fade-in-up">

  <!-- Page Header -->
  <div class="flex items-center gap-3 mb-6">
    <a href="<?= BASE_URL ?>/admin/index.php"
       class="text-gray-400 hover:text-brand-600 transition-colors" title="Kembali">
      <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M15 19l-7-7 7-7"/>
      </svg>
    </a>
    <div>
      <h1 class="text-2xl font-extrabold text-gray-800">➕ Pesanan Baru</h1>
      <p class="text-sm text-gray-500">Isi data pelanggan dan cucian</p>
    </div>
  </div>

  <!-- DB Error Banner -->
  <?php if (!empty($errors['_db'])): ?>
    <div class="alert alert-error mb-5">
      <span>❌</span>
      <span><?= e($errors['_db']) ?></span>
    </div>
  <?php endif; ?>

  <!-- Validasi Summary -->
  <?php if (!empty($errors) && !isset($errors['_db'])): ?>
    <div class="alert alert-error mb-5">
      <span>⚠️</span>
      <div>
        <strong>Error validasi: isian kosong atau salah.</strong>
        <ul class="list-disc list-inside mt-1 space-y-0.5 text-sm">
          <?php foreach ($errors as $k => $msg): if ($k === '_db') continue; ?>
            <li><?= e($msg) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  <?php endif; ?>

  <!-- Form -->
  <div class="card">
    <form method="POST" action="" novalidate class="space-y-6">
      <?= csrf_field() ?>

      <!-- Nama Pelanggan -->
      <div>
        <label for="nama_pelanggan" class="form-label">
          Nama Pelanggan <span class="text-red-500">*</span>
        </label>
        <input type="text" id="nama_pelanggan" name="nama_pelanggan"
               value="<?= e($old['nama_pelanggan'] ?? '') ?>"
               class="form-input <?= isset($errors['nama_pelanggan']) ? 'border-red-400 bg-red-50' : '' ?>"
               placeholder="Contoh: Budi Santoso"
               maxlength="100" required autofocus>
        <?php if (isset($errors['nama_pelanggan'])): ?>
          <p class="text-red-500 text-xs mt-1">⚠️ <?= e($errors['nama_pelanggan']) ?></p>
        <?php endif; ?>
      </div>

      <!-- Nomor HP -->
      <div>
        <label for="no_hp" class="form-label">
          Nomor HP <span class="text-red-500">*</span>
        </label>
        <div class="relative">
          <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 font-semibold text-sm">📱</span>
          <input type="tel" id="no_hp" name="no_hp"
                 value="<?= e($old['no_hp'] ?? '') ?>"
                 class="form-input pl-9 <?= isset($errors['no_hp']) ? 'border-red-400 bg-red-50' : '' ?>"
                 placeholder="Contoh: 081234567890"
                 maxlength="15" pattern="[0-9]+" required
                 inputmode="numeric">
        </div>
        <p class="text-gray-400 text-xs mt-1">Hanya angka, 7–15 digit.</p>
        <?php if (isset($errors['no_hp'])): ?>
          <p class="text-red-500 text-xs mt-0.5">⚠️ <?= e($errors['no_hp']) ?></p>
        <?php endif; ?>
      </div>

      <!-- Berat & Deadline -->
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <!-- Berat -->
        <div>
          <label for="berat_kg" class="form-label">
            Berat (kg) <span class="text-red-500">*</span>
          </label>
          <div class="relative">
            <input type="number" id="berat_kg" name="berat_kg"
                   value="<?= e($old['berat_kg'] ?? '') ?>"
                   class="form-input pr-12 <?= isset($errors['berat_kg']) ? 'border-red-400 bg-red-50' : '' ?>"
                   placeholder="0.00" min="0.01" step="0.01" required>
            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm font-bold">kg</span>
          </div>
          <?php if (isset($errors['berat_kg'])): ?>
            <p class="text-red-500 text-xs mt-1">⚠️ <?= e($errors['berat_kg']) ?></p>
          <?php endif; ?>
        </div>

        <!-- Deadline -->
        <div>
          <label for="deadline" class="form-label">
            Deadline <span class="text-red-500">*</span>
          </label>
          <input type="date" id="deadline" name="deadline"
                 value="<?= e($old['deadline'] ?? '') ?>"
                 min="<?= date('Y-m-d') ?>"
                 class="form-input <?= isset($errors['deadline']) ? 'border-red-400 bg-red-50' : '' ?>"
                 required>
          <?php if (isset($errors['deadline'])): ?>
            <p class="text-red-500 text-xs mt-1">⚠️ <?= e($errors['deadline']) ?></p>
          <?php endif; ?>
        </div>
      </div>

      <!-- Info Kode Resi -->
      <div class="bg-brand-50 rounded-xl p-4 text-sm text-brand-700 border border-brand-100">
        <span class="font-bold">ℹ️ Kode Resi</span> akan dibuat otomatis setelah data disimpan.
        Format: <strong class="font-mono">LDY-<?= date('Ymd') ?>-NNN</strong>
      </div>

      <!-- Tombol -->
      <div class="flex gap-3 pt-2">
        <button type="submit" class="btn btn-primary flex-1 py-3 text-base">
          💾 Simpan Pesanan
        </button>
        <a href="<?= BASE_URL ?>/admin/index.php" class="btn btn-secondary px-6">
          Batal
        </a>
      </div>
    </form>
  </div>

</div>

<script>
  // Blok input non-angka di field no_hp
  document.getElementById('no_hp')?.addEventListener('keypress', function(e) {
    if (!/[0-9]/.test(e.key) && !['Backspace','Delete','Tab','ArrowLeft','ArrowRight'].includes(e.key)) {
      e.preventDefault();
    }
  });
</script>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>
