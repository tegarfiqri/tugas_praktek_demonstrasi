<?php
require_once __DIR__ . '/helpers.php';
// Apoteker (dan admin) kelola penuh; dokter hanya melihat; kasir tidak ada akses.
require_role('apoteker', 'dokter');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role('apoteker');
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'update') {
        $id     = (int) ($_POST['id'] ?? 0);
        $nama   = trim($_POST['nama_obat'] ?? '');
        $harga  = (int) ($_POST['harga'] ?? 0);
        $stok   = (int) ($_POST['stok'] ?? 0);
        $satuan = trim($_POST['satuan'] ?? '');

        if ($nama === '' || $satuan === '' || $harga < 0 || $stok < 0) {
            flash('error', 'Semua kolom wajib diisi dengan benar (harga/stok tidak boleh negatif).');
        } elseif ($action === 'add') {
            $st = db()->prepare(
                'INSERT INTO obat (nama_obat, harga, stok, satuan, created_at) VALUES (?, ?, ?, ?, ?)'
            );
            $st->execute([$nama, $harga, $stok, $satuan, now()]);
            flash('success', 'Data obat ditambahkan.');
        } else {
            $st = db()->prepare(
                'UPDATE obat SET nama_obat = ?, harga = ?, stok = ?, satuan = ? WHERE id = ?'
            );
            $st->execute([$nama, $harga, $stok, $satuan, $id]);
            flash('success', 'Data obat diperbarui.');
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $st = db()->prepare('SELECT COUNT(*) FROM resep WHERE obat_id = ?');
        $st->execute([$id]);
        if ((int) $st->fetchColumn() > 0) {
            flash('error', 'Tidak dapat menghapus: obat ini masih dipakai pada resep.');
        } else {
            $st = db()->prepare('DELETE FROM obat WHERE id = ?');
            $st->execute([$id]);
            flash('success', 'Data obat dihapus.');
        }
    }
    header('Location: obat.php');
    exit;
}

// Mode edit? (apoteker/admin)
$editing = null;
if (isset($_GET['edit'])) {
    require_role('apoteker');
    $st = db()->prepare('SELECT * FROM obat WHERE id = ?');
    $st->execute([(int) $_GET['edit']]);
    $editing = $st->fetch() ?: null;
}

// Pencarian
$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $st = db()->prepare('SELECT * FROM obat WHERE nama_obat LIKE ? ORDER BY nama_obat');
    $st->execute(['%' . $q . '%']);
    $rows = $st->fetchAll();
} else {
    $rows = db()->query('SELECT * FROM obat ORDER BY nama_obat')->fetchAll();
}

$title = 'Data Obat';
require __DIR__ . '/partials/header.php';
?>
<h1>Data Obat</h1>

<?php if (is_admin() || is_apoteker()): ?>
<h2><?= $editing ? 'Edit obat #' . (int) $editing['id'] : 'Tambah obat' ?></h2>
<form method="post" action="obat.php" class="stacked-form">
  <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
  <?php if ($editing): ?>
    <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
  <?php endif; ?>
  <label>Nama Obat
    <input type="text" name="nama_obat" value="<?= h($editing['nama_obat'] ?? '') ?>" required>
  </label>
  <label>Harga (Rp)
    <input type="number" name="harga" min="0" value="<?= h($editing['harga'] ?? '') ?>" required>
  </label>
  <label>Stok
    <input type="number" name="stok" min="0" value="<?= h($editing['stok'] ?? '') ?>" required>
  </label>
  <label>Satuan
    <input type="text" name="satuan" maxlength="20" value="<?= h($editing['satuan'] ?? '') ?>"
           placeholder="mis. tablet, botol, strip" required>
  </label>
  <button type="submit"><?= $editing ? 'Simpan Perubahan' : 'Tambah' ?></button>
  <?php if ($editing): ?><a href="obat.php">Batal</a><?php endif; ?>
</form>
<?php endif; ?>

<h2>Daftar obat</h2>
<form method="get" action="obat.php" class="search-form">
  <input type="text" name="q" value="<?= h($q) ?>" placeholder="Cari nama obat">
  <button type="submit">Cari</button>
  <?php if ($q !== ''): ?><a href="obat.php">Reset</a><?php endif; ?>
</form>

<table>
  <tr><th>ID</th><th>Nama Obat</th><th>Harga</th><th>Stok</th><th>Satuan</th><?php if (is_admin() || is_apoteker()): ?><th>Aksi</th><?php endif; ?></tr>
  <?php foreach ($rows as $o): ?>
  <tr>
    <td><?= (int) $o['id'] ?></td>
    <td><?= h($o['nama_obat']) ?></td>
    <td><?= h(rupiah($o['harga'])) ?></td>
    <td class="<?= (int) $o['stok'] < 10 ? 'low-stock' : '' ?>"><?= (int) $o['stok'] ?></td>
    <td><?= h($o['satuan']) ?></td>
    <?php if (is_admin() || is_apoteker()): ?>
    <td>
      <a href="obat.php?edit=<?= (int) $o['id'] ?>">Edit</a>
      <form method="post" action="obat.php" class="inline-form"
            onsubmit="return confirm('Hapus obat ini?');">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
        <button type="submit" class="btn-danger">Hapus</button>
      </form>
    </td>
    <?php endif; ?>
  </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?>
  <tr><td colspan="6">Tidak ada data obat.</td></tr>
  <?php endif; ?>
</table>
<?php require __DIR__ . '/partials/footer.php'; ?>
