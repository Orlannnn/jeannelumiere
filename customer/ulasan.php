<?php
ob_start(); // biar redirect setelah simpan tetap bisa jalan
$judul = 'Rating & Ulasan';
require __DIR__ . '/partials/header.php';
require_once __DIR__ . '/../config/customer_helper.php';
pastikanTabelCustomer($conn);
$cid = (int)($_SESSION['id'] ?? 0);

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf'];
$pesan = $_SESSION['ulasan_pesan'] ?? '';
unset($_SESSION['ulasan_pesan']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oid    = (int)($_POST['order_id'] ?? 0);
    $rating = min(5, max(1, (int)($_POST['rating'] ?? 0)));
    $kom    = mb_substr(trim($_POST['komentar'] ?? ''), 0, 500);

    // Hanya orderan milik sendiri, sudah selesai, dan belum pernah dinilai
    $cek = mysqli_query($conn, "SELECT o.id FROM orders o WHERE o.id=$oid AND o.customer_id=$cid AND o.status='selesai'
        AND NOT EXISTS (SELECT 1 FROM ulasan u WHERE u.order_id = o.id)");
    if (!hash_equals($csrf, $_POST['csrf'] ?? '') || !$cek || mysqli_num_rows($cek) === 0) {
        $_SESSION['ulasan_pesan'] = 'Orderan ini tidak bisa dinilai.';
    } else {
        try {
            $s = mysqli_prepare($conn, "INSERT INTO ulasan (customer_id, order_id, rating, komentar) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($s, 'iiis', $cid, $oid, $rating, $kom);
            mysqli_stmt_execute($s);
            mysqli_stmt_close($s);
            $_SESSION['ulasan_pesan'] = 'Terima kasih, ulasanmu sudah tersimpan 💜';
        } catch (Throwable $e) {
            $_SESSION['ulasan_pesan'] = 'Gagal menyimpan ulasan. Coba lagi nanti.';
        }
    }
    header('Location: ulasan.php');
    exit;
}

$list = [];
$q = mysqli_query($conn, "SELECT o.id, o.created_at, p.nama AS produk, u.rating, u.komentar
    FROM orders o
    JOIN produk p ON p.id = o.produk_id
    LEFT JOIN ulasan u ON u.order_id = o.id
    WHERE o.customer_id=$cid AND o.status='selesai'
    ORDER BY o.id DESC");
while ($q && ($r = mysqli_fetch_assoc($q))) $list[] = $r;
?>
<style>
  .ul{color:#3b2a66;display:flex;flex-direction:column;gap:12px}
  .ul-msg{background:#cdeadb;color:#2f7a52;font-weight:800;font-size:13px;padding:11px 16px;border-radius:14px}
  .ul-box{background:#fff;border-radius:22px;padding:16px;box-shadow:0 6px 16px rgba(155,127,214,.12)}
  .ul-head{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:10px}
  .ul-head b{font-size:15px}
  .ul-head small{color:#7a6a9c}
  .ul-bintang{color:#f0b429;font-size:22px;letter-spacing:2px}
  .ul-kom{background:#faf7ff;border-radius:14px;padding:10px 12px;font-size:13px;margin-top:8px;overflow-wrap:anywhere}
  .st{display:inline-flex;flex-direction:row-reverse;gap:2px}
  .st input{position:absolute;opacity:0;width:1px;height:1px}
  .st label{font-size:30px;line-height:1;color:#e2d8f5;cursor:pointer;transition:transform .15s}
  .st label:hover{transform:scale(1.15)}
  .st input:checked ~ label,.st label:hover,.st label:hover ~ label{color:#f0b429}
  .ul textarea{width:100%;box-sizing:border-box;border:2px solid #ece4fb;border-radius:14px;padding:10px 12px;font:inherit;font-size:13px;background:#faf7ff;color:#3b2a66;margin:10px 0;resize:vertical;outline:0}
  .ul textarea:focus{border-color:#9b7fd6}
  .ul-btn{border:2px solid #c9b8f0;background:#dccff6;color:#6a4fb3;font:inherit;font-weight:800;font-size:13px;padding:10px 20px;border-radius:14px;cursor:pointer}
  .ul-kosong{padding:24px;text-align:center;font-size:13px;color:#7a6a9c}
</style>

<div class="ul">
  <?php if ($pesan !== ''): ?><div class="ul-msg"><?= e($pesan) ?></div><?php endif; ?>

  <?php foreach ($list as $o): ?>
    <div class="ul-box">
      <div class="ul-head">
        <b><?= e($o['produk']) ?> <small>· #<?= (int)$o['id'] ?></small></b>
        <small><?= e(tglId($o['created_at'])) ?></small>
      </div>

      <?php if ($o['rating'] !== null): ?>
        <div class="ul-bintang"><?= str_repeat('★', (int)$o['rating']) . str_repeat('☆', 5 - (int)$o['rating']) ?></div>
        <?php if (!empty($o['komentar'])): ?><div class="ul-kom"><?= e($o['komentar']) ?></div><?php endif; ?>
      <?php else: ?>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
          <div class="st">
            <?php for ($i = 5; $i >= 1; $i--): ?>
              <input type="radio" name="rating" id="r<?= (int)$o['id'] ?>_<?= $i ?>" value="<?= $i ?>" required>
              <label for="r<?= (int)$o['id'] ?>_<?= $i ?>" title="<?= $i ?> bintang">★</label>
            <?php endfor; ?>
          </div>
          <textarea name="komentar" rows="2" maxlength="500" placeholder="Ceritakan pengalamanmu (opsional)"></textarea>
          <button type="submit" class="ul-btn">Kirim Ulasan</button>
        </form>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>

  <?php if (!$list): ?><div class="ul-box ul-kosong">Belum ada orderan selesai yang bisa dinilai.</div><?php endif; ?>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>