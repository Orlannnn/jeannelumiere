<?php
include "config/koneksi.php";
$login     = isset($_SESSION['role']);
$dashboard = (($_SESSION['role'] ?? '') === 'admin') ? 'admin/home.php' : 'customer/home.php';
$keOrder   = $login ? $dashboard : 'register.php';

// ====== EDIT IDENTITASMU DI SINI (isi lagi dengan data aslimu) ======
$me = [
  'foto'     => 'assets/img/profile.png',
  'nama'     => 'Jeanne Lumière',
  'role'     => 'Graphic Designer',
  'wa'       => '6285750332438',   // format 62 tanpa 0 / +
  'ig'       => 'jeannelumiere_',     // tanpa @
  'telegram' => 'mtthwj_ex',     // tanpa @
  'facebook' => 'Jeanne Lumiere',
];
// ====================================================================

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
$inisial = function_exists('mb_substr') ? mb_strtoupper(mb_substr($me['nama'], 0, 1)) : strtoupper(substr($me['nama'], 0, 1));

// Nama customer disamarkan: "Budi Santoso" -> "Budi S."
function samarNama($n){
    $p = preg_split('/\s+/', trim((string)$n));
    $a = $p[0] ?? 'Customer';
    if (!empty($p[1])) {
        $a .= ' ' . (function_exists('mb_substr') ? mb_strtoupper(mb_substr($p[1], 0, 1)) : strtoupper(substr($p[1], 0, 1))) . '.';
    }
    return $a;
}
function bintang($n){
    $n = max(0, min(5, (int)$n));
    return str_repeat('★', $n) . '<span class="off">' . str_repeat('★', 5 - $n) . '</span>';
}

// Ulasan: yang tampil bergantian = rating 4-5 yang ada komentarnya. Rata-rata dihitung dari SEMUA ulasan.
$ulasan = []; $jml = 0; $rata = 0;
try {
    $q = mysqli_query($conn, "
        SELECT u.rating, u.komentar, c.nama, p.nama AS produk
        FROM ulasan u
        JOIN users c  ON c.id = u.customer_id
        JOIN orders o ON o.id = u.order_id
        JOIN produk p ON p.id = o.produk_id
        WHERE u.rating >= 4 AND u.komentar IS NOT NULL AND u.komentar <> ''
        ORDER BY u.created_at DESC, u.id DESC
        LIMIT 10
    ");
    while ($r = mysqli_fetch_assoc($q)) $ulasan[] = $r;

    $s = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS n, AVG(rating) AS r FROM ulasan"));
    $jml  = (int)$s['n'];
    $rata = $jml ? round((float)$s['r'], 1) : 0;
} catch (Throwable $ex) { /* tabel ulasan belum ada: abaikan */ }

$layanan = ['icon store','payment','testimony','banner','pricelist','watermark','sticker','catalogue','etc'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Jeanne Lumière</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@600;700&family=Nunito:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/landing.css">
</head>
<body id="top">

<header>
  <a href="#top" class="brand"><span class="mark">✦</span> Jeanne Lumière</a>
  <nav>
    <a href="#top" class="on">Home</a>
    <a href="#layanan">Layanan</a>
    <a href="#ulasan">Ulasan</a>
    <a href="#kontak">Kontak</a>
  </nav>
  <div class="acts">
    <?php if ($login): ?>
      <a href="<?= $dashboard ?>" class="pill fill">Dashboard</a>
    <?php else: ?>
      <a href="login.php" class="pill line">Login</a>
      <a href="register.php" class="pill fill">Sign in</a>
    <?php endif; ?>
  </div>
</header>

<div class="wrap">

  <!-- ===== HERO ===== -->
  <section class="hero pop" style="--d:.1">
    <div class="bg"></div>

    <div class="slides">
      <div class="slide">
        <small>Welcome to my little space</small>
        <h1>Jeanne Lumière</h1>
        <p>Bringing your creative ideas to life with beautiful and thoughtful designs.</p>
        <a class="more" href="<?= $keOrder ?>">Order Now</a>
      </div>
      <div class="slide">
        <small>Butuh cepat?</small>
        <h1>Inrush Priority</h1>
        <p>Pilih Inrush atau Inrush Brutal supaya ordermu naik ke antrian paling atas.</p>
        <a class="more" href="#cara">Cara Order</a>
      </div>
      <div class="slide">
        <small>Trusted since 2025</small>
        <h1>Dikerjakan Detail</h1>
        <p>Hasil rapi, dan progres ordermu bisa dipantau langsung dari akun sampai selesai.</p>
        <a class="more" href="#ulasan">Lihat Ulasan</a>
      </div>
    </div>

    <div class="dots"><i></i><i></i><i></i></div>

    <div class="char">
      <img src="assets/img/jeanne.png" alt="Karakter Jeanne Lumière" onerror="this.style.display='none'">
    </div>

    <button class="arrow" id="prev" aria-label="Sebelumnya">‹</button>
    <button class="arrow" id="next" aria-label="Berikutnya">›</button>
  </section>

  <!-- ===== KOLOM ===== -->
  <div class="cols">

    <!-- Kiri: kontak + cara order -->
    <div class="col">
      <div class="box pop" style="--d:.3" id="kontak">
        <div class="avarow">
          <div class="ava">
            <img src="<?= e($me['foto']) ?>" alt="<?= e($me['nama']) ?>" onerror="this.parentNode.textContent='<?= e($inisial) ?>'">
          </div>
          <div><b><?= e($me['nama']) ?></b><span><?= e($me['role']) ?></span></div>
        </div>
        <div class="chips">
          <a class="chip" target="_blank" rel="noopener" href="https://wa.me/<?= e($me['wa']) ?>" title="+<?= e($me['wa']) ?>">WhatsApp</a>
          <a class="chip" target="_blank" rel="noopener" href="https://instagram.com/<?= e($me['ig']) ?>" title="@<?= e($me['ig']) ?>">Instagram</a>
          <a class="chip" target="_blank" rel="noopener" href="https://t.me/<?= e($me['telegram']) ?>" title="@<?= e($me['telegram']) ?>">Telegram</a>
          <a class="chip" target="_blank" rel="noopener" href="https://facebook.com/<?= e($me['facebook']) ?>" title="<?= e($me['facebook']) ?>">Facebook</a>
        </div>
      </div>

      <div class="box pop" style="--d:.4" id="cara">
        <h3 class="ttl">How to order</h3>
        <ol class="steps">
          <li>Sign in lalu buat username dan password</li>
          <li>Login menggunakan username dan passowrd</li>
          <li>Lihat produk yang akan di order lalu jumlahkan harga produk</li>
          <li>Lakukan pembayaran di halaman payment</li>
          <li>Masuk ke halaman format order lalu isi format order dengan benar disertai bukti pembayaran</li>
          <li>Lihat antrian dan status beserta perkiraan orderanmu selesai</li>
        </ol>
      </div>
    </div>

    <!-- Kanan: layanan -->
    <div class="col">
      <div class="box pop" style="--d:.5" id="layanan">
        <h3 class="ttl">Layanan</h3>
        <ul class="tags">
          <?php foreach ($layanan as $l): ?>
            <li class="tag"><span>✦</span><?= e($l) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>

  </div>

  <!-- ===== ULASAN + RATING (memanjang) ===== -->
  <div class="box rev pop" style="--d:.6" id="ulasan">
    <div class="score">
      <b><?= $jml ? number_format($rata, 1) : '–' ?></b>
      <div class="stars"><?= bintang(round($rata)) ?></div>
      <span><?= $jml ?> ulasan</span>
    </div>

    <div class="rwrap">
      <h3 class="ttl">Kata Mereka ✦</h3>
      <?php if ($ulasan): ?>
        <div class="rslides">
          <?php foreach ($ulasan as $u): ?>
            <div class="rcard">
              <div class="stars"><?= bintang($u['rating']) ?></div>
              <p>“<?= e($u['komentar']) ?>”</p>
              <span>— <?= e(samarNama($u['nama'])) ?> · <?= e($u['produk']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="rdots">
          <?php foreach ($ulasan as $u): ?><i></i><?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="muted">Belum ada ulasan. Jadilah yang pertama memberi ulasan setelah ordermu selesai!</p>
      <?php endif; ?>
    </div>
  </div>

</div>

<footer>✦ <b>trusted since @2025</b> ✦</footer>

<script src="assets/js/landing.js"></script>
</body>
</html>