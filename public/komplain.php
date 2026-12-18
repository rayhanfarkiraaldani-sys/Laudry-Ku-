<?php
/**
 * Laundry-ku · Form Komplain Pelanggan
 * ============================================================
 * Keamanan:
 *   - CSRF token wajib
 *   - Validasi server: transaksi HARUS berstatus dalam STATUS_KOMPLAIN_UNLOCK
 *     (pakai can_komplain() agar mudah diubah di helpers.php)
 *   - Validasi file: MIME + ukuran, nama acak UUID-like
 *   - Semua query prepared statement
 *   - Semua output di-escape dengan e()
 * ============================================================
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';

session_name(SESSION_NAME);
session_start();

$pageTitle   = 'Ajukan Komplain';
$isAdminPage = false;

$JENIS_KOMPLAIN = ['Barang kurang', 'Barang tertukar', 'Rusak', 'Lainnya'];

// ── Ambil & validasi parameter ────────────────────────────────
$kodeResi  = trim($_GET['resi'] ?? '');
$idTrxRaw  = (int) ($_GET['id'] ?? 0);

if ($kodeResi === '' && $idTrxRaw <= 0) {
    flash_set('Cari pesanan Anda terlebih dahulu, lalu klik tombol Ajukan Komplain pada pesanan berstatus Selesai.', 'info');
    redirect('public/cek-status.php');
}

if ($kodeResi === '' || $idTrxRaw <= 0) {
    flash_set('Parameter tidak valid. Klik tombol komplain dari halaman status.', 'error');
    redirect('public/cek-status.php');
}

$pdo = db();

// ── Ambil data transaksi (hanya kolom yang diperlukan) ────────
$stmt = $pdo->prepare(
    "SELECT id_transaksi, kode_resi, nama_pelanggan, no_hp, status
       FROM transaksi
      WHERE id_transaksi = ? AND kode_resi = ?
      LIMIT 1"
);
$stmt->execute([$idTrxRaw, $kodeResi]);
$trx = $stmt->fetch();

if (!$trx) {
    flash_set('Pesanan tidak ditemukan.', 'error');
    redirect('public/cek-status.php');
}

// ── Guard: cek apakah status membolehkan komplain ─────────────
// Menggunakan can_komplain() dari helpers.php (STATUS_KOMPLAIN_UNLOCK)
if (!can_komplain($trx['status'])) {
    flash_set('Komplain hanya dapat diajukan setelah cucian berstatus Selesai.', 'warning');
    redirect('public/status.php?hp=' . urlencode($trx['no_hp']));
}

// ── Variabel form & error ─────────────────────────────────────
$errors = [];
$old    = ['jenis' => '', 'deskripsi' => ''];

// ── Handler POST ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $old['jenis']     = trim($_POST['jenis']     ?? '');
    $old['deskripsi'] = trim($_POST['deskripsi'] ?? '');

    // ── Validasi input teks ───────────────────────────────────
    if (!in_array($old['jenis'], $JENIS_KOMPLAIN, true)) {
        $errors['jenis'] = 'Pilih jenis komplain yang valid.';
    }

    if ($old['deskripsi'] === '') {
        $errors['deskripsi'] = 'Deskripsi keluhan wajib diisi.';
    } elseif (mb_strlen($old['deskripsi']) < 10) {
        $errors['deskripsi'] = 'Deskripsi terlalu singkat (minimal 10 karakter).';
    } elseif (mb_strlen($old['deskripsi']) > 2000) {
        $errors['deskripsi'] = 'Deskripsi terlalu panjang (maksimal 2000 karakter).';
    }

    // ── Validasi file bukti (opsional) ────────────────────────
    $buktiPath = null;
    $file      = $_FILES['bukti'] ?? null;

    if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors['bukti'] = 'Gagal mengunggah file. Coba lagi.';
        } else {
            // Validasi ukuran (maks 2 MB sesuai spesifikasi halaman ini)
            $maxBytes = 2 * 1024 * 1024; // 2 MB
            if ($file['size'] > $maxBytes) {
                $errors['bukti'] = 'Ukuran file terlalu besar (maksimal 2 MB).';
            }

            // Validasi tipe MIME nyata (bukan dari ekstensi)
            $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $realMime = $finfo->file($file['tmp_name']);

            if (!in_array($realMime, $allowedMime, true)) {
                $errors['bukti'] = 'Format file tidak didukung. Gunakan JPG, PNG, atau WebP.';
            }

            if (empty($errors['bukti'])) {
                // Buat nama file acak yang aman
                $ext       = match ($realMime) {
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp',
                    default      => 'jpg',
                };
                $namaFile  = 'bukti_' . bin2hex(random_bytes(12)) . '_' . time() . '.' . $ext;
                $targetDir = UPLOAD_DIR;

                // Pastikan folder uploads ada
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0755, true);
                }

                if (!move_uploaded_file($file['tmp_name'], $targetDir . $namaFile)) {
                    $errors['bukti'] = 'Gagal menyimpan file. Hubungi admin.';
                } else {
                    $buktiPath = $namaFile;
                }
            }
        }
    }

    // ── Simpan ke DB jika tidak ada error ─────────────────────
    if (empty($errors)) {

        // VALIDASI SERVER WAJIB: pastikan transaksi masih memenuhi syarat
        // Gunakan STATUS_KOMPLAIN_UNLOCK — bukan hardcode 'Selesai'
        $allowedStatuses = STATUS_KOMPLAIN_UNLOCK;
        $inClause = implode(',', array_fill(0, count($allowedStatuses), '?'));

        $cekStmt = $pdo->prepare(
            "SELECT id_transaksi FROM transaksi
              WHERE id_transaksi = ?
                AND status IN ({$inClause})
              LIMIT 1"
        );
        $cekStmt->execute(array_merge([$idTrxRaw], $allowedStatuses));
        $cekRow = $cekStmt->fetch();

        if (!$cekRow) {
            // Tolak — status tidak memenuhi syarat (meski tombol disembunyikan)
            $errors['_server'] = 'Permintaan ditolak: status pesanan tidak memenuhi syarat untuk komplain.';
        } else {
            try {
                $ins = $pdo->prepare(
                    "INSERT INTO komplain (id_transaksi, jenis, deskripsi, bukti_path)
                     VALUES (?, ?, ?, ?)"
                );
                $ins->execute([
                    $idTrxRaw,
                    $old['jenis'],
                    $old['deskripsi'],
                    $buktiPath,
                ]);

                // ── Redirect ke WhatsApp Admin ─────────────────
                $pesanWa = sprintf(
                    "Halo Admin Laundry-ku 👋\n\nSaya ingin melaporkan komplain:\n" .
                    "Kode Resi : *%s*\n" .
                    "Nama      : %s\n" .
                    "Jenis     : %s\n\n" .
                    "Mohon segera ditindaklanjuti. Terima kasih 🙏",
                    $trx['kode_resi'],
                    $trx['nama_pelanggan'],
                    $old['jenis']
                );

                $waUrl = 'https://wa.me/' . WA_ADMIN_NUMBER . '?text=' . rawurlencode($pesanWa);
                header('Location: ' . $waUrl);
                exit;

            } catch (PDOException $e) {
                // Hapus file yang sudah terlanjur diupload
                if ($buktiPath && file_exists(UPLOAD_DIR . $buktiPath)) {
                    unlink(UPLOAD_DIR . $buktiPath);
                }
                $errors['_db'] = 'Error database: tiket tidak tersimpan. Silakan coba lagi.';
            }
        }
    } else {
        // Ada error validasi — hapus file yang sudah terupload (jika ada)
        if ($buktiPath && file_exists(UPLOAD_DIR . $buktiPath)) {
            unlink(UPLOAD_DIR . $buktiPath);
            $buktiPath = null;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Ajukan komplain untuk pesanan laundry Anda.">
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
  <div class="max-w-3xl mx-auto px-4 py-3 flex items-center justify-between">
    <a href="<?= BASE_URL ?>/public/index.php"
       class="flex items-center gap-2.5 text-brand-700 hover:text-brand-600 transition-colors">
      <img src="<?= BASE_URL ?>/assets/images/logo.jpg" alt="Logo Laundryku"
           class="w-9 h-9 rounded-xl object-contain border border-brand-100 shadow-sm bg-white">
      <span class="text-xl font-extrabold text-gray-800">laundry<span class="text-brand-600">ku</span></span>
    </a>
    <a href="<?= BASE_URL ?>/public/status.php?hp=<?= urlencode($trx['no_hp']) ?>"
       class="flex items-center gap-1 text-sm font-semibold text-gray-600
              hover:text-brand-700 transition-colors px-3 py-2 rounded-lg hover:bg-brand-50">
      ← Kembali ke Status
    </a>
  </div>
</header>

<main class="max-w-2xl mx-auto px-4 py-8">
  <div class="animate-fade-in-up">

    <!-- Info Pesanan -->
    <div class="bg-gradient-to-r from-brand-600 to-teal-500 rounded-2xl p-5 mb-6 text-white">
      <p class="text-white/70 text-xs font-bold uppercase tracking-widest mb-1">Ajukan Komplain untuk</p>
      <p class="text-2xl font-black font-mono mb-1"><?= e($trx['kode_resi']) ?></p>
      <p class="text-white/90 font-semibold"><?= e($trx['nama_pelanggan']) ?></p>
      <span class="inline-block mt-2 bg-white/20 border border-white/30 text-white
                   text-xs font-bold px-3 py-1 rounded-xl">
        Status: <?= e($trx['status']) ?>
      </span>
    </div>

    <!-- Page Title -->
    <h1 class="text-2xl font-black text-gray-800 mb-1">📋 Formulir Komplain</h1>
    <p class="text-gray-500 text-sm mb-6">
      Isi dengan jelas agar admin dapat menangani masalah Anda dengan cepat.
    </p>

    <!-- Error Umum -->
    <?php if (!empty($errors['_db']) || !empty($errors['_server'])): ?>
      <div class="alert alert-error mb-5">
        <span>❌</span>
        <span><?= e($errors['_db'] ?? $errors['_server'] ?? '') ?></span>
      </div>
    <?php endif; ?>

    <!-- Ringkasan Error Validasi -->
    <?php if (!empty($errors) && (isset($errors['jenis']) || isset($errors['deskripsi']) || isset($errors['bukti']))): ?>
      <div class="alert alert-error mb-5">
        <span>⚠️</span>
        <div>
          <strong>Error validasi: isian wajib kosong atau salah.</strong>
          <ul class="mt-1 list-disc list-inside text-sm space-y-0.5">
            <?php foreach (['jenis','deskripsi','bukti'] as $k): ?>
              <?php if (isset($errors[$k])): ?>
                <li><?= e($errors[$k]) ?></li>
              <?php endif; ?>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    <?php endif; ?>

    <!-- FORM -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
      <form method="POST"
            action="<?= BASE_URL ?>/public/komplain.php?resi=<?= urlencode($kodeResi) ?>&id=<?= $idTrxRaw ?>"
            enctype="multipart/form-data"
            novalidate
            class="p-6 space-y-6">

        <?= csrf_field() ?>

        <!-- Jenis Komplain -->
        <div>
          <label for="jenis" class="form-label text-base">
            Jenis Masalah <span class="text-red-500">*</span>
          </label>
          <select id="jenis" name="jenis" required
                  class="form-input text-base py-3.5
                         <?= isset($errors['jenis']) ? 'border-red-400 bg-red-50' : '' ?>">
            <option value="" disabled <?= $old['jenis'] === '' ? 'selected' : '' ?>>
              — Pilih jenis masalah —
            </option>
            <?php foreach ($JENIS_KOMPLAIN as $j): ?>
              <option value="<?= e($j) ?>" <?= $old['jenis'] === $j ? 'selected' : '' ?>>
                <?= e($j) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($errors['jenis'])): ?>
            <p class="text-red-500 text-xs mt-1.5">⚠️ <?= e($errors['jenis']) ?></p>
          <?php endif; ?>
        </div>

        <!-- Deskripsi -->
        <div>
          <label for="deskripsi" class="form-label text-base">
            Ceritakan Masalah Anda <span class="text-red-500">*</span>
          </label>
          <textarea id="deskripsi" name="deskripsi" rows="5" required
                    maxlength="2000"
                    placeholder="Contoh: Baju saya kurang 2 potong setelah diambil, yaitu 1 kaos merah dan 1 celana jeans biru..."
                    class="form-input resize-none text-base leading-relaxed
                           <?= isset($errors['deskripsi']) ? 'border-red-400 bg-red-50' : '' ?>"
                    ><?= e($old['deskripsi']) ?></textarea>
          <div class="flex justify-between items-center mt-1">
            <?php if (isset($errors['deskripsi'])): ?>
              <p class="text-red-500 text-xs">⚠️ <?= e($errors['deskripsi']) ?></p>
            <?php else: ?>
              <p class="text-gray-400 text-xs">Minimal 10 karakter, maksimal 2000.</p>
            <?php endif; ?>
            <span class="text-gray-400 text-xs" id="char-count">
              <?= mb_strlen($old['deskripsi']) ?>/2000
            </span>
          </div>
        </div>

        <!-- Bukti Foto (Opsional) -->
        <div>
          <label for="bukti" class="form-label text-base">
            Foto Bukti <span class="text-gray-400 font-normal text-sm">(opsional)</span>
          </label>
          <div class="relative">
            <input type="file" id="bukti" name="bukti"
                   accept="image/jpeg,image/png,image/webp"
                   class="w-full text-sm text-gray-600
                          file:mr-4 file:py-2.5 file:px-5
                          file:rounded-xl file:border-0
                          file:text-sm file:font-bold
                          file:bg-brand-50 file:text-brand-700
                          hover:file:bg-brand-100
                          border-2 border-dashed border-gray-300 rounded-xl p-3
                          cursor-pointer hover:border-brand-400 transition-colors
                          <?= isset($errors['bukti']) ? 'border-red-400 bg-red-50' : '' ?>">
          </div>
          <p class="text-gray-400 text-xs mt-1.5">
            📷 Format: JPG, PNG, WebP · Maks 2 MB · Tidak wajib diisi
          </p>
          <?php if (isset($errors['bukti'])): ?>
            <p class="text-red-500 text-xs mt-1">⚠️ <?= e($errors['bukti']) ?></p>
          <?php endif; ?>
          <!-- Preview -->
          <div id="preview-box" class="hidden mt-3">
            <img id="preview-img" src="" alt="Preview"
                 class="max-h-40 rounded-xl border border-gray-200 object-cover">
            <p class="text-xs text-gray-400 mt-1" id="preview-name"></p>
          </div>
        </div>

        <!-- Info -->
        <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-sm text-amber-800">
          <span class="font-bold">ℹ️ Informasi:</span>
          Setelah submit, Anda akan diarahkan ke WhatsApp untuk mengkonfirmasi komplain ke admin.
        </div>

        <!-- Tombol Submit -->
        <div class="flex flex-col sm:flex-row gap-3 pt-2">
          <button type="submit" id="btn-submit"
                  class="flex-1 bg-red-600 hover:bg-red-700 active:scale-95
                         text-white font-extrabold py-4 rounded-2xl text-base
                         transition-all shadow-lg shadow-red-100 flex items-center
                         justify-center gap-2">
            📋 Kirim Komplain via WhatsApp
          </button>
          <a href="<?= BASE_URL ?>/public/status.php?hp=<?= urlencode($trx['no_hp']) ?>"
             class="flex-none sm:w-auto text-center bg-gray-100 hover:bg-gray-200 text-gray-700
                    font-extrabold py-4 px-6 rounded-2xl text-base transition-all active:scale-95">
            Batal
          </a>
        </div>

      </form>
    </div>

  </div>
</main>

<!-- Footer -->
<footer class="border-t border-gray-100 bg-white py-6 mt-10">
  <p class="text-center text-xs text-gray-400">
    &copy; <?= date('Y') ?> Laundry-ku · Kami siap membantu Anda 💙
  </p>
</footer>

<script>
// Counter karakter deskripsi
const desc    = document.getElementById('deskripsi');
const counter = document.getElementById('char-count');
desc?.addEventListener('input', () => {
  counter.textContent = desc.value.length + '/2000';
});

// Preview gambar sebelum upload
document.getElementById('bukti')?.addEventListener('change', function () {
  const file = this.files[0];
  const box  = document.getElementById('preview-box');
  const img  = document.getElementById('preview-img');
  const name = document.getElementById('preview-name');

  if (file && file.type.startsWith('image/')) {
    const reader = new FileReader();
    reader.onload = e => {
      img.src       = e.target.result;
      name.textContent = file.name + ' (' + (file.size / 1024 / 1024).toFixed(2) + ' MB)';
      box.classList.remove('hidden');
    };
    reader.readAsDataURL(file);
  } else {
    box.classList.add('hidden');
  }
});

// Disable tombol setelah submit untuk cegah double-submit
document.querySelector('form')?.addEventListener('submit', function () {
  const btn = document.getElementById('btn-submit');
  if (btn) {
    btn.disabled    = true;
    btn.textContent = '⏳ Mengirim...';
  }
});
</script>

</body>
</html>
