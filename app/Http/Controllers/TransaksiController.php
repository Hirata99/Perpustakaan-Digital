<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Denda;
use App\Models\DetailPeminjaman;
use App\Models\DetailPengembalian;
use App\Models\Eksemplar;
use App\Models\Member;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Satu halaman, tiga tab: Peminjaman, Pengembalian, Denda. */
class TransaksiController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'peminjaman');
        abort_unless(in_array($tab, ['peminjaman', 'pengembalian', 'denda'], true), 404);
        $data = ['tab' => $tab];

        if ($tab === 'peminjaman') {
            $formBaru = $request->boolean('baru') || $request->old('id_member') !== null;

            $data += [
                'rows' => Peminjaman::with('member.user')
                    ->withCount('details')
                    ->when($request->status, fn ($q, $s) => $q->where('status', $s))
                    ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('kode_transaksi', 'like', "%$s%")
                        ->orWhereHas('member.user', fn ($u) => $u->where('nama', 'like', "%$s%"))))
                    ->orderByDesc('id')
                    ->paginate(10)
                    ->withQueryString(),
                'detail' => $request->lihat
                    ? Peminjaman::with(['member.user', 'petugas', 'details.eksemplar.buku', 'details.detailPengembalian.denda'])->find($request->lihat)
                    : null,
                'formBaru' => $formBaru,
                'lama'     => (int) config('perpus.lama_pinjam_hari', 7),
            ];

            if ($formBaru) {
                $data['dipinjam'] = DetailPeminjaman::where('detail_peminjaman.status', 'dipinjam')
                    ->join('peminjaman', 'peminjaman.id', '=', 'detail_peminjaman.id_peminjaman')
                    ->selectRaw('peminjaman.id_member as m, count(*) as n')
                    ->groupBy('peminjaman.id_member')
                    ->pluck('n', 'm');

                $data['members'] = Member::with('user')
                    ->get()
                    ->sortBy(fn ($m) => $m->user?->nama ?? '')
                    ->values();

                $data['tersedia'] = Eksemplar::with(['buku', 'rak'])
                    ->where('status', 'Tersedia')
                    ->where('kondisi', 'Bagus')
                    ->get()
                    ->sortBy(fn ($e) => ($e->buku?->judul ?? '').'|'.$e->kode_barcode)
                    ->values();
            }
        } elseif ($tab === 'pengembalian') {
            $data += [
                'rows' => Pengembalian::with('peminjaman.member.user', 'petugas')
                    ->withCount('details')
                    ->orderByDesc('id')
                    ->paginate(10)
                    ->withQueryString(),
                'aktif' => Peminjaman::with('member.user')
                    ->withCount(['details as item_aktif' => fn ($q) => $q->where('status', 'dipinjam')])
                    ->where('status', 'aktif')
                    ->orderBy('tgl_jatuh_tempo')
                    ->get(),
                'pilih' => $request->peminjaman
                    ? Peminjaman::with(['member.user', 'details' => fn ($q) => $q->where('status', 'dipinjam'), 'details.eksemplar.buku'])
                        ->where('status', 'aktif')
                        ->find($request->peminjaman)
                    : null,
                'detail' => $request->lihat
                    ? Pengembalian::with(['peminjaman.member.user', 'petugas', 'details.denda', 'details.detailPeminjaman.eksemplar.buku'])->find($request->lihat)
                    : null,
            ];
        } else {
            $belum = Denda::where('status_pembayaran', '!=', 'Lunas')->get();

            $data += [
                'rows' => Denda::with('detailPengembalian.pengembalian.peminjaman.member.user', 'detailPengembalian.detailPeminjaman.eksemplar.buku')
                    ->when($request->status, fn ($q, $s) => $q->where('status_pembayaran', $s))
                    ->when($request->anggota, fn ($q, $m) => $q->whereHas('detailPengembalian.pengembalian.peminjaman', fn ($p) => $p->where('id_member', $m)))
                    ->orderByDesc('id')
                    ->paginate(15)
                    ->withQueryString(),
                'anggota' => Member::with('user')
                    ->whereHas('peminjaman.details.detailPengembalian.denda')
                    ->get()
                    ->sortBy(fn ($m) => $m->user?->nama ?? '')
                    ->values(),
                'belumN'     => $belum->count(),
                'belumTotal' => $belum->sum(fn ($d) => $d->sisa),
            ];
        }

        return view('transaksi.index', $data);
    }

    /* ---------- Peminjaman (keranjang: banyak eksemplar sekali pinjam) ---------- */

    public function storePeminjaman(Request $request)
    {
        $request->validate([
            'id_member'       => ['required', 'exists:members,id'],
            'tgl_pinjam'      => ['required', 'date', 'after_or_equal:today'],
            'tgl_jatuh_tempo' => ['required', 'date', 'after:tgl_pinjam'],
            'eksemplar'       => ['required', 'array', 'min:1'],
            'eksemplar.*'     => ['integer', 'distinct', 'exists:eksemplar_buku,id'],
        ], [
            'eksemplar.required'        => 'Keranjang masih kosong. Tambahkan minimal satu buku.',
            'tgl_pinjam.after_or_equal' => 'Tanggal mulai tidak boleh sebelum hari ini.',
            'tgl_jatuh_tempo.after'     => 'Tanggal selesai harus setelah tanggal mulai.',
        ]);

        $mulai = Carbon::parse($request->tgl_pinjam)->startOfDay();
        $selesai = Carbon::parse($request->tgl_jatuh_tempo)->startOfDay();

        $maksHari = (int) config('perpus.maks_pinjam_hari', 60);
        if ($mulai->diffInDays($selesai) > $maksHari) {
            throw ValidationException::withMessages([
                'tgl_jatuh_tempo' => 'Rentang pinjam maksimal '.$maksHari.' hari.',
            ]);
        }

        $ids = collect($request->eksemplar)->map(fn ($i) => (int) $i)->unique()->values();

        $pinjam = DB::transaction(function () use ($request, $ids, $mulai, $selesai) {
            $member = Member::lockForUpdate()->findOrFail($request->id_member);

            $sedang = $member->jumlahSedangDipinjam();
            if ($sedang + $ids->count() > $member->limit_pinjam_buku) {
                throw ValidationException::withMessages(['eksemplar' => sprintf(
                    'Melebihi limit: anggota sedang meminjam %d, mengajukan %d, limit %d.',
                    $sedang,
                    $ids->count(),
                    $member->limit_pinjam_buku
                )]);
            }

            $eksemplar = Eksemplar::with('buku')->lockForUpdate()->whereIn('id', $ids)->get();
            $salah = $eksemplar->filter(fn ($e) => $e->status !== 'Tersedia' || $e->kondisi !== 'Bagus')
                ->map(fn ($e) => "{$e->buku->judul} ({$e->kode_barcode}, {$e->status}/{$e->kondisi})");
            if ($salah->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'eksemplar' => 'Eksemplar ini tidak lagi tersedia, keluarkan dari keranjang: '.$salah->implode('; '),
                ]);
            }

            $pinjam = Peminjaman::create([
                'kode_transaksi'  => 'PJM-'.now()->format('Ymd').'-'.str_pad((Peminjaman::max('id') ?? 0) + 1, 4, '0', STR_PAD_LEFT),
                'id_member'       => $member->id,
                'id_petugas'      => auth()->id(),
                'tgl_pinjam'      => $mulai->toDateString(),
                'tgl_jatuh_tempo' => $selesai->toDateString(),
                'status'          => 'aktif',
            ]);

            foreach ($eksemplar as $e) {
                DetailPeminjaman::create([
                    'id_peminjaman' => $pinjam->id,
                    'id_eksemplar'  => $e->id,
                    'status'        => 'dipinjam',
                ]);
                $e->update(['status' => 'Dipinjam']);
            }

            Book::whereIn('id', $eksemplar->pluck('id_buku')->unique())->get()->each->sinkronStok();

            return $pinjam;
        });

        return redirect()->route('transaksi', ['tab' => 'peminjaman', 'lihat' => $pinjam->id])
            ->with('ok', 'Peminjaman '.$pinjam->kode_transaksi.' tersimpan ('.$ids->count().' buku).');
    }

    /* ---------- Pengembalian ---------- */

    public function storePengembalian(Request $request)
    {
        $request->validate([
            'id_peminjaman'  => ['required', 'exists:peminjaman,id'],
            'item'           => ['required', 'array', 'min:1'],
            'item.*.status'  => ['required', 'in:Dikembalikan Bagus,Dikembalikan Rusak,Dinyatakan Hilang'],
            'item.*.catatan' => ['nullable', 'string', 'max:255'],
        ], ['item.required' => 'Pilih minimal satu item yang dikembalikan.']);

        $kembali = DB::transaction(function () use ($request) {
            $pinjam = Peminjaman::lockForUpdate()->findOrFail($request->id_peminjaman);
            $details = $pinjam->details()->with('eksemplar')->where('status', 'dipinjam')
                ->whereIn('id', array_keys($request->item))->get();

            if ($details->isEmpty()) {
                throw ValidationException::withMessages(['item' => 'Item tidak valid atau sudah dikembalikan.']);
            }

            $kembali = Pengembalian::create([
                'kode_pengembalian'  => 'PGM-'.now()->format('Ymd').'-'.str_pad((Pengembalian::max('id') ?? 0) + 1, 4, '0', STR_PAD_LEFT),
                'id_peminjaman'      => $pinjam->id,
                'id_petugas'         => auth()->id(),
                'waktu_pengembalian' => now(),
            ]);

            $hariTerlambat = (int) max(0, round($pinjam->tgl_jatuh_tempo->copy()->startOfDay()->diffInDays(now()->startOfDay(), false)));

            foreach ($details as $d) {
                $in = $request->item[$d->id];
                $dp = DetailPengembalian::create([
                    'id_pengembalian'      => $kembali->id,
                    'id_detail_peminjaman' => $d->id,
                    'status_penyelesaian'  => $in['status'],
                    'catatan_kondisi'      => $in['catatan'] ?? null,
                ]);
                $d->update(['status' => 'dikembalikan']);

                match ($in['status']) {
                    'Dikembalikan Bagus' => $d->eksemplar->update(['kondisi' => 'Bagus', 'status' => 'Tersedia']),
                    'Dikembalikan Rusak' => $d->eksemplar->update(['kondisi' => 'Rusak', 'status' => 'Perawatan']),
                    'Dinyatakan Hilang'  => $d->eksemplar->update(['kondisi' => 'Hilang', 'status' => 'Hilang']),
                };

                if ($hariTerlambat > 0 && $in['status'] !== 'Dinyatakan Hilang') {
                    $this->buatDenda($dp, 'Terlambat', $hariTerlambat * (int) config('perpus.denda_terlambat_per_hari', 0), "Terlambat $hariTerlambat hari");
                }
                if ($in['status'] === 'Dikembalikan Rusak') {
                    $this->buatDenda($dp, 'Rusak', (int) config('perpus.denda_rusak', 0), $in['catatan'] ?? 'Buku rusak');
                }
                if ($in['status'] === 'Dinyatakan Hilang') {
                    $this->buatDenda($dp, 'Hilang', (int) config('perpus.denda_hilang', 0), $in['catatan'] ?? 'Buku hilang');
                }
            }

            if (! $pinjam->details()->where('status', 'dipinjam')->exists()) {
                $pinjam->update(['status' => 'selesai', 'tgl_kembali' => now()->toDateString()]);
            }

            Book::whereIn('id', $details->pluck('eksemplar.id_buku')->unique())->get()->each->sinkronStok();

            return $kembali;
        });

        return redirect()->route('transaksi', ['tab' => 'pengembalian', 'lihat' => $kembali->id])
            ->with('ok', 'Pengembalian '.$kembali->kode_pengembalian.' tersimpan.');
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

    /* ---------- Denda ---------- */

    public function bayarDendaBanyak(Request $request)
    {
        $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:denda,id'],
        ], ['ids.required' => 'Pilih minimal satu denda yang dibayar.']);

        $n = DB::transaction(function () use ($request) {
            $rows = Denda::whereIn('id', $request->ids)
                ->where('status_pembayaran', '!=', 'Lunas')
                ->lockForUpdate()
                ->get();

            foreach ($rows as $d) {
                $d->update([
                    'jumlah_dibayar'    => $d->jumlah_denda,
                    'status_pembayaran' => 'Lunas',
                    'tgl_pembayaran'    => now(),
                ]);
            }

            return $rows->count();
        });

        return redirect()->route('transaksi', ['tab' => 'denda'])->with('ok', "$n denda dilunasi.");
    }

    public function bayarDenda(Request $request, Denda $denda)
    {
        $request->validate(['jumlah' => ['required', 'numeric', 'min:1']]);

        DB::transaction(function () use ($request, $denda) {
            $locked = Denda::lockForUpdate()->findOrFail($denda->id);

            if ((float) $request->jumlah > (float) $locked->sisa) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Pembayaran melebihi sisa denda (Rp '.number_format($locked->sisa, 0, ',', '.').').',
                ]);
            }

            $dibayar = (float) $locked->jumlah_dibayar + (float) $request->jumlah;
            $locked->update([
                'jumlah_dibayar'    => $dibayar,
                'status_pembayaran' => $dibayar >= (float) $locked->jumlah_denda ? 'Lunas' : 'Sebagian',
                'tgl_pembayaran'    => now(),
            ]);
        });

        return redirect()->route('transaksi', ['tab' => 'denda'])->with('ok', 'Pembayaran denda dicatat.');
    }
}