<?php
/**
 * Laundry-ku · Bantuan & FAQ (Halaman Publik)
 * ============================================================
 * Menampilkan panduan arti status cucian, pertanyaan umum
 * (FAQ), alur pengajuan komplain, dan kontak admin WhatsApp.
 * ============================================================
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';

session_name(SESSION_NAME);
session_start();

$pageTitle   = 'Bantuan & FAQ';
$isAdminPage = false;

$statusGuides = [
    [
        'icon'  => '⏳',
        'name'  => 'Antre',
        'desc'  => 'Cucian Anda sudah tercatat di sistem dan sedang menunggu giliran untuk diproses.',
        'badge' => status_badge_class('Antre'),
    ],
    [
        'icon'  => '🫧',
        'name'  => 'Dicuci',
        'desc'  => 'Cucian Anda sedang dalam proses pencucian oleh tim kami.',
        'badge' => status_badge_class('Dicuci'),
    ],
    [
        'icon'  => '✨',
        'name'  => 'Disetrika',
        'desc'  => 'Cucian sudah bersih dan sedang disetrika serta dirapikan sebelum dikemas.',
        'badge' => status_badge_class('Disetrika'),
    ],
    [
        'icon'  => '📦',
        'name'  => 'Siap Diambil',
        'desc'  => 'Cucian sudah selesai dikemas dan siap diambil di toko.',
        'badge' => status_badge_class('Siap Diambil'),
    ],
    [
        'icon'  => '✅',
        'name'  => 'Selesai',
        'desc'  => 'Pesanan sudah selesai/diambil. Jika ada kendala pada hasil cucian, tombol Ajukan Komplain tersedia pada status ini.',
        'badge' => status_badge_class('Selesai'),
    ],
];

$faqs = [
    [
        'q' => 'Bagaimana cara melacak status cucian saya?',
        'a' => 'Buka halaman <a href="' . e(BASE_URL) . '/public/index.php" class="text-brand-600 font-semibold hover:underline">Beranda</a> atau '
             . '<a href="' . e(BASE_URL) . '/public/cek-status.php" class="text-brand-600 font-semibold hover:underline">Cek Status</a>, '
             . 'lalu masukkan nomor HP (atau kode resi) yang digunakan saat menitipkan cucian.',
    ],
    [
        'q' => 'Nomor HP apa yang digunakan untuk melacak pesanan?',
        'a' => 'Gunakan nomor HP yang Anda daftarkan ke kasir saat menyerahkan cucian (contoh: <code>081234567890</code>).',
    ],
    [
        'q' => 'Pesanan saya tidak muncul saat dicari, apa penyebabnya?',
        'a' => 'Pastikan nomor HP atau kode resi (contoh: <code>LDY-...</code>) sudah benar dan tanpa salah ketik. Jika masih belum muncul, hubungi admin agar dicek di sistem kasir.',
    ],
    [
        'q' => 'Kapan saya bisa mengajukan komplain?',
        'a' => 'Tombol <strong>Ajukan Komplain</strong> otomatis aktif setelah pesanan berstatus <strong>Selesai</strong>. Anda bisa melampirkan foto bukti (JPG, PNG, atau WebP maksimal 2 MB) dan laporan akan diteruskan ke WhatsApp admin.',
    ],
    [
        'q' => 'Jenis komplain apa saja yang bisa diajukan?',
        'a' => 'Anda dapat memilih kategori: <strong>Barang kurang</strong>, <strong>Barang tertukar</strong>, <strong>Rusak</strong>, atau <strong>Lainnya</strong> sesuai keluhan yang dialami.',
    ],
];

require_once __DIR__ . '/../includes/layout/header.php';
?>

<section class="max-w-3xl mx-auto py-4 space-y-8 animate-fade-in-up">

  <!-- Header -->
  <div class="text-center">
    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-brand-100 text-brand-700 mb-3">
      ❓ Pusat Bantuan
    </span>
    <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-800 mb-2">
      Bantuan &amp; Pertanyaan Umum
    </h1>
    <p class="text-gray-500 max-w-xl mx-auto">
      Panduan singkat cara melacak progres cucian, arti tiap status, dan prosedur pengajuan komplain di Laundry-ku.
    </p>
  </div>

  <!-- Arti Setiap Status -->
  <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
    <h2 class="text-lg font-extrabold text-gray-800 mb-4 flex items-center gap-2">
      <span>📊</span> Arti Setiap Status Pesanan
    </h2>
    <div class="space-y-3">
      <?php foreach ($statusGuides as $item): ?>
        <div class="flex items-start gap-3.5 p-3.5 rounded-xl border border-gray-100 bg-gray-50/60">
          <div class="w-10 h-10 rounded-xl bg-white border border-gray-200 flex items-center justify-center text-lg shrink-0 shadow-xs">
            <?= $item['icon'] ?>
          </div>
          <div class="min-w-0 flex-1">
            <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-bold border <?= e($item['badge']) ?> mb-1">
              <?= e($item['name']) ?>
            </span>
            <p class="text-sm text-gray-600 leading-relaxed"><?= e($item['desc']) ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- FAQ Accordion -->
  <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
    <h2 class="text-lg font-extrabold text-gray-800 mb-4 flex items-center gap-2">
      <span>💬</span> Pertanyaan yang Sering Diajukan (FAQ)
    </h2>
    <div class="divide-y divide-gray-100" id="faq-list">
      <?php foreach ($faqs as $idx => $faq): ?>
        <div class="py-3 first:pt-0 last:pb-0">
          <button type="button"
                  class="faq-toggle w-full flex items-center justify-between gap-4 py-2 text-left font-bold text-gray-800 hover:text-brand-700 transition-colors"
                  aria-expanded="<?= $idx === 0 ? 'true' : 'false' ?>"
                  aria-controls="faq-panel-<?= $idx ?>">
            <span><?= e($faq['q']) ?></span>
            <svg class="faq-chevron w-5 h-5 text-gray-400 shrink-0 transition-transform duration-200 <?= $idx === 0 ? 'rotate-180 text-brand-600' : '' ?>"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
            </svg>
          </button>
          <div id="faq-panel-<?= $idx ?>"
               class="faq-panel text-sm text-gray-600 leading-relaxed pt-1 pb-2 <?= $idx === 0 ? '' : 'hidden' ?>">
            <?= $faq['a'] ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Hubungi Admin -->
  <div class="bg-gradient-to-r from-brand-600 to-teal-600 rounded-2xl p-6 text-white shadow-md flex flex-col sm:flex-row items-center justify-between gap-4">
    <div>
      <h2 class="text-lg font-extrabold mb-1">Masih butuh bantuan?</h2>
      <p class="text-sm text-brand-50">
        Tim admin kami siap membantu pengecekan pesanan atau kendala Anda lewat WhatsApp.
      </p>
    </div>
    <div class="flex flex-wrap gap-2.5 shrink-0">
      <a href="<?= BASE_URL ?>/public/cek-status.php"
         class="px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 text-white font-bold text-sm transition-all">
        🔍 Cek Status
      </a>
      <a href="https://wa.me/<?= e(WA_ADMIN_NUMBER) ?>?text=Halo+admin+Laundry-ku%2C+saya+butuh+bantuan."
         target="_blank" rel="noopener noreferrer"
         class="px-4 py-2.5 rounded-xl bg-white text-brand-700 hover:bg-brand-50 font-extrabold text-sm shadow-sm transition-all">
        💬 Chat WhatsApp
      </a>
    </div>
  </div>

</section>

<script>
document.querySelectorAll('.faq-toggle').forEach((btn) => {
  btn.addEventListener('click', () => {
    const expanded = btn.getAttribute('aria-expanded') === 'true';
    const panel = document.getElementById(btn.getAttribute('aria-controls'));
    const icon = btn.querySelector('.faq-chevron');

    btn.setAttribute('aria-expanded', String(!expanded));
    if (panel) panel.classList.toggle('hidden', expanded);
    if (icon) {
      icon.classList.toggle('rotate-180', !expanded);
      icon.classList.toggle('text-brand-600', !expanded);
    }
  });
});
</script>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>
