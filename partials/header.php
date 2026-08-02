<?php
// Halaman dapat mengeset $title.
$title = $title ?? 'SIRS';
$u     = current_user();
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> - SIRS</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav class="topnav">
  <div class="container nav-inner">
    <a class="brand" href="index.php">SIRS</a>
    <div class="nav-links">
      <?php if ($u): ?>
        <a href="index.php">Dashboard</a>
        <a href="pasien.php">Pasien</a>
        <?php if (is_admin() || is_dokter()): ?>
          <a href="dokter.php">Dokter</a>
        <?php endif; ?>
        <?php if (is_admin() || is_apoteker() || is_dokter()): ?>
          <a href="obat.php">Obat</a>
        <?php endif; ?>
        <a href="rekam-medis.php">Rekam Medis</a>
        <?php if (is_admin() || is_apoteker()): ?>
          <a href="penyerahan.php">Penyerahan</a>
        <?php endif; ?>
        <?php if (is_admin() || is_kasir()): ?>
          <a href="pembayaran.php">Pembayaran</a>
        <?php endif; ?>
        <?php if (is_admin() || is_dokter()): ?>
          <a href="laporan-pasien.php">Lap. Pasien</a>
        <?php endif; ?>
        <?php if (is_admin() || is_apoteker()): ?>
          <a href="laporan-obat.php">Lap. Obat</a>
        <?php endif; ?>
        <?php if (is_admin() || is_kasir()): ?>
          <a href="laporan-pembayaran.php">Lap. Pembayaran</a>
        <?php endif; ?>
        <?php if (is_admin()): ?>
          <a href="users.php">Pengguna</a>
        <?php endif; ?>
        <span class="nav-user">Hai, <?= h($u['name']) ?> (<?= h(role_label($u['role'])) ?>)</span>
        <a href="logout.php">Keluar</a>
      <?php else: ?>
        <a href="login.php">Login</a>
      <?php endif; ?>
    </div>
  </div>
</nav>
<main class="container">
<?php foreach (get_flashes() as $f): ?>
  <div class="flash flash-<?= h($f['type']) ?>"><?= h($f['msg']) ?></div>
<?php endforeach; ?>
