<?php
/**
 * Database Configuration & Hardening
 * SMK Bhina Karya Karanganyar
 */

require_once __DIR__ . '/security.php';

$host = '127.0.0.1';
$db   = 'web_ppdb_sekolah';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    // Lempar exception jika terjadi kegagalan query
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    // Format fetch standar array asosiatif
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    // KRUSIAL: Matikan emulated prepares untuk memaksa Native MySQL Prepared Statements
    // Hal ini menjamin parameter query dipisahkan secara biner dari perintah SQL sehingga 100% kebal SQL Injection
    PDO::ATTR_EMULATE_PREPARES   => false,
    // Gunakan persistent connection jika dibutuhkan, atau standard connection
    PDO::ATTR_STRINGIFY_FETCHES  => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    // Pastikan koneksi menggunakan encoding UTF-8 mb4 secara ketat
    $pdo->exec("SET NAMES 'utf8mb4' COLLATE 'utf8mb4_unicode_ci'");
} catch (PDOException $e) {
    // Catat pesan error teknis ke log internal server, JANGAN tampilkan ke browser publik
    error_log("Database Connection Error: " . $e->getMessage());
    http_response_code(500);
    die("<h3>500 - Gangguan Koneksi Sistem Database</h3><p>Sistem sedang mengalami kendala koneksi ke database. Pastikan modul MySQL pada panel XAMPP aktif dan database 'web_ppdb_sekolah' telah dibuat.</p>");
}
