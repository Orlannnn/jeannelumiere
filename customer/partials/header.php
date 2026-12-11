<?php
require_once __DIR__ . '/../../config/koneksi.php'; // pastikan variabel koneksinya $conn

$cid = 0;
foreach (['customer_id','user_id','id','users_id','id_user','uid'] as $k) {
    if (!empty($_SESSION[$k])) { $cid = (int)$_SESSION[$k]; break; }
}
if (!$cid) {
    if (!empty($_SESSION['role'])) { // sudah login tapi nama session id belum cocok
        die('Session id user tidak ketemu. Nama session yang ada: ' . implode(', ', array_keys($_SESSION)) . '. Kirim tulisan ini ke Claude.');
    }
    header('Location: ../login.php'); exit;
}

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rp($n){ return 'Rp ' . number_format((int)$n, 0, ',', '.'); }

// Foto profil: ambil dari uploads/avatar/{id}.ext, kalau belum ada pakai default
function avatar_url($id){
    foreach (['jpg','png','webp'] as $x) {
        $f = __DIR__ . '/../../uploads/avatar/' . $id . '.' . $x;
        if (is_file($f)) return '../uploads/avatar/' . $id . '.' . $x . '?v=' . filemtime($f);
    }
    return '../assets/img/profile.png';
}

// Status toko
$toko_open = false;
$q = mysqli_query($conn, "SELECT nilai FROM pengaturan_toko WHERE nama='status_toko'");
if ($q && ($r = mysqli_fetch_assoc($q))) { $toko_open = ($r['nilai'] === 'open'); }

// Promo yang berlaku hari ini (diskon terbesar)
$promo = null;
$q = mysqli_query($conn, "SELECT * FROM promo WHERE aktif=1 AND CURDATE() BETWEEN tanggal_mulai AND tanggal_selesai ORDER BY diskon_persen DESC LIMIT 1");
if ($q) { $promo = mysqli_fetch_assoc($q) ?: null; }
$diskon = $promo ? (int)$promo['diskon_persen'] : 0;
function harga_promo($h, $d){ return (int)round($h * (100 - $d) / 100); }

// Notifikasi (isi nanti dari query status order)
$notif_count = 0;

$page = basename($_SERVER['PHP_SELF'], '.php');
$menu = [
  'home'          => '🏠 Beranda',
  'produk'        => '🛍️ Lihat Produk',
  'order'         => '🧾 Format Order',
  'payment'       => '💳 Payment',
  'antrian'       => '⏳ Antrian',
  'benefit_class' => '🏆 Benefit Class',
  'recap'         => '📆 Recap Calendar',
  'stamp'         => '🎟️ Stamp',
  'ulasan'        => '⭐ Rating & Ulasan',
  'archive'       => '🗂️ Archive',
  'snk'           => '📜 SNK',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul ?? 'Customer') ?> - Jeanne Lumière</title>
<link rel="stylesheet" href="../assets/css/customer.css">
</head>
<body>
<aside class="sidebar">
  <div class="brand">JEANNE<br>LUMIÈRE</div>
  <?php foreach ($menu as $f => $label): ?>
    <a class="nav <?= $page === $f ? 'on' : '' ?>" href="<?= $f ?>.php"><?= $label ?></a>
  <?php endforeach; ?>
  <hr>
  <a class="nav" href="../logout.php">🚪 Log Out</a>
</aside>
<?php include __DIR__ . "/profile_panel.php"; ?>
<main class="main">
  <div class="topbar">
    <div>
      <div class="crumb">Pages / <?= e($judul ?? '') ?></div>
      <h1><?= e($judul ?? '') ?></h1>
    </div>
    <div class="topbar-right">
      <a class="icon-btn" href="antrian.php" title="Notifikasi">
        🔔
        <?php if ($notif_count > 0): ?><span class="notif-badge"><?= (int)$notif_count ?></span><?php endif; ?>
      </a>
      <button type="button" class="avatar" id="rpOpen" aria-label="Profil">
        <img src="<?= e(avatar_url($cid)) ?>" alt="Profile">
      </button>
      <form class="search-box" action="produk.php" method="get">
        <span>🔍</span>
        <input type="text" name="q" placeholder="Cari produk...">
      </form>
    </div>
  </div>
<?php require __DIR__ . '/banner.php'; ?>