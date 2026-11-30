<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Denda;
use App\Models\Eksemplar;
use App\Models\Member;
use App\Models\Peminjaman;

class DashboardController extends Controller
{
    public function index()
    {
        $jatuhTempo = Peminjaman::with('member.user')->withCount(['details as item_aktif' => fn ($q) => $q->where('status', 'dipinjam')])
            ->where('status', 'aktif')->orderBy('tgl_jatuh_tempo')->limit(8)->get();

        $dendaBelumLunas = Denda::where('status_pembayaran', '!=', 'Lunas')->get()->sum(fn ($d) => $d->sisa);

        return view('dashboard', [
            'jatuhTempo'      => $jatuhTempo,
            'peminjamanAktif' => Peminjaman::where('status', 'aktif')->count(),
            'totalBuku'       => Book::count(),
            'totalAnggota'    => Member::count(),
            'dendaBelumLunas' => $dendaBelumLunas,
            'perKondisi'      => Eksemplar::selectRaw('kondisi, count(*) as n')->groupBy('kondisi')->pluck('n', 'kondisi'),
            'perStatus'       => Eksemplar::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }
}
