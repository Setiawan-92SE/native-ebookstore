<?php
// ============================================================
//  EbookStore — Database Configuration
//  File    : includes/config.php
//  Require : PHP 7.4+ | MySQL 5.7+ / MariaDB 10.3+
// ============================================================

// ------------------------------------------------------------
// Environment Detection
// Ubah ke 'production' saat deploy ke server live
// ------------------------------------------------------------
define('APP_ENV', 'development'); // 'development' | 'production'

// ------------------------------------------------------------
// Database Credentials
// Sesuaikan dengan konfigurasi server Anda
// ------------------------------------------------------------
define('DB_HOST',    'localhost');   // Host database (biasanya localhost)
define('DB_PORT',    '3307');        // Port MySQL default
define('DB_NAME',    'ebookstore'); // Nama database (sesuai ebookstore.sql)
define('DB_USER',    'root');        // Username database
define('DB_PASS',    'Online_user1');            // Password database
define('DB_CHARSET', 'utf8mb4');    // Charset (wajib utf8mb4 agar emoji/karakter khusus aman)

// ------------------------------------------------------------
// Application Settings
// ------------------------------------------------------------
define('APP_NAME',     'E-BookStore');
define('APP_URL',      'http://localhost/ebookstore'); // Ubah sesuai domain saat production
define('APP_TIMEZONE', 'Asia/Jakarta');                // Sesuai timezone WIB (+07:00)

// Tampilkan error hanya di development
if (APP_ENV === 'development') {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

date_default_timezone_set(APP_TIMEZONE);

// ============================================================
//  Fungsi: Koneksi Database (MySQLi)
//  Mengembalikan object $mysqli yang siap dipakai
// ============================================================
function getDB(): mysqli {
    static $conn = null;

    // Gunakan koneksi yang sudah ada (singleton)
    if ($conn !== null && $conn->ping()) {
        return $conn;
    }

    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, (int) DB_PORT);

    if ($conn->connect_error) {
        $msg = APP_ENV === 'development'
            ? 'Koneksi database gagal: ' . $conn->connect_error
            : 'Terjadi kesalahan sistem. Silakan coba beberapa saat lagi.';
        die('<div style="font-family:sans-serif;color:#c0392b;padding:20px;">'
            . '<strong>Database Error:</strong> ' . htmlspecialchars($msg)
            . '</div>');
    }

    // Set charset dan timezone setelah koneksi berhasil
    $conn->set_charset(DB_CHARSET);
    $conn->query("SET time_zone = '+07:00'");

    return $conn;
}

// ============================================================
//  Fungsi: Koneksi Database (PDO) — Alternatif / OOP style
//  Aktifkan jika Anda lebih suka PDO daripada MySQLi
// ============================================================
function getPDO(): PDO {
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone='+07:00'",
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        $msg = APP_ENV === 'development'
            ? 'PDO Connection Error: ' . $e->getMessage()
            : 'Terjadi kesalahan sistem. Silakan coba beberapa saat lagi.';
        die('<div style="font-family:sans-serif;color:#c0392b;padding:20px;">'
            . '<strong>Database Error:</strong> ' . htmlspecialchars($msg)
            . '</div>');
    }

    return $pdo;
}

// ============================================================
//  Koneksi default langsung tersedia sebagai $db (MySQLi)
//  Hapus baris ini jika Anda memilih PDO
// ============================================================
$db = getDB();