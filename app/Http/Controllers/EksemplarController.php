<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Eksemplar;
use App\Models\Rak;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EksemplarController extends Controller
{
    public function index(Request $request)
    {
        $rows = Eksemplar::with(['buku', 'rak'])
            ->when($request->q, fn ($q, $s) => $q->where('kode_barcode', 'like', "%$s%")
                ->orWhereHas('buku', fn ($b) => $b->where('judul', 'like', "%$s%")))
            ->orderByDesc('id')->paginate(15)->withQueryString();

        return view('eksemplar.index', [
            'rows'  => $rows,
            'books' => Book::orderBy('judul')->get(['id', 'judul']),
            'raks'  => Rak::orderBy('kode_rak')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'id_buku'      => ['required', 'exists:books,id'],
            'id_rak'       => ['required', 'exists:rak_buku,id'],
            'kode_barcode' => ['required', 'max:255', Rule::unique('eksemplar_buku', 'kode_barcode')],
            'kondisi'      => ['required', 'in:Bagus,Rusak,Hilang'],
            'status'       => ['required', 'in:Tersedia,Dipinjam,Perawatan'],
        ]);
        $e = Eksemplar::create($data);
        $e->buku->sinkronStok();

        return back()->with('ok', 'Eksemplar ditambahkan.');
    }

    public function update(Request $request, Eksemplar $eksemplar)
    {
        $data = $request->validate([
            'id_rak'  => ['required', 'exists:rak_buku,id'],
            'kondisi' => ['required', 'in:Bagus,Rusak,Hilang'],
            'status'  => ['required', 'in:Tersedia,Dipinjam,Perawatan'],
        ]);
        $eksemplar->update($data);
        $eksemplar->buku->sinkronStok();

        return back()->with('ok', 'Eksemplar diperbarui.');
    }

    public function destroy(Eksemplar $eksemplar)
    {
        if ($eksemplar->status === 'Dipinjam') {
            return back()->withErrors(['hapus' => 'Eksemplar sedang dipinjam, tidak bisa dihapus.']);
        }
        try {
            $buku = $eksemplar->buku;
            $eksemplar->delete();
            $buku->sinkronStok();
        } catch (\Illuminate\Database\QueryException $e) {
            // FK RESTRICT dari detail_peminjaman: eksemplar sudah punya riwayat
            return back()->withErrors(['hapus' => 'Eksemplar punya riwayat peminjaman, ubah statusnya saja.']);
        }

        return back()->with('ok', 'Eksemplar dihapus.');
    }
}
