<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_login();
if (empty($_SESSION['cart'])) redirect('menu.php');

$ids = array_keys($_SESSION['cart']);
$s = $pdo->prepare("SELECT * FROM menu WHERE id_menu IN (" . implode(',', array_fill(0, count($ids), '?')) . ") AND status_stok='Tersedia'");
$s->execute($ids);
$items = $s->fetchAll();
if (!$items) { flash('err', 'Menu di keranjang sudah tidak tersedia.'); redirect('keranjang.php'); }
$total = 0;
foreach ($items as $m) $total += $m['harga'] * $_SESSION['cart'][$m['id_menu']];

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $metode = $_POST['metode'] ?? '';
    $meja   = ($_POST['id_meja'] ?? '') !== '' ? (int)$_POST['id_meja'] : null;
    if (!isset(METODE_BAYAR[$metode])) {
        $error = 'Pilih metode pembayaran yang valid.';
    } else {
        try {
            $pdo->beginTransaction();
            if ($meja !== null) {
                $u = $pdo->prepare("UPDATE meja SET status_meja='Terisi' WHERE id_meja=? AND status_meja='Kosong'");
                $u->execute([$meja]);
                if ($u->rowCount() === 0) throw new RuntimeException('MEJA');
            }
            $pdo->prepare("INSERT INTO pesanan(tipe_pemesanan,tanggal_pesanan,status_pesanan,id_pengguna,id_meja) VALUES('QR Code',NOW(),'Pesanan Baru',?,?)")
                ->execute([current_user()['id_pengguna'], $meja]);
            $order = (int)$pdo->lastInsertId();
            $d = $pdo->prepare("INSERT INTO detail_pesanan(id_pesanan,id_menu,jumlah,harga_satuan) VALUES(?,?,?,?)");
            foreach ($items as $m) $d->execute([$order, $m['id_menu'], $_SESSION['cart'][$m['id_menu']], $m['harga']]);
            $pdo->prepare("INSERT INTO pembayaran(tanggal_bayar,total_bayar,metode_pembayaran,id_pesanan,status_pembayaran) VALUES(NULL,?,?,?,'Menunggu')")
                ->execute([$total, $metode, $order]);
            $pdo->commit();
            unset($_SESSION['cart']);
            flash('ok', 'Pesanan #' . $order . ' berhasil dibuat. Selesaikan pembayaran di kasir.');
            redirect('status_pesanan.php?id=' . $order);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($e->getMessage() === 'MEJA') {
                $error = 'Meja yang dipilih baru saja terisi. Silakan pilih meja lain.';
            } else {
                error_log('[Cafe Ateku] Checkout gagal: ' . $e->getMessage());
                $error = 'Pesanan gagal disimpan. Silakan coba lagi.';
            }
        }
    }
}
$tables = $pdo->query("SELECT * FROM meja WHERE status_meja='Kosong' ORDER BY kapasitas, LENGTH(nomor_meja), nomor_meja")->fetchAll();
$pageTitle = 'Checkout';
require __DIR__ . '/partials/header.php';
?>
<div class="page narrow"><h1 class="page-title">Checkout Pesanan</h1><div class="box">
<?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
<div class="table-wrap"><table>
  <?php foreach ($items as $m): ?><tr><td><?= e($m['nama_menu']) ?> × <?= (int)$_SESSION['cart'][$m['id_menu']] ?></td><td class="r"><?= rupiah($m['harga'] * $_SESSION['cart'][$m['id_menu']]) ?></td></tr><?php endforeach; ?>
  <tr><th>Total</th><th class="r"><?= rupiah($total) ?></th></tr>
</table></div>
<form method="post"><?= csrf_field() ?>
  <div class="field"><label for="id_meja">Nomor meja (kosongkan untuk bawa pulang)</label>
    <select id="id_meja" name="id_meja"><option value="">Tanpa meja / Takeaway</option><?php foreach ($tables as $t): ?><option value="<?= (int)$t['id_meja'] ?>"><?= e($t['nomor_meja']) ?> (<?= (int)$t['kapasitas'] ?> orang)</option><?php endforeach; ?></select></div>
  <div class="field"><label for="metode">Metode pembayaran</label>
    <select id="metode" name="metode" required><?php foreach (METODE_BAYAR as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
  <button class="btn btn-block" type="submit">Buat Pesanan</button>
</form>
<p class="muted">QRIS dan E-Wallet masih simulasi pencatatan. Pembayaran dikonfirmasi oleh kasir, lalu pesanan diteruskan ke bar/dapur.</p>
</div></div>
<?php require __DIR__ . '/partials/footer.php'; ?>
