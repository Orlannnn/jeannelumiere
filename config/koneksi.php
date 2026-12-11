<?php
$conn = mysqli_connect(
    'sql304.infinityfree.com',   // hostname
    'if0_43669147',              // username
    '230707Jeanne',              // password
    'if0_43669147_jeanne',       // nama database
    3306
);

if (!$conn) {
    die('Koneksi database gagal: ' . mysqli_connect_error());
}

mysqli_set_charset($conn, 'utf8mb4');