<?php
require_once __DIR__ . '/config/koneksi.php';

$id = (int)($_GET['id'] ?? 0);
$boleh_admin = (($_SESSION['role'] ?? '') === 'admin');
$cid = 0;
foreach (['customer_id','user_id','id','users_id','id_user','uid'] as $k) {
    if (!empty($_SESSION[$k])) { $cid = (int)$_SESSION[$k]; break; }
}
if (!$boleh_admin && !$cid) { http_response_code(403); exit; }

$st = mysqli_prepare($conn, "SELECT bukti_data, bukti_mime, customer_id FROM orders WHERE id=?");
mysqli_stmt_bind_param($st, 'i', $id);
mysqli_stmt_execute($st);
$o = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

if (!$o || empty($o['bukti_data']) || (!$boleh_admin && (int)$o['customer_id'] !== $cid)) {
    http_response_code(404); exit;
}
header('Content-Type: ' . $o['bukti_mime']);
echo $o['bukti_data'];