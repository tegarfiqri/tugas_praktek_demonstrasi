<?php
require_once __DIR__ . '/helpers.php';
// Pembayaran: kasir (dan admin).
require_role('kasir');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'status') {
        $id     = (int) ($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';
        if (!in_array($status, ['lunas', 'belum_lunas'], true)) {
            flash('error', 'Status tidak valid.');
        } else {
            $st = db()->prepare('UPDATE pembayaran SET status = ? WHERE id = ?');
            $st->execute([$status, $id]);
            flash('success', 'Status pembayaran diubah menjadi ' . status_bayar_label($status) . '.');
        }
    }
    $redir = 'pembayaran.php';
    if (($_POST['tanggal_filter'] ?? '') !== '') {
        $redir .= '?tanggal=' . urlencode($_POST['tanggal_filter']);
    }
    header('Location: ' . $redir);
    exit;
}

// Filter tanggal
$tanggal = trim($_GET['tanggal'] ?? '');
$sql = 'SELECT b.*, rm.tanggal AS tanggal_periksa, p.nama AS nama_pasien
        FROM pembayaran b
        JOIN rekam_medis rm ON rm.id = b.rekam_medis_id
        JOIN pasien p ON p.id = rm.pasien_id';
if ($tanggal !== '') {
    $st = db()->prepare($sql . ' WHERE b.tanggal = ? ORDER BY b.tanggal DESC, b.id DESC');
    $st->execute([$tanggal]);
    $rows = $st->fetchAll();
} else {
    $rows = db()->query($sql . ' ORDER BY b.tanggal DESC, b.id DESC')->fetchAll();
}

$title = 'Pembayaran';
require __DIR__ . '/partials/header.php';
?>
<h1>Pembayaran</h1>

<form method="get" action="pembayaran.php" class="search-form">
  <label>Tanggal:
    <input type="date" name="tanggal" value="<?= h($tanggal) ?>">
  </label>
  <button type="submit">Filter</button>
  <?php if ($tanggal !== ''): ?><a href="pembayaran.php">Reset</a><?php endif; ?>
</form>

<table>
  <tr>
    <th>ID</th><th>Rekam Medis</th><th>Pasien</th><th>Tanggal</th>
    <th>Total</th><th>Status</th><th>Ubah Status</th>
  </tr>
  <?php foreach ($rows as $b): ?>
  <tr>
    <td><?= (int) $b['id'] ?></td>
    <td>
      <a href="resep.php?rekam_medis_id=<?= (int) $b['rekam_medis_id'] ?>">
        #<?= (int) $b['rekam_medis_id'] ?>
      </a>
    </td>
    <td><?= h($b['nama_pasien']) ?></td>
    <td><?= h($b['tanggal']) ?></td>
    <td><?= h(rupiah($b['total'])) ?></td>
    <td>
      <span class="status status-<?= h($b['status']) ?>">
        <?= h(status_bayar_label($b['status'])) ?>
      </span>
    </td>
    <td>
      <form method="post" action="pembayaran.php" class="inline-form">
        <input type="hidden" name="action" value="status">
        <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
        <input type="hidden" name="tanggal_filter" value="<?= h($tanggal) ?>">
        <select name="status">
          <option value="belum_lunas" <?= $b['status'] === 'belum_lunas' ? 'selected' : '' ?>>Belum Lunas</option>
          <option value="lunas" <?= $b['status'] === 'lunas' ? 'selected' : '' ?>>Lunas</option>
        </select>
        <button type="submit">Simpan</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?>
  <tr><td colspan="7">Tidak ada data pembayaran.</td></tr>
  <?php endif; ?>
</table>
<?php require __DIR__ . '/partials/footer.php'; ?>
