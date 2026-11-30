<?php

namespace App\Models;

class Ebook extends BaseModel
{
    protected $table = 'ebooks';
    protected $fillable = ['id_buku', 'file_ebook', 'format_file', 'ukuran_file'];

    public function buku() { return $this->belongsTo(Book::class, 'id_buku')->withTrashed(); }
}
