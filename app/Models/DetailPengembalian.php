<?php

namespace App\Models;

class DetailPengembalian extends BaseModel
{
    protected $table = 'detail_pengembalian';
    protected $fillable = ['id_pengembalian', 'id_detail_peminjaman', 'status_penyelesaian', 'catatan_kondisi'];

    public function pengembalian() { return $this->belongsTo(Pengembalian::class, 'id_pengembalian'); }
    public function detailPeminjaman() { return $this->belongsTo(DetailPeminjaman::class, 'id_detail_peminjaman'); }
    public function denda() { return $this->hasMany(Denda::class, 'id_detail_pengembalian'); }
}
