<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Ebook;
use App\Models\Eksemplar;
use App\Models\Publisher;
use App\Models\Rak;
use App\Support\PrefixBarcode;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Satu halaman, tiga tab: Buku, Eksemplar, E-book. (Master data ada di MasterController.) */
class KoleksiController extends Controller
{
    private const TABS = ['buku', 'eksemplar', 'ebook'];

    private function cek(string $tab): void
    {
        abort_unless(in_array($tab, self::TABS, true), 404);
    }

    public function index(Request $request)
    {
        $tab = $request->query('tab', 'buku');

        // Alamat lama: master data sekarang punya menu sendiri
        if (in_array($tab, ['master', 'penulis', 'penerbit', 'kategori', 'rak'], true)) {
            return redirect()->route('master', $tab === 'master' ? [] : ['tab' => $tab]);
        }
        $this->cek($tab);

        $data = ['tab' => $tab];

        if ($tab === 'buku') {
            $data += [
                'books' => Book::with(['publisher', 'authors', 'categories'])
                    ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('judul', 'like', "%$s%")->orWhere('isbn', 'like', "%$s%")))
                    ->orderBy('judul')->paginate(10)->withQueryString(),
                'edit'       => $request->edit ? Book::with(['authors', 'categories'])->findOrFail($request->edit) : new Book(),
                'publishers' => Publisher::orderBy('nama_penerbit')->get(),
                'authors'    => Author::orderBy('nama_penulis')->get(),
                'categories' => Category::orderBy('nama_kategori')->get(),
            ];
        } elseif ($tab === 'eksemplar') {
            $books = Book::with('publisher')->orderBy('judul')->orderBy('tahun_terbit')
                ->get(['id', 'judul', 'isbn', 'tahun_terbit', 'edisi', 'publisher_id']);
            $peta = $this->petaPrefix();          // satu query untuk semua buku
            $terakhir = $this->nomorTerakhir();   // satu query untuk semua buku

            $data += [
                'rows' => Eksemplar::with(['buku', 'rak'])->withCount('detailPeminjaman as riwayat')
                    ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('kode_barcode', 'like', "%$s%")
                        ->orWhereHas('buku', fn ($b) => $b->where('judul', 'like', "%$s%")->orWhere('isbn', 'like', "%$s%"))))
                    ->orderByDesc('id')->paginate(15)->withQueryString(),
                'books' => $books,
                'raks'  => Rak::orderBy('kode_rak')->get(),
                // Untuk form tambah eksemplar: label pembeda, awalan barcode, dan nomor berikutnya tiap buku
                'labelBuku'    => $books->mapWithKeys(fn ($b) => [$b->id => $this->labelBuku($b)])->all(),
                'prefixBuku'   => $books->mapWithKeys(fn ($b) => [$b->id => PrefixBarcode::untukBuku($b->id, $b->judul, (string) $b->isbn, $peta)])->all(),
                'nomorBerikut' => $books->mapWithKeys(fn ($b) => [$b->id => ($terakhir[$b->id] ?? 0) + 1])->all(),
            ];
        } else {
            $data += [
                'rows'  => Ebook::with('buku')->orderByDesc('id')->paginate(15)->withQueryString(),
                'books' => Book::orderBy('judul')->get(['id', 'judul']),
            ];
        }

        return view('koleksi', $data);
    }

    public function store(Request $request, string $tab)
    {
        $this->cek($tab);

        return redirect()->route('koleksi', ['tab' => $tab])->with('ok', $this->simpan($request, $tab, null));
    }

    public function update(Request $request, string $tab, int $id)
    {
        $this->cek($tab);

        return redirect()->route('koleksi', ['tab' => $tab])->with('ok', $this->simpan($request, $tab, $id));
    }

    public function destroy(string $tab, int $id)
    {
        $this->cek($tab);

        return redirect()->route('koleksi', ['tab' => $tab])->with('ok', $this->hapus($tab, $id));
    }

    /* ---------- Eksemplar: ubah & hapus banyak sekaligus ---------- */

    /** Ubah rak / kondisi / status beberapa eksemplar yang dicentang. Isian kosong = tidak diubah. */
    public function ubahMassal(Request $request)
    {
        $request->validate([
            'ids'     => ['required', 'array', 'min:1'],
            'ids.*'   => ['integer', 'exists:eksemplar_buku,id'],
            'id_rak'  => ['nullable', 'exists:rak_buku,id'],
            'kondisi' => ['nullable', 'in:Bagus,Rusak,Hilang'],
            // "Dipinjam" hanya boleh diatur lewat transaksi peminjaman
            'status'  => ['nullable', 'in:Tersedia,Perawatan'],
        ], ['ids.required' => 'Pilih minimal satu eksemplar.']);

        $perubahan = array_filter($request->only(['id_rak', 'kondisi', 'status']), fn ($v) => $v !== null && $v !== '');
        if (! $perubahan) {
            throw ValidationException::withMessages(['ids' => 'Pilih minimal satu hal yang diubah: rak, kondisi, atau status.']);
        }

        $diubah = 0;
        $statusDilewati = [];

        DB::transaction(function () use ($request, $perubahan, &$diubah, &$statusDilewati) {
            $rows = Eksemplar::whereIn('id', $request->ids)->lockForUpdate()->get();

            foreach ($rows as $e) {
                $p = $perubahan;
                // Yang sedang dipinjam: rak & kondisi boleh diubah, status TIDAK (agar tidak terpinjam dua kali)
                if ($e->status === 'Dipinjam' && isset($p['status'])) {
                    unset($p['status']);
                    $statusDilewati[] = $e->kode_barcode;
                }
                if ($p) {
                    $e->update($p);
                    $diubah++;
                }
            }
            Book::whereIn('id', $rows->pluck('id_buku')->unique())->get()->each->sinkronStok();
        });

        $dilewatiTeks = $statusDilewati
            ? ' Status tidak diubah karena sedang dipinjam: '.$this->ringkas($statusDilewati).'.'
            : '';

        if ($diubah === 0) {
            throw ValidationException::withMessages(['ids' => 'Tidak ada yang diubah.'.$dilewatiTeks.' Eksemplar yang sedang dipinjam hanya bisa diubah rak atau kondisinya.']);
        }

        return back()->with('ok', "$diubah dari ".count($request->ids).' eksemplar diperbarui.'.$dilewatiTeks);
    }

    /** Hapus beberapa eksemplar yang dicentang. Yang sedang dipinjam atau pernah dipinjam dilewati (dengan alasannya). */
    public function hapusMassal(Request $request)
    {
        $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:eksemplar_buku,id'],
        ], ['ids.required' => 'Pilih minimal satu eksemplar.']);

        $rows = Eksemplar::whereIn('id', $request->ids)->get();
        $berhasil = 0;
        $dilewati = [];

        foreach ($rows as $e) {
            if ($e->status === 'Dipinjam') {
                $dilewati[] = "{$e->kode_barcode} (sedang dipinjam)";

                continue;
            }
            try {
                $e->delete();
                $berhasil++;
            } catch (QueryException $ex) {
                // FK RESTRICT dari detail_peminjaman: eksemplar pernah dipinjam
                $dilewati[] = "{$e->kode_barcode} (pernah dipinjam)";
            }
        }
        Book::whereIn('id', $rows->pluck('id_buku')->unique())->get()->each->sinkronStok();

        $tambahan = $dilewati
            ? ' Dilewati '.count($dilewati).': '.$this->ringkas($dilewati).'. Eksemplar yang pernah dipinjam tidak bisa dihapus; ubah status/kondisinya (mis. Perawatan atau Hilang) agar tidak dipinjam lagi.'
            : '';

        if ($berhasil === 0) {
            throw ValidationException::withMessages(['ids' => 'Tidak ada eksemplar yang dihapus.'.$tambahan]);
        }

        return back()->with('ok', "$berhasil dari ".count($request->ids).' eksemplar dihapus.'.$tambahan);
    }

    /** Daftar pendek untuk pesan: 8 pertama, sisanya "dan N lainnya". */
    private function ringkas(array $daftar): string
    {
        $teks = implode(', ', array_slice($daftar, 0, 8));

        return count($daftar) > 8 ? $teks.' dan '.(count($daftar) - 8).' lainnya' : $teks;
    }

    /** Nomor urut terbesar tiap buku: [id_buku => nomor] dari angka paling belakang barcode (satu query). */
    private function nomorTerakhir(): array
    {
        return Eksemplar::selectRaw('id_buku, MAX(CAST(REGEXP_SUBSTR(kode_barcode, \'[0-9]+$\') AS UNSIGNED)) as terakhir')
            ->groupBy('id_buku')->pluck('terakhir', 'id_buku')->map(fn ($v) => (int) $v)->all();
    }

    /** Teks pilihan buku dengan pembeda untuk judul yang sama: edisi, tahun, penerbit, dan ISBN. */
    private function labelBuku(Book $b): string
    {
        $rincian = array_filter([$b->edisi, $b->tahun_terbit, $b->publisher?->nama_penerbit, $b->isbn ? 'ISBN '.$b->isbn : null],
            fn ($v) => $v !== null && $v !== '');

        return $b->judul.($rincian ? ' — '.implode(' · ', $rincian) : '');
    }

    /** Awalan barcode yang sudah terpakai: [AWALAN_BESAR => [id_buku, ...]] (satu query). */
    private function petaPrefix(): array
    {
        return Eksemplar::selectRaw('id_buku, UPPER(REGEXP_REPLACE(kode_barcode, \'[0-9]+$\', \'\')) as pre')
            ->groupBy('id_buku', 'pre')->get()
            ->groupBy('pre')->map(fn ($g) => $g->pluck('id_buku')->map(fn ($i) => (int) $i)->all())->all();
    }

    private function simpan(Request $request, string $tab, ?int $id): string
    {
        return match ($tab) {
            'buku'      => $this->simpanBuku($request, $id),
            'eksemplar' => $this->simpanEksemplar($request, $id),
            'ebook'     => $this->simpanEbook($request, $id),
        };
    }

    private function hapus(string $tab, int $id): string
    {
        switch ($tab) {
            case 'buku':
                Book::findOrFail($id)->delete(); // soft delete

                return 'Buku dihapus.';
            case 'eksemplar':
                $e = Eksemplar::with('buku')->findOrFail($id);
                if ($e->status === 'Dipinjam') {
                    throw ValidationException::withMessages(['hapus' => 'Eksemplar sedang dipinjam, tidak bisa dihapus.']);
                }
                try {
                    $e->delete();
                } catch (\Illuminate\Database\QueryException $ex) {
                    // FK RESTRICT dari detail_peminjaman: eksemplar sudah punya riwayat
                    throw ValidationException::withMessages(['hapus' => 'Eksemplar punya riwayat peminjaman, ubah statusnya saja.']);
                }
                $e->buku->sinkronStok();

                return 'Eksemplar dihapus.';
            default: // ebook
                $e = Ebook::findOrFail($id);
                Storage::disk('public')->delete($e->file_ebook);
                $e->delete();

                return 'E-book dihapus.';
        }
    }

    /* ---------- Buku ---------- */

    private function simpanBuku(Request $request, ?int $id): string
    {
        $data = $request->validate([
            'judul'          => ['required', 'max:255'],
            'isbn'           => ['required', 'max:20', Rule::unique('books', 'isbn')->ignore($id)],
            'tahun_terbit'   => ['required', 'integer', 'between:1900,'.(date('Y') + 1)],
            'publisher_id'   => ['required', 'exists:publishers,id'],
            'edisi'          => ['nullable', 'max:100'],
            'jumlah_halaman' => ['required', 'integer', 'min:1'],
            'bahasa'         => ['nullable', 'max:50'],
            'sinopsis'       => ['nullable'],
            'cover'          => ['nullable', 'image', 'max:2048'],
            'penulis'        => ['required', 'array', 'min:1'],
            'penulis.*'      => ['exists:authors,id'],
            'kategori'       => ['required', 'array', 'min:1'],
            'kategori.*'     => ['exists:categories,id'],
        ]);

        $payload = collect($data)->only([
            'judul', 'isbn', 'tahun_terbit', 'publisher_id', 'edisi', 'jumlah_halaman', 'bahasa', 'sinopsis',
        ])->all();

        DB::transaction(function () use ($request, $data, $payload, $id) {
            $book = $id ? Book::findOrFail($id) : null;

            if ($request->hasFile('cover')) {
                if ($book && $book->cover_image) {
                    Storage::disk('public')->delete($book->cover_image);
                }
                $payload['cover_image'] = $request->file('cover')->store('covers', 'public');
            }

            if ($book) {
                $book->update($payload);
            } else {
                $book = Book::create($payload + ['cover_image' => '']);
            }
            $book->authors()->sync($data['penulis']);
            $book->categories()->sync($data['kategori']);
        });

        return $id ? 'Buku diperbarui.' : 'Buku ditambahkan. Tambahkan eksemplarnya di tab Eksemplar.';
    }

    /* ---------- Eksemplar ---------- */

    private function simpanEksemplar(Request $request, ?int $id): string
    {
        // Ubah satu eksemplar
        if ($id) {
            $e = Eksemplar::findOrFail($id);
            $e->update($request->validate([
                'id_rak'  => ['required', 'exists:rak_buku,id'],
                'kondisi' => ['required', 'in:Bagus,Rusak,Hilang'],
                'status'  => ['required', 'in:Tersedia,Dipinjam,Perawatan'],
            ]));
            $e->buku->sinkronStok();

            return 'Eksemplar diperbarui.';
        }

        // Tambah banyak sekaligus (bulk insert)
        $data = $request->validate([
            'id_buku'        => ['required', 'exists:books,id'],
            'id_rak'         => ['required', 'exists:rak_buku,id'],
            'kondisi'        => ['required', 'in:Bagus,Rusak,Hilang'],
            'status'         => ['required', 'in:Tersedia,Dipinjam,Perawatan'],
            'jumlah'         => ['nullable', 'integer', 'min:1', 'max:500'],
            'barcode_manual' => ['nullable', 'string'],
        ]);

        $manual = preg_split('/[\s,;]+/', trim((string) ($data['barcode_manual'] ?? '')), -1, PREG_SPLIT_NO_EMPTY);

        if ($manual) {
            // Mode daftar barcode: tempel barcode sendiri (satu per baris)
            if (count($manual) > 500) {
                throw ValidationException::withMessages(['barcode_manual' => 'Maksimal 500 barcode sekali input.']);
            }
            $dobel = array_keys(array_filter(array_count_values($manual), fn ($n) => $n > 1));
            if ($dobel) {
                throw ValidationException::withMessages(['barcode_manual' => 'Barcode dobel di daftar: '.implode(', ', $dobel)]);
            }
            $ada = Eksemplar::whereIn('kode_barcode', $manual)->pluck('kode_barcode')->all();
            if ($ada) {
                throw ValidationException::withMessages(['barcode_manual' => 'Barcode sudah terdaftar: '.implode(', ', $ada)]);
            }
            $codes = $manual;
        } else {
            // Mode otomatis: INISIAL-KODE-NOMOR, mis. MPE-K7Q-0001 (nomor per buku, lanjut dari yang terbesar)
            if (empty($data['jumlah'])) {
                throw ValidationException::withMessages(['jumlah' => 'Isi jumlah salinan, atau tempel daftar barcode.']);
            }
            $buku = Book::findOrFail($data['id_buku']);
            $prefix = PrefixBarcode::untukBuku($buku->id, $buku->judul, (string) $buku->isbn, $this->petaPrefix());
            $terakhir = (int) (Eksemplar::where('id_buku', $buku->id)->pluck('kode_barcode')
                ->map(fn ($k) => preg_match('/(\d+)$/', $k, $m) ? (int) $m[1] : 0)->max() ?? 0);

            $codes = [];
            for ($i = 1; $i <= (int) $data['jumlah']; $i++) {
                $codes[] = sprintf('%s%04d', $prefix, $terakhir + $i);
            }
            $ada = Eksemplar::whereIn('kode_barcode', $codes)->pluck('kode_barcode')->all();
            if ($ada) {
                throw ValidationException::withMessages(['jumlah' => 'Barcode sudah terdaftar: '.implode(', ', $ada)]);
            }
        }

        // Satu query INSERT untuk semua baris
        DB::transaction(function () use ($data, $codes) {
            Eksemplar::insert(array_map(fn ($kode) => [
                'id_buku'      => $data['id_buku'],
                'id_rak'       => $data['id_rak'],
                'kode_barcode' => $kode,
                'kondisi'      => $data['kondisi'],
                'status'       => $data['status'],
            ], $codes));
        });
        Book::findOrFail($data['id_buku'])->sinkronStok();

        $n = count($codes);

        return $n === 1
            ? "Eksemplar {$codes[0]} ditambahkan."
            : "$n eksemplar ditambahkan ({$codes[0]} s.d. ".end($codes).').';
    }

    /* ---------- E-book ---------- */

    private function simpanEbook(Request $request, ?int $id): string
    {
        abort_if($id, 404); // e-book tidak diubah, cukup hapus lalu unggah ulang

        $request->validate([
            'id_buku' => ['required', 'exists:books,id'],
            'file'    => ['required', 'file', 'mimes:pdf,epub,mobi', 'max:51200'],
        ]);

        $file = $request->file('file');
        Ebook::create([
            'id_buku'     => $request->id_buku,
            'file_ebook'  => $file->store('ebooks', 'public'),
            'format_file' => strtolower($file->getClientOriginalExtension()),
            'ukuran_file' => round($file->getSize() / 1048576, 2), // MB
        ]);

        return 'E-book diunggah.';
    }
}
