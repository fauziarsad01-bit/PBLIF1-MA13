<?php
// koneksi.php - Koneksi database T&B Polibatam (PDO + MySQL)
// Sesuaikan nilai di bawah dengan pengaturan XAMPP/phpMyAdmin kamu.
$cfg = [
    'host' => 'localhost',
    'port' => 3306,
    'db'   => 'temuan_barang_hilang',   // nama database di phpMyAdmin
    'user' => 'root',
    'pass' => '',                       // default XAMPP: kosong
];

try {
    $pdo = new PDO(
        "mysql:host={$cfg['host']};port={$cfg['port']};charset=utf8mb4",
        $cfg['user'],
        $cfg['pass'],
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    // Nama database mengandung spasi, jadi wajib pakai backtick
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$cfg['db']}` CHARACTER SET utf8mb4");
    $pdo->exec("USE `{$cfg['db']}`");
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['errors' => ['Koneksi database gagal: ' . $e->getMessage()]], JSON_UNESCAPED_UNICODE);
    exit;
}

// Tes koneksi: buka http://localhost/frontend/koneksi.php di browser
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status'   => 'Koneksi berhasil',
        'database' => $cfg['db'],
        'tabel'    => $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN),
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}