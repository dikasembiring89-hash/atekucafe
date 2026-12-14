<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
const MAX_QTY = 20;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = $_POST['aksi'] ?? '';
    $id   = (int)($_POST['id_menu'] ?? 0);
    $back = 'keranjang.php';

    if ($aksi === 'tambah') {
        $s = $pdo->prepare("SELECT status_stok FROM menu WHERE id_menu=?"); $s->execute([$id]);
        if ($s->fetchColumn() === 'Tersedia') {
            $_SESSION['cart'][$id] = min(MAX_QTY, ($_SESSION['cart'][$id] ?? 0) + 1);
            flash('ok', 'Menu ditambahkan ke keranjang.');
        } else {
            flash('err', 'Menu tidak tersedia.');
        }
        $b = (string)($_POST['back'] ?? '');
        if (strpos($b, url('menu.php')) === 0 && !preg_match('/[\r\n]/', $b)) {
            header('Location: ' . $b); exit;
        }
    } elseif ($aksi === 'ubah' && isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id] += ((int)($_POST['delta'] ?? 0) > 0) ? 1 : -1;
        if ($_SESSION['cart'][$id] <= 0) unset($_SESSION['cart'][$id]);
        elseif ($_SESSION['cart'][$id] > MAX_QTY) $_SESSION['cart'][$id] = MAX_QTY;
    } elseif ($aksi === 'hapus') {
        unset($_SESSION['cart'][$id]);
    }
    redirect($back);
}

$items = []; $total = 0;
if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $s = $pdo->prepare("SELECT * FROM menu WHERE id_menu IN (" . implode(',', array_fill(0, count($ids), '?')) . ")");
    $s->execute($ids);
    foreach ($s->fetchAll() as $m) {
        if ($m['status_stok'] !== 'Tersedia') { unset($_SESSION['cart'][$m['id_menu']]); flash('err', $m['nama_menu'] . ' sudah habis dan dihapus dari keranjang.'); continue; }
        $m['qty'] = (int)$_SESSION['cart'][$m['id_menu']];
        $m['sub'] = $m['qty'] * $m['harga'];
        $total += $m['sub'];
        $items[] = $m;
    }
}
$pageTitle = 'Keranjang';
require __DIR__ . '/partials/header.php';
?>
<div class="page">
<h1 class="page-title">Keranjang Pesanan</h1>
<?php if (!$items): ?>
  <div class="box empty">Keranjang masih kosong. <a class="link" href="<?= e(url('menu.php')) ?>">Lihat menu</a></div>
<?php else: ?>
  <div class="cart">
    <div class="cart-row cart-head"><span>No</span><span>Menu</span><span class="c-price">Harga</span><span>Jumlah</span><span class="c-sub">Subtotal</span><span></span></div>
    <?php foreach ($items as $n => $m): ?>
    <div class="cart-row">
      <span class="c-no"><?= $n + 1 ?></span>
      <span class="thumb-row"><img class="thumb" src="<?= e(menu_img($m)) ?>" alt="" width="56" height="56" onerror="this.onerror=null;this.src='<?= e(url('assets/images/menu-placeholder.svg')) ?>'"><span class="c-name"><b><?= e($m['nama_menu']) ?></b><small><?= rupiah($m['harga']) ?></small></span></span>
      <span class="c-price"><?= rupiah($m['harga']) ?></span>
      <form method="post" class="qty"><?= csrf_field() ?><input type="hidden" name="aksi" value="ubah"><input type="hidden" name="id_menu" value="<?= (int)$m['id_menu'] ?>">
        <button name="delta" value="-1" aria-label="Kurangi">−</button><span><?= $m['qty'] ?></span><button name="delta" value="1" aria-label="Tambah">+</button>
      </form>
      <span class="c-sub"><?= rupiah($m['sub']) ?></span>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_menu" value="<?= (int)$m['id_menu'] ?>"><button class="trash" type="submit" aria-label="Hapus <?= e($m['nama_menu']) ?>"><?= icon('trash', 18) ?></button></form>
    </div>
    <?php endforeach; ?>
  </div>
  <div class="cart-foot">
    <a class="back-link" href="<?= e(url('menu.php')) ?>"><?= icon('back', 16) ?> Lanjutkan Belanja</a>
    <div class="total-box">
      <div class="total-line"><span>Total</span><b><?= rupiah($total) ?></b></div>
      <a class="btn btn-block" href="<?= e(url('checkout.php')) ?>">Proses Pembayaran</a>
    </div>
  </div>
<?php endif; ?>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
