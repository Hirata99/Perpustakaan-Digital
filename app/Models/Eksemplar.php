<?php

namespace App\Models;

class Eksemplar extends BaseModel
{
    protected $table = 'eksemplar_buku';
    protected $fillable = ['id_buku', 'id_rak', 'kode_barcode', 'kondisi', 'status'];

    public function buku() { return $this->belongsTo(Book::class, 'id_buku')->withTrashed(); }
    public function rak() { return $this->belongsTo(Rak::class, 'id_rak'); }
    public function detailPeminjaman() { return $this->hasMany(DetailPeminjaman::class, 'id_eksemplar'); }
}
    