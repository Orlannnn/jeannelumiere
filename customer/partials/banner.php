<?php
// Banner bersama untuk semua halaman customer.
// Di halaman yang punya banner sendiri (beranda, profile), isi $tanpa_banner = true; sebelum require header.php
$_bn_foto = function_exists('avatar_url') ? avatar_url((int)($_SESSION['id'] ?? 0)) : '';
$_bn_nama = $_SESSION['nama'] ?? 'Customer';
$_bn_judul = $judul ?? '';
?>
<style>
  /* ===== Banner (dipakai semua halaman) ===== */
  .hero{position:relative;overflow:hidden;color:#fff;
        background:linear-gradient(120deg,#c4b2f0 0%,#a58be0 50%,#9276d6 100%)!important;
        box-shadow:0 12px 28px rgba(132,102,196,.35)}
  .hero::before,.hero::after{display:none!important}
  .hero small{color:#fff!important;font-weight:800;letter-spacing:1px;opacity:.85}
  .hero h2,.hero p{color:#fff!important}
  .hero > *:not(.hb):not(.hero-foto){position:relative;z-index:2}
  .hero h2,.hero p,.hero small{text-shadow:0 1px 8px rgba(70,40,130,.35)}
  .hero .btn{background:#fff;color:#7a5bc0;box-shadow:0 4px 10px rgba(60,30,120,.2)}
  .hero .btn.garis{background:transparent;border:2px solid #fff;color:#fff;box-shadow:none}
  .hero .promo-chip{background:rgba(255,255,255,.25)!important;color:#fff!important}

  /* Foto profil di kanan banner, memudar ke kiri & agak transparan */
  .hero-foto{position:absolute;top:0;right:0;bottom:0;width:60%;z-index:0;pointer-events:none;
        background-size:cover;background-position:center 25%;background-repeat:no-repeat;
        opacity:.5;
        -webkit-mask-image:linear-gradient(to right,transparent 0%,#000 65%);
                mask-image:linear-gradient(to right,transparent 0%,#000 65%)}

  .hb{position:absolute;z-index:1;border-radius:50%;pointer-events:none;animation:hbFloat 7s ease-in-out infinite}
  .hb.b1{width:130px;height:130px;top:-40px;right:30px;background:rgba(245,166,205,.6)}
  .hb.b2{width:64px;height:64px;bottom:-18px;right:42%;background:rgba(255,224,130,.85);animation-delay:-2s}
  .hb.b3{width:90px;height:90px;bottom:-30px;right:-20px;background:rgba(150,200,250,.7);animation-delay:-4s}
  .hb.b4{width:46px;height:46px;top:16px;right:38%;background:rgba(150,225,190,.8);animation-delay:-1s}
  .hb.b5{width:70px;height:70px;top:40%;right:12%;border:5px solid rgba(255,255,255,.7);animation-delay:-3s}
  @keyframes hbFloat{0%,100%{transform:translateY(0) scale(1)}50%{transform:translateY(-14px) scale(1.07)}}

</style>
<?php if (empty($tanpa_banner)): ?>
<section class="hero">
  <?php if ($_bn_foto): ?>
    <div class="hero-foto" style="background-image:url('<?= htmlspecialchars($_bn_foto, ENT_QUOTES) ?>')"></div>
  <?php endif; ?>
  <span class="hb b1"></span><span class="hb b2"></span><span class="hb b3"></span><span class="hb b4"></span><span class="hb b5"></span>
  <small>JEANNE LUMIÈRE</small>
  <h2><?= htmlspecialchars($_bn_judul, ENT_QUOTES) ?></h2>
  <p>Hai, <?= htmlspecialchars($_bn_nama, ENT_QUOTES) ?>! Yuk pilih produk dan buat pesananmu.</p>
  <div class="btns">
    <a class="btn" href="produk.php">Lihat Produk</a>
    <a class="btn garis <?= !empty($toko_open) ? '' : 'off' ?>" href="order.php">Buat Order</a>
  </div>
</section>
<?php endif; ?>
