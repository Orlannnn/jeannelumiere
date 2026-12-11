<?php
define('STAMP_MIN_TOTAL', 35000); // di atas 35k dapat 1 stamp
define('STAMP_TARGET', 8);        // 8 stamp = 1 produk gratis

function pastikanTabelStamp($conn) {
    try {
        mysqli_query($conn, "CREATE TABLE IF NOT EXISTS stamp_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            customer_id INT NOT NULL,
            order_id INT NOT NULL UNIQUE,
            jumlah INT NOT NULL DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        mysqli_query($conn, "CREATE TABLE IF NOT EXISTS stamp_redeem (
            id INT AUTO_INCREMENT PRIMARY KEY,
            customer_id INT NOT NULL,
            produk_id INT NOT NULL,
            stamp_dipakai INT NOT NULL DEFAULT 8,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        mysqli_query($conn, "CREATE TABLE IF NOT EXISTS notifikasi (
            id INT AUTO_INCREMENT PRIMARY KEY,
            pesan VARCHAR(255) NOT NULL,
            link VARCHAR(255) DEFAULT NULL,
            is_read TINYINT NOT NULL DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
    } catch (Throwable $e) {}
}

function tambahStamp($conn, $customer_id, $order_id, $total, $nama = 'Customer') {
    pastikanTabelStamp($conn);
    if ($total <= STAMP_MIN_TOTAL) return false;

    $s = mysqli_prepare($conn, "INSERT IGNORE INTO stamp_log (customer_id, order_id) VALUES (?, ?)");
    mysqli_stmt_bind_param($s, 'ii', $customer_id, $order_id);
    mysqli_stmt_execute($s);
    $baru = mysqli_stmt_affected_rows($s) === 1;
    mysqli_stmt_close($s);
    if (!$baru) return false;

    $pesan = $nama . ' order Rp ' . number_format($total, 0, ',', '.') . ' (+1 stamp)';
    $link  = 'stamp.php';
    $n = mysqli_prepare($conn, "INSERT INTO notifikasi (pesan, link) VALUES (?, ?)");
    mysqli_stmt_bind_param($n, 'ss', $pesan, $link);
    mysqli_stmt_execute($n);
    mysqli_stmt_close($n);
    return true;
}

function saldoStamp($conn, $customer_id) {
    $id = (int)$customer_id;
    $q = mysqli_query($conn, "SELECT
        COALESCE((SELECT SUM(jumlah) FROM stamp_log WHERE customer_id = $id), 0) -
        COALESCE((SELECT SUM(stamp_dipakai) FROM stamp_redeem WHERE customer_id = $id), 0) AS saldo");
    return (int)mysqli_fetch_assoc($q)['saldo'];
}