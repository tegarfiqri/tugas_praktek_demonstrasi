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

## Akun & role

| Email            | Password    | Role     | Keterangan                              |
|------------------|-------------|----------|-----------------------------------------|
| admin@rs.test    | admin123    | admin    | Superuser: lolos semua pemeriksaan role |
| dokter@rs.test   | dokter123   | dokter   | Tertaut ke dokter #1 (dr. Rina Kartika) |
| apoteker@rs.test | apoteker123 | apoteker |                                         |
| kasir@rs.test    | kasir123    | kasir    |                                         |

Tidak ada registrasi publik — akun dikelola admin lewat menu **Pengguna**
(`users.php`): role, tautan akun dokter ke data master dokter (hanya untuk
role dokter), password opsional saat edit (kosongkan jika tidak diganti),
dan admin tidak dapat menghapus akunnya sendiri.

## Matriks hak akses

| Modul           | admin | dokter                  | apoteker | kasir          |
|-----------------|-------|-------------------------|----------|----------------|
| Pengguna        | CRUD  | -                       | -        | -              |
| Pasien          | CRUD  | lihat + tambah          | lihat    | lihat + tambah |
| Master dokter   | CRUD  | lihat                   | -        | -              |
| Obat            | CRUD  | lihat                   | CRUD     | -              |
| Rekam medis     | CRUD  | CRUD miliknya sendiri   | lihat    | lihat          |
| Resep (baris)   | kelola| kelola pada RM miliknya | lihat    | lihat          |
| Penyerahan obat | ya    | -                       | ya       | -              |
| Pembayaran      | ya    | -                       | -        | ya             |
| Lap. pasien     | ya    | ya                      | -        | -              |
| Lap. obat       | ya    | -                       | ya       | -              |
| Lap. pembayaran | ya    | -                       | -        | ya             |

Akses di luar matriks menghasilkan halaman 403. Admin adalah superuser dan
selalu lolos semua pemeriksaan role.

## Alur resep dua tahap (peresepan vs penyerahan)

1. Dokter (pada rekam medis miliknya) atau admin menambah baris resep —
   status `diresepkan`, **stok tidak berubah**, tetapi total tagihan langsung
   dihitung ulang (penagihan terjadi saat peresepan). Jika jumlah melebihi
   stok saat ini, muncul peringatan (tidak diblokir).
2. Apoteker (atau admin) membuka halaman **Penyerahan Obat** (`penyerahan.php`)
   berisi antrean semua baris `diresepkan`, lalu menekan **Serahkan**: stok
   divalidasi dan dikurangi dalam satu transaksi DB, status menjadi
   `diserahkan`. Stok kurang → ditolak dengan pesan error, tidak ada perubahan.
3. Baris `diresepkan` boleh dihapus dokter (RM sendiri) / admin tanpa efek
   stok; baris `diserahkan` hanya boleh dihapus admin dan stoknya dikembalikan.

## Fitur

- **Dashboard** (kartu dan menu menyesuaikan role): jumlah pasien/dokter/
  obat/rekam medis, resep menunggu penyerahan, pembayaran belum lunas, dan
  daftar peringatan stok obat menipis (stok < 10).
- **Master data**: CRUD + pencarian untuk Pasien, Dokter, dan Obat
  (hak per role sesuai matriks di atas).
- **Rekam Medis**: CRUD; saat rekam medis dibuat, tagihan pembayaran
  otomatis dibuat (status Belum Lunas, total awal = biaya periksa). Akun
  dokter dipaksa memakai dokter tertaut (tanpa dropdown) dan hanya bisa
  mengelola rekam medis miliknya sendiri.
- **Resep dua tahap**: dokter/admin meresepkan (status Diresepkan, stok belum
  berubah, total tagihan langsung dihitung ulang); apoteker/admin menyerahkan
  lewat halaman Penyerahan Obat (validasi + pengurangan stok dalam transaksi
  DB, status menjadi Diserahkan).
- **Pembayaran** (kasir/admin): daftar tagihan (join pasien), filter tanggal,
  ubah status Lunas / Belum Lunas per baris.
- **Laporan** (dengan tombol Cetak / `window.print()`):
  - Laporan Pasien
  - Laporan Stok Obat (flag stok menipis + total nilai persediaan)
  - Laporan Pembayaran (filter rentang tanggal, subtotal lunas/belum lunas,
    total keseluruhan)

