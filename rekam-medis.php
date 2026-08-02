<?php
require_once __DIR__ . '/helpers.php';
// Semua role melihat daftar; kelola untuk dokter (miliknya sendiri) dan admin.
$u = require_role('dokter', 'apoteker', 'kasir');

/** Dokter hanya boleh mengelola rekam medis miliknya; admin bebas. */
function authorize_kelola_rm(array $u, int $rmDokterId): void
{
    if ($u['role'] === 'admin') {
        return;
    }
    if ($u['dokter_id'] === null || $rmDokterId !== $u['dokter_id']) {
        forbid('Anda hanya dapat mengelola rekam medis Anda sendiri.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = require_role('dokter'); // kelola: dokter (dan admin)
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'update') {
        $id       = (int) ($_POST['id'] ?? 0);
        $pasienId = (int) ($_POST['pasien_id'] ?? 0);
        $tanggal  = $_POST['tanggal'] ?? '';
        $keluhan  = trim($_POST['keluhan'] ?? '');
        $diagnosa = trim($_POST['diagnosa'] ?? '');
        $tindakan = trim($_POST['tindakan'] ?? '');
        $biaya    = (int) ($_POST['biaya_periksa'] ?? 0);

        // Admin memilih dokter dari dropdown; akun dokter dipaksa memakai
        // dokter yang tertaut ke akunnya (input dokter_id diabaikan).
        if ($u['role'] === 'admin') {
            $dokterId = (int) ($_POST['dokter_id'] ?? 0);
        } else {
            if ($u['dokter_id'] === null) {
                flash('error', 'Akun dokter Anda belum tertaut ke data master dokter.');
                header('Location: rekam-medis.php');
                exit;
            }
            $dokterId = $u['dokter_id'];
        }

        if ($action === 'update') {
            $st = db()->prepare('SELECT dokter_id FROM rekam_medis WHERE id = ?');
            $st->execute([$id]);
            $lama = $st->fetch();
            if (!$lama) {
                flash('error', 'Rekam medis tidak ditemukan.');
                header('Location: rekam-medis.php');
                exit;
            }
            authorize_kelola_rm($u, (int) $lama['dokter_id']);
        }

        if ($pasienId <= 0 || $dokterId <= 0 || $tanggal === '' || $keluhan === ''
            || $diagnosa === '' || $tindakan === '' || $biaya < 0) {
            flash('error', 'Semua kolom wajib diisi dengan benar.');
        } elseif ($action === 'add') {
            $st = db()->prepare(
                'INSERT INTO rekam_medis
                   (pasien_id, dokter_id, tanggal, keluhan, diagnosa, tindakan, biaya_periksa, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $st->execute([$pasienId, $dokterId, $tanggal, $keluhan, $diagnosa, $tindakan, $biaya, now()]);
            $rmId = (int) db()->lastInsertId();

            // Pembayaran otomatis dibuat (belum lunas, total awal = biaya periksa).
            $st = db()->prepare(
                "INSERT INTO pembayaran (rekam_medis_id, tanggal, total, status, created_at)
                 VALUES (?, ?, ?, 'belum_lunas', ?)"
            );
            $st->execute([$rmId, $tanggal, $biaya, now()]);
            flash('success', 'Rekam medis ditambahkan; tagihan pembayaran otomatis dibuat.');
        } else {
            $st = db()->prepare(
                'UPDATE rekam_medis SET pasien_id = ?, dokter_id = ?, tanggal = ?,
                        keluhan = ?, diagnosa = ?, tindakan = ?, biaya_periksa = ?
                 WHERE id = ?'
            );
            $st->execute([$pasienId, $dokterId, $tanggal, $keluhan, $diagnosa, $tindakan, $biaya, $id]);
            recompute_pembayaran($id);
            flash('success', 'Rekam medis diperbarui; total pembayaran dihitung ulang.');
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $st = db()->prepare('SELECT dokter_id FROM rekam_medis WHERE id = ?');
        $st->execute([$id]);
        $rm = $st->fetch();
        if (!$rm) {
            flash('error', 'Rekam medis tidak ditemukan.');
            header('Location: rekam-medis.php');
            exit;
        }
        authorize_kelola_rm($u, (int) $rm['dokter_id']);

        $st = db()->prepare('SELECT COUNT(*) FROM resep WHERE rekam_medis_id = ?');
        $st->execute([$id]);
        if ((int) $st->fetchColumn() > 0) {
            flash('error', 'Tidak dapat menghapus: rekam medis ini masih memiliki resep. Hapus resepnya dulu.');
        } else {
            $st = db()->prepare('DELETE FROM pembayaran WHERE rekam_medis_id = ?');
            $st->execute([$id]);
            $st = db()->prepare('DELETE FROM rekam_medis WHERE id = ?');
            $st->execute([$id]);
            flash('success', 'Rekam medis (beserta tagihannya) dihapus.');
        }
    }
    header('Location: rekam-medis.php');
    exit;
}

// Mode edit? (dokter miliknya sendiri / admin)
$editing = null;
if (isset($_GET['edit'])) {
    $u = require_role('dokter');
    $st = db()->prepare('SELECT * FROM rekam_medis WHERE id = ?');
    $st->execute([(int) $_GET['edit']]);
    $editing = $st->fetch() ?: null;
    if ($editing) {
        authorize_kelola_rm($u, (int) $editing['dokter_id']);
    }
}

$daftarPasien = db()->query('SELECT id, nama FROM pasien ORDER BY nama')->fetchAll();
$daftarDokter = db()->query('SELECT id, nama, spesialis FROM dokter ORDER BY nama')->fetchAll();

// Nama dokter tertaut (untuk form akun dokter).
$namaDokterSendiri = '(akun belum tertaut ke dokter)';
if (is_dokter() && $u['dokter_id'] !== null) {
    foreach ($daftarDokter as $d) {
        if ((int) $d['id'] === $u['dokter_id']) {
            $namaDokterSendiri = $d['nama'];
            break;
        }
    }
}

// Pencarian
$q = trim($_GET['q'] ?? '');
$sql = 'SELECT rm.*, p.nama AS nama_pasien, d.nama AS nama_dokter
        FROM rekam_medis rm
        JOIN pasien p ON p.id = rm.pasien_id
        JOIN dokter d ON d.id = rm.dokter_id';
if ($q !== '') {
    $st = db()->prepare($sql . ' WHERE p.nama LIKE ? OR d.nama LIKE ? OR rm.diagnosa LIKE ?
                                 ORDER BY rm.tanggal DESC, rm.id DESC');
    $like = '%' . $q . '%';
    $st->execute([$like, $like, $like]);
    $rows = $st->fetchAll();
} else {
    $rows = db()->query($sql . ' ORDER BY rm.tanggal DESC, rm.id DESC')->fetchAll();
}

$title = 'Rekam Medis';
require __DIR__ . '/partials/header.php';
?>
<h1>Transaksi Rekam Medis</h1>

<?php if (is_admin() || is_dokter()): ?>
<h2><?= $editing ? 'Edit rekam medis #' . (int) $editing['id'] : 'Tambah rekam medis' ?></h2>
<form method="post" action="rekam-medis.php" class="stacked-form">
  <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
  <?php if ($editing): ?>
    <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
  <?php endif; ?>
  <label>Pasien
    <select name="pasien_id" required>
      <option value="">-- pilih pasien --</option>
      <?php foreach ($daftarPasien as $p): ?>
      <option value="<?= (int) $p['id'] ?>"
        <?= (int) ($editing['pasien_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>>
        <?= h($p['nama']) ?>
      </option>
      <?php endforeach; ?>
    </select>
  </label>
  <?php if (is_admin()): ?>
  <label>Dokter
    <select name="dokter_id" required>
      <option value="">-- pilih dokter --</option>
      <?php foreach ($daftarDokter as $d): ?>
      <option value="<?= (int) $d['id'] ?>"
        <?= (int) ($editing['dokter_id'] ?? 0) === (int) $d['id'] ? 'selected' : '' ?>>
        <?= h($d['nama']) ?> (<?= h($d['spesialis']) ?>)
      </option>
      <?php endforeach; ?>
    </select>
  </label>
  <?php else: ?>
  <label>Dokter
    <input type="text" value="<?= h($namaDokterSendiri) ?>" disabled>
  </label>
  <?php endif; ?>
  <label>Tanggal
    <input type="date" name="tanggal" value="<?= h($editing['tanggal'] ?? date('Y-m-d')) ?>" required>
  </label>
  <label>Keluhan
    <textarea name="keluhan" rows="2" required><?= h($editing['keluhan'] ?? '') ?></textarea>
  </label>
  <label>Diagnosa
    <textarea name="diagnosa" rows="2" required><?= h($editing['diagnosa'] ?? '') ?></textarea>
  </label>
  <label>Tindakan
    <textarea name="tindakan" rows="2" required><?= h($editing['tindakan'] ?? '') ?></textarea>
  </label>
  <label>Biaya Periksa (Rp)
    <input type="number" name="biaya_periksa" min="0" value="<?= h($editing['biaya_periksa'] ?? '') ?>" required>
  </label>
  <button type="submit"><?= $editing ? 'Simpan Perubahan' : 'Tambah' ?></button>
  <?php if ($editing): ?><a href="rekam-medis.php">Batal</a><?php endif; ?>
</form>
<?php endif; ?>

<h2>Daftar rekam medis</h2>
<form method="get" action="rekam-medis.php" class="search-form">
  <input type="text" name="q" value="<?= h($q) ?>" placeholder="Cari pasien / dokter / diagnosa">
  <button type="submit">Cari</button>
  <?php if ($q !== ''): ?><a href="rekam-medis.php">Reset</a><?php endif; ?>
</form>

<table>
  <tr>
    <th>ID</th><th>Tanggal</th><th>Pasien</th><th>Dokter</th>
    <th>Diagnosa</th><th>Biaya Periksa</th><th>Aksi</th>
  </tr>
  <?php foreach ($rows as $rm): ?>
  <tr>
    <td><?= (int) $rm['id'] ?></td>
    <td><?= h($rm['tanggal']) ?></td>
    <td><?= h($rm['nama_pasien']) ?></td>
    <td><?= h($rm['nama_dokter']) ?></td>
    <td><?= h($rm['diagnosa']) ?></td>
    <td><?= h(rupiah($rm['biaya_periksa'])) ?></td>
    <td>
      <a href="resep.php?rekam_medis_id=<?= (int) $rm['id'] ?>">Resep</a>
      <?php if (is_admin() || (is_dokter() && $u['dokter_id'] === (int) $rm['dokter_id'])): ?>
      <a href="rekam-medis.php?edit=<?= (int) $rm['id'] ?>">Edit</a>
      <form method="post" action="rekam-medis.php" class="inline-form"
            onsubmit="return confirm('Hapus rekam medis ini beserta tagihannya?');">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= (int) $rm['id'] ?>">
        <button type="submit" class="btn-danger">Hapus</button>
      </form>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?>
  <tr><td colspan="7">Tidak ada rekam medis.</td></tr>
  <?php endif; ?>
</table>
<?php require __DIR__ . '/partials/footer.php'; ?>
