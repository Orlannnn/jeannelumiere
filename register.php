<?php
include "config/koneksi.php";

// Kalau sudah login, tidak perlu daftar lagi
if (isset($_SESSION['role'])) {
    header("Location: index.php");
    exit;
}

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$error = "";
$nama = $hp = $username = "";
$pilih = "customer";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = trim($_POST['nama'] ?? '');
    $hp       = preg_replace('/[\s\-\+]/', '', $_POST['no_hp'] ?? '');
    $username = strtolower(trim($_POST['username'] ?? ''));
    $password = $_POST['password'] ?? '';
    $pilih    = (($_POST['role'] ?? '') === 'owner') ? 'owner' : 'customer';
    $kode     = trim($_POST['kode'] ?? '');

    if ($nama === '' || $hp === '' || $username === '' || $password === '') {
        $error = "Semua kolom wajib diisi.";
    } elseif (mb_strlen($nama) > 100) {
        $error = "Nama terlalu panjang.";
    } elseif (!preg_match('/^[0-9]{9,15}$/', $hp)) {
        $error = "Nomor telepon tidak valid (9-15 angka).";
    } elseif (!preg_match('/^[a-z0-9_]{4,20}$/', $username)) {
        $error = "Username 4-20 karakter: huruf kecil, angka, atau underscore.";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } elseif ($pilih === 'owner' && (!defined('KODE_OWNER') || !hash_equals(KODE_OWNER, $kode))) {
        $error = "Kode owner salah.";
    } else {
        // Owner disimpan sebagai role 'admin' di database
        $role_db = ($pilih === 'owner') ? 'admin' : 'customer';

        $cek = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ?");
        mysqli_stmt_bind_param($cek, "s", $username);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);
        $dipakai = mysqli_stmt_num_rows($cek) > 0;
        mysqli_stmt_close($cek);

        if ($dipakai) {
            $error = "Username sudah dipakai, coba yang lain.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            try {
                $stmt = mysqli_prepare($conn,
                    "INSERT INTO users (nama, username, password, no_hp, role) VALUES (?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "sssss", $nama, $username, $hash, $hp, $role_db);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                header("Location: login.php?daftar=1");
                exit;
            } catch (mysqli_sql_exception $ex) {
                $error = ($ex->getCode() == 1062)
                    ? "Username sudah dipakai, coba yang lain."
                    : "Pendaftaran gagal, coba lagi.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign in - Jeanne Lumière</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@600;700&family=Nunito:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/landing.css">
<link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>

<header>
  <a href="index.php" class="brand"><span class="mark">✦</span> Jeanne Lumière</a>
  <nav>
    <a href="index.php">Home</a>
    <a href="index.php#layanan">Layanan</a>
    <a href="index.php#ulasan">Ulasan</a>
    <a href="index.php#kontak">Kontak</a>
  </nav>
  <div class="acts">
    <a href="login.php" class="pill line">Login</a>
    <a href="register.php" class="pill fill">Sign in</a>
  </div>
</header>

<div class="wrap">

  <!-- ===== BANNER ===== -->
  <section class="hero mini pop" style="--d:.1">
    <div class="bg"></div>
    <div class="slides">
      <div class="slide on">
        <small>Welcome dear</small>
        <h1>Buat Akun</h1>
        <p>Daftar dulu untuk mulai order desain. Gratis dan cuma butuh semenit.</p>
      </div>
    </div>
    <div class="char">
      <img src="assets/img/jeanne.png" alt="Karakter Jeanne Lumière" onerror="this.style.display='none'">
    </div>
  </section>

  <!-- ===== FORM ===== -->
  <div class="box formbox pop" style="--d:.3">
    <h2>Sign in</h2>
    <p class="sub">Isi data di bawah untuk membuat akunmu</p>
    <div class="perks">
      <span class="perk">✦ Gratis</span>
      <span class="perk">⚡ Cepat</span>
      <span class="perk">🔒 Aman</span>
      <span class="perk">🎨 Banyak desain</span>
    </div>

    <?php if ($error): ?><div class="err"><?= e($error) ?></div><?php endif; ?>

    <form method="post" autocomplete="off">
      <div class="field full">
        <label class="lb">Daftar sebagai</label>
        <div class="roles">
          <label>
            <input type="radio" name="role" value="customer" <?= $pilih === 'customer' ? 'checked' : '' ?>>
            <span>🛍️ Customer</span>
          </label>
          <label>
            <input type="radio" name="role" value="owner" <?= $pilih === 'owner' ? 'checked' : '' ?>>
            <span>👑 Owner</span>
          </label>
        </div>
      </div>

      <div class="field full c-yel" id="kodeBox">
        <label class="lb" for="kode">Kode Owner</label>
        <input type="password" id="kode" name="kode" placeholder="kode rahasia owner">
        <div class="hint">Hanya untuk pemilik. Minta kodenya ke admin sistem.</div>
      </div>

      <div class="field c-pink">
        <label class="lb" for="nama">Nama</label>
        <input type="text" id="nama" name="nama" maxlength="100" value="<?= e($nama) ?>" placeholder="Nama lengkap" required>
      </div>
      <div class="field c-sky">
        <label class="lb" for="no_hp">Nomor Telepon</label>
        <input type="tel" id="no_hp" name="no_hp" inputmode="numeric" value="<?= e($hp) ?>" placeholder="08123456789" required>
      </div>
      <div class="field c-mint">
        <label class="lb" for="username">Username</label>
        <input type="text" id="username" name="username" maxlength="20" value="<?= e($username) ?>" placeholder="contoh: jeanne_01" autocapitalize="none" required>
        <div class="hint">4-20 karakter: huruf kecil, angka, underscore</div>
      </div>
      <div class="field c-yel">
        <label class="lb" for="password">Password</label>
        <div class="pw">
          <input type="password" id="password" name="password" minlength="6" placeholder="Minimal 6 karakter" required>
          <button type="button" class="eye" onclick="lihat()">Lihat</button>
        </div>
      </div>

      <button class="submit full" type="submit">Daftar</button>
    </form>

    <p class="alt">Sudah punya akun? <a href="login.php">Login</a></p>
  </div>

</div>

<footer>✦ <b>trusted since @2025</b> ✦</footer>

<script>
function lihat(){
  var p = document.getElementById('password');
  var b = document.querySelector('.eye');
  var show = p.type === 'password';
  p.type = show ? 'text' : 'password';
  b.textContent = show ? 'Sembunyi' : 'Lihat';
}

// Tampilkan kolom kode hanya saat pilih Owner
var box = document.getElementById('kodeBox');
var kode = document.getElementById('kode');
function cekRole(){
  var owner = document.querySelector('input[name=role]:checked').value === 'owner';
  box.classList.toggle('show', owner);
  kode.required = owner;
}
document.querySelectorAll('input[name=role]').forEach(function(r){ r.addEventListener('change', cekRole); });
cekRole();
</script>
</body>
</html>