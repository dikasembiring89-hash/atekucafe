<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_login();
$u = current_user();
$uid = (int)$u['id_pengguna'];
$tab = $_GET['tab'] ?? 'dashboard';
if (!in_array($tab, ['dashboard', 'reservasi', 'akun'], true)) $tab = 'dashboard';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $lama = (string)($_POST['lama'] ?? ''); $baru = (string)($_POST['baru'] ?? '');
    $r = $pdo->prepare("SELECT password FROM pengguna WHERE id_pengguna=?"); $r->execute([$uid]);
    if (!password_verify($lama, (string)$r->fetchColumn())) flash('err', 'Password lama salah.');
    elseif (strlen($baru) < 10) flash('err', 'Password baru minimal 10 karakter.');
    else {
        $pdo->prepare("UPDATE pengguna SET password=? WHERE id_pengguna=?")->execute([password_hash($baru, PASSWORD_DEFAULT), $uid]);
        flash('ok', 'Password berhasil diganti.');
    }
    redirect('profil.php?tab=akun');
}

$s = $pdo->prepare("SELECT COUNT(*) c, COALESCE(SUM(CASE WHEN b.status_pembayaran='Lunas' THEN b.total_bayar END),0) t
    FROM pesanan p LEFT JOIN pembayaran b ON b.id_pesanan=p.id_pesanan WHERE p.id_pengguna=?");
$s->execute([$uid]);
$st = $s->fetch();

// Reservasi milik pengguna (pakai id_pengguna bila kolomnya ada, jika tidak dicocokkan lewat nama)
$rsvWhere = rsv_has_user($pdo) ? 'r.id_pengguna=?' : 'r.nama_pelanggan=?';
$rsvArg   = rsv_has_user($pdo) ? $uid : $u['nama_pengguna'];
$c = $pdo->prepare("SELECT COUNT(*) FROM reservasi r WHERE $rsvWhere"); $c->execute([$rsvArg]);
$rsvCount = (int)$c->fetchColumn();

$recent = []; $rsvList = [];
if ($tab === 'dashboard') {
    $q = $pdo->prepare("SELECT p.id_pesanan, p.tanggal_pesanan, p.status_pesanan,
        (SELECT mn.nama_menu FROM detail_pesanan d JOIN menu mn ON mn.id_menu=d.id_menu WHERE d.id_pesanan=p.id_pesanan ORDER BY d.id_menu LIMIT 1) AS nama,
        (SELECT mn.foto FROM detail_pesanan d JOIN menu mn ON mn.id_menu=d.id_menu WHERE d.id_pesanan=p.id_pesanan ORDER BY d.id_menu LIMIT 1) AS foto,
        (SELECT COUNT(*) FROM detail_pesanan d WHERE d.id_pesanan=p.id_pesanan) AS n
        FROM pesanan p WHERE p.id_pengguna=? ORDER BY p.id_pesanan DESC LIMIT 5");
    $q->execute([$uid]); $recent = $q->fetchAll();
} elseif ($tab === 'reservasi') {
    $q = $pdo->prepare("SELECT r.*, m.nomor_meja FROM reservasi r LEFT JOIN meja m ON m.id_meja=r.id_meja WHERE $rsvWhere ORDER BY r.tanggal_reservasi DESC, r.jam_reservasi DESC LIMIT 50");
    $q->execute([$rsvArg]); $rsvList = $q->fetchAll();
}
$pageTitle = 'Profil';
require __DIR__ . '/partials/header.php';
?>
<div class="acct">
  <aside class="acct-side">
    <div class="acct-who"><span class="avatar avatar-lg"><?= initial($u['nama_pengguna']) ?></span><div><b><?= e($u['nama_pengguna']) ?></b><small><?= e($u['username']) ?> · <?= e($u['peran']) ?></small></div></div>
    <nav class="acct-nav" aria-label="Menu akun">
      <a class="side-link <?= $tab === 'dashboard' ? 'on' : '' ?>" href="<?= e(url('profil.php')) ?>"><?= icon('home', 20) ?>Dashboard</a>
      <a class="side-link" href="<?= e(url('status_pesanan.php')) ?>"><?= icon('doc', 20) ?>Pesanan Saya</a>
      <a class="side-link <?= $tab === 'reservasi' ? 'on' : '' ?>" href="<?= e(url('profil.php?tab=reservasi')) ?>"><?= icon('calendar', 20) ?>Reservasi Saya</a>
      <a class="side-link <?= $tab === 'akun' ? 'on' : '' ?>" href="<?= e(url('profil.php?tab=akun')) ?>"><?= icon('settings', 20) ?>Pengaturan Akun</a>
      <?php if ($u['peran'] !== 'Pelanggan'): ?><a class="side-link" href="<?= e(url('staff/index.php')) ?>"><?= icon('table', 20) ?>Panel Staf</a><?php endif; ?>
      <form method="post" action="<?= e(url('auth/logout.php')) ?>"><?= csrf_field() ?><button class="side-link" type="submit"><?= icon('logout', 20) ?>Logout</button></form>
    </nav>
  </aside>
  <section class="acct-main">
  <?php if ($tab === 'dashboard'): ?>
    <h1 class="page-title">Dashboard</h1>
    <div class="stat3">
      <div class="stat-card"><span class="si si-blue"><?= icon('doc', 24) ?></span><div><small>Pesanan Saya</small><b><?= (int)$st['c'] ?></b></div></div>
      <div class="stat-card"><span class="si si-violet"><?= icon('users', 24) ?></span><div><small>Reservasi Meja</small><b><?= $rsvCount ?></b></div></div>
      <div class="stat-card"><span class="si si-orange"><?= icon('wallet', 24) ?></span><div><small>Total Pengeluaran</small><b><?= rupiah($st['t']) ?></b></div></div>
    </div>
    <div class="sec-head"><h2>Pesanan Terbaru</h2><a class="back-link" href="<?= e(url('status_pesanan.php')) ?>">Lihat Semua <?= icon('next', 15) ?></a></div>
    <?php if (!$recent): ?><div class="empty">Belum ada pesanan. <a class="link" href="<?= e(url('menu.php')) ?>">Pesan sekarang</a></div>
    <?php else: ?>
    <div class="table-wrap"><table class="tbl">
      <tr><th>Menu</th><th>Tanggal</th><th>Status</th></tr>
      <?php foreach ($recent as $o): ?><tr>
        <td><a class="thumb-row" href="<?= e(url('status_pesanan.php?id=' . (int)$o['id_pesanan'])) ?>"><img class="thumb" src="<?= e(menu_img(['foto' => $o['foto']])) ?>" alt="" width="44" height="44" onerror="this.onerror=null;this.src='<?= e(url('assets/images/menu-placeholder.svg')) ?>'"><span><?= e($o['nama'] ?? ('Pesanan #' . (int)$o['id_pesanan'])) ?><?php if ((int)$o['n'] > 1): ?> <small class="muted">+<?= (int)$o['n'] - 1 ?> lainnya</small><?php endif; ?></span></a></td>
        <td class="nowrap"><?= e(tgl_id($o['tanggal_pesanan'])) ?></td><td><?= status_badge($o['status_pesanan']) ?></td></tr><?php endforeach; ?>
    </table></div>
    <?php endif; ?>
  <?php elseif ($tab === 'reservasi'): ?>
    <h1 class="page-title">Reservasi Saya</h1>
    <?php if (!$rsvList): ?><div class="empty">Belum ada reservasi. <a class="link" href="<?= e(url('reservasi.php')) ?>">Reservasi meja</a></div>
    <?php else: ?><div class="table-wrap"><table class="tbl">
      <tr><th>Tanggal</th><th>Jam</th><th>Orang</th><th>Meja</th><th>Status</th></tr>
      <?php foreach ($rsvList as $r): ?><tr><td class="nowrap"><?= e(tgl_id($r['tanggal_reservasi'])) ?></td><td><?= e(substr($r['jam_reservasi'], 0, 5)) ?></td><td><?= (int)$r['jumlah_orang'] ?></td><td><?= e($r['nomor_meja'] ?? '-') ?></td><td><?= status_badge($r['status_reservasi']) ?></td></tr><?php endforeach; ?>
    </table></div><?php endif; ?>
  <?php else: ?>
    <h1 class="page-title">Pengaturan Akun</h1>
    <p>Nama: <strong><?= e($u['nama_pengguna']) ?></strong> · Username: <?= e($u['username']) ?> · Peran: <span class="badge"><?= e($u['peran']) ?></span></p>
    <h2 class="box-title" style="margin-top:24px">Ganti Password</h2>
    <form method="post" style="max-width:380px"><?= csrf_field() ?>
      <div class="field"><label for="lama">Password lama</label><input id="lama" type="password" name="lama" autocomplete="current-password" required></div>
      <div class="field"><label for="baru">Password baru (min. 10 karakter)</label><input id="baru" type="password" name="baru" minlength="10" autocomplete="new-password" required></div>
      <button class="btn" type="submit">Simpan Password</button>
    </form>
  <?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
