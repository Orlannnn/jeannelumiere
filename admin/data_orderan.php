<?php
$judul = "Data Orderan";
$aktif = "orderan";
include __DIR__ . "/../layouts/admin_header.php";

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf'];

$daftar = ['menunggu' => 'Menunggu', 'antri' => 'Antri', 'diproses' => 'Diproses', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'];
$rushLabel = ['brutal' => 'Rush Brutal', 'biasa' => 'Rush Biasa', 'no' => ''];
$pesan = "";

// ===== UBAH STATUS / HAPUS =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && hash_equals($csrf, $_POST['csrf'] ?? '')) {
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['aksi'] ?? '') === 'ubah' && isset($daftar[$_POST['status'] ?? ''])) {
        $s = mysqli_prepare($conn, "UPDATE orders SET status = ? WHERE id = ?");
        mysqli_stmt_bind_param($s, "si", $_POST['status'], $id);
        mysqli_stmt_execute($s);
        mysqli_stmt_close($s);
        $pesan = "Status order #$id diubah menjadi " . $daftar[$_POST['status']] . ".";
    } elseif (($_POST['aksi'] ?? '') === 'hapus') {
        foreach (['order_items', 'order_foto'] as $tb) {
            $s = mysqli_prepare($conn, "DELETE FROM $tb WHERE order_id = ?");
            mysqli_stmt_bind_param($s, "i", $id);
            mysqli_stmt_execute($s);
            mysqli_stmt_close($s);
        }
        $s = mysqli_prepare($conn, "DELETE FROM orders WHERE id = ?");
        mysqli_stmt_bind_param($s, "i", $id);
        mysqli_stmt_execute($s);
        mysqli_stmt_close($s);
        $pesan = "Order #$id berhasil dihapus.";
    }
}

// ===== FILTER + CARI =====
$filter = isset($daftar[$_GET['status'] ?? '']) ? $_GET['status'] : '';
$cari   = trim($_GET['cari'] ?? '');
$like   = "%" . $cari . "%";

$hitung = array_fill_keys(array_keys($daftar), 0);
$q = mysqli_query($conn, "SELECT status, COUNT(*) AS n FROM orders GROUP BY status");
while ($r = mysqli_fetch_assoc($q)) $hitung[$r['status']] = (int)$r['n'];

$stmt = mysqli_prepare($conn, "
    SELECT o.id, o.catatan, o.status, o.created_at, o.bukti_bayar,
           o.total, o.jumlah, o.nama_store, o.karakter, o.warna,
           u.nama, u.username, u.no_hp,
           p.nama AS produk, p.harga,
           t.nama AS tema
    FROM orders o
    JOIN users u  ON u.id = o.customer_id
    JOIN produk p ON p.id = o.produk_id
    LEFT JOIN tema t ON t.id = o.tema_id
    WHERE (? = '' OR o.status = ?)
      AND (u.nama LIKE ? OR u.username LIKE ? OR p.nama LIKE ? OR o.nama_store LIKE ?)
    ORDER BY o.created_at DESC, o.id DESC
");
mysqli_stmt_bind_param($stmt, "ssssss", $filter, $filter, $like, $like, $like, $like);
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);
$total = mysqli_num_rows($hasil);

// rincian produk per order
$stItems = mysqli_prepare($conn, "
    SELECT oi.jumlah, oi.harga, oi.rush, oi.rush_biaya, p.nama
    FROM order_items oi JOIN produk p ON p.id = oi.produk_id
    WHERE oi.order_id = ? ORDER BY oi.id
");
// jumlah foto per jenis (tanpa menarik data blob)
$stFoto = mysqli_prepare($conn, "SELECT jenis, COUNT(*) AS n FROM order_foto WHERE order_id = ? GROUP BY jenis");

function wa($hp) {
    $hp = preg_replace('/\D/', '', (string)$hp);
    if ($hp === '') return '';
    if ($hp[0] === '0') $hp = '62' . substr($hp, 1);
    return "https://wa.me/" . $hp;
}
function urlFilter($st, $cari) {
    return "data_orderan.php?" . http_build_query(array_filter(['status' => $st, 'cari' => $cari]));
}
function rpa($n) { return 'Rp ' . number_format((int)$n, 0, ',', '.'); }
?>
<style>
  .chips{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
  .chip{
    padding:6px 14px;border-radius:999px;border:1px solid var(--line);background:#fff;font-size:13px;font-weight:700;
    transition:transform .2s,background .2s,color .2s;
  }
  .chip:hover{transform:scale(1.06)}
  .chip.on{background:var(--dark);color:#fff;border-color:var(--dark)}
  .chip small{opacity:.75;margin-left:3px}

  .olist{display:flex;flex-direction:column;gap:14px}
  .oc{background:#fff;border:1px solid var(--line);border-radius:22px;min-width:0;transition:box-shadow .25s}
  .oc:hover,.oc[open]{box-shadow:0 8px 22px #975ab530}
  .oc summary{list-style:none;cursor:pointer;display:flex;justify-content:space-between;align-items:center;gap:12px;padding:20px 18px}
  .oc summary::-webkit-details-marker{display:none}
  .oc summary::after{content:"▾";color:#7a5bc0;font-size:18px;transition:transform .2s;flex-shrink:0}
  .oc[open] summary::after{transform:rotate(180deg)}
  .oc .sl{min-width:0;flex:1}
  .oc .store{font-size:18px;font-weight:800;line-height:1.25;overflow-wrap:anywhere}
  .oc .sl small{display:block;font-size:13px;opacity:.7;margin-top:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .oc .sr{display:flex;flex-direction:column;align-items:flex-end;gap:6px;flex-shrink:0}
  .oc .sr .hg{font-size:16px;color:var(--mid);font-weight:800}
  .oc .det{display:flex;flex-direction:column;gap:14px;padding:16px 16px 18px;border-top:1px dashed #e3d9f5}

  /* kotak warna-warni */
  .sec{border-radius:16px;padding:12px 14px;font-size:14px;min-width:0}
  .sec .t{display:block;font-size:12px;font-weight:800;color:#7a5bc0;margin-bottom:4px}
  .sec .v{font-weight:700;color:#3d2a66;overflow-wrap:anywhere}
  .c1{background:#dccff6}.c2{background:#fcd5e5}.c3{background:#fdebb9}.c4{background:#cdeadb}.c5{background:#cfe2fa}

  .cust{padding:2px 4px;font-size:14px}
  .jud{font-size:13px;font-weight:800;color:#3d2a66;margin:0 2px -6px}

  .plist{display:flex;flex-direction:column;gap:10px}
  .pc{display:flex;justify-content:space-between;align-items:center;gap:10px}
  .pc .nm{font-weight:800;color:#3d2a66}
  .pc small{display:block;color:#7a5bc0;font-weight:800;font-size:12px;margin-top:3px}
  .pc .hrg{font-weight:800;color:#3d2a66;white-space:nowrap}
  .totbox{display:flex;justify-content:space-between;align-items:center;border-radius:16px;padding:14px 16px;
          background:linear-gradient(135deg,#a98be0,#8a63c9);color:#fff;font-weight:800}
  .totbox span:last-child{font-size:18px}

  .info{display:grid;grid-template-columns:1fr 1fr;gap:10px}
  .info .sec.full{grid-column:1/-1}

  .fotos{display:grid;grid-template-columns:1fr 1fr;gap:12px}
  .fotos .ft{display:flex;flex-direction:column;gap:8px}
  .fotos .ft img{width:100%;aspect-ratio:1;object-fit:cover;border-radius:14px;display:block;background:#fff}
  .unduh{display:block;text-align:center;padding:8px 10px;border-radius:999px;background:#fff;color:#7a5bc0;
         font-size:13px;font-weight:800;text-decoration:none;border:1.5px solid #ddd0f5}
  .unduh:active{background:#7a5bc0;color:#fff}

  .kecil img{width:150px;height:105px;object-fit:cover;border-radius:12px;display:block}
  .ultah{background:linear-gradient(135deg,#fde3ee,#ffeab8)}

  .badge{padding:3px 12px;border-radius:999px;font-size:12px;font-weight:800}
  .b-menunggu{background:#fff3cd;color:#8a6100}
  .b-antri{background:#dbeafe;color:#1e4fa3}
  .b-diproses{background:#ede0fb;color:#5b21a6}
  .b-selesai{background:#dcfce7;color:#166534}
  .b-ditolak{background:#ffe4ee;color:#8a1236}

  .oc .row2{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
  .oc select{
    flex:1;min-width:120px;padding:9px 12px;border:1px solid var(--line);border-radius:999px;font:inherit;font-size:13px;background:#fff
  }
  .oc form{margin:0;display:contents}
  .btn.wa{background:#1f9d55;padding:8px 16px;font-size:12px;display:inline-block}
  .btn.red{padding:8px 16px}
</style>

<?php if ($pesan): ?><div class="info-pesan info"><?= e($pesan) ?></div><?php endif; ?>

<div class="panel pop">
  <form class="cari" method="get">
    <?php if ($filter): ?><input type="hidden" name="status" value="<?= e($filter) ?>"><?php endif; ?>
    <input type="text" name="cari" placeholder="Cari customer / username / produk / nama store" value="<?= e($cari) ?>">
    <button class="btn" type="submit">Cari</button>
  </form>
  <div class="chips">
    <a class="chip <?= $filter === '' ? 'on' : '' ?>" href="<?= urlFilter('', $cari) ?>">Semua<small><?= array_sum($hitung) ?></small></a>
    <?php foreach ($daftar as $k => $label): ?>
      <a class="chip <?= $filter === $k ? 'on' : '' ?>" href="<?= urlFilter($k, $cari) ?>"><?= $label ?><small><?= $hitung[$k] ?></small></a>
    <?php endforeach; ?>
  </div>
</div>

<p class="muted" style="margin:6px 4px 10px">Menampilkan <?= $total ?> order</p>

<div class="olist">
  <?php if ($total === 0): ?>
    <div class="panel muted">Belum ada order yang cocok.</div>
  <?php endif; ?>

  <?php $i = 0; while ($o = mysqli_fetch_assoc($hasil)):
    $oid = (int)$o['id'];

    $items = [];
    mysqli_stmt_bind_param($stItems, "i", $oid);
    mysqli_stmt_execute($stItems);
    $ri = mysqli_stmt_get_result($stItems);
    while ($x = mysqli_fetch_assoc($ri)) $items[] = $x;

    $nFoto = ['karakter' => 0, 'ultah' => 0];
    mysqli_stmt_bind_param($stFoto, "i", $oid);
    mysqli_stmt_execute($stFoto);
    $rf = mysqli_stmt_get_result($stFoto);
    while ($x = mysqli_fetch_assoc($rf)) $nFoto[$x['jenis']] = (int)$x['n'];

    $grand = $o['total'] !== null && (int)$o['total'] > 0 ? (int)$o['total'] : (int)$o['harga'];
  ?>
    <details class="oc pop" style="--i:<?= min($i++, 12) ?>">
      <summary>
        <div class="sl">
          <div class="store">#<?= $oid ?> &middot; <?= e($o['nama_store'] ?: '(tanpa nama store)') ?></div>
          <small><?= e($o['nama']) ?> &middot; <?= e(date('d M, H:i', strtotime($o['created_at']))) ?> &middot; <?= max(1, count($items)) ?> produk</small>
        </div>
        <div class="sr">
          <span class="hg"><?= rpa($grand) ?></span>
          <span class="badge b-<?= e($o['status']) ?>"><?= e($daftar[$o['status']]) ?></span>
        </div>
      </summary>

      <div class="det">
        <div class="cust"><b><?= e($o['nama']) ?></b> <span class="muted">@<?= e($o['username']) ?></span><br>
             <span class="muted"><?= e($o['no_hp'] ?: '-') ?></span></div>

        <div class="jud">Produk</div>
        <div class="plist">
          <?php if ($items): foreach ($items as $n => $it):
              $r = $rushLabel[$it['rush']] ?? '';
          ?>
            <div class="sec pc c<?= ($n % 5) + 1 ?>">
              <div>
                <div class="nm"><?= e($it['nama']) ?> &times;<?= (int)$it['jumlah'] ?></div>
                <?php if ($r): ?><small><?= e($r) ?> +<?= number_format((int)$it['rush_biaya'], 0, ',', '.') ?></small><?php endif; ?>
              </div>
              <div class="hrg"><?= rpa($it['harga'] * $it['jumlah']) ?></div>
            </div>
          <?php endforeach; else: ?>
            <div class="sec pc c1">
              <div class="nm"><?= e($o['produk']) ?> &times;<?= max(1, (int)$o['jumlah']) ?></div>
              <div class="hrg"><?= rpa($o['harga']) ?></div>
            </div>
          <?php endif; ?>
        </div>
        <div class="totbox"><span>Total</span><span><?= rpa($grand) ?></span></div>

        <div class="info">
          <div class="sec c2"><span class="t">Character</span><span class="v"><?= e($o['karakter'] ?: '-') ?></span></div>
          <div class="sec c3"><span class="t">Tema</span><span class="v"><?= e($o['tema'] ?: '-') ?></span></div>
          <div class="sec c4"><span class="t">Warna</span><span class="v"><?= e($o['warna'] ?: '-') ?></span></div>
          <div class="sec c5"><span class="t">Request tambahan</span><span class="v"><?= e($o['catatan'] ?: 'Tidak ada catatan.') ?></span></div>
        </div>

        <?php if ($nFoto['karakter'] > 0): ?>
          <div class="sec c1">
            <span class="t">Foto character (<?= $nFoto['karakter'] ?>)</span>
            <div class="fotos">
              <?php for ($n = 0; $n < $nFoto['karakter']; $n++):
                  $u = "../lihat_foto.php?order=$oid&jenis=karakter&n=$n"; ?>
                <div class="ft">
                  <a href="<?= $u ?>" target="_blank"><img src="<?= $u ?>" alt="Foto character <?= $n + 1 ?>" loading="lazy"></a>
                  <a class="unduh" href="<?= $u ?>&dl=1" download>⬇ Unduh foto</a>
                </div>
              <?php endfor; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($nFoto['ultah'] > 0): $u = "../lihat_foto.php?order=$oid&jenis=ultah&n=0"; ?>
          <div class="sec ultah kecil">
            <span class="t">🎂 Bukti ultah</span>
            <a href="<?= $u ?>" target="_blank"><img src="<?= $u ?>" alt="Bukti ultah" loading="lazy"></a>
          </div>
        <?php endif; ?>

        <div class="sec c3 kecil">
          <span class="t">Bukti bayar</span>
          <?php if (!empty($o['bukti_bayar'])): ?>
            <a href="../lihat_bukti.php?id=<?= $oid ?>" target="_blank">
              <img src="../lihat_bukti.php?id=<?= $oid ?>" alt="Bukti bayar order #<?= $oid ?>" loading="lazy">
            </a>
          <?php else: ?>
            <span class="muted">Belum ada bukti.</span>
          <?php endif; ?>
        </div>

        <div class="row2">
          <form method="post">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="aksi" value="ubah">
            <input type="hidden" name="id" value="<?= $oid ?>">
            <select name="status" onchange="this.form.submit()">
              <?php foreach ($daftar as $k => $label): ?>
                <option value="<?= $k ?>" <?= $k === $o['status'] ? 'selected' : '' ?>><?= $label ?></option>
              <?php endforeach; ?>
            </select>
          </form>
          <?php if (wa($o['no_hp'])): ?>
            <a class="btn wa" target="_blank" rel="noopener" href="<?= e(wa($o['no_hp'])) ?>">WA</a>
          <?php endif; ?>
          <form method="post" onsubmit="return confirm('Hapus order ini?')">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="aksi" value="hapus">
            <input type="hidden" name="id" value="<?= $oid ?>">
            <button class="btn red" type="submit">Hapus</button>
          </form>
        </div>
      </div>
    </details>
  <?php endwhile; ?>
</div>

<?php include __DIR__ . "/../layouts/admin_footer.php"; ?>
