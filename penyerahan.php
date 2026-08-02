<?php
require_once __DIR__ . '/helpers.php';
// Penyerahan obat: apoteker (dan admin).
require_role('apoteker');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'serahkan') {
    $id  = (int) ($_POST['id'] ?? 0);
    $pdo = db();
    $gagal = null;

    // Validasi stok + pengurangan + ubah status dalam satu transaksi DB.
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT * FROM resep WHERE id = ? FOR UPDATE');
        $st->execute([$id]);
        $resep = $st->fetch();

        if (!$resep) {
            $gagal = 'Baris resep tidak ditemukan.';
        } elseif ($resep['status'] !== 'diresepkan') {
            $gagal = 'Baris resep ini sudah diserahkan.';
        } else {
            $st = $pdo->prepare('SELECT * FROM obat WHERE id = ? FOR UPDATE');
            $st->execute([(int) $resep['obat_id']]);
            $obat = $st->fetch();

            if ((int) $obat['stok'] < (int) $resep['jumlah']) {
                $gagal = 'Stok ' . $obat['nama_obat'] . ' tidak cukup (tersisa '
                    . (int) $obat['stok'] . ' ' . $obat['satuan']
                    . ', dibutuhkan ' . (int) $resep['jumlah'] . ').';
            } else {
                $st = $pdo->prepare('UPDATE obat SET stok = stok - ? WHERE id = ?');
                $st->execute([(int) $resep['jumlah'], (int) $obat['id']]);

                $st = $pdo->prepare("UPDATE resep SET status = 'diserahkan' WHERE id = ?");
                $st->execute([$id]);
            }
        }

        if ($gagal === null) {
            $pdo->commit();
        } else {
            $pdo->rollBack();
        }
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    if ($gagal !== null) {
        flash('error', $gagal);
    } else {
        flash('success', 'Obat diserahkan; stok dikurangi dan status resep menjadi Diserahkan.');
    }
    header('Location: penyerahan.php');
    exit;
}

// Antrean semua baris resep berstatus 'diresepkan'.
$rows = db()->query(
    "SELECT r.*, rm.tanggal AS tanggal_rm, p.nama AS nama_pasien, d.nama AS nama_dokter,
            o.nama_obat, o.stok, o.satuan
     FROM resep r
     JOIN rekam_medis rm ON rm.id = r.rekam_medis_id
     JOIN pasien p ON p.id = rm.pasien_id
     JOIN dokter d ON d.id = rm.dokter_id
     JOIN obat o ON o.id = r.obat_id
     WHERE r.status = 'diresepkan'
     ORDER BY r.id"
)->fetchAll();

$title = 'Penyerahan Obat';
require __DIR__ . '/partials/header.php';
?>
<h1>Penyerahan Obat</h1>
<p>Antrean baris resep berstatus <span class="status status-diresepkan">Diresepkan</span>.
   Tombol Serahkan memvalidasi stok, mengurangi stok, dan menandai resep sebagai
   <span class="status status-diserahkan">Diserahkan</span>.</p>

<table>
  <tr>
    <th>ID</th><th>Rekam Medis</th><th>Tanggal</th><th>Pasien</th><th>Dokter</th>
    <th>Obat</th><th>Jumlah</th><th>Stok Saat Ini</th><th>Aturan Pakai</th><th>Aksi</th>
  </tr>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td><?= (int) $r['id'] ?></td>
    <td><a href="resep.php?rekam_medis_id=<?= (int) $r['rekam_medis_id'] ?>">#<?= (int) $r['rekam_medis_id'] ?></a></td>
    <td><?= h($r['tanggal_rm']) ?></td>
    <td><?= h($r['nama_pasien']) ?></td>
    <td><?= h($r['nama_dokter']) ?></td>
    <td><?= h($r['nama_obat']) ?></td>
    <td><?= (int) $r['jumlah'] ?> <?= h($r['satuan']) ?></td>
    <td class="<?= (int) $r['stok'] < (int) $r['jumlah'] ? 'low-stock' : '' ?>">
      <?= (int) $r['stok'] ?> <?= h($r['satuan']) ?>
      <?php if ((int) $r['stok'] < (int) $r['jumlah']): ?>(kurang)<?php endif; ?>
    </td>
    <td><?= h($r['aturan_pakai']) ?></td>
    <td>
      <form method="post" action="penyerahan.php" class="inline-form"
            onsubmit="return confirm('Serahkan obat ini? Stok akan dikurangi.');">
        <input type="hidden" name="action" value="serahkan">
        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
        <button type="submit">Serahkan</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?>
  <tr><td colspan="10">Tidak ada resep yang menunggu penyerahan.</td></tr>
  <?php endif; ?>
</table>
<?php require __DIR__ . '/partials/footer.php'; ?>
