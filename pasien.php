<?php
require_once __DIR__ . '/helpers.php';
// Semua role bisa melihat; tambah untuk dokter+kasir (dan admin);
// edit/hapus hanya admin — dijaga per aksi di bawah.
require_role('dokter', 'apoteker', 'kasir');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'update') {
        if ($action === 'add') {
            require_role('dokter', 'kasir');
        } else {
            require_role(); // hanya admin
        }
        $id      = (int) ($_POST['id'] ?? 0);
        $nama    = trim($_POST['nama'] ?? '');
        $jk      = $_POST['jenis_kelamin'] ?? '';
        $lahir   = $_POST['tanggal_lahir'] ?? '';
        $alamat  = trim($_POST['alamat'] ?? '');
        $telepon = trim($_POST['telepon'] ?? '');

        if ($nama === '' || $alamat === '' || $telepon === '' || $lahir === ''
            || !in_array($jk, ['L', 'P'], true)) {
            flash('error', 'Semua kolom wajib diisi dengan benar.');
        } elseif ($action === 'add') {
            $st = db()->prepare(
                'INSERT INTO pasien (nama, jenis_kelamin, tanggal_lahir, alamat, telepon, created_at)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $st->execute([$nama, $jk, $lahir, $alamat, $telepon, now()]);
            flash('success', 'Data pasien ditambahkan.');
        } else {
            $st = db()->prepare(
                'UPDATE pasien SET nama = ?, jenis_kelamin = ?, tanggal_lahir = ?,
                        alamat = ?, telepon = ? WHERE id = ?'
            );
            $st->execute([$nama, $jk, $lahir, $alamat, $telepon, $id]);
            flash('success', 'Data pasien diperbarui.');
        }
    } elseif ($action === 'delete') {
        require_role(); // hanya admin
        $id = (int) ($_POST['id'] ?? 0);
        $st = db()->prepare('SELECT COUNT(*) FROM rekam_medis WHERE pasien_id = ?');
        $st->execute([$id]);
        if ((int) $st->fetchColumn() > 0) {
            flash('error', 'Tidak dapat menghapus: pasien ini masih memiliki rekam medis.');
        } else {
            $st = db()->prepare('DELETE FROM pasien WHERE id = ?');
            $st->execute([$id]);
            flash('success', 'Data pasien dihapus.');
        }
    }
    header('Location: pasien.php');
    exit;
}

// Mode edit? (hanya admin)
$editing = null;
if (isset($_GET['edit'])) {
    require_role(); // hanya admin
    $st = db()->prepare('SELECT * FROM pasien WHERE id = ?');
    $st->execute([(int) $_GET['edit']]);
    $editing = $st->fetch() ?: null;
}

// Pencarian
$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $st = db()->prepare(
        'SELECT * FROM pasien
         WHERE nama LIKE ? OR alamat LIKE ? OR telepon LIKE ?
         ORDER BY nama'
    );
    $like = '%' . $q . '%';
    $st->execute([$like, $like, $like]);
    $rows = $st->fetchAll();
} else {
    $rows = db()->query('SELECT * FROM pasien ORDER BY nama')->fetchAll();
}

$title = 'Data Pasien';
require __DIR__ . '/partials/header.php';
?>
<h1>Data Pasien</h1>

<?php if (is_admin() || is_dokter() || is_kasir()): ?>
<h2><?= $editing ? 'Edit pasien #' . (int) $editing['id'] : 'Tambah pasien' ?></h2>
<form method="post" action="pasien.php" class="stacked-form">
  <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
  <?php if ($editing): ?>
    <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
  <?php endif; ?>
  <label>Nama
    <input type="text" name="nama" value="<?= h($editing['nama'] ?? '') ?>" required>
  </label>
  <label>Jenis Kelamin
    <select name="jenis_kelamin" required>
      <option value="L" <?= ($editing['jenis_kelamin'] ?? '') === 'L' ? 'selected' : '' ?>>Laki-laki</option>
      <option value="P" <?= ($editing['jenis_kelamin'] ?? '') === 'P' ? 'selected' : '' ?>>Perempuan</option>
    </select>
  </label>
  <label>Tanggal Lahir
    <input type="date" name="tanggal_lahir" value="<?= h($editing['tanggal_lahir'] ?? '') ?>" required>
  </label>
  <label>Alamat
    <textarea name="alamat" rows="2" required><?= h($editing['alamat'] ?? '') ?></textarea>
  </label>
  <label>Telepon
    <input type="text" name="telepon" maxlength="15" value="<?= h($editing['telepon'] ?? '') ?>" required>
  </label>
  <button type="submit"><?= $editing ? 'Simpan Perubahan' : 'Tambah' ?></button>
  <?php if ($editing): ?><a href="pasien.php">Batal</a><?php endif; ?>
</form>
<?php endif; ?>

<h2>Daftar pasien</h2>
<form method="get" action="pasien.php" class="search-form">
  <input type="text" name="q" value="<?= h($q) ?>" placeholder="Cari nama / alamat / telepon">
  <button type="submit">Cari</button>
  <?php if ($q !== ''): ?><a href="pasien.php">Reset</a><?php endif; ?>
</form>

<table>
  <tr>
    <th>ID</th><th>Nama</th><th>Jenis Kelamin</th><th>Tanggal Lahir</th>
    <th>Alamat</th><th>Telepon</th><?php if (is_admin()): ?><th>Aksi</th><?php endif; ?>
  </tr>
  <?php foreach ($rows as $p): ?>
  <tr>
    <td><?= (int) $p['id'] ?></td>
    <td><?= h($p['nama']) ?></td>
    <td><?= h(jk_label($p['jenis_kelamin'])) ?></td>
    <td><?= h($p['tanggal_lahir']) ?></td>
    <td><?= h($p['alamat']) ?></td>
    <td><?= h($p['telepon']) ?></td>
    <?php if (is_admin()): ?>
    <td>
      <a href="pasien.php?edit=<?= (int) $p['id'] ?>">Edit</a>
      <form method="post" action="pasien.php" class="inline-form"
            onsubmit="return confirm('Hapus pasien ini?');">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
        <button type="submit" class="btn-danger">Hapus</button>
      </form>
    </td>
    <?php endif; ?>
  </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?>
  <tr><td colspan="7">Tidak ada data pasien.</td></tr>
  <?php endif; ?>
</table>
<?php require __DIR__ . '/partials/footer.php'; ?>
