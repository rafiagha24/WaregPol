<?php
/**
 * Helper Autentikasi, Keamanan (CSRF & XSS), Flash Message, dan Utilitas Umum
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

/**
 * Escaping output untuk mencegah serangan XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Format angka menjadi mata uang Rupiah.
 */
function format_rupiah(float|int|string $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

/**
 * Menghasilkan / mengambil CSRF token sesi saat ini.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Memvalidasi CSRF token dari form POST.
 */
function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        set_flash('danger', 'Sesi formulir tidak valid atau telah kedaluwarsa. Silakan coba lagi.');
        $redirect = $_SERVER['HTTP_REFERER'] ?? 'dashboard.php';
        header('Location: ' . $redirect);
        exit;
    }
}

/**
 * Menyimpan pesan flash untuk ditampilkan sekali setelah redirect.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Mengambil dan menghapus pesan flash.
 */
function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Cek apakah pengguna sudah login.
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['user']['id']);
}

/**
 * Mengambil data pengguna yang sedang login.
 */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/**
 * Cek apakah pengguna adalah admin.
 */
function is_admin(): bool
{
    return is_logged_in() && (($_SESSION['user']['role'] ?? '') === 'admin');
}

/**
 * Wajib login untuk mengakses halaman.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
        header('Location: login.php');
        exit;
    }
}

/**
 * Wajib berperan admin untuk mengakses halaman/aksi tertentu.
 */
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        set_flash('danger', 'Akses ditolak. Halaman ini hanya untuk Administrator.');
        header('Location: dashboard.php');
        exit;
    }
}

/**
 * Daftar status pesanan beserta label dan warna badge Bootstrap 5.
 */
function order_status_meta(string $status): array
{
    $map = [
        'pending'   => ['label' => 'Menunggu Konfirmasi', 'badge' => 'warning text-dark', 'icon' => 'bi-hourglass-split'],
        'confirmed' => ['label' => 'Dikonfirmasi',        'badge' => 'info text-dark',    'icon' => 'bi-check2-circle'],
        'preparing' => ['label' => 'Sedang Dimasak',      'badge' => 'primary',           'icon' => 'bi-fire'],
        'ready'     => ['label' => 'Siap Disajikan',      'badge' => 'success bg-opacity-75', 'icon' => 'bi-bag-check'],
        'completed' => ['label' => 'Selesai',             'badge' => 'success',           'icon' => 'bi-check-circle-fill'],
        'cancelled' => ['label' => 'Dibatalkan',          'badge' => 'danger',            'icon' => 'bi-x-circle-fill'],
    ];

    return $map[$status] ?? ['label' => ucfirst($status), 'badge' => 'secondary', 'icon' => 'bi-question-circle'];
}

/**
 * Daftar label tipe pesanan.
 */
function order_type_label(string $type): string
{
    return match ($type) {
        'dine_in'  => 'Dine-In (Makan di Tempat)',
        'takeaway' => 'Takeaway (Bawa Pulang)',
        'delivery' => 'Delivery (Antar)',
        default    => ucfirst($type),
    };
}

/**
 * Daftar transisi status pesanan yang valid (state machine).
 */
function allowed_next_statuses(string $currentStatus): array
{
    $transitions = [
        'pending'   => ['confirmed', 'cancelled'],
        'confirmed' => ['preparing', 'cancelled'],
        'preparing' => ['ready'],
        'ready'     => ['completed'],
        'completed' => [],
        'cancelled' => [],
    ];

    return $transitions[$currentStatus] ?? [];
}

/**
 * Helper aktif menu navigasi sidebar.
 */
function nav_active(string $page): string
{
    $current = basename($_SERVER['PHP_SELF']);
    return $current === $page ? 'active' : '';
}
