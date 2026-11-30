<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Denda;
use App\Models\DetailPengembalian;
use App\Models\Pengembalian;
use App\Models\Peminjaman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PengembalianController extends Controller
{
    public function index()
    {
        return view('pengembalian.index', [
            'rows' => Pengembalian::with('peminjaman.member.user', 'petugas')->withCount('details')->orderByDesc('id')->paginate(15),
        ]);
    }

    public function create(Request $request)
    {
        $aktif = Peminjaman::with('member.user')->where('status', 'aktif')->orderBy('tgl_jatuh_tempo')->get();
        $pilih = $request->peminjaman
            ? Peminjaman::with(['member.user', 'details' => fn ($q) => $q->where('status', 'dipinjam'), 'details.eksemplar.buku'])
                ->where('status', 'aktif')->find($request->peminjaman)
            : null;

        return view('pengembalian.create', compact('aktif', 'pilih'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_peminjaman' => ['required', 'exists:peminjaman,id'],
            'item'          => ['required', 'array', 'min:1'],
            'item.*.status' => ['required', 'in:Dikembalikan Bagus,Dikembalikan Rusak,Dinyatakan Hilang'],
            'item.*.catatan' => ['nullable', 'string'],
        ], ['item.required' => 'Pilih minimal satu item yang dikembalikan.']);

        $kembali = DB::transaction(function () use ($request) {
            $pinjam = Peminjaman::lockForUpdate()->findOrFail($request->id_peminjaman);
            $details = $pinjam->details()->with('eksemplar')->where('status', 'dipinjam')
                ->whereIn('id', array_keys($request->item))->get();

            if ($details->isEmpty()) {
                throw ValidationException::withMessages(['item' => 'Item tidak valid atau sudah dikembalikan.']);
            }

            $kembali = Pengembalian::create([
                'kode_pengembalian' => 'PGM-'.now()->format('Ymd').'-'.str_pad((Pengembalian::max('id') ?? 0) + 1, 4, '0', STR_PAD_LEFT),
                'id_peminjaman'     => $pinjam->id,
                'id_petugas'        => auth()->id(),
                'waktu_pengembalian' => now(),
            ]);

            $hariTerlambat = (int) max(0, $pinjam->tgl_jatuh_tempo->startOfDay()->diffInDays(now()->startOfDay(), false));

            foreach ($details as $d) {
                $in = $request->item[$d->id];
                $dp = DetailPengembalian::create([
                    'id_pengembalian'      => $kembali->id,
                    'id_detail_peminjaman' => $d->id,
                    'status_penyelesaian'  => $in['status'],
                    'catatan_kondisi'      => $in['catatan'] ?? null,
                ]);
                $d->update(['status' => 'dikembalikan']);

                // Kondisi & status eksemplar sesudah dikembalikan
                match ($in['status']) {
                    'Dikembalikan Bagus' => $d->eksemplar->update(['kondisi' => 'Bagus', 'status' => 'Tersedia']),
                    'Dikembalikan Rusak' => $d->eksemplar->update(['kondisi' => 'Rusak', 'status' => 'Perawatan']),
                    'Dinyatakan Hilang'  => $d->eksemplar->update(['kondisi' => 'Hilang', 'status' => 'Perawatan']),
                };

                // Denda otomatis
                if ($hariTerlambat > 0 && $in['status'] !== 'Dinyatakan Hilang') {
                    $this->buatDenda($dp, 'Terlambat', $hariTerlambat * config('perpus.denda_terlambat_per_hari'), "Terlambat $hariTerlambat hari");
                }
                if ($in['status'] === 'Dikembalikan Rusak') {
                    $this->buatDenda($dp, 'Rusak', config('perpus.denda_rusak'), $in['catatan'] ?? 'Buku rusak');
                }
                if ($in['status'] === 'Dinyatakan Hilang') {
                    $this->buatDenda($dp, 'Hilang', config('perpus.denda_hilang'), $in['catatan'] ?? 'Buku hilang');
                }
            }

            // Selesai bila semua item sudah kembali
            if (! $pinjam->details()->where('status', 'dipinjam')->exists()) {
                $pinjam->update(['status' => 'selesai', 'tgl_kembali' => now()->toDateString()]);
            }

            Book::whereIn('id', $details->pluck('eksemplar.id_buku')->unique())->get()->each->sinkronStok();

            return $kembali;
        });

        return redirect()->route('pengembalian.show', $kembali)->with('ok', 'Pengembalian '.$kembali->kode_pengembalian.' tersimpan.');
    }

    public function show(Pengembalian $pengembalian)
    {
        $pengembalian->load(['peminjaman.member.user', 'petugas', 'details.denda', 'details.detailPeminjaman.eksemplar.buku']);

        return view('pengembalian.show', ['r' => $pengembalian]);
    }

    private function buatDenda(DetailPengembalian $dp, string $jenis, float|int $jumlah, ?string $ket): void
    {
        Denda::create([
            'id_detail_pengembalian' => $dp->id,
            'jenis_denda'            => $jenis,
            'jumlah_denda'           => $jumlah,
            'status_pembayaran'      => 'Belum Bayar',
            'keterangan'             => $ket,
        ]);
    }
}
