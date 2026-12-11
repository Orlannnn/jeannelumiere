<?php
$judul = 'Syarat & Ketentuan';
require __DIR__ . '/partials/header.php';
require_once __DIR__ . '/../config/customer_helper.php';
require_once __DIR__ . '/../config/snk_helper.php';
pastikanTabelSnk($conn);

$list = [];
$q = mysqli_query($conn, "SELECT isi, updated_at FROM snk ORDER BY urutan ASC, id ASC");
while ($q && ($r = mysqli_fetch_assoc($q))) $list[] = $r;

$terakhir = '';
foreach ($list as $r) { if ($r['updated_at'] > $terakhir) $terakhir = $r['updated_at']; }
?>
<style>
  .sn{color:#3b2a66;display:flex;flex-direction:column;gap:12px}
  .sn-head{background:#fff;border-radius:22px;padding:18px;box-shadow:0 6px 16px rgba(155,127,214,.12)}
  .sn-head h3{margin:0 0 4px;font-size:17px}
  .sn-head p{margin:0;font-size:12px;color:#7a6a9c;line-height:1.6}
  .sn-item{display:flex;gap:12px;align-items:flex-start;background:#fff;border-radius:18px;padding:14px 16px;box-shadow:0 6px 16px rgba(155,127,214,.1)}
  .sn-no{flex:none;width:30px;height:30px;border-radius:50%;background:linear-gradient(135deg,#b9a2ea,#9a7fd6);color:#fff;display:grid;place-items:center;font-weight:800;font-size:13px}
  .sn-isi{flex:1;min-width:0;font-size:13px;line-height:1.7;overflow-wrap:anywhere;white-space:pre-line;padding-top:4px}
  .sn-kosong{padding:28px;text-align:center;font-size:13px;color:#7a6a9c;background:#fff;border-radius:18px}
</style>

<div class="sn">
  <div class="sn-head">
    <h3>📜 Peraturan Order</h3>
    <p>
      Baca dulu sebelum membuat orderan ya. Dengan order di Jeanne Lumière, kamu dianggap sudah membaca dan menyetujui peraturan di bawah ini.
      <?= $terakhir !== '' ? '<br>Terakhir diperbarui: ' . e(tglId($terakhir)) : '' ?>
    </p>
  </div>

  <?php foreach ($list as $i => $r): ?>
    <div class="sn-item">
      <div class="sn-no"><?= $i + 1 ?></div>
      <div class="sn-isi"><?= e($r['isi']) ?></div>
    </div>
  <?php endforeach; ?>

  <?php if (!$list): ?><div class="sn-kosong">Peraturan order belum ditambahkan.</div><?php endif; ?>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>