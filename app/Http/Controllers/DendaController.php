<?php

namespace App\Http\Controllers;

use App\Models\Denda;
use Illuminate\Http\Request;

class DendaController extends Controller
{
    public function index(Request $request)
    {
        $rows = Denda::with('detailPengembalian.pengembalian.peminjaman.member.user', 'detailPengembalian.detailPeminjaman.eksemplar.buku')
            ->when($request->status, fn ($q, $s) => $q->where('status_pembayaran', $s))
            ->orderByDesc('id')->paginate(15)->withQueryString();

        return view('denda.index', compact('rows'));
    }

    public function bayar(Request $request, Denda $denda)
    {
        $request->validate(['jumlah' => ['required', 'numeric', 'min:1']]);

        if ($request->jumlah > $denda->sisa) {
            return back()->withErrors(['jumlah' => 'Pembayaran melebihi sisa denda (Rp '.number_format($denda->sisa, 0, ',', '.').').']);
        }

        $dibayar = (float) $denda->jumlah_dibayar + (float) $request->jumlah;
        $denda->update([
            'jumlah_dibayar'    => $dibayar,
            'status_pembayaran' => $dibayar >= (float) $denda->jumlah_denda ? 'Lunas' : 'Sebagian',
            'tgl_pembayaran'    => now(),
        ]);

        return back()->with('ok', 'Pembayaran denda dicatat.');
    }
}
