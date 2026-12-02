<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Awalan barcode eksemplar yang berasal dari judul buku.
 *
 * - Minimal 3 huruf: inisial tiap kata, lalu dilengkapi huruf ke-2, ke-3, dst. dari tiap kata.
 *     "Merah Putih" -> MPE-   "Bumi" -> BUM-   "Dasar-dasar Laravel" -> DDL-
 * - Satu awalan hanya untuk satu buku. Bila sudah dipakai buku lain, ditambah 1 huruf lagi
 *   sampai tidak sama:  MPE- -> MPEU- -> MPEUR- ...
 *
 * $peta berbentuk [AWALAN_HURUF_BESAR => [id_buku, ...]] (awalan yang sudah terpakai di database).
 */
class PrefixBarcode
{
    private const SAMBUNG = ['dan', 'di', 'ke', 'dari', 'yang', 'untuk', 'pada', 'dengan', 'atau', 'the', 'of', 'and', 'a', 'an', 'in'];

    /** Rangkaian huruf dari judul: huruf pertama tiap kata, lalu huruf ke-2 tiap kata, dst. */
    public static function alur(string $judul): string
    {
        $semua = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($judul), -1, PREG_SPLIT_NO_EMPTY);
        $kata = [];
        foreach ($semua as $k) {
            if (count($semua) > 1 && in_array($k, self::SAMBUNG, true)) {
                continue; // kata sambung dilewati
            }
            $bersih = preg_replace('/[^A-Z]/', '', strtoupper(Str::ascii($k)));
            if ($bersih !== '') {
                $kata[] = $bersih;
            }
        }

        $hasil = '';
        $maks = $kata ? max(array_map('strlen', $kata)) : 0;
        for ($i = 0; $i < $maks; $i++) {
            foreach ($kata as $k) {
                if (isset($k[$i])) {
                    $hasil .= $k[$i];
                }
            }
        }

        return $hasil;
    }

    /** Apakah awalan ini sudah dipakai buku lain (bukan $idBuku)? */
    public static function dipakaiLain(string $awalan, ?int $idBuku, array $peta): bool
    {
        $ids = array_map('intval', $peta[strtoupper($awalan)] ?? []);

        return count(array_diff($ids, $idBuku === null ? [] : [$idBuku])) > 0;
    }

    /** Awalan (minimal 3 huruf) yang sudah dipakai buku ini, atau null bila belum ada. */
    public static function milikBuku(int $idBuku, array $peta): ?string
    {
        foreach ($peta as $awalan => $ids) {
            if (in_array($idBuku, array_map('intval', $ids), true) && preg_match_all('/[A-Z]/', (string) $awalan) >= 3) {
                return (string) $awalan;
            }
        }

        return null;
    }

    /**
     * Awalan yang unik. Tanpa $awal: mulai dari 3 huruf judul. Dengan $awal (ketikan pengguna):
     * dipakai apa adanya selama tidak bentrok. Bila bentrok, ditambah 1 huruf lagi tiap percobaan.
     */
    public static function buat(string $judul, ?int $idBuku, array $peta, ?string $awal = null): string
    {
        $alur = self::alur($judul);
        $sumber = $alur.'ABCDEFGHIJKLMNOPQRSTUVWXYZ';   // cadangan bila huruf judul habis

        if ($awal !== null && $awal !== '') {
            $akhiran = str_ends_with($awal, '-') ? '-' : '';
            $inti = rtrim($awal, '-');
            $pos = str_starts_with($alur, strtoupper($inti)) ? strlen($inti) : 0;
        } else {
            $akhiran = '-';
            $inti = substr($sumber, 0, 3);
            $pos = 3;
        }

        for ($i = 0; $i < 100 && self::dipakaiLain($inti.$akhiran, $idBuku, $peta); $i++) {
            $inti .= $sumber[$pos % strlen($sumber)];
            $pos++;
        }

        return $inti.$akhiran;
    }

    /** Awalan untuk sebuah buku: pakai yang sudah ada, kalau belum punya buat yang baru dan unik. */
    public static function untukBuku(int $idBuku, string $judul, array $peta): string
    {
        return self::milikBuku($idBuku, $peta) ?? self::buat($judul, $idBuku, $peta);
    }
}
