<?php
$judul = "Data Antrian";
$aktif = "antrian";
include __DIR__ . "/../layouts/admin_header.php";

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf'];

$statusList = ['antri' => 'Antri', 'diproses' => 'Diproses', 'ditunda' => 'Ditunda', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'];
if (empty($ditundaOk)) unset($statusList['ditunda']);
$prioList = [
  'brutal' => ['Inrush Brutal', '🔥'],
  'inrush' => ['Inrush',        '⚡'],
  'normal' => ['Normal',        '🕒'],
];
$pesan = "";

// ===== UBAH STATUS / PRIORITAS =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && hash_equals($csrf, $_POST['csrf'] ?? '')) {
    $id = (int)($_POST['id'] ?? 0);
    if (isset($statusList[$_POST['status'] ?? ''])) {
        $s = mysqli_prepare($conn, "UPDATE orders SET status = ? WHERE id = ?");
        mysqli_stmt_bind_param($s, "si", $_POST['status'], $id);
        mysqli_stmt_execute($s);
        mysqli_stmt_close($s);
        $pesan = "Order #$id diubah menjadi " . $statusList[$_POST['status']] . ".";
    } elseif (isset($prioList[$_POST['prioritas'] ?? ''])) {
        $s = mysqli_prepare($conn, "UPDATE orders SET prioritas = ? WHERE id = ?");
        mysqli_stmt_bind_param($s, "si", $_POST['prioritas'], $id);
        mysqli_stmt_execute($s);
        mysqli_stmt_close($s);
        $pesan = "Prioritas order #$id diubah menjadi " . $prioList[$_POST['prioritas']][0] . ".";
    }
}

// ===== AMBIL ANTRIAN: prioritas dulu, lalu siapa yang order duluan =====
$q = mysqli_query($conn, "
    SELECT o.id, o.catatan, o.status, o.prioritas, o.created_at,
           u.nama, u.username, u.no_hp, p.nama AS produk, p.harga
    FROM orders o
    JOIN users u  ON u.id = o.customer_id
    JOIN produk p ON p.id = o.produk_id
    WHERE o.status IN ('antri','diproses','ditunda')
    ORDER BY FIELD(o.prioritas, 'brutal', 'inrush', 'normal'), o.created_at ASC, o.id ASC
");
$grup = ['brutal' => [], 'inrush' => [], 'normal' => []];
while ($r = mysqli_fetch_assoc($q)) $grup[$r['prioritas']][] = $r;
$total = count($grup['brutal']) + count($grup['inrush']) + count($grup['normal']);

function wa($hp) {
    $hp = preg_replace('/\D/', '', (string)$hp);
    if ($hp === '') return '';
    if ($hp[0] === '0') $hp = '62' . substr($hp, 1);
    return "https://wa.me/" . $hp;
}
?>
<style>
  .sum{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:16px}
  .sum div{background:#fff;border:1px solid var(--line);border-radius:18px;padding:12px;text-align:center}
  .sum b{display:block;font-size:24px;line-height:1.2}
  .sum span{font-size:12px;font-weight:700;text-transform:uppercase}
  .sec{display:flex;align-items:center;gap:8px;margin:20px 4px 10px;font-size:16px}
  .sec small{font-size:12px;opacity:.7;font-weight:600}
  .olist{display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:14px}
  .oc{position:relative;background:#fff;border:1px solid var(--line);border-radius:20px;padding:14px 14px 14px 62px;
      display:flex;flex-direction:column;gap:6px;transition:transform .25s,box-shadow .25s}
  .oc:hover{transform:translateY(-4px);box-shadow:0 10px 24px #975ab540}
  .oc.brutal{border:2px solid #c0264f;background:linear-gradient(135deg,#fff,#fff0f5)}
  .oc.inrush{border:2px solid #e08a00;background:linear-gradient(135deg,#fff,#fff8e8)}
  .pos{
    position:absolute;left:14px;top:14px;width:36px;height:36px;border-radius:50%;background:var(--deep);color:#fff;
    font-weight:800;font-size:15px;display:flex;align-items:center;justify-content:center;
  }
  .oc.brutal .pos{background:#c0264f}
  .oc.inrush .pos{background:#e08a00}
  .oc .top{display:flex;justify-content:space-between;align-items:center;gap:6px;flex-wrap:wrap}
  .oc .no{font-size:12px;opacity:.7;font-weight:700}
  .oc .prd{font-size:16px;font-weight:800;line-height:1.25}
  .oc .hg{color:var(--mid);font-weight:800}
  .oc .cat{font-size:13px;background:#faf3ff;border-radius:12px;padding:8px 10px}
  .badge{padding:2px 12px;border-radius:999px;font-size:12px;font-weight:800}
  .b-antri{background:#dbeafe;color:#1e4fa3}
  .b-diproses{background:#ede0fb;color:#5b21a6}
  .b-ditunda{background:#fdebb9;color:#8a6410}
  .oc .row2{display:flex;gap:8px;align-items:center;margin-top:6px;flex-wrap:wrap}
  .oc select{flex:1;min-width:110px;padding:7px 10px;border:1px solid var(--line);border-radius:999px;font:inherit;font-size:13px;background:#fff}
  .oc form{margin:0;display:contents}
  .btn.wa{background:#1f9d55;padding:7px 14px;font-size:12px;display:inline-block}
  @media (max-width:600px){.oc{padding-left:58px}}
</style>

<?php if ($pesan): ?><div class="info"><?= e($pesan) ?></div><?php endif; ?>

<div class="sum pop">
  <?php foreach ($prioList as $k => $p): ?>
    <div><b><?= count($grup[$k]) ?></b><span><?= $p[1] ?> <?= e($p[0]) ?></span></div>
  <?php endforeach; ?>
</div>

<?php if ($total === 0): ?>
  <div class="panel muted">Antrian kosong. Order yang berstatus <b>Antri</b>, <b>Diproses</b>, atau <b>Ditunda</b> akan muncul di sini.</div>
<?php endif; ?>

<?php
$no = 1; $i = 0;
foreach ($prioList as $kp => $p):
  if (!$grup[$kp]) continue;
?>
  <h2 class="sec"><?= $p[1] ?> <?= e($p[0]) ?> <small>(<?= count($grup[$kp]) ?> order, yang order duluan di atas)</small></h2>
  <div class="olist">
  <?php foreach ($grup[$kp] as $o): ?>
    <div class="oc <?= $kp ?> pop" style="--i:<?= min($i++, 12) ?>">
      <div class="pos"><?= $no++ ?></div>
      <div class="top">
        <span class="no">#<?= (int)$o['id'] ?> &middot; <?= e(date('d M Y, H:i', strtotime($o['created_at']))) ?></span>
        <span class="badge b-<?= e($o['status']) ?>"><?= e($statusList[$o['status']] ?? $o['status']) ?></span>
      </div>
      <div class="prd"><?= e($o['produk']) ?> <span class="hg">Rp <?= number_format((int)$o['harga'], 0, ',', '.') ?></span></div>
      <div><b><?= e($o['nama']) ?></b> <span class="muted">@<?= e($o['username']) ?></span></div>
      <div class="cat"><?= e($o['catatan'] ?: 'Tidak ada catatan.') ?></div>

      <div class="row2">
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
          <select name="status" onchange="this.form.submit()" title="Status">
            <?php foreach ($statusList as $k => $label): ?>
              <option value="<?= $k ?>" <?= $k === $o['status'] ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
          </select>
        </form>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
          <select name="prioritas" onchange="this.form.submit()" title="Prioritas">
            <?php foreach ($prioList as $k => $pp): ?>
              <option value="<?= $k ?>" <?= $k === $o['prioritas'] ? 'selected' : '' ?>><?= $pp[1] ?> <?= e($pp[0]) ?></option>
            <?php endforeach; ?>
          </select>
        </form>
        <?php if (wa($o['no_hp'])): ?>
          <a class="btn wa" target="_blank" rel="noopener" href="<?= e(wa($o['no_hp'])) ?>">WA</a>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
  </div>
<?php endforeach; ?>

<?php include __DIR__ . "/../layouts/admin_footer.php"; ?>
