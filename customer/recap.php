<?php
$judul = 'Recap Calendar';
require __DIR__ . '/partials/header.php';
require_once __DIR__ . '/../config/customer_helper.php';
date_default_timezone_set('Asia/Jakarta');
$cid = (int)($_SESSION['id'] ?? 0);

$bln = $_GET['bulan'] ?? date('Y-m');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bln)) $bln = date('Y-m');
$awal   = strtotime($bln . '-01');
$jmlHari = (int)date('t', $awal);
$offset = (int)date('N', $awal) - 1; // Senin = 0
$prev   = date('Y-m', strtotime('-1 month', $awal));
$next   = date('Y-m', strtotime('+1 month', $awal));
$mulai  = date('Y-m-01 00:00:00', $awal);
$sampai = date('Y-m-01 00:00:00', strtotime('+1 month', $awal));

// Order per tanggal di bulan ini
$perHari = [];
$q = mysqli_query($conn, "SELECT DAY(created_at) d, COUNT(*) n, COALESCE(SUM(total),0) s FROM orders
    WHERE customer_id=$cid AND status<>'ditolak' AND created_at>='$mulai' AND created_at<'$sampai' GROUP BY DAY(created_at)");
while ($q && ($r = mysqli_fetch_assoc($q))) $perHari[(int)$r['d']] = ['n' => (int)$r['n'], 's' => (int)$r['s']];
$ordBulan = array_sum(array_column($perHari, 'n'));
$nomBulan = array_sum(array_column($perHari, 's'));

// Keseluruhan + seberapa sering order
$all = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) n, COALESCE(SUM(total),0) s, MIN(created_at) pertama, MAX(created_at) terakhir
    FROM orders WHERE customer_id=$cid AND status<>'ditolak'"));
$rata = null;
if ((int)$all['n'] > 1) {
    $selisih = max(1, (int)round((strtotime($all['terakhir']) - strtotime($all['pertama'])) / 86400));
    $rata = max(1, (int)round($selisih / ((int)$all['n'] - 1)));
}

// 6 bulan terakhir
$basis = strtotime(date('Y-m-01'));
$enam = [];
for ($i = 5; $i >= 0; $i--) $enam[date('Y-m', strtotime("-$i month", $basis))] = ['n' => 0, 's' => 0];
$dari = date('Y-m-01', strtotime('-5 month', $basis));
$q = mysqli_query($conn, "SELECT DATE_FORMAT(created_at,'%Y-%m') ym, COUNT(*) n, COALESCE(SUM(total),0) s FROM orders
    WHERE customer_id=$cid AND status<>'ditolak' AND created_at>='$dari' GROUP BY ym");
while ($q && ($r = mysqli_fetch_assoc($q))) if (isset($enam[$r['ym']])) $enam[$r['ym']] = ['n' => (int)$r['n'], 's' => (int)$r['s']];
$maks = max(1, max(array_column($enam, 'n')));
?>
<style>
  .rc{color:#3b2a66;display:flex;flex-direction:column;gap:14px}
  .rc-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px}
  .rc-stat{background:#fff;border-radius:20px;padding:14px;box-shadow:0 6px 16px rgba(155,127,214,.12)}
  .rc-stat small{display:block;font-size:11px;color:#7a6a9c;text-transform:uppercase;letter-spacing:.04em}
  .rc-stat b{display:block;font-size:22px;margin-top:6px}
  .rc-stat span{font-size:11px;color:#7a6a9c}
  .rc-box{background:#fff;border-radius:22px;padding:16px;box-shadow:0 6px 16px rgba(155,127,214,.12)}
  .rc-nav{display:flex;align-items:center;justify-content:space-between;margin-bottom:12px}
  .rc-nav h3{margin:0;font-size:16px}
  .rc-nav a{padding:7px 14px;border-radius:12px;background:#dccff6;color:#6a4fb3;font-weight:800;font-size:13px;text-decoration:none}
  .rc-cal{display:grid;grid-template-columns:repeat(7,1fr);gap:6px}
  .rc-h{text-align:center;font-size:11px;font-weight:800;color:#7a6a9c;padding:4px 0}
  .rc-d{aspect-ratio:1;border-radius:14px;background:#faf7ff;padding:6px;font-size:12px;font-weight:700;display:flex;flex-direction:column;justify-content:space-between;min-height:44px}
  .rc-d.kosong{background:transparent}
  .rc-d.ada{background:#cdeadb;color:#2f7a52}
  .rc-d.today{outline:2px solid #9b7fd6}
  .rc-d em{font-style:normal;font-size:10px;font-weight:800;align-self:flex-end;background:#5cbf8f;color:#fff;border-radius:99px;padding:1px 7px}
  .rc-bars{display:flex;align-items:flex-end;gap:10px;height:130px}
  .rc-bar{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;gap:4px;height:100%;font-size:11px;color:#7a6a9c}
  .rc-bar i{display:block;width:100%;background:linear-gradient(180deg,#bdaaf0,#9b7fd6);border-radius:10px 10px 4px 4px;min-height:4px}
  .rc-bar b{color:#3b2a66}
</style>

<div class="rc">
  <div class="rc-stats">
    <div class="rc-stat"><small>Order bulan ini</small><b><?= $ordBulan ?></b><span><?= e(namaBulan(date('n', $awal))) ?> <?= date('Y', $awal) ?></span></div>
    <div class="rc-stat"><small>Nominal bulan ini</small><b><?= rp($nomBulan) ?></b><span>tidak termasuk yang ditolak</span></div>
    <div class="rc-stat"><small>Total nominal order</small><b><?= rp((int)$all['s']) ?></b><span>dari <?= (int)$all['n'] ?> orderan</span></div>
    <div class="rc-stat"><small>Frekuensi order</small><b><?= $rata ? 'tiap ' . $rata . ' hari' : '-' ?></b><span><?= $rata ? 'rata-rata sekali order' : 'belum cukup data' ?></span></div>
  </div>

  <div class="rc-box">
    <div class="rc-nav">
      <a href="recap.php?bulan=<?= $prev ?>">‹</a>
      <h3><?= e(namaBulan(date('n', $awal))) ?> <?= date('Y', $awal) ?></h3>
      <a href="recap.php?bulan=<?= $next ?>">›</a>
    </div>
    <div class="rc-cal">
      <?php foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $h): ?><div class="rc-h"><?= $h ?></div><?php endforeach; ?>
      <?php for ($i = 0; $i < $offset; $i++): ?><div class="rc-d kosong"></div><?php endfor; ?>
      <?php for ($d = 1; $d <= $jmlHari; $d++):
          $ada = $perHari[$d] ?? null;
          $hariIni = (date('Y-m-d') === date('Y-m-', $awal) . sprintf('%02d', $d)); ?>
        <div class="rc-d <?= $ada ? 'ada' : '' ?> <?= $hariIni ? 'today' : '' ?>"
             <?= $ada ? 'title="' . $ada['n'] . ' order · ' . e(rp($ada['s'])) . '"' : '' ?>>
          <?= $d ?>
          <?php if ($ada): ?><em><?= $ada['n'] ?>x</em><?php endif; ?>
        </div>
      <?php endfor; ?>
    </div>
  </div>

  <div class="rc-box">
    <div class="rc-nav"><h3>6 bulan terakhir</h3></div>
    <div class="rc-bars">
      <?php foreach ($enam as $ym => $v): ?>
        <div class="rc-bar">
          <b><?= $v['n'] ?></b>
          <i style="height:<?= max(3, $v['n'] / $maks * 85) ?>%"></i>
          <?= e(substr(namaBulan((int)substr($ym, 5, 2)), 0, 3)) ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>