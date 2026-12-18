<?php
/**
 * Laundry-ku · Resi Digital
 * ============================================================
 * Ditampilkan setelah pesanan baru berhasil disimpan.
 * Berisi: kode resi, nama, berat, deadline, link tracking.
 * Fitur: tombol cetak & salin link pelacakan.
 * ============================================================
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

auth_check();
auth_start();

$pdo         = db();
$pageTitle   = 'Resi Digital';
$isAdminPage = true;

$idTrx = (int) ($_GET['id'] ?? 0);
if ($idTrx <= 0) {
    flash_set('Resi tidak ditemukan.', 'error');
    redirect('admin/index.php');
}

$stmt = $pdo->prepare(
    "SELECT t.*, a.nama AS nama_kasir
       FROM transaksi t
       JOIN admin a ON a.id_admin = t.id_admin
      WHERE t.id_transaksi = ?
      LIMIT 1"
);
$stmt->execute([$idTrx]);
$trx = $stmt->fetch();

if (!$trx) {
    flash_set('Resi tidak ditemukan.', 'error');
    redirect('admin/index.php');
}

// Gunakan IP LAN jika diakses dari localhost agar link yang di-scan dari HP tidak membuka localhost HP itu sendiri
$serverHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
if (strpos($serverHost, 'localhost') !== false || strpos($serverHost, '127.0.0.1') !== false) {
    $lanIp = gethostbyname(gethostname());
    if (!empty($lanIp) && $lanIp !== '127.0.0.1') {
        $port = parse_url('http://' . $serverHost, PHP_URL_PORT);
        $serverHost = $lanIp . ($port ? ':' . $port : '');
    }
}
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$trackingUrl = BASE_URL . '/public/cek-status.php?q=' . urlencode($trx['kode_resi']);

require_once __DIR__ . '/../includes/layout/header.php';
?>

<div class="max-w-xl mx-auto animate-fade-in-up">

  <!-- Notif Sukses -->
  <div class="bg-green-50 border border-green-200 rounded-2xl p-5 mb-6 text-center">
    <div class="text-4xl mb-2">🎉</div>
    <h2 class="text-lg font-extrabold text-green-800">Pesanan Berhasil Disimpan!</h2>
    <p class="text-sm text-green-700 mt-1">Berikut adalah resi digital untuk pelanggan.</p>
  </div>

  <!-- Kartu Resi -->
  <div class="bg-white rounded-2xl shadow-xl overflow-hidden border-2 border-brand-100"
       id="resi-card">

    <!-- Header Resi -->
    <div class="bg-gradient-to-r from-brand-600 to-teal-500 text-white px-6 py-5">
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center text-xl">🧺</div>
          <div>
            <p class="text-white/80 text-xs font-semibold uppercase tracking-widest">Laundry-ku</p>
            <p class="text-xl font-extrabold tracking-tight">Tanda Terima</p>
          </div>
        </div>
        <div class="text-right">
          <p class="text-white/70 text-xs">Tanggal</p>
          <p class="font-bold text-sm"><?= format_tanggal($trx['created_at']) ?></p>
        </div>
      </div>
    </div>

    <!-- Kode Resi Besar -->
    <div class="bg-brand-50 px-6 py-5 border-b border-brand-100 text-center">
      <p class="text-xs text-gray-500 font-semibold uppercase tracking-widest mb-1">Kode Resi</p>
      <p class="text-3xl sm:text-4xl font-extrabold font-mono text-brand-700 tracking-wider"
         id="kode-resi"><?= e($trx['kode_resi']) ?></p>
    </div>

    <!-- Detail -->
    <div class="px-6 py-5 space-y-4">
      <dl class="grid grid-cols-2 gap-x-6 gap-y-4 text-sm">
        <div>
          <dt class="text-gray-400 text-xs font-bold uppercase">Nama Pelanggan</dt>
          <dd class="font-extrabold text-gray-800 text-base mt-0.5"><?= e($trx['nama_pelanggan']) ?></dd>
        </div>
        <div>
          <dt class="text-gray-400 text-xs font-bold uppercase">Nomor HP</dt>
          <dd class="font-semibold text-gray-700 mt-0.5"><?= e($trx['no_hp']) ?></dd>
        </div>
        <div>
          <dt class="text-gray-400 text-xs font-bold uppercase">Berat Cucian</dt>
          <dd class="font-extrabold text-gray-800 text-lg mt-0.5"><?= e($trx['berat_kg']) ?> <span class="text-sm font-semibold text-gray-500">kg</span></dd>
        </div>
        <div>
          <dt class="text-gray-400 text-xs font-bold uppercase">Deadline Selesai</dt>
          <dd class="font-extrabold text-gray-800 mt-0.5"><?= format_tanggal($trx['deadline']) ?></dd>
        </div>
        <div>
          <dt class="text-gray-400 text-xs font-bold uppercase">Status Awal</dt>
          <dd class="mt-0.5">
            <span class="badge-status <?= status_badge_class($trx['status']) ?>">
              <?= status_icon($trx['status']) ?> <?= e($trx['status']) ?>
            </span>
          </dd>
        </div>
        <div>
          <dt class="text-gray-400 text-xs font-bold uppercase">Dicatat oleh</dt>
          <dd class="font-semibold text-gray-700 mt-0.5"><?= e($trx['nama_kasir']) ?></dd>
        </div>
      </dl>
    </div>

    <!-- Link Tracking -->
    <div class="bg-gray-50 border-t border-gray-100 px-6 py-4">
      <p class="text-xs text-gray-500 font-semibold mb-2">🔗 Link Pelacakan untuk Pelanggan:</p>
      <div class="flex items-center gap-2">
        <input type="text" id="tracking-url" readonly
               value="<?= e($trackingUrl) ?>"
               class="form-input text-xs bg-white flex-1 cursor-pointer font-mono"
               onclick="this.select()">
        <button type="button" id="btn-copy"
                onclick="copyTrackingLink()"
                class="btn btn-secondary text-xs px-4 py-2 flex-shrink-0">
          📋 Salin
        </button>
      </div>
      <p class="text-xs text-gray-400 mt-2">
        Bagikan link ini ke pelanggan agar bisa memantau status cuciannya.
      </p>
    </div>

    <!-- QR Code Pelacakan -->
    <div class="px-6 py-5 text-center border-t border-dashed border-gray-200 flex flex-col items-center bg-white">
      <div id="qrcode-box" class="p-2.5 bg-white rounded-xl border border-gray-200 shadow-sm flex items-center justify-center min-w-[140px] min-h-[140px]">
        <img id="qr-img-fallback"
             src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&amp;data=<?= urlencode($trackingUrl) ?>"
             alt="QR Code Pelacakan"
             class="w-32 h-32"
             loading="eager">
      </div>
      <p class="text-xs font-bold text-gray-800 mt-2.5">
        📷 Scan QR Code untuk Pantau Cucian
      </p>
      <p class="text-[11px] text-gray-500 mt-0.5">
        Buka kamera HP Anda & arahkan ke kode di atas
      </p>
      <p class="text-[11px] text-gray-400 mt-1 font-mono break-all max-w-sm">
        <?= e($trackingUrl) ?>
      </p>
    </div>

  </div><!-- /resi-card -->

  <!-- Tombol Aksi -->
  <div class="flex flex-wrap gap-3 mt-6 print:hidden">
    <button type="button" onclick="window.print()"
            class="btn btn-secondary flex-1 py-3">
      🖨️ Cetak Resi
    </button>
    <a href="<?= BASE_URL ?>/admin/pesanan_baru.php"
       class="btn btn-primary flex-1 py-3">
      ➕ Pesanan Baru
    </a>
    <a href="<?= BASE_URL ?>/admin/index.php"
       class="btn btn-secondary px-6">
      ← Kembali
    </a>
  </div>

  <!-- WhatsApp share -->
  <?php
    $waText = urlencode(
      "Halo " . $trx['nama_pelanggan'] . "! 👋\n" .
      "Pesanan laundry Anda telah diterima.\n" .
      "Kode Resi: *" . $trx['kode_resi'] . "*\n" .
      "Berat: " . $trx['berat_kg'] . " kg\n" .
      "Deadline: " . format_tanggal($trx['deadline']) . "\n\n" .
      "Pantau status: " . $trackingUrl
    );
    $waPhone = format_wa_phone($trx['no_hp']);
    $waUrl = "https://wa.me/" . $waPhone . "?text=" . $waText;
  ?>
  <a href="<?= e($waUrl) ?>" target="_blank" rel="noopener"
     class="mt-3 flex items-center justify-center gap-2 w-full bg-green-500 hover:bg-green-600
            text-white font-bold py-3 rounded-xl transition-all print:hidden">
    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
      <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z M12 2C6.477 2 2 6.477 2 12c0 1.89.525 3.66 1.438 5.168L2 22l4.95-1.292A9.953 9.953 0 0 0 12 22c5.523 0 10-4.477 10-10S17.523 2 12 2z"/>
    </svg>
    Kirim via WhatsApp ke Pelanggan
  </a>

</div>

<style>
@media print {
  header, footer, nav, .print\:hidden { display: none !important; }
  #resi-card { box-shadow: none !important; border: 1px solid #ccc; }
  body { background: white !important; }
}
</style>

<script src="<?= BASE_URL ?>/assets/js/qrcode.min.js"></script>
<script>
// Generate QR Code secara lokal (offline) agar selalu instan & anti-gagal
try {
  const qrBox = document.getElementById('qrcode-box');
  const imgFallback = document.getElementById('qr-img-fallback');
  if (typeof QRCode !== 'undefined' && qrBox) {
    if (imgFallback) imgFallback.remove();
    new QRCode(qrBox, {
      text: <?= json_encode($trackingUrl) ?>,
      width: 130,
      height: 130,
      colorDark: "#0f172a",
      colorLight: "#ffffff",
      correctLevel: QRCode.CorrectLevel.M
    });
  }
} catch (err) {
  console.warn('QR code fallback active:', err);
}

function copyTrackingLink() {
  const input = document.getElementById('tracking-url');
  const btn   = document.getElementById('btn-copy');
  navigator.clipboard.writeText(input.value).then(() => {
    btn.textContent = '✅ Tersalin!';
    btn.classList.add('bg-green-100', 'text-green-700', 'border-green-300');
    setTimeout(() => {
      btn.textContent = '📋 Salin';
      btn.classList.remove('bg-green-100', 'text-green-700', 'border-green-300');
    }, 2500);
  }).catch(() => {
    input.select();
    document.execCommand('copy');
    btn.textContent = '✅ Tersalin!';
    setTimeout(() => { btn.textContent = '📋 Salin'; }, 2500);
  });
}
</script>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>
