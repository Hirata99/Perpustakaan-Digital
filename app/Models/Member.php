<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Member extends BaseModel
{
    use SoftDeletes;

    protected $table = 'members';
    protected $fillable = ['user_id', 'no_kartu_member', 'limit_pinjam_buku', 'jenis_kelamin', 'alamat', 'no_telp'];

    public function user() { return $this->belongsTo(User::class, 'user_id')->withTrashed(); }
    public function peminjaman() { return $this->hasMany(Peminjaman::class, 'id_member'); }

    /** Jumlah eksemplar yang sedang dipinjam anggota ini. */
    public function jumlahSedangDipinjam(): int
    {
        return DetailPeminjaman::where('status', 'dipinjam')
            ->whereHas('peminjaman', fn ($q) => $q->where('id_member', $this->id))
            ->count();
    }
}
