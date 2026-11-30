<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Author extends BaseModel
{
    use SoftDeletes;

    protected $table = 'authors';
    protected $fillable = ['nama_penulis'];

    public function books() { return $this->belongsToMany(Book::class, 'buku_penulis', 'id_penulis', 'id_buku'); }
}
