<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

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

    /** Hitung ulang total_stok & stok_tersedia dari tabel eksemplar_buku. */
    public function sinkronStok(): void
    {
        $this->update([
            'total_stok'    => $this->eksemplar()->count(),
            'stok_tersedia' => $this->eksemplar()->where('status', 'Tersedia')->where('kondisi', 'Bagus')->count(),
        ]);
    }
}
