<?php
ob_start();
$judul = "Stamp";
$aktif = "stamp";
include __DIR__ . "/../layouts/admin_header.php";
require_once __DIR__ . "/../config/stamp_helper.php";

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

// Klaim produk gratis
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['klaim'])) {
    if (hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $cid = (int)$_POST['customer_id'];
        $pid = (int)$_POST['produk_id'];
        if (saldoStamp($conn, $cid) >= STAMP_TARGET) {
            $t = STAMP_TARGET;
            $s = mysqli_prepare($conn, "INSERT INTO stamp_redeem (customer_id, produk_id, stamp_dipakai) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($s, 'iii', $cid, $pid, $t);
            mysqli_stmt_execute($s);
        }
    }
    header('Location: stamp.php');
    exit;
}

$produkList = [];
$qp = mysqli_query($conn, "SELECT id, nama FROM produk ORDER BY nama");
while ($qp && ($r = mysqli_fetch_assoc($qp))) $produkList[] = $r;

$qc = mysqli_query($conn, "SELECT id, nama FROM users WHERE role = 'customer' ORDER BY nama");
?>
<style>
  .stp { background:#fff; border-radius:22px; padding:16px; box-shadow:0 6px 16px rgba(155,127,214,.12); color:#3d2a66; }
  .stp table { width:100%; border-collapse:collapse; }
  .stp th, .stp td { padding:12px 10px; text-align:left; border-bottom:1px solid #f0eafb; font-size:14px; }
  .stp .bar { height:8px; border-radius:99px; background:#ece4fb; overflow:hidden; margin-top:6px; min-width:120px; }
  .stp .bar i { display:block; height:100%; background:#9b7fd6; }
  .stp select, .stp button { font:inherit; padding:8px 10px; border-radius:12px; border:2px solid #ece4fb; }
  .stp button { background:#cdeadb; color:#2f7a52; font-weight:800; cursor:pointer; }
</style>

<div class="stp">
  <h3>🎟️ Data Stamp</h3>
  <p style="font-size:12px;color:#7a6a9c">Order di atas Rp <?= number_format(STAMP_MIN_TOTAL, 0, ',', '.') ?> = 1 stamp. Kumpulkan <?= STAMP_TARGET ?> stamp = 1 produk gratis.</p>
  <table>
    <tr><th>Customer</th><th>Stamp</th><th>Klaim</th></tr>
    <?php while ($qc && ($c = mysqli_fetch_assoc($qc))):
        $saldo = saldoStamp($conn, $c['id']);
        $persen = min(100, $saldo / STAMP_TARGET * 100); ?>
    <tr>
      <td><?= e($c['nama']) ?></td>
      <td><b><?= $saldo ?> / <?= STAMP_TARGET ?></b><div class="bar"><i style="width:<?= $persen ?>%"></i></div></td>
      <td>
        <?php if ($saldo >= STAMP_TARGET): ?>
          <form method="post" style="display:flex;gap:8px;flex-wrap:wrap">
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
            <input type="hidden" name="customer_id" value="<?= (int)$c['id'] ?>">
            <select name="produk_id">
              <?php foreach ($produkList as $p): ?>
                <option value="<?= (int)$p['id'] ?>"><?= e($p['nama']) ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" name="klaim">Klaim Gratis</button>
          </form>
        <?php else: ?>
          <small>Kurang <?= STAMP_TARGET - $saldo ?> stamp lagi</small>
        <?php endif; ?>
      </td>
    </tr>
    <?php endwhile; ?>
  </table>
</div>

<?php include __DIR__ . "/../layouts/admin_footer.php"; ?>