<?php

namespace App\Models;

class Pengembalian extends BaseModel
{
    protected $table = 'pengembalian';
    protected $fillable = ['kode_pengembalian', 'id_peminjaman', 'id_petugas', 'waktu_pengembalian'];
    protected $casts = ['waktu_pengembalian' => 'datetime'];

    public function peminjaman() { return $this->belongsTo(Peminjaman::class, 'id_peminjaman'); }
    public function petugas() { return $this->belongsTo(User::class, 'id_petugas')->withTrashed(); }
    public function details() { return $this->hasMany(DetailPengembalian::class, 'id_pengembalian'); }
}
