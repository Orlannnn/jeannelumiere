<?php
ob_start(); // biar redirect setelah simpan tetap bisa jalan
date_default_timezone_set('Asia/Jakarta');
$judul = "Benefit Class";
$aktif = "benefit";
include __DIR__ . "/../layouts/admin_header.php";

// ===== Tabel (dibuat otomatis kalau belum ada) =====
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS benefit_class (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(50) NOT NULL,
    harga INT NOT NULL DEFAULT 0
)");
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS benefit_item (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    tipe ENUM('teks','foto') NOT NULL,
    isi VARCHAR(255) NOT NULL,
    keterangan VARCHAR(150) DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");
mysqli_query($conn, "INSERT IGNORE INTO benefit_class (kode, nama, harga) VALUES
    ('watermark', 'Class Watermark', 0),
    ('design', 'Class Design', 0)");

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf'];

$kode = $_GET['kelas'] ?? '';
if (!in_array($kode, ['watermark', 'design'], true)) $kode = '';

$pesan = $_SESSION['benefit_pesan'] ?? '';
unset($_SESSION['benefit_pesan']);

$dirUpload = __DIR__ . '/../uploads/benefit/';
$urlUpload = '../uploads/benefit/';

// ===== Proses form =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $kode !== '') {
    $kelas = null;
    $sk = mysqli_prepare($conn, "SELECT id FROM benefit_class WHERE kode = ?");
    mysqli_stmt_bind_param($sk, 's', $kode);
    mysqli_stmt_execute($sk);
    $kelas = mysqli_fetch_assoc(mysqli_stmt_get_result($sk));
    mysqli_stmt_close($sk);

    if (!hash_equals($csrf, $_POST['csrf'] ?? '') || !$kelas) {
        $_SESSION['benefit_pesan'] = 'Permintaan tidak valid, coba lagi.';
    } else {
        $cid = (int)$kelas['id'];
        $aksi = $_POST['aksi'] ?? '';

        if ($aksi === 'harga') {
            $harga = max(0, (int)preg_replace('/\D/', '', $_POST['harga'] ?? '0'));
            $s = mysqli_prepare($conn, "UPDATE benefit_class SET harga = ? WHERE id = ?");
            mysqli_stmt_bind_param($s, 'ii', $harga, $cid);
            mysqli_stmt_execute($s);
            mysqli_stmt_close($s);
            $_SESSION['benefit_pesan'] = 'Harga berhasil disimpan.';

        } elseif ($aksi === 'teks') {
            $teks = mb_substr(trim($_POST['teks'] ?? ''), 0, 255);
            if ($teks === '') {
                $_SESSION['benefit_pesan'] = 'Teks benefit tidak boleh kosong.';
            } else {
                $s = mysqli_prepare($conn, "INSERT INTO benefit_item (class_id, tipe, isi) VALUES (?, 'teks', ?)");
                mysqli_stmt_bind_param($s, 'is', $cid, $teks);
                mysqli_stmt_execute($s);
                mysqli_stmt_close($s);
                $_SESSION['benefit_pesan'] = 'Benefit teks ditambahkan.';
            }

        } elseif ($aksi === 'foto') {
            $ket = mb_substr(trim($_POST['keterangan'] ?? ''), 0, 150);
            $f = $_FILES['foto'] ?? null;
            if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
                $_SESSION['benefit_pesan'] = 'Pilih foto dulu (maksimal 2 MB).';
            } elseif ($f['size'] > 2 * 1024 * 1024) {
                $_SESSION['benefit_pesan'] = 'Ukuran foto maksimal 2 MB.';
            } else {
                $info = @getimagesize($f['tmp_name']);
                $tipeOk = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!$info || !isset($tipeOk[$info['mime']])) {
                    $_SESSION['benefit_pesan'] = 'Format foto harus JPG, PNG, atau WEBP.';
                } else {
                    if (!is_dir($dirUpload)) mkdir($dirUpload, 0775, true);
                    $nama = 'b_' . $cid . '_' . bin2hex(random_bytes(6)) . '.' . $tipeOk[$info['mime']];
                    if (move_uploaded_file($f['tmp_name'], $dirUpload . $nama)) {
                        $s = mysqli_prepare($conn, "INSERT INTO benefit_item (class_id, tipe, isi, keterangan) VALUES (?, 'foto', ?, ?)");
                        mysqli_stmt_bind_param($s, 'iss', $cid, $nama, $ket);
                        mysqli_stmt_execute($s);
                        mysqli_stmt_close($s);
                        $_SESSION['benefit_pesan'] = 'Benefit foto ditambahkan.';
                    } else {
                        $_SESSION['benefit_pesan'] = 'Gagal upload foto. Cek folder uploads/benefit.';
                    }
                }
            }

        } elseif ($aksi === 'hapus') {
            $iid = (int)($_POST['item_id'] ?? 0);
            $s = mysqli_prepare($conn, "SELECT tipe, isi FROM benefit_item WHERE id = ? AND class_id = ?");
            mysqli_stmt_bind_param($s, 'ii', $iid, $cid);
            mysqli_stmt_execute($s);
            $it = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
            mysqli_stmt_close($s);
            if ($it) {
                if ($it['tipe'] === 'foto') @unlink($dirUpload . basename($it['isi']));
                $d = mysqli_prepare($conn, "DELETE FROM benefit_item WHERE id = ? AND class_id = ?");
                mysqli_stmt_bind_param($d, 'ii', $iid, $cid);
                mysqli_stmt_execute($d);
                mysqli_stmt_close($d);
                $_SESSION['benefit_pesan'] = 'Benefit dihapus.';
            }
        }
    }
    header('Location: data_benefit.php?kelas=' . $kode);
    exit;
}

// ===== Data untuk tampilan =====
$kelasList = [];
$q = mysqli_query($conn, "
    SELECT c.id, c.kode, c.nama, c.harga,
           SUM(i.tipe = 'teks') AS n_teks, SUM(i.tipe = 'foto') AS n_foto
    FROM benefit_class c
    LEFT JOIN benefit_item i ON i.class_id = c.id
    GROUP BY c.id
    ORDER BY FIELD(c.kode, 'watermark', 'design')
");
while ($q && ($r = mysqli_fetch_assoc($q))) $kelasList[$r['kode']] = $r;

$ikon  = ['watermark' => '💧', 'design' => '🎨'];
$warna = ['watermark' => 'blue', 'design' => 'pink'];

$aktifKelas = $kode !== '' ? ($kelasList[$kode] ?? null) : null;
$items = [];
if ($aktifKelas) {
    $s = mysqli_prepare($conn, "SELECT id, tipe, isi, keterangan FROM benefit_item WHERE class_id = ? ORDER BY id DESC");
    mysqli_stmt_bind_param($s, 'i', $aktifKelas['id']);
    mysqli_stmt_execute($s);
    $res = mysqli_stmt_get_result($s);
    while ($r = mysqli_fetch_assoc($res)) $items[] = $r;
    mysqli_stmt_close($s);
}
?>

<style>
  .bn { --lav:#dccff6; --lav2:#9b7fd6; --pink:#fcd5e5; --yel:#fdebb9; --mint:#cdeadb; --blue:#cfe2fb;
        --ink:#3d2a66; --muted:#7a6a9c; display:flex; flex-direction:column; gap:14px; color:var(--ink); }
  .bn a { color:inherit; text-decoration:none; }
  @keyframes bnPop { 0%{opacity:0;transform:scale(.8) translateY(24px)} 60%{opacity:1;transform:scale(1.03)} 100%{opacity:1;transform:none} }

  .bn-msg { background:#cdeadb; color:#2f7a52; font-weight:800; font-size:13px; padding:11px 16px; border-radius:14px; }

  .bn-boxes { display:grid; grid-template-columns:repeat(auto-fit,minmax(240px,1fr)); gap:14px; }
  .bn-box { background:#fff; border-radius:24px; padding:20px; display:flex; flex-direction:column; gap:10px;
            border:3px solid transparent; box-shadow:0 6px 16px rgba(155,127,214,.12);
            transition:transform .2s, box-shadow .2s; animation:bnPop .6s cubic-bezier(.34,1.56,.64,1) backwards; }
  .bn-box:nth-child(2) { animation-delay:.1s; }
  .bn-box:hover { transform:translateY(-3px); box-shadow:0 10px 22px rgba(155,127,214,.22); }
  .bn-box.on { border-color:var(--lav2); }
  .bn-ic { width:54px; height:54px; border-radius:18px; display:grid; place-items:center; font-size:26px; }
  .bn-ic.blue { background:#cfe2fb; } .bn-ic.pink { background:#fcd5e5; }
  .bn-box h3 { margin:0; font-size:18px; }
  .bn-harga { font-size:22px; font-weight:800; color:#7a5bc0; }
  .bn-meta { font-size:12px; color:var(--muted); }
  .bn-go { font-size:13px; font-weight:800; color:#7a5bc0; }

  .bn-panel { background:#fff; border-radius:24px; padding:20px; box-shadow:0 6px 16px rgba(155,127,214,.12);
              animation:bnPop .5s cubic-bezier(.34,1.56,.64,1) backwards; }
  .bn-panel h3 { margin:0 0 14px; font-size:17px; }
  .bn-panel h4 { margin:0 0 10px; font-size:14px; }
  .bn-sec { background:#faf7ff; border-radius:18px; padding:14px; margin-bottom:12px; }
  .bn-row { display:flex; gap:8px; flex-wrap:wrap; align-items:center; }
  .bn input[type=text], .bn input[type=number] {
    flex:1; min-width:140px; box-sizing:border-box; border:2px solid #ece4fb; border-radius:14px; padding:11px 12px;
    font:inherit; font-size:13px; background:#fff; color:var(--ink); outline:0; }
  .bn input[type=file] { flex:1; min-width:160px; font:inherit; font-size:12px; color:var(--muted); }
  .bn input:focus { border-color:var(--lav2); }
  .bn-btn { border:2px solid transparent; cursor:pointer; font:inherit; font-weight:800; font-size:13px;
            padding:11px 18px; border-radius:14px; transition:transform .2s; background:#dccff6; color:#6a4fb3; border-color:#c9b8f0; }
  .bn-btn:hover { transform:scale(1.05); }
  .bn-btn.mint { background:#cdeadb; color:#2f7a52; border-color:#a9dcc2; }
  .bn-btn.yel  { background:#fdebb9; color:#8a6410; border-color:#f6dd8e; }
  .bn-btn.del  { background:#fcd5e5; color:#b0507f; border-color:#f4b4d0; padding:7px 12px; font-size:12px; }

  .bn-list { display:flex; flex-direction:column; gap:8px; }
  .bn-item { display:flex; align-items:center; gap:12px; background:#faf7ff; border-radius:16px; padding:10px 12px; }
  .bn-item img { width:64px; height:64px; object-fit:cover; border-radius:12px; flex:none; background:#ece4fb; }
  .bn-item .tx { flex:1; min-width:0; font-size:13px; overflow-wrap:anywhere; line-height:1.45; }
  .bn-item .tx small { display:block; color:var(--muted); font-size:11px; }
  .bn-tag { flex:none; font-size:10px; font-weight:800; padding:3px 10px; border-radius:999px; }
  .bn-tag.teks { background:#fdebb9; color:#8a6410; }
  .bn-tag.foto { background:#cfe2fb; color:#2f5fa5; }
  .bn-kosong { padding:18px; text-align:center; font-size:13px; color:var(--muted); }
  .bn-tutup { font-size:12px; font-weight:800; color:#7a5bc0; }
  @media (prefers-reduced-motion:reduce) { .bn-box, .bn-panel { animation:none; } }
</style>

<div class="bn">

  <?php if ($pesan !== ''): ?><div class="bn-msg"><?= e($pesan) ?></div><?php endif; ?>

  <div class="bn-boxes">
    <?php foreach ($kelasList as $k => $c): ?>
      <a class="bn-box <?= $k === $kode ? 'on' : '' ?>" href="data_benefit.php?kelas=<?= e($k) ?>">
        <div class="bn-ic <?= $warna[$k] ?? 'lav' ?>"><?= $ikon[$k] ?? '🏆' ?></div>
        <h3><?= e($c['nama']) ?></h3>
        <div class="bn-harga">Rp <?= number_format((int)$c['harga'], 0, ',', '.') ?></div>
        <div class="bn-meta"><?= (int)$c['n_teks'] ?> benefit teks · <?= (int)$c['n_foto'] ?> benefit foto</div>
        <div class="bn-go"><?= $k === $kode ? 'Sedang dibuka' : 'Buka →' ?></div>
      </a>
    <?php endforeach; ?>
  </div>

  <?php if ($aktifKelas): ?>
  <div class="bn-panel">
    <div class="bn-row" style="justify-content:space-between;margin-bottom:12px">
      <h3 style="margin:0"><?= $ikon[$kode] ?? '' ?> <?= e($aktifKelas['nama']) ?></h3>
      <a class="bn-tutup" href="data_benefit.php">Tutup ✕</a>
    </div>

    <!-- Atur harga -->
    <div class="bn-sec">
      <h4>💰 Atur Harga</h4>
      <form method="post" action="data_benefit.php?kelas=<?= e($kode) ?>" class="bn-row">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="aksi" value="harga">
        <input type="number" name="harga" min="0" step="500" value="<?= (int)$aktifKelas['harga'] ?>" placeholder="Contoh: 25000">
        <button type="submit" class="bn-btn mint">Simpan Harga</button>
      </form>
    </div>

    <!-- Tambah benefit teks -->
    <div class="bn-sec">
      <h4>📝 Tambah Benefit (Teks)</h4>
      <form method="post" action="data_benefit.php?kelas=<?= e($kode) ?>" class="bn-row">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="aksi" value="teks">
        <input type="text" name="teks" maxlength="255" placeholder="Contoh: Revisi 2x gratis" autocomplete="off" required>
        <button type="submit" class="bn-btn">Tambah</button>
      </form>
    </div>

    <!-- Tambah benefit foto -->
    <div class="bn-sec">
      <h4>🖼️ Tambah Benefit (Foto)</h4>
      <form method="post" action="data_benefit.php?kelas=<?= e($kode) ?>" enctype="multipart/form-data" class="bn-row">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="aksi" value="foto">
        <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" required>
        <input type="text" name="keterangan" maxlength="150" placeholder="Keterangan foto (opsional)" autocomplete="off">
        <button type="submit" class="bn-btn yel">Upload</button>
      </form>
      <div class="bn-meta" style="margin-top:8px">JPG, PNG, atau WEBP. Maksimal 2 MB.</div>
    </div>

    <!-- Daftar benefit -->
    <h4>Daftar Benefit</h4>
    <div class="bn-list">
      <?php foreach ($items as $it): ?>
        <div class="bn-item">
          <?php if ($it['tipe'] === 'foto'): ?>
            <img src="<?= e($urlUpload . $it['isi']) ?>" alt="">
            <div class="tx"><?= e($it['keterangan'] ?: 'Foto benefit') ?></div>
          <?php else: ?>
            <div class="tx"><?= e($it['isi']) ?></div>
          <?php endif; ?>
          <span class="bn-tag <?= e($it['tipe']) ?>"><?= $it['tipe'] === 'foto' ? 'Foto' : 'Teks' ?></span>
          <form method="post" action="data_benefit.php?kelas=<?= e($kode) ?>" onsubmit="return confirm('Hapus benefit ini?')">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="aksi" value="hapus">
            <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
            <button type="submit" class="bn-btn del">Hapus</button>
          </form>
        </div>
      <?php endforeach; ?>
      <?php if (!$items): ?><div class="bn-kosong">Belum ada benefit. Tambahkan teks atau foto di atas.</div><?php endif; ?>
    </div>
  </div>
  <?php else: ?>
    <div class="bn-kosong">Klik salah satu class di atas untuk mengatur harga dan benefit-nya.</div>
  <?php endif; ?>

</div>

<?php include __DIR__ . "/../layouts/admin_footer.php"; ?>