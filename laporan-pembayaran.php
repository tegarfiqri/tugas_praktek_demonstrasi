<?php
require_once __DIR__ . '/helpers.php';
// Laporan pembayaran: kasir (dan admin).
require_role('kasir');

$dari   = trim($_GET['dari'] ?? '');
$sampai = trim($_GET['sampai'] ?? '');

$sql = 'SELECT b.*, p.nama AS nama_pasien
        FROM pembayaran b
        JOIN rekam_medis rm ON rm.id = b.rekam_medis_id
        JOIN pasien p ON p.id = rm.pasien_id';
$where  = [];
$params = [];
if ($dari !== '') {
    $where[]  = 'b.tanggal >= ?';
    $params[] = $dari;
}
if ($sampai !== '') {
    $where[]  = 'b.tanggal <= ?';
    $params[] = $sampai;
}
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY b.tanggal ASC, b.id ASC';

$st = db()->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$grandTotal = 0;
$totalLunas = 0;
$totalBelum = 0;
foreach ($rows as $b) {
    $grandTotal += (int) $b['total'];
    if ($b['status'] === 'lunas') {
        $totalLunas += (int) $b['total'];
    } else {
        $totalBelum += (int) $b['total'];
    }
}

$title = 'Laporan Pembayaran';
require __DIR__ . '/partials/header.php';
?>
<h1>Laporan Pembayaran</h1>

<form method="get" action="laporan-pembayaran.php" class="search-form no-print">
  <label>Dari: <input type="date" name="dari" value="<?= h($dari) ?>"></label>
  <label>Sampai: <input type="date" name="sampai" value="<?= h($sampai) ?>"></label>
  <button type="submit">Filter</button>
  <?php if ($dari !== '' || $sampai !== ''): ?><a href="laporan-pembayaran.php">Reset</a><?php endif; ?>
</form>

<p>
  Periode:
  <strong><?= $dari !== '' ? h($dari) : 'awal' ?></strong> s.d.
  <strong><?= $sampai !== '' ? h($sampai) : 'akhir' ?></strong>,
  jumlah transaksi: <strong><?= count($rows) ?></strong>
  &mdash; dicetak <?= h(date('d-m-Y H:i')) ?>
</p>
<p class="no-print"><button type="button" onclick="window.print()">Cetak</button></p>

<table>
  <tr>
    <th>No</th><th>Tanggal</th><th>Rekam Medis</th><th>Pasien</th>
    <th>Status</th><th>Total</th>
  </tr>
  <?php foreach ($rows as $i => $b): ?>
  <tr>
    <td><?= $i + 1 ?></td>
    <td><?= h($b['tanggal']) ?></td>
    <td>#<?= (int) $b['rekam_medis_id'] ?></td>
    <td><?= h($b['nama_pasien']) ?></td>
    <td>
      <span class="status status-<?= h($b['status']) ?>">
        <?= h(status_bayar_label($b['status'])) ?>
      </span>
    </td>
    <td><?= h(rupiah($b['total'])) ?></td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?>
  <tr><td colspan="6">Tidak ada pembayaran pada periode ini.</td></tr>
  <?php endif; ?>
  <tr class="total-row">
    <th colspan="5">Subtotal Lunas</th>
    <th><?= h(rupiah($totalLunas)) ?></th>
  </tr>
  <tr class="total-row">
    <th colspan="5">Subtotal Belum Lunas</th>
    <th><?= h(rupiah($totalBelum)) ?></th>
  </tr>
  <tr class="total-row">
    <th colspan="5">Total Keseluruhan</th>
    <th><?= h(rupiah($grandTotal)) ?></th>
  </tr>
</table>
<?php require __DIR__ . '/partials/footer.php'; ?>
