<?php
/**
 * Laundry-ku · Halaman Utama Pelanggan
 * ============================================================
 * Input nomor HP → redirect ke status.php
 * Rate-limit: maks 20 cek per sesi (reset tiap 10 menit).
 * ============================================================
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';

session_name(SESSION_NAME);
session_start();

$pageTitle   = 'Cek Status Cucian';
$isAdminPage = false;

// ── Rate-limit init ──────────────────────────────────────────
if (empty($_SESSION['rl_count']) || time() > ($_SESSION['rl_reset'] ?? 0)) {
    $_SESSION['rl_count'] = 0;
    $_SESSION['rl_reset'] = time() + 600; // 10 menit
}

$rateLimitHit = $_SESSION['rl_count'] >= 20;

// ── Handler GET dari form ────────────────────────────────────
$error = '';
$hp    = '';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['hp'])) {
    if ($rateLimitHit) {
        $error = 'Terlalu banyak percobaan. Tunggu beberapa menit sebelum mencoba lagi.';
    } else {
        $hp = preg_replace('/\D/', '', trim($_GET['hp'] ?? ''));
        if ($hp === '' || strlen($hp) < 7 || strlen($hp) > 15) {
            $error = 'Masukkan nomor HP yang valid (7–15 digit).';
        } else {
            $_SESSION['rl_count']++;
            redirect("public/status.php?hp=" . urlencode($hp));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Lacak status cucian laundry Anda dengan mudah menggunakan nomor HP.">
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
<body class="font-sans antialiased bg-gradient-to-br from-brand-50 via-white to-teal-50 min-h-screen">

<!-- NAV -->
<header class="sticky top-0 z-50 bg-white/90 backdrop-blur-md shadow-sm">
  <div class="max-w-5xl mx-auto px-4 py-3 flex items-center justify-between">
    <a href="<?= BASE_URL ?>/public/index.php"
       class="flex items-center gap-2.5 text-brand-700 hover:text-brand-600 transition-colors">
      <img src="<?= BASE_URL ?>/assets/images/logo.jpg" alt="Logo Laundryku"
           class="w-9 h-9 rounded-xl object-contain border border-brand-100 shadow-sm bg-white">
      <span class="text-xl font-extrabold text-gray-800">laundry<span class="text-brand-600">ku</span></span>
    </a>
    <div class="flex items-center gap-1 sm:gap-2">
      <a href="<?= BASE_URL ?>/public/index.php"
         class="px-3 py-2 rounded-lg text-sm font-bold bg-brand-50 text-brand-700 transition-all">🏠 Beranda</a>
      <a href="<?= BASE_URL ?>/public/cek-status.php"
         class="px-3 py-2 rounded-lg text-sm font-semibold text-gray-600
                hover:bg-brand-50 hover:text-brand-700 transition-all">🔍 Cek Status</a>
      <a href="<?= BASE_URL ?>/public/bantuan.php"
         class="px-3 py-2 rounded-lg text-sm font-semibold text-gray-600
                hover:bg-brand-50 hover:text-brand-700 transition-all">❓ Bantuan</a>
      <a href="<?= BASE_URL ?>/admin/login.php"
         class="ml-1 px-4 py-2 rounded-lg text-sm font-bold bg-brand-600 text-white
                hover:bg-brand-700 transition-all">Admin</a>
    </div>
  </div>
</header>

<!-- HERO -->
<main>
  <section class="max-w-3xl mx-auto px-4 pt-14 pb-12 text-center">

    <!-- Ilustrasi / Logo besar -->
    <div class="inline-flex items-center justify-center mb-6 animate-bounce-slow">
      <img src="<?= BASE_URL ?>/assets/images/logo.jpg" alt="Logo Laundryku"
           class="w-28 h-28 sm:w-32 sm:h-32 rounded-3xl shadow-xl shadow-brand-100 border-2 border-brand-100 object-contain p-2 bg-white">
    </div>

    <h1 class="text-4xl sm:text-5xl font-black text-gray-800 mb-3 leading-tight">
      Lacak Cucian Anda<br>
      <span class="text-brand-600">Kapan Saja</span> 📍
    </h1>
    <p class="text-gray-500 text-lg sm:text-xl mb-10 max-w-md mx-auto leading-relaxed">
      Masukkan nomor HP yang Anda daftarkan saat menitipkan cucian.
    </p>

    <!-- Error -->
    <?php if ($error): ?>
      <div class="flex items-center gap-3 bg-red-50 border-l-4 border-red-400 text-red-800
                  rounded-xl p-4 mb-6 text-left max-w-md mx-auto" role="alert">
        <span class="text-xl flex-shrink-0">⚠️</span>
        <span class="text-sm font-semibold"><?= e($error) ?></span>
      </div>
    <?php endif; ?>

    <!-- Form Utama -->
    <form method="GET" action="" id="form-cek"
          class="max-w-md mx-auto flex flex-col sm:flex-row gap-3">
      <div class="flex-1 relative">
        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-2xl pointer-events-none">📱</span>
        <input type="tel" name="hp" id="hp-input"
               value="<?= e($hp) ?>"
               class="w-full pl-14 pr-5 py-5 text-lg font-bold rounded-2xl border-2 border-gray-200
                      focus:border-brand-500 focus:ring-4 focus:ring-brand-100 outline-none
                      transition-all placeholder:font-normal placeholder:text-gray-400 bg-white shadow-sm"
               placeholder="Contoh: 081234567890"
               maxlength="15"
               pattern="[0-9]+"
               inputmode="numeric"
               autocomplete="tel"
               autofocus
               required
               aria-label="Nomor HP">
      </div>
      <button type="submit" id="btn-cek"
              class="bg-brand-600 hover:bg-brand-700 active:scale-95 text-white font-extrabold
                     text-lg px-8 py-5 rounded-2xl shadow-lg shadow-brand-200 transition-all
                     flex items-center justify-center gap-2 flex-shrink-0">
        Cek Status 🔍
      </button>
    </form>

    <p class="text-gray-400 text-sm mt-4">
      Atau masukkan <strong>kode resi</strong> di kolom di atas.
    </p>
  </section>

  <!-- Fitur Cards -->
  <section class="max-w-3xl mx-auto px-4 pb-16">
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
      <?php
        $features = [
          ['icon'=>'🕐','title'=>'Progres Real-time',   'desc'=>'Pantau cucian Anda dari Antre sampai Selesai setiap saat.'],
          ['icon'=>'📋','title'=>'Ajukan Komplain',     'desc'=>'Ada masalah? Laporkan langsung dengan bukti foto dalam hitungan detik.'],
          ['icon'=>'💬','title'=>'Hubungi via WhatsApp','desc'=>'Admin kami siap membantu melalui WhatsApp kapan pun Anda butuh.'],
        ];
        foreach ($features as $f): ?>
          <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100
                      hover:shadow-md hover:-translate-y-0.5 transition-all">
            <div class="text-3xl mb-3"><?= $f['icon'] ?></div>
            <h3 class="font-extrabold text-gray-800 mb-1"><?= $f['title'] ?></h3>
            <p class="text-gray-500 text-sm leading-relaxed"><?= $f['desc'] ?></p>
          </div>
      <?php endforeach; ?>
    </div>
  </section>
</main>

<!-- FOOTER -->
<footer class="border-t border-gray-100 bg-white py-8">
  <div class="max-w-5xl mx-auto px-4 text-center text-sm text-gray-400">
    <p class="mb-2">
      Butuh bantuan?
      <a href="https://wa.me/<?= e(WA_ADMIN_NUMBER) ?>"
         target="_blank" rel="noopener"
         class="text-green-600 font-bold hover:underline ml-1">💬 Chat Admin</a>
    </p>
    <p>&copy; <?= date('Y') ?> Laundry-ku · Dibuat dengan ❤️</p>
  </div>
</footer>

<style>
@keyframes bounce-slow {
  0%, 100% { transform: translateY(0); }
  50%       { transform: translateY(-8px); }
}
.animate-bounce-slow { animation: bounce-slow 3s ease-in-out infinite; }
</style>

<script>
  // Hanya izinkan angka di field HP
  document.getElementById('hp-input')?.addEventListener('input', function () {
    this.value = this.value.replace(/\D/g, '');
  });
</script>

</body>
</html>
