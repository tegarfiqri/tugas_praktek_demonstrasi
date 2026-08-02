<?php
require_once __DIR__ . '/helpers.php';
// Laporan stok obat: apoteker (dan admin).
require_role('apoteker');

$rows = db()->query('SELECT * FROM obat ORDER BY nama_obat')->fetchAll();

$totalNilai = 0;
$jumlahMenipis = 0;
foreach ($rows as $o) {
    $totalNilai += (int) $o['stok'] * (int) $o['harga'];
    if ((int) $o['stok'] < 10) {
        $jumlahMenipis++;
    }
}

$title = 'Laporan Stok Obat';
require __DIR__ . '/partials/header.php';
?>
<h1>Laporan Stok Obat</h1>
<p>Jumlah jenis obat: <strong><?= count($rows) ?></strong>,
   stok menipis (&lt; 10): <strong><?= $jumlahMenipis ?></strong>
   &mdash; dicetak <?= h(date('d-m-Y H:i')) ?></p>
<p class="no-print"><button type="button" onclick="window.print()">Cetak</button></p>

<table>
  <tr>
    <th>No</th><th>Nama Obat</th><th>Harga</th><th>Stok</th><th>Satuan</th>
    <th>Nilai Stok</th><th>Keterangan</th>
  </tr>
  <?php foreach ($rows as $i => $o): ?>
  <tr>
    <td><?= $i + 1 ?></td>
    <td><?= h($o['nama_obat']) ?></td>
    <td><?= h(rupiah($o['harga'])) ?></td>
    <td class="<?= (int) $o['stok'] < 10 ? 'low-stock' : '' ?>"><?= (int) $o['stok'] ?></td>
    <td><?= h($o['satuan']) ?></td>
    <td><?= h(rupiah((int) $o['stok'] * (int) $o['harga'])) ?></td>
    <td><?= (int) $o['stok'] < 10 ? '<span class="low-stock">Stok menipis</span>' : 'Aman' ?></td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?>
  <tr><td colspan="7">Tidak ada data obat.</td></tr>
  <?php endif; ?>
  <tr class="total-row">
    <th colspan="5">Total nilai persediaan</th>
    <th colspan="2"><?= h(rupiah($totalNilai)) ?></th>
  </tr>
</table>
<?php require __DIR__ . '/partials/footer.php'; ?>
