<?php
$judul = "Data Tema";
$aktif = "tema";
include __DIR__ . "/../layouts/admin_header.php";

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf'];
$pesan = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && hash_equals($csrf, $_POST['csrf'] ?? '')) {
    $aksi = $_POST['aksi'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($aksi === 'tambah') {
        $nama = trim($_POST['nama'] ?? '');
        $promo = isset($_POST['promo']) ? 1 : 0;
        if ($nama !== '') {
            $s = mysqli_prepare($conn, "INSERT INTO tema (nama, promo) VALUES (?, ?)");
            mysqli_stmt_bind_param($s, "si", $nama, $promo);
            mysqli_stmt_execute($s);
            mysqli_stmt_close($s);
            $pesan = "Tema \"$nama\" ditambahkan.";
        }
    } elseif ($aksi === 'edit') {
        $nama = trim($_POST['nama'] ?? '');
        if ($nama !== '' && $id) {
            $s = mysqli_prepare($conn, "UPDATE tema SET nama = ? WHERE id = ?");
            mysqli_stmt_bind_param($s, "si", $nama, $id);
            mysqli_stmt_execute($s);
            mysqli_stmt_close($s);
            $pesan = "Tema diubah menjadi \"$nama\".";
        }
    } elseif ($aksi === 'promo') {
        $s = mysqli_prepare($conn, "UPDATE tema SET promo = 1 - promo WHERE id = ?");
        mysqli_stmt_bind_param($s, "i", $id);
        mysqli_stmt_execute($s);
        mysqli_stmt_close($s);
        $pesan = "Status promo tema diubah.";
    } elseif ($aksi === 'hapus') {
        $s = mysqli_prepare($conn, "DELETE FROM tema WHERE id = ?");
        mysqli_stmt_bind_param($s, "i", $id);
        mysqli_stmt_execute($s);
        mysqli_stmt_close($s);
        $pesan = "Tema dihapus.";
    }
}

$hasil = mysqli_query($conn, "SELECT id, nama, promo FROM tema ORDER BY nama");
?>
<style>
  /* ===== ANIMASI POP UP ===== */
  @keyframes tmPop{
    0%  {opacity:0;transform:scale(.7) translateY(30px)}
    60% {opacity:1;transform:scale(1.05) translateY(-3px)}
    100%{opacity:1;transform:none}
  }
  @keyframes tmDrop{from{opacity:0;transform:translateY(-8px) scale(.96)}to{opacity:1;transform:none}}
  @keyframes tmTag{0%,100%{transform:scale(1)}50%{transform:scale(1.12)}}

  .tpanel{animation:tmPop .6s cubic-bezier(.34,1.56,.64,1) backwards}

  .tlist{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:12px;margin-top:12px}
  .tc{border-radius:18px;padding:14px;display:flex;flex-direction:column;gap:10px;
      box-shadow:0 4px 12px rgba(155,127,214,.15);
      transition:transform .25s cubic-bezier(.34,1.56,.64,1),box-shadow .25s;
      animation:tmPop .6s cubic-bezier(.34,1.56,.64,1) backwards;
      animation-delay:calc(.15s + var(--i,0) * .07s)}
  .tc:hover{transform:translateY(-5px) rotate(-1deg);box-shadow:0 12px 24px rgba(155,127,214,.3)}
  .tc.c0{background:#dccff6}
  .tc.c1{background:#fcd5e5}
  .tc.c2{background:#fdebb9}
  .tc.c3{background:#cdeadb}
  .tc.c4{background:#cfe2fa}
  .tc .nm{font-weight:800;font-size:15px;color:#3d2a66;display:flex;justify-content:space-between;align-items:center;gap:6px}
  .tc .tag{background:#fff;color:#8a6100;border-radius:999px;padding:2px 8px;font-size:11px;font-weight:800;animation:tmTag 2.2s ease-in-out infinite}
  .tc .aksi{display:grid;grid-template-columns:1fr 1fr;gap:8px}
  .tc .aksi form{margin:0;display:block}
  .tc .aksi .full{grid-column:1/-1}
  .tc button{
    width:100%;height:36px;padding:0;border:0;border-radius:999px;cursor:pointer;
    font:inherit;font-size:13px;font-weight:800;text-align:center;
    display:flex;align-items:center;justify-content:center;
    transition:transform .2s cubic-bezier(.34,1.56,.64,1);
  }
  .tc button:hover{transform:scale(1.06)}
  .tc button:active{transform:scale(.97)}
  .tc .bp{background:#fff;color:#7a5bc0}
  .tc .bp.on{background:#9b7fd6;color:#fff}
  .tc .be{background:#fff;color:#3d2a66}
  .tc .bh{background:#e5527f;color:#fff}
  .tc .bs{background:#9b7fd6;color:#fff}
  .tc .bb{background:#fff;color:#7a6a9c}
  .tc .edit{display:none;flex-direction:column;gap:8px}
  .tc.editing .edit{display:flex;animation:tmDrop .3s ease}
  .tc.editing .aksi,.tc.editing .nm{display:none}
  .tc .edit input[type=text]{width:100%;padding:8px 12px;border:1px solid #fff;border-radius:999px;font:inherit;font-size:14px;box-sizing:border-box}
  .tc .edit .dua{display:grid;grid-template-columns:1fr 1fr;gap:8px}
  .tf{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
  .tf input[type=text]{flex:1;min-width:180px;padding:9px 14px;border:1px solid var(--line);border-radius:999px;font:inherit}

  @media (prefers-reduced-motion:reduce){
    .tpanel,.tc,.tc .tag,.tc.editing .edit{animation:none}
  }
</style>

<?php if ($pesan): ?><div class="info"><?= e($pesan) ?></div><?php endif; ?>

<div class="panel tpanel">
  <h3 style="margin:0 0 10px">Tambah tema</h3>
  <form method="post" class="tf">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="aksi" value="tambah">
    <input type="text" name="nama" placeholder="Contoh: Christmas" required>
    <label><input type="checkbox" name="promo"> Ikut promo</label>
    <button class="btn" type="submit">Tambah</button>
  </form>
</div>

<div class="tlist">
  <?php if (mysqli_num_rows($hasil) === 0): ?>
    <div class="panel muted tpanel" style="grid-column:1/-1">Belum ada tema.</div>
  <?php endif; ?>
  <?php $i = 0; while ($t = mysqli_fetch_assoc($hasil)): ?>
    <div class="tc c<?= $i % 5 ?>" style="--i:<?= min($i, 12) ?>">
      <?php $i++; ?>
      <div class="nm"><?= e($t['nama']) ?><?php if ($t['promo']): ?><span class="tag">PROMO</span><?php endif; ?></div>

      <form method="post" class="edit">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="aksi" value="edit">
        <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
        <input type="text" name="nama" value="<?= e($t['nama']) ?>" required>
        <div class="dua">
          <button class="bs" type="submit">Simpan</button>
          <button class="bb" type="button" onclick="this.closest('.tc').classList.remove('editing')">Batal</button>
        </div>
      </form>

      <div class="aksi">
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="aksi" value="promo">
          <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
          <button class="bp <?= $t['promo'] ? 'on' : '' ?>" type="submit"><?= $t['promo'] ? '✓ Promo' : 'Promo' ?></button>
        </form>
        <button class="be" type="button" onclick="this.closest('.tc').classList.add('editing')">Edit</button>
        <form method="post" class="full" onsubmit="return confirm('Hapus tema ini?')">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="aksi" value="hapus">
          <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
          <button class="bh" type="submit">Hapus</button>
        </form>
      </div>
    </div>
  <?php endwhile; ?>
</div>

<?php include __DIR__ . "/../layouts/admin_footer.php"; ?>