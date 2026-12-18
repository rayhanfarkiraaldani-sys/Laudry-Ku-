<?php
/**
 * Laundry-ku · Login Admin
 * ============================================================
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/helpers.php';

auth_start();

// Sudah login → dasbor
if (auth_is_logged_in()) {
    redirect('admin/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verifikasi CSRF
    if (!csrf_check()) {
        $error = 'Error login: permintaan tidak valid, silakan coba lagi.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $error = 'Error login: username dan password wajib diisi.';
        } elseif (auth_login($username, $password)) {
            flash_set('Selamat datang, ' . e(auth_user()['nama'] ?: auth_user()['username']) . '! 👋', 'success');
            redirect('admin/index.php');
        } else {
            $error = 'Error login: akun atau sandi salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login Admin | Laundry-ku</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            brand: { 50:'#f0fdfa',100:'#ccfbf1',200:'#99f6e4',300:'#5eead4',
              400:'#2dd4bf',500:'#14b8a6',600:'#0d9488',700:'#0f766e',800:'#115e59',900:'#134e4a' }
          },
          fontFamily: { sans:['"Nunito"','ui-rounded','system-ui','sans-serif'] }
        }
      }
    }
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/app.css">
  <link rel="icon" href="<?= BASE_URL ?>/assets/favicon.svg" type="image/svg+xml">
</head>
<body class="min-h-screen bg-gradient-to-br from-brand-50 via-white to-teal-50
             font-sans flex items-center justify-center px-4 py-12">

  <div class="w-full max-w-sm">

    <!-- Logo -->
    <div class="text-center mb-8">
      <div class="inline-flex items-center justify-center mb-4">
        <img src="<?= BASE_URL ?>/assets/images/logo.jpg" alt="Logo Laundryku"
             class="w-20 h-20 rounded-2xl shadow-lg border border-brand-100 object-contain p-1.5 bg-white">
      </div>
      <h1 class="text-2xl font-extrabold text-gray-800">laundry<span class="text-brand-600">ku</span></h1>
      <p class="text-sm text-gray-500 mt-1">Portal Admin</p>
    </div>

    <!-- Card -->
    <div class="bg-white rounded-2xl shadow-xl p-7">
      <h2 class="text-lg font-extrabold text-gray-800 mb-5">Masuk ke Akun Admin</h2>

      <?php if ($error): ?>
        <div class="flex items-start gap-3 bg-red-50 border-l-4 border-red-400 text-red-800
                    rounded-lg p-4 mb-5 text-sm" role="alert">
          <span class="text-base">⚠️</span>
          <span><?= e($error) ?></span>
        </div>
      <?php endif; ?>

      <form method="POST" action="" novalidate class="space-y-5">
        <?= csrf_field() ?>

        <div>
          <label for="username" class="form-label">Username</label>
          <input type="text" id="username" name="username"
                 value="<?= e($_POST['username'] ?? '') ?>"
                 class="form-input" placeholder="Contoh: kasir1"
                 autocomplete="username" required autofocus>
        </div>

        <div>
          <label for="password" class="form-label">Password</label>
          <div class="relative">
            <input type="password" id="password" name="password"
                   class="form-input pr-12" placeholder="••••••••"
                   autocomplete="current-password" required>
            <button type="button" id="togglePw"
                    class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400
                           hover:text-gray-600 focus:outline-none text-lg"
                    aria-label="Tampilkan/sembunyikan password">👁️</button>
          </div>
        </div>

        <button type="submit"
                class="w-full bg-brand-600 hover:bg-brand-700 text-white font-bold
                       py-3 rounded-xl transition-all active:scale-95 text-base">
          Masuk →
        </button>
      </form>
    </div>

    <p class="text-center text-xs text-gray-400 mt-6">
      &copy; <?= date('Y') ?> Laundry-ku
    </p>
  </div>

  <script>
    document.getElementById('togglePw')?.addEventListener('click', function () {
      const pw = document.getElementById('password');
      pw.type = pw.type === 'password' ? 'text' : 'password';
    });
  </script>
</body>
</html>
