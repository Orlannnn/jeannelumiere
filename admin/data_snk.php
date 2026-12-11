<?php
ob_start(); // biar redirect setelah simpan tetap bisa jalan
date_default_timezone_set('Asia/Jakarta');
$judul = "Data SNK";
$aktif = "snk";
include __DIR__ . "/../layouts/admin_header.php";
require_once __DIR__ . "/../config/snk_helper.php";
pastikanTabelSnk($conn);

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf'];
$pesan = $_SESSION['snk_pesan'] ?? '';
unset($_SESSION['snk_pesan']);

// ===== Proses form =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        $_SESSION['snk_pesan'] = 'Permintaan tidak valid, coba lagi.';
    } else {
        $aksi = $_POST['aksi'] ?? '';
        $id   = (int)($_POST['id'] ?? 0);
        $isi  = mb_substr(trim($_POST['isi'] ?? ''), 0, 1000);

        if ($aksi === 'tambah') {
            if ($isi === '') {
                $_SESSION['snk_pesan'] = 'Isi peraturan tidak boleh kosong.';
            } else {
                $s = mysqli_prepare($conn, "INSERT INTO snk (urutan, isi) VALUES ((SELECT COALESCE(MAX(x.urutan),0)+1 FROM (SELECT urutan FROM snk) x), ?)");
                mysqli_stmt_bind_param($s, 's', $isi);
                mysqli_stmt_execute($s);
                mysqli_stmt_close($s);
                $_SESSION['snk_pesan'] = 'Peraturan ditambahkan.';
            }

        } elseif ($aksi === 'edit') {
            if ($isi === '') {
                $_SESSION['snk_pesan'] = 'Isi peraturan tidak boleh kosong.';
            } else {
                $s = mysqli_prepare($conn, "UPDATE snk SET isi = ? WHERE id = ?");
                mysqli_stmt_bind_param($s, 'si', $isi, $id);
                mysqli_stmt_execute($s);
                mysqli_stmt_close($s);
                $_SESSION['snk_pesan'] = 'Peraturan diperbarui.';
            }

        } elseif ($aksi === 'hapus') {
            $s = mysqli_prepare($conn, "DELETE FROM snk WHERE id = ?");
            mysqli_stmt_bind_param($s, 'i', $id);
            mysqli_stmt_execute($s);
            mysqli_stmt_close($s);
            $_SESSION['snk_pesan'] = 'Peraturan dihapus.';

        } elseif ($aksi === 'naik' || $aksi === 'turun') {
            // Tukar urutan dengan tetangganya
            $cur = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id, urutan FROM snk WHERE id = $id"));
            if ($cur) {
                $u = (int)$cur['urutan'];
                $sql = $aksi === 'naik'
                    ? "SELECT id, urutan FROM snk WHERE urutan < $u OR (urutan = $u AND id < $id) ORDER BY urutan DESC, id DESC LIMIT 1"
                    : "SELECT id, urutan FROM snk WHERE urutan > $u OR (urutan = $u AND id > $id) ORDER BY urutan ASC, id ASC LIMIT 1";
                $tet = mysqli_fetch_assoc(mysqli_query($conn, $sql));
                if ($tet) {
                    $uTet = (int)$tet['urutan'];
                    if ($uTet === $u) { $uTet = $aksi === 'naik' ? $u - 1 : $u + 1; } // urutan kembar
                    mysqli_query($conn, "UPDATE snk SET urutan = $uTet WHERE id = $id");
                    mysqli_query($conn, "UPDATE snk SET urutan = $u WHERE id = " . (int)$tet['id']);
                }
            }
        }
    }
    header('Location: data_snk.php');
    exit;
}

$list = [];
$q = mysqli_query($conn, "SELECT id, isi FROM snk ORDER BY urutan ASC, id ASC");
while ($q && ($r = mysqli_fetch_assoc($q))) $list[] = $r;
?>

<style>
  .sk { --ink:#3d2a66; --muted:#7a6a9c; display:flex; flex-direction:column; gap:14px; color:var(--ink); }
  .sk-msg { background:#cdeadb; color:#2f7a52; font-weight:800; font-size:13px; padding:11px 16px; border-radius:14px; }
  .sk-box { background:#fff; border-radius:22px; padding:16px; box-shadow:0 6px 16px rgba(155,127,214,.12); }
  .sk-box h3 { margin:0 0 6px; font-size:15px; }
  .sk-note { font-size:12px; color:var(--muted); margin:0 0 12px; }
  .sk textarea { width:100%; box-sizing:border-box; border:2px solid #ece4fb; border-radius:14px; padding:11px 12px; font:inherit;
                 font-size:13px; background:#faf7ff; color:var(--ink); outline:0; resize:vertical; }
  .sk textarea:focus { border-color:#9b7fd6; }
  .sk-btn { border:2px solid #c9b8f0; background:#dccff6; color:#6a4fb3; cursor:pointer; font:inherit; font-weight:800; font-size:13px;
            padding:10px 18px; border-radius:14px; margin-top:10px; }
  .sk-btn.kecil { padding:6px 12px; font-size:12px; margin:0; }
  .sk-btn.mint { background:#cdeadb; color:#2f7a52; border-color:#a9dcc2; }
  .sk-btn.del { background:#fcd5e5; color:#b0507f; border-color:#f4b4d0; }
  .sk-item { display:flex; gap:12px; background:#faf7ff; border-radius:18px; padding:12px; margin-bottom:10px; }
  .sk-no { flex:none; width:30px; height:30px; border-radius:50%; background:#9b7fd6; color:#fff; display:grid; place-items:center; font-weight:800; font-size:13px; }
  .sk-isi { flex:1; min-width:0; font-size:13px; line-height:1.6; overflow-wrap:anywhere; white-space:pre-line; }
  .sk-act { display:flex; gap:6px; flex-wrap:wrap; margin-top:10px; }
  .sk-act form { margin:0; }
  .sk details summary { cursor:pointer; list-style:none; display:inline-block; }
  .sk details summary::-webkit-details-marker { display:none; }
  .sk details[open] summary { margin-bottom:8px; }
  .sk-kosong { padding:20px; text-align:center; font-size:13px; color:var(--muted); }
</style>

<div class="sk">
  <?php if ($pesan !== ''): ?><div class="sk-msg"><?= e($pesan) ?></div><?php endif; ?>

  <div class="sk-box">
    <h3>➕ Tambah Peraturan</h3>
    <p class="sk-note">Satu kotak = satu poin. Poin ini tampil ke customer sebagai peraturan order, sesuai urutan nomor di bawah.</p>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="aksi" value="tambah">
      <textarea name="isi" rows="3" maxlength="1000" placeholder="Contoh: Revisi maksimal 2x setelah desain pertama dikirim." required></textarea>
      <button type="submit" class="sk-btn mint">Tambah</button>
    </form>
  </div>

  <div class="sk-box">
    <h3>📜 Daftar Peraturan (<?= count($list) ?>)</h3>
    <?php foreach ($list as $i => $r): ?>
      <div class="sk-item">
        <div class="sk-no"><?= $i + 1 ?></div>
        <div style="flex:1;min-width:0">
          <div class="sk-isi"><?= e($r['isi']) ?></div>
          <div class="sk-act">
            <form method="post">
              <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button type="submit" name="aksi" value="naik" class="sk-btn kecil" <?= $i === 0 ? 'disabled' : '' ?> title="Naikkan">↑</button>
              <button type="submit" name="aksi" value="turun" class="sk-btn kecil" <?= $i === count($list) - 1 ? 'disabled' : '' ?> title="Turunkan">↓</button>
            </form>
            <form method="post" onsubmit="return confirm('Hapus peraturan ini?')">
              <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button type="submit" name="aksi" value="hapus" class="sk-btn kecil del">Hapus</button>
            </form>
          </div>
          <details style="margin-top:8px">
            <summary class="sk-btn kecil">Edit</summary>
            <form method="post">
              <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
              <input type="hidden" name="aksi" value="edit">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <textarea name="isi" rows="3" maxlength="1000" required><?= e($r['isi']) ?></textarea>
              <button type="submit" class="sk-btn kecil mint" style="margin-top:8px">Simpan</button>
            </form>
          </details>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (!$list): ?><div class="sk-kosong">Belum ada peraturan. Tambahkan di atas.</div><?php endif; ?>
  </div>
</div>

<?php include __DIR__ . "/../layouts/admin_footer.php"; ?>