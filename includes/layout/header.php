<?php
/**
 * Laundry-ku · Header Layout
 * ============================================================
 * Variabel yang bisa di-set sebelum include:
 *   $pageTitle   – judul halaman (default: 'Laundry-ku')
 *   $bodyClass   – class tambahan untuk <body> (opsional)
 *   $isAdminPage – true jika halaman admin (menampilkan nav admin)
 * ============================================================
 */

declare(strict_types=1);

if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../../config/config.php';
}
if (!function_exists('e')) {
    require_once __DIR__ . '/../helpers.php';
}
if (!function_exists('flash_render')) {
    require_once __DIR__ . '/../helpers.php';
}

$pageTitle   = $pageTitle   ?? 'Laundry-ku';
$bodyClass   = $bodyClass   ?? '';
$isAdminPage = $isAdminPage ?? false;
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Laundry-ku – Lacak status cucian dan ajukan komplain dengan mudah.">
  <title><?= e($pageTitle) ?> | Laundry-ku</title>

  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            brand: {
              50:  '#f0fdfa',
              100: '#ccfbf1',
              200: '#99f6e4',
              300: '#5eead4',
              400: '#2dd4bf',
              500: '#14b8a6',
              600: '#0d9488',
              700: '#0f766e',
              800: '#115e59',
              900: '#134e4a',
            },
          },
          fontFamily: {
            sans: ['"Nunito"', 'ui-rounded', 'system-ui', 'sans-serif'],
          },
        },
      },
    }
  </script>

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Custom CSS -->
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/app.css">

  <!-- Favicon -->
  <link rel="icon" href="<?= BASE_URL ?>/assets/favicon.svg" type="image/svg+xml">
</head>
<body class="bg-gray-50 font-sans text-gray-800 antialiased <?= e($bodyClass) ?>">

<!-- ══ NAVIGASI ══════════════════════════════════════════════ -->
<header class="sticky top-0 z-50 bg-white/95 backdrop-blur-sm shadow-sm">
  <nav class="mx-auto max-w-5xl px-4 py-3 flex items-center justify-between gap-4">

    <!-- Logo -->
    <a href="<?= BASE_URL ?>/<?= $isAdminPage ? 'admin/index.php' : 'public/index.php' ?>"
       class="flex items-center gap-2.5 text-brand-700 hover:text-brand-600 transition-colors">
      <img src="<?= BASE_URL ?>/assets/images/logo.jpg" alt="Logo Laundryku"
           class="w-9 h-9 rounded-xl object-contain border border-brand-100 shadow-sm bg-white">
      <span class="text-xl font-extrabold tracking-tight text-gray-800">laundry<span class="text-brand-600">ku</span></span>
    </a>

    <!-- Nav Links -->
    <?php if (!$isAdminPage): ?>
      <?php $currentPage = basename($_SERVER['PHP_SELF'] ?? ''); ?>
      <!-- Navigasi Pelanggan -->
      <div class="flex items-center gap-1 sm:gap-2">
        <a href="<?= BASE_URL ?>/public/index.php"
           class="nav-link px-3 py-2 rounded-lg text-sm transition-all <?= $currentPage === 'index.php' ? 'font-bold bg-brand-50 text-brand-700' : 'font-semibold text-gray-600 hover:bg-brand-50 hover:text-brand-700' ?>">
          🏠 Beranda
        </a>
        <a href="<?= BASE_URL ?>/public/cek-status.php"
           class="nav-link px-3 py-2 rounded-lg text-sm transition-all <?= $currentPage === 'cek-status.php' ? 'font-bold bg-brand-50 text-brand-700' : 'font-semibold text-gray-600 hover:bg-brand-50 hover:text-brand-700' ?>">
          🔍 Cek Status
        </a>
        <a href="<?= BASE_URL ?>/public/bantuan.php"
           class="nav-link px-3 py-2 rounded-lg text-sm transition-all <?= $currentPage === 'bantuan.php' ? 'font-bold bg-brand-50 text-brand-700' : 'font-semibold text-gray-600 hover:bg-brand-50 hover:text-brand-700' ?>">
          ❓ Bantuan
        </a>
        <a href="<?= BASE_URL ?>/admin/login.php"
           class="ml-1 px-4 py-2 rounded-lg text-sm font-bold bg-brand-600 text-white hover:bg-brand-700 transition-all">
          Admin
        </a>
      </div>

    <?php else: ?>
      <!-- Navigasi Admin -->
      <div class="flex items-center gap-1 sm:gap-3">
        <a href="<?= BASE_URL ?>/admin/index.php"
           class="nav-link px-3 py-2 rounded-lg text-sm font-semibold text-gray-600 hover:bg-brand-50 hover:text-brand-700 transition-all">
          📦 Pesanan
        </a>
        <a href="<?= BASE_URL ?>/admin/pesanan_baru.php"
           class="nav-link px-3 py-2 rounded-lg text-sm font-semibold text-gray-600 hover:bg-brand-50 hover:text-brand-700 transition-all">
          ➕ Baru
        </a>
        <a href="<?= BASE_URL ?>/admin/resolusi.php"
           class="nav-link px-3 py-2 rounded-lg text-sm font-semibold text-gray-600 hover:bg-brand-50 hover:text-brand-700 transition-all">
          📋 Komplain
        </a>
        <a href="<?= BASE_URL ?>/admin/logout.php"
           class="ml-2 px-4 py-2 rounded-lg text-sm font-bold bg-red-50 text-red-600 hover:bg-red-100 transition-all">
          Keluar
        </a>
      </div>
    <?php endif; ?>

  </nav>
</header>
<!-- ══ END NAVIGASI ══════════════════════════════════════════ -->

<!-- Flash Messages -->
<?php flash_render(); ?>

<!-- ══ KONTEN UTAMA ══════════════════════════════════════════ -->
<main class="mx-auto max-w-5xl px-4 py-6 min-h-[70vh]">
