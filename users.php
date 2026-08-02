<?php
require_once __DIR__ . '/helpers.php';
// Manajemen pengguna: hanya admin.
$me = require_role();

$validRoles = ['admin', 'dokter', 'apoteker', 'kasir'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'update') {
        $id       = (int) ($_POST['id'] ?? 0);
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role     = $_POST['role'] ?? '';
        $dokterId = (int) ($_POST['dokter_id'] ?? 0);

        // Tautan ke master dokter hanya berlaku untuk role dokter.
        if ($role !== 'dokter' || $dokterId <= 0) {
            $dokterId = null;
        }

        // Email harus unik (kecuali milik user yang sedang diedit).
        $st = db()->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?');
        $st->execute([$email, $id]);
        $emailDipakai = (int) $st->fetchColumn() > 0;

        if ($name === '' || $email === '' || !in_array($role, $validRoles, true)) {
            flash('error', 'Nama, email, dan role wajib diisi dengan benar.');
        } elseif ($emailDipakai) {
            flash('error', 'Email sudah dipakai pengguna lain.');
        } elseif ($action === 'add' && strlen($password) < 6) {
            flash('error', 'Password wajib diisi (minimal 6 karakter).');
        } elseif ($action === 'update' && $password !== '' && strlen($password) < 6) {
            flash('error', 'Password baru minimal 6 karakter.');
        } elseif ($action === 'add') {
            $st = db()->prepare(
                'INSERT INTO users (name, email, password, role, dokter_id, created_at)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $st->execute([$name, $email, password_hash($password, PASSWORD_BCRYPT), $role, $dokterId, now()]);
            flash('success', 'Pengguna ditambahkan.');
        } else {
            if ($password === '') {
                // Password tidak diganti.
                $st = db()->prepare(
                    'UPDATE users SET name = ?, email = ?, role = ?, dokter_id = ? WHERE id = ?'
                );
                $st->execute([$name, $email, $role, $dokterId, $id]);
            } else {
                $st = db()->prepare(
                    'UPDATE users SET name = ?, email = ?, password = ?, role = ?, dokter_id = ? WHERE id = ?'
                );
                $st->execute([$name, $email, password_hash($password, PASSWORD_BCRYPT), $role, $dokterId, $id]);
            }
            flash('success', 'Pengguna diperbarui.');
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id === (int) $me['id']) {
            flash('error', 'Tidak dapat menghapus akun Anda sendiri.');
        } else {
            $st = db()->prepare('DELETE FROM users WHERE id = ?');
            $st->execute([$id]);
            flash('success', 'Pengguna dihapus.');
        }
    }
    header('Location: users.php');
    exit;
}

// Mode edit?
$editing = null;
if (isset($_GET['edit'])) {
    $st = db()->prepare('SELECT * FROM users WHERE id = ?');
    $st->execute([(int) $_GET['edit']]);
    $editing = $st->fetch() ?: null;
}

$rows = db()->query(
    'SELECT u.*, d.nama AS nama_dokter
     FROM users u LEFT JOIN dokter d ON d.id = u.dokter_id
     ORDER BY u.name'
)->fetchAll();
$daftarDokter = db()->query('SELECT id, nama, spesialis FROM dokter ORDER BY nama')->fetchAll();

$title = 'Manajemen Pengguna';
require __DIR__ . '/partials/header.php';
?>
<h1>Manajemen Pengguna</h1>

<h2><?= $editing ? 'Edit pengguna #' . (int) $editing['id'] : 'Tambah pengguna' ?></h2>
<form method="post" action="users.php" class="stacked-form">
  <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
  <?php if ($editing): ?>
    <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
  <?php endif; ?>
  <label>Nama
    <input type="text" name="name" value="<?= h($editing['name'] ?? '') ?>" required>
  </label>
  <label>Email
    <input type="email" name="email" value="<?= h($editing['email'] ?? '') ?>" required>
  </label>
  <label>Password <?= $editing ? '(kosongkan jika tidak diganti)' : '' ?>
    <input type="password" name="password" minlength="6" <?= $editing ? '' : 'required' ?>>
  </label>
  <label>Role
    <select name="role" required>
      <?php foreach ($validRoles as $role): ?>
      <option value="<?= h($role) ?>" <?= ($editing['role'] ?? '') === $role ? 'selected' : '' ?>>
        <?= h(role_label($role)) ?>
      </option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Tautan Data Dokter (hanya dipakai untuk role Dokter)
    <select name="dokter_id">
      <option value="">-- tidak tertaut --</option>
      <?php foreach ($daftarDokter as $d): ?>
      <option value="<?= (int) $d['id'] ?>"
        <?= (int) ($editing['dokter_id'] ?? 0) === (int) $d['id'] ? 'selected' : '' ?>>
        <?= h($d['nama']) ?> (<?= h($d['spesialis']) ?>)
      </option>
      <?php endforeach; ?>
    </select>
  </label>
  <button type="submit"><?= $editing ? 'Simpan Perubahan' : 'Tambah' ?></button>
  <?php if ($editing): ?><a href="users.php">Batal</a><?php endif; ?>
</form>

<h2>Daftar pengguna</h2>
<table>
  <tr><th>ID</th><th>Nama</th><th>Email</th><th>Role</th><th>Tautan Dokter</th><th>Aksi</th></tr>
  <?php foreach ($rows as $usr): ?>
  <tr>
    <td><?= (int) $usr['id'] ?></td>
    <td><?= h($usr['name']) ?></td>
    <td><?= h($usr['email']) ?></td>
    <td><?= h(role_label($usr['role'])) ?></td>
    <td><?= h($usr['nama_dokter'] ?? '-') ?></td>
    <td>
      <a href="users.php?edit=<?= (int) $usr['id'] ?>">Edit</a>
      <?php if ((int) $usr['id'] !== (int) $me['id']): ?>
      <form method="post" action="users.php" class="inline-form"
            onsubmit="return confirm('Hapus pengguna ini?');">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= (int) $usr['id'] ?>">
        <button type="submit" class="btn-danger">Hapus</button>
      </form>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
<?php require __DIR__ . '/partials/footer.php'; ?>
