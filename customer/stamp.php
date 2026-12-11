<?php
$judul = 'Stamp';
require __DIR__ . '/partials/header.php';
require_once __DIR__ . '/../config/customer_helper.php';
pastikanTabelCustomer($conn);
$cid = (int)($_SESSION['id'] ?? 0);

$saldo = saldoStamp($conn, $cid);
$kurang = max(0, STAMP_TARGET - $saldo);

$riwayat = [];
$q = mysqli_query($conn, "SELECT sl.created_at, o.id, o.total FROM stamp_log sl JOIN orders o ON o.id = sl.order_id
    WHERE sl.customer_id=$cid ORDER BY sl.id DESC LIMIT 10");
while ($q && ($r = mysqli_fetch_assoc($q))) $riwayat[] = $r;

$klaim = [];
$q = mysqli_query($conn, "SELECT r.created_at, p.nama FROM stamp_redeem r JOIN produk p ON p.id = r.produk_id
    WHERE r.customer_id=$cid ORDER BY r.id DESC LIMIT 10");
while ($q && ($r = mysqli_fetch_assoc($q))) $klaim[] = $r;
?>
<style>
  .sp{color:#3b2a66;display:flex;flex-direction:column;gap:14px}
  .sp-box{background:#fff;border-radius:22px;padding:18px;box-shadow:0 6px 16px rgba(155,127,214,.12)}
  .sp-box h3{margin:0 0 6px;font-size:16px}
  .sp-note{font-size:12px;color:#7a6a9c;margin:0 0 14px}
  .sp-slots{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;max-width:420px}
  .sp-slot{aspect-ratio:1;border-radius:18px;border:2px dashed #cfc2ef;display:grid;place-items:center;font-size:26px;color:#cfc2ef;background:#faf7ff}
  .sp-slot.isi{border:2px solid #9b7fd6;background:linear-gradient(135deg,#dccff6,#fcd5e5);color:#6a4fb3}
  .sp-row{display:flex;justify-content:space-between;gap:10px;padding:10px 12px;background:#faf7ff;border-radius:14px;font-size:13px;margin-bottom:8px}
  .sp-row small{color:#7a6a9c}
</style>

<div class="sp">
  <div class="sp-box">
    <h3>🎟️ Kartu Stampmu: <?= $saldo ?> / <?= STAMP_TARGET ?></h3>
    <p class="sp-note">
      Setiap order di atas Rp <?= number_format(STAMP_MIN_TOTAL, 0, ',', '.') ?> dapat 1 stamp.
      Kumpulkan <?= STAMP_TARGET ?> stamp untuk 1 produk gratis.
      <?= $kurang > 0 ? "Kurang $kurang stamp lagi." : 'Stampmu sudah penuh. Hubungi admin untuk klaim produk gratis!' ?>
    </p>
    <div class="sp-slots">
      <?php for ($i = 1; $i <= STAMP_TARGET; $i++): ?>
        <div class="sp-slot <?= $i <= $saldo ? 'isi' : '' ?>"><?= $i <= $saldo ? '★' : $i ?></div>
      <?php endfor; ?>
    </div>
  </div>

  <div class="sp-box">
    <h3>Riwayat stamp</h3>
    <?php foreach ($riwayat as $r): ?>
      <div class="sp-row"><span>Order #<?= (int)$r['id'] ?> · <?= rp((int)$r['total']) ?></span><small><?= e(tglId($r['created_at'])) ?></small></div>
    <?php endforeach; ?>
    <?php if (!$riwayat): ?><p class="sp-note">Belum ada stamp.</p><?php endif; ?>
  </div>

  <?php if ($klaim): ?>
  <div class="sp-box">
    <h3>Produk gratis yang sudah kamu klaim</h3>
    <?php foreach ($klaim as $r): ?>
      <div class="sp-row"><span><?= e($r['nama']) ?></span><small><?= e(tglId($r['created_at'])) ?></small></div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>