<?php
/**
 * Konfigurasi Koneksi Database MySQL menggunakan PDO (Prepared Statements)
 * Sesuaikan DB_HOST, DB_NAME, DB_USER, dan DB_PASS dengan konfigurasi MySQL lokal Anda.
 */

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'food_ordering_db');
define('DB_USER', 'root');
define('DB_PASS', '');

/**
 * Mengembalikan instance koneksi PDO singleton.
 *
 * @return PDO
 */
function getDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            DB_HOST,
            DB_PORT,
            DB_NAME
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            echo '<div style="font-family:sans-serif;max-width:640px;margin:48px auto;padding:24px;border:1px solid #f5c2c7;background:#f8d7da;color:#842029;border-radius:8px;">';
            echo '<h3 style="margin-top:0;">Koneksi Database Gagal</h3>';
            echo '<p>Pastikan layanan <strong>MySQL</strong> sudah berjalan dan file <code>database/food_ordering.sql</code> telah diimpor ke database <code>' . htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') . '</code>.</p>';
            echo '<p style="font-size:0.9rem;color:#664d03;">Detail: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
            echo '</div>';
            exit;
        }
    }

    return $pdo;
}
