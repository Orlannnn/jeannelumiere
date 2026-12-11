<?php
ob_start(); // biar redirect setelah simpan tetap bisa jalan
date_default_timezone_set('Asia/Jakarta');
$judul = "Dashboard";
$aktif = "home";
include __DIR__ . "/../layouts/admin_header.php";
require_once __DIR__ . "/../config/stamp_helper.php";
pastikanTabelStamp($conn);

// ===== Status toko (Open / Close) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status_toko'])) {
    $baru = ($_POST['status_toko'] === 'open') ? 'open' : 'close';
    $stt = mysqli_prepare($conn, "INSERT INTO pengaturan_toko (nama, nilai) VALUES ('status_toko', ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)");
    mysqli_stmt_bind_param($stt, 's', $baru);
    mysqli_stmt_execute($stt);
    header('Location: home.php');
    exit;
}

// ===== Promo hari ini (tampil di banner customer) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['promo_aksi'])) {
    $teks = mb_substr(trim($_POST['promo_teks'] ?? ''), 0, 100);
    if ($_POST['promo_aksi'] === 'hapus' || $teks === '') {
        mysqli_query($conn, "DELETE FROM pengaturan_toko WHERE nama IN ('promo_teks','promo_tanggal')");
    } else {
        $tgl = date('Y-m-d');
        $sp = mysqli_prepare($conn, "INSERT INTO pengaturan_toko (nama, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)");
        $k = 'promo_teks';    mysqli_stmt_bind_param($sp, 'ss', $k, $teks); mysqli_stmt_execute($sp);
        $k = 'promo_tanggal'; mysqli_stmt_bind_param($sp, 'ss', $k, $tgl);  mysqli_stmt_execute($sp);
    }
    header('Location: home.php');
    exit;
}

// ===== Antrian: ubah status (Proses / Tunda / Selesai) =====
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['antrian_aksi'])) {
    $ok = false;
    $mapAksi = ['proses' => 'diproses', 'tunda' => 'ditunda', 'selesai' => 'selesai'];
    $aksiA = $_POST['antrian_aksi'];
    if (hash_equals($csrf, $_POST['csrf'] ?? '') && isset($mapAksi[$aksiA]) && ($aksiA !== 'tunda' || $ditundaOk)) {
        $oid = (int)($_POST['id'] ?? 0);
        $stBaru = $mapAksi[$aksiA];
        $su = mysqli_prepare($conn, "UPDATE orders SET status = ? WHERE id = ? AND status IN ('antri','diproses','ditunda')");
        mysqli_stmt_bind_param($su, 'si', $stBaru, $oid);
        mysqli_stmt_execute($su);
        mysqli_stmt_close($su);
        $ok = true;
    }
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
        ob_clean();
        header('Content-Type: application/json');
        echo json_encode(['ok' => $ok]);
        exit;
    }
    header('Location: home.php');
    exit;
}

$tokoOpen = false;
$qt = mysqli_query($conn, "SELECT nilai FROM pengaturan_toko WHERE nama='status_toko'");
if ($qt && ($rt = mysqli_fetch_assoc($qt))) { $tokoOpen = ($rt['nilai'] === 'open'); }

// Promo aktif = yang diisi hari ini saja (besok otomatis hilang)
$promoAktif = '';
$pr = [];
$qp = mysqli_query($conn, "SELECT nama, nilai FROM pengaturan_toko WHERE nama IN ('promo_teks','promo_tanggal')");
while ($qp && ($rp = mysqli_fetch_assoc($qp))) { $pr[$rp['nama']] = $rp['nilai']; }
if (($pr['promo_tanggal'] ?? '') === date('Y-m-d')) { $promoAktif = $pr['promo_teks'] ?? ''; }

// Daftar antrian: prioritas dulu (brutal > inrush > normal), lalu yang order duluan
$antrianList = [];
$qa = mysqli_query($conn, "
    SELECT o.id, o.catatan, o.status, o.prioritas, o.created_at,
           u.nama, u.no_hp, p.nama AS produk
    FROM orders o
    JOIN users u  ON u.id = o.customer_id
    JOIN produk p ON p.id = o.produk_id
    WHERE o.status IN ('menunggu','antri','diproses')
    ORDER BY FIELD(o.prioritas, 'brutal', 'inrush', 'normal'), o.created_at ASC, o.id ASC
");
while ($qa && ($ra = mysqli_fetch_assoc($qa))) { $antrianList[] = $ra; }
$statusLabel = ['antri' => 'Antri', 'diproses' => 'Diproses', 'ditunda' => 'Ditunda'];
$prioLabel   = ['brutal' => '🔥 Brutal', 'inrush' => '⚡ Inrush', 'normal' => ''];
if (!function_exists('wa_link')) {
    function wa_link($hp) {
        $hp = preg_replace('/\D/', '', (string)$hp);
        if ($hp === '') return '';
        if ($hp[0] === '0') $hp = '62' . substr($hp, 1);
        return 'https://wa.me/' . $hp;
    }
}

// Hitung order per status
$st = ['menunggu'=>0, 'antri'=>0, 'diproses'=>0, 'ditunda'=>0, 'selesai'=>0, 'ditolak'=>0];
$q = mysqli_query($conn, "SELECT status, COUNT(*) AS n FROM orders GROUP BY status");
while ($r = mysqli_fetch_assoc($q)) { $st[$r['status']] = (int)$r['n']; }

$totalOrder = array_sum($st);
$customer   = jumlah($conn, "SELECT COUNT(*) FROM users WHERE role = 'customer'");
$produk     = jumlah($conn, "SELECT COUNT(*) FROM produk");

// Customer yang stampnya sudah cukup untuk klaim produk gratis
$siapKlaim = jumlah($conn, "
    SELECT COUNT(*) FROM users u
    WHERE u.role = 'customer'
      AND (COALESCE((SELECT SUM(jumlah) FROM stamp_log WHERE customer_id = u.id), 0)
         - COALESCE((SELECT SUM(stamp_dipakai) FROM stamp_redeem WHERE customer_id = u.id), 0)) >= " . STAMP_TARGET);

// Recap bulanan: jumlah order bulan ini
$bulanNama  = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$bulanIni   = $bulanNama[(int)date('n')] . ' ' . date('Y');
$awalBulan  = date('Y-m-01 00:00:00');
$orderBulan = jumlah($conn, "SELECT COUNT(*) FROM orders WHERE created_at >= '$awalBulan'");

$u = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS n, AVG(rating) AS r FROM ulasan"));
$ulasan = (int)$u['n'];
$rata   = $ulasan > 0 ? number_format($u['r'], 1) : null;

// label, angka (null = tampil "Kelola →"), ikon, link, tambahan, warna
$cards = [
  ['Jumlah Customer',      $customer,       '👥', 'data_customer.php',   '',  'lav'],
  ['Total Orderan',        $totalOrder,     '🧾', 'data_orderan.php',    '',  'pink'],
  ['Stamp',                $siapKlaim,      '🎟️', 'stamp.php',           'siap klaim', 'yel'],
  ['Recap Bulanan',        $orderBulan,     '📅', 'recap_bulanan.php',   $bulanIni, 'mint'],
  ['Selesai',              $st['selesai'],  '✔',  'data_orderan.php',    '',  'blue'],
  ['Ditunda',              $st['ditunda'],  '⏸️', 'data_orderan.php',    '',  'pink'],
  ['Jumlah Produk',        $produk,         '🛍️', 'data_produk.php',     '',  'lav'],
  ['Jumlah Ulasan',        $ulasan,         '😊', 'data_ulasan.php',     $rata ? '⭐ ' . $rata : '', 'yel'],
  ['Benefit Class',        null,            '🏆', 'data_benefit.php',    '',  'mint'],
  ['Payment',              null,            '💳', 'data_payment.php',    '',  'blue'],
];
?>

<style>
  .dx { --lav:#dccff6; --lav2:#9b7fd6; --pink:#fcd5e5; --yel:#fdebb9; --mint:#cdeadb; --blue:#cfe2fb;
        --ink:#3d2a66; --muted:#7a6a9c; display:flex; flex-direction:column; gap:14px; color:var(--ink); }
  .dx a { color:inherit; text-decoration:none; }

  /* ===== ANIMASI POP UP ===== */
  @keyframes dxPop {
    0%   { opacity:0; transform:scale(.7) translateY(30px); }
    60%  { opacity:1; transform:scale(1.04) translateY(-3px); }
    100% { opacity:1; transform:none; }
  }
  @keyframes dxDot { 0%,100%{ transform:scale(1); } 50%{ transform:scale(1.25); } }

  /* Kartu statistik */
  .dx-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(150px,1fr)); gap:12px; }
  .dx-card { background:#fff; border-radius:20px; padding:14px; display:flex; flex-direction:column; gap:10px;
             box-shadow:0 6px 16px rgba(155,127,214,.12); transition:transform .2s, box-shadow .2s;
             animation:dxPop .6s cubic-bezier(.34,1.56,.64,1) backwards;
             animation-delay:calc(var(--i,0) * .07s); }
  .dx-card:hover { transform:translateY(-3px); box-shadow:0 10px 22px rgba(155,127,214,.22); }
  .dx-ic { width:38px; height:38px; border-radius:13px; display:grid; place-items:center; font-size:17px; }
  .dx .dx-ic.lav{background:#dccff6 !important} .dx .dx-ic.pink{background:#fcd5e5 !important}
  .dx .dx-ic.yel{background:#fdebb9 !important} .dx .dx-ic.mint{background:#cdeadb !important}
  .dx .dx-ic.blue{background:#cfe2fb !important}
  .dx-lb { font-size:11px; color:var(--muted); text-transform:uppercase; letter-spacing:.04em; }
  .dx-num { font-size:26px; font-weight:800; line-height:1; }
  .dx-num .star { font-size:11px; font-weight:700; color:#d99a00; margin-left:6px; }
  .dx-go { display:inline-block; font-size:14px; font-weight:800; line-height:26px; color:#7a5bc0; }

  /* Panel bawah: tinggi mengikuti isi (tidak ditarik sama tinggi) */
  .dx-panels { display:grid; grid-template-columns:repeat(auto-fit,minmax(260px,1fr)); gap:12px; align-items:stretch; }
  .dx-col { display:flex; flex-direction:column; gap:12px; }
  .dx-panel { background:#fff; border-radius:22px; padding:16px; box-shadow:0 6px 16px rgba(155,127,214,.12);
              animation:dxPop .65s cubic-bezier(.34,1.56,.64,1) backwards; animation-delay:.8s; }
  .dx-col .dx-panel:nth-child(2) { animation-delay:.92s; }
  #antrian { animation-delay:1.04s; }
  .dx-panel h3 { margin:0 0 12px; font-size:15px; }

  /* Status toko */
  .dx-toko-now { display:flex; align-items:center; gap:10px; margin-bottom:14px; }
  .dx-dot { width:14px; height:14px; border-radius:50%; flex-shrink:0; animation:dxDot 2s ease-in-out infinite; }
  .dx-dot.on  { background:#3c9d68; box-shadow:0 0 0 5px #cdeadb; }
  .dx-dot.off { background:#e0527a; box-shadow:0 0 0 5px #fcd5e5; }
  .dx-toko-now b { font-size:18px; }
  .dx-toko-now span { font-size:12px; color:var(--muted); display:block; }
  .dx-switch { display:flex; gap:8px; margin:0; }
  .dx-switch button { flex:1; border:2px solid transparent; cursor:pointer; font:inherit; font-weight:800; font-size:14px;
                      padding:13px 10px; border-radius:16px; background:#f3effb !important; color:var(--muted) !important;
                      transition:transform .2s; }
  .dx-switch button:hover { transform:scale(1.04); }
  .dx-switch button.open.cur  { background:#cdeadb !important; color:#2f7a52 !important; border-color:#a9dcc2; box-shadow:0 6px 14px rgba(120,200,160,.35); }
  .dx-switch button.close.cur { background:#fcd5e5 !important; color:#b0507f !important; border-color:#f4b4d0; box-shadow:0 6px 14px rgba(238,122,174,.3); }
  .dx-switch button:focus-visible { outline:2px solid var(--lav2); outline-offset:2px; }

  /* Promo hari ini */
  .dx-promo-now { display:block; max-width:100%; padding:12px 14px; border-radius:12px; font-size:12px; font-weight:800;
                  background:#fdebb9; color:#8a6410; margin-bottom:12px; overflow-wrap:anywhere; line-height:1.45; }
  .dx-promo-now.kosong { background:#f3effb; color:var(--muted); font-weight:600; }
  .dx-promo input[type=text] { width:100%; box-sizing:border-box; border:2px solid #ece4fb; border-radius:14px; padding:11px 12px;
                               font:inherit; font-size:13px; background:#faf7ff; color:var(--ink); outline:0; }
  .dx-promo input[type=text]:focus { border-color:var(--lav2); }
  .dx-promo-btn { display:flex; gap:8px; margin-top:10px; }
  .dx-promo-btn button { flex:1; border:2px solid transparent; cursor:pointer; font:inherit; font-weight:800; font-size:13px; padding:11px 10px; border-radius:14px;
                         transition:transform .2s; }
  .dx-promo-btn button:hover { transform:scale(1.05); }
  .dx-promo-btn .simpan { background:#fdebb9 !important; color:#8a6410 !important; border-color:#f6dd8e; box-shadow:0 6px 14px rgba(245,184,61,.25); }
  .dx-promo-btn .hapus  { background:#dccff6 !important; color:#6a4fb3 !important; border-color:#c9b8f0; }

  .dx-rate { display:flex; align-items:center; gap:14px; }
  .dx-rate .big { font-size:38px; font-weight:800; padding:14px 18px; border-radius:20px;
                  background:linear-gradient(135deg,var(--lav),var(--pink)); }
  .dx-rate .txt { font-size:12px; color:var(--muted); }
  .dx-links { display:flex; flex-direction:column; gap:8px; }
  .dx-links a { padding:11px 14px; border-radius:14px; font-size:13px; font-weight:600; }
  .dx .dx-links a:nth-child(1){ background:#dccff6 !important; }
  .dx .dx-links a:nth-child(2){ background:#fcd5e5 !important; }
  .dx .dx-links a:nth-child(3){ background:#fdebb9 !important; }
  .dx .dx-links a:nth-child(4){ background:#cdeadb !important; }

  /* Antrian */
  /* Kotak antrian: tingginya selalu ikut kolom Status Toko + Promo, isinya scroll di dalam */
  #antrian { position:relative; padding:0; min-height:320px; }
  #antrian .aq-wrap { position:absolute; inset:0; padding:16px; display:flex; flex-direction:column; min-height:0; }
  #antrian .dx-aq-list { flex:1; max-height:none; min-height:0; }
  .dx-aq-head { display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:12px; }
  .dx-aq-count { font-size:11px; font-weight:800; padding:4px 12px; border-radius:999px; background:#dccff6; color:#6a4fb3; }
  .dx-aq-list { display:flex; flex-direction:column; gap:8px; max-height:560px; overflow-y:auto; padding:2px; }
  .dx-aq-kosong { padding:22px 10px; text-align:center; font-size:13px; color:var(--muted); }
  .dx-aq-kosong[hidden] { display:none; }
  .dx-aq-all { display:block; margin-top:12px; text-align:center; font-size:12px; font-weight:800; color:#7a5bc0; }

  .aq { background:#faf7ff; border-radius:18px; border-left:5px solid #dccff6; overflow:hidden; transition:opacity .2s;
        animation:dxPop .5s cubic-bezier(.34,1.56,.64,1) backwards;
        animation-delay:calc(1.2s + var(--i,0) * .06s); }
  .aq.brutal { background:#fff0f5; border-left-color:#f08cb0; }
  .aq.inrush { background:#fff8e8; border-left-color:#f0b955; }
  .aq.st-ditunda { opacity:.7; }
  .aq-head { width:100%; display:flex; align-items:center; gap:10px; padding:11px 12px; border:0; background:transparent;
             font:inherit; color:var(--ink); text-align:left; cursor:pointer; }
  .aq-pos { flex:none; width:30px; height:30px; border-radius:50%; background:#9b7fd6; color:#fff; display:grid; place-items:center; font-weight:800; font-size:13px; }
  .aq.brutal .aq-pos { background:#f08cb0; }
  .aq.inrush .aq-pos { background:#e8a838; }
  .aq-info { flex:1; min-width:0; display:flex; flex-direction:column; }
  .aq-info b { font-size:14px; overflow-wrap:anywhere; }
  .aq-info small { font-size:11px; color:var(--muted); }
  .aq-pr { flex:none; font-size:10px; font-weight:800; padding:3px 8px; border-radius:999px; background:#fff; color:#8a5a00; }
  .aq-st { flex:none; font-size:10px; font-weight:800; padding:3px 10px; border-radius:999px; }
  .aq.st-antri .aq-st { background:#cfe2fb; color:#2f5fa5; }
  .aq.st-diproses .aq-st { background:#dccff6; color:#6a4fb3; }
  .aq.st-ditunda .aq-st { background:#fdebb9; color:#8a6410; }
  .aq-body { display:none; padding:0 12px 12px; }
  .aq.open .aq-body { display:block; }
  .aq-cat { font-size:12px; background:#fff; border-radius:12px; padding:8px 10px; margin-bottom:10px; color:var(--ink); }
  .aq-acts { display:flex; gap:8px; flex-wrap:wrap; }
  .aq-b { flex:1; min-width:70px; border:2px solid transparent; border-radius:14px; padding:9px 10px; font:inherit; font-weight:800; font-size:13px; cursor:pointer; text-align:center; text-decoration:none; }
  .aq-b:disabled { opacity:.5; cursor:default; }
  .aq-b.proses  { background:#dccff6; color:#6a4fb3; border-color:#c9b8f0; }
  .aq-b.tunda   { background:#fdebb9; color:#8a6410; border-color:#f6dd8e; }
  .aq-b.selesai { background:#cdeadb; color:#2f7a52; border-color:#a9dcc2; }
  .aq-b.wa      { background:#fff; color:#2f7a52; border-color:#a9dcc2; flex:none; }
  .aq-b.cur { box-shadow:0 0 0 3px rgba(155,127,214,.35); }
  .aq.out { max-height:0 !important; opacity:0; margin:-4px 0; transition:max-height .45s ease, opacity .35s ease, margin .45s ease; }

  @media (prefers-reduced-motion:reduce) {
    .dx-card, .dx-panel, .aq, .dx-dot { animation:none; }
  }
</style>

<div class="dx">

  <div class="dx-grid">
    <?php foreach ($cards as $n => $c): ?>
      <a class="dx-card" style="--i:<?= $n ?>" href="<?= $c[3] ?>">
        <div class="dx-ic <?= $c[5] ?>"><?= $c[2] ?></div>
        <div class="dx-lb"><?= e($c[0]) ?></div>
        <div class="dx-num">
          <?php if ($c[1] === null): ?><span class="dx-go">Kelola →</span><?php else: ?><?= (int)$c[1] ?><?php endif; ?>
          <?php if ($c[4]): ?><span class="star"><?= e($c[4]) ?></span><?php endif; ?>
        </div>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="dx-panels">
    <div class="dx-col">
      <div class="dx-panel">
        <h3>Status Toko</h3>
        <div class="dx-toko-now">
          <div class="dx-dot <?= $tokoOpen ? 'on' : 'off' ?>"></div>
          <div>
            <b><?= $tokoOpen ? 'Open' : 'Close' ?></b>
            <span><?= $tokoOpen ? 'Customer bisa membuat orderan baru' : 'Customer tidak bisa membuat orderan baru' ?></span>
          </div>
        </div>
        <form method="post" class="dx-switch">
          <button type="submit" name="status_toko" value="open"  class="open <?= $tokoOpen ? 'cur' : '' ?>">🟢 Open</button>
          <button type="submit" name="status_toko" value="close" class="close <?= $tokoOpen ? '' : 'cur' ?>">🔴 Close</button>
        </form>
      </div>

      <div class="dx-panel dx-promo">
        <h3>🎁 Promo Hari Ini</h3>
        <?php if ($promoAktif !== ''): ?>
          <div class="dx-promo-now"><?= e($promoAktif) ?></div>
        <?php else: ?>
          <div class="dx-promo-now kosong">Belum ada promo hari ini</div>
        <?php endif; ?>
        <form method="post">
          <input type="text" name="promo_teks" value="<?= e($promoAktif) ?>" maxlength="100" placeholder="Contoh: Diskon 10% semua tema" autocomplete="off">
          <div class="dx-promo-btn">
            <button type="submit" name="promo_aksi" value="simpan" class="simpan">Simpan</button>
            <button type="submit" name="promo_aksi" value="hapus" class="hapus">Hapus</button>
          </div>
        </form>
      </div>
    </div>

    <div class="dx-panel" id="antrian">
     <div class="aq-wrap">
      <div class="dx-aq-head">
        <h3 style="margin:0">⏳ Antrian</h3>
        <span class="dx-aq-count" id="aqCount"><?= count($antrianList) ?> antrian</span>
      </div>

      <div class="dx-aq-list" id="aqList">
        <?php foreach ($antrianList as $i => $o): ?>
          <div class="aq <?= e($o['prioritas']) ?> st-<?= e($o['status']) ?>" style="--i:<?= min($i, 8) ?>" data-id="<?= (int)$o['id'] ?>">
            <button type="button" class="aq-head">
              <span class="aq-pos"><?= $i + 1 ?></span>
              <span class="aq-info">
                <b><?= e($o['produk']) ?></b>
                <small><?= e($o['nama']) ?> · #<?= (int)$o['id'] ?></small>
              </span>
              <?php if (!empty($prioLabel[$o['prioritas']])): ?><span class="aq-pr"><?= $prioLabel[$o['prioritas']] ?></span><?php endif; ?>
              <span class="aq-st"><?= e($statusLabel[$o['status']] ?? $o['status']) ?></span>
            </button>
            <div class="aq-body">
              <div class="aq-cat"><?= e($o['catatan'] ?: 'Tidak ada catatan.') ?></div>
              <div class="aq-acts">
                <button type="button" class="aq-b proses <?= $o['status'] === 'diproses' ? 'cur' : '' ?>" data-aksi="proses">Proses</button>
                <?php if ($ditundaOk): ?><button type="button" class="aq-b tunda <?= $o['status'] === 'ditunda' ? 'cur' : '' ?>" data-aksi="tunda">Tunda</button><?php endif; ?>
                <button type="button" class="aq-b selesai" data-aksi="selesai">Selesai</button>
                <?php if (wa_link($o['no_hp'])): ?><a class="aq-b wa" target="_blank" rel="noopener" href="<?= e(wa_link($o['no_hp'])) ?>">WA</a><?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="dx-aq-kosong" id="aqKosong" <?= $antrianList ? 'hidden' : '' ?>>Antrian kosong 🎉</div>
      <a class="dx-aq-all" href="data_antrian.php">Lihat semua antrian →</a>
     </div>
    </div>
  </div>

</div>

<script>
(function(){
  var list = document.getElementById('aqList'); if (!list) return;
  var CSRF = <?= json_encode($csrf) ?>;
  var LBL = {antri:'Antri', diproses:'Diproses', ditunda:'Ditunda'};
  var STAT = {proses:'diproses', tunda:'ditunda'};

  function renumber(){
    var n = list.querySelectorAll('.aq');
    Array.prototype.forEach.call(n, function(el, i){ el.querySelector('.aq-pos').textContent = i + 1; });
    document.getElementById('aqCount').textContent = n.length + ' antrian';
    document.getElementById('aqKosong').hidden = n.length > 0;
  }

  list.addEventListener('click', function(ev){
    var head = ev.target.closest('.aq-head');
    if (head) {
      var it = head.parentNode, was = it.classList.contains('open');
      Array.prototype.forEach.call(list.querySelectorAll('.aq.open'), function(o){ o.classList.remove('open'); });
      if (!was) it.classList.add('open');
      return;
    }
    var b = ev.target.closest('.aq-b[data-aksi]'); if (!b) return;
    var it = b.closest('.aq'), aksi = b.getAttribute('data-aksi');
    if (aksi === 'selesai' && !confirm('Tandai antrian ini selesai?')) return;

    var btns = it.querySelectorAll('.aq-b[data-aksi]');
    Array.prototype.forEach.call(btns, function(x){ x.disabled = true; });

    var fd = new FormData();
    fd.append('antrian_aksi', aksi); fd.append('id', it.getAttribute('data-id')); fd.append('csrf', CSRF);
    fetch('home.php', {method:'POST', body:fd, headers:{'X-Requested-With':'fetch'}})
      .then(function(r){ return r.json(); })
      .then(function(d){
        if (!d.ok) throw new Error('gagal');
        if (aksi === 'selesai') {
          // tenggelam, antrian di bawahnya otomatis naik
          it.style.maxHeight = it.offsetHeight + 'px';
          void it.offsetHeight;
          it.classList.add('out');
          setTimeout(function(){ it.remove(); renumber(); }, 480);
        } else {
          var st = STAT[aksi];
          it.className = it.className.replace(/\bst-\w+/, 'st-' + st);
          it.querySelector('.aq-st').textContent = LBL[st];
          Array.prototype.forEach.call(btns, function(x){
            x.disabled = false;
            x.classList.toggle('cur', STAT[x.getAttribute('data-aksi')] === st);
          });
        }
      })
      .catch(function(){
        alert('Gagal mengubah status, coba lagi.');
        Array.prototype.forEach.call(btns, function(x){ x.disabled = false; });
      });
  });
})();
</script>

<?php include __DIR__ . "/../layouts/admin_footer.php"; ?>