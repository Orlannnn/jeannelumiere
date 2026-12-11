<?php
$judul = 'Antrian';
require __DIR__ . '/partials/header.php';

$res = mysqli_query($conn, "SELECT o.*, p.nama AS nama_produk,
  (SELECT COUNT(*) FROM orders x WHERE x.status NOT IN ('selesai','ditolak') AND x.id < o.id) AS di_depan
  FROM orders o LEFT JOIN produk p ON p.id = o.produk_id
  WHERE o.customer_id = $cid ORDER BY o.id DESC");
?>
<div class="stack">
<?php if ($res && mysqli_num_rows($res)): while ($o = mysqli_fetch_assoc($res)): ?>
  <div class="card">
    <div class="row"><b>#<?= (int)$o['id'] ?> <?= e($o['nama_produk'] ?? 'Produk') ?></b><span class="pill <?= e(strtolower($o['status'])) ?>"><?= e(ucfirst($o['status'])) ?></span></div>
    <div class="row"><span>Jumlah</span><span><?= (int)$o['jumlah'] ?></span></div>
    <div class="row"><span>Total</span><span><?= rp($o['total']) ?></span></div>
    <?php if (!in_array(strtolower($o['status']), ['selesai','ditolak'])): ?>
      <div class="row"><span>Antrian di depanmu</span><b><?= (int)$o['di_depan'] ?> pesanan</b></div>
      <?php if (empty($o['bukti_bayar'])): ?><a class="btn ungu" style="margin-top:8px" href="payment.php?id=<?= (int)$o['id'] ?>">Bayar sekarang</a><?php endif; ?>
    <?php endif; ?>
  </div>
<?php endwhile; else: ?>
  <div class="card"><p>Kamu belum punya pesanan.</p></div>
<?php endif; ?>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
