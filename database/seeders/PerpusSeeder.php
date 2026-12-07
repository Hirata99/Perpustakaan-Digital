<?php

namespace Database\Seeders;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Eksemplar;
use App\Models\Member;
use App\Models\Publisher;
use App\Models\Rak;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk mencoba aplikasi. Aman dijalankan berulang kali.
 * Akun demo: password semuanya "password".
 */
class PerpusSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['admin', 'petugas', 'anggota'] as $r) {
            Role::firstOrCreate(['role' => $r]);
        }
        $role = Role::pluck('id', 'role');

        User::firstOrCreate(['email' => 'admin@perpus.test'], ['nama' => 'Admin Perpustakaan', 'password' => 'password', 'role_id' => $role['admin'], 'status' => 'active']);
        User::firstOrCreate(['email' => 'petugas@perpus.test'], ['nama' => 'Petugas Satu', 'password' => 'password', 'role_id' => $role['petugas'], 'status' => 'active']);
        $akun = User::firstOrCreate(['email' => 'anggota@perpus.test'], ['nama' => 'Anggota Contoh', 'password' => 'password', 'role_id' => $role['anggota'], 'status' => 'active']);

        if (! Member::where('user_id', $akun->id)->exists()) {
            Member::create([
                'user_id' => $akun->id, 'no_kartu_member' => Member::buatNoKartu(), 'limit_pinjam_buku' => 3,
                'jenis_kelamin' => 'L', 'alamat' => 'Metro, Lampung', 'no_telp' => '081200000000',
            ]);
        }

        $penerbit = Publisher::firstOrCreate(['nama_penerbit' => 'Penerbit Contoh']);
        $penulis  = Author::firstOrCreate(['nama_penulis' => 'Penulis Contoh']);
        $kategori = Category::firstOrCreate(['nama_kategori' => 'Teknologi']);
        $rak      = Rak::firstOrCreate(['kode_rak' => 'A-01'], ['nama_rak' => 'Rak Teknologi', 'deskripsi_lokasi' => 'Lantai 1, sisi kiri']);

        $buku = Book::firstOrCreate(['isbn' => '9780000000001'], [
            'judul' => 'Dasar-dasar Laravel', 'tahun_terbit' => 2024, 'publisher_id' => $penerbit->id,
            'jumlah_halaman' => 250, 'bahasa' => 'Indonesia', 'cover_image' => '',
            'sinopsis' => 'Buku contoh untuk mencoba katalog dan transaksi.',
        ]);
        $buku->authors()->syncWithoutDetaching([$penulis->id]);
        $buku->categories()->syncWithoutDetaching([$kategori->id]);

        foreach (['BRK-0001', 'BRK-0002', 'BRK-0003'] as $kode) {
            Eksemplar::firstOrCreate(['kode_barcode' => $kode], ['id_buku' => $buku->id, 'id_rak' => $rak->id]);
        }
        $buku->sinkronStok();
    }
}
