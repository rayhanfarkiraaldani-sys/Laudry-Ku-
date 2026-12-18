<?php
/**
 * Laundry-ku · Footer Layout
 * ============================================================
 * Include di akhir setiap halaman setelah konten utama.
 * ============================================================
 */

declare(strict_types=1);

if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../../config/config.php';
}
if (!function_exists('e')) {
    require_once __DIR__ . '/../helpers.php';
}
?>
</main>
<!-- ══ END KONTEN UTAMA ══════════════════════════════════════ -->

<!-- ══ FOOTER ════════════════════════════════════════════════ -->
<footer class="mt-12 border-t border-gray-100 bg-white">
  <div class="mx-auto max-w-5xl px-4 py-8">

    <!-- Grid utama -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-8 text-sm">

      <!-- Brand -->
      <div class="space-y-2">
        <p class="font-extrabold text-brand-700 text-base">🧺 Laundry-ku</p>
        <p class="text-gray-500 leading-relaxed">
          Lacak status cucian dan ajukan komplain kapan saja, di mana saja.
        </p>
      </div>

      <!-- Tautan -->
      <div class="space-y-2">
        <p class="font-bold text-gray-700">Tautan Cepat</p>
        <ul class="space-y-1 text-gray-500">
          <li><a href="<?= BASE_URL ?>/public/cek-status.php"
                 class="hover:text-brand-600 transition-colors">🔍 Cek Status Cucian</a></li>
          <li><a href="<?= BASE_URL ?>/public/komplain.php"
                 class="hover:text-brand-600 transition-colors">📋 Ajukan Komplain</a></li>
          <li><a href="<?= BASE_URL ?>/public/bantuan.php"
                 class="hover:text-brand-600 transition-colors">❓ Bantuan &amp; FAQ</a></li>
        </ul>
      </div>

      <!-- Hubungi -->
      <div class="space-y-2">
        <p class="font-bold text-gray-700">Hubungi Admin</p>
        <a href="https://wa.me/<?= e(WA_ADMIN_NUMBER) ?>?text=Halo+admin+Laundry-ku%2C+saya+butuh+bantuan."
           target="_blank" rel="noopener noreferrer"
           class="inline-flex items-center gap-2 bg-green-500 text-white px-4 py-2 rounded-lg
                  font-semibold text-sm hover:bg-green-600 active:scale-95 transition-all">
          <!-- WhatsApp icon -->
          <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15
                     -.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463
                     -2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606
                     .134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371
                     -.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51
                     a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016
                     -1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487
                     .709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758
                     -.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/>
            <path d="M11.997 2C6.477 2 2 6.477 2 12c0 1.99.576 3.846 1.574 5.414L2 22l4.742
                     -1.548A9.935 9.935 0 0 0 12 22c5.523 0 10-4.477 10-10S17.52 2 11.997 2z"
                  fill-rule="evenodd" clip-rule="evenodd" opacity=".2"/>
            <path d="M12 2C6.477 2 2 6.477 2 12c0 1.89.525 3.66 1.438 5.168L2 22l4.95-1.292
                     A9.953 9.953 0 0 0 12 22c5.523 0 10-4.477 10-10S17.523 2 12 2zm0 18
                     a7.96 7.96 0 0 1-4.073-1.115l-.29-.174-3.007.784.81-2.937-.19-.302
                     A7.97 7.97 0 0 1 4 12c0-4.418 3.582-8 8-8s8 3.582 8 8-3.582 8-8 8z"/>
          </svg>
          Chat WhatsApp
        </a>
      </div>
    </div>

    <!-- Copyright -->
    <div class="mt-8 pt-4 border-t border-gray-100 text-center text-xs text-gray-400">
      &copy; <?= date('Y') ?> Laundry-ku. Dibuat dengan ❤️ untuk pelanggan setia kami.
    </div>

  </div>
</footer>
<!-- ══ END FOOTER ════════════════════════════════════════════ -->

<!-- Custom JS -->
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
