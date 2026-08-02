<?php
require_once __DIR__ . '/helpers.php';
// Semua role bisa melihat halaman resep (read-only untuk apoteker/kasir).
$u = require_role('dokter', 'apoteker', 'kasir');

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

// Kelola resep: admin, atau dokter pada rekam medis miliknya.
$canManage = is_admin()
    || (is_dokter() && $u['dokter_id'] !== null && $u['dokter_id'] === (int) $rm['dokter_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role('dokter'); // apoteker/kasir tidak boleh mengelola resep
    if (!$canManage) {
        forbid('Anda hanya dapat mengelola resep pada rekam medis Anda sendiri.');
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        // Meresepkan obat: TIDAK menyentuh stok. Validasi & pengurangan stok
        // terjadi saat apoteker menyerahkan obat (halaman Penyerahan Obat).
        $obatId      = (int) ($_POST['obat_id'] ?? 0);
        $jumlah      = (int) ($_POST['jumlah'] ?? 0);
        $aturanPakai = trim($_POST['aturan_pakai'] ?? '');

        $st = db()->prepare('SELECT * FROM obat WHERE id = ?');
        $st->execute([$obatId]);
        $obat = $st->fetch();

        if (!$obat || $jumlah <= 0 || $aturanPakai === '') {
            flash('error', 'Pilih obat, isi jumlah (minimal 1) dan aturan pakai.');
        } else {
            $st = db()->prepare(
                "INSERT INTO resep (rekam_medis_id, obat_id, jumlah, aturan_pakai, status, created_at)
                 VALUES (?, ?, ?, ?, 'diresepkan', ?)"
            );
            $st->execute([$rmId, $obatId, $jumlah, $aturanPakai, now()]);

            recompute_pembayaran($rmId);

            $pesan = 'Resep ditambahkan (status: Diresepkan); total pembayaran diperbarui. '
                . 'Stok akan dikurangi saat obat diserahkan apoteker.';
            if ((int) $obat['stok'] < $jumlah) {
                $pesan .= ' Perhatian: jumlah melebihi stok saat ini ('
                    . (int) $obat['stok'] . ' ' . $obat['satuan'] . ').';
            }
            flash('success', $pesan);
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $st = db()->prepare('SELECT * FROM resep WHERE id = ? AND rekam_medis_id = ?');
        $st->execute([$id, $rmId]);
        $baris = $st->fetch();
        if (!$baris) {
            flash('error', 'Baris resep tidak ditemukan.');
        } elseif ($baris['status'] === 'diserahkan') {
            // Sudah diserahkan: hanya admin; stok dikembalikan.
            if (!is_admin()) {
                forbid('Baris resep yang sudah diserahkan hanya dapat dihapus admin.');
            }
            $st = db()->prepare('DELETE FROM resep WHERE id = ?');
            $st->execute([$id]);

            $st = db()->prepare('UPDATE obat SET stok = stok + ? WHERE id = ?');
            $st->execute([(int) $baris['jumlah'], (int) $baris['obat_id']]);

            recompute_pembayaran($rmId);
            flash('success', 'Baris resep (sudah diserahkan) dihapus; stok obat dikembalikan dan total pembayaran diperbarui.');
        } else {
            // Belum diserahkan: stok tidak berubah.
            $st = db()->prepare('DELETE FROM resep WHERE id = ?');
            $st->execute([$id]);

            recompute_pembayaran($rmId);
            flash('success', 'Baris resep dihapus (belum diserahkan, stok tidak berubah); total pembayaran diperbarui.');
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

<?php if ($canManage): ?>
<h2>Tambah baris resep</h2>
<p>Stok obat baru akan dikurangi saat apoteker menyerahkan obat
   (status berubah dari Diresepkan menjadi Diserahkan).</p>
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
<?php endif; ?>

<h2>Daftar resep</h2>
<table>
  <tr>
    <th>Obat</th><th>Harga</th><th>Jumlah</th><th>Aturan Pakai</th>
    <th>Status</th><th>Subtotal</th><th>Aksi</th>
  </tr>
  <?php foreach ($barisResep as $r): ?>
  <tr>
    <td><?= h($r['nama_obat']) ?></td>
    <td><?= h(rupiah($r['harga'])) ?></td>
    <td><?= (int) $r['jumlah'] ?> <?= h($r['satuan']) ?></td>
    <td><?= h($r['aturan_pakai']) ?></td>
    <td>
      <span class="status status-<?= h($r['status']) ?>"><?= h(status_resep_label($r['status'])) ?></span>
    </td>
    <td><?= h(rupiah((int) $r['jumlah'] * (int) $r['harga'])) ?></td>
    <td>
      <?php if ($r['status'] === 'diresepkan' ? $canManage : is_admin()): ?>
      <form method="post" action="resep.php" class="inline-form"
            onsubmit="return confirm('<?= $r['status'] === 'diserahkan'
                ? 'Hapus baris resep ini? Stok obat akan dikembalikan.'
                : 'Hapus baris resep ini? (belum diserahkan, stok tidak berubah)' ?>');">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="rekam_medis_id" value="<?= (int) $rmId ?>">
        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
        <button type="submit" class="btn-danger">Hapus</button>
      </form>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$barisResep): ?>
  <tr><td colspan="7">Belum ada resep.</td></tr>
  <?php endif; ?>
  <tr class="total-row">
    <th colspan="5">Total obat</th>
    <th colspan="2"><?= h(rupiah($totalObat)) ?></th>
  </tr>
  <tr class="total-row">
    <th colspan="5">Total tagihan (periksa + obat)</th>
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

<p><a href="rekam-medis.php">&larr; Kembali ke rekam medis</a>
<?php if (is_admin() || is_kasir()): ?>
 | <a href="pembayaran.php">Lihat pembayaran</a>
<?php endif; ?>
<?php if (is_admin() || is_apoteker()): ?>
 | <a href="penyerahan.php">Penyerahan obat</a>
<?php endif; ?>
</p>
<?php require __DIR__ . '/partials/footer.php'; ?>
