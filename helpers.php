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

/** User yang sedang login (id, name, email, role, dokter_id) atau null. */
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

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

function is_dokter(): bool
{
    return (current_user()['role'] ?? '') === 'dokter';
}

function is_apoteker(): bool
{
    return (current_user()['role'] ?? '') === 'apoteker';
}

function is_kasir(): bool
{
    return (current_user()['role'] ?? '') === 'kasir';
}

/** Hentikan request dengan halaman 403 sederhana. */
function forbid(string $msg = 'Anda tidak memiliki akses ke halaman ini.'): void
{
    http_response_code(403);
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8">'
        . '<title>403 - SIRS</title><link rel="stylesheet" href="css/style.css">'
        . '</head><body><main class="container" style="margin-top:24px">'
        . '<h1>403 &mdash; Akses Ditolak</h1><p>' . h($msg) . '</p>'
        . '<p><a href="index.php">&larr; Kembali ke dashboard</a></p>'
        . '</main></body></html>';
    exit;
}

/**
 * Hanya izinkan role tertentu, mis. require_role('dokter', 'kasir').
 * Admin adalah superuser: selalu lolos semua pemeriksaan.
 */
function require_role(string ...$roles): array
{
    $u = require_login();
    if ($u['role'] !== 'admin' && !in_array($u['role'], $roles, true)) {
        forbid();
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

/** Label role pengguna. */
function role_label(string $role): string
{
    return [
        'admin'    => 'Administrator',
        'dokter'   => 'Dokter',
        'apoteker' => 'Apoteker',
        'kasir'    => 'Kasir',
    ][$role] ?? $role;
}

/** Label status baris resep. */
function status_resep_label(string $status): string
{
    return $status === 'diserahkan' ? 'Diserahkan' : 'Diresepkan';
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
