<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
$pageTitle = 'Menu';
$q   = trim((string)($_GET['q'] ?? ''));
$kat = (int)($_GET['kategori'] ?? 0);

$sql = "SELECT m.*, k.nama_kategori FROM menu m LEFT JOIN kategori k ON m.id_kategori=k.id_kategori WHERE 1=1";
$par = [];
if ($q !== '')  { $sql .= " AND m.nama_menu LIKE ?"; $par[] = '%' . $q . '%'; }
if ($kat > 0)   { $sql .= " AND m.id_kategori = ?";  $par[] = $kat; }
$sql .= " ORDER BY (m.status_stok='Habis'), m.nama_menu";
$s = $pdo->prepare($sql); $s->execute($par); $menus = $s->fetchAll();
$cats = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();
function kat_icon($n) {
    $n = strtolower($n);
    if (strpos($n, 'makan') !== false) return 'utensils';
    if (strpos($n, 'minum') !== false) return 'coffee';
    if (strpos($n, 'snack') !== false) return 'cookie';
    return 'grid';
}
function kat_url($id, $q) { return url('menu.php') . '?' . http_build_query(array_filter(['kategori' => $id ?: null, 'q' => $q !== '' ? $q : null])); }
require __DIR__ . '/partials/header.php';
?>
<div class="shop">
  <aside class="shop-side" aria-label="Kategori menu">
    <a class="side-link <?= $kat === 0 ? 'on' : '' ?>" href="<?= e(kat_url(0, $q)) ?>"><?= icon('grid', 20) ?>Semua</a>
    <?php foreach ($cats as $c): ?>
      <a class="side-link <?= $kat === (int)$c['id_kategori'] ? 'on' : '' ?>" href="<?= e(kat_url((int)$c['id_kategori'], $q)) ?>"><?= icon(kat_icon($c['nama_kategori']), 20) ?><?= e($c['nama_kategori']) ?></a>
    <?php endforeach; ?>
  </aside>
  <section class="shop-main">
    <div class="shop-head">
      <div>
        <h1 class="page-title">Menu Kami</h1>
        <p class="muted shop-sub">Nikmati berbagai pilihan makanan dan minuman terbaik dari kami.</p>
      </div>
      <form method="get" class="search" role="search">
        <?php if ($kat): ?><input type="hidden" name="kategori" value="<?= (int)$kat ?>"><?php endif; ?>
        <?= icon('search', 16) ?>
        <input id="cari" type="search" name="q" value="<?= e($q) ?>" placeholder="Cari menu..." aria-label="Cari menu">
      </form>
    </div>
    <div class="pills">
      <a class="pill <?= $kat === 0 ? 'on' : '' ?>" href="<?= e(kat_url(0, $q)) ?>">Semua</a>
      <?php foreach ($cats as $c): ?><a class="pill <?= $kat === (int)$c['id_kategori'] ? 'on' : '' ?>" href="<?= e(kat_url((int)$c['id_kategori'], $q)) ?>"><?= e($c['nama_kategori']) ?></a><?php endforeach; ?>
    </div>
    <?php if ($menus): ?>
      <div class="fav-grid cols3"><?php foreach ($menus as $m) echo menu_card_fav($m); ?></div>
    <?php else: ?>
      <p class="empty">Menu tidak ditemukan.</p>
    <?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
