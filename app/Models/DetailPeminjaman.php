<?php

namespace App\Models;

class DetailPeminjaman extends BaseModel
{
    protected $table = 'detail_peminjaman';
    protected $fillable = ['id_peminjaman', 'id_eksemplar', 'status'];

    public function peminjaman() { return $this->belongsTo(Peminjaman::class, 'id_peminjaman'); }
    public function eksemplar() { return $this->belongsTo(Eksemplar::class, 'id_eksemplar'); }
    public function detailPengembalian() { return $this->hasOne(DetailPengembalian::class, 'id_detail_peminjaman'); }
}
