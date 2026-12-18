<?php
/**
 * Laundry-ku · Helper Functions
 * ============================================================
 * Berisi:
 *   e()                    – htmlspecialchars aman
 *   redirect()             – redirect + exit
 *   flash_set()            – simpan flash message ke session
 *   flash_get()            – ambil & hapus flash message
 *   STATUS_ORDER           – urutan resmi status laundry
 *   STATUS_KOMPLAIN_UNLOCK – status yang membuka tombol komplain
 *   can_komplain()         – cek apakah status membolehkan komplain
 *   status_badge_class()   – class Tailwind untuk badge status
 *   format_rupiah()        – format angka ke Rupiah
 *   format_tanggal()       – format DATE ke "19 Oktober 2026"
 *   generate_kode_resi()   – buat kode resi unik
 * ============================================================
 */

declare(strict_types=1);

// ── Output Escaping ──────────────────────────────────────────
/**
 * Shorthand htmlspecialchars – selalu gunakan fungsi ini sebelum
 * menampilkan data dari database/user ke HTML.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ── Redirect ──────────────────────────────────────────────────
/**
 * Redirect ke $url lalu hentikan eksekusi.
 * $url bisa relatif terhadap BASE_URL atau URL absolut.
 */
function redirect(string $url): never
{
    if (!str_starts_with($url, 'http')) {
        $url = BASE_URL . '/' . ltrim($url, '/');
    }
    header('Location: ' . $url);
    exit;
}

// ── Flash Messages ────────────────────────────────────────────
/**
 * Simpan pesan satu kali ke session.
 * $type: 'success' | 'error' | 'warning' | 'info'
 */
function flash_set(string $message, string $type = 'info'): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['_flash'][] = ['message' => $message, 'type' => $type];
}

/**
 * Ambil semua flash message dan hapus dari session.
 * Kembalikan array of ['message' => ..., 'type' => ...]
 */
function flash_get(): array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $messages;
}

/**
 * Render flash messages sebagai HTML (Tailwind).
 * Panggil di dalam <body> setelah header layout.
 */
function flash_render(): void
{
    $messages = flash_get();
    if (empty($messages)) {
        return;
    }

    $colorMap = [
        'success' => 'bg-green-50 border-green-400 text-green-800',
        'error'   => 'bg-red-50   border-red-400   text-red-800',
        'warning' => 'bg-yellow-50 border-yellow-400 text-yellow-800',
        'info'    => 'bg-blue-50  border-blue-400  text-blue-800',
    ];

    echo '<div id="flash-container" class="px-4 pt-4 space-y-2">';
    foreach ($messages as $flash) {
        $cls = $colorMap[$flash['type']] ?? $colorMap['info'];
        echo '<div class="flex items-start gap-3 rounded-lg border-l-4 p-4 text-sm ' . $cls . '">';
        echo '<span class="flex-1">' . e($flash['message']) . '</span>';
        echo '<button onclick="this.parentElement.remove()" class="ml-auto opacity-60 hover:opacity-100 text-lg leading-none">&times;</button>';
        echo '</div>';
    }
    echo '</div>';
}

// ────────────────────────────────────────────────────────────
// KONSTANTA URUTAN STATUS LAUNDRY
// ────────────────────────────────────────────────────────────

/**
 * Urutan resmi alur status transaksi laundry.
 * Indeks kecil = awal proses, indeks besar = akhir proses.
 */
const STATUS_ORDER = [
    'Antre',
    'Dicuci',
    'Disetrika',
    'Siap Diambil',
    'Selesai',
];

// ────────────────────────────────────────────────────────────
// KONSTANTA STATUS YANG MEMBUKA TOMBOL KOMPLAIN
// ────────────────────────────────────────────────────────────

/**
 * Status laundry yang membolehkan pelanggan mengajukan komplain.
 * Default: 'Selesai' — hanya setelah pakaian diambil.
 *
 * Untuk mengizinkan komplain pada 'Siap Diambil' juga, ubah ke:
 *   const STATUS_KOMPLAIN_UNLOCK = ['Siap Diambil', 'Selesai'];
 */
const STATUS_KOMPLAIN_UNLOCK = ['Selesai'];

/**
 * Mengembalikan true jika status saat ini mengizinkan komplain.
 */
function can_komplain(string $status): bool
{
    return in_array($status, STATUS_KOMPLAIN_UNLOCK, true);
}

// ── Badge Status ──────────────────────────────────────────────
/**
 * Mengembalikan class Tailwind untuk badge status transaksi.
 * Warna sesuai desain:
 *   Antre         → abu-abu
 *   Dicuci        → biru
 *   Disetrika     → kuning
 *   Siap Diambil  → hijau
 *   Selesai       → hijau tua
 */
function status_badge_class(string $status): string
{
    return match ($status) {
        'Antre'        => 'bg-gray-100    text-gray-700   border-gray-300',
        'Dicuci'       => 'bg-blue-100    text-blue-700   border-blue-300',
        'Disetrika'    => 'bg-yellow-100  text-yellow-700 border-yellow-300',
        'Siap Diambil' => 'bg-green-100   text-green-700  border-green-300',
        'Selesai'      => 'bg-teal-100    text-teal-800   border-teal-400',
        default        => 'bg-gray-100    text-gray-600   border-gray-300',
    };
}

/**
 * Ikon emoji untuk masing-masing status.
 */
function status_icon(string $status): string
{
    return match ($status) {
        'Antre'        => '🕐',
        'Dicuci'       => '🫧',
        'Disetrika'    => '♨️',
        'Siap Diambil' => '✅',
        'Selesai'      => '🎉',
        default        => '📦',
    };
}

// ── Pemformatan ───────────────────────────────────────────────
/**
 * Format angka ke format Rupiah (Rp 10.000).
 */
function format_rupiah(float $angka): string
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

/**
 * Format string DATE/DATETIME ke format Indonesia.
 * Contoh: '2026-10-19' → '19 Oktober 2026'
 */
function format_tanggal(string $tanggal): string
{
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April',
        'Mei', 'Juni', 'Juli', 'Agustus',
        'September', 'Oktober', 'November', 'Desember',
    ];

    $ts = strtotime($tanggal);
    if ($ts === false) {
        return $tanggal;
    }

    return (int) date('d', $ts)
         . ' ' . $bulan[(int) date('n', $ts)]
         . ' ' . date('Y', $ts);
}

// ── Kode Resi ─────────────────────────────────────────────────
/**
 * Generate kode resi format LDY-YYYYMMDD-NNN.
 * $urutan: nomor urut hari ini (1, 2, 3, …).
 */
function generate_kode_resi(int $urutan = 1): string
{
    return 'LDY-' . date('Ymd') . '-' . str_pad((string) $urutan, 3, '0', STR_PAD_LEFT);
}

/**
 * Mengembalikan nomor urut berikutnya untuk kode resi hari ini.
 * Membutuhkan instance PDO.
 */
function next_resi_number(PDO $pdo): int
{
    $today = date('Y-m-d');
    $like  = 'LDY-' . date('Ymd') . '-%';

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM transaksi
          WHERE kode_resi LIKE ?
            AND DATE(created_at) = ?"
    );
    $stmt->execute([$like, $today]);
    return (int) $stmt->fetchColumn() + 1;
}

// ── WhatsApp Phone Normalization ──────────────────────────────
/**
 * Normalisasi nomor HP ke format WhatsApp internasional (diawali 62).
 * Mencegah nomor terbaca sebagai kode negara lain (misal 0813 dibaca +81 Jepang).
 */
function format_wa_phone(string $phone): string
{
    $p = preg_replace('/[^0-9]/', '', trim($phone));
    if (str_starts_with($p, '0')) {
        $p = '62' . substr($p, 1);
    } elseif (str_starts_with($p, '8')) {
        $p = '62' . $p;
    }
    return $p;
}

