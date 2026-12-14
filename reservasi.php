<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
$error = '';
$v = ['nama' => (string)(current_user()['nama_pengguna'] ?? ''), 'hp' => '', 'tanggal' => '', 'jam' => '', 'jumlah' => '', 'id_meja' => 0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $v = [
        'nama' => trim((string)($_POST['nama'] ?? '')), 'hp' => trim((string)($_POST['hp'] ?? '')),
        'tanggal' => (string)($_POST['tanggal'] ?? ''), 'jam' => (string)($_POST['jam'] ?? ''),
        'jumlah' => trim((string)($_POST['jumlah'] ?? '')), 'id_meja' => (int)($_POST['id_meja'] ?? 0),
    ];
    $dt = DateTime::createFromFormat('Y-m-d H:i', $v['tanggal'] . ' ' . $v['jam']);
    $recent = array_filter($_SESSION['rsv_log'] ?? [], fn($t) => $t > time() - 3600);

    if ($v['nama'] === '' || mb_strlen($v['nama']) > 100) $error = 'Nama wajib diisi (maksimal 100 karakter).';
    elseif (!preg_match('/^[0-9+\-\s]{8,20}$/', $v['hp'])) $error = 'Nomor HP tidak valid.';
    elseif (!$dt) $error = 'Tanggal atau jam tidak valid.';
    elseif ($dt->getTimestamp() < time() + 1800) $error = 'Reservasi minimal 30 menit dari sekarang.';
    elseif ($dt->getTimestamp() > time() + 60 * 86400) $error = 'Reservasi maksimal 60 hari ke depan.';
    elseif ($v['jumlah'] === '') $error = 'Jumlah orang yang melakukan reservasi wajib diisi.';
    elseif (!ctype_digit($v['jumlah']) || (int)$v['jumlah'] < 1 || (int)$v['jumlah'] > 20) $error = 'Jumlah orang harus berupa angka 1 sampai 20.';
    elseif (count($recent) >= 5) $error = 'Terlalu banyak permintaan. Coba lagi dalam satu jam.';
    else {
        try {
            $c = $pdo->prepare("SELECT COUNT(*) FROM reservasi WHERE id_meja=? AND tanggal_reservasi=? AND status_reservasi IN ('Menunggu','Dikonfirmasi') AND ABS(TIME_TO_SEC(jam_reservasi)-TIME_TO_SEC(?))<7200");
            $c->execute([$v['id_meja'], $v['tanggal'], $v['jam']]);
            $m = $pdo->prepare("SELECT nomor_meja, kapasitas FROM meja WHERE id_meja=?"); $m->execute([$v['id_meja']]);
            $mj = $m->fetch();
            if (!$mj) $error = 'Meja tidak ditemukan.';
            elseif ((int)$v['jumlah'] > (int)$mj['kapasitas']) $error = $mj['nomor_meja'] . ' hanya muat ' . (int)$mj['kapasitas'] . ' orang. Pilih meja yang lebih besar.';
            elseif ($c->fetchColumn() > 0) $error = 'Meja tersebut sudah direservasi pada jam yang berdekatan. Pilih jam atau meja lain.';
            else {
                $cols = 'nama_pelanggan,no_hp,tanggal_reservasi,jam_reservasi,jumlah_orang,id_meja,status_reservasi';
                $ph = "?,?,?,?,?,?,'Menunggu'";
                $args = [$v['nama'], $v['hp'], $v['tanggal'], $v['jam'], (int)$v['jumlah'], $v['id_meja']];
                if (rsv_has_user($pdo) && current_user()) { $cols .= ',id_pengguna'; $ph .= ',?'; $args[] = (int)current_user()['id_pengguna']; }
                $pdo->prepare("INSERT INTO reservasi($cols) VALUES($ph)")->execute($args);
                $_SESSION['rsv_log'] = array_merge(array_values($recent), [time()]);
                $_SESSION['rsv_ok'] = ['tanggal' => $v['tanggal'], 'jam' => $v['jam'], 'jumlah' => (int)$v['jumlah'], 'meja' => $mj['nomor_meja']];
                redirect('reservasi.php?berhasil=1');
            }
        } catch (Throwable $e) {
            error_log('[Cafe Ateku] Reservasi gagal: ' . $e->getMessage());
            $error = 'Reservasi gagal disimpan. Silakan coba lagi.';
        }
    }
}
// Halaman konfirmasi (prototype hal. 5)
$ok = null;
if (($_GET['berhasil'] ?? '') === '1' && !empty($_SESSION['rsv_ok'])) { $ok = $_SESSION['rsv_ok']; unset($_SESSION['rsv_ok']); }

$tables = $pdo->query("SELECT * FROM meja ORDER BY kapasitas, LENGTH(nomor_meja), nomor_meja")->fetchAll();
$pageTitle = $ok ? 'Reservasi Berhasil' : 'Reservasi';
require __DIR__ . '/partials/header.php';
$bannerImg = is_file(__DIR__ . '/assets/images/reservasi.jpg') ? "--rsv-img:url('" . e(url('assets/images/reservasi.jpg')) . "')" : '';
$mejaImg   = is_file(__DIR__ . '/assets/images/meja.jpg') ? "--meja-img:url('" . e(url('assets/images/meja.jpg')) . "')" : '';
?>
<?php if ($ok): ?>
<div class="confirm">
  <span class="check"><?= icon('check', 30) ?></span>
  <h1>Reservasi Berhasil!</h1>
  <p class="muted">Meja Anda telah berhasil diajukan. Pihak cafe akan mengonfirmasi melalui nomor HP Anda.</p>
  <dl class="sum">
    <div><dt><?= icon('calendar', 16) ?>Tanggal</dt><dd><?= e(tgl_id($ok['tanggal'], true)) ?></dd></div>
    <div><dt><?= icon('clock', 16) ?>Jam</dt><dd><?= e($ok['jam']) ?></dd></div>
    <div><dt><?= icon('users', 16) ?>Jumlah Orang</dt><dd><?= (int)$ok['jumlah'] ?> Orang</dd></div>
    <div><dt><?= icon('table', 16) ?>Meja</dt><dd><?= e($ok['meja']) ?></dd></div>
  </dl>
  <?php if (current_user()): ?><a class="btn btn-block" href="<?= e(url('profil.php?tab=reservasi')) ?>">Lihat Detail Reservasi</a><?php endif; ?>
  <a class="btn btn-outline btn-block" href="<?= e(url('index.php')) ?>">Kembali ke Beranda</a>
</div>
<?php else: ?>
<section class="rsv-banner" style="<?= $bannerImg ?>">
  <div><h1>Reservasi Meja</h1><p>Pesan meja Anda sekarang dan nikmati pengalaman bersantap yang lebih nyaman di Ateku.</p></div>
</section>
<form method="post" class="rsv-grid" id="rsv-form" style="<?= $mejaImg ?>"><?= csrf_field() ?>
  <div class="box">
    <?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
    <div class="f-row"><?= icon('user', 26) ?><div class="field"><label for="nama">Nama lengkap</label><input id="nama" name="nama" maxlength="100" value="<?= e($v['nama']) ?>" required></div></div>
    <div class="f-row"><?= icon('bell', 26) ?><div class="field"><label for="hp">Nomor HP</label><input id="hp" name="hp" type="tel" maxlength="20" value="<?= e($v['hp']) ?>" placeholder="08xxxxxxxxxx" required></div></div>
    <div class="f-row"><?= icon('calendar', 26) ?><div class="field"><label for="tanggal">Tanggal</label><input id="tanggal" type="date" name="tanggal" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', time() + 60 * 86400) ?>" value="<?= e($v['tanggal']) ?>" required></div></div>
    <div class="f-row"><?= icon('clock', 26) ?><div class="field"><label for="jam">Jam</label><input id="jam" type="time" name="jam" value="<?= e($v['jam']) ?>" required></div></div>
    <div class="f-row"><?= icon('users', 26) ?><div class="field"><label for="jumlah">Jumlah Orang</label>
      <select id="jumlah" name="jumlah" required><option value="">Pilih jumlah orang</option><?php for ($i = 1; $i <= 20; $i++): ?><option value="<?= $i ?>" <?= $v['jumlah'] === (string)$i ? 'selected' : '' ?>><?= $i ?> Orang</option><?php endfor; ?></select></div></div>
    <p class="muted rsv-hint" id="rsv-hint">Pilih jumlah orang, lalu pilih meja di sebelah kanan.</p>
    <button class="btn btn-block" type="submit">Cek Ketersediaan &amp; Reservasi</button>
  </div>
  <div class="box">
    <h2 class="box-title">Pilihan Meja</h2>
    <div class="tbl-grid">
      <?php foreach ($tables as $t): ?>
      <label class="tbl-card">
        <input type="radio" name="id_meja" value="<?= (int)$t['id_meja'] ?>" data-kap="<?= (int)$t['kapasitas'] ?>" <?= $v['id_meja'] === (int)$t['id_meja'] ? 'checked' : '' ?>>
        <span class="tbl-box"><span class="tbl-img"><?= icon('table', 30) ?></span><span class="tbl-name"><?= e($t['nomor_meja']) ?></span><small>(<?= (int)$t['kapasitas'] ?> orang)</small></span>
      </label>
      <?php endforeach; ?>
    </div>
  </div>
</form>
<script>
(function () {
  var f = document.getElementById('rsv-form'), j = document.getElementById('jumlah'), h = document.getElementById('rsv-hint');
  var cards = [].slice.call(f.querySelectorAll('.tbl-card input'));
  function upd() {
    var n = parseInt(j.value, 10) || 0;
    h.classList.remove('err');
    h.textContent = n ? 'Menampilkan meja yang muat ' + n + ' orang atau lebih.' : 'Pilih jumlah orang, lalu pilih meja di sebelah kanan.';
    cards.forEach(function (i) {
      var ok = n >= 1 && parseInt(i.getAttribute('data-kap'), 10) >= n;
      i.disabled = !ok;
      if (!ok && i.checked) i.checked = false;
    });
  }
  j.addEventListener('change', upd); j.addEventListener('input', upd); upd();
  f.addEventListener('submit', function (e) {
    if (!f.querySelector('.tbl-card input:checked')) { e.preventDefault(); h.textContent = 'Pilih salah satu meja terlebih dahulu.'; h.classList.add('err'); }
  });
})();
</script>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
