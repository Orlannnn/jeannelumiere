<?php
require_once __DIR__ . '/config/koneksi.php';

// Foto character / bukti ultah dari tabel order_foto.
// Boleh dibuka admin, atau customer pemilik order.
// Tambahkan &dl=1 untuk mengunduh (masuk galeri/unduhan HP).
$oid   = (int)($_GET['order'] ?? 0);
$jenis = ($_GET['jenis'] ?? '') === 'ultah' ? 'ultah' : 'karakter';
$n     = max(0, (int)($_GET['n'] ?? 0));
$dl    = !empty($_GET['dl']);

$boleh_admin = (($_SESSION['role'] ?? '') === 'admin');
$cid = 0;
foreach (['customer_id','user_id','id','users_id','id_user','uid'] as $k) {
    if (!empty($_SESSION[$k])) { $cid = (int)$_SESSION[$k]; break; }
}
if (!$boleh_admin && !$cid) { http_response_code(403); exit; }

$sc = mysqli_prepare($conn, "SELECT customer_id FROM orders WHERE id=?");
mysqli_stmt_bind_param($sc, 'i', $oid);
mysqli_stmt_execute($sc);
$o = mysqli_fetch_assoc(mysqli_stmt_get_result($sc));
if (!$o || (!$boleh_admin && (int)$o['customer_id'] !== $cid)) {
    http_response_code(404); exit;
}

$st = mysqli_prepare($conn, "SELECT mime, data FROM order_foto WHERE order_id = ? AND jenis = ? LIMIT ?, 1");
mysqli_stmt_bind_param($st, 'isi', $oid, $jenis, $n);
mysqli_stmt_execute($st);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

if (!$row) { http_response_code(404); exit; }

header('Content-Type: ' . $row['mime']);
header('X-Content-Type-Options: nosniff');
if ($dl) {
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$row['mime']] ?? 'jpg';
    header('Content-Disposition: attachment; filename="order' . $oid . '-' . $jenis . '-' . ($n + 1) . '.' . $ext . '"');
} else {
    header('Cache-Control: private, max-age=3600');
}
echo $row['data'];
