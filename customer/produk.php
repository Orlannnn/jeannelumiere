<?php
$judul = 'Lihat Produk';
require __DIR__ . '/partials/header.php';
$res = mysqli_query($conn, "SELECT * FROM produk ORDER BY id DESC");

$produk = [];
if ($res) { while ($p = mysqli_fetch_assoc($res)) { $produk[] = $p; } }

// ===== PROMO HARI INI dari admin (harga promo per produk aktif hanya saat promo ada) =====
date_default_timezone_set('Asia/Jakarta');
$promo_admin = '';
$pr_admin = [];
$qpa = mysqli_query($conn, "SELECT nama, nilai FROM pengaturan_toko WHERE nama IN ('promo_teks','promo_tanggal')");
while ($qpa && ($rpa = mysqli_fetch_assoc($qpa))) { $pr_admin[$rpa['nama']] = $rpa['nilai']; }
if (($pr_admin['promo_tanggal'] ?? '') === date('Y-m-d')) { $promo_admin = trim($pr_admin['promo_teks'] ?? ''); }

// ===== BEST SELLER =====
$best = [];
foreach ($produk as $p) { if (!empty($p['best_seller'])) $best[(int)$p['id']] = true; }
if (!$best) {
  try {
    $q = mysqli_query($conn, "SELECT produk_id, COUNT(*) c FROM orders WHERE status<>'ditolak' GROUP BY produk_id ORDER BY c DESC LIMIT 1");
    if ($q && ($r = mysqli_fetch_assoc($q)) && (int)$r['c'] > 0) { $best[(int)$r['produk_id']] = true; }
  } catch (Throwable $e) { /* abaikan */ }
}

// ===== HASIL / CONTOH DESIGN per produk (gambar disimpan di database) =====
// tabel: produk_hasil (id, produk_id, mime, gambar) -> gambar dilayani oleh ../hasil_img.php
$hasil = [];
try {
  $qh = mysqli_query($conn, "SELECT id, produk_id FROM produk_hasil ORDER BY id DESC");
  if ($qh) { while ($h = mysqli_fetch_assoc($qh)) { $hasil[(int)$h['produk_id']][] = '../hasil_img.php?id=' . (int)$h['id']; } }
} catch (Throwable $e) { /* tabel belum dibuat: section hasil otomatis tersembunyi */ }

// data untuk JavaScript
$data = [];
foreach ($produk as $p) {
  // harga promo per produk (kalau ada promo hari ini) lebih diutamakan daripada diskon umum
  $hp = ($promo_admin !== '' && !empty($p['harga_promo']) && (int)$p['harga_promo'] < (int)$p['harga']) ? (int)$p['harga_promo'] : 0;
  if ($hp) {
    $harga = $hp;
    $asli  = rp($p['harga']);
  } elseif ($diskon) {
    $harga = harga_promo($p['harga'], $diskon);
    $asli  = rp($p['harga']);
  } else {
    $harga = $p['harga'];
    $asli  = '';
  }
  $data[] = [
    'id'    => (int)$p['id'],
    'nama'  => (string)$p['nama'],
    'desk'  => (string)($p['deskripsi'] ?? ''),
    'harga' => rp($harga),
    'asli'  => $asli,
    'foto'  => !empty($p['foto']) ? '../assets/img/' . rawurlencode($p['foto']) : '',
    'best'  => isset($best[(int)$p['id']]),
    'hasil' => $hasil[(int)$p['id']] ?? [],
  ];
}
?>
<style>
  /* ===== LIST (memanjang ke bawah) ===== */
  .pl-list{display:flex;flex-direction:column;gap:10px}
  .pl-row{display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:20px;background:#fff;color:#2e2150;
          text-decoration:none;box-shadow:0 6px 16px rgba(155,127,214,.12);transition:transform .15s,box-shadow .15s}
  .pl-row:active,.pl-row:hover{transform:translateY(-2px);box-shadow:0 10px 22px rgba(155,127,214,.22)}
  .pl-thumb{flex:none;width:54px;height:54px;border-radius:16px;background:#dcd0f5 center/cover no-repeat;
            display:flex;align-items:center;justify-content:center;font-size:24px}
  .pl-info{flex:1;min-width:0}
  .pl-nama{font-weight:800;font-size:15px;overflow-wrap:anywhere}
  .pl-badge{display:inline-block;margin-top:4px;padding:3px 10px;border-radius:999px;font-size:10px;font-weight:800;
            letter-spacing:.4px;background:#ffe9b5;color:#8a5a00}
  .pl-harga{flex:none;text-align:right;font-weight:800;font-size:14px;color:#7a5bc0}
  .pl-harga s{display:block;font-size:11px;font-weight:600;color:#a59bc0}

  /* ===== DETAIL ===== */
  #view-detail{display:none}
  body.mode-detail #view-detail{display:block}
  body.mode-detail #view-list{display:none}
  body.mode-detail .hero:not(.pl-hero){display:none}

  .pl-back{display:inline-flex;align-items:center;gap:6px;margin:0 0 12px;padding:8px 14px;border-radius:999px;
           background:#fff;color:#7a5bc0;font-weight:800;font-size:12px;text-decoration:none;box-shadow:0 4px 10px rgba(155,127,214,.15)}
  .hero.pl-hero{border-radius:44px;padding:24px 26px;min-height:170px;margin-bottom:18px}
  .pl-hero .pl-b{display:inline-block;margin:6px 0 0;padding:3px 10px;border-radius:999px;font-size:10px;font-weight:800;
                 background:#ffe9b5;color:#8a5a00;text-shadow:none}
  .pl-hero h2{margin:6px 0 4px;font-size:clamp(20px,6vw,30px)}
  .pl-hero .pl-dh{font-size:clamp(18px,5vw,24px);font-weight:800;margin:0 0 6px}
  .pl-hero .pl-dh s{font-size:12px;font-weight:600;opacity:.75;margin-right:8px}
  .pl-hero p{margin:0 0 12px;font-size:12px;line-height:1.5;max-width:70%}

  .pl-sec{margin:4px 0 10px;font-size:15px;font-weight:800;color:#3b2a66}

  /* ===== LAYOUT: hasil desain (kiri) + info lainnya (kanan) ===== */
  .pl-body{display:grid;grid-template-columns:1fr;gap:18px;align-items:start}
  @media(min-width:560px){.pl-body{grid-template-columns:minmax(0,1fr) 210px}}
  .pl-main{min-width:0}

  /* ===== HASIL / CONTOH DESIGN (ukuran asli, geser pelan ke kiri) ===== */
  .pl-resw{margin-bottom:6px}
  .pl-res{overflow:hidden;padding:4px 2px 12px}
  .pl-track{display:flex;align-items:flex-start;width:max-content}
  .pl-track.run{animation:plslide var(--dur,20s) linear infinite}
  .pl-res:hover .pl-track,.pl-res:active .pl-track{animation-play-state:paused}
  @keyframes plslide{from{transform:translateX(0)}to{transform:translateX(-50%)}}
  .pl-rcard{flex:none;display:block;line-height:0;margin:0 12px 12px 0}
  .pl-rcard img{display:block;height:150px;width:auto;max-width:none;border-radius:16px;box-shadow:0 6px 14px rgba(46,33,80,.15)}
  .pl-res.open{overflow:visible}
  .pl-res.open .pl-track{width:auto;flex-wrap:wrap;animation:none;transform:none}
  .pl-res.open .pl-rcard img{max-width:100%}
  .pl-res.open .pl-clone{display:none}
  @media(prefers-reduced-motion:reduce){
    .pl-res{overflow-x:auto}
    .pl-track.run{animation:none}
    .pl-clone{display:none}
  }
  .pl-resbtn{display:block;width:100%;padding:12px;border:2.5px solid #2e2150;border-radius:999px;background:#ffe9b5;color:#2e2150;
             font-family:inherit;font-weight:800;font-size:14px;cursor:pointer}

  .pl-side{display:flex;flex-direction:column;gap:8px}
  .pl-pill{display:block;padding:11px 16px;border-radius:999px;font-weight:800;font-size:13px;text-decoration:none;color:#3b2a66;text-align:center}
  .pl-pill.p1{background:#dcd0f5}.pl-pill.p2{background:#fcd3e3}.pl-pill.p3{background:#ffe9b5}.pl-pill.p4{background:#cfeadb}.pl-pill.p5{background:#cfe2f8}
  .pl-all{display:block;margin-top:18px;padding:13px;border-radius:999px;text-align:center;font-weight:800;text-decoration:none;color:#fff;
          background:linear-gradient(135deg,#c4b2f0,#8466c4);box-shadow:0 6px 14px rgba(132,102,196,.3)}
</style>

<!-- ================= TAMPILAN LIST ================= -->
<div id="view-list">
  <?php if (!$toko_open): ?><div class="alert info">Toko lagi tutup. Produk bisa dilihat, tapi belum bisa dipesan.</div><?php endif; ?>
  <?php if ($promo_admin !== ''): ?><div class="alert ok">🎉 <?= e($promo_admin) ?></div><?php endif; ?>
  <?php if ($promo): ?><div class="alert ok">🎉 <?= e($promo['judul']) ?>: diskon <?= $diskon ?>% untuk semua produk hari ini.</div><?php endif; ?>

  <div class="pl-list">
  <?php if ($data): foreach ($data as $d): ?>
    <a class="pl-row" href="#p<?= (int)$d['id'] ?>">
      <div class="pl-thumb" <?= $d['foto'] ? 'style="background-image:url(\'' . e($d['foto']) . '\')"' : '' ?>><?= $d['foto'] ? '' : '🛍️' ?></div>
      <div class="pl-info">
        <div class="pl-nama"><?= e($d['nama']) ?></div>
        <?php if ($d['best']): ?><span class="pl-badge">⭐ BEST SELLER</span><?php endif; ?>
      </div>
      <div class="pl-harga"><?php if ($d['asli']): ?><s><?= e($d['asli']) ?></s><?php endif; ?><?= e($d['harga']) ?></div>
    </a>
  <?php endforeach; else: ?>
    <div class="card"><p>Belum ada produk.</p></div>
  <?php endif; ?>
  </div>
</div>

<!-- ================= TAMPILAN DETAIL ================= -->
<div id="view-detail">
  <a class="pl-back" href="#">← Semua Produk</a>

  <!-- BANNER: nama produk, harga, deskripsi -->
  <section class="hero pl-hero">
    <div class="hero-foto" id="d-foto"></div>
    <span class="hb b1"></span><span class="hb b2"></span><span class="hb b3"></span><span class="hb b4"></span><span class="hb b5"></span>
    <small>PRODUK</small><br>
    <span class="pl-b" id="d-best" style="display:none">⭐ BEST SELLER</span>
    <h2 id="d-nama"></h2>
    <div class="pl-dh"><s id="d-asli"></s><span id="d-harga"></span></div>
    <p id="d-desk"></p>
    <div class="btns"><a class="btn" id="d-pesan" href="order.php">Pesan</a></div>
  </section>

  <!-- KIRI: hasil desain | KANAN: info lainnya -->
  <div class="pl-body">
    <div class="pl-main">
      <div class="pl-resw" id="d-resw" style="display:none">
        <div class="pl-sec">Hasil desain…</div>
        <div class="pl-res" id="d-res"><div class="pl-track" id="d-track"></div></div>
        <button type="button" class="pl-resbtn" id="d-resbtn">Lihat Semua Hasil</button>
      </div>
    </div>
    <div class="pl-side">
      <div class="pl-sec">Info lainnya</div>
      <a class="pl-pill p4" href="kalkulator.php">🧮 Kalkulator</a>
      <a class="pl-pill p2" href="tema.php">🎨 Daftar Tema</a>
      <a class="pl-pill p3" href="snk.php">📜 Syarat &amp; Ketentuan</a>
      <a class="pl-pill p5" href="payment.php">💳 Payment</a>
    </div>
  </div>

  <a class="pl-all" href="#">Lihat Semua Produk</a>
</div>

<script>
(function(){
  var TOKO_OPEN = <?= $toko_open ? 'true' : 'false' ?>;
  var P = <?= json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  var byId = {}; P.forEach(function(p){ byId[p.id] = p; });
  function $(id){ return document.getElementById(id); }

  var SPEED = 35; // kecepatan geser (px per detik), makin kecil makin pelan

  // aktifkan animasi geser kalau foto lebih lebar dari kotaknya
  function marquee(){
    var box = $('d-res'), track = $('d-track');
    // bersihkan kondisi sebelumnya
    track.classList.remove('run');
    Array.prototype.slice.call(track.querySelectorAll('.pl-clone')).forEach(function(n){ n.remove(); });
    if (box.classList.contains('open')) return;
    var w = track.offsetWidth;
    if (!w || w <= box.clientWidth) return;     // muat semua, tidak perlu geser
    // gandakan isi supaya loop mulus
    Array.prototype.slice.call(track.children).forEach(function(n){
      var c = n.cloneNode(true); c.classList.add('pl-clone');
      c.setAttribute('aria-hidden', 'true'); c.tabIndex = -1;
      track.appendChild(c);
    });
    track.style.setProperty('--dur', Math.max(8, w / SPEED) + 's');
    track.classList.add('run');
  }

  // tombol "Lihat Semua Hasil": ganti geser otomatis <-> grid
  $('d-resbtn').addEventListener('click', function(){
    var open = $('d-res').classList.toggle('open');
    this.textContent = open ? 'Tutup' : 'Lihat Semua Hasil';
    marquee();
  });

  window.addEventListener('resize', function(){
    if (document.body.classList.contains('mode-detail')) marquee();
  });

  function render(p){
    $('d-nama').textContent  = p.nama;
    $('d-desk').textContent  = p.desk;
    $('d-desk').style.display = p.desk ? '' : 'none';
    $('d-harga').textContent = p.harga;
    $('d-asli').textContent  = p.asli;
    $('d-asli').style.display = p.asli ? '' : 'none';
    $('d-best').style.display = p.best ? '' : 'none';
    $('d-foto').style.backgroundImage = p.foto ? 'url("' + p.foto + '")' : 'none';

    var b = $('d-pesan');
    b.href = TOKO_OPEN ? 'order.php?produk=' + p.id : '#p' + p.id;
    b.textContent = TOKO_OPEN ? 'Pesan' : 'Toko tutup';
    b.className = 'btn' + (TOKO_OPEN ? '' : ' off');

    // hasil / contoh design
    var track = $('d-track'); track.innerHTML = ''; track.classList.remove('run');
    $('d-res').classList.remove('open');
    $('d-resbtn').textContent = 'Lihat Semua Hasil';
    $('d-resw').style.display = p.hasil.length ? '' : 'none';
    $('d-resbtn').style.display = p.hasil.length > 2 ? '' : 'none';

    var pending = p.hasil.length;
    function done(){ if (--pending <= 0) setTimeout(marquee, 50); }
    p.hasil.forEach(function(src){
      var a = document.createElement('a'); a.className = 'pl-rcard';
      a.href = src; a.target = '_blank'; a.rel = 'noopener';
      var im = document.createElement('img'); im.alt = 'Hasil desain';
      im.addEventListener('load', done); im.addEventListener('error', done);
      im.src = src;
      a.appendChild(im);
      track.appendChild(a);
    });
  }

  function route(){
    var m = location.hash.match(/^#p(\d+)$/);
    var p = m ? byId[parseInt(m[1], 10)] : null;
    if (p) { render(p); document.body.classList.add('mode-detail'); }
    else   { document.body.classList.remove('mode-detail'); }
    window.scrollTo(0, 0);
    var sc = document.querySelector('.main, main, .content'); if (sc) sc.scrollTop = 0;
  }
  window.addEventListener('hashchange', route);
  route();
})();
</script>
<?php require __DIR__ . '/partials/footer.php'; ?>
