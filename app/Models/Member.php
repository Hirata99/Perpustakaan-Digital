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

    /**
     * Nomor kartu anggota: 10 angka acak (angka pertama bukan 0), dipastikan belum dipakai siapa pun,
     * termasuk anggota yang sudah dihapus (kolomnya unik di database).
     * $acak hanya untuk pengujian: fungsi yang mengembalikan kandidat nomor.
     */
    public static function buatNoKartu(?callable $acak = null): string
    {
        $acak ??= fn () => (string) random_int(1000000000, 9999999999);

        for ($i = 0; $i < 50; $i++) {
            $no = (string) $acak();
            if (! self::withTrashed()->where('no_kartu_member', $no)->exists()) {
                return $no;
            }
        }

        throw new \RuntimeException('Gagal membuat nomor kartu yang unik, coba lagi.');
    }

    /** Jumlah eksemplar yang sedang dipinjam anggota ini. */
    public function jumlahSedangDipinjam(): int
    {
        return DetailPeminjaman::where('status', 'dipinjam')
            ->whereHas('peminjaman', fn ($q) => $q->where('id_member', $this->id))
            ->count();
    }
}
