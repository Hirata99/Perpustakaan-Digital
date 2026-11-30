<?php

namespace App\Models;

class Peminjaman extends BaseModel
{
    protected $table = 'peminjaman';
    protected $fillable = ['kode_transaksi', 'id_member', 'id_petugas', 'tgl_pinjam', 'tgl_jatuh_tempo', 'tgl_kembali', 'status'];
    protected $casts = ['tgl_pinjam' => 'date', 'tgl_jatuh_tempo' => 'date', 'tgl_kembali' => 'date'];

    public function member() { return $this->belongsTo(Member::class, 'id_member')->withTrashed(); }
    public function petugas() { return $this->belongsTo(User::class, 'id_petugas')->withTrashed(); }
    public function details() { return $this->hasMany(DetailPeminjaman::class, 'id_peminjaman'); }
    public function pengembalian() { return $this->hasMany(Pengembalian::class, 'id_peminjaman'); }
}
