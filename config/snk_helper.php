<?php
function pastikanTabelSnk($conn) {
    try {
        mysqli_query($conn, "CREATE TABLE IF NOT EXISTS snk (
            id INT AUTO_INCREMENT PRIMARY KEY,
            urutan INT NOT NULL DEFAULT 0,
            isi TEXT NOT NULL,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");
    } catch (Throwable $e) {}
}