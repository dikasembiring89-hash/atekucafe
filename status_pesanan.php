<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_login();
$uid = (int)current_user()['id_pengguna'];
$id  = (int)($_GET['id'] ?? 0);

$order = null; $items = []; $list = [];
if ($id > 0) {
    $s = $pdo->prepare("SELECT p.*, m.nomor_meja, b.metode_pembayaran, b.status_pembayaran, b.total_bayar
        FROM pesanan p LEFT JOIN meja m ON p.id_meja=m.id_meja LEFT JOIN pembayaran b ON b.id_pesanan=p.id_pesanan
        WHERE p.id_pesanan=? AND p.id_pengguna=?");
    $s->execute([$id, $uid]);
    $order = $s->fetch();
    if ($order) {
        $s = $pdo->prepare("SELECT d.*, mn.nama_menu FROM detail_pesanan d JOIN menu mn ON mn.id_menu=d.id_menu WHERE d.id_pesanan=?");
        $s->execute([$id]);
        $items = $s->fetchAll();
    }
}
if (!$order) {
    $s = $pdo->prepare("SELECT p.id_pesanan, p.tanggal_pesanan, p.status_pesanan, b.total_bayar, b.status_pembayaran
        FROM pesanan p LEFT JOIN pembayaran b ON b.id_pesanan=p.id_pesanan WHERE p.id_pengguna=? ORDER BY p.id_pesanan DESC LIMIT 15");
    $s->execute([$uid]);
    $list = $s->fetchAll();
}
$pageTitle = 'Status Pesanan';
if ($order && $order['status_pesanan'] !== 'Sudah Diantar') $refresh = 20;
require __DIR__ . '/partials/header.php';
?>
<div class="page"><div class="box">
<?php if ($order): $idx = array_search($order['status_pesanan'], STATUS_FLOW, true); ?>
  <h1 class="page-title">Pesanan #<?= (int)$order['id_pesanan'] ?></h1>
  <ol class="steps">
    <?php foreach (STATUS_FLOW as $i => $st): ?><li class="<?= $i <= $idx ? 'done' : '' ?>"><?= e($st) ?></li><?php endforeach; ?>
  </ol>
  <p>Meja: <strong><?= e($order['nomor_meja'] ?? 'Bawa pulang') ?></strong> · Waktu: <?= e($order['tanggal_pesanan']) ?></p>
  <p>Pembayaran: <?= e(METODE_BAYAR[$order['metode_pembayaran']] ?? $order['metode_pembayaran']) ?> —
     <?= status_badge($order['status_pembayaran']) ?></p>
  <div class="table-wrap"><table>
    <tr><th>Menu</th><th>Jumlah</th><th class="r">Subtotal</th></tr>
    <?php foreach ($items as $d): ?><tr><td><?= e($d['nama_menu']) ?></td><td><?= (int)$d['jumlah'] ?></td><td class="r"><?= rupiah($d['jumlah'] * $d['harga_satuan']) ?></td></tr><?php endforeach; ?>
    <tr><th colspan="2">Total</th><th class="r"><?= rupiah($order['total_bayar']) ?></th></tr>
  </table></div>
  <?php if ($refresh): ?><p class="muted">Halaman diperbarui otomatis setiap 20 detik.</p><?php endif; ?>
  <a class="btn btn-outline" href="<?= e(url('status_pesanan.php')) ?>">Semua pesanan</a>
<?php else: ?>
  <h1 class="page-title">Pesanan Saya</h1>
  <?php if (!$list): ?><div class="empty">Belum ada pesanan. <a class="link" href="<?= e(url('menu.php')) ?>">Pesan sekarang</a></div>
  <?php else: ?><div class="table-wrap"><table>
    <tr><th>No</th><th>Waktu</th><th>Total</th><th>Pembayaran</th><th>Status</th></tr>
    <?php foreach ($list as $o): ?><tr>
      <td><a class="link" href="?id=<?= (int)$o['id_pesanan'] ?>">#<?= (int)$o['id_pesanan'] ?></a></td>
      <td><?= e($o['tanggal_pesanan']) ?></td><td><?= rupiah($o['total_bayar']) ?></td>
      <td><?= e($o['status_pembayaran']) ?></td><td><?= status_badge($o['status_pesanan']) ?></td></tr><?php endforeach; ?>
  </table></div><?php endif; ?>
<?php endif; ?>
</div></div>
<?php require __DIR__ . '/partials/footer.php'; ?>
