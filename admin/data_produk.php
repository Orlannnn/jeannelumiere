<?php
ob_start(); // supaya redirect setelah simpan tetap bisa jalan
$judul = "Data Produk";
$aktif = "produk";
include __DIR__ . "/../layouts/admin_header.php";

$dirFisik = __DIR__ . "/../uploads/produk/";
$dirWeb   = "../uploads/produk/";
$imgHasil = "../hasil_img.php?id=";   // endpoint gambar hasil (di folder utama)

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf'];

// Kolom harga promo per produk (dibuat otomatis kalau belum ada)
try {
    $cekKol = mysqli_query($conn, "SHOW COLUMNS FROM produk LIKE 'harga_promo'");
    if ($cekKol && mysqli_num_rows($cekKol) === 0) {
        mysqli_query($conn, "ALTER TABLE produk ADD COLUMN harga_promo INT NULL DEFAULT NULL");
    }
} catch (mysqli_sql_exception $ex) { /* abaikan */ }

// ===== FUNGSI FOTO UTAMA (disimpan sebagai file) =====
function simpanFoto($file, $dir, &$err) {
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $err = ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE)
            ? "Ukuran foto terlalu besar." : "Upload foto gagal.";
        return null;
    }
    if ($file['size'] > 3 * 1024 * 1024) { $err = "Ukuran foto maksimal 3 MB."; return null; }

    $info = @getimagesize($file['tmp_name']);
    $tipe = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
    if (!$info || !isset($tipe[$info[2]])) { $err = "Format foto harus JPG, PNG, WEBP, atau GIF."; return null; }

    if (!is_dir($dir) && !mkdir($dir, 0755, true)) { $err = "Folder uploads tidak bisa dibuat."; return null; }

    $nama = bin2hex(random_bytes(8)) . '.' . $tipe[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], $dir . $nama)) { $err = "Gagal menyimpan foto."; return null; }
    return $nama;
}
function hapusFoto($nama, $dir) {
    if ($nama && preg_match('/^[a-f0-9]{16}\.(jpg|png|webp|gif)$/', $nama) && is_file($dir . $nama)) unlink($dir . $nama);
}

// ===== FUNGSI FOTO HASIL (banyak foto, disimpan di database) =====
function prosesHasil($tmp, &$mime) {
    $info = @getimagesize($tmp);
    $ok   = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF];
    if (!$info || !in_array($info[2], $ok, true)) return null;
    $data = file_get_contents($tmp);
    // perkecil ke lebar maks 900px dan jadikan JPEG supaya database tidak bengkak
    if (function_exists('imagecreatefromstring') && ($im = @imagecreatefromstring($data))) {
        $w = imagesx($im); $h = imagesy($im);
        $s = min(1, 900 / $w); $nw = (int)round($w * $s); $nh = (int)round($h * $s);
        $c = imagecreatetruecolor($nw, $nh);
        imagefill($c, 0, 0, imagecolorallocate($c, 255, 255, 255));
        imagecopyresampled($c, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
        ob_start(); imagejpeg($c, null, 85); $out = ob_get_clean();
        $mime = 'image/jpeg';
        return $out;
    }
    $mime = $info['mime'];
    return $data;
}
// return jumlah berhasil; $gagal diisi jumlah yang gagal
function simpanHasil($conn, $pid, $files, &$gagal) {
    $ok = 0; $gagal = 0;
    if (!$files || !isset($files['tmp_name']) || !is_array($files['tmp_name'])) return 0;
    foreach ($files['tmp_name'] as $i => $tmp) {
        $e = $files['error'][$i];
        if ($e === UPLOAD_ERR_NO_FILE) continue;
        if ($e !== UPLOAD_ERR_OK || $files['size'][$i] > 3 * 1024 * 1024) { $gagal++; continue; }
        $bin = prosesHasil($tmp, $mime);
        if ($bin === null) { $gagal++; continue; }
        try {
            $null = null;
            $s = mysqli_prepare($conn, "INSERT INTO produk_hasil (produk_id, mime, gambar) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($s, "isb", $pid, $mime, $null);
            mysqli_stmt_send_long_data($s, 2, $bin);
            mysqli_stmt_execute($s);
            mysqli_stmt_close($s);
            $ok++;
        } catch (mysqli_sql_exception $ex) { $gagal++; }
    }
    return $ok;
}

function ambilProduk($conn, $id) {
    $s = mysqli_prepare($conn, "SELECT * FROM produk WHERE id = ?");
    mysqli_stmt_bind_param($s, "i", $id);
    mysqli_stmt_execute($s);
    $r = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
    mysqli_stmt_close($s);
    return $r;
}
function selesai($pesan, $ke = "data_produk.php") {
    $_SESSION['flash'] = $pesan;
    header("Location: " . $ke);
    exit;
}

$error = "";
$errId = null;   // id produk yang formnya error (0 = form tambah), null = tidak ada
$f = ['id' => 0, 'nama' => '', 'harga' => '', 'harga_promo' => '', 'deskripsi' => '', 'foto' => ''];

// ===== PROSES FORM =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        $error = "Sesi tidak valid, muat ulang halaman.";
    } else {
        $aksi = $_POST['aksi'] ?? '';
        $id   = (int)($_POST['id'] ?? 0);

        // hapus satu foto hasil
        if (isset($_POST['hapus_hasil'])) {
            $hid = (int)$_POST['hapus_hasil'];
            $s = mysqli_prepare($conn, "DELETE FROM produk_hasil WHERE id = ? AND produk_id = ?");
            mysqli_stmt_bind_param($s, "ii", $hid, $id);
            mysqli_stmt_execute($s);
            mysqli_stmt_close($s);
            selesai("Foto hasil dihapus.", "data_produk.php?buka=" . $id);
        }

        if ($aksi === 'hapus') {
            $p = ambilProduk($conn, $id);
            if ($p) {
                $s = mysqli_prepare($conn, "DELETE FROM produk WHERE id = ?");
                mysqli_stmt_bind_param($s, "i", $id);
                mysqli_stmt_execute($s);
                mysqli_stmt_close($s);
                try {
                    $s = mysqli_prepare($conn, "DELETE FROM produk_hasil WHERE produk_id = ?");
                    mysqli_stmt_bind_param($s, "i", $id);
                    mysqli_stmt_execute($s);
                    mysqli_stmt_close($s);
                } catch (mysqli_sql_exception $ex) { /* tabel hasil belum ada */ }
                hapusFoto($p['foto'], $dirFisik);
                selesai("Produk berhasil dihapus.");
            }
            selesai("Produk tidak ditemukan.");
        }

        if ($aksi === 'tambah' || $aksi === 'ubah') {
            $nama  = trim($_POST['nama'] ?? '');
            $harga = (int)preg_replace('/\D/', '', $_POST['harga'] ?? '0');
            $desk  = trim($_POST['deskripsi'] ?? '');
            $hp    = (int)preg_replace('/\D/', '', $_POST['harga_promo'] ?? '');
            $hp    = $hp > 0 ? $hp : null;   // kosong = tidak ada harga promo
            $f = ['id' => $id, 'nama' => $nama, 'harga' => $harga, 'harga_promo' => $hp ?? '', 'deskripsi' => $desk, 'foto' => ''];
            $errId = ($aksi === 'tambah') ? 0 : $id;

            $lama = null;
            if ($aksi === 'ubah') {
                $lama = ambilProduk($conn, $id);
                if (!$lama) selesai("Produk tidak ditemukan.");
                $f['foto'] = $lama['foto'];
            }

            if ($nama === '') {
                $error = "Nama produk wajib diisi.";
            } elseif (strlen($nama) > 100) {
                $error = "Nama produk terlalu panjang (maks. 100 karakter).";
            } elseif ($hp !== null && $hp >= $harga) {
                $error = "Harga promo harus lebih kecil dari harga asli.";
            } else {
                $baru = simpanFoto($_FILES['foto'] ?? null, $dirFisik, $error);
                if ($error === '') {
                    try {
                        if ($aksi === 'tambah') {
                            $s = mysqli_prepare($conn, "INSERT INTO produk (nama, deskripsi, harga, harga_promo, foto) VALUES (?, ?, ?, ?, ?)");
                            mysqli_stmt_bind_param($s, "ssiis", $nama, $desk, $harga, $hp, $baru);
                        } elseif ($baru) {
                            $s = mysqli_prepare($conn, "UPDATE produk SET nama = ?, deskripsi = ?, harga = ?, harga_promo = ?, foto = ? WHERE id = ?");
                            mysqli_stmt_bind_param($s, "ssiisi", $nama, $desk, $harga, $hp, $baru, $id);
                        } else {
                            $s = mysqli_prepare($conn, "UPDATE produk SET nama = ?, deskripsi = ?, harga = ?, harga_promo = ? WHERE id = ?");
                            mysqli_stmt_bind_param($s, "ssiii", $nama, $desk, $harga, $hp, $id);
                        }
                        mysqli_stmt_execute($s);
                        $pid = ($aksi === 'tambah') ? (int)mysqli_insert_id($conn) : $id;
                        mysqli_stmt_close($s);
                        if ($aksi === 'ubah' && $baru) hapusFoto($lama['foto'], $dirFisik);
                    } catch (mysqli_sql_exception $ex) {
                        hapusFoto($baru, $dirFisik);
                        $error = "Gagal menyimpan produk, coba lagi.";
                    }

                    if ($error === '') {
                        // simpan foto hasil (boleh lebih dari 1)
                        $ok = simpanHasil($conn, $pid, $_FILES['hasil'] ?? null, $gagal);
                        $msg = $aksi === 'tambah' ? "Produk berhasil ditambahkan." : "Produk berhasil diperbarui.";
                        if ($ok)    $msg .= " $ok foto hasil ditambahkan.";
                        if ($gagal) $msg .= " $gagal foto hasil gagal (maks. 3 MB, format JPG/PNG/WEBP/GIF).";
                        selesai($msg, "data_produk.php?buka=" . $pid);
                    }
                }
            }
        }
    }
}

// kartu mana yang dibuka setelah redirect
$buka = (int)($_GET['buka'] ?? $_GET['edit'] ?? 0);

// semua foto hasil, dikelompokkan per produk
$hasilMap = [];
try {
    $q = mysqli_query($conn, "SELECT id, produk_id FROM produk_hasil ORDER BY id DESC");
    while ($q && ($r = mysqli_fetch_assoc($q))) $hasilMap[(int)$r['produk_id']][] = (int)$r['id'];
} catch (mysqli_sql_exception $ex) { /* tabel belum dibuat */ }

// promo hari ini aktif? (diisi di Dashboard)
date_default_timezone_set('Asia/Jakarta');
$promoOn = false;
$prx = [];
$qpx = mysqli_query($conn, "SELECT nama, nilai FROM pengaturan_toko WHERE nama IN ('promo_teks','promo_tanggal')");
while ($qpx && ($rpx = mysqli_fetch_assoc($qpx))) { $prx[$rpx['nama']] = $rpx['nilai']; }
if (($prx['promo_tanggal'] ?? '') === date('Y-m-d') && trim($prx['promo_teks'] ?? '') !== '') { $promoOn = true; }

$pesan = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$hasil = mysqli_query($conn, "SELECT * FROM produk ORDER BY created_at DESC, id DESC");
$total = mysqli_num_rows($hasil);

// ===== Form di dalam kartu (dipakai untuk tambah & edit) =====
function formProduk($mode, $d, $hasilIds, $csrf, $dirWeb, $imgHasil, $err) { ?>
  <form method="post" enctype="multipart/form-data" autocomplete="off" class="pr-form">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="aksi" value="<?= e($mode) ?>">
    <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">

    <?php if ($err): ?><div class="err"><?= e($err) ?></div><?php endif; ?>

    <div class="pr-2col">
      <div>
        <label class="l">Nama Produk</label>
        <input type="text" name="nama" maxlength="100" value="<?= e($d['nama']) ?>" placeholder="contoh: Icon Store" required>
      </div>
      <div>
        <label class="l">Harga (Rp)</label>
        <input type="number" name="harga" min="0" value="<?= e($d['harga']) ?>" placeholder="25000">
      </div>
    </div>

    <div class="pr-2col">
      <div>
        <label class="l">Harga Promo (Rp)</label>
        <input type="number" name="harga_promo" min="0" value="<?= e($d['harga_promo'] ?? '') ?>" placeholder="kosongkan jika tidak ada">
      </div>
      <div class="pr-note" style="align-self:end;margin:0 0 10px">Harga asli otomatis dicoret dan diganti harga ini saat Promo Hari Ini di Dashboard aktif.</div>
    </div>

    <label class="l">Deskripsi</label>
    <textarea name="deskripsi" placeholder="Jelaskan produk desainmu"><?= e($d['deskripsi']) ?></textarea>

    <label class="l">Foto Produk (utama)</label>
    <div class="pr-fotobox">
      <div class="pr-prev"><?php if ($d['foto']): ?><img src="<?= $dirWeb . e($d['foto']) ?>" alt=""><?php else: ?>🖼️<?php endif; ?></div>
      <div>
        <input type="file" name="foto" accept="image/*">
        <div class="pr-note">JPG, PNG, WEBP, atau GIF. Maks. 3 MB.<?= $mode === 'ubah' ? ' Kosongkan jika tidak ingin ganti.' : '' ?></div>
      </div>
    </div>

    <label class="l">Foto Hasil / Contoh Desain</label>
    <div class="pr-hgrid">
      <?php foreach ($hasilIds as $k => $hid): ?>
        <div class="pr-h" style="--k:<?= min($k, 8) ?>">
          <img src="<?= $imgHasil . (int)$hid ?>" alt="" loading="lazy">
          <button type="button" class="pr-x" data-hid="<?= (int)$hid ?>" title="Hapus foto">×</button>
        </div>
      <?php endforeach; ?>
      <label class="pr-add" style="--k:<?= min(count($hasilIds), 8) ?>">
        <span class="plus">＋</span><span>Tambah Foto</span>
        <input type="file" name="hasil[]" accept="image/*" multiple hidden>
      </label>
    </div>
    <div class="pr-note">Bisa pilih banyak foto sekaligus (maks. 3 MB per foto). Klik <b>Simpan</b> untuk mengunggah.</div>

    <div class="pr-btns">
      <button type="submit" class="pr-btn simpan"><?= $mode === 'ubah' ? 'Simpan' : 'Tambah Produk' ?></button>
      <?php if ($mode === 'ubah'): ?><button type="button" class="pr-btn hapus" data-hapus>Hapus Produk</button><?php endif; ?>
    </div>
  </form>
<?php }
?>
<style>
  /* ===== ANIMASI POP UP ===== */
  @keyframes prPop{
    0%  {opacity:0;transform:scale(.7) translateY(30px)}
    60% {opacity:1;transform:scale(1.03) translateY(-3px)}
    100%{opacity:1;transform:none}
  }
  @keyframes prOpen{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:none}}

  .pr-list{display:flex;flex-direction:column;gap:12px}
  .pr{background:#fff;border-radius:26px;box-shadow:0 6px 18px rgba(155,127,214,.14);overflow:hidden;color:#3d2a66;margin-bottom:12px;
      transition:transform .2s,box-shadow .2s;
      animation:prPop .6s cubic-bezier(.34,1.56,.64,1) backwards;animation-delay:calc(var(--i,0) * .07s)}
  .pr-list .pr{margin-bottom:0}
  .pr:hover{transform:translateY(-2px);box-shadow:0 10px 24px rgba(155,127,214,.22)}
  .pr[open]{box-shadow:0 12px 28px rgba(155,127,214,.26)}

  /* baris ringkas (yang dipencet) */
  .pr summary{list-style:none;display:flex;align-items:center;gap:14px;padding:14px;cursor:pointer;-webkit-tap-highlight-color:transparent}
  .pr summary::-webkit-details-marker{display:none}
  .pr summary::marker{content:""}
  .pr-thumb{flex:none;width:92px;height:92px;border-radius:20px;background:#ede6fb;display:flex;align-items:center;justify-content:center;font-size:32px;overflow:hidden;
            transition:transform .3s cubic-bezier(.34,1.56,.64,1)}
  .pr summary:hover .pr-thumb{transform:scale(1.07) rotate(-2deg)}
  .pr-thumb img{width:100%;height:100%;object-fit:cover;display:block}
  .pr-info{flex:1;min-width:0;display:flex;flex-direction:column;gap:3px}
  .pr-nama{font-size:16px;font-weight:800;overflow-wrap:anywhere}
  .pr-harga{font-weight:800;font-size:13px;color:#7a5bc0}
  .pr-coret{color:#a59bc0;font-weight:600;margin-right:6px}
  .pr-desk{font-size:12.5px;color:#7a6a9c;line-height:1.4;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
  .pr-meta{font-size:11px;color:#9a8cc0;font-weight:700}
  .pr-chev{flex:none;width:30px;height:30px;border-radius:50%;background:#f3effb;color:#9b7fd6;display:grid;place-items:center;font-weight:800;transition:transform .25s}
  .pr[open] .pr-chev{transform:rotate(180deg)}
  .pr[open] > summary{border-bottom:1px solid #f0eaf9}

  /* kartu tambah produk */
  .pr-baru{--i:0}
  .pr-baru > summary{background:linear-gradient(135deg,#dcd0f5,#fcd3e3)}
  .pr-baru .pr-thumb{background:#fff;color:#9b7fd6;font-size:38px;font-weight:800}

  /* isi form yang memanjang */
  .pr-form{padding:6px 16px 18px;animation:prOpen .25s ease}
  .pr-form label.l{display:block;font-size:12px;font-weight:800;color:#7a6a9c;margin:12px 0 5px 4px}
  .pr-form input[type=text],.pr-form input[type=number],.pr-form textarea{
    width:100%;box-sizing:border-box;border:2px solid #ece4fb;border-radius:14px;padding:10px 13px;font:inherit;font-size:14px;
    background:#faf7ff;color:#3d2a66;outline:0}
  .pr-form textarea{min-height:84px;resize:vertical}
  .pr-form input:focus,.pr-form textarea:focus{border-color:#9b7fd6}
  .pr-2col{display:grid;grid-template-columns:1fr 1fr;gap:12px}
  .pr-fotobox{display:flex;gap:14px;align-items:center;flex-wrap:wrap}
  .pr-prev{width:110px;height:110px;border-radius:18px;border:2px dashed #d9cdf3;background:#faf7ff;display:flex;align-items:center;justify-content:center;font-size:30px;overflow:hidden;flex:none}
  .pr-prev img{width:100%;height:100%;object-fit:cover}
  .pr-fotobox input[type=file]{font-size:13px;max-width:100%}
  .pr-note{font-size:11.5px;color:#9a8cc0;margin-top:6px;line-height:1.4}

  /* foto hasil: muncul satu per satu saat kartu dibuka */
  .pr-hgrid{display:flex;flex-wrap:wrap;gap:10px}
  .pr[open] .pr-h,.pr[open] .pr-add{animation:prPop .45s cubic-bezier(.34,1.56,.64,1) backwards;animation-delay:calc(.1s + var(--k,0) * .06s)}
  .pr-h{position:relative;width:96px;height:128px;border-radius:18px;overflow:hidden;background:#ede6fb;border:2px solid #e4dbf7;flex:none;
        transition:transform .25s cubic-bezier(.34,1.56,.64,1)}
  .pr-h:hover{transform:scale(1.05) rotate(-1.5deg)}
  .pr-h img{width:100%;height:100%;object-fit:cover;display:block}
  .pr-h.baru{border-style:dashed;border-color:#b9a3ec}
  .pr-x{position:absolute;top:5px;right:5px;width:26px;height:26px;padding:0;border:0;border-radius:50%;background:#fff;color:#c0264f;
        font-weight:800;font-size:17px;line-height:1;cursor:pointer;box-shadow:0 2px 6px rgba(0,0,0,.25)}
  .pr-add{width:96px;height:128px;border-radius:18px;border:2px dashed #b9a3ec;background:#f6f1fd;color:#7a5bc0;cursor:pointer;
          display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;font-size:11px;font-weight:800;flex:none;margin:0;
          transition:transform .25s cubic-bezier(.34,1.56,.64,1),background .2s}
  .pr-add:hover{transform:scale(1.07);background:#ede6fb}
  .pr-add .plus{font-size:26px;line-height:1}

  .pr-btns{display:flex;gap:10px;margin-top:18px;flex-wrap:wrap}
  .pr-btn{border:2px solid transparent;border-radius:14px;padding:11px 24px;font:inherit;font-weight:800;font-size:14px;cursor:pointer;
          transition:transform .2s}
  .pr-btn:hover{transform:scale(1.05)}
  .pr-btn.simpan{background:#fdebb9;color:#8a6410;border-color:#f6dd8e;box-shadow:0 6px 14px rgba(245,184,61,.25)}
  .pr-btn.hapus{background:#fcd5e5;color:#b0507f;border-color:#f4b4d0}

  .err{background:#ffe4ee;border:1px solid #c0264f;color:#8a1236;padding:9px 14px;border-radius:14px;margin:10px 0 4px;font-size:13px}
  @media (max-width:520px){.pr-2col{grid-template-columns:1fr}.pr-thumb{width:78px;height:78px}}

  @media (prefers-reduced-motion:reduce){
    .pr,.pr-form,.pr[open] .pr-h,.pr[open] .pr-add{animation:none}
  }
</style>

<?php if ($pesan): ?><div class="info"><?= e($pesan) ?></div><?php endif; ?>
<?php if ($error && $errId === null): ?><div class="err"><?= e($error) ?></div><?php endif; ?>

<!-- ===== TAMBAH PRODUK ===== -->
<details class="pr pr-baru" id="prbaru" <?= $errId === 0 ? 'open' : '' ?>>
  <summary>
    <div class="pr-thumb">＋</div>
    <div class="pr-info">
      <span class="pr-nama">Tambah Produk</span>
      <span class="pr-desk">Isi nama, harga, deskripsi, dan foto produk baru.</span>
    </div>
    <span class="pr-chev">⌄</span>
  </summary>
  <?php formProduk('tambah', $errId === 0 ? $f : ['id'=>0,'nama'=>'','harga'=>'','harga_promo'=>'','deskripsi'=>'','foto'=>''], [], $csrf, $dirWeb, $imgHasil, $errId === 0 ? $error : ''); ?>
</details>

<p style="margin:6px 4px 12px;font-size:12px;color:#7a6a9c">Total: <?= $total ?> produk</p>

<!-- ===== DAFTAR PRODUK ===== -->
<div class="pr-list">
  <?php if ($total === 0): ?>
    <div class="pr" style="padding:18px;color:#7a6a9c;--i:1">Belum ada produk. Tambahkan produk pertamamu di atas.</div>
  <?php endif; ?>

  <?php $n = 0; while ($p = mysqli_fetch_assoc($hasil)):
    $pid = (int)$p['id'];
    $adaErr = ($errId !== null && $errId === $pid);
    $d = $adaErr ? $f : ['id'=>$pid,'nama'=>$p['nama'],'harga'=>$p['harga'],'harga_promo'=>($p['harga_promo'] ?? ''),'deskripsi'=>$p['deskripsi'],'foto'=>$p['foto']];
    $d['foto'] = $p['foto'];
    $ids = $hasilMap[$pid] ?? [];
  ?>
    <details class="pr" id="pr<?= $pid ?>" style="--i:<?= min(++$n, 10) ?>" <?= ($buka === $pid || $adaErr) ? 'open' : '' ?>>
      <summary>
        <div class="pr-thumb"><?php if ($p['foto']): ?><img src="<?= $dirWeb . e($p['foto']) ?>" alt="<?= e($p['nama']) ?>" loading="lazy"><?php else: ?>🖼️<?php endif; ?></div>
        <div class="pr-info">
          <span class="pr-nama"><?= e($p['nama']) ?></span>
          <?php $hpP = (int)($p['harga_promo'] ?? 0); ?>
          <?php if ($hpP > 0 && $promoOn): ?>
            <span class="pr-harga"><s class="pr-coret">Rp <?= number_format((int)$p['harga'], 0, ',', '.') ?></s> Rp <?= number_format($hpP, 0, ',', '.') ?></span>
          <?php else: ?>
            <span class="pr-harga">Rp <?= number_format((int)$p['harga'], 0, ',', '.') ?></span>
            <?php if ($hpP > 0): ?><span class="pr-meta">🏷️ Harga promo: Rp <?= number_format($hpP, 0, ',', '.') ?> (aktif saat ada promo)</span><?php endif; ?>
          <?php endif; ?>
          <span class="pr-desk"><?= e($p['deskripsi'] ?: '-') ?></span>
          <?php if ($ids): ?><span class="pr-meta">🖼️ <?= count($ids) ?> foto hasil</span><?php endif; ?>
        </div>
        <span class="pr-chev">⌄</span>
      </summary>
      <?php formProduk('ubah', $d, $ids, $csrf, $dirWeb, $imgHasil, $adaErr ? $error : ''); ?>
    </details>
  <?php endwhile; ?>
</div>

<script>
(function(){
  var cards = document.querySelectorAll('details.pr');

  // hanya satu kartu terbuka dalam satu waktu
  Array.prototype.forEach.call(cards, function(c){
    c.addEventListener('toggle', function(){
      if (!c.open) return;
      Array.prototype.forEach.call(cards, function(o){ if (o !== c) o.open = false; });
    });
  });

  Array.prototype.forEach.call(document.querySelectorAll('.pr-form'), function(form){
    // pratinjau foto utama
    var foto = form.querySelector('input[name="foto"]');
    var prev = form.querySelector('.pr-prev');
    foto.addEventListener('change', function(){
      var f = this.files[0]; if (!f) return;
      var r = new FileReader();
      r.onload = function(e){ prev.innerHTML = '<img src="' + e.target.result + '" alt="">'; };
      r.readAsDataURL(f);
    });

    // pratinjau foto hasil baru (sebelum disimpan)
    var hasil = form.querySelector('input[name="hasil[]"]');
    var grid  = form.querySelector('.pr-hgrid');
    var add   = form.querySelector('.pr-add');
    hasil.addEventListener('change', function(){
      Array.prototype.forEach.call(grid.querySelectorAll('.pr-h.baru'), function(n){ n.remove(); });
      Array.prototype.forEach.call(this.files, function(f){
        var r = new FileReader();
        r.onload = function(e){
          var d = document.createElement('div'); d.className = 'pr-h baru';
          var im = document.createElement('img'); im.src = e.target.result; im.alt = '';
          d.appendChild(im); grid.insertBefore(d, add);
        };
        r.readAsDataURL(f);
      });
    });

    // hapus satu foto hasil
    Array.prototype.forEach.call(form.querySelectorAll('.pr-x'), function(b){
      b.addEventListener('click', function(){
        if (!confirm('Hapus foto hasil ini?')) return;
        var h = document.createElement('input');
        h.type = 'hidden'; h.name = 'hapus_hasil'; h.value = b.getAttribute('data-hid');
        form.appendChild(h);
        form.submit();
      });
    });

    // hapus produk
    var hp = form.querySelector('[data-hapus]');
    if (hp) hp.addEventListener('click', function(){
      if (!confirm('Hapus produk ini beserta semua fotonya?')) return;
      form.querySelector('input[name="aksi"]').value = 'hapus';
      form.submit();
    });
  });

  // setelah simpan, gulir ke kartu yang terbuka
  var terbuka = document.querySelector('details.pr[open]');
  if (terbuka) setTimeout(function(){ terbuka.scrollIntoView({block:'start'}); }, 80);
})();
</script>

<?php include __DIR__ . "/../layouts/admin_footer.php"; ?>