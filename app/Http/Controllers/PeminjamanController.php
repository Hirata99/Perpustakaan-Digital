<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\DetailPeminjaman;
use App\Models\Eksemplar;
use App\Models\Member;
use App\Models\Peminjaman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeminjamanController extends Controller
{
    public function index(Request $request)
    {
        $rows = Peminjaman::with('member.user')
            ->withCount('details')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $s) => $q->where('kode_transaksi', 'like', "%$s%")
                ->orWhereHas('member.user', fn ($u) => $u->where('nama', 'like', "%$s%")))
            ->orderByDesc('id')->paginate(15)->withQueryString();

        return view('peminjaman.index', compact('rows'));
    }

    public function create()
    {
        return view('peminjaman.create', [
            'members' => Member::with('user')->get()->sortBy('user.nama'),
            'lama'    => config('perpus.lama_pinjam_hari'),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_member' => ['required', 'exists:members,id'],
            'barcode'   => ['required', 'string'],
            'lama_hari' => ['required', 'integer', 'min:1', 'max:60'],
        ]);

        // Barcode dipisah baris baru / koma / spasi
        $barcodes = collect(preg_split('/[\s,;]+/', trim($request->barcode)))->filter()->unique()->values();

        $pinjam = DB::transaction(function () use ($request, $barcodes) {
            $member = Member::lockForUpdate()->findOrFail($request->id_member);

            // Aturan 1: limit peminjaman anggota
            $sedang = $member->jumlahSedangDipinjam();
            if ($sedang + $barcodes->count() > $member->limit_pinjam_buku) {
                throw ValidationException::withMessages(['barcode' => sprintf(
                    'Melebihi limit: anggota sedang meminjam %d, mengajukan %d, limit %d.',
                    $sedang, $barcodes->count(), $member->limit_pinjam_buku
                )]);
            }

            // Aturan 2: eksemplar harus Tersedia & kondisi Bagus
            $eksemplar = Eksemplar::lockForUpdate()->whereIn('kode_barcode', $barcodes)->get()->keyBy('kode_barcode');
            $salah = [];
            foreach ($barcodes as $kode) {
                $e = $eksemplar->get($kode);
                if (! $e) {
                    $salah[] = "$kode (tidak ditemukan)";
                } elseif ($e->status !== 'Tersedia' || $e->kondisi !== 'Bagus') {
                    $salah[] = "$kode (status {$e->status}, kondisi {$e->kondisi})";
                }
            }
            if ($salah) {
                throw ValidationException::withMessages(['barcode' => 'Eksemplar tidak bisa dipinjam: '.implode('; ', $salah)]);
            }

            $pinjam = Peminjaman::create([
                'kode_transaksi'  => 'PJM-'.now()->format('Ymd').'-'.str_pad((Peminjaman::max('id') ?? 0) + 1, 4, '0', STR_PAD_LEFT),
                'id_member'       => $member->id,
                'id_petugas'      => auth()->id(),
                'tgl_pinjam'      => now()->toDateString(),
                'tgl_jatuh_tempo' => now()->addDays((int) $request->lama_hari)->toDateString(),
                'status'          => 'aktif',
            ]);

            foreach ($eksemplar as $e) {
                DetailPeminjaman::create(['id_peminjaman' => $pinjam->id, 'id_eksemplar' => $e->id, 'status' => 'dipinjam']);
                $e->update(['status' => 'Dipinjam']);
            }
            Book::whereIn('id', $eksemplar->pluck('id_buku')->unique())->get()->each->sinkronStok();

            return $pinjam;
        });

        return redirect()->route('peminjaman.show', $pinjam)->with('ok', 'Peminjaman '.$pinjam->kode_transaksi.' tersimpan.');
    }

    public function show(Peminjaman $peminjaman)
    {
        $peminjaman->load(['member.user', 'petugas', 'details.eksemplar.buku', 'details.detailPengembalian.denda', 'pengembalian']);

        return view('peminjaman.show', ['p' => $peminjaman]);
    }
}
