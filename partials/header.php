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
        <a href="dokter.php">Dokter</a>
        <a href="obat.php">Obat</a>
        <a href="rekam-medis.php">Rekam Medis</a>
        <a href="pembayaran.php">Pembayaran</a>
        <a href="laporan-pasien.php">Lap. Pasien</a>
        <a href="laporan-obat.php">Lap. Obat</a>
        <a href="laporan-pembayaran.php">Lap. Pembayaran</a>
        <span class="nav-user">Hai, <?= h($u['name']) ?></span>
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
