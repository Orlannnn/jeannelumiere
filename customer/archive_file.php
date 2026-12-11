<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/archive_helper.php';

$cid = 0;
foreach (['customer_id','user_id','id','users_id','id_user','uid'] as $k) {
    if (!empty($_SESSION[$k])) { $cid = (int)$_SESSION[$k]; break; }
}
if (!$cid) { http_response_code(403); exit; }

$id = (int)($_GET['id'] ?? 0);
$s = mysqli_prepare($conn, "SELECT file, judul FROM archive_design WHERE id = ? AND customer_id = ?");
mysqli_stmt_bind_param($s, 'ii', $id, $cid);
mysqli_stmt_execute($s);
$r = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
mysqli_stmt_close($s);

if (!$r) { http_response_code(404); exit; }
$path = ARCHIVE_DIR . basename($r['file']);
if (!is_file($path)) { http_response_code(404); exit; }

$ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$mime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][$ext] ?? 'application/octet-stream';
$nama = trim(preg_replace('/[^A-Za-z0-9_-]+/', '_', $r['judul'] ?: ''), '_');
if ($nama === '') $nama = 'design-' . $id;
$nama .= '.' . $ext;

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: ' . (isset($_GET['dl']) ? 'attachment' : 'inline') . '; filename="' . $nama . '"');
readfile($path);
exit;