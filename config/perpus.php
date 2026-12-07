<?php

return [
    // Lama peminjaman default (hari) untuk menghitung tgl_jatuh_tempo
    "lama_pinjam_hari" => 7,

    // Batas maksimal rentang hari pinjam
    "maks_pinjam_hari" => 60,

    // Aturan denda (Rupiah)
    "denda_terlambat_per_hari" => 1000,
    "denda_rusak"              => 25000,
    "denda_hilang"             => 50000,
];