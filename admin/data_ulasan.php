<?php
$judul = "Data Ulasan";
$aktif = "ulasan";
include __DIR__ . "/../layouts/admin_header.php";

if (!function_exists('e')) {
    function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrf  = $_SESSION['csrf'];
$pesan = "";

// ===== HAPUS ULASAN =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && hash_equals($csrf, $_POST['csrf'] ?? '') && ($_POST['aksi'] ?? '') === 'hapus') {
    $id = (int)($_POST['id'] ?? 0);
    $s = mysqli_prepare($conn, "DELETE FROM ulasan WHERE id = ?");
    mysqli_stmt_bind_param($s, "i", $id);
    mysqli_stmt_execute($s);
    $pesan = mysqli_stmt_affected_rows($s) > 0 ? "Ulasan berhasil dihapus." : "Ulasan tidak ditemukan.";
    mysqli_stmt_close($s);
}

// ===== STATISTIK (dari semua ulasan) =====
$dist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
$q = mysqli_query($conn, "SELECT rating, COUNT(*) AS n FROM ulasan GROUP BY rating");
while ($r = mysqli_fetch_assoc($q)) {
    if (isset($dist[(int)$r['rating']])) $dist[(int)$r['rating']] = (int)$r['n'];
}
$totalAll = array_sum($dist);
$rata = $totalAll ? (5*$dist[5] + 4*$dist[4] + 3*$dist[3] + 2*$dist[2] + $dist[1]) / $totalAll : 0;

// ===== FILTER + CARI + HALAMAN =====
$fr   = (int)($_GET['rating'] ?? 0);
if ($fr < 1 || $fr > 5) $fr = 0;
$cari = trim($_GET['cari'] ?? '');
$like = "%" . $cari . "%";
$per  = 12;
$hal  = max(1, (int)($_GET['hal'] ?? 1));

$from = " FROM ulasan u
          JOIN users c  ON c.id = u.customer_id
          JOIN orders o ON o.id = u.order_id
          JOIN produk p ON p.id = o.produk_id
          WHERE (? = 0 OR u.rating = ?)
            AND (c.nama LIKE ? OR c.username LIKE ? OR p.nama LIKE ? OR IFNULL(u.komentar,'') LIKE ?)";

$s = mysqli_prepare($conn, "SELECT COUNT(*)" . $from);
mysqli_stmt_bind_param($s, "iissss", $fr, $fr, $like, $like, $like, $like);
mysqli_stmt_execute($s);
$total = (int)mysqli_fetch_row(mysqli_stmt_get_result($s))[0];
mysqli_stmt_close($s);

$pages  = max(1, (int)ceil($total / $per));
$hal    = min($hal, $pages);
$offset = ($hal - 1) * $per;

$s = mysqli_prepare($conn, "SELECT u.id, u.rating, u.komentar, u.created_at, c.nama, c.username,
                                   o.id AS oid, p.nama AS produk" . $from . "
                            ORDER BY u.created_at DESC, u.id DESC LIMIT ? OFFSET ?");
mysqli_stmt_bind_param($s, "iissssii", $fr, $fr, $like, $like, $like, $like, $per, $offset);
mysqli_stmt_execute($s);
$hasil = mysqli_stmt_get_result($s);

// ===== FUNGSI BANTU =====
function ulUrl($p){
    $q = array_filter($p, function($v){ return $v !== '' && $v !== 0 && $v !== null; });
    return 'data_ulasan.php' . ($q ? '?' . http_build_query($q) : '');
}
function ulBintang($n){
    $n = max(0, min(5, (int)$n));
    return str_repeat('★', $n) . '<span class="ul-off">' . str_repeat('★', 5 - $n) . '</span>';
}
$warna = [5 => '#5FBF9A', 4 => '#6FA8E8', 3 => '#E9A93A', 2 => '#F59E7A', 1 => '#E0527E'];
?>
<style>
  @keyframes ulPop{0%{opacity:0;transform:scale(.8) translateY(20px)}60%{opacity:1;transform:scale(1.03)}100%{opacity:1;transform:none}}
  .ul-pop{opacity:0;animation:ulPop .55s cubic-bezier(.34,1.56,.64,1) forwards;animation-delay:calc(var(--i,0) * .06s)}
  .ul-box{background:#fff;border:1px solid #d9b6f0;border-radius:20px;padding:16px;margin-bottom:14px}
  .ul-info{background:#DDF3E8;border:1.5px solid #5FBF9A;color:#1d6b4a;border-radius:14px;padding:9px 14px;font-weight:700;margin-bottom:14px}
  .ul-muted{opacity:.7}

  .ul-top{display:grid;grid-template-columns:200px 1fr;gap:14px;margin-bottom:14px}
  @media (max-width:700px){.ul-top{grid-template-columns:1fr}}
  .ul-score{text-align:center;border-radius:20px;padding:18px 10px;background:linear-gradient(135deg,#DCCFF5,#FBD3E2)}
  .ul-score b{display:block;font-size:46px;line-height:1}
  .ul-stars{color:#F5A623;letter-spacing:2px;font-size:16px}
  .ul-off{color:#E3D9F3}
  .ul-score span{font-size:13px;font-weight:800}

  .ul-bar{display:flex;align-items:center;gap:10px;margin:6px 0;font-size:13px;font-weight:800;color:inherit;text-decoration:none}
  .ul-bar i{flex:1;height:12px;border-radius:99px;background:#F1EAFB;overflow:hidden;font-style:normal}
  .ul-bar i em{display:block;height:100%;border-radius:99px;font-style:normal}
  .ul-bar:hover{transform:translateX(3px)}
  .ul-bar{transition:transform .2s}
  .ul-bar small{width:26px;text-align:right;font-weight:700;opacity:.8}

  .ul-search{display:flex;gap:8px}
  .ul-search input{flex:1;padding:9px 14px;border:1px solid #d9b6f0;border-radius:999px;font:inherit;outline:none}
  .ul-search input:focus{box-shadow:0 0 0 3px #975ab533}
  .ul-btn{border:0;background:#975AB5;color:#fff;padding:9px 18px;border-radius:999px;font:inherit;font-weight:700;cursor:pointer;transition:transform .2s,background .2s}
  .ul-btn:hover{transform:scale(1.05);background:#4E1A62}
  .ul-btn.red{background:#E0527E;padding:6px 14px;font-size:12px}
  .ul-chips{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
  .ul-chip{padding:6px 14px;border-radius:999px;border:1px solid #d9b6f0;background:#fff;font-size:13px;font-weight:800;text-decoration:none;color:inherit;transition:transform .2s}
  .ul-chip:hover{transform:scale(1.06)}
  .ul-chip.on{background:#4E1A62;border-color:#4E1A62;color:#fff}
  .ul-chip small{opacity:.75;margin-left:3px}

  .ul-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:14px}
  .ul-card{
    background:#fff;border:1px solid #ead8f7;border-left:6px solid var(--c);border-radius:18px;padding:14px;
    display:flex;flex-direction:column;gap:8px;transition:transform .25s,box-shadow .25s;
  }
  .ul-card:hover{transform:translateY(-4px);box-shadow:0 10px 22px #975ab53a}
  .ul-head{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap}
  .ul-date{font-size:12px;opacity:.7;font-weight:700}
  .ul-text{background:color-mix(in srgb,var(--c) 14%,#fff);border-radius:12px;padding:10px 12px;font-weight:600;min-height:44px;word-break:break-word}
  .ul-meta{font-size:13px}
  .ul-meta b{font-size:14px}
  .ul-foot{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-top:auto}
  .ul-foot form{margin:0}

  .ul-pager{display:flex;gap:6px;justify-content:center;flex-wrap:wrap;margin:18px 0 6px}
  .ul-pager a,.ul-pager span{min-width:36px;height:36px;padding:0 10px;border-radius:12px;border:1px solid #d9b6f0;background:#fff;
    display:flex;align-items:center;justify-content:center;font-weight:800;font-size:13px;text-decoration:none;color:inherit}
  .ul-pager a:hover{background:#F1EAFB}
  .ul-pager .on{background:#4E1A62;border-color:#4E1A62;color:#fff}
  .ul-pager .dis{opacity:.4}
</style>

<?php if ($pesan): ?><div class="ul-info"><?= e($pesan) ?></div><?php endif; ?>

<!-- ===== RINGKASAN ===== -->
<div class="ul-top">
  <div class="ul-score ul-pop">
    <b><?= $totalAll ? number_format($rata, 1) : '–' ?></b>
    <div class="ul-stars"><?= ulBintang(round($rata)) ?></div>
    <span><?= $totalAll ?> ulasan</span>
  </div>
  <div class="ul-box ul-pop" style="--i:1;margin:0">
    <?php foreach ($dist as $star => $n): $pct = $totalAll ? round($n / $totalAll * 100) : 0; ?>
      <a class="ul-bar" href="<?= e(ulUrl(['rating' => $star, 'cari' => $cari])) ?>">
        <span><?= $star ?> ★</span>
        <i><em style="width:<?= $pct ?>%;background:<?= $warna[$star] ?>"></em></i>
        <small><?= $n ?></small>
      </a>
    <?php endforeach; ?>
  </div>
</div>

<!-- ===== CARI + FILTER ===== -->
<div class="ul-box ul-pop" style="--i:2">
  <form class="ul-search" method="get">
    <?php if ($fr): ?><input type="hidden" name="rating" value="<?= $fr ?>"><?php endif; ?>
    <input type="text" name="cari" placeholder="Cari customer / produk / isi ulasan" value="<?= e($cari) ?>">
    <button class="ul-btn" type="submit">Cari</button>
  </form>
  <div class="ul-chips">
    <a class="ul-chip <?= $fr === 0 ? 'on' : '' ?>" href="<?= e(ulUrl(['cari' => $cari])) ?>">Semua<small><?= $totalAll ?></small></a>
    <?php foreach ($dist as $star => $n): ?>
      <a class="ul-chip <?= $fr === $star ? 'on' : '' ?>" href="<?= e(ulUrl(['rating' => $star, 'cari' => $cari])) ?>"><?= $star ?> ★<small><?= $n ?></small></a>
    <?php endforeach; ?>
  </div>
</div>

<p class="ul-muted" style="margin:0 4px 10px">Menampilkan <?= $total ?> ulasan</p>

<!-- ===== DAFTAR ULASAN ===== -->
<?php if ($total === 0): ?>
  <div class="ul-box ul-muted">Belum ada ulasan yang cocok. Ulasan muncul di sini setelah customer memberi rating pada order yang selesai.</div>
<?php endif; ?>

<div class="ul-list">
  <?php $i = 0; while ($u = mysqli_fetch_assoc($hasil)): $c = $warna[(int)$u['rating']] ?? '#9D87DB'; ?>
    <div class="ul-card ul-pop" style="--c:<?= $c ?>;--i:<?= min($i++, 10) ?>">
      <div class="ul-head">
        <span class="ul-stars"><?= ulBintang($u['rating']) ?></span>
        <span class="ul-date"><?= e(date('d M Y, H:i', strtotime($u['created_at']))) ?></span>
      </div>
      <div class="ul-text"><?= $u['komentar'] !== null && $u['komentar'] !== '' ? '“' . e($u['komentar']) . '”' : '<span class="ul-muted">Tidak ada komentar.</span>' ?></div>
      <div class="ul-meta">
        <b><?= e($u['nama']) ?></b> <span class="ul-muted">@<?= e($u['username']) ?></span><br>
        <span class="ul-muted"><?= e($u['produk']) ?> · Order #<?= (int)$u['oid'] ?></span>
      </div>
      <div class="ul-foot">
        <span></span>
        <form method="post" onsubmit="return confirm('Hapus ulasan ini? Ulasan yang dihapus juga hilang dari beranda.')">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="aksi" value="hapus">
          <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
          <button class="ul-btn red" type="submit">Hapus</button>
        </form>
      </div>
    </div>
  <?php endwhile; ?>
</div>

<!-- ===== HALAMAN ===== -->
<?php if ($pages > 1): ?>
  <div class="ul-pager">
    <?php if ($hal > 1): ?><a href="<?= e(ulUrl(['rating' => $fr, 'cari' => $cari, 'hal' => $hal - 1])) ?>">‹</a><?php else: ?><span class="dis">‹</span><?php endif; ?>
    <?php for ($p = 1; $p <= $pages; $p++): ?>
      <?php if ($p === $hal): ?><span class="on"><?= $p ?></span>
      <?php else: ?><a href="<?= e(ulUrl(['rating' => $fr, 'cari' => $cari, 'hal' => $p])) ?>"><?= $p ?></a><?php endif; ?>
    <?php endfor; ?>
    <?php if ($hal < $pages): ?><a href="<?= e(ulUrl(['rating' => $fr, 'cari' => $cari, 'hal' => $hal + 1])) ?>">›</a><?php else: ?><span class="dis">›</span><?php endif; ?>
  </div>
<?php endif; ?>

<?php include __DIR__ . "/../layouts/admin_footer.php"; ?>