<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Book extends BaseModel
{
    use SoftDeletes;

    protected $table = 'books';
    protected $fillable = [
        'judul', 'isbn', 'tahun_terbit', 'sinopsis', 'cover_image', 'publisher_id',
        'edisi', 'jumlah_halaman', 'bahasa', 'stok_tersedia', 'total_stok',
    ];

    public function publisher() { return $this->belongsTo(Publisher::class, 'publisher_id')->withTrashed(); }
    public function authors() { return $this->belongsToMany(Author::class, 'buku_penulis', 'id_buku', 'id_penulis'); }
    public function categories() { return $this->belongsToMany(Category::class, 'buku_kategori', 'id_buku', 'id_kategori'); }
    public function eksemplar() { return $this->hasMany(Eksemplar::class, 'id_buku'); }
    public function ebooks() { return $this->hasMany(Ebook::class, 'id_buku'); }

    /**
     * Awalan barcode dari inisial judul: "Merah Putih" -> "MP".
     * Kata sambung (dan, di, ke, yang, ...) dilewati; hasil hanya huruf/angka, maksimal 6 karakter.
     */
    public static function inisial(string $judul): string
    {
        $sambung = ['dan', 'di', 'ke', 'dari', 'yang', 'untuk', 'pada', 'dengan', 'atau', 'the', 'of', 'and', 'a', 'an', 'in'];
        $kata = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($judul), -1, PREG_SPLIT_NO_EMPTY);

        $hasil = '';
        foreach ($kata as $k) {
            if (count($kata) > 1 && in_array($k, $sambung, true)) {
                continue;
            }
            $hasil .= mb_strtoupper(mb_substr($k, 0, 1));
        }
        $hasil = preg_replace('/[^A-Z0-9]/', '', Str::ascii($hasil));

        return mb_substr($hasil !== '' ? $hasil : 'BK', 0, 6);
    }

    /** Hitung ulang total_stok & stok_tersedia dari tabel eksemplar_buku. */
    public function sinkronStok(): void
    {
        $this->update([
            'total_stok'    => $this->eksemplar()->count(),
            'stok_tersedia' => $this->eksemplar()->where('status', 'Tersedia')->where('kondisi', 'Bagus')->count(),
        ]);
    }
}
