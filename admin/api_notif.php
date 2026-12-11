<?php
include __DIR__ . "/../config/koneksi.php";
require_once __DIR__ . "/../config/stamp_helper.php";

if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit;
}
pastikanTabelStamp($conn);
header('Content-Type: application/json');

if (isset($_POST['baca'])) {
    mysqli_query($conn, "UPDATE notifikasi SET is_read = 1");
    echo json_encode(['ok' => true]);
    exit;
}

$jumlah = (int)mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM notifikasi WHERE is_read = 0"))[0];
$menunggu = (int)mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM orders WHERE status = 'menunggu'"))[0];

$list = [];
$q = mysqli_query($conn, "SELECT pesan, link, is_read, created_at FROM notifikasi ORDER BY id DESC LIMIT 8");
while ($q && ($r = mysqli_fetch_assoc($q))) {
    $list[] = [
        'pesan'   => $r['pesan'],
        'link'    => $r['link'],
        'is_read' => (int)$r['is_read'],
        'waktu'   => date('d M H:i', strtotime($r['created_at'])),
    ];
}
echo json_encode(['jumlah' => $jumlah, 'menunggu' => $menunggu, 'list' => $list]);