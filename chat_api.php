<?php
include __DIR__ . "/config/koneksi.php";
header('Content-Type: application/json; charset=utf-8');

$role = $_SESSION['role'] ?? '';
$uid  = (int)($_SESSION['user_id'] ?? 0);
if (!in_array($role, ['admin', 'customer'], true)) {
    http_response_code(403);
    echo '{"error":"login dulu"}';
    exit;
}

$aksi = $_POST['aksi'] ?? '';
$oid  = (int)($_POST['order_id'] ?? 0);

function out($d){ echo json_encode($d); exit; }

// customer hanya boleh akses orderannya sendiri
function cek_order($conn, $role, $uid, $oid){
    if ($role === 'admin') {
        $s = $conn->prepare("SELECT id FROM orders WHERE id=?");
        $s->bind_param('i', $oid);
    } else {
        $s = $conn->prepare("SELECT id FROM orders WHERE id=? AND user_id=?");
        $s->bind_param('ii', $oid, $uid);
    }
    $s->execute();
    return (bool)$s->get_result()->fetch_row();
}

function ambil($conn, $oid){
    $s = $conn->prepare("SELECT id,pengirim,tipe,pesan,foto,DATE_FORMAT(dibuat,'%H:%i') AS jam FROM chat WHERE order_id=? ORDER BY id");
    $s->bind_param('i', $oid);
    $s->execute();
    return $s->get_result()->fetch_all(MYSQLI_ASSOC);
}

// tanya = nunggu jawaban Ya/Tidak | revisi = customer jawab Ya, nunggu dia ngetik
// tunggu = revisi sudah dikirim   | selesai = customer jawab Tidak
function hitung_state($pesan){
    $st = 'kosong';
    foreach ($pesan as $m) {
        if ($m['tipe'] === 'foto') $st = 'tanya';
        elseif ($m['tipe'] === 'jawaban') $st = ($m['pesan'] === 'ya') ? 'revisi' : 'selesai';
        elseif ($m['pengirim'] === 'customer' && $st === 'revisi') $st = 'tunggu';
    }
    return $st;
}

function tambah($conn, $oid, $pengirim, $tipe, $pesan, $foto = null){
    $s = $conn->prepare("INSERT INTO chat (order_id,pengirim,tipe,pesan,foto) VALUES (?,?,?,?,?)");
    $s->bind_param('issss', $oid, $pengirim, $tipe, $pesan, $foto);
    $s->execute();
}

// daftar chat + jumlah pesan belum dibaca (admin)
if ($aksi === 'list' && $role === 'admin') {
    $r = mysqli_query($conn, "SELECT o.id, u.nama,
        (SELECT COUNT(*) FROM chat c WHERE c.order_id=o.id AND c.pengirim='customer' AND c.dibaca=0) AS baru
        FROM orders o JOIN users u ON u.id=o.user_id
        ORDER BY baru DESC, o.id DESC LIMIT 30");
    out(mysqli_fetch_all($r, MYSQLI_ASSOC));
}

if (!$oid || !cek_order($conn, $role, $uid, $oid)) out(['error' => 'tidak ada akses']);

if ($aksi === 'get') {
    $lawan = $role === 'admin' ? 'customer' : 'admin';
    $s = $conn->prepare("UPDATE chat SET dibaca=1 WHERE order_id=? AND pengirim=?");
    $s->bind_param('is', $oid, $lawan);
    $s->execute();
    $p = ambil($conn, $oid);
    out(['pesan' => $p, 'state' => hitung_state($p)]);
}

if ($aksi === 'kirim_foto' && $role === 'admin') {
    $f = $_FILES['foto'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK) out(['error' => 'upload gagal']);
    if ($f['size'] > 5 * 1024 * 1024) out(['error' => 'maksimal 5MB']);
    $info = @getimagesize($f['tmp_name']);
    $ext  = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
    if (!$ext) out(['error' => 'harus jpg/png/webp']);
    $dir = __DIR__ . '/uploads/chat';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $nama = bin2hex(random_bytes(8)) . '.' . $ext;
    move_uploaded_file($f['tmp_name'], "$dir/$nama");
    tambah($conn, $oid, 'admin', 'foto', 'Ada revisi ga?', 'uploads/chat/' . $nama);
    out(['ok' => 1]);
}

if ($aksi === 'jawab' && $role === 'customer') {
    if (hitung_state(ambil($conn, $oid)) !== 'tanya') out(['error' => 'tidak ada pertanyaan']);
    $j = ($_POST['jawab'] ?? '') === 'ya' ? 'ya' : 'tidak';
    tambah($conn, $oid, 'customer', 'jawaban', $j);
    out(['ok' => 1]);
}

if ($aksi === 'kirim_teks') {
    $t = trim($_POST['teks'] ?? '');
    if ($t === '' || mb_strlen($t) > 500) out(['error' => 'pesan kosong / terlalu panjang']);
    if ($role === 'customer' && hitung_state(ambil($conn, $oid)) !== 'revisi') out(['error' => 'belum waktunya']);
    tambah($conn, $oid, $role, 'teks', $t);
    out(['ok' => 1]);
}

out(['error' => 'aksi tidak dikenal']);