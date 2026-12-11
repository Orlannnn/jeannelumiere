<?php
$judul = 'Archive';
require __DIR__ . '/partials/header.php';
require_once __DIR__ . '/../config/customer_helper.php';
require_once __DIR__ . '/../config/archive_helper.php';
pastikanTabelArchive($conn);
$cid = (int)($_SESSION['id'] ?? $cid);

$cari = trim($_GET['q'] ?? '');
$sql = "SELECT id, order_id, judul, created_at FROM archive_design WHERE customer_id = ?";
if ($cari !== '') $sql .= " AND judul LIKE ?";
$sql .= " ORDER BY id DESC LIMIT 100";

$s = mysqli_prepare($conn, $sql);
if ($cari !== '') { $like = '%' . $cari . '%'; mysqli_stmt_bind_param($s, 'is', $cid, $like); }
else mysqli_stmt_bind_param($s, 'i', $cid);
mysqli_stmt_execute($s);
$res = mysqli_stmt_get_result($s);
$list = [];
while ($r = mysqli_fetch_assoc($res)) $list[] = $r;
mysqli_stmt_close($s);
?>
<style>
  .ar{color:#3b2a66;display:flex;flex-direction:column;gap:12px}
  .ar form.cari{display:flex;gap:8px}
  .ar input[type=text]{flex:1;border:2px solid #ece4fb;border-radius:14px;padding:11px 14px;font:inherit;font-size:13px;background:#fff;color:#3b2a66;outline:0}
  .ar input:focus{border-color:#9b7fd6}
  .ar button.cr{border:2px solid #c9b8f0;background:#dccff6;color:#6a4fb3;font:inherit;font-weight:800;font-size:13px;padding:0 18px;border-radius:14px;cursor:pointer}
  .ar-info{font-size:12px;color:#7a6a9c}
  .ar-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:12px}
  .ar-card{background:#fff;border-radius:20px;overflow:hidden;box-shadow:0 6px 16px rgba(155,127,214,.12);display:flex;flex-direction:column}
  .ar-card img{width:100%;aspect-ratio:1;object-fit:cover;display:block;background:#ece4fb}
  .ar-card .tx{padding:10px 12px;flex:1}
  .ar-card .tx b{display:block;font-size:13px;overflow-wrap:anywhere}
  .ar-card .tx small{color:#7a6a9c;font-size:11px}
  .ar-act{display:flex;gap:6px;padding:0 12px 12px}
  .ar-act a{flex:1;text-align:center;font-size:12px;font-weight:800;padding:9px 8px;border-radius:12px}
  .ar-act .lihat{background:#f3effb;color:#6a4fb3}
  .ar-act .unduh{background:linear-gradient(135deg,#b9a2ea,#9a7fd6);color:#fff}
  .ar-kosong{padding:28px;text-align:center;font-size:13px;color:#7a6a9c;background:#fff;border-radius:18px;line-height:1.6}
</style>

<div class="ar">
  <div class="ar-info">Semua desainmu tersimpan di sini. Kalau hilang dari HP, tinggal unduh lagi 💜</div>

  <form method="get" class="cari">
    <input type="text" name="q" value="<?= e($cari) ?>" placeholder="Cari judul desain..." autocomplete="off">
    <button type="submit" class="cr">Cari</button>
  </form>

  <?php if ($list): ?>
    <div class="ar-grid">
      <?php foreach ($list as $a): ?>
        <div class="ar-card">
          <img src="archive_file.php?id=<?= (int)$a['id'] ?>" alt="" loading="lazy">
          <div class="tx">
            <b><?= e($a['judul'] ?: 'Desain #' . (int)$a['id']) ?></b>
            <small><?= $a['order_id'] ? 'Order #' . (int)$a['order_id'] . ' · ' : '' ?><?= e(tglId($a['created_at'])) ?></small>
          </div>
          <div class="ar-act">
            <a class="lihat" href="archive_file.php?id=<?= (int)$a['id'] ?>" target="_blank" rel="noopener">Lihat</a>
            <a class="unduh" href="archive_file.php?id=<?= (int)$a['id'] ?>&dl=1">⬇ Unduh</a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="ar-kosong">
      <?= $cari !== '' ? 'Tidak ada desain dengan judul itu.' : 'Arsip desainmu masih kosong.<br>Hasil desain akan muncul di sini setelah dikirim oleh owner.' ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>