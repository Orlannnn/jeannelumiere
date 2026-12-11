<?php
require_once __DIR__ . '/../config/koneksi.php';
header('Content-Type: application/json');
mysqli_report(MYSQLI_REPORT_OFF);

$cid = 0;
foreach (['customer_id','user_id','id','users_id','id_user','uid'] as $k) {
    if (!empty($_SESSION[$k])) { $cid = (int)$_SESSION[$k]; break; }
}
if (!$cid) { echo json_encode(['error' => 'belum login']); exit; }

// Foto dari admin disimpan di kolom pesan dengan penanda [foto]namafile.jpg
const FOTO_TAG = '[foto]';
const FOTO_URL = '../uploads/chat/'; // relatif dari folder customer/

$aksi = $_POST['aksi'] ?? '';

if ($aksi === 'kirim') {
    $teks = trim($_POST['teks'] ?? '');
    $teks = substr($teks, 0, 500);
    if ($teks === '') { echo json_encode(['error' => 'pesan kosong']); exit; }
    // customer tidak boleh meniru penanda foto
    if (strpos($teks, FOTO_TAG) === 0) $teks = ' ' . $teks;
    $t = mysqli_real_escape_string($conn, $teks);
    $ok = mysqli_query($conn, "INSERT INTO chat_pesan (customer_id, pengirim, pesan) VALUES ($cid, 'customer', '$t')");
    if (!$ok) { echo json_encode(['error' => 'SQL: ' . mysqli_error($conn)]); exit; }
    echo json_encode(['ok' => true]); exit;
}

if ($aksi === 'get') {
    mysqli_query($conn, "UPDATE chat_pesan SET dibaca=1 WHERE customer_id=$cid AND pengirim='admin'");
    $res = mysqli_query($conn, "SELECT pengirim, pesan, dibuat FROM chat_pesan WHERE customer_id=$cid ORDER BY id ASC");
    if (!$res) { echo json_encode(['error' => 'SQL: ' . mysqli_error($conn)]); exit; }
    $out = [];
    while ($r = mysqli_fetch_assoc($res)) {
        $pesan = $r['pesan']; $foto = '';
        if ($r['pengirim'] === 'admin' && strpos($pesan, FOTO_TAG) === 0) {
            $foto  = FOTO_URL . basename(substr($pesan, strlen(FOTO_TAG)));
            $pesan = '';
        }
        $out[] = ['dari' => $r['pengirim'], 'pesan' => $pesan, 'foto' => $foto, 'jam' => date('H:i', strtotime($r['dibuat']))];
    }
    echo json_encode(['pesan' => $out]); exit;
}

echo json_encode(['error' => 'aksi tidak dikenal']);
