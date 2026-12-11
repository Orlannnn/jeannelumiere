<?php
$judul = 'Beranda';
$tanpa_banner = true; // beranda pakai banner besar sendiri
require __DIR__ . '/partials/header.php';
require_once __DIR__ . '/../config/customer_helper.php';
pastikanTabelCustomer($conn);

$cid  = (int)($_SESSION['id'] ?? 0);
$nama = $_SESSION['nama'] ?? 'Customer';

// Foto profil customer (fungsi yang sama dengan halaman profile.php)
$foto_url = avatar_url($cid);
$aktif   = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM orders WHERE customer_id=$cid AND status NOT IN ('selesai','ditolak')"))[0];
$selesai = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM orders WHERE customer_id=$cid AND status='selesai'"))[0];

// Stamp, ulasan yang belum diisi, dan lama jadi customer
$saldoStamp  = saldoStamp($conn, $cid);
$belumUlasan = (int)mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM orders o WHERE o.customer_id=$cid AND o.status='selesai'
    AND NOT EXISTS (SELECT 1 FROM ulasan u WHERE u.order_id = o.id)"))[0];
$hariJeanne  = hariBersama($conn, $cid);
$sejak       = sejakTanggal($conn, $cid);

// Promo hari ini yang diisi admin di dashboard (hanya berlaku di hari yang sama)
date_default_timezone_set('Asia/Jakarta');
$promo_admin = '';
$pr_admin = [];
$qpa = mysqli_query($conn, "SELECT nama, nilai FROM pengaturan_toko WHERE nama IN ('promo_teks','promo_tanggal')");
while ($qpa && ($rpa = mysqli_fetch_assoc($qpa))) { $pr_admin[$rpa['nama']] = $rpa['nilai']; }
if (($pr_admin['promo_tanggal'] ?? '') === date('Y-m-d')) { $promo_admin = trim($pr_admin['promo_teks'] ?? ''); }
?>
<style>
  /* Kotak: warna pill landing, ungu paling banyak */
  .card.kotak{border:1px solid rgba(255,255,255,.7)}
  .card.kotak.k-l{background:#dcd0f5}   /* ungu */
  .card.kotak.k-p{background:#fcd3e3}   /* pink */
  .card.kotak.k-y{background:#ffe9b5}   /* kuning */
  .card.kotak.k-g{background:#cfeadb}   /* hijau */
  .card.kotak.k-b{background:#cfe2f8}   /* biru */
  .card.kotak .label{color:#3b2a66!important;font-weight:800}

  /* Ikon warna solid */
  .card.kotak .ico{color:#fff!important;border-radius:12px}
  .ico.c-ungu{background:#9b7fd6!important}
  .ico.c-pink{background:#f08cb0!important}
  .ico.c-kuning{background:#e8a838!important}
  .ico.c-hijau{background:#5cbf8f!important}
  .ico.c-biru{background:#6aa5e8!important}

  /* Kartu bawah */
  .status-toko.open{background:linear-gradient(135deg,#cfeadb,#e6f6ee)!important}
  .belanja-card{background:linear-gradient(135deg,#a58be0,#8466c4)!important;color:#fff!important}
  .belanja-card .label,.belanja-card .sub,.belanja-card .belanja-angka{color:#fff!important}
</style>
<section class="hero">
  <?php if ($foto_url): ?>
    <div class="hero-foto" style="background-image:url('<?= e($foto_url) ?>')"></div>
  <?php endif; ?>
  <span class="hb b1"></span><span class="hb b2"></span><span class="hb b3"></span><span class="hb b4"></span><span class="hb b5"></span>
  <small>SELAMAT DATANG</small>
  <h2>Hai, <?= e($nama) ?>!</h2>
  <p><?= $toko_open ? 'Toko lagi buka. Yuk pilih produk dan buat pesananmu.' : 'Toko lagi tutup, pesanan baru belum bisa dibuat. Kamu masih bisa lihat produk dan cek antrian.' ?></p>
  <?php if ($promo_admin !== ''): ?>
    <div class="promo-chip">🎉 <?= e($promo_admin) ?></div>
  <?php elseif ($promo): ?>
    <div class="promo-chip">🎉 <?= e($promo['judul']) ?>: diskon <?= $diskon ?>%
      <?php if ($promo['deskripsi']): ?><br><span style="font-weight:600;font-size:12px"><?= e($promo['deskripsi']) ?></span><?php endif; ?>
    </div>
  <?php else: ?>
    <div class="promo-chip kosong">Belum ada promo hari ini</div>
  <?php endif; ?>
  <div class="btns">
    <a class="btn" href="produk.php">Lihat Produk</a>
    <a class="btn garis <?= $toko_open ? '' : 'off' ?>" href="order.php">Buat Order</a>
  </div>
</section>

<div class="grid kotak-grid">
  <div class="card kotak k-l">
    <div class="ico c-ungu">⏰</div>
    <div class="label">PESANAN AKTIF</div>
    <div class="stat"><?= (int)$aktif ?></div>
  </div>
  <div class="card kotak k-g">
    <div class="ico c-hijau">✔</div>
    <div class="label">PESANAN SELESAI</div>
    <div class="stat"><?= (int)$selesai ?></div>
  </div>
  <a class="card kotak k-p" href="antrian.php">
    <div class="ico c-pink">⏳</div>
    <div class="label">CEK ANTRIAN</div>
    <div class="sub">Lihat posisi pesananmu</div>
  </a>
  <a class="card kotak k-l" href="snk.php">
    <div class="ico c-ungu">📜</div>
    <div class="label">SYARAT &amp; KETENTUAN</div>
    <div class="sub">Baca sebelum order</div>
  </a>

  <a class="card kotak k-y" href="benefit_class.php">
    <div class="ico c-kuning">🏆</div>
    <div class="label">BENEFIT CLASS</div>
    <div class="sub">Lihat harga &amp; benefit</div>
  </a>
  <a class="card kotak k-l" href="tema.php">
    <div class="ico c-ungu">🎨</div>
    <div class="label">DAFTAR TEMA</div>
    <div class="sub">Pilih tema favoritmu</div>
  </a>
  <a class="card kotak k-b" href="produk.php">
    <div class="ico c-biru">🛍️</div>
    <div class="label">DAFTAR PRODUK</div>
    <div class="sub">Lihat semua produk</div>
  </a>
  <a class="card kotak k-p" href="payment.php">
    <div class="ico c-pink">💳</div>
    <div class="label">PAYMENT</div>
    <div class="sub">Bayar &amp; kirim bukti</div>
  </a>

  <a class="card kotak k-g" href="recap.php">
    <div class="ico c-hijau">📆</div>
    <div class="label">RECAP CALENDAR</div>
    <div class="sub">Kalender &amp; riwayat orderanmu</div>
  </a>
  <a class="card kotak k-y" href="stamp.php">
    <div class="ico c-kuning">🎟️</div>
    <div class="label">STAMP</div>
    <div class="stat"><?= (int)$saldoStamp ?> / <?= STAMP_TARGET ?></div>
  </a>
  <a class="card kotak k-p" href="ulasan.php">
    <div class="ico c-pink">⭐</div>
    <div class="label">RATING &amp; ULASAN</div>
    <div class="sub"><?= $belumUlasan > 0 ? $belumUlasan . ' orderan belum kamu nilai' : 'Nilai orderanmu' ?></div>
  </a>
  <a class="card kotak k-b" href="archive.php">
    <div class="ico c-biru">🗂️</div>
    <div class="label">ARCHIVE</div>
    <div class="sub">Arsip semua orderan</div>
  </a>
</div>

<div class="bottom-row">
  <div class="status-toko <?= $toko_open ? 'open' : 'close' ?>">
    <div class="status-dot"></div>
    <div class="status-label"><?= $toko_open ? 'OPEN' : 'CLOSE' ?></div>
    <div class="status-text"><?= $toko_open ? 'Order now!' : 'See you next time!' ?></div>
  </div>

  <div class="belanja-card">
    <div class="ico c-ungu">💜</div>
    <div class="label">DAYS WITH JEANNE</div>
    <div class="belanja-angka"><?= number_format($hariJeanne, 0, ',', '.') ?> days</div>
    <div class="sub"><?= $sejak !== '' ? 'sejak ' . e($sejak) : 'customer Jeanne' ?></div>
  </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>