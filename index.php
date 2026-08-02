<?php
require_once __DIR__ . '/helpers.php';
require_login();

$jumlahPasien     = (int) db()->query('SELECT COUNT(*) FROM pasien')->fetchColumn();
$jumlahDokter     = (int) db()->query('SELECT COUNT(*) FROM dokter')->fetchColumn();
$jumlahObat       = (int) db()->query('SELECT COUNT(*) FROM obat')->fetchColumn();
$jumlahRekamMedis = (int) db()->query('SELECT COUNT(*) FROM rekam_medis')->fetchColumn();
$belumLunas       = (int) db()->query(
    "SELECT COUNT(*) FROM pembayaran WHERE status = 'belum_lunas'"
)->fetchColumn();
$menungguSerah    = (int) db()->query(
    "SELECT COUNT(*) FROM resep WHERE status = 'diresepkan'"
)->fetchColumn();

$stokMenipis = db()->query(
    'SELECT nama_obat, stok, satuan FROM obat WHERE stok < 10 ORDER BY stok ASC'
)->fetchAll();

$title = 'Dashboard';
require __DIR__ . '/partials/header.php';
?>
<h1>Dashboard</h1>

<div class="cards">
  <div class="card"><div class="num"><?= $jumlahPasien ?></div><div class="label">Pasien</div></div>
  <?php if (is_admin() || is_dokter()): ?>
    <div class="card"><div class="num"><?= $jumlahDokter ?></div><div class="label">Dokter</div></div>
  <?php endif; ?>
  <?php if (is_admin() || is_apoteker() || is_dokter()): ?>
    <div class="card"><div class="num"><?= $jumlahObat ?></div><div class="label">Jenis Obat</div></div>
  <?php endif; ?>
  <div class="card"><div class="num"><?= $jumlahRekamMedis ?></div><div class="label">Rekam Medis</div></div>
  <?php if (is_admin() || is_apoteker()): ?>
    <div class="card"><div class="num"><?= $menungguSerah ?></div><div class="label">Resep Menunggu Penyerahan</div></div>
  <?php endif; ?>
  <?php if (is_admin() || is_kasir()): ?>
    <div class="card"><div class="num"><?= $belumLunas ?></div><div class="label">Pembayaran Belum Lunas</div></div>
  <?php endif; ?>
</div>

<?php if (is_admin() || is_apoteker() || is_dokter()): ?>
  <?php if ($stokMenipis): ?>
    <h2>Peringatan: stok obat menipis (kurang dari 10)</h2>
    <table>
      <tr><th>Nama Obat</th><th>Stok</th><th>Satuan</th></tr>
      <?php foreach ($stokMenipis as $o): ?>
      <tr>
        <td><?= h($o['nama_obat']) ?></td>
        <td class="low-stock"><?= (int) $o['stok'] ?></td>
        <td><?= h($o['satuan']) ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
  <?php else: ?>
    <p>Semua stok obat aman (tidak ada yang di bawah 10).</p>
  <?php endif; ?>
<?php endif; ?>

<h2>Menu cepat</h2>
<ul>
  <li><a href="pasien.php">Data Pasien</a></li>
  <?php if (is_admin() || is_dokter()): ?>
    <li><a href="dokter.php">Data Dokter</a></li>
  <?php endif; ?>
  <?php if (is_admin() || is_apoteker() || is_dokter()): ?>
    <li><a href="obat.php">Data Obat</a></li>
  <?php endif; ?>
  <li><a href="rekam-medis.php">Transaksi Rekam Medis</a></li>
  <?php if (is_admin() || is_apoteker()): ?>
    <li><a href="penyerahan.php">Penyerahan Obat</a></li>
  <?php endif; ?>
  <?php if (is_admin() || is_kasir()): ?>
    <li><a href="pembayaran.php">Pembayaran</a></li>
  <?php endif; ?>
  <?php if (is_admin()): ?>
    <li><a href="users.php">Manajemen Pengguna</a></li>
  <?php endif; ?>
  <li>
    <?php if (is_admin() || is_dokter()): ?><a href="laporan-pasien.php">Laporan Pasien</a><?php endif; ?>
    <?php if (is_admin()): ?>|<?php endif; ?>
    <?php if (is_admin() || is_apoteker()): ?><a href="laporan-obat.php">Laporan Stok Obat</a><?php endif; ?>
    <?php if (is_admin()): ?>|<?php endif; ?>
    <?php if (is_admin() || is_kasir()): ?><a href="laporan-pembayaran.php">Laporan Pembayaran</a><?php endif; ?>
  </li>
</ul>
<?php require __DIR__ . '/partials/footer.php'; ?>
