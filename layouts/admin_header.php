<?php
include __DIR__ . "/../config/koneksi.php";
require_once __DIR__ . "/../config/stamp_helper.php";

// Hanya admin/owner yang boleh masuk
if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function jumlah($conn, $sql){
    $r = mysqli_query($conn, $sql);
    return (int)mysqli_fetch_row($r)[0];
}

// Tabel stamp & notifikasi (dibuat otomatis kalau belum ada)
pastikanTabelStamp($conn);

// Status 'ditunda' untuk antrian (ditambahkan otomatis ke kolom status kalau belum ada)
$ditundaOk = true;
try {
    $kol = mysqli_fetch_assoc(mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE 'status'"));
    if ($kol && stripos($kol['Type'], 'enum(') === 0 && strpos($kol['Type'], "'ditunda'") === false) {
        $tipeBaru = substr($kol['Type'], 0, -1) . ",'ditunda')";
        $nul = ($kol['Null'] === 'NO') ? 'NOT NULL' : 'NULL';
        $def = ($kol['Default'] !== null) ? " DEFAULT '" . mysqli_real_escape_string($conn, $kol['Default']) . "'" : '';
        mysqli_query($conn, "ALTER TABLE orders MODIFY COLUMN status $tipeBaru $nul$def");
    }
} catch (Throwable $e) { $ditundaOk = false; }

$judul = $judul ?? 'Dashboard';
$aktif = $aktif ?? 'home';

$menu = [
  'home'     => ['Dashboard',     'home.php',          '🖥️'],
  'customer' => ['Data Customer', 'data_customer.php', '👥'],
  'orderan'  => ['Data Orderan',  'data_orderan.php',  '🧾'],
  'produk'   => ['Data Produk',   'data_produk.php',   '🛍️'],
  'tema'     => ['Data Tema',     'data_tema.php',     '🎨'],
  'ulasan'   => ['Data Ulasan',   'data_ulasan.php',   '😊'],
  'antrian'  => ['Data Antrian',  'data_antrian.php',  '⏳'],
  'archive'  => ['Data Archive',  'data_archive.php',  '🗂️'],
  'recap'    => ['Recap Bulanan', 'recap_bulanan.php', '📅'],
  'benefit'  => ['Benefit Class', 'data_benefit.php',  '🏆'],
  'stamp'    => ['Stamp',         'stamp.php',         '🎟️'],
  'payment'  => ['Payment',       'data_payment.php',  '💳'],
  'snk'      => ['Data SNK',      'data_snk.php',      '📜'],
  'profile'  => ['Edit Profile',  'edit_profile.php',  '✏️'],
  'logout'   => ['Log Out',       '../logout.php',     '🚪'],
];

$nama = $_SESSION['nama'] ?? 'Owner';
$inisial = function_exists('mb_substr') ? mb_strtoupper(mb_substr($nama, 0, 1)) : strtoupper(substr($nama, 0, 1));
$fotoAdmin = null;
foreach (['jpg','png','webp'] as $x) {
    $f = __DIR__ . '/../uploads/avatar/' . (int)($_SESSION['id'] ?? 0) . '.' . $x;
    if (is_file($f)) { $fotoAdmin = '../uploads/avatar/' . (int)($_SESSION['id'] ?? 0) . '.' . $x . '?v=' . filemtime($f); break; }
}
// Lonceng = notifikasi stamp belum dibaca + orderan menunggu konfirmasi
$notifBaru = jumlah($conn, "SELECT COUNT(*) FROM notifikasi WHERE is_read = 0");
$notifMenunggu = jumlah($conn, "SELECT COUNT(*) FROM orders WHERE status = 'menunggu'");
$notif = $notifBaru + $notifMenunggu;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> - Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/admin.css">

<style>
  /* ===== Tema pastel (layout ala Lunar Bloom, warna ala halaman utama) ===== */
  :root{
    --t-lav:#dccff6; --t-lav2:#9b7fd6; --t-lav3:#bdaaf0;
    --t-pink:#fcd5e5; --t-yel:#fdebb9; --t-mint:#cdeadb;
    --t-ink:#3d2a66; --t-muted:#7a6a9c;
  }
  body{
    background:linear-gradient(160deg,#fbe3ee 0%,#e9e3fa 45%,#fdf1da 100%) fixed;
    color:var(--t-ink);
  }

  /* Sidebar */
  .sidebar{
    background:#fff;
    border-radius:26px;
    box-shadow:0 10px 28px rgba(155,127,214,.18);
  }
  .brand{ padding:6px 12px 14px; font-weight:800; font-size:17px; letter-spacing:.04em; line-height:1; }
  .brand span:first-child{ color:var(--t-lav2); }
  .brand span:last-child{ color:#e58fb6; display:block; margin-top:2px; }

  .sidebar nav a{
    color:var(--t-muted);
    border-radius:16px;
    font-weight:700;
    transition:background .2s, color .2s, transform .2s;
  }
  .sidebar nav a:hover{ background:#f6f1fd; color:var(--t-ink); transform:translateX(2px); }
  .sidebar nav a.on{
    background:linear-gradient(135deg,var(--t-lav3),var(--t-lav2));
    color:#fff;
    box-shadow:0 6px 14px rgba(155,127,214,.35);
  }
  .sidebar nav a.out{ margin-top:14px; position:relative; }
  .sidebar nav a.out::before{
    content:""; position:absolute; left:10px; right:10px; top:-8px;
    border-top:1px solid #eee7f9;
  }

  /* Topbar */
  .topbar{
    background:transparent !important;
    box-shadow:none !important;
    display:flex; align-items:center; flex-wrap:wrap; gap:10px;
  }
  .topbar .ttl{ flex:1; min-width:120px; }
  .topbar .bc{ color:var(--t-muted); }
  .topbar h1{ color:var(--t-ink); }
  .burger{
    background:#fff; border:0; border-radius:14px; color:var(--t-lav2);
    box-shadow:0 4px 12px rgba(155,127,214,.2);
  }
  .tsearch{
    order:5; flex:1 1 100%;
    display:flex; align-items:center; gap:8px;
    background:#fff; border-radius:16px; padding:10px 14px;
    box-shadow:0 4px 14px rgba(155,127,214,.15);
  }
  .tsearch input{
    border:0; outline:0; background:transparent; width:100%;
    font:inherit; font-size:13px; color:var(--t-ink);
  }
  .bellwrap{ position:relative; flex:none; }
  .bell{
    position:relative; width:42px; height:42px; border-radius:14px;
    display:grid; place-items:center; flex:none; text-decoration:none; cursor:pointer;
    background:linear-gradient(135deg,#f5c6dd,var(--t-lav3));
    box-shadow:0 4px 12px rgba(155,127,214,.3);
  }
  .bell b{
    position:absolute; top:-5px; right:-5px; min-width:18px; height:18px; padding:0 4px;
    border-radius:99px; background:#e5527f; color:#fff; font-size:10px;
    display:grid; place-items:center; border:2px solid #fff;
  }
  .bell b[hidden]{ display:none; }
  .bellbox{
    display:none; position:absolute; top:calc(100% + 10px); right:0; width:290px; max-width:80vw;
    background:#fff; border-radius:18px; padding:10px; z-index:200;
    box-shadow:0 14px 32px rgba(155,127,214,.32);
  }
  .bellbox.open{ display:block; }
  .bellbox h4{ margin:2px 6px 8px; font-size:13px; color:var(--t-ink); }
  .bellbox a{
    display:block; padding:10px 12px; margin-bottom:6px; border-radius:12px; font-size:12px; line-height:1.4;
    color:var(--t-ink); text-decoration:none; background:#faf7ff; overflow-wrap:anywhere;
  }
  .bellbox a.baru{ background:#fff0f5; border-left:4px solid #f08cb0; font-weight:700; }
  .bellbox a small{ display:block; color:var(--t-muted); font-weight:500; margin-top:2px; }
  .bellbox a.menunggu{ background:#fdebb9; color:#8a6410; font-weight:800; text-align:center; }
  .bellbox .kosong{ padding:14px 8px; text-align:center; font-size:12px; color:var(--t-muted); }
  .tava{
    width:42px; height:42px; border-radius:50%; border:0; flex:none; cursor:pointer;
    background:linear-gradient(135deg,#bdaaf0,#9b7fd6); color:#fff; font:inherit; font-weight:800;
    box-shadow:0 4px 12px rgba(155,127,214,.35);
  }
  .tava,.rp-ava{overflow:hidden;padding:0}
  .tava img,.rp-ava img{width:100%;height:100%;object-fit:cover;display:block}
  @media (min-width:700px){
    .tsearch{ order:0; flex:0 1 340px; }
  }
  @media (min-width:1100px){ .tava{ display:none; } }
</style>
</head>
<body>

<div class="ov" id="ov"></div>

<aside class="sidebar" id="sidebar">
  <div class="brand"><span>JEANNE</span><span>LUMIÈRE</span></div>

  <nav>
    <?php foreach ($menu as $k => $m): ?>
      <a href="<?= $m[1] ?>" class="<?= $k === $aktif ? 'on' : '' ?> <?= $k === 'logout' ? 'out' : '' ?>"
         <?= $k === 'logout' ? 'onclick="return confirm(\'Yakin ingin keluar?\')"' : '' ?>>
        <span class="i"><?= $m[2] ?></span><?= e($m[0]) ?>
      </a>
    <?php endforeach; ?>
  </nav>
</aside>

<?php include __DIR__ . "/chat_panel.php"; ?>

<div class="main">
  <div class="topbar">
    <button class="burger" id="burger" aria-label="Menu">☰</button>
    <div class="ttl">
      <div class="bc">Pages / <?= e($judul) ?></div>
      <h1><?= e($judul) ?></h1>
    </div>

    <div class="bellwrap">
      <a class="bell" href="#" id="bell" title="Notifikasi">🔔<b id="bellB" <?= $notif > 0 ? '' : 'hidden' ?>><?= $notif ?></b></a>
      <div class="bellbox" id="bellBox"><div class="kosong">Memuat...</div></div>
    </div>

    <button type="button" class="tava" onclick="document.getElementById('rp').classList.add('open')" aria-label="Profil"><?php if ($fotoAdmin): ?><img src="<?= e($fotoAdmin) ?>" alt=""><?php else: ?><?= e($inisial) ?><?php endif; ?></button>
    <label class="tsearch">🔍 <input type="text" placeholder="Search here..."></label>
  </div>

<script>
(function(){
  var bell = document.getElementById('bell');
  var badge = document.getElementById('bellB');
  var box = document.getElementById('bellBox');
  if (!bell) return;

  function isi(d){
    var total = d.jumlah + d.menunggu;
    badge.textContent = total;
    badge.hidden = total <= 0;

    box.innerHTML = '';
    var h = document.createElement('h4'); h.textContent = 'Notifikasi'; box.appendChild(h);

    if (d.menunggu > 0) {
      var m = document.createElement('a');
      m.className = 'menunggu'; m.href = 'data_orderan.php';
      m.textContent = d.menunggu + ' orderan menunggu konfirmasi';
      box.appendChild(m);
    }
    d.list.forEach(function(n){
      var a = document.createElement('a');
      a.href = n.link || '#';
      if (n.is_read === 0) a.className = 'baru';
      a.textContent = n.pesan;
      var s = document.createElement('small'); s.textContent = n.waktu;
      a.appendChild(s);
      box.appendChild(a);
    });
    if (!d.list.length && d.menunggu <= 0) {
      var k = document.createElement('div'); k.className = 'kosong'; k.textContent = 'Belum ada notifikasi';
      box.appendChild(k);
    }
  }

  function cek(){
    fetch('api_notif.php', {cache:'no-store'})
      .then(function(r){ return r.json(); })
      .then(isi)
      .catch(function(){});
  }

  bell.addEventListener('click', function(ev){
    ev.preventDefault();
    var buka = !box.classList.contains('open');
    box.classList.toggle('open', buka);
    if (buka) {
      var fd = new FormData(); fd.append('baca', '1');
      fetch('api_notif.php', {method:'POST', body:fd}).then(function(){
        setTimeout(cek, 4000); // titik merah hilang setelah dropdown dilihat
      });
    }
  });
  document.addEventListener('click', function(ev){
    if (!ev.target.closest('.bellwrap')) box.classList.remove('open');
  });

  cek();
  setInterval(cek, 10000);
})();
</script>

<?php include __DIR__ . "/admin_banner.php"; ?>