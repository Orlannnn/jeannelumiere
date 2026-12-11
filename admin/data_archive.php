<?php
ob_start(); // biar redirect setelah simpan tetap bisa jalan
date_default_timezone_set('Asia/Jakarta');
$judul = "Data Archive";
$aktif = "archive";
include __DIR__ . "/../layouts/admin_header.php";
require_once __DIR__ . "/../config/archive_helper.php";
pastikanTabelArchive($conn);

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf'];
$pesan = $_SESSION['archive_pesan'] ?? '';
unset($_SESSION['archive_pesan']);

// Customer yang dipilih
$cid = (int)($_GET['cid'] ?? 0);
$cust = null;
if ($cid > 0) {
    $s = mysqli_prepare($conn, "SELECT id, nama FROM users WHERE id = ? AND role = 'customer'");
    mysqli_stmt_bind_param($s, 'i', $cid);
    mysqli_stmt_execute($s);
    $cust = mysqli_fetch_assoc(mysqli_stmt_get_result($s)) ?: null;
    mysqli_stmt_close($s);
}
if (!$cust) $cid = 0;

// ===== Proses form =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Kalau total file melebihi batas post_max_size di php.ini, $_POST kosong
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $_SESSION['archive_pesan'] = 'Upload gagal: total ukuran file terlalu besar. Upload lebih sedikit file sekaligus, atau naikkan post_max_size di php.ini.';
    } elseif (!$cust || !hash_equals($csrf, $_POST['csrf'] ?? '')) {
        $_SESSION['archive_pesan'] = 'Permintaan tidak valid, coba lagi.';
    } else {
        $aksi = $_POST['aksi'] ?? '';

        if ($aksi === 'upload') {
            $jdl = mb_substr(trim($_POST['judul'] ?? ''), 0, 120);
            $oid = (int)($_POST['order_id'] ?? 0);
            if ($oid > 0) { // order harus milik customer ini
                $c = mysqli_query($conn, "SELECT id FROM orders WHERE id=$oid AND customer_id=$cid");
                if (!$c || mysqli_num_rows($c) === 0) $oid = 0;
            }
            $tipeOk = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!is_dir(ARCHIVE_DIR)) mkdir(ARCHIVE_DIR, 0775, true);

            $berhasil = 0; $gagal = 0;
            $f = $_FILES['foto'] ?? null;
            if ($f && is_array($f['name'])) {
                foreach ($f['name'] as $i => $nm) {
                    if ($f['error'][$i] !== UPLOAD_ERR_OK) { $gagal++; continue; }
                    if ($f['size'][$i] > 8 * 1024 * 1024) { $gagal++; continue; }
                    $info = @getimagesize($f['tmp_name'][$i]);
                    if (!$info || !isset($tipeOk[$info['mime']])) { $gagal++; continue; }
                    $nama = 'a_' . $cid . '_' . bin2hex(random_bytes(8)) . '.' . $tipeOk[$info['mime']];
                    if (!move_uploaded_file($f['tmp_name'][$i], ARCHIVE_DIR . $nama)) { $gagal++; continue; }
                    $ins = mysqli_prepare($conn, "INSERT INTO archive_design (customer_id, order_id, judul, file) VALUES (?, NULLIF(?,0), ?, ?)");
                    mysqli_stmt_bind_param($ins, 'iiss', $cid, $oid, $jdl, $nama);
                    mysqli_stmt_execute($ins);
                    mysqli_stmt_close($ins);
                    $berhasil++;
                }
            }
            $_SESSION['archive_pesan'] = $berhasil . ' foto berhasil diupload.' . ($gagal ? " $gagal gagal (cek format JPG/PNG/WEBP dan ukuran maks 8 MB)." : '');

        } elseif ($aksi === 'hapus') {
            $aid = (int)($_POST['archive_id'] ?? 0);
            $s = mysqli_prepare($conn, "SELECT file FROM archive_design WHERE id = ? AND customer_id = ?");
            mysqli_stmt_bind_param($s, 'ii', $aid, $cid);
            mysqli_stmt_execute($s);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
            mysqli_stmt_close($s);
            if ($row) {
                @unlink(ARCHIVE_DIR . basename($row['file']));
                $d = mysqli_prepare($conn, "DELETE FROM archive_design WHERE id = ? AND customer_id = ?");
                mysqli_stmt_bind_param($d, 'ii', $aid, $cid);
                mysqli_stmt_execute($d);
                mysqli_stmt_close($d);
                $_SESSION['archive_pesan'] = 'Foto dihapus dari arsip.';
            }
        }
    }
    header('Location: data_archive.php' . ($cid ? '?cid=' . $cid : ''));
    exit;
}

// ===== Data tampilan =====
$daftar = [];
$q = mysqli_query($conn, "SELECT u.id, u.nama, COUNT(a.id) AS n
    FROM users u LEFT JOIN archive_design a ON a.customer_id = u.id
    WHERE u.role = 'customer' GROUP BY u.id ORDER BY u.nama");
while ($q && ($r = mysqli_fetch_assoc($q))) $daftar[] = $r;

$fotoList = []; $orderList = [];
if ($cust) {
    $q = mysqli_query($conn, "SELECT id, order_id, judul, file, created_at FROM archive_design WHERE customer_id=$cid ORDER BY id DESC");
    while ($q && ($r = mysqli_fetch_assoc($q))) $fotoList[] = $r;

    $q = mysqli_query($conn, "SELECT o.id, o.created_at, p.nama AS produk FROM orders o
        JOIN produk p ON p.id = o.produk_id WHERE o.customer_id=$cid ORDER BY o.id DESC LIMIT 50");
    while ($q && ($r = mysqli_fetch_assoc($q))) $orderList[] = $r;
}
?>

<style>
  .ac { --ink:#3d2a66; --muted:#7a6a9c; display:flex; flex-direction:column; gap:14px; color:var(--ink); }
  .ac a { color:inherit; text-decoration:none; }
  .ac-msg { background:#cdeadb; color:#2f7a52; font-weight:800; font-size:13px; padding:11px 16px; border-radius:14px; }
  .ac-box { background:#fff; border-radius:22px; padding:16px; box-shadow:0 6px 16px rgba(155,127,214,.12); }
  .ac-box h3 { margin:0 0 12px; font-size:15px; }
  .ac-chips { display:flex; flex-wrap:wrap; gap:8px; }
  .ac-chip { display:flex; align-items:center; gap:8px; padding:9px 14px; border-radius:999px; background:#f3effb;
             font-size:13px; font-weight:700; border:2px solid transparent; transition:transform .2s; }
  .ac-chip:hover { transform:scale(1.04); }
  .ac-chip.on { background:#dccff6; border-color:#9b7fd6; color:#6a4fb3; }
  .ac-chip i { font-style:normal; font-size:11px; background:#9b7fd6; color:#fff; border-radius:99px; padding:1px 8px; }
  .ac-form { display:flex; flex-direction:column; gap:10px; }
  .ac-row { display:flex; gap:8px; flex-wrap:wrap; }
  .ac input[type=text], .ac select { flex:1; min-width:160px; box-sizing:border-box; border:2px solid #ece4fb; border-radius:14px;
             padding:11px 12px; font:inherit; font-size:13px; background:#faf7ff; color:var(--ink); outline:0; }
  .ac input[type=file] { font:inherit; font-size:12px; color:var(--muted); }
  .ac-btn { border:2px solid #c9b8f0; background:#dccff6; color:#6a4fb3; cursor:pointer; font:inherit; font-weight:800; font-size:13px;
            padding:11px 20px; border-radius:14px; align-self:flex-start; }
  .ac-btn.del { background:#fcd5e5; color:#b0507f; border-color:#f4b4d0; padding:6px 12px; font-size:12px; }
  .ac-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(150px,1fr)); gap:12px; }
  .ac-foto { background:#faf7ff; border-radius:16px; overflow:hidden; display:flex; flex-direction:column; }
  .ac-foto img { width:100%; aspect-ratio:1; object-fit:cover; display:block; background:#ece4fb; }
  .ac-foto .tx { padding:8px 10px; font-size:12px; line-height:1.4; flex:1; overflow-wrap:anywhere; }
  .ac-foto .tx small { display:block; color:var(--muted); font-size:11px; }
  .ac-foto form { padding:0 10px 10px; margin:0; }
  .ac-kosong { padding:20px; text-align:center; font-size:13px; color:var(--muted); }
</style>

<div class="ac">
  <?php if ($pesan !== ''): ?><div class="ac-msg"><?= e($pesan) ?></div><?php endif; ?>

  <div class="ac-box">
    <h3>👥 Pilih customer</h3>
    <div class="ac-chips">
      <?php foreach ($daftar as $d): ?>
        <a class="ac-chip <?= (int)$d['id'] === $cid ? 'on' : '' ?>" href="data_archive.php?cid=<?= (int)$d['id'] ?>">
          <?= e($d['nama']) ?> <i><?= (int)$d['n'] ?></i>
        </a>
      <?php endforeach; ?>
      <?php if (!$daftar): ?><div class="ac-kosong">Belum ada customer.</div><?php endif; ?>
    </div>
  </div>

  <?php if ($cust): ?>
  <div class="ac-box">
    <h3>⬆️ Upload desain untuk <?= e($cust['nama']) ?></h3>
    <form method="post" enctype="multipart/form-data" class="ac-form" action="data_archive.php?cid=<?= $cid ?>">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="aksi" value="upload">
      <input type="file" name="foto[]" accept="image/jpeg,image/png,image/webp" multiple required>
      <div class="ac-row">
        <input type="text" name="judul" maxlength="120" placeholder="Judul desain (opsional), contoh: Icon Store" autocomplete="off">
        <select name="order_id">
          <option value="0">Tidak dikaitkan ke orderan</option>
          <?php foreach ($orderList as $o): ?>
            <option value="<?= (int)$o['id'] ?>">#<?= (int)$o['id'] ?> · <?= e($o['produk']) ?> · <?= e(date('j M Y', strtotime($o['created_at']))) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="ac-btn">Upload</button>
      <small style="color:var(--muted)">JPG, PNG, atau WEBP. Maksimal 8 MB per foto. Bisa pilih banyak foto sekaligus.</small>
    </form>
  </div>

  <div class="ac-box">
    <h3>🗂️ Arsip <?= e($cust['nama']) ?> (<?= count($fotoList) ?>)</h3>
    <?php if ($fotoList): ?>
      <div class="ac-grid">
        <?php foreach ($fotoList as $f): ?>
          <div class="ac-foto">
            <img src="../uploads/archive/<?= e($f['file']) ?>" alt="" loading="lazy">
            <div class="tx">
              <?= e($f['judul'] ?: 'Tanpa judul') ?>
              <small><?= $f['order_id'] ? '#' . (int)$f['order_id'] . ' · ' : '' ?><?= e(date('j M Y', strtotime($f['created_at']))) ?></small>
            </div>
            <form method="post" action="data_archive.php?cid=<?= $cid ?>" onsubmit="return confirm('Hapus foto ini dari arsip?')">
              <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
              <input type="hidden" name="aksi" value="hapus">
              <input type="hidden" name="archive_id" value="<?= (int)$f['id'] ?>">
              <button type="submit" class="ac-btn del">Hapus</button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="ac-kosong">Belum ada desain di arsip customer ini.</div>
    <?php endif; ?>
  </div>
  <?php elseif ($daftar): ?>
    <div class="ac-kosong">Klik nama customer di atas untuk mengelola arsip desainnya.</div>
  <?php endif; ?>
</div>

<?php include __DIR__ . "/../layouts/admin_footer.php"; ?>