<?php
date_default_timezone_set('Asia/Jakarta');
$judul = "Recap Bulanan";
$aktif = "recap";
include __DIR__ . "/../layouts/admin_header.php";

$namaBulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

// ===== bulan yang dilihat (?bulan=2026-12) =====
$bln = $_GET['bulan'] ?? date('Y-m');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bln)) $bln = date('Y-m');
$tsAwal     = strtotime($bln . '-01');
$jmlHari    = (int)date('t', $tsAwal);
$tglAwal    = date('Y-m-d', $tsAwal) . ' 00:00:00';
$tglAkhir   = date('Y-m-d', strtotime('+1 month', $tsAwal)) . ' 00:00:00';
$prev       = date('Y-m', strtotime('-1 month', $tsAwal));
$next       = date('Y-m', strtotime('+1 month', $tsAwal));
$judulBulan = $namaBulan[(int)date('n', $tsAwal)] . ' ' . date('Y', $tsAwal);
$hariIni    = date('Y-m-d');
$bulanIni   = ($bln === date('Y-m'));

// ===== sumber harga: kolom harga di tabel orders kalau ada, kalau tidak pakai harga produk =====
$kolom = null;
foreach (['total_harga', 'total', 'harga_total', 'harga'] as $k) {
    $r = mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE '" . $k . "'");
    if ($r && mysqli_num_rows($r) > 0) { $kolom = $k; break; }
}
$harga = $kolom ? "COALESCE(o.`$kolom`, p.harga)" : "p.harga";
$uang  = "SUM(CASE WHEN o.status = 'selesai' THEN $harga ELSE 0 END)";   // penghasilan = order selesai
$sel   = "SUM(CASE WHEN o.status = 'selesai' THEN 1 ELSE 0 END)";

function rc_ambil($conn, $sql, $a, $b) {
    $s = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($s, "ss", $a, $b);
    mysqli_stmt_execute($s);
    $r = mysqli_stmt_get_result($s);
    $rows = [];
    while ($x = mysqli_fetch_assoc($r)) $rows[] = $x;
    mysqli_stmt_close($s);
    return $rows;
}
function rc_rp($n) { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }

$FROM = "FROM orders o
         JOIN produk p ON p.id = o.produk_id
         JOIN users u  ON u.id = o.customer_id
         WHERE o.created_at >= ? AND o.created_at < ?";

$harian    = rc_ambil($conn, "SELECT DAY(o.created_at) AS d, COUNT(*) AS n, $uang AS rp $FROM GROUP BY DAY(o.created_at)", $tglAwal, $tglAkhir);
$perProduk = rc_ambil($conn, "SELECT p.id, p.nama, COUNT(*) AS n, $sel AS selesai, $uang AS rp $FROM GROUP BY p.id, p.nama ORDER BY n DESC, rp DESC", $tglAwal, $tglAkhir);
$topCust   = rc_ambil($conn, "SELECT u.id, u.nama, u.username, COUNT(*) AS n, $uang AS rp $FROM GROUP BY u.id, u.nama, u.username ORDER BY n DESC, rp DESC, u.nama LIMIT 5", $tglAwal, $tglAkhir);

// ===== olah data =====
$map = []; $totalOrder = 0; $totalUang = 0; $maks = 0;
foreach ($harian as $h) {
    $map[(int)$h['d']] = ['n' => (int)$h['n'], 'rp' => (float)$h['rp']];
    $totalOrder += (int)$h['n'];
    $totalUang  += (float)$h['rp'];
    $maks = max($maks, (int)$h['n']);
}
$totalSelesai = 0; $maksProduk = 0;
foreach ($perProduk as $pp) { $totalSelesai += (int)$pp['selesai']; $maksProduk = max($maksProduk, (int)$pp['n']); }
$mulai  = (int)date('N', $tsAwal);   // 1 = Senin
$medali = ['🥇', '🥈', '🥉', '4', '5'];
?>
<style>
  .rc{--ink:#3d2a66;--muted:#7a6a9c;--lav:#dccff6;--pink:#fcd5e5;--yel:#fdebb9;--mint:#cdeadb;--blue:#cfe2fb;
      display:flex;flex-direction:column;gap:14px;color:var(--ink)}
  .rc a{color:inherit;text-decoration:none}

  @keyframes rcPop{0%{opacity:0;transform:scale(.7) translateY(30px)}60%{opacity:1;transform:scale(1.03) translateY(-3px)}100%{opacity:1;transform:none}}
  .rc-pop{animation:rcPop .6s cubic-bezier(.34,1.56,.64,1) backwards;animation-delay:calc(var(--i,0) * .08s)}
  .rc-panel{background:#fff;border-radius:22px;padding:16px;box-shadow:0 6px 16px rgba(155,127,214,.12)}
  .rc-panel h3{margin:0 0 12px;font-size:15px}

  /* navigasi bulan */
  .rc-nav{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
  .rc-nav .ttl{font-size:18px;font-weight:800;text-align:center;flex:1;min-width:150px}
  .rc-btn{width:38px;height:38px;border-radius:50%;background:#f3effb;color:#7a5bc0;display:grid;place-items:center;font-weight:800;font-size:18px;
          transition:transform .2s cubic-bezier(.34,1.56,.64,1),background .2s}
  .rc-btn:hover{transform:scale(1.15);background:var(--lav)}
  .rc-sub{display:flex;gap:8px;align-items:center;justify-content:center;flex-wrap:wrap;margin-top:10px}
  .rc-sub input[type=month]{border:2px solid #ece4fb;border-radius:12px;padding:6px 10px;font:inherit;font-size:13px;background:#faf7ff;color:var(--ink)}
  .rc-chip{padding:7px 14px;border-radius:999px;background:var(--yel);color:#8a6410;font-weight:800;font-size:12px}

  /* kalender */
  .rc-cal{display:grid;grid-template-columns:repeat(7,1fr);gap:6px}
  .rc-h{text-align:center;font-size:11px;font-weight:800;color:var(--muted);padding:4px 0;text-transform:uppercase}
  .rc-d{aspect-ratio:1/1;min-height:44px;border:2px solid transparent;border-radius:14px;background:#faf7ff;color:var(--ink);font:inherit;
        display:flex;flex-direction:column;align-items:center;justify-content:space-between;padding:5px 2px;cursor:pointer;
        transition:transform .2s cubic-bezier(.34,1.56,.64,1),box-shadow .2s}
  .rc-d.kosong{background:transparent;cursor:default;pointer-events:none}
  .rc-d:hover{transform:scale(1.1);box-shadow:0 6px 14px rgba(155,127,214,.25);z-index:1}
  .rc-d .no{font-size:13px;font-weight:800;line-height:1}
  .rc-d .bd{min-width:22px;height:20px;padding:0 6px;border-radius:999px;background:#fff;color:#6a4fb3;font-size:11px;font-weight:800;display:grid;place-items:center}
  .rc-d .bd:empty{visibility:hidden}
  .rc-d.lv1{background:#ece4fb}
  .rc-d.lv2{background:#dccff6}
  .rc-d.lv3{background:#fcd5e5}
  .rc-d.lv4{background:#fdebb9}
  .rc-d.today{border-color:#9b7fd6}
  .rc-d.sel{border-color:#6a4fb3;box-shadow:0 6px 14px rgba(106,79,179,.3)}
  .rc-det{margin-top:12px;padding:11px 14px;border-radius:14px;background:#f3effb;color:var(--muted);font-size:13px;font-weight:700;text-align:center}
  .rc-legend{display:flex;gap:6px;align-items:center;justify-content:center;margin-top:10px;font-size:11px;color:var(--muted)}
  .rc-legend i{width:16px;height:16px;border-radius:5px;display:inline-block}

  /* kartu ringkasan */
  .rc-sum{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px}
  .rc-card{background:#fff;border-radius:20px;padding:14px;box-shadow:0 6px 16px rgba(155,127,214,.12);display:flex;flex-direction:column;gap:6px}
  .rc-card .ic{width:38px;height:38px;border-radius:13px;display:grid;place-items:center;font-size:17px}
  .rc-card .lb{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}
  .rc-card .nm{font-size:24px;font-weight:800;line-height:1.1;overflow-wrap:anywhere}
  .rc-card small{font-size:11px;color:var(--muted)}

  /* daftar */
  .rc-row{display:flex;align-items:center;gap:12px;padding:11px 12px;border-radius:16px;background:#faf7ff;margin-bottom:8px}
  .rc-row:last-child{margin-bottom:0}
  .rc-row:nth-child(1){background:#fff8e8}
  .rc-rank{flex:none;width:34px;height:34px;border-radius:50%;background:#dccff6;color:#6a4fb3;display:grid;place-items:center;font-weight:800;font-size:15px}
  .rc-info{flex:1;min-width:0}
  .rc-info b{display:block;font-size:14px;overflow-wrap:anywhere}
  .rc-info small{font-size:11.5px;color:var(--muted)}
  .rc-right{text-align:right;flex:none}
  .rc-right b{display:block;font-size:14px;color:#7a5bc0}
  .rc-right small{font-size:11px;color:var(--muted)}
  .rc-bar{height:8px;border-radius:99px;background:#ece4fb;margin-top:7px;overflow:hidden}
  .rc-bar i{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#9b7fd6,#f08dae)}
  .rc-kosong{padding:18px 8px;text-align:center;color:var(--muted);font-size:13px}
  .rc-note{font-size:11.5px;color:var(--muted);text-align:center;margin-top:2px}

  @media (max-width:520px){
    .rc-cal{gap:4px}
    .rc-d{min-height:40px;border-radius:11px}
    .rc-d .no{font-size:12px}
    .rc-d .bd{min-width:18px;height:17px;font-size:10px;padding:0 4px}
  }
  @media (prefers-reduced-motion:reduce){.rc-pop{animation:none}}
</style>

<div class="rc">

  <!-- ===== KALENDER ===== -->
  <div class="rc-panel rc-pop" style="--i:0">
    <div class="rc-nav">
      <a class="rc-btn" href="?bulan=<?= $prev ?>" title="Bulan sebelumnya">‹</a>
      <div class="ttl">📅 <?= e($judulBulan) ?></div>
      <a class="rc-btn" href="?bulan=<?= $next ?>" title="Bulan berikutnya">›</a>
    </div>
    <form class="rc-sub" method="get">
      <input type="month" name="bulan" value="<?= e($bln) ?>" onchange="this.form.submit()">
      <?php if (!$bulanIni): ?><a class="rc-chip" href="recap_bulanan.php">Kembali ke bulan ini</a><?php endif; ?>
    </form>

    <div class="rc-cal" style="margin-top:14px">
      <?php foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $hn): ?><div class="rc-h"><?= $hn ?></div><?php endforeach; ?>

      <?php for ($i = 1; $i < $mulai; $i++): ?><div class="rc-d kosong"></div><?php endfor; ?>

      <?php for ($d = 1; $d <= $jmlHari; $d++):
          $n  = $map[$d]['n'] ?? 0;
          $rp = $map[$d]['rp'] ?? 0;
          $lv = ($n > 0 && $maks > 0) ? (int)ceil($n / $maks * 4) : 0;
          $tgl = sprintf('%s-%02d', $bln, $d);
      ?>
        <button type="button" class="rc-d lv<?= $lv ?> <?= $tgl === $hariIni ? 'today' : '' ?>"
                data-tgl="<?= $d . ' ' . e($judulBulan) ?>" data-n="<?= $n ?>" data-rp="<?= (int)$rp ?>">
          <span class="no"><?= $d ?></span>
          <span class="bd"><?= $n > 0 ? $n : '' ?></span>
        </button>
      <?php endfor; ?>
    </div>

    <div class="rc-det" id="rcDet">Ketuk tanggal untuk melihat detail hari itu</div>
    <div class="rc-legend">sedikit
      <i style="background:#ece4fb"></i><i style="background:#dccff6"></i><i style="background:#fcd5e5"></i><i style="background:#fdebb9"></i>
      banyak order
    </div>
  </div>

  <!-- ===== RINGKASAN ===== -->
  <div class="rc-sum">
    <div class="rc-card rc-pop" style="--i:1">
      <div class="ic" style="background:#fcd5e5">🧾</div>
      <div class="lb">Total Orderan</div>
      <div class="nm"><?= $totalOrder ?></div>
      <small><?= $totalSelesai ?> sudah selesai</small>
    </div>
    <div class="rc-card rc-pop" style="--i:2">
      <div class="ic" style="background:#cdeadb">💰</div>
      <div class="lb">Penghasilan</div>
      <div class="nm"><?= rc_rp($totalUang) ?></div>
      <small>dari order yang selesai</small>
    </div>
    <div class="rc-card rc-pop" style="--i:3">
      <div class="ic" style="background:#cfe2fb">🛍️</div>
      <div class="lb">Produk Terlaku</div>
      <div class="nm" style="font-size:17px"><?= $perProduk ? e($perProduk[0]['nama']) : '–' ?></div>
      <small><?= $perProduk ? (int)$perProduk[0]['n'] . ' order' : 'belum ada order' ?></small>
    </div>
  </div>

  <!-- ===== CUSTOMER PALING BANYAK ORDER ===== -->
  <div class="rc-panel rc-pop" style="--i:4">
    <h3>🏆 Customer Paling Banyak Order</h3>
    <?php if (!$topCust): ?>
      <div class="rc-kosong">Belum ada order di bulan ini.</div>
    <?php endif; ?>
    <?php foreach ($topCust as $i => $c): ?>
      <div class="rc-row">
        <div class="rc-rank"><?= $medali[$i] ?></div>
        <div class="rc-info">
          <b><?= e($c['nama']) ?></b>
          <small>@<?= e($c['username']) ?></small>
        </div>
        <div class="rc-right">
          <b><?= (int)$c['n'] ?> order</b>
          <small><?= rc_rp($c['rp']) ?></small>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- ===== PER PRODUK ===== -->
  <div class="rc-panel rc-pop" style="--i:5">
    <h3>📊 Orderan &amp; Penghasilan per Produk</h3>
    <?php if (!$perProduk): ?>
      <div class="rc-kosong">Belum ada order di bulan ini.</div>
    <?php endif; ?>
    <?php foreach ($perProduk as $pp): $lebar = $maksProduk ? round($pp['n'] / $maksProduk * 100) : 0; ?>
      <div class="rc-row" style="display:block">
        <div style="display:flex;align-items:center;gap:12px">
          <div class="rc-info">
            <b><?= e($pp['nama']) ?></b>
            <small><?= (int)$pp['n'] ?> order · <?= (int)$pp['selesai'] ?> selesai</small>
          </div>
          <div class="rc-right">
            <b><?= rc_rp($pp['rp']) ?></b>
            <small>penghasilan</small>
          </div>
        </div>
        <div class="rc-bar"><i style="width:<?= $lebar ?>%"></i></div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="rc-note">Tanggal dihitung dari kapan order dibuat. Penghasilan hanya dari order berstatus Selesai.</div>
</div>

<script>
(function () {
  var det = document.getElementById('rcDet');
  var cells = document.querySelectorAll('.rc-d[data-n]');
  Array.prototype.forEach.call(cells, function (c) {
    c.addEventListener('click', function () {
      Array.prototype.forEach.call(cells, function (x) { x.classList.remove('sel'); });
      c.classList.add('sel');
      var n = parseInt(c.getAttribute('data-n'), 10);
      var rp = parseInt(c.getAttribute('data-rp'), 10);
      det.textContent = n === 0
        ? c.getAttribute('data-tgl') + ': belum ada order'
        : c.getAttribute('data-tgl') + ': ' + n + ' order, penghasilan Rp ' + rp.toLocaleString('id-ID');
    });
  });
})();
</script>

<?php include __DIR__ . "/../layouts/admin_footer.php"; ?>