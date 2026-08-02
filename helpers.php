<?php
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Escape nilai agar aman ditampilkan sebagai HTML. */
function h($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/** User yang sedang login (id, name, email) atau null. */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/** Wajib login; jika belum, redirect ke halaman login. */
function require_login(string $loginUrl = 'login.php'): array
{
    $u = current_user();
    if ($u === null) {
        flash('error', 'Silakan login terlebih dahulu.');
        header('Location: ' . $loginUrl);
        exit;
    }
    return $u;
}

/** Antrekan flash message ($type: success|error). */
function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

/** Ambil (dan hapus) semua flash message yang antre. */
function get_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/** Format angka sebagai rupiah, mis. 150000 -> "Rp 150.000". */
function rupiah($n): string
{
    return 'Rp ' . number_format((int) $n, 0, ',', '.');
}

/** String tanggal-waktu sekarang, dikirim ke SQL sebagai parameter. */
function now(): string
{
    return date('Y-m-d H:i:s');
}

/** Label jenis kelamin. */
function jk_label(string $jk): string
{
    return $jk === 'L' ? 'Laki-laki' : 'Perempuan';
}

/** Label status pembayaran. */
function status_bayar_label(string $status): string
{
    return $status === 'lunas' ? 'Lunas' : 'Belum Lunas';
}

/**
 * Hitung ulang total pembayaran sebuah rekam medis:
 * total = biaya_periksa + SUM(resep.jumlah * obat.harga).
 */
function recompute_pembayaran(int $rekamMedisId): void
{
    $st = db()->prepare('SELECT biaya_periksa FROM rekam_medis WHERE id = ?');
    $st->execute([$rekamMedisId]);
    $biaya = $st->fetchColumn();
    if ($biaya === false) {
        return;
    }
    $st = db()->prepare(
        'SELECT COALESCE(SUM(r.jumlah * o.harga), 0)
         FROM resep r JOIN obat o ON o.id = r.obat_id
         WHERE r.rekam_medis_id = ?'
    );
    $st->execute([$rekamMedisId]);
    $obatTotal = (int) $st->fetchColumn();

    $st = db()->prepare('UPDATE pembayaran SET total = ? WHERE rekam_medis_id = ?');
    $st->execute([(int) $biaya + $obatTotal, $rekamMedisId]);
}
