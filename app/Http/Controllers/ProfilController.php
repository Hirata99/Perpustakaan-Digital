<?php

namespace App\Http\Controllers;

use App\Models\Denda;
use App\Models\Peminjaman;

class ProfilController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $member = $user->member;

        if (! $member) {
            return view('profil.index', ['user' => $user, 'member' => null]);
        }

        $riwayat = Peminjaman::with(['details.eksemplar.buku', 'details.detailPengembalian'])
            ->where('id_member', $member->id)->orderByDesc('id')->get();

        $denda = Denda::with('detailPengembalian.detailPeminjaman.eksemplar.buku')
            ->whereHas('detailPengembalian.detailPeminjaman.peminjaman', fn ($q) => $q->where('id_member', $member->id))
            ->orderByDesc('id')->get();

        return view('profil.index', [
            'user' => $user, 'member' => $member,
            'aktif' => $riwayat->where('status', 'aktif'),
            'riwayat' => $riwayat,
            'denda' => $denda,
            'sedangDipinjam' => $member->jumlahSedangDipinjam(),
        ]);
    }
}
