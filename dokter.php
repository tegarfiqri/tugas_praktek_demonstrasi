<?php
require_once __DIR__ . '/helpers.php';
// Dokter bisa melihat; kelola (tambah/edit/hapus) hanya admin.
require_role('dokter');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role(); // hanya admin
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'update') {
        $id        = (int) ($_POST['id'] ?? 0);
        $nama      = trim($_POST['nama'] ?? '');
        $spesialis = trim($_POST['spesialis'] ?? '');
        $telepon   = trim($_POST['telepon'] ?? '');

        if ($nama === '' || $spesialis === '' || $telepon === '') {
            flash('error', 'Semua kolom wajib diisi.');
        } elseif ($action === 'add') {
            $st = db()->prepare(
                'INSERT INTO dokter (nama, spesialis, telepon, created_at) VALUES (?, ?, ?, ?)'
            );
            $st->execute([$nama, $spesialis, $telepon, now()]);
            flash('success', 'Data dokter ditambahkan.');
        } else {
            $st = db()->prepare(
                'UPDATE dokter SET nama = ?, spesialis = ?, telepon = ? WHERE id = ?'
            );
            $st->execute([$nama, $spesialis, $telepon, $id]);
            flash('success', 'Data dokter diperbarui.');
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $st = db()->prepare('SELECT COUNT(*) FROM rekam_medis WHERE dokter_id = ?');
        $st->execute([$id]);
        if ((int) $st->fetchColumn() > 0) {
            flash('error', 'Tidak dapat menghapus: dokter ini masih memiliki rekam medis.');
        } else {
            $st = db()->prepare('DELETE FROM dokter WHERE id = ?');
            $st->execute([$id]);
            flash('success', 'Data dokter dihapus.');
        }
    }
    header('Location: dokter.php');
    exit;
}

// Mode edit? (hanya admin)
$editing = null;
if (isset($_GET['edit'])) {
    require_role(); // hanya admin
    $st = db()->prepare('SELECT * FROM dokter WHERE id = ?');
    $st->execute([(int) $_GET['edit']]);
    $editing = $st->fetch() ?: null;
}

// Pencarian
$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $st = db()->prepare(
        'SELECT * FROM dokter WHERE nama LIKE ? OR spesialis LIKE ? ORDER BY nama'
    );
    $like = '%' . $q . '%';
    $st->execute([$like, $like]);
    $rows = $st->fetchAll();
} else {
    $rows = db()->query('SELECT * FROM dokter ORDER BY nama')->fetchAll();
}

$title = 'Data Dokter';
require __DIR__ . '/partials/header.php';
?>
<h1>Data Dokter</h1>

<?php if (is_admin()): ?>
<h2><?= $editing ? 'Edit dokter #' . (int) $editing['id'] : 'Tambah dokter' ?></h2>
<form method="post" action="dokter.php" class="stacked-form">
  <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
  <?php if ($editing): ?>
    <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
  <?php endif; ?>
  <label>Nama
    <input type="text" name="nama" value="<?= h($editing['nama'] ?? '') ?>" required>
  </label>
  <label>Spesialis
    <input type="text" name="spesialis" value="<?= h($editing['spesialis'] ?? '') ?>"
           placeholder="mis. Umum, Anak, Penyakit Dalam" required>
  </label>
  <label>Telepon
    <input type="text" name="telepon" maxlength="15" value="<?= h($editing['telepon'] ?? '') ?>" required>
  </label>
  <button type="submit"><?= $editing ? 'Simpan Perubahan' : 'Tambah' ?></button>
  <?php if ($editing): ?><a href="dokter.php">Batal</a><?php endif; ?>
</form>
<?php endif; ?>

<h2>Daftar dokter</h2>
<form method="get" action="dokter.php" class="search-form">
  <input type="text" name="q" value="<?= h($q) ?>" placeholder="Cari nama / spesialis">
  <button type="submit">Cari</button>
  <?php if ($q !== ''): ?><a href="dokter.php">Reset</a><?php endif; ?>
</form>

<table>
  <tr><th>ID</th><th>Nama</th><th>Spesialis</th><th>Telepon</th><?php if (is_admin()): ?><th>Aksi</th><?php endif; ?></tr>
  <?php foreach ($rows as $d): ?>
  <tr>
    <td><?= (int) $d['id'] ?></td>
    <td><?= h($d['nama']) ?></td>
    <td><?= h($d['spesialis']) ?></td>
    <td><?= h($d['telepon']) ?></td>
    <?php if (is_admin()): ?>
    <td>
      <a href="dokter.php?edit=<?= (int) $d['id'] ?>">Edit</a>
      <form method="post" action="dokter.php" class="inline-form"
            onsubmit="return confirm('Hapus dokter ini?');">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
        <button type="submit" class="btn-danger">Hapus</button>
      </form>
    </td>
    <?php endif; ?>
  </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?>
  <tr><td colspan="5">Tidak ada data dokter.</td></tr>
  <?php endif; ?>
</table>
<?php require __DIR__ . '/partials/footer.php'; ?>
