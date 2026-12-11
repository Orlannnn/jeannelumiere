<?php
$judul = "Data Customer";
$aktif = "customer";
include __DIR__ . "/../layouts/admin_header.php";

$pesan = "";

// ===== HAPUS CUSTOMER =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus'])) {
    $id = (int)$_POST['hapus'];
    $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ? AND role = 'customer'");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $pesan = mysqli_stmt_affected_rows($stmt) > 0 ? "Customer berhasil dihapus." : "Gagal menghapus customer.";
    mysqli_stmt_close($stmt);
}

// ===== CARI + AMBIL DATA =====
$cari = trim($_GET['cari'] ?? '');
$like = "%" . $cari . "%";

$stmt = mysqli_prepare($conn, "
    SELECT u.id, u.nama, u.username, u.no_hp, u.created_at,
           (SELECT COUNT(*) FROM orders o WHERE o.customer_id = u.id) AS total_order
    FROM users u
    WHERE u.role = 'customer' AND (u.nama LIKE ? OR u.username LIKE ? OR u.no_hp LIKE ?)
    ORDER BY u.created_at DESC
");
mysqli_stmt_bind_param($stmt, "sss", $like, $like, $like);
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);
$total = mysqli_num_rows($hasil);
?>

<?php if ($pesan): ?><div class="info"><?= e($pesan) ?></div><?php endif; ?>

<div class="panel pop">
  <form class="cari" method="get">
    <input type="text" name="cari" placeholder="Cari nama / username / no. HP" value="<?= e($cari) ?>">
    <button class="btn" type="submit">Cari</button>
  </form>
  <p class="sub" style="margin-top:8px">Total: <?= $total ?> customer</p>
</div>

<div class="panel scroll pop" style="--i:1">
  <table>
    <tr>
      <th>No</th><th>Nama</th><th>Username</th><th>No. HP</th><th>Order</th><th>Terdaftar</th><th>Aksi</th>
    </tr>
    <?php if ($total === 0): ?>
      <tr><td colspan="7" class="muted">Belum ada data customer.</td></tr>
    <?php endif; ?>
    <?php $no = 1; while ($r = mysqli_fetch_assoc($hasil)): ?>
    <tr>
      <td><?= $no++ ?></td>
      <td><?= e($r['nama']) ?></td>
      <td>@<?= e($r['username']) ?></td>
      <td><?= e($r['no_hp'] ?: '-') ?></td>
      <td><?= (int)$r['total_order'] ?></td>
      <td><?= e(date('d M Y', strtotime($r['created_at']))) ?></td>
      <td>
        <form method="post" onsubmit="return confirm('Hapus customer ini beserta semua ordernya?')">
          <input type="hidden" name="hapus" value="<?= (int)$r['id'] ?>">
          <button class="btn red" type="submit">Hapus</button>
        </form>
      </td>
    </tr>
    <?php endwhile; ?>
  </table>
</div>

<?php include __DIR__ . "/../layouts/admin_footer.php"; ?>