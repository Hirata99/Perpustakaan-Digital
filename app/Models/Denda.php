<?php

namespace App\Models;

class Denda extends BaseModel
{
    protected $table = 'denda';
    protected $fillable = [
        'id_detail_pengembalian', 'jenis_denda', 'jumlah_denda', 'jumlah_dibayar',
        'status_pembayaran', 'tgl_pembayaran', 'keterangan',
    ];
    protected $casts = ['tgl_pembayaran' => 'datetime'];

    public function detailPengembalian() { return $this->belongsTo(DetailPengembalian::class, 'id_detail_pengembalian'); }

    public function getSisaAttribute(): float
    {
        return max(0, (float) $this->jumlah_denda - (float) $this->jumlah_dibayar);
    }
}
