# SIRS — Sistem Informasi Rumah Sakit (Plain PHP)

Aplikasi web sederhana untuk mengelola data rumah sakit (pasien, dokter, obat,
rekam medis, resep, pembayaran, dan laporan). Dibuat dengan PHP polos (tanpa
framework) + MySQL, sebagai latihan skema sertifikasi Junior Web Programmer.

## Running System saat test
- Valet (Dari Laravel)
- Adminer (Mengelola Data)

## Kebutuhan

- PHP 8.x (dengan ekstensi PDO MySQL)
- MySQL 8.x

## Instalasi

1. Gunakan Valet untuk running aplikasi. Guide: https://laravel.com/docs/13.x/valet.
  aplikasi tidak menggunakan framework laravel. hanya valet service untuk mempermudah local hosting saat ujian
2. Akses database menggunakan adminer.

## Akun

| Peran | Email         | Password |
|-------|---------------|----------|
| Admin | admin@rs.test | admin123 |

Tidak ada registrasi publik — hanya admin yang mengelola sistem.

## Fitur

- **Dashboard**: jumlah pasien/dokter/obat/rekam medis, jumlah pembayaran
  belum lunas, dan daftar peringatan stok obat menipis (stok < 10).
- **Master data**: CRUD + pencarian untuk Pasien, Dokter, dan Obat.
- **Rekam Medis**: CRUD; saat rekam medis dibuat, tagihan pembayaran
  otomatis dibuat (status Belum Lunas, total awal = biaya periksa).
- **Resep**: tambah/hapus baris resep per rekam medis; stok obat divalidasi
  dan dikurangi saat resep ditambah, dikembalikan saat dihapus; total
  pembayaran dihitung ulang otomatis (biaya periksa + jumlah x harga obat).
- **Pembayaran**: daftar tagihan (join pasien), filter tanggal, ubah status
  Lunas / Belum Lunas per baris.
- **Laporan** (dengan tombol Cetak / `window.print()`):
  - Laporan Pasien
  - Laporan Stok Obat (flag stok menipis + total nilai persediaan)
  - Laporan Pembayaran (filter rentang tanggal, subtotal lunas/belum lunas,
    total keseluruhan)

