# Perpustakaan Digital (Laravel) — overlay kode

Isi folder ini adalah **kode aplikasi** (model, controller, route, view, seeder) yang dipasang di atas proyek Laravel baru.
Aplikasi memakai database dari `perpus.sql` apa adanya, tanpa migration.

## 1. Pasang
```bash
composer create-project laravel/laravel perpustakaan
# salin isi folder ini (app, config, database, resources, routes) ke dalam proyek, timpa bila diminta
```

## 2. Database
```bash
mysql -u root -e "CREATE DATABASE perpus CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci"
mysql -u root perpus < perpus.sql
```
**Jangan** jalankan `php artisan migrate`. Tabel sudah dibuat oleh `perpus.sql`, dan migration bawaan Laravel akan bentrok dengan tabel `users`.

## 3. `.env`
```
APP_TIMEZONE=Asia/Jakarta
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=perpus
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
```
`SESSION_DRIVER` dan `CACHE_STORE` harus `file`, karena default `database` membutuhkan tabel `sessions`/`cache` yang tidak ada di `perpus.sql`.

## 4. Daftarkan middleware role
Di `bootstrap/app.php`, ubah bagian `withMiddleware`:
```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->alias(['role' => \App\Http\Middleware\RoleMiddleware::class]);
})
```

## 5. Jalankan
```bash
php artisan storage:link
php artisan db:seed --class=PerpusSeeder   # akun & data contoh
php artisan serve
```
Login (password semuanya `password`): `admin@perpus.test`, `petugas@perpus.test`, `anggota@perpus.test`.

## Hak akses (sesuai wireframe)
| Peran | Halaman |
|---|---|
| Admin | semuanya, termasuk Pengguna dan master data (Penulis, Penerbit, Kategori, Rak) |
| Petugas | Dashboard, Anggota, Buku, Eksemplar, E-book, Peminjaman, Pengembalian, Denda |
| Anggota | Katalog buku (+ unduh e-book), Profil & riwayat |

## Aturan bisnis yang diterapkan
- Peminjaman: lama pinjam dipilih lewat tanggal mulai dan selesai (ada tombol cepat 3/7/14/30 hari, nama hari tampil otomatis; maksimal 60 hari, diatur di `config/perpus.php`).
- Eksemplar: ubah dan hapus banyak sekaligus. Centang beberapa baris, lalu klik Ubah/Hapus di salah satu baris yang tercentang (labelnya berubah jadi "Ubah (3)" / "Hapus (2)"); berlaku untuk semua yang dicentang, sedangkan baris yang tidak dicentang tetap hanya mengubah/menghapus dirinya sendiri. Setiap ubah dan hapus (satu baris maupun banyak) memunculkan pop-up konfirmasi yang merinci perubahan atau daftar yang dihapus. Aturan: eksemplar yang sedang dipinjam boleh dipindah rak dan diubah kondisinya, tetapi statusnya tidak diubah dan tidak bisa dihapus; yang pernah dipinjam tidak bisa dihapus (relasi database), ubah statusnya ke Perawatan atau kondisinya ke Hilang.
- Eksemplar: barcode dibuat otomatis berformat **INISIAL-KODE-NOMOR**, mis. `MPE-K7Q-0001`. INISIAL = 3 huruf dari judul; KODE = 3 karakter (huruf/angka) turunan ISBN, stabil dan tampak acak (strip/spasi ISBN diabaikan); NOMOR = urutan 4 digit per buku, melanjutkan nomor terbesar yang sudah ada. Buku berjudul sama tetap berbeda karena ISBN-nya berbeda. Bila dua buku bentrok di inisial+kode, buku yang bentrok memakai 4 karakter kode (lalu 5, ...). Buku yang sudah punya awalan tetap memakainya, walau ISBN diubah kemudian. Aturannya ada di `app/Support/PrefixBarcode.php`. Di form tambah eksemplar, daftar buku dibedakan dengan edisi, tahun, penerbit, dan ISBN, dan ada pratinjau barcode yang akan dibuat. Barcode format lama tetap valid.
- Peminjaman memakai keranjang: pilih anggota, pilih buku lalu salinannya dari dropdown (tanpa mengetik barcode), tambahkan ke keranjang; satu transaksi bisa banyak buku, dibatasi sisa kuota anggota.
- Peminjaman (aturan): jumlah eksemplar yang sedang dipinjam + yang diajukan tidak boleh melebihi `members.limit_pinjam_buku`; setiap eksemplar harus `Tersedia` dan `Bagus`. Semuanya dalam satu transaksi DB.
- Pengembalian per item (Bagus / Rusak / Hilang). Eksemplar Bagus kembali `Tersedia`; Rusak/Hilang menjadi `Perawatan` dengan kondisi sesuai.
- Pengembalian: pilih anggota lalu transaksinya, centang buku yang kembali; perkiraan denda tampil langsung. Denda: bisa dilunasi banyak sekaligus (centang) atau dicicil per denda.
- Denda otomatis (tarif di `config/perpus.php`): terlambat per hari per item, rusak, dan hilang. Peminjaman menjadi `selesai` bila semua item sudah kembali.
- `books.stok_tersedia` dan `total_stok` dihitung ulang dari `eksemplar_buku` setiap ada perubahan.
- Hapus data memakai soft delete (`deleted_at`) pada users, members, books, authors, publishers.

## Nomor kartu anggota
Dibuat otomatis oleh sistem: 10 angka acak (angka pertama bukan 0), dipastikan unik (termasuk terhadap anggota yang sudah dihapus), muncul di pesan setelah anggota ditambahkan, dan tidak bisa diinput atau diubah manual. Nomor lama (mis. M-0001) tetap dipakai apa adanya. Aturannya ada di `Member::buatNoKartu()`.

## Ganti password
Semua peran: klik nama di pojok kanan atas navbar → **Ganti password**. Harus mengisi password saat ini; password baru minimal 6 karakter (ubah aturan `min:6` di `PasswordController` bila ingin lebih panjang, dan samakan dengan form Pengguna). Percobaan dibatasi 6 kali per menit.

## Catatan
- Tabel `roles` bersifat tetap (admin, petugas, anggota), jadi tidak ada halaman CRUD-nya; tabelnya dipakai di form Pengguna dan saat login.
- Teks validasi bawaan Laravel masih berbahasa Inggris. Untuk bahasa Indonesia: `APP_LOCALE=id` dan tambahkan file `lang/id/validation.php`.

Pop-up konfirmasi memakai fungsi `konfirmasi()` di `layouts/app.blade.php`, sehingga bisa dipakai di halaman lain.

## Struktur halaman (digabung per grup)
| Halaman | Controller | View | Tab (`?tab=`) |
|---|---|---|---|
| Pengguna | `PenggunaController` | `pengguna.blade.php` | pengguna, anggota |
| Koleksi | `KoleksiController` | `koleksi.blade.php` | buku, eksemplar, ebook |
| Master (admin) | `MasterController` | `master.blade.php` | penulis, penerbit, kategori, rak (menu dropdown) |
| Transaksi | `TransaksiController` | `transaksi.blade.php` | peminjaman, pengembalian, denda |

Navbar (dengan menu dropdown) dan seluruh gaya tampilan ada di `resources/views/layouts/app.blade.php` (array `$groups` untuk isi menu). Form tambah/ubah tampil sebagai dialog (pop-up).
