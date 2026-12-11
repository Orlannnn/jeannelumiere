<?php
require_once __DIR__ . '/../config/koneksi.php';
header('Content-Type: application/json');
mysqli_report(MYSQLI_REPORT_OFF);

if (($_SESSION['role'] ?? '') !== 'admin') { echo json_encode(['error' => 'bukan admin']); exit; }

// Foto disimpan di kolom pesan dengan penanda [foto]namafile.jpg
const FOTO_TAG = '[foto]';
const FOTO_DIR = __DIR__ . '/../uploads/chat/';
const FOTO_URL = '../uploads/chat/'; // dipakai dari folder admin/ dan customer/

function ke_pesan_json($pesan) {
    if (strpos($pesan, FOTO_TAG) === 0) {
        $f = basename(substr($pesan, strlen(FOTO_TAG)));
        return ['pesan' => '', 'foto' => FOTO_URL . $f];
    }
    return ['pesan' => $pesan, 'foto' => ''];
}

$aksi = $_POST['aksi'] ?? '';

if ($aksi === 'list') {
    $sql = "SELECT u.id, u.nama,
              (SELECT pesan FROM chat_pesan WHERE customer_id=u.id ORDER BY id DESC LIMIT 1) AS terakhir,
              (SELECT MAX(id) FROM chat_pesan WHERE customer_id=u.id) AS mid,
              (SELECT COUNT(*) FROM chat_pesan WHERE customer_id=u.id AND pengirim='customer' AND dibaca=0) AS baru
            FROM users u WHERE u.role='customer'";
    $res = mysqli_query($conn, $sql);
    if (!$res) { echo json_encode(['error' => 'SQL: ' . mysqli_error($conn)]); exit; }
    $out = [];
    while ($r = mysqli_fetch_assoc($res)) {
        $terakhir = (string)$r['terakhir'];
        if (strpos($terakhir, FOTO_TAG) === 0) $terakhir = '📷 Foto';
        $out[] = [
            'id' => (int)$r['id'], 'nama' => $r['nama'],
            'terakhir' => $terakhir, 'mid' => (int)$r['mid'], 'baru' => (int)$r['baru']
        ];
    }
    usort($out, function($a, $b){ return $b['mid'] - $a['mid']; });
    echo json_encode(['list' => $out]); exit;
}

if ($aksi === 'get') {
    $cid = (int)($_POST['customer_id'] ?? 0);
    mysqli_query($conn, "UPDATE chat_pesan SET dibaca=1 WHERE customer_id=$cid AND pengirim='customer'");
    $res = mysqli_query($conn, "SELECT pengirim, pesan, dibuat FROM chat_pesan WHERE customer_id=$cid ORDER BY id ASC");
    if (!$res) { echo json_encode(['error' => 'SQL: ' . mysqli_error($conn)]); exit; }
    $out = [];
    while ($r = mysqli_fetch_assoc($res)) {
        $p = ke_pesan_json($r['pesan']);
        $out[] = ['dari' => $r['pengirim'], 'pesan' => $p['pesan'], 'foto' => $p['foto'], 'jam' => date('H:i', strtotime($r['dibuat']))];
    }
    echo json_encode(['pesan' => $out]); exit;
}

if ($aksi === 'kirim') {
    $cid  = (int)($_POST['customer_id'] ?? 0);
    $teks = substr(trim($_POST['teks'] ?? ''), 0, 500);
    if (!$cid || $teks === '') { echo json_encode(['error' => 'pesan kosong']); exit; }
    // teks biasa tidak boleh meniru penanda foto
    if (strpos($teks, FOTO_TAG) === 0) $teks = ' ' . $teks;
    $t  = mysqli_real_escape_string($conn, $teks);
    $ok = mysqli_query($conn, "INSERT INTO chat_pesan (customer_id, pengirim, pesan) VALUES ($cid, 'admin', '$t')");
    if (!$ok) { echo json_encode(['error' => 'SQL: ' . mysqli_error($conn)]); exit; }
    echo json_encode(['ok' => true]); exit;
}

if ($aksi === 'kirim_foto') {
    $cid = (int)($_POST['customer_id'] ?? 0);
    if (!$cid) { echo json_encode(['error' => 'customer tidak valid']); exit; }
    if (empty($_FILES['foto']) || $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['error' => 'upload gagal (kode ' . ($_FILES['foto']['error'] ?? '?') . ')']); exit;
    }
    $f = $_FILES['foto'];
    if ($f['size'] > 3 * 1024 * 1024) { echo json_encode(['error' => 'foto maksimal 3 MB']); exit; }
    $info = @getimagesize($f['tmp_name']);
    $ekstensi = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    if (!$info || !isset($ekstensi[$info['mime']])) { echo json_encode(['error' => 'file harus jpg/png/webp/gif']); exit; }
    if (!is_dir(FOTO_DIR) && !mkdir(FOTO_DIR, 0775, true)) { echo json_encode(['error' => 'folder uploads/chat gagal dibuat']); exit; }
    $nama = bin2hex(random_bytes(8)) . '.' . $ekstensi[$info['mime']];
    if (!move_uploaded_file($f['tmp_name'], FOTO_DIR . $nama)) { echo json_encode(['error' => 'gagal menyimpan file']); exit; }
    $t  = mysqli_real_escape_string($conn, FOTO_TAG . $nama);
    $ok = mysqli_query($conn, "INSERT INTO chat_pesan (customer_id, pengirim, pesan) VALUES ($cid, 'admin', '$t')");
    if (!$ok) { echo json_encode(['error' => 'SQL: ' . mysqli_error($conn)]); exit; }
    echo json_encode(['ok' => true]); exit;
}

echo json_encode(['error' => 'aksi tidak dikenal']);
