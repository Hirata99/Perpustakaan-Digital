<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Publisher extends BaseModel
{
    use SoftDeletes;

    protected $table = 'publishers';
    protected $fillable = ['nama_penerbit'];

    public function books() { return $this->hasMany(Book::class, 'publisher_id'); }
}
