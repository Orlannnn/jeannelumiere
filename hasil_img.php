<?php
// Taruh di folder ROOT project (sejajar dengan folder customer & admin).
// Melayani gambar dari database: hasil_img.php?id=123
require __DIR__ . '/config/koneksi.php'; // file koneksi database ($conn)

$id = (int)($_GET['id'] ?? 0);
$st = mysqli_prepare($conn, "SELECT mime, gambar FROM produk_hasil WHERE id=?");
mysqli_stmt_bind_param($st, 'i', $id);
mysqli_stmt_execute($st);
mysqli_stmt_store_result($st);
mysqli_stmt_bind_result($st, $mime, $img);
if (!mysqli_stmt_fetch($st)) { http_response_code(404); exit; }

header('Content-Type: ' . $mime);
header('Content-Length: ' . strlen($img));
header('Cache-Control: public, max-age=31536000, immutable');
echo $img;
