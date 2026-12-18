/**
 * Laundry-ku · Global JavaScript
 * ============================================================
 * Modul ringan tanpa dependensi eksternal.
 * Fitur:
 *   – Active nav link detection
 *   – Auto-dismiss flash messages
 *   – Progress tracker rendering (dari data attr)
 * ============================================================
 */

'use strict';

// ── Active Nav Link ──────────────────────────────────────────
(function highlightActiveNav() {
  const links = document.querySelectorAll('.nav-link');
  const current = window.location.pathname.replace(/\/$/, '');

  links.forEach(link => {
    const href = new URL(link.href).pathname.replace(/\/$/, '');
    if (current === href || current.startsWith(href + '/')) {
      link.classList.add('active');
    }
  });
})();

// ── Auto-dismiss Flash Messages ──────────────────────────────
(function autoDismissFlash() {
  const container = document.getElementById('flash-container');
  if (!container) return;

  const alerts = container.querySelectorAll('[class*="border-l-4"]');
  alerts.forEach(alert => {
    setTimeout(() => {
      alert.style.transition = 'opacity 0.5s, transform 0.5s';
      alert.style.opacity = '0';
      alert.style.transform = 'translateY(-8px)';
      setTimeout(() => alert.remove(), 500);
    }, 5000);
  });
})();

// ── Progress Tracker ─────────────────────────────────────────
/**
 * Render status tracker di dalam elemen #progress-tracker.
 * Elemen harus memiliki data-status="Dicuci" (status saat ini).
 *
 * Contoh HTML:
 *   <div id="progress-tracker" data-status="Dicuci"></div>
 */
(function renderProgressTracker() {
  const el = document.getElementById('progress-tracker');
  if (!el) return;

  const ORDER = ['Antre', 'Dicuci', 'Disetrika', 'Siap Diambil', 'Selesai'];
  const ICONS = {
    'Antre':        '🕐',
    'Dicuci':       '🫧',
    'Disetrika':    '♨️',
    'Siap Diambil': '✅',
    'Selesai':      '🎉',
  };

  const currentStatus = el.dataset.status || 'Antre';
  const currentIdx    = ORDER.indexOf(currentStatus);

  const steps = ORDER.map((status, idx) => {
    let state = '';
    if (idx < currentIdx)  state = 'done';
    if (idx === currentIdx) state = 'active';

    return `
      <div class="progress-step ${state}" role="listitem" aria-label="${status}">
        <div class="progress-step-icon" aria-hidden="true">${ICONS[status]}</div>
        <span class="progress-step-label">${status}</span>
      </div>
    `;
  }).join('');

  el.innerHTML = `
    <div class="flex items-start justify-between px-2 py-4" role="list"
         aria-label="Progres status cucian">
      ${steps}
    </div>
  `;
})();

// ── Konfirmasi Hapus / Aksi Destruktif ───────────────────────
document.querySelectorAll('[data-confirm]').forEach(el => {
  el.addEventListener('click', function (e) {
    const msg = this.dataset.confirm || 'Apakah Anda yakin?';
    if (!window.confirm(msg)) {
      e.preventDefault();
    }
  });
});
