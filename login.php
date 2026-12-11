<?php
include "config/koneksi.php";

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Kalau sudah login, langsung arahkan sesuai role
if (isset($_SESSION['role'])) {
    header("Location: " . ($_SESSION['role'] === 'admin' ? 'admin/home.php' : 'customer/home.php'));
    exit;
}

$error = "";
$username = "";
$info = isset($_GET['daftar']) ? "Pendaftaran berhasil! Silakan login." : "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = strtolower(trim($_POST['username'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = "Username dan password wajib diisi.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id, nama, username, password, role FROM users WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['id']       = (int)$user['id'];
            $_SESSION['nama']     = $user['nama'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];

            header("Location: " . ($user['role'] === 'admin' ? 'admin/home.php' : 'customer/home.php'));
            exit;
        }
        // Pesan sengaja disamakan, supaya orang tidak bisa menebak username mana yang ada
        $error = "Username atau password salah.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login - Jeanne Lumière</title>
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
        <small>Welcome back</small>
        <h1>Selamat Datang</h1>
        <p>Login untuk lanjut order desain dan pantau antrian ordermu.</p>
      </div>
    </div>
    <div class="char">
      <img src="assets/img/jeanne.png" alt="Karakter Jeanne Lumière" onerror="this.style.display='none'">
    </div>
  </section>

  <!-- ===== FORM ===== -->
  <div class="box formbox pop" style="--d:.3">
    <h2>Login</h2>
    <p class="sub">Masuk ke akunmu dengan username dan password</p>
    <div class="perks">
      <span class="perk">🎨 Order desain</span>
      <span class="perk">📋 Pantau antrian</span>
      <span class="perk">⭐ Beri ulasan</span>
    </div>

    <?php if ($info): ?><div class="okmsg"><?= e($info) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="err"><?= e($error) ?></div><?php endif; ?>

    <form method="post">
      <div class="field c-sky">
        <label class="lb" for="username">Username</label>
        <input type="text" id="username" name="username" value="<?= e($username) ?>" placeholder="username kamu" autocapitalize="none" required>
      </div>
      <div class="field c-pink">
        <label class="lb" for="password">Password</label>
        <div class="pw">
          <input type="password" id="password" name="password" placeholder="password kamu" required>
          <button type="button" class="eye" onclick="lihat()">Lihat</button>
        </div>
      </div>

      <button class="submit full" type="submit">Login</button>
    </form>

    <p class="alt">Belum punya akun? <a href="register.php">Sign in</a></p>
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
</script>
</body>
</html>