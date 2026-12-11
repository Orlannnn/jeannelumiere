<?php
$judul = 'Benefit Class';
require __DIR__ . '/partials/header.php';
require_once __DIR__ . '/../config/customer_helper.php';
pastikanTabelCustomer($conn);

$urlFoto = '../uploads/benefit/';
$ikon  = ['watermark' => '💧', 'design' => '🎨'];
$warna = ['watermark' => '#cfe2f8', 'design' => '#fcd3e3'];

$kelas = [];
$q = mysqli_query($conn, "SELECT id, kode, nama, harga FROM benefit_class ORDER BY FIELD(kode,'watermark','design')");
while ($q && ($r = mysqli_fetch_assoc($q))) {
    $r['teks'] = []; $r['foto'] = [];
    $i = mysqli_query($conn, "SELECT tipe, isi, keterangan FROM benefit_item WHERE class_id=" . (int)$r['id'] . " ORDER BY id ASC");
    while ($i && ($it = mysqli_fetch_assoc($i))) {
        if ($it['tipe'] === 'foto') $r['foto'][] = $it; else $r['teks'][] = $it;
    }
    $kelas[] = $r;
}
?>
<style>
  .bc-wrap{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:14px;color:#3b2a66}
  .bc-card{border-radius:24px;padding:20px;border:1px solid rgba(255,255,255,.7)}
  .bc-card h3{margin:8px 0 2px;font-size:19px}
  .bc-harga{font-size:26px;font-weight:800;color:#6a4fb3;margin-bottom:12px}
  .bc-card ul{list-style:none;margin:0 0 12px;padding:0;display:flex;flex-direction:column;gap:8px}
  .bc-card li{background:rgba(255,255,255,.7);border-radius:12px;padding:9px 12px;font-size:13px}
  .bc-card li::before{content:"✔ ";color:#5cbf8f;font-weight:800}
  .bc-foto{display:grid;grid-template-columns:repeat(auto-fill,minmax(110px,1fr));gap:8px}
  .bc-foto figure{margin:0;background:#fff;border-radius:14px;overflow:hidden}
  .bc-foto img{width:100%;aspect-ratio:1;object-fit:cover;display:block}
  .bc-foto figcaption{font-size:11px;padding:6px 8px;color:#7a6a9c}
  .bc-kosong{font-size:12px;color:#7a6a9c}
</style>

<div class="bc-wrap">
  <?php foreach ($kelas as $c): ?>
    <div class="bc-card" style="background:<?= $warna[$c['kode']] ?? '#dcd0f5' ?>">
      <div style="font-size:30px"><?= $ikon[$c['kode']] ?? '🏆' ?></div>
      <h3><?= e($c['nama']) ?></h3>
      <div class="bc-harga">Rp <?= number_format((int)$c['harga'], 0, ',', '.') ?></div>

      <?php if ($c['teks']): ?>
        <ul><?php foreach ($c['teks'] as $t): ?><li><?= e($t['isi']) ?></li><?php endforeach; ?></ul>
      <?php endif; ?>

      <?php if ($c['foto']): ?>
        <div class="bc-foto">
          <?php foreach ($c['foto'] as $f): ?>
            <figure>
              <img src="<?= e($urlFoto . $f['isi']) ?>" alt="">
              <?php if ($f['keterangan']): ?><figcaption><?= e($f['keterangan']) ?></figcaption><?php endif; ?>
            </figure>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if (!$c['teks'] && !$c['foto']): ?><div class="bc-kosong">Benefit belum ditambahkan.</div><?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>