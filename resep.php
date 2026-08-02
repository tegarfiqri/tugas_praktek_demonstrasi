<?php
require_once __DIR__ . '/helpers.php';
require_login();

$rmId = (int) ($_GET['rekam_medis_id'] ?? $_POST['rekam_medis_id'] ?? 0);

$st = db()->prepare(
    'SELECT rm.*, p.nama AS nama_pasien, d.nama AS nama_dokter
     FROM rekam_medis rm
     JOIN pasien p ON p.id = rm.pasien_id
     JOIN dokter d ON d.id = rm.dokter_id
     WHERE rm.id = ?'
);
$st->execute([$rmId]);
$rm = $st->fetch();

if (!$rm) {
    flash('error', 'Rekam medis tidak ditemukan.');
    header('Location: rekam-medis.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $obatId      = (int) ($_POST['obat_id'] ?? 0);
        $jumlah      = (int) ($_POST['jumlah'] ?? 0);
        $aturanPakai = trim($_POST['aturan_pakai'] ?? '');

        $st = db()->prepare('SELECT * FROM obat WHERE id = ?');
        $st->execute([$obatId]);
        $obat = $st->fetch();

        if (!$obat || $jumlah <= 0 || $aturanPakai === '') {
            flash('error', 'Pilih obat, isi jumlah (minimal 1) dan aturan pakai.');
        } elseif ((int) $obat['stok'] < $jumlah) {
            flash('error', 'Stok ' . $obat['nama_obat'] . ' tidak cukup (tersisa '
                . (int) $obat['stok'] . ' ' . $obat['satuan'] . ').');
        } else {
            $st = db()->prepare(
                'INSERT INTO resep (rekam_medis_id, obat_id, jumlah, aturan_pakai, created_at)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $st->execute([$rmId, $obatId, $jumlah, $aturanPakai, now()]);

            $st = db()->prepare('UPDATE obat SET stok = stok - ? WHERE id = ?');
            $st->execute([$jumlah, $obatId]);

            recompute_pembayaran($rmId);
            flash('success', 'Resep ditambahkan; stok obat dikurangi dan total pembayaran diperbarui.');
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $st = db()->prepare('SELECT * FROM resep WHERE id = ? AND rekam_medis_id = ?');
        $st->execute([$id, $rmId]);
        $baris = $st->fetch();
        if ($baris) {
            $st = db()->prepare('DELETE FROM resep WHERE id = ?');
            $st->execute([$id]);

            $st = db()->prepare('UPDATE obat SET stok = stok + ? WHERE id = ?');
            $st->execute([(int) $baris['jumlah'], (int) $baris['obat_id']]);

            recompute_pembayaran($rmId);
            flash('success', 'Baris resep dihapus; stok obat dikembalikan dan total pembayaran diperbarui.');
        } else {
            flash('error', 'Baris resep tidak ditemukan.');
        }
    }
    header('Location: resep.php?rekam_medis_id=' . $rmId);
    exit;
}

$st = db()->prepare(
    'SELECT r.*, o.nama_obat, o.harga, o.satuan
     FROM resep r JOIN obat o ON o.id = r.obat_id
     WHERE r.rekam_medis_id = ?
     ORDER BY r.id'
);
$st->execute([$rmId]);
$barisResep = $st->fetchAll();

$daftarObat = db()->query('SELECT * FROM obat ORDER BY nama_obat')->fetchAll();

$st = db()->prepare('SELECT * FROM pembayaran WHERE rekam_medis_id = ?');
$st->execute([$rmId]);
$pembayaran = $st->fetch();

$totalObat = 0;
foreach ($barisResep as $r) {
    $totalObat += (int) $r['jumlah'] * (int) $r['harga'];
}

$title = 'Resep RM #' . $rmId;
require __DIR__ . '/partials/header.php';
?>
<h1>Resep Obat &mdash; Rekam Medis #<?= (int) $rm['id'] ?></h1>

<table class="detail-table">
  <tr><th>Pasien</th><td><?= h($rm['nama_pasien']) ?></td></tr>
  <tr><th>Dokter</th><td><?= h($rm['nama_dokter']) ?></td></tr>
  <tr><th>Tanggal</th><td><?= h($rm['tanggal']) ?></td></tr>
  <tr><th>Diagnosa</th><td><?= h($rm['diagnosa']) ?></td></tr>
  <tr><th>Biaya Periksa</th><td><?= h(rupiah($rm['biaya_periksa'])) ?></td></tr>
</table>

<h2>Tambah baris resep</h2>
<form method="post" action="resep.php" class="stacked-form">
  <input type="hidden" name="action" value="add">
  <input type="hidden" name="rekam_medis_id" value="<?= (int) $rmId ?>">
  <label>Obat
    <select name="obat_id" required>
      <option value="">-- pilih obat --</option>
      <?php foreach ($daftarObat as $o): ?>
      <option value="<?= (int) $o['id'] ?>">
        <?= h($o['nama_obat']) ?> (stok <?= (int) $o['stok'] ?> <?= h($o['satuan']) ?>,
        <?= h(rupiah($o['harga'])) ?>)
      </option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Jumlah
    <input type="number" name="jumlah" min="1" value="1" required>
  </label>
  <label>Aturan Pakai
    <input type="text" name="aturan_pakai" maxlength="100"
           placeholder="mis. 3x1 sesudah makan" required>
  </label>
  <button type="submit">Tambah Resep</button>
</form>

<h2>Daftar resep</h2>
<table>
  <tr>
    <th>Obat</th><th>Harga</th><th>Jumlah</th><th>Aturan Pakai</th>
    <th>Subtotal</th><th>Aksi</th>
  </tr>
  <?php foreach ($barisResep as $r): ?>
  <tr>
    <td><?= h($r['nama_obat']) ?></td>
    <td><?= h(rupiah($r['harga'])) ?></td>
    <td><?= (int) $r['jumlah'] ?> <?= h($r['satuan']) ?></td>
    <td><?= h($r['aturan_pakai']) ?></td>
    <td><?= h(rupiah((int) $r['jumlah'] * (int) $r['harga'])) ?></td>
    <td>
      <form method="post" action="resep.php" class="inline-form"
            onsubmit="return confirm('Hapus baris resep ini? Stok obat akan dikembalikan.');">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="rekam_medis_id" value="<?= (int) $rmId ?>">
        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
        <button type="submit" class="btn-danger">Hapus</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$barisResep): ?>
  <tr><td colspan="6">Belum ada resep.</td></tr>
  <?php endif; ?>
  <tr class="total-row">
    <th colspan="4">Total obat</th>
    <th colspan="2"><?= h(rupiah($totalObat)) ?></th>
  </tr>
  <tr class="total-row">
    <th colspan="4">Total tagihan (periksa + obat)</th>
    <th colspan="2">
      <?= h(rupiah($pembayaran['total'] ?? 0)) ?>
      <?php if ($pembayaran): ?>
        <span class="status status-<?= h($pembayaran['status']) ?>">
          <?= h(status_bayar_label($pembayaran['status'])) ?>
        </span>
      <?php endif; ?>
    </th>
  </tr>
</table>

<p><a href="rekam-medis.php">&larr; Kembali ke rekam medis</a> |
   <a href="pembayaran.php">Lihat pembayaran</a></p>
<?php require __DIR__ . '/partials/footer.php'; ?>
