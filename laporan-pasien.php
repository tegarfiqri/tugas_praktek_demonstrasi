<?php
require_once __DIR__ . '/helpers.php';
// Laporan pasien: dokter (dan admin).
require_role('dokter');

$rows = db()->query('SELECT * FROM pasien ORDER BY nama')->fetchAll();

$title = 'Laporan Pasien';
require __DIR__ . '/partials/header.php';
?>
<h1>Laporan Data Pasien</h1>
<p>Jumlah pasien terdaftar: <strong><?= count($rows) ?></strong>
   &mdash; dicetak <?= h(date('d-m-Y H:i')) ?></p>
<p class="no-print"><button type="button" onclick="window.print()">Cetak</button></p>

<table>
  <tr>
    <th>No</th><th>Nama</th><th>Jenis Kelamin</th><th>Tanggal Lahir</th>
    <th>Alamat</th><th>Telepon</th>
  </tr>
  <?php foreach ($rows as $i => $p): ?>
  <tr>
    <td><?= $i + 1 ?></td>
    <td><?= h($p['nama']) ?></td>
    <td><?= h(jk_label($p['jenis_kelamin'])) ?></td>
    <td><?= h($p['tanggal_lahir']) ?></td>
    <td><?= h($p['alamat']) ?></td>
    <td><?= h($p['telepon']) ?></td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?>
  <tr><td colspan="6">Tidak ada data pasien.</td></tr>
  <?php endif; ?>
</table>
<?php require __DIR__ . '/partials/footer.php'; ?>
