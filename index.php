<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
$pageTitle  = 'Beranda';
$pageDesc   = 'Cafe Ateku Medan: area outdoor luas dan harga terjangkau. Pesan menu dan reservasi meja secara online.';
$homeHeader = true; // pakai header transparan ala prototype
$menus = $pdo->query("SELECT m.*, k.nama_kategori FROM menu m LEFT JOIN kategori k ON m.id_kategori=k.id_kategori WHERE m.status_stok='Tersedia' ORDER BY m.id_menu DESC LIMIT 4")->fetchAll();
require __DIR__ . '/partials/header.php';

// Foto latar hero: taruh file di assets/images/hero.jpg (opsional). Jika belum ada, dipakai latar cokelat gelap.
$heroFile = __DIR__ . '/assets/images/hero.jpg';
$heroStyle = is_file($heroFile) ? "--hero-img:url('" . e(url('assets/images/hero.jpg')) . "')" : '';
?>
<section class="home-hero" style="<?= $heroStyle ?>">
  <div class="home-hero-content">
    <p class="hero-hello">Selamat Datang di</p>
    <h1>Ateku</h1>
    <p class="hero-desc">Tempat terbaik untuk menikmati makanan lezat, kopi berkualitas, dan suasana yang nyaman.</p>
    <div class="hero-actions">
      <a class="btn-hero" href="<?= e(url('menu.php')) ?>">Pesan Sekarang</a>
      <a class="btn-hero-outline" href="<?= e(url('reservasi.php')) ?>">Reservasi Meja</a>
    </div>
  </div>
</section>

<section class="fav-section" id="menu-favorit">
  <h2>Menu Favorit Kami</h2>
  <?php if ($menus): ?>
    <div class="fav-grid"><?php foreach ($menus as $m) echo menu_card_fav($m); ?></div>
  <?php else: ?>
    <div class="empty">Menu akan ditampilkan setelah admin menambahkan data menu.</div>
  <?php endif; ?>
  <p class="fav-more"><a href="<?= e(url('menu.php')) ?>">Lihat semua menu →</a></p>
</section>

<section class="home-about" id="tentang">
  <img src="<?= e(url('assets/images/cafe-ateku.jpg')) ?>" alt="Tampak depan Cafe Ateku dengan mural di jendela" width="327" height="591" loading="lazy">
  <div>
    <h2>Tentang Kami</h2>
    <p>Cafe Ateku adalah kedai kopi di Medan yang dikenal dengan area outdoor luas, harga bersahabat, dan suasana ramai khas anak muda. Sistem ini dibuat agar memesan, membayar, dan mendapatkan meja terasa lebih cepat.</p>
    <ul class="about-points">
      <li><b>Pesan online</b><span>Pilih menu, masukkan keranjang, dan pantau status pesanan.</span></li>
      <li><b>Reservasi meja</b><span>Pilih tanggal, jam, jumlah orang, dan meja.</span></li>
      <li><b>Area outdoor</b><span>Nongkrong santai bersama teman dan keluarga.</span></li>
    </ul>
  </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
