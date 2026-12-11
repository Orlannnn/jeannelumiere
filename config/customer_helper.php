<?php
require_once __DIR__ . '/stamp_helper.php';

function kolomAda($conn, $tabel, $kolom) {
    $t = mysqli_real_escape_string($conn, $tabel);
    $k = mysqli_real_escape_string($conn, $kolom);
    $q = mysqli_query($conn, "SHOW COLUMNS FROM `$t` LIKE '$k'");
    return $q && mysqli_num_rows($q) > 0;
}

function namaBulan($n) {
    $b = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $b[(int)$n];
}

function tglId($tgl) {
    $t = strtotime($tgl);
    return date('j', $t) . ' ' . substr(namaBulan(date('n', $t)), 0, 3) . ' ' . date('Y', $t);
}

// Siapkan tabel/kolom yang dibutuhkan halaman customer (aman dipanggil berkali-kali)
function pastikanTabelCustomer($conn) {
    try {
        pastikanTabelStamp($conn);

        mysqli_query($conn, "CREATE TABLE IF NOT EXISTS benefit_class (
            id INT AUTO_INCREMENT PRIMARY KEY,
            kode VARCHAR(20) NOT NULL UNIQUE,
            nama VARCHAR(50) NOT NULL,
            harga INT NOT NULL DEFAULT 0
        )");
        mysqli_query($conn, "CREATE TABLE IF NOT EXISTS benefit_item (
            id INT AUTO_INCREMENT PRIMARY KEY,
            class_id INT NOT NULL,
            tipe ENUM('teks','foto') NOT NULL,
            isi VARCHAR(255) NOT NULL,
            keterangan VARCHAR(150) DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        mysqli_query($conn, "INSERT IGNORE INTO benefit_class (kode, nama, harga) VALUES
            ('watermark', 'Class Watermark', 0), ('design', 'Class Design', 0)");

        // Ulasan: tabel sudah ada (dipakai admin), kolom yang kurang ditambah otomatis
        mysqli_query($conn, "CREATE TABLE IF NOT EXISTS ulasan (
            id INT AUTO_INCREMENT PRIMARY KEY,
            customer_id INT NULL,
            order_id INT NULL,
            rating TINYINT NOT NULL DEFAULT 5,
            komentar TEXT NULL,
            created_at DATETIME NULL DEFAULT CURRENT_TIMESTAMP
        )");
        $tambah = [
            'customer_id' => 'INT NULL',
            'order_id'    => 'INT NULL',
            'komentar'    => 'TEXT NULL',
            'created_at'  => 'DATETIME NULL DEFAULT CURRENT_TIMESTAMP',
        ];
        foreach ($tambah as $k => $def) {
            if (!kolomAda($conn, 'ulasan', $k)) mysqli_query($conn, "ALTER TABLE ulasan ADD COLUMN `$k` $def");
        }

        // Tanggal akun dibuat (untuk "days with Jeanne")
        if (!kolomAda($conn, 'users', 'created_at')) {
            mysqli_query($conn, "ALTER TABLE users ADD COLUMN created_at DATETIME NULL DEFAULT CURRENT_TIMESTAMP");
            // akun lama: pakai tanggal order pertamanya, kalau belum pernah order pakai hari ini
            mysqli_query($conn, "UPDATE users u SET created_at = COALESCE((SELECT MIN(o.created_at) FROM orders o WHERE o.customer_id = u.id), NOW())");
        }
    } catch (Throwable $e) {}
}

function hariBersama($conn, $cid) {
    $cid = (int)$cid;
    $q = mysqli_query($conn, "SELECT DATEDIFF(CURDATE(), DATE(created_at)) FROM users WHERE id = $cid");
    $r = $q ? mysqli_fetch_row($q) : null;
    return max(0, (int)($r[0] ?? 0));
}

function sejakTanggal($conn, $cid) {
    $cid = (int)$cid;
    $q = mysqli_query($conn, "SELECT created_at FROM users WHERE id = $cid");
    $r = $q ? mysqli_fetch_row($q) : null;
    return !empty($r[0]) ? tglId($r[0]) : '';
}