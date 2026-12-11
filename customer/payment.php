<?php
$judul = 'Payment';
require __DIR__ . '/partials/header.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { // tanpa id: ambil orders terakhir yang belum dibayar
    $r = mysqli_fetch_row(mysqli_query($conn, "SELECT id FROM orders WHERE customer_id=$cid AND (bukti_bayar IS NULL OR bukti_bayar='') AND status='menunggu' ORDER BY id DESC LIMIT 1"));
    $id = (int)($r[0] ?? 0);
}
$st = mysqli_prepare($conn, "SELECT id, jumlah, total, status, bukti_bayar FROM orders WHERE id=? AND customer_id=?");
mysqli_stmt_bind_param($st, 'ii', $id, $cid);
mysqli_stmt_execute($st);
$o = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

// Metode pembayaran yang diaktifkan admin
$metode = [];
$qm = @mysqli_query($conn, "SELECT jenis, nama, nomor, atas_nama, qr FROM metode_bayar WHERE aktif = 1 ORDER BY id DESC");
while ($qm && ($r = mysqli_fetch_assoc($qm))) $metode[] = $r;
$jenisLabel = ['bank' => '🏦 Bank', 'ewallet' => '📱 E-Wallet', 'qris' => '🔳 QRIS'];

$pesan = '';
if ($o && $_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_FILES['bukti']['name'])) {
    $ext = strtolower(pathinfo($_FILES['bukti']['name'], PATHINFO_EXTENSION));
    if ($_FILES['bukti']['error'] !== UPLOAD_ERR_OK
        || !in_array($ext, ['jpg','jpeg','png','webp'])
        || $_FILES['bukti']['size'] > 3*1024*1024) {
        $pesan = 'err';
    } else {
        $tmp  = $_FILES['bukti']['tmp_name'];
        $mime = mime_content_type($tmp);
        if (strpos($mime, 'image/') !== 0) {
            $pesan = 'err';
        } else {
            $null = null;
            $st = mysqli_prepare($conn, "UPDATE orders SET bukti_bayar='db', bukti_mime=?, bukti_data=? WHERE id=? AND customer_id=?");
            mysqli_stmt_bind_param($st, 'sbii', $mime, $null, $id, $cid);
            mysqli_stmt_send_long_data($st, 1, file_get_contents($tmp));
            if (mysqli_stmt_execute($st)) {
                $o['bukti_bayar'] = 'db';
                $pesan = 'ok';
            } else {
                $pesan = 'err';
            }
        }
    }
}
?>
<?php if (!$o): ?>
  <div class="card"><p>Belum ada pesanan yang perlu dibayar. <a href="produk.php" style="text-decoration:underline">Lihat produk</a></p></div>
<?php else: ?>
  <?php if ($pesan === 'ok'): ?><div class="alert ok">Bukti pembayaran terkirim. Tunggu konfirmasi dari admin ya.</div><?php endif; ?>
  <?php if ($pesan === 'err'): ?><div class="alert err">Bukti gagal diunggah. Pakai gambar JPG, PNG, atau WEBP maksimal 3 MB.</div><?php endif; ?>
  <div class="stack">
    <div class="card">
      <h3>Pesanan #<?= (int)$o['id'] ?></h3>
      <div class="row"><span>Jumlah</span><b><?= (int)$o['jumlah'] ?></b></div>
      <div class="row"><span>Total bayar</span><b><?= rp($o['total']) ?></b></div>
      <div class="row"><span>Status</span><span class="pill <?= e(strtolower($o['status'])) ?>"><?= e(ucfirst($o['status'])) ?></span></div>
    </div>

    <div class="card">
      <h3>Cara bayar</h3>
      <?php if (!$metode): ?>
        <p>Metode pembayaran belum tersedia. Hubungi admin lewat chat ya.</p>
      <?php endif; ?>

      <?php foreach ($metode as $m): ?>
        <div style="padding:10px 0;border-bottom:1px dashed #ece4fb">
          <div class="row"><span><?= e($jenisLabel[$m['jenis']] ?? $m['jenis']) ?></span><b><?= e($m['nama']) ?></b></div>

          <?php if ($m['nomor'] !== null && $m['nomor'] !== ''): ?>
            <div class="row"><span>Nomor</span><b><?= e($m['nomor']) ?></b></div>
          <?php endif; ?>

          <?php if ($m['atas_nama'] !== null && $m['atas_nama'] !== ''): ?>
            <div class="row"><span>Atas nama</span><b><?= e($m['atas_nama']) ?></b></div>
          <?php endif; ?>

          <?php if ($m['qr'] && preg_match('/^[a-f0-9]{16}\.(jpg|png|webp|gif)$/', $m['qr'])): ?>
            <a href="../uploads/qr/<?= e($m['qr']) ?>" target="_blank" rel="noopener">
              <img src="../uploads/qr/<?= e($m['qr']) ?>" alt="QR <?= e($m['nama']) ?>"
                   style="width:150px;height:150px;object-fit:cover;border-radius:14px;margin-top:8px">
            </a>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="card">
      <h3>Upload bukti transfer</h3>
      <?php if (!empty($o['bukti_bayar'])): ?><p>Bukti sudah diunggah. Kamu bisa unggah ulang kalau salah.</p><?php endif; ?>
      <form class="form" method="post" enctype="multipart/form-data">
        <label for="bukti">Foto bukti</label>
        <input id="bukti" type="file" name="bukti" accept="image/*" required>
        <button class="btn ungu" style="margin-top:14px">Kirim bukti</button>
      </form>
    </div>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>