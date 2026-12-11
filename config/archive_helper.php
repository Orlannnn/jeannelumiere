<?php
define('ARCHIVE_DIR', __DIR__ . '/../uploads/archive/');

function pastikanTabelArchive($conn) {
    try {
        mysqli_query($conn, "CREATE TABLE IF NOT EXISTS archive_design (
            id INT AUTO_INCREMENT PRIMARY KEY,
            customer_id INT NOT NULL,
            order_id INT NULL,
            judul VARCHAR(120) NULL,
            file VARCHAR(120) NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            KEY idx_customer (customer_id)
        )");
    } catch (Throwable $e) {}
}