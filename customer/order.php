<?php
ob_start();
$judul = 'Format Order';
require __DIR__ . '/partials/header.php';
require_once __DIR__ . '/../config/stamp_helper.php';

$error = '';
$rush_map = array('brutal' => 7000, 'biasa' => 4000, 'no' => 0);

function tema_ultah($nama) {
    foreach (array('birthday', 'ultah', 'ulang tahun') as $k) {
        if (stripos((string)$nama, $k) !== false) return true;
    }
    return false;
}
function isi($k) {
    return e(isset($_POST[$k]) ? $_POST[$k] : '');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && (int)(isset($_SERVER['CONTENT_LENGTH']) ? $_SERVER['CONTENT_LENGTH'] : 0) > 0) {
        $error = 'Total ukuran foto terlalu besar. Kurangi jumlah atau ukuran fotonya.';
    } elseif (!$toko_open) {
        $error = 'Toko lagi tutup. Pesanan baru belum bisa dibuat.';
    } else {
        $nama_store = trim(isset($_POST['nama_store']) ? $_POST['nama_store'] : '');
        $karakter   = trim(isset($_POST['karakter']) ? $_POST['karakter'] : '');
        $warna      = trim(isset($_POST['warna']) ? $_POST['warna'] : '');
        $cat        = trim(isset($_POST['catatan']) ? $_POST['catatan'] : '');
        $tid        = (int)(isset($_POST['tema_id']) ? $_POST['tema_id'] : 0);
        $rush_in    = isset($_POST['rush']) ? (array)$_POST['rush'] : array();

        // produk + jumlah
        $qty = array();
        $qty_in = isset($_POST['qty']) ? (array)$_POST['qty'] : array();
        foreach ($qty_in as $k => $n) {
            $k = (int)$k; $n = max(0, min(99, (int)$n));
            if ($k && $n > 0) $qty[$k] = $n;
        }
        $items = array();
        if ($qty) {
            $ids = implode(',', array_keys($qty));
            $rq = mysqli_query($conn, "SELECT id, harga FROM produk WHERE id IN ($ids)");
            while ($r = mysqli_fetch_assoc($rq)) $items[(int)$r['id']] = (int)$r['harga'];
        }

        // rush per produk
        $rush_item = array();
        foreach ($items as $pid => $harga) {
            $rv = isset($rush_in[$pid]) ? $rush_in[$pid] : 'no';
            $rush_item[$pid] = isset($rush_map[$rv]) ? $rv : 'no';
        }

        // tema
        $t = null;
        if ($tid) {
            $st = mysqli_prepare($conn, "SELECT id, nama, promo FROM tema WHERE id=?");
            mysqli_stmt_bind_param($st, 'i', $tid);
            mysqli_stmt_execute($st);
            $t = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
        }
        $is_ultah = $t && tema_ultah($t['nama']);

        // foto character
        $fotos = array();
        if (!empty($_FILES['foto']['name'][0])) {
            $n = count($_FILES['foto']['name']);
            for ($i = 0; $i < $n; $i++) {
                if ($_FILES['foto']['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
                $tmp = $_FILES['foto']['tmp_name'][$i];
                if ($_FILES['foto']['error'][$i] !== UPLOAD_ERR_OK || $_FILES['foto']['size'][$i] > 3*1024*1024) {
                    $error = 'Foto gagal diunggah. Maksimal 3 MB per foto.'; break;
                }
                $mime = mime_content_type($tmp);
                if (!in_array($mime, array('image/jpeg','image/png','image/webp','image/gif'))) {
                    $error = 'Foto harus berformat JPG, PNG, WEBP, atau GIF.'; break;
                }
                $fotos[] = array('tmp' => $tmp, 'mime' => $mime, 'jenis' => 'karakter');
            }
            if (!$error && count($fotos) > 5) $error = 'Maksimal 5 foto character.';
        }

        // bukti ultah (hanya kalau tema birthday)
        if (!$error && $is_ultah) {
            $b = isset($_FILES['bukti_ultah']) ? $_FILES['bukti_ultah'] : null;
            if (!$b || $b['error'] === UPLOAD_ERR_NO_FILE) {
                $error = 'Tema Birthday perlu bukti foto ultah.';
            } elseif ($b['error'] !== UPLOAD_ERR_OK || $b['size'] > 3*1024*1024) {
                $error = 'Bukti ultah gagal diunggah. Maksimal 3 MB.';
            } else {
                $mime = mime_content_type($b['tmp_name']);
                if (!in_array($mime, array('image/jpeg','image/png','image/webp','image/gif'))) {
                    $error = 'Bukti ultah harus berformat JPG, PNG, WEBP, atau GIF.';
                } else {
                    $fotos[] = array('tmp' => $b['tmp_name'], 'mime' => $mime, 'jenis' => 'ultah');
                }
            }
        }

        if (!$error) {
            if ($nama_store === '')                $error = 'Nama store wajib diisi.';
            elseif (!$items)                       $error = 'Pilih minimal satu produk.';
            elseif (!$t)                           $error = 'Pilih tema dulu ya.';
            elseif (empty($_POST['setuju_snk']))   $error = 'Centang persetujuan peraturan order dulu ya.';
        }

        if (!$error) {
            $d = $t['promo'] ? $diskon : 0;
            $total = 0;
            $rush_total = 0;
            $jml_total = 0;
            foreach ($items as $pid => $harga) {
                $rb = $rush_map[$rush_item[$pid]];
                $total += harga_promo($harga, $d) * $qty[$pid] + $rb;
                $rush_total += $rb;
                $jml_total += $qty[$pid];
            }
            reset($items);
            $pid_utama = key($items);
            $tema_id = (int)$t['id'];
            $rush_ringkas = 'mix';

            $st = mysqli_prepare($conn, "INSERT INTO orders (customer_id, produk_id, tema_id, jumlah, catatan, total, nama_store, karakter, warna, rush, rush_biaya, status, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,'menunggu',NOW())");
            mysqli_stmt_bind_param($st, 'iiiisissssi', $cid, $pid_utama, $tema_id, $jml_total, $cat, $total, $nama_store, $karakter, $warna, $rush_ringkas, $rush_total);
            mysqli_stmt_execute($st);
            $order_id = mysqli_insert_id($conn);

            // rincian produk + rush masing-masing
            $si = mysqli_prepare($conn, "INSERT INTO order_items (order_id, produk_id, jumlah, harga, rush, rush_biaya) VALUES (?,?,?,?,?,?)");
            foreach ($items as $pid => $harga) {
                $jm = $qty[$pid]; $hg = harga_promo($harga, $d);
                $rs = $rush_item[$pid]; $rb = $rush_map[$rs];
                mysqli_stmt_bind_param($si, 'iiiisi', $order_id, $pid, $jm, $hg, $rs, $rb);
                mysqli_stmt_execute($si);
            }

            // foto ke database
            if ($fotos) {
                $nul = null; $oid = $order_id; $mm = ''; $jn = '';
                $sf = mysqli_prepare($conn, "INSERT INTO order_foto (order_id, mime, data, jenis) VALUES (?,?,?,?)");
                mysqli_stmt_bind_param($sf, 'isbs', $oid, $mm, $nul, $jn);
                foreach ($fotos as $f) {
                    $mm = $f['mime']; $jn = $f['jenis'];
                    mysqli_stmt_send_long_data($sf, 2, file_get_contents($f['tmp']));
                    mysqli_stmt_execute($sf);
                }
            }

            // Stamp: order di atas Rp 35.000 dapat 1 stamp + notifikasi ke admin
            // (dibungkus try supaya kalau stamp error, orderan tetap jalan)
            try {
                tambahStamp($conn, $cid, $order_id, $total, isset($_SESSION['nama']) ? $_SESSION['nama'] : 'Customer');
            } catch (Throwable $e) {}

            ob_end_clean();
            header('Location: payment.php?id=' . $order_id);
            exit;
        }
    }
}

$produk = mysqli_query($conn, "SELECT id, nama, harga FROM produk ORDER BY nama");
$tema   = mysqli_query($conn, "SELECT id, nama, promo FROM tema ORDER BY promo DESC, nama");
$dipilih = (int)(isset($_GET['produk']) ? $_GET['produk'] : 0);
$qty_post = isset($_POST['qty']) ? (array)$_POST['qty'] : array();
$rush_post = isset($_POST['rush']) ? (array)$_POST['rush'] : array();
$tema_dipilih = (int)(isset($_POST['tema_id']) ? $_POST['tema_id'] : 0);
$off = $toko_open ? '' : 'disabled';
?>
<style>
  .card, .card form{min-width:0;max-width:100%}
  .pilih{position:relative;display:grid;gap:8px;padding:4px;border:1px solid #efe8fb;border-radius:16px;background:#fcfaff;
         max-height:280px;overflow-y:auto;overflow-x:hidden;box-sizing:border-box;width:100%}
  .pilih.tema{grid-template-columns:repeat(2,minmax(0,1fr))}
  .form .pilih label{position:relative;margin:0;cursor:pointer;display:block;min-width:0}
  .form .pilih input{position:absolute;left:0;top:0;width:1px;height:1px;padding:0;border:0;opacity:0;pointer-events:none;margin:0}
  .pilih .tp{display:flex;align-items:center;justify-content:space-between;gap:6px;min-width:0;
             padding:10px 12px;border-radius:14px;font-size:13px;font-weight:700;color:#3d2a66;
             border:2px solid transparent;transition:transform .15s,border-color .15s}
  .pilih .tp > span:first-child{min-width:0;overflow-wrap:anywhere}
  .pilih label:nth-child(5n+1) .tp{background:#dccff6}
  .pilih label:nth-child(5n+2) .tp{background:#fcd5e5}
  .pilih label:nth-child(5n+3) .tp{background:#fdebb9}
  .pilih label:nth-child(5n+4) .tp{background:#cdeadb}
  .pilih label:nth-child(5n+5) .tp{background:#cfe2fa}
  .pilih input:checked + .tp{border-color:#7a5bc0;box-shadow:0 4px 10px rgba(122,91,192,.3)}
  .pilih input:checked + .tp::after{content:"✓";color:#7a5bc0;font-weight:800;margin-left:6px}
  .pilih .pr{background:#fff;color:#c0392b;border-radius:999px;padding:1px 7px;font-size:10px;font-weight:800;white-space:nowrap}
  .pilih input:disabled + .tp{opacity:.5}
  .tema-cari{width:100%;padding:10px 14px;border:1px solid #e3d9f5;border-radius:999px;font:inherit;font-size:14px;box-sizing:border-box;margin-bottom:10px}
  .tema-kosong{display:none;padding:12px;font-size:13px;opacity:.7}

  /* pilih produk (dropdown di dalam halaman) */
  .pp-btn{width:100%;display:flex;justify-content:space-between;align-items:center;gap:8px;text-align:left;cursor:pointer;
          padding:11px 13px;border:1.5px solid #ddd0f5;border-radius:12px;background:#fbf9ff;font:inherit;font-size:14px;color:#2e2150}
  .pp-btn:disabled{opacity:.5}
  .pp-list{display:none;margin-top:8px;padding:4px;border:1px solid #efe8fb;border-radius:16px;background:#fcfaff;
           max-height:420px;overflow-y:auto;gap:8px;flex-direction:column}
  .pp-list.open{display:flex}
  .pp-item{padding:10px 12px;border-radius:14px;border:2px solid transparent;font-size:13px;font-weight:700;color:#3d2a66}
  .pp-item:nth-child(5n+1){background:#dccff6}
  .pp-item:nth-child(5n+2){background:#fcd5e5}
  .pp-item:nth-child(5n+3){background:#fdebb9}
  .pp-item:nth-child(5n+4){background:#cdeadb}
  .pp-item:nth-child(5n+5){background:#cfe2fa}
  .pp-item.sel{border-color:#7a5bc0}
  .pp-top{display:flex;align-items:center;justify-content:space-between;gap:8px}
  .pp-item small{display:block;color:#7a5bc0;font-size:12px;margin-top:2px}
  .stp{display:flex;align-items:center;gap:4px;flex-shrink:0}
  .stp button{width:28px;height:28px;border:0;border-radius:50%;background:#fff;color:#7a5bc0;font-weight:800;font-size:17px;cursor:pointer;padding:0;line-height:1}
  .form .stp input{width:30px;padding:0;border:0;background:transparent;text-align:center;font-weight:800;font-size:14px;color:#3d2a66;border-radius:0}
  .form .stp input:focus{outline:0}

  /* rush per produk (muncul kalau jumlah > 0) */
  .rs{display:none;gap:6px;margin-top:10px;flex-wrap:wrap}
  .pp-item.sel .rs{display:flex}
  .form .rs label{position:relative;margin:0;cursor:pointer;display:block}
  .form .rs input{position:absolute;left:0;top:0;width:1px;height:1px;padding:0;border:0;opacity:0;pointer-events:none;margin:0}
  .rs span{display:block;padding:6px 10px;border-radius:999px;background:#fff;color:#7a6a9c;font-size:11px;font-weight:800;border:2px solid transparent;transition:background .15s,color .15s}
  .rs input:checked + span{background:#7a5bc0;color:#fff}
  .rs-judul{display:none;width:100%;font-size:11px;color:#7d7399;margin-top:8px;font-weight:700}
  .pp-item.sel .rs-judul{display:block}

  .err-kecil{display:none;color:#a0284a;font-size:12px;font-weight:700;margin-top:6px}
  .total-box{margin-top:16px;padding:12px 14px;border-radius:14px;background:#faf3ff;display:flex;justify-content:space-between;align-items:center;font-weight:800}
  .total-box span:last-child{color:#7a5bc0;font-size:17px}
  .hint{font-size:11px;color:#7d7399;margin-top:4px}

  /* kotak centang persetujuan SNK */
  .form label.setuju{display:flex;align-items:flex-start;gap:10px;margin:14px 0 0;font-size:13px;font-weight:600;line-height:1.5;cursor:pointer}
  .form label.setuju input{width:18px;height:18px;padding:0;margin:2px 0 0;flex:none;accent-color:#7a5bc0}

  /* bagian bukti ultah (muncul dengan animasi) */
  .bday{display:grid;grid-template-rows:0fr;opacity:0;margin-top:0;
        transition:grid-template-rows .45s ease,opacity .45s ease,margin-top .45s ease}
  .bday.show{grid-template-rows:1fr;opacity:1;margin-top:14px}
  .bday-in{overflow:hidden;min-height:0}
  .bday-box{padding:14px;border-radius:16px;background:linear-gradient(135deg,#fde3ee,#ffeab8);
            transform:translateY(-12px);transition:transform .45s ease}
  .bday.show .bday-box{transform:translateY(0)}
  .bday-box h4{font-size:14px;margin-bottom:4px;display:flex;align-items:center;gap:6px;color:#3d2a66}
  .bday-box .em{display:inline-block}
  .bday.show .bday-box .em{animation:bdayBounce 1.2s ease-in-out .4s 2}
  @keyframes bdayBounce{0%,100%{transform:translateY(0) rotate(0)}30%{transform:translateY(-6px) rotate(-12deg)}60%{transform:translateY(0) rotate(10deg)}}
  .bday-box p{font-size:12px;color:#7d7399;margin-bottom:8px;line-height:1.5}
  .form .bday-box input[type=file]{background:#fff;margin-top:0}
</style>

<?php if (!$toko_open): ?><div class="alert err">Toko lagi tutup. Form order dinonaktifkan sampai toko buka lagi.</div><?php endif; ?>
<?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
<?php if ($promo): ?><div class="alert ok">🎉 Diskon <?= (int)$diskon ?>% berlaku untuk tema bertanda PROMO.</div><?php endif; ?>

<div class="card">
  <form class="form" method="post" enctype="multipart/form-data" id="fOrder">

    <label for="nama_store">Nama store <span class="muted">(teks utama di desain)</span></label>
    <input id="nama_store" name="nama_store" type="text" maxlength="150" value="<?= isi('nama_store') ?>" required <?= $off ?>>

    <label>Produk</label>
    <button type="button" class="pp-btn" id="ppBtn" <?= $off ?>>
      <span id="ppRingkas">Pilih produk</span><span>▾</span>
    </button>
    <div class="pp-list" id="ppList">
      <?php while ($p = mysqli_fetch_assoc($produk)):
        $id = (int)$p['id'];
        $q = isset($qty_post[$id]) ? max(0, (int)$qty_post[$id]) : ($dipilih === $id ? 1 : 0);
        $rv = isset($rush_post[$id]) ? $rush_post[$id] : 'no';
        if (!isset($rush_map[$rv])) $rv = 'no';
      ?>
        <div class="pp-item" data-nama="<?= e($p['nama']) ?>" data-harga="<?= (int)$p['harga'] ?>">
          <div class="pp-top">
            <div><?= e($p['nama']) ?><small><?= rp($p['harga']) ?></small></div>
            <div class="stp">
              <button type="button" data-d="-1" <?= $off ?>>−</button>
              <input type="text" name="qty[<?= $id ?>]" value="<?= $q ?>" readonly>
              <button type="button" data-d="1" <?= $off ?>>+</button>
            </div>
          </div>
          <div class="rs-judul">Rush untuk produk ini</div>
          <div class="rs">
            <label><input type="radio" name="rush[<?= $id ?>]" value="brutal" data-biaya="7000" <?= $rv === 'brutal' ? 'checked' : '' ?> <?= $off ?>><span>Rush Brutal +7.000</span></label>
            <label><input type="radio" name="rush[<?= $id ?>]" value="biasa" data-biaya="4000" <?= $rv === 'biasa' ? 'checked' : '' ?> <?= $off ?>><span>Rush Biasa +4.000</span></label>
            <label><input type="radio" name="rush[<?= $id ?>]" value="no" data-biaya="0" <?= $rv === 'no' ? 'checked' : '' ?> <?= $off ?>><span>No Rush</span></label>
          </div>
        </div>
      <?php endwhile; ?>
    </div>
    <div class="err-kecil" id="ppErr">Pilih minimal satu produk.</div>

    <label for="karakter">Character</label>
    <input id="karakter" name="karakter" type="text" maxlength="255" placeholder="Nama character" value="<?= isi('karakter') ?>" <?= $off ?>>
    <label for="foto" style="margin-top:10px">Foto character</label>
    <input id="foto" name="foto[]" type="file" accept="image/*" multiple <?= $off ?>>
    <div class="hint">Bisa lebih dari 1 foto. Maksimal 5 foto, 3 MB per foto.</div>

    <label style="margin-top:14px">Tema</label>
    <input type="text" class="tema-cari" id="temaCari" placeholder="🔍 Cari tema..." autocomplete="off">
    <div class="pilih tema" id="temaBox">
      <?php $first = true; while ($t = mysqli_fetch_assoc($tema)): ?>
        <label data-nama="<?= e(strtolower($t['nama'])) ?>">
          <input type="radio" name="tema_id" value="<?= (int)$t['id'] ?>"
                 data-promo="<?= ($promo && $t['promo']) ? 1 : 0 ?>"
                 data-bday="<?= tema_ultah($t['nama']) ? 1 : 0 ?>"
                 <?= $tema_dipilih === (int)$t['id'] ? 'checked' : '' ?>
                 <?= $first ? 'required' : '' ?> <?= $off ?>>
          <span class="tp">
            <span><?= e($t['nama']) ?></span>
            <?php if ($promo && $t['promo']): ?><span class="pr">🔥 -<?= (int)$diskon ?>%</span><?php endif; ?>
          </span>
        </label>
      <?php $first = false; endwhile; ?>
    </div>
    <div class="tema-kosong" id="temaKosong">Tema nggak ketemu.</div>

    <label for="warna" style="margin-top:14px">Warna</label>
    <input id="warna" name="warna" type="text" maxlength="255" placeholder="Contoh: ungu pastel, putih, emas" value="<?= isi('warna') ?>" <?= $off ?>>

    <label for="catatan">Request tambahan</label>
    <textarea id="catatan" name="catatan" rows="3" placeholder="Tulis request kamu di sini" <?= $off ?>><?= isi('catatan') ?></textarea>

    <!-- Muncul hanya kalau tema Birthday dipilih -->
    <div class="bday" id="bday" aria-hidden="true">
      <div class="bday-in">
        <div class="bday-box">
          <h4><span class="em">🎂</span> Bukti ultah</h4>
          <p>Happy birthday! kamu dapet promo dari jeanne&lt;3 silahkan masukkan buktinya dengan jujur ya</p>
          <input id="bukti_ultah" name="bukti_ultah" type="file" accept="image/*" <?= $off ?>>
          <div class="hint">JPG, PNG, atau WEBP. Maksimal 3 MB.</div>
        </div>
      </div>
    </div>

    <div class="total-box"><span>Perkiraan total</span><span id="totalTxt">Rp 0</span></div>

    <label class="setuju">
      <input type="checkbox" name="setuju_snk" value="1" required <?= isset($_POST['setuju_snk']) ? 'checked' : '' ?> <?= $off ?>>
      <span>Saya sudah membaca dan setuju dengan <a href="snk.php" target="_blank" rel="noopener" style="text-decoration:underline">peraturan order (syarat &amp; ketentuan)</a>.</span>
    </label>
    <button class="btn ungu" style="margin-top:14px" <?= $off ?>>Buat pesanan</button>
  </form>
</div>

<script>
(function(){
  var DISKON = <?= (int)$diskon ?>;
  var form = document.getElementById('fOrder');
  var ppBtn = document.getElementById('ppBtn');
  var ppList = document.getElementById('ppList');
  var ppRingkas = document.getElementById('ppRingkas');
  var ppErr = document.getElementById('ppErr');
  var totalTxt = document.getElementById('totalTxt');
  var bday = document.getElementById('bday');
  var bukti = document.getElementById('bukti_ultah');
  var tokoBuka = <?= $toko_open ? 'true' : 'false' ?>;

  function rp(n){ return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }

  function cekUltah(){
    var tema = form.querySelector('input[name="tema_id"]:checked');
    var ultah = !!(tema && tema.getAttribute('data-bday') === '1');
    bday.classList.toggle('show', ultah);
    bday.setAttribute('aria-hidden', ultah ? 'false' : 'true');
    bukti.required = ultah && tokoBuka;
    bukti.disabled = !ultah || !tokoBuka;
    if (!ultah) bukti.value = '';
  }

  function hitung(){
    var tema = form.querySelector('input[name="tema_id"]:checked');
    var d = (tema && tema.getAttribute('data-promo') === '1') ? DISKON : 0;
    var total = 0, ringkas = [], ada = 0;
    ppList.querySelectorAll('.pp-item').forEach(function(it){
      var q = parseInt(it.querySelector('.stp input').value, 10) || 0;
      it.classList.toggle('sel', q > 0);
      if (q > 0) {
        ada += q;
        var h = parseInt(it.getAttribute('data-harga'), 10);
        var r = it.querySelector('.rs input:checked');
        var rb = r ? parseInt(r.getAttribute('data-biaya'), 10) : 0;
        var tag = '';
        if (r && r.value === 'brutal') tag = ' (rush brutal)';
        else if (r && r.value === 'biasa') tag = ' (rush biasa)';
        ringkas.push(it.getAttribute('data-nama') + ' ×' + q + tag);
        total += Math.round(h * (100 - d) / 100) * q + rb;
      }
    });
    ppRingkas.textContent = ringkas.length ? ringkas.join(', ') : 'Pilih produk';
    totalTxt.textContent = rp(total);
    if (ada) ppErr.style.display = 'none';
    return ada;
  }

  ppBtn.addEventListener('click', function(){ ppList.classList.toggle('open'); });

  ppList.addEventListener('click', function(e){
    var b = e.target.closest('button[data-d]');
    if (!b) return;
    var inp = b.parentNode.querySelector('input');
    var n = (parseInt(inp.value, 10) || 0) + parseInt(b.getAttribute('data-d'), 10);
    inp.value = Math.max(0, Math.min(99, n));
    hitung();
  });

  form.addEventListener('change', function(){ hitung(); cekUltah(); });

  form.addEventListener('submit', function(e){
    if (!hitung()) {
      e.preventDefault();
      ppErr.style.display = 'block';
      ppList.classList.add('open');
      ppBtn.scrollIntoView({behavior:'smooth', block:'center'});
    }
  });

  // cari tema
  var cari = document.getElementById('temaCari');
  var box = document.getElementById('temaBox');
  var kosong = document.getElementById('temaKosong');
  cari.addEventListener('input', function(){
    var q = cari.value.trim().toLowerCase(), ada = 0;
    box.querySelectorAll('label').forEach(function(l){
      var cocok = l.getAttribute('data-nama').indexOf(q) !== -1;
      l.style.display = cocok ? '' : 'none';
      if (cocok) ada++;
    });
    kosong.style.display = ada ? 'none' : 'block';
  });

  hitung();
  cekUltah();
})();
</script>
<?php require __DIR__ . '/partials/footer.php'; ?>