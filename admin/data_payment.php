<?php
ob_start(); // supaya redirect setelah simpan tetap bisa jalan
date_default_timezone_set('Asia/Jakarta');
$judul = "Payment";
$aktif = "payment";
include __DIR__ . "/../layouts/admin_header.php";

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf'];

$dirQr    = __DIR__ . "/../uploads/qr/";
$webQr    = "../uploads/qr/";
$webBukti = "../uploads/bukti/";   // bukti bayar dari customer (diisi nanti dari halaman customer)

// ===== SIAPKAN TABEL & KOLOM (otomatis, hanya sekali) =====
function py_ada_kolom($conn, $tabel, $kol) {
    $r = mysqli_query($conn, "SHOW COLUMNS FROM `$tabel` LIKE '$kol'");
    return $r && mysqli_num_rows($r) > 0;
}
try {
    if (!py_ada_kolom($conn, 'orders', 'total_harga')) {
        mysqli_query($conn, "ALTER TABLE orders ADD COLUMN total_harga INT NULL DEFAULT NULL");
        mysqli_query($conn, "UPDATE orders o JOIN produk p ON p.id = o.produk_id SET o.total_harga = p.harga WHERE o.total_harga IS NULL");
    }
    if (!py_ada_kolom($conn, 'orders', 'status_bayar')) {
        mysqli_query($conn, "ALTER TABLE orders ADD COLUMN status_bayar ENUM('belum','menunggu','lunas') NOT NULL DEFAULT 'belum'");
        mysqli_query($conn, "UPDATE orders SET status_bayar = 'lunas' WHERE status = 'selesai'");
    }
    if (!py_ada_kolom($conn, 'orders', 'bukti_bayar')) {
        mysqli_query($conn, "ALTER TABLE orders ADD COLUMN bukti_bayar VARCHAR(255) NULL DEFAULT NULL");
    }
    if (!py_ada_kolom($conn, 'orders', 'dibayar_pada')) {
        mysqli_query($conn, "ALTER TABLE orders ADD COLUMN dibayar_pada DATETIME NULL DEFAULT NULL");
    }
    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS metode_bayar (
        id INT AUTO_INCREMENT PRIMARY KEY,
        jenis ENUM('bank','ewallet','qris') NOT NULL DEFAULT 'bank',
        nama VARCHAR(60) NOT NULL,
        nomor VARCHAR(60) DEFAULT NULL,
        atas_nama VARCHAR(80) DEFAULT NULL,
        qr VARCHAR(255) DEFAULT NULL,
        aktif TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (mysqli_sql_exception $ex) { /* abaikan */ }

// ===== FUNGSI BANTU =====
function py_rp($n) { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function py_wa($hp) {
    $hp = preg_replace('/\D/', '', (string)$hp);
    if ($hp === '') return '';
    if ($hp[0] === '0') $hp = '62' . substr($hp, 1);
    return 'https://wa.me/' . $hp;
}
function py_simpan_qr($file, $dir, &$err) {
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) { $err = "Upload gambar QR gagal."; return null; }
    if ($file['size'] > 3 * 1024 * 1024) { $err = "Ukuran gambar QR maksimal 3 MB."; return null; }
    $info = @getimagesize($file['tmp_name']);
    $tipe = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
    if (!$info || !isset($tipe[$info[2]])) { $err = "Format gambar harus JPG, PNG, WEBP, atau GIF."; return null; }
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) { $err = "Folder uploads/qr tidak bisa dibuat."; return null; }
    $nama = bin2hex(random_bytes(8)) . '.' . $tipe[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], $dir . $nama)) { $err = "Gagal menyimpan gambar QR."; return null; }
    return $nama;
}
function py_hapus_qr($nama, $dir) {
    if ($nama && preg_match('/^[a-f0-9]{16}\.(jpg|png|webp|gif)$/', $nama) && is_file($dir . $nama)) unlink($dir . $nama);
}
function py_selesai($pesan, $tab, $filter = '') {
    $_SESSION['flash'] = $pesan;
    $url = "data_payment.php?tab=" . $tab . ($filter !== '' ? "&bayar=" . $filter : '');
    header("Location: " . $url);
    exit;
}

$daftarBayar = ['belum' => 'Belum bayar', 'menunggu' => 'Menunggu verifikasi', 'lunas' => 'Lunas'];
$jenisLabel  = ['bank' => '🏦 Bank', 'ewallet' => '📱 E-Wallet', 'qris' => '🔳 QRIS'];
$error = "";

// ===== PROSES FORM =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        $error = "Sesi tidak valid, muat ulang halaman.";
    } else {
        $aksi = $_POST['aksi'] ?? '';
        $id   = (int)($_POST['id'] ?? 0);
        $ff   = isset($daftarBayar[$_POST['f'] ?? '']) ? $_POST['f'] : '';

        if ($aksi === 'bayar' && $id && isset($daftarBayar[$_POST['status_bayar'] ?? ''])) {
            $sb = $_POST['status_bayar'];
            $s = mysqli_prepare($conn, "UPDATE orders SET status_bayar = ?, dibayar_pada = IF(? = 'lunas', NOW(), NULL) WHERE id = ?");
            mysqli_stmt_bind_param($s, "ssi", $sb, $sb, $id);
            mysqli_stmt_execute($s);
            mysqli_stmt_close($s);
            py_selesai("Order #$id: " . $daftarBayar[$sb] . ".", 'masuk', $ff);
        }

        if ($aksi === 'total' && $id) {
            $t = (int)preg_replace('/\D/', '', $_POST['total'] ?? '');
            $s = mysqli_prepare($conn, "UPDATE orders SET total_harga = ? WHERE id = ?");
            mysqli_stmt_bind_param($s, "ii", $t, $id);
            mysqli_stmt_execute($s);
            mysqli_stmt_close($s);
            py_selesai("Total order #$id diubah menjadi " . py_rp($t) . ".", 'masuk', $ff);
        }

        if ($aksi === 'metode_tambah') {
            $jenis = in_array($_POST['jenis'] ?? '', ['bank', 'ewallet', 'qris'], true) ? $_POST['jenis'] : 'bank';
            $nama  = mb_substr(trim($_POST['nama'] ?? ''), 0, 60);
            $nomor = mb_substr(trim($_POST['nomor'] ?? ''), 0, 60);
            $atas  = mb_substr(trim($_POST['atas_nama'] ?? ''), 0, 80);
            if ($nama === '') {
                $error = "Nama metode wajib diisi (contoh: BCA, DANA, QRIS).";
            } else {
                $qr = py_simpan_qr($_FILES['qr'] ?? null, $dirQr, $error);
                if ($error === '') {
                    $s = mysqli_prepare($conn, "INSERT INTO metode_bayar (jenis, nama, nomor, atas_nama, qr) VALUES (?, ?, ?, ?, ?)");
                    mysqli_stmt_bind_param($s, "sssss", $jenis, $nama, $nomor, $atas, $qr);
                    mysqli_stmt_execute($s);
                    mysqli_stmt_close($s);
                    py_selesai("Metode \"$nama\" ditambahkan.", 'metode');
                }
            }
        }

        if ($aksi === 'metode_toggle' && $id) {
            $s = mysqli_prepare($conn, "UPDATE metode_bayar SET aktif = 1 - aktif WHERE id = ?");
            mysqli_stmt_bind_param($s, "i", $id);
            mysqli_stmt_execute($s);
            mysqli_stmt_close($s);
            py_selesai("Status metode pembayaran diubah.", 'metode');
        }

        if ($aksi === 'metode_hapus' && $id) {
            $s = mysqli_prepare($conn, "SELECT qr FROM metode_bayar WHERE id = ?");
            mysqli_stmt_bind_param($s, "i", $id);
            mysqli_stmt_execute($s);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
            mysqli_stmt_close($s);
            if ($row) {
                $s = mysqli_prepare($conn, "DELETE FROM metode_bayar WHERE id = ?");
                mysqli_stmt_bind_param($s, "i", $id);
                mysqli_stmt_execute($s);
                mysqli_stmt_close($s);
                py_hapus_qr($row['qr'], $dirQr);
            }
            py_selesai("Metode pembayaran dihapus.", 'metode');
        }
    }
}

// ===== DATA UNTUK TAMPILAN =====
$tab = (($_GET['tab'] ?? 'masuk') === 'metode') ? 'metode' : 'masuk';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && strpos($_POST['aksi'] ?? '', 'metode') === 0) $tab = 'metode';
$fb = $_GET['bayar'] ?? '';
if (!isset($daftarBayar[$fb])) $fb = '';

$pesan = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

// ringkasan per status bayar
$sum = ['belum' => ['n' => 0, 'rp' => 0], 'menunggu' => ['n' => 0, 'rp' => 0], 'lunas' => ['n' => 0, 'rp' => 0]];
$q = mysqli_query($conn, "SELECT status_bayar, COUNT(*) AS n, COALESCE(SUM(total_harga), 0) AS rp FROM orders GROUP BY status_bayar");
while ($q && ($r = mysqli_fetch_assoc($q))) { $sum[$r['status_bayar']] = ['n' => (int)$r['n'], 'rp' => (float)$r['rp']]; }

// daftar order (tab Pembayaran Masuk)
$orders = [];
if ($tab === 'masuk') {
    $s = mysqli_prepare($conn, "
        SELECT o.id, o.status, o.status_bayar, o.bukti_bayar, o.dibayar_pada, o.created_at,
               COALESCE(o.total_harga, p.harga) AS total,
               u.nama, u.no_hp, p.nama AS produk
        FROM orders o
        JOIN users u  ON u.id = o.customer_id
        JOIN produk p ON p.id = o.produk_id
        WHERE (? = '' OR o.status_bayar = ?)
        ORDER BY FIELD(o.status_bayar, 'menunggu', 'belum', 'lunas'), o.created_at DESC, o.id DESC
        LIMIT 60");
    mysqli_stmt_bind_param($s, "ss", $fb, $fb);
    mysqli_stmt_execute($s);
    $res = mysqli_stmt_get_result($s);
    while ($r = mysqli_fetch_assoc($res)) $orders[] = $r;
    mysqli_stmt_close($s);
}

// daftar metode pembayaran (tab Metode)
$metode = [];
if ($tab === 'metode') {
    $res = mysqli_query($conn, "SELECT * FROM metode_bayar ORDER BY aktif DESC, id DESC");
    while ($res && ($r = mysqli_fetch_assoc($res))) $metode[] = $r;
}
?>
<style>
  .py{--ink:#3d2a66;--muted:#7a6a9c;--lav:#dccff6;--pink:#fcd5e5;--yel:#fdebb9;--mint:#cdeadb;--blue:#cfe2fb;
      display:flex;flex-direction:column;gap:14px;color:var(--ink)}
  .py a{color:inherit;text-decoration:none}
  @keyframes pyPop{0%{opacity:0;transform:scale(.7) translateY(30px)}60%{opacity:1;transform:scale(1.03) translateY(-3px)}100%{opacity:1;transform:none}}
  .py-pop{animation:pyPop .6s cubic-bezier(.34,1.56,.64,1) backwards;animation-delay:calc(var(--i,0) * .07s)}
  .py-panel{background:#fff;border-radius:22px;padding:16px;box-shadow:0 6px 16px rgba(155,127,214,.12)}
  .py-panel h3{margin:0 0 12px;font-size:15px}
  .py-info{background:#DDF3E8;border:1.5px solid #5FBF9A;color:#1d6b4a;border-radius:14px;padding:9px 14px;font-weight:700;font-size:13px}
  .py-err{background:#FFE1EA;border:1.5px solid #F08DAE;color:#8A1F47;border-radius:14px;padding:9px 14px;font-weight:700;font-size:13px}
  .py-muted{color:var(--muted)}

  /* tab */
  .py-tabs{display:flex;gap:8px;flex-wrap:wrap}
  .py-tab{padding:10px 18px;border-radius:999px;background:#fff;font-weight:800;font-size:13px;box-shadow:0 4px 10px rgba(155,127,214,.12);
          transition:transform .2s cubic-bezier(.34,1.56,.64,1)}
  .py-tab:hover{transform:scale(1.06)}
  .py-tab.on{background:linear-gradient(135deg,#9D87DB,#F08DAE);color:#fff}

  /* ringkasan */
  .py-sum{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px}
  .py-card{background:#fff;border-radius:20px;padding:14px;box-shadow:0 6px 16px rgba(155,127,214,.12);display:flex;flex-direction:column;gap:6px;
           transition:transform .2s,box-shadow .2s}
  .py-card:hover{transform:translateY(-3px);box-shadow:0 10px 22px rgba(155,127,214,.22)}
  .py-card .ic{width:38px;height:38px;border-radius:13px;display:grid;place-items:center;font-size:17px}
  .py-card .lb{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}
  .py-card .nm{font-size:24px;font-weight:800;line-height:1}
  .py-card small{font-size:11.5px;color:var(--muted);font-weight:700}

  /* filter */
  .py-chips{display:flex;gap:8px;flex-wrap:wrap}
  .py-chip{padding:7px 14px;border-radius:999px;background:#faf7ff;border:2px solid #ece4fb;font-weight:800;font-size:12.5px;transition:transform .2s}
  .py-chip:hover{transform:scale(1.06)}
  .py-chip.on{background:#6D58B3;border-color:#6D58B3;color:#fff}

  /* kartu order */
  .py-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:14px}
  .py-o{background:#fff;border-radius:20px;border-left:6px solid #dccff6;padding:14px;box-shadow:0 6px 16px rgba(155,127,214,.12);
        display:flex;flex-direction:column;gap:8px;transition:transform .25s,box-shadow .25s}
  .py-o:hover{transform:translateY(-4px);box-shadow:0 12px 24px rgba(155,127,214,.25)}
  .py-o.belum{border-left-color:#f08cb0;background:#fffafc}
  .py-o.menunggu{border-left-color:#e8a838;background:#fffcf3}
  .py-o.lunas{border-left-color:#5FBF9A}
  .py-top{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap}
  .py-no{font-size:12px;color:var(--muted);font-weight:700}
  .py-badge{padding:3px 12px;border-radius:999px;font-size:11px;font-weight:800}
  .py-badge.belum{background:#fcd5e5;color:#b0507f}
  .py-badge.menunggu{background:#fdebb9;color:#8a6410}
  .py-badge.lunas{background:#cdeadb;color:#2f7a52}
  .py-prd{font-size:16px;font-weight:800;line-height:1.25}
  .py-tot{font-size:20px;font-weight:800;color:#6D58B3}
  .py-cust{font-size:13px}
  .py-bukti{display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:14px;background:#faf7ff;font-size:12.5px;font-weight:700}
  .py-bukti img{width:54px;height:54px;object-fit:cover;border-radius:12px;display:block;transition:transform .25s}
  .py-bukti a:hover img{transform:scale(1.1) rotate(-2deg)}
  .py-edit{display:flex;gap:8px}
  .py-edit input{flex:1;min-width:0;border:2px solid #ece4fb;border-radius:12px;padding:8px 10px;font:inherit;font-size:13px;background:#faf7ff;color:var(--ink);outline:0}
  .py-edit input:focus{border-color:#9b7fd6}
  .py-b{border:2px solid transparent;border-radius:12px;padding:8px 12px;font:inherit;font-weight:800;font-size:12.5px;cursor:pointer;
        transition:transform .2s cubic-bezier(.34,1.56,.64,1)}
  .py-b:hover{transform:scale(1.06)}
  .py-b.ok{background:#cdeadb;color:#2f7a52;border-color:#a9dcc2}
  .py-b.no{background:#fcd5e5;color:#b0507f;border-color:#f4b4d0}
  .py-b.sv{background:#dccff6;color:#6a4fb3;border-color:#c9b8f0}
  .py-b.wa{background:#fff;color:#2f7a52;border-color:#a9dcc2}
  .py-b.cur{box-shadow:0 0 0 3px rgba(155,127,214,.35)}
  .py-acts{display:flex;gap:8px;flex-wrap:wrap}
  .py-acts form{margin:0;flex:1;min-width:84px}
  .py-acts .py-b{width:100%}

  /* metode */
  .py-form{display:grid;grid-template-columns:1fr 1fr;gap:12px}
  .py-form .full{grid-column:1/-1}
  .py-form label{display:block;font-size:12px;font-weight:800;color:var(--muted);margin:0 0 4px 4px}
  .py-form input[type=text],.py-form select{width:100%;box-sizing:border-box;border:2px solid #ece4fb;border-radius:14px;padding:10px 13px;
        font:inherit;font-size:14px;background:#faf7ff;color:var(--ink);outline:0}
  .py-form input:focus,.py-form select:focus{border-color:#9b7fd6}
  .py-form input[type=file]{font-size:13px;max-width:100%}
  .py-submit{border:0;border-radius:14px;padding:12px 22px;font:inherit;font-weight:800;font-size:14px;cursor:pointer;color:#fff;
             background:linear-gradient(135deg,#9D87DB,#F08DAE);transition:transform .2s}
  .py-submit:hover{transform:scale(1.04)}
  .py-mlist{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px}
  .py-m{border-radius:20px;padding:14px;display:flex;flex-direction:column;gap:8px;box-shadow:0 6px 16px rgba(155,127,214,.12);
        transition:transform .25s,box-shadow .25s}
  .py-m:hover{transform:translateY(-4px);box-shadow:0 12px 24px rgba(155,127,214,.25)}
  .py-m.k0{background:#dccff6}.py-m.k1{background:#fcd5e5}.py-m.k2{background:#fdebb9}.py-m.k3{background:#cdeadb}.py-m.k4{background:#cfe2fb}
  .py-m.off{opacity:.55}
  .py-m .jn{font-size:12px;font-weight:800}
  .py-m .nm{font-size:17px;font-weight:800}
  .py-m .no{font-size:15px;font-weight:800;letter-spacing:.5px;overflow-wrap:anywhere}
  .py-m img.qr{width:120px;height:120px;object-fit:cover;border-radius:14px;background:#fff;padding:4px}
  .py-m .tag{align-self:flex-start;background:#fff;border-radius:999px;padding:2px 10px;font-size:11px;font-weight:800}
  .py-m .tag.off{color:#b0507f}
  .py-m .tag.on{color:#2f7a52}
  .py-mact{display:flex;gap:8px;margin-top:auto}
  .py-mact form{margin:0;flex:1}
  .py-mact .py-b{width:100%;background:#fff;color:var(--ink)}
  .py-mact .py-b.del{background:#e5527f;color:#fff}
  @media (max-width:560px){.py-form{grid-template-columns:1fr}}
  @media (prefers-reduced-motion:reduce){.py-pop{animation:none}}
</style>

<div class="py">

  <?php if ($pesan): ?><div class="py-info"><?= e($pesan) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="py-err"><?= e($error) ?></div><?php endif; ?>

  <div class="py-tabs py-pop" style="--i:0">
    <a class="py-tab <?= $tab === 'masuk' ? 'on' : '' ?>" href="data_payment.php?tab=masuk">💰 Pembayaran Masuk</a>
    <a class="py-tab <?= $tab === 'metode' ? 'on' : '' ?>" href="data_payment.php?tab=metode">💳 Metode Pembayaran</a>
  </div>

  <!-- ===== RINGKASAN ===== -->
  <div class="py-sum">
    <div class="py-card py-pop" style="--i:1">
      <div class="ic" style="background:#fcd5e5">⏳</div>
      <div class="lb">Belum Bayar</div>
      <div class="nm"><?= $sum['belum']['n'] ?></div>
      <small><?= py_rp($sum['belum']['rp']) ?></small>
    </div>
    <div class="py-card py-pop" style="--i:2">
      <div class="ic" style="background:#fdebb9">🔎</div>
      <div class="lb">Perlu Dicek</div>
      <div class="nm"><?= $sum['menunggu']['n'] ?></div>
      <small><?= py_rp($sum['menunggu']['rp']) ?></small>
    </div>
    <div class="py-card py-pop" style="--i:3">
      <div class="ic" style="background:#cdeadb">✅</div>
      <div class="lb">Lunas</div>
      <div class="nm"><?= $sum['lunas']['n'] ?></div>
      <small><?= py_rp($sum['lunas']['rp']) ?></small>
    </div>
  </div>

<?php if ($tab === 'masuk'): ?>

  <!-- ===== PEMBAYARAN MASUK ===== -->
  <div class="py-panel py-pop" style="--i:4">
    <div class="py-chips">
      <a class="py-chip <?= $fb === '' ? 'on' : '' ?>" href="data_payment.php?tab=masuk">Semua</a>
      <?php foreach ($daftarBayar as $k => $lbl): ?>
        <a class="py-chip <?= $fb === $k ? 'on' : '' ?>" href="data_payment.php?tab=masuk&bayar=<?= $k ?>"><?= e($lbl) ?></a>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if (!$orders): ?>
    <div class="py-panel py-muted py-pop" style="--i:5">Belum ada order yang cocok.</div>
  <?php endif; ?>

  <div class="py-list">
    <?php foreach ($orders as $i => $o):
        $bukti = (!empty($o['bukti_bayar']) && preg_match('/^[A-Za-z0-9._-]+$/', $o['bukti_bayar'])) ? $o['bukti_bayar'] : '';
        $wa = py_wa($o['no_hp']);
    ?>
      <div class="py-o <?= e($o['status_bayar']) ?> py-pop" style="--i:<?= min($i + 5, 14) ?>">
        <div class="py-top">
          <span class="py-no">Order #<?= (int)$o['id'] ?> · <?= e(date('d M Y, H:i', strtotime($o['created_at']))) ?></span>
          <span class="py-badge <?= e($o['status_bayar']) ?>"><?= e($daftarBayar[$o['status_bayar']]) ?></span>
        </div>
        <div class="py-prd"><?= e($o['produk']) ?></div>
        <div class="py-tot"><?= py_rp($o['total']) ?></div>
        <div class="py-cust"><b><?= e($o['nama']) ?></b> <span class="py-muted">· order <?= e($o['status']) ?></span></div>

        <div class="py-bukti">
          <?php if ($bukti): ?>
            <a href="<?= $webBukti . e($bukti) ?>" target="_blank" rel="noopener"><img src="<?= $webBukti . e($bukti) ?>" alt="Bukti bayar"></a>
            <span>Bukti bayar dari customer. Ketuk untuk memperbesar.</span>
          <?php else: ?>
            <span class="py-muted">Belum ada bukti bayar.</span>
          <?php endif; ?>
        </div>

        <form method="post" class="py-edit">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="aksi" value="total">
          <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
          <input type="hidden" name="f" value="<?= e($fb) ?>">
          <input type="number" name="total" min="0" value="<?= (int)$o['total'] ?>" title="Total harga final (termasuk promo / biaya Inrush)">
          <button class="py-b sv" type="submit">Simpan total</button>
        </form>

        <div class="py-acts">
          <?php foreach (['lunas' => ['ok', '✓ Lunas'], 'belum' => ['no', 'Belum bayar']] as $k => $btn): ?>
            <form method="post">
              <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
              <input type="hidden" name="aksi" value="bayar">
              <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
              <input type="hidden" name="f" value="<?= e($fb) ?>">
              <input type="hidden" name="status_bayar" value="<?= $k ?>">
              <button class="py-b <?= $btn[0] ?> <?= $o['status_bayar'] === $k ? 'cur' : '' ?>" type="submit"><?= $btn[1] ?></button>
            </form>
          <?php endforeach; ?>
          <?php if ($wa): ?><a class="py-b wa" style="text-align:center;flex:none" target="_blank" rel="noopener" href="<?= e($wa) ?>">WA</a><?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

<?php else: ?>

  <!-- ===== METODE PEMBAYARAN ===== -->
  <div class="py-panel py-pop" style="--i:4">
    <h3>➕ Tambah Metode Pembayaran</h3>
    <form method="post" enctype="multipart/form-data" class="py-form" autocomplete="off">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="aksi" value="metode_tambah">
      <div>
        <label>Jenis</label>
        <select name="jenis">
          <?php foreach ($jenisLabel as $k => $lbl): ?><option value="<?= $k ?>"><?= e($lbl) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div>
        <label>Nama (BCA, DANA, QRIS...)</label>
        <input type="text" name="nama" maxlength="60" placeholder="contoh: DANA" required>
      </div>
      <div>
        <label>Nomor rekening / HP</label>
        <input type="text" name="nomor" maxlength="60" placeholder="contoh: 081234567890" inputmode="numeric">
      </div>
      <div>
        <label>Atas nama</label>
        <input type="text" name="atas_nama" maxlength="80" placeholder="contoh: Jeanne Lumière">
      </div>
      <div class="full">
        <label>Gambar QR (opsional, untuk QRIS)</label>
        <input type="file" name="qr" accept="image/*">
      </div>
      <div class="full"><button class="py-submit" type="submit">Tambah Metode</button></div>
    </form>
  </div>

  <?php if (!$metode): ?>
    <div class="py-panel py-muted py-pop" style="--i:5">Belum ada metode pembayaran. Tambahkan dulu supaya customer tahu ke mana harus membayar.</div>
  <?php endif; ?>

  <div class="py-mlist">
    <?php foreach ($metode as $i => $m): ?>
      <div class="py-m k<?= $i % 5 ?> <?= $m['aktif'] ? '' : 'off' ?> py-pop" style="--i:<?= min($i + 5, 14) ?>">
        <span class="jn"><?= e($jenisLabel[$m['jenis']] ?? $m['jenis']) ?></span>
        <span class="nm"><?= e($m['nama']) ?></span>
        <?php if ($m['nomor'] !== null && $m['nomor'] !== ''): ?><span class="no"><?= e($m['nomor']) ?></span><?php endif; ?>
        <?php if ($m['atas_nama'] !== null && $m['atas_nama'] !== ''): ?><span class="py-muted" style="font-weight:700;font-size:13px">a.n. <?= e($m['atas_nama']) ?></span><?php endif; ?>
        <?php if ($m['qr'] && preg_match('/^[a-f0-9]{16}\.(jpg|png|webp|gif)$/', $m['qr'])): ?>
          <a href="<?= $webQr . e($m['qr']) ?>" target="_blank" rel="noopener"><img class="qr" src="<?= $webQr . e($m['qr']) ?>" alt="QR <?= e($m['nama']) ?>"></a>
        <?php endif; ?>
        <span class="tag <?= $m['aktif'] ? 'on' : 'off' ?>"><?= $m['aktif'] ? '● Aktif (tampil ke customer)' : '○ Nonaktif' ?></span>
        <div class="py-mact">
          <form method="post">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="aksi" value="metode_toggle">
            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
            <button class="py-b" type="submit"><?= $m['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
          </form>
          <form method="post" onsubmit="return confirm('Hapus metode pembayaran ini?')">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="aksi" value="metode_hapus">
            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
            <button class="py-b del" type="submit">Hapus</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

<?php endif; ?>

</div>

<?php include __DIR__ . "/../layouts/admin_footer.php"; ?>