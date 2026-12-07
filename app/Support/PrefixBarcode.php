<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Barcode eksemplar:  INISIAL - KODE - NOMOR      contoh: MPE-K7Q-0001
 *
 * - INISIAL : 3 huruf dari judul ("Merah Putih" -> MPE, "Bumi" -> BUM).
 * - KODE    : 3 karakter (A-Z, 0-9) turunan ISBN. Stabil: ISBN yang sama selalu menghasilkan kode yang sama,
 *             tampak acak, dan tidak membuka ISBN. Bila bentrok dengan buku lain, buku itu memakai 4 karakter
 *             (lalu 5, ... maksimal 7) dari kode yang sama.
 * - NOMOR   : urutan per buku, 4 digit, melanjutkan nomor terbesar yang sudah ada.
 *
 * Awalan = "INISIAL-KODE-". $peta berbentuk [AWALAN_HURUF_BESAR => [id_buku, ...]] (yang sudah terpakai di database).
 */
class PrefixBarcode
{
    private const SAMBUNG = ['dan', 'di', 'ke', 'dari', 'yang', 'untuk', 'pada', 'dengan', 'atau', 'the', 'of', 'and', 'a', 'an', 'in'];
    private const ABJAD = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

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

    /** 3 huruf inisial judul (dilengkapi abjad bila judul terlalu pendek). */
    public static function inisial(string $judul): string
    {
        return substr(self::alur($judul).self::ABJAD, 0, 3);
    }

    /** Kode 7 karakter (A-Z, 0-9) dari ISBN; bila ISBN kosong dipakai ID buku. Strip dan spasi pada ISBN diabaikan. */
    public static function kode(string $isbn, ?int $idBuku): string
    {
        $bersih = preg_replace('/[^A-Z0-9]/', '', strtoupper($isbn));
        $sumber = $bersih !== '' ? $bersih : 'ID'.($idBuku ?? 0);

        // Digit paling kanan dari bilangan basis-36 tersebar merata, jadi 3 karakter terakhir yang diambil
        return str_pad(strtoupper(base_convert(sprintf('%u', crc32($sumber)), 10, 36)), 7, '0', STR_PAD_LEFT);
    }

    /** Apakah awalan ini sudah dipakai buku lain (bukan $idBuku)? */
    public static function dipakaiLain(string $awalan, ?int $idBuku, array $peta): bool
    {
        $ids = array_map('intval', $peta[strtoupper($awalan)] ?? []);

        return count(array_diff($ids, $idBuku === null ? [] : [$idBuku])) > 0;
    }

    /** Awalan berformat baru (INISIAL-KODE-) yang sudah dipakai buku ini, atau null. */
    public static function milikBuku(int $idBuku, array $peta): ?string
    {
        foreach ($peta as $awalan => $ids) {
            if (in_array($idBuku, array_map('intval', $ids), true) && preg_match('/^[A-Z]{3}-[A-Z0-9]{3,}-$/', (string) $awalan)) {
                return (string) $awalan;
            }
        }

        return null;
    }

    /** Awalan baru: 3 karakter kode; bila sudah dipakai buku lain pakai 4, 5, ... karakter. */
    public static function buat(string $judul, string $isbn, ?int $idBuku, array $peta): string
    {
        $ini = self::inisial($judul);
        $kode = self::kode($isbn, $idBuku);

        for ($n = 3; $n <= 7; $n++) {
            $awalan = $ini.'-'.substr($kode, -$n).'-';
            if (! self::dipakaiLain($awalan, $idBuku, $peta)) {
                return $awalan;
            }
        }

        return $ini.'-'.$kode.($idBuku ?? 0).'-';   // pengaman terakhir: unik karena memuat ID buku
    }

    /** Awalan untuk sebuah buku: pakai yang sudah dimilikinya (agar konsisten), kalau belum ada buat yang baru. */
    public static function untukBuku(int $idBuku, string $judul, string $isbn, array $peta): string
    {
        return self::milikBuku($idBuku, $peta) ?? self::buat($judul, $isbn, $idBuku, $peta);
    }
}
