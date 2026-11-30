<?php

namespace App\Models;

class Category extends BaseModel
{
    protected $table = 'categories';
    protected $fillable = ['nama_kategori'];

    public function books() { return $this->belongsToMany(Book::class, 'buku_kategori', 'id_kategori', 'id_buku'); }
}
