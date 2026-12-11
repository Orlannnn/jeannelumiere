<?php
ob_start(); // biar redirect setelah simpan tetap jalan
$judul = "Edit Profile";
$aktif = "profile";
include __DIR__ . "/../layouts/admin_header.php"; // sudah memuat koneksi ($conn), e(), dll

$uid = (int)($_SESSION['id'] ?? 0);
if (!$uid) { header('Location: ../login.php'); exit; }

// Foto profil: pakai foto upload kalau ada, kalau tidak pakai gambar default
if (!function_exists('avatar_url')) {
    function avatar_url($id) {
        foreach (['jpg','png','webp'] as $x) {
            $f = __DIR__ . '/../uploads/avatar/' . $id . '.' . $x;
            if (is_file($f)) return '../uploads/avatar/' . $id . '.' . $x . '?v=' . filemtime($f);
        }
        return '../assets/img/profile.png';
    }
}

$avatarDir = __DIR__ . '/../uploads/avatar/';
$exts = ['jpg','png','webp'];

function flash($tipe, $pesan){ $_SESSION['flash'] = [$tipe, $pesan]; header('Location: edit_profile.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    // ===== Ubah data profil =====
    if ($aksi === 'profil') {
        $nama     = trim($_POST['nama'] ?? '');
        $username = strtolower(trim($_POST['username'] ?? ''));
        $no_hp    = preg_replace('/[\s\-]/', '', trim($_POST['no_hp'] ?? ''));

        if ($nama === '' || mb_strlen($nama) > 100) flash('err', 'Nama wajib diisi (maks 100 karakter).');
        if (!preg_match('/^[a-z0-9_.]{3,30}$/', $username)) flash('err', 'Username 3-30 karakter: huruf kecil, angka, titik, atau underscore.');
        if ($no_hp !== '' && !preg_match('/^\+?[0-9]{8,15}$/', $no_hp)) flash('err', 'Nomor WA tidak valid (8-15 angka).');

        $st = mysqli_prepare($conn, "SELECT id FROM users WHERE username=? AND id<>? LIMIT 1");
        mysqli_stmt_bind_param($st, 'si', $username, $uid);
        mysqli_stmt_execute($st);
        $ada = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
        mysqli_stmt_close($st);
        if ($ada) flash('err', 'Username sudah dipakai orang lain.');

        $st = mysqli_prepare($conn, "UPDATE users SET nama=?, username=?, no_hp=? WHERE id=?");
        mysqli_stmt_bind_param($st, 'sssi', $nama, $username, $no_hp, $uid);
        mysqli_stmt_execute($st);
        mysqli_stmt_close($st);

        $_SESSION['nama'] = $nama;
        $_SESSION['username'] = $username;
        flash('ok', 'Profil berhasil diperbarui.');
    }

    // ===== Ganti password =====
    if ($aksi === 'password') {
        $lama = $_POST['lama'] ?? '';
        $baru = $_POST['baru'] ?? '';
        $ulang = $_POST['ulang'] ?? '';

        if ($lama === '' || $baru === '' || $ulang === '') flash('err', 'Semua kolom password wajib diisi.');
        if (strlen($baru) < 6) flash('err', 'Password baru minimal 6 karakter.');
        if ($baru !== $ulang) flash('err', 'Konfirmasi password baru tidak sama.');

        $st = mysqli_prepare($conn, "SELECT password FROM users WHERE id=? LIMIT 1");
        mysqli_stmt_bind_param($st, 'i', $uid);
        mysqli_stmt_execute($st);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
        mysqli_stmt_close($st);

        if (!$row || !password_verify($lama, $row['password'])) flash('err', 'Password lama salah.');

        $hash = password_hash($baru, PASSWORD_DEFAULT);
        $st = mysqli_prepare($conn, "UPDATE users SET password=? WHERE id=?");
        mysqli_stmt_bind_param($st, 'si', $hash, $uid);
        mysqli_stmt_execute($st);
        mysqli_stmt_close($st);
        flash('ok', 'Password berhasil diganti.');
    }

    // ===== Upload foto =====
    if ($aksi === 'foto') {
        $f = $_FILES['foto'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK) flash('err', 'Pilih foto dulu, atau ukurannya terlalu besar.');
        if ($f['size'] > 2 * 1024 * 1024) flash('err', 'Ukuran foto maksimal 2 MB.');

        $info = @getimagesize($f['tmp_name']);
        $map = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        if (!$info || !isset($map[$info[2]])) flash('err', 'Format harus JPG, PNG, atau WEBP.');

        if (!is_dir($avatarDir)) @mkdir($avatarDir, 0755, true);
        foreach ($exts as $x) { @unlink($avatarDir . $uid . '.' . $x); } // hapus foto lama
        if (!move_uploaded_file($f['tmp_name'], $avatarDir . $uid . '.' . $map[$info[2]])) {
            flash('err', 'Gagal menyimpan foto. Cek izin folder uploads/avatar.');
        }
        flash('ok', 'Foto profil berhasil diganti.');
    }
}

// ===== Ambil data user =====
$st = mysqli_prepare($conn, "SELECT nama, username, no_hp FROM users WHERE id=? LIMIT 1");
mysqli_stmt_bind_param($st, 'i', $uid);
mysqli_stmt_execute($st);
$u = mysqli_fetch_assoc(mysqli_stmt_get_result($st)) ?: ['nama'=>'', 'username'=>'', 'no_hp'=>''];
mysqli_stmt_close($st);

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

?>
<style>
  .pf-banner{position:relative;overflow:hidden;display:flex;align-items:center;justify-content:space-between;gap:14px;padding:26px;
             border-radius:28px;color:#2e2150;margin-bottom:16px;box-shadow:0 10px 26px rgba(155,127,214,.2);
             background:linear-gradient(120deg,#fcd5e5 0%,#e4d8fa 38%,#d3e6fb 72%,#d5f0e2 100%)}
  .pf-bub{position:absolute;border-radius:50%;pointer-events:none;animation:pfFloat 7s ease-in-out infinite}
  .pf-bub.b1{width:130px;height:130px;top:-45px;right:110px;background:rgba(245,166,205,.45)}
  .pf-bub.b2{width:64px;height:64px;bottom:-18px;left:42%;background:rgba(255,224,130,.7);animation-delay:-2s}
  .pf-bub.b3{width:90px;height:90px;bottom:-30px;right:20px;background:rgba(150,200,250,.5);animation-delay:-4s}
  .pf-bub.b4{width:46px;height:46px;top:14px;left:46%;background:rgba(150,225,190,.6);animation-delay:-1s}
  .pf-bub.b5{width:70px;height:70px;top:30%;left:-20px;border:5px solid rgba(255,255,255,.7);animation-delay:-3s}
  .pf-bub.b6{width:16px;height:16px;top:22px;left:30%;background:#fff;animation-delay:-5s}
  @keyframes pfFloat{0%,100%{transform:translateY(0) scale(1)}50%{transform:translateY(-14px) scale(1.07)}}
  @keyframes pfSpin{to{transform:rotate(360deg)}}
  .pf-data{position:relative;z-index:1;min-width:0;flex:1}
  .pf-data small{font-size:12px;letter-spacing:1px;font-weight:800;color:#8466c4}
  .pf-chip{display:flex;flex-direction:column;width:100%;max-width:300px;box-sizing:border-box;margin-top:10px;padding:9px 15px;border-radius:16px}
  .pf-chip span{font-size:10px;text-transform:uppercase;letter-spacing:.6px;opacity:.65;font-weight:700}
  .pf-chip b{font-size:clamp(14px,4vw,19px);overflow-wrap:anywhere;line-height:1.25}
  .pf-chip.sky{background:#cfe3fb}
  .pf-chip.pink{background:#fcd0e2}
  .pf-chip.yellow{background:#ffeab8}
  .pf-chip.mint{background:#cdeedd}
  .pf-fotowrap{position:relative;z-index:1;flex:none;width:40%;min-width:130px;max-width:240px;padding:8px;box-sizing:border-box}
  .pf-fotowrap::before{content:"";position:absolute;inset:0;border-radius:50%;border:3px dashed rgba(155,127,214,.55);animation:pfSpin 18s linear infinite}
  .pf-foto{display:block;width:100%;aspect-ratio:1/1;height:auto;border-radius:50%;object-fit:cover;background:#fff;border:5px solid #fff;
           box-shadow:0 8px 22px rgba(155,127,214,.4)}
  .pf-card{background:#fff;border-radius:22px;padding:18px;margin-bottom:14px;box-shadow:0 6px 18px rgba(155,127,214,.12);color:#2e2150}
  .pf-card h3{margin:0 0 12px;font-size:16px}
  .pf-card label{display:block;font-size:12px;color:#7d7399;margin:10px 0 4px;font-weight:700}
  .pf-card input[type=text],.pf-card input[type=password],.pf-card input[type=file]{width:100%;box-sizing:border-box;border:2px solid #ece4fb;
             border-radius:14px;padding:10px 12px;font:inherit;font-size:14px;background:#faf7ff;outline:0}
  .pf-card input:focus{border-color:#9b7fd6}
  .pf-btn{margin-top:14px;border:0;border-radius:14px;padding:11px 20px;font:inherit;font-weight:800;color:#fff;cursor:pointer;
          background:linear-gradient(135deg,#f5c6dd,#9b7fd6)}
  .pf-card.y{background:#fff3cf}
  .pf-card.y label{color:#a07a1a}
  .pf-card.y input{border-color:#f6dd8e;background:#fffaf0}
  .pf-card.y input:focus{border-color:#f5b83d}
  .pf-card.y .pf-btn{background:linear-gradient(135deg,#ffd666,#f5b83d);color:#5c4306}
  .pf-card.g{background:#dff4e8}
  .pf-card.g label{color:#3f8a68}
  .pf-card.g input{border-color:#a9dcc2;background:#f4fcf8}
  .pf-card.g input:focus{border-color:#4fb887}
  .pf-card.g .pf-btn{background:linear-gradient(135deg,#8fdcb2,#4fb887)}
  .pf-card.p{background:#fde1ee}
  .pf-card.p label{color:#b0507f}
  .pf-card.p input{border-color:#f4b4d0;background:#fff6fa}
  .pf-card.p input:focus{border-color:#ee7aae}
  .pf-card.p .pf-btn{background:linear-gradient(135deg,#f7b0cf,#ee7aae)}
  .pf-msg{padding:11px 14px;border-radius:14px;margin-bottom:14px;font-size:13px;font-weight:700}
  .pf-msg.ok{background:#e0f5e9;color:#2b7a4b}
  .pf-msg.err{background:#fde3e3;color:#b23a3a}
  .pf-grid{display:grid;grid-template-columns:1fr;gap:14px}
  @media(min-width:900px){.pf-grid{grid-template-columns:1fr 1fr}}
  @media(max-width:480px){.pf-banner{padding:16px;gap:8px}.pf-fotowrap{padding:4px}.pf-bub.b1{right:60px}}
</style>

<?php if ($flash): ?><div class="pf-msg <?= e($flash[0]) ?>"><?= e($flash[1]) ?></div><?php endif; ?>

<section class="pf-banner">
  <span class="pf-bub b1"></span><span class="pf-bub b2"></span><span class="pf-bub b3"></span>
  <span class="pf-bub b4"></span><span class="pf-bub b5"></span><span class="pf-bub b6"></span>
  <div class="pf-data">
    <small>✦ PROFIL ADMIN</small>
    <div class="pf-chip sky"><span>Nama</span><b><?= e($u['nama']) ?></b></div>
    <div class="pf-chip pink"><span>Username</span><b>@<?= e($u['username']) ?></b></div>
    <div class="pf-chip yellow"><span>Password</span><b>••••••••</b></div>
    <div class="pf-chip mint"><span>Nomor WA</span><b><?= $u['no_hp'] !== '' && $u['no_hp'] !== null ? e($u['no_hp']) : '-' ?></b></div>
  </div>
  <div class="pf-fotowrap"><img class="pf-foto" src="<?= e(avatar_url($uid)) ?>" alt="Foto profil"></div>
</section>

<div class="pf-card y">
  <h3>📷 Foto Profil</h3>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="aksi" value="foto">
    <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" required>
    <button class="pf-btn" type="submit">Upload Foto</button>
  </form>
</div>

<div class="pf-grid">
  <div class="pf-card g">
    <h3>✏️ Data Profil</h3>
    <form method="post">
      <input type="hidden" name="aksi" value="profil">
      <label for="nama">Nama</label>
      <input type="text" id="nama" name="nama" value="<?= e($u['nama']) ?>" maxlength="100" required>
      <label for="username">Username</label>
      <input type="text" id="username" name="username" value="<?= e($u['username']) ?>" maxlength="30" autocapitalize="none" required>
      <label for="no_hp">Nomor WA</label>
      <input type="text" id="no_hp" name="no_hp" value="<?= e($u['no_hp']) ?>" placeholder="08xxxxxxxxxx" inputmode="tel">
      <button class="pf-btn" type="submit">Simpan</button>
    </form>
  </div>

  <div class="pf-card p">
    <h3>🔒 Ganti Password</h3>
    <form method="post" autocomplete="off">
      <input type="hidden" name="aksi" value="password">
      <label for="lama">Password lama</label>
      <input type="password" id="lama" name="lama" required>
      <label for="baru">Password baru</label>
      <input type="password" id="baru" name="baru" minlength="6" required>
      <label for="ulang">Ulangi password baru</label>
      <input type="password" id="ulang" name="ulang" minlength="6" required>
      <button class="pf-btn" type="submit">Ganti Password</button>
    </form>
  </div>
</div>

<?php include __DIR__ . "/../layouts/admin_footer.php"; ?>
