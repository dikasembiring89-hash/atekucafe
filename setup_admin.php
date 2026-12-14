<?php
/* Halaman satu kali pakai untuk membuat admin pertama. File ini mencoba menghapus dirinya sendiri setelah berhasil. */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';

$message = ''; $done = false;
$exists = (int)$pdo->query("SELECT COUNT(*) FROM pengguna WHERE peran='Admin'")->fetchColumn() > 0;

if (!$exists && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $nama = trim((string)($_POST['nama'] ?? '')); $username = trim((string)($_POST['username'] ?? '')); $pw = (string)($_POST['password'] ?? '');
    if ($nama === '' || !preg_match('/^[A-Za-z0-9_.]{4,30}$/', $username)) $message = 'Nama wajib diisi dan username 4-30 karakter (huruf, angka, titik, garis bawah).';
    elseif (strlen($pw) < 10) $message = 'Password admin minimal 10 karakter.';
    else {
        try {
            $pdo->prepare("INSERT INTO pengguna(nama_pengguna,username,password,peran) VALUES(?,?,?,'Admin')")->execute([$nama, $username, password_hash($pw, PASSWORD_DEFAULT)]);
            $done = true; $exists = true;
        } catch (PDOException $e) { error_log($e->getMessage()); $message = 'Gagal membuat admin (username mungkin sudah dipakai).'; }
    }
}
$removed = false;
if ($exists) $removed = @unlink(__FILE__);
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="robots" content="noindex"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Setup Admin Cafe Ateku</title></head>
<body style="font-family:Arial,sans-serif;max-width:480px;margin:50px auto;padding:0 16px">
<h2>Buat Admin Pertama</h2>
<?php if ($message): ?><p style="color:#a00"><?= e($message) ?></p><?php endif; ?>
<?php if ($exists): ?>
  <p><?= $done ? 'Admin berhasil dibuat. ' : 'Admin sudah ada. ' ?>
  <?= $removed ? 'File setup_admin.php sudah dihapus otomatis.' : '<strong>Hapus file setup_admin.php secara manual sekarang.</strong>' ?></p>
  <p><a href="<?= e(url('auth/login.php')) ?>">Ke halaman login</a></p>
<?php else: ?>
  <form method="post"><?= csrf_field() ?>
    <p><label>Nama<br><input name="nama" required style="width:100%;padding:8px"></label></p>
    <p><label>Username<br><input name="username" required style="width:100%;padding:8px"></label></p>
    <p><label>Password (min. 10 karakter)<br><input type="password" name="password" minlength="10" required style="width:100%;padding:8px"></label></p>
    <button style="padding:10px 18px">Buat Admin</button>
  </form>
<?php endif; ?>
</body></html>
