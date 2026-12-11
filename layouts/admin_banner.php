<?php
// Banner bersama untuk semua halaman admin (sama seperti banner customer).
// Di halaman yang punya banner sendiri, isi $tanpa_banner = true; sebelum include admin_header.php
// Butuh: $judul, $aktif, $nama, $fotoAdmin (diset di admin_header.php)
if ($aktif === 'home') {
    $_bn_label = 'WELCOME BACK';
    $_bn_judul = $nama;
    $_bn_sub   = 'Admin Dashboard. Pantau customer, orderan, antrian dan ulasan dalam satu tempat.';
} else {
    $_bn_label = 'JEANNE LUMIÈRE';
    $_bn_judul = $judul;
    $_bn_sub   = 'Hai, ' . $nama . '! Kelola customer, orderan, dan antrian tokomu.';
}
?>
<style>
  /* ===== Banner admin (sama dengan banner customer) ===== */
  .hero{position:relative;overflow:hidden;color:#fff;border-radius:32px;padding:34px 26px;min-height:210px;margin-bottom:16px;display:flex;flex-direction:column;justify-content:center;
        background:linear-gradient(120deg,#c4b2f0 0%,#a58be0 50%,#9276d6 100%);
        box-shadow:0 12px 28px rgba(132,102,196,.35)}
  .hero small{display:block;color:#fff;font-size:12px;text-transform:uppercase;font-weight:800;letter-spacing:1px;opacity:.85}
  .hero h2{margin:8px 0 6px;font-size:30px;line-height:1.15;color:#fff}
  .hero p{margin:0;font-size:14px;line-height:1.5;color:#fff;max-width:65%}
  .hero > *:not(.hb):not(.hero-foto){position:relative;z-index:2}
  .hero h2,.hero p,.hero small{text-shadow:0 1px 8px rgba(70,40,130,.35)}
  .hero .btns{display:flex;gap:10px;flex-wrap:wrap;margin-top:18px}
  .hero .btn{display:inline-block;padding:11px 22px;border-radius:999px;font-size:14px;font-weight:800;text-decoration:none;
             background:#fff;color:#7a5bc0;box-shadow:0 4px 10px rgba(60,30,120,.2)}
  .hero .btn.garis{background:transparent;border:2px solid #fff;color:#fff;box-shadow:none;padding:9px 20px}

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
  @media(max-width:480px){.hero{padding:26px 18px;min-height:190px}.hero h2{font-size:25px}.hero p{font-size:13px}}
</style>
<?php if (empty($tanpa_banner)): ?>
<section class="hero">
  <?php if ($fotoAdmin): ?>
    <div class="hero-foto" style="background-image:url('<?= e($fotoAdmin) ?>')"></div>
  <?php endif; ?>
  <span class="hb b1"></span><span class="hb b2"></span><span class="hb b3"></span><span class="hb b4"></span><span class="hb b5"></span>
  <small><?= e($_bn_label) ?></small>
  <h2><?= e($_bn_judul) ?></h2>
  <p><?= e($_bn_sub) ?></p>
  <div class="btns">
    <a class="btn" href="data_orderan.php">Lihat Orderan</a>
    <a class="btn garis" href="data_antrian.php">Data Antrian</a>
  </div>
</section>
<?php endif; ?>
