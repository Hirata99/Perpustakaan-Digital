<?php

namespace App\Models;

class Rak extends BaseModel
{
    protected $table = 'rak_buku';
    protected $fillable = ['kode_rak', 'nama_rak', 'deskripsi_lokasi'];

    public function eksemplar() { return $this->hasMany(Eksemplar::class, 'id_rak'); }
}
