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
use Illuminate\Support\Facades\Cache;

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
                    ->orderBy('judul')
                    ->paginate(10)
                    ->withQueryString(),
                'edit'       => $request->edit ? Book::with(['authors', 'categories'])->findOrFail($request->edit) : new Book(),
                'publishers' => Publisher::orderBy('nama_penerbit')->get(),
                'authors'    => Author::orderBy('nama_penulis')->get(),
                'categories' => Category::orderBy('nama_kategori')->get(),
            ];

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'html' => view('koleksi.partials.buku-list', [
                        'books' => $data['books'],
                    ])->render(),
                ]);
            }
        } elseif ($tab === 'eksemplar') {
            $books = Book::with('publisher')
                ->orderBy('judul')
                ->orderBy('tahun_terbit')
                ->get(['id', 'judul', 'isbn', 'tahun_terbit', 'edisi', 'publisher_id']);
            $peta = $this->petaPrefix();
            $terakhir = $this->nomorTerakhir();

            $data += [
                'rows' => Eksemplar::with(['buku', 'rak'])
                    ->withCount('detailPeminjaman as riwayat')
                    ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('kode_barcode', 'like', "%$s%")
                        ->orWhereHas('buku', fn ($b) => $b->where('judul', 'like', "%$s%")->orWhere('isbn', 'like', "%$s%"))))
                    ->orderByDesc('id')
                    ->paginate(15)
                    ->withQueryString(),
                'books'        => $books,
                'raks'         => Rak::orderBy('kode_rak')->get(),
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

        return view('koleksi.index', $data);
    }

    public function store(Request $request, string $tab)
    {
        $this->cek($tab);

        if ($tab === 'buku') {
            $hasil = $this->validasiBukuManual($request, null);
            if (! empty($hasil['errors'])) {
                return back()
                    ->withInput()
                    ->with('pesan_validasi', $hasil['errors']);
            }
            $simpan = $this->simpanBukuDenganData($request, $hasil['data'], null);
            if (is_array($simpan)) {
                return back()
                    ->withInput()
                    ->with('pesan_validasi', $simpan);
            }

            return redirect()->route('koleksi', ['tab' => 'buku'])->with('ok', $simpan);
        }
    }

    public function update(Request $request, string $tab, int $id)
    {
        $this->cek($tab);

        if ($tab === 'buku') {
            $hasil = $this->validasiBukuManual($request, $id);
            if (! empty($hasil['errors'])) {
                return back()
                    ->withInput()
                    ->with('pesan_validasi', $hasil['errors']);
            }
            $simpan = $this->simpanBukuDenganData($request, $hasil['data'], $id);
            if (is_array($simpan)) {
                return back()
                    ->withInput()
                    ->with('pesan_validasi', $simpan);
            }

            return redirect()->route('koleksi', ['tab' => 'buku'])->with('ok', $simpan);
        }

        return redirect()->route('koleksi', ['tab' => $tab])->with('ok', $this->simpan($request, $tab, $id));
    }

    public function destroy(string $tab, int $id)
    {
        $this->cek($tab);

        return redirect()->route('koleksi', ['tab' => $tab])->with('ok', $this->hapus($tab, $id));
    }

    /* ---------- Eksemplar: ubah & hapus banyak sekaligus ---------- */

    public function ubahMassal(Request $request)
    {
        $request->validate([
            'ids'     => ['required', 'array', 'min:1'],
            'ids.*'   => ['integer', 'exists:eksemplar_buku,id'],
            'id_rak'  => ['nullable', 'exists:rak_buku,id'],
            'kondisi' => ['nullable', 'in:Bagus,Rusak,Hilang'],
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
            throw ValidationException::withMessages([
                'ids' => 'Tidak ada yang diubah.'.$dilewatiTeks.' Eksemplar yang sedang dipinjam hanya bisa diubah rak atau kondisinya.',
            ]);
        }

        return back()->with('ok', "$diubah dari ".count($request->ids).' eksemplar diperbarui.'.$dilewatiTeks);
    }

    public function hapusMassal(Request $request)
    {
        $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:eksemplar_buku,id'],
        ], ['ids.required' => 'Pilih minimal satu eksemplar.']);

        $rows = Eksemplar::whereIn('id', $request->ids)->get();
        $berhasil = 0;
        $dilewati = [];
        $bukuTerdampak = [];

        foreach ($rows as $e) {
            if ($e->status === 'Dipinjam') {
                $dilewati[] = "{$e->kode_barcode} (sedang dipinjam)";

                continue;
            }
            try {
                $idBuku = $e->id_buku;
                $e->delete();
                $berhasil++;
                $bukuTerdampak[$idBuku] = true;
            } catch (QueryException $ex) {
                $dilewati[] = "{$e->kode_barcode} (pernah dipinjam)";
            }
        }

        if ($bukuTerdampak) {
            Book::whereIn('id', array_keys($bukuTerdampak))->get()->each->sinkronStok();
        }

        $tambahan = $dilewati
            ? ' Dilewati '.count($dilewati).': '.$this->ringkas($dilewati).'. Eksemplar yang pernah dipinjam tidak bisa dihapus; ubah status/kondisinya (mis. Perawatan atau Hilang) agar tidak dipinjam lagi.'
            : '';

        if ($berhasil === 0) {
            throw ValidationException::withMessages(['ids' => 'Tidak ada eksemplar yang dihapus.'.$tambahan]);
        }

        return back()->with('ok', "$berhasil dari ".count($request->ids).' eksemplar dihapus.'.$tambahan);
    }

    private function ringkas(array $daftar): string
    {
        $teks = implode(', ', array_slice($daftar, 0, 8));

        return count($daftar) > 8 ? $teks.' dan '.(count($daftar) - 8).' lainnya' : $teks;
    }

    private function nomorTerakhir(): array
    {
        return Eksemplar::selectRaw('id_buku, MAX(CAST(REGEXP_SUBSTR(kode_barcode, \'[0-9]+$\') AS UNSIGNED)) as terakhir')
            ->groupBy('id_buku')
            ->pluck('terakhir', 'id_buku')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    private function labelBuku(Book $b): string
    {
        $rincian = array_filter(
            [$b->edisi, $b->tahun_terbit, $b->publisher?->nama_penerbit, $b->isbn ? 'ISBN '.$b->isbn : null],
            fn ($v) => $v !== null && $v !== ''
        );

        return $b->judul.($rincian ? ' — '.implode(' · ', $rincian) : '');
    }

    private function petaPrefix(): array
    {
        return Eksemplar::selectRaw('id_buku, UPPER(REGEXP_REPLACE(kode_barcode, \'[0-9]+$\', \'\')) as pre')
            ->groupBy('id_buku', 'pre')
            ->get()
            ->groupBy('pre')
            ->map(fn ($g) => $g->pluck('id_buku')->map(fn ($i) => (int) $i)->all())
            ->all();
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
                Book::findOrFail($id)->delete();

                return 'Buku dihapus.';
            case 'eksemplar':
                $e = Eksemplar::with('buku')->findOrFail($id);
                if ($e->status === 'Dipinjam') {
                    throw ValidationException::withMessages(['hapus' => 'Eksemplar sedang dipinjam, tidak bisa dihapus.']);
                }
                try {
                    $e->delete();
                } catch (QueryException $ex) {
                    throw ValidationException::withMessages(['hapus' => 'Eksemplar punya riwayat peminjaman, ubah statusnya saja.']);
                }
                $e->buku?->sinkronStok();

                return 'Eksemplar dihapus.';
            default:
                $e = Ebook::findOrFail($id);
                if ($e->file_ebook) {
                    Storage::disk('public')->delete($e->file_ebook);
                }
                $e->delete();

                return 'E-book dihapus.';
        }
    }

    /* ---------- Buku ---------- */

    private function validasiBukuManual(Request $request, ?int $id): array
    {
        $gagal = [];

        $judul = trim((string) $request->input('judul', ''));
        if ($judul === '') {
            $gagal['judul'] = 'Judul buku wajib diisi.';
        } elseif (mb_strlen($judul) > 255) {
            $gagal['judul'] = 'Judul buku maksimal 255 karakter.';
        }

        $isbn = trim((string) $request->input('isbn', ''));
        if ($isbn === '') {
            $gagal['isbn'] = 'ISBN wajib diisi.';
        } elseif (! preg_match('/^[0-9-]{1,13}$/', $isbn)) {
            $gagal['isbn'] = 'ISBN maksimal 13 karakter dan hanya boleh berisi angka serta tanda hubung (-).';
        } elseif (Book::where('isbn', $isbn)->when($id, fn ($q) => $q->where('id', '!=', $id))->exists()) {
            $gagal['isbn'] = 'ISBN ini sudah terdaftar pada buku lain.';
        }

        $tahun = $request->input('tahun_terbit');
        $batasTahun = (int) date('Y') + 1;
        if ($tahun === null || $tahun === '') {
            $gagal['tahun_terbit'] = 'Tahun terbit wajib diisi.';
        } elseif (! is_numeric($tahun) || (int) $tahun < 1900 || (int) $tahun > $batasTahun) {
            $gagal['tahun_terbit'] = "Tahun terbit harus antara 1900 sampai {$batasTahun}.";
        }

        $publisherId = $request->input('publisher_id');
        if ($publisherId === null || $publisherId === '') {
            $gagal['publisher_id'] = 'Pilih penerbit terlebih dahulu.';
        } elseif (! Publisher::whereKey($publisherId)->exists()) {
            $gagal['publisher_id'] = 'Penerbit yang dipilih tidak valid.';
        }

        $halaman = $request->input('jumlah_halaman');
        if ($halaman === null || $halaman === '') {
            $gagal['jumlah_halaman'] = 'Jumlah halaman wajib diisi.';
        } elseif (! is_numeric($halaman) || (int) $halaman < 1) {
            $gagal['jumlah_halaman'] = 'Jumlah halaman minimal 1.';
        }

        $edisi = $request->input('edisi');
        if ($edisi !== null && $edisi !== '' && mb_strlen((string) $edisi) > 100) {
            $gagal['edisi'] = 'Edisi maksimal 100 karakter.';
        }

        $bahasa = $request->input('bahasa');
        if ($bahasa !== null && $bahasa !== '' && mb_strlen((string) $bahasa) > 50) {
            $gagal['bahasa'] = 'Bahasa maksimal 50 karakter.';
        }

        $penulis = array_values(array_unique(array_filter(
            (array) $request->input('penulis', []),
            fn ($v) => $v !== null && $v !== ''
        )));
        if (count($penulis) === 0) {
            $gagal['penulis'] = 'Pilih minimal satu penulis.';
        } elseif (Author::whereIn('id', $penulis)->count() !== count($penulis)) {
            $gagal['penulis'] = 'Ada pilihan penulis yang tidak valid.';
        }

        $kategori = array_values(array_unique(array_filter(
            (array) $request->input('kategori', []),
            fn ($v) => $v !== null && $v !== ''
        )));
        if (count($kategori) === 0) {
            $gagal['kategori'] = 'Pilih minimal satu kategori.';
        } elseif (Category::whereIn('id', $kategori)->count() !== count($kategori)) {
            $gagal['kategori'] = 'Ada pilihan kategori yang tidak valid.';
        }

        if ($request->hasFile('cover')) {
            $cover = $request->file('cover');
            $eks = strtolower($cover->getClientOriginalExtension());
            if (! $cover->isValid() || ! in_array($eks, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                $gagal['cover'] = 'File cover harus berupa gambar (JPG, PNG, WebP, atau GIF).';
            } elseif ($cover->getSize() > 2 * 1024 * 1024) {
                $gagal['cover'] = 'Ukuran file cover maksimal 2 MB.';
            }
        }

        return [
            'errors' => $gagal,
            'data'   => [
                'judul'          => $judul,
                'isbn'           => $isbn,
                'tahun_terbit'   => is_numeric($tahun) ? (int) $tahun : 0,
                'publisher_id'   => is_numeric($publisherId) ? (int) $publisherId : null,
                'edisi'          => $edisi !== null && $edisi !== '' ? trim((string) $edisi) : null,
                'jumlah_halaman' => is_numeric($halaman) ? (int) $halaman : 0,
                'bahasa'         => $bahasa !== null && $bahasa !== '' ? trim((string) $bahasa) : null,
                'sinopsis'       => $request->input('sinopsis'),
                'penulis'        => array_map('intval', $penulis),
                'kategori'       => array_map('intval', $kategori),
            ],
        ];
    }

    private function simpanBukuDenganData(Request $request, array $data, ?int $id): string|array
    {
        $isbnKey = trim((string) ($data['isbn'] ?? ''));
        $judulKey = mb_strtolower(trim((string) ($data['judul'] ?? '')));
        $modeKey = $id ? 'update:' . $id : 'create';
        $userKey = auth()->id() ?? 'guest';
        $lockKey = "koleksi_buku:{$userKey}:{$modeKey}:" . md5($isbnKey . '|' . $judulKey);

        $lock = Cache::lock($lockKey, 5);

        if (! $lock->get()) {
            return [
                'judul' => 'Permintaan penyimpanan sedang diproses, mohon tunggu sebentar dan jangan klik tombol simpan berulang.',
            ];
        }

        $payload = collect($data)->only([
            'judul', 'isbn', 'tahun_terbit', 'publisher_id', 'edisi', 'jumlah_halaman', 'bahasa', 'sinopsis',
        ])->all();

        try {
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
        } finally {
            optional($lock)->release();
        }

        return $id ? 'Buku diperbarui.' : 'Buku ditambahkan. Tambahkan eksemplarnya di tab Eksemplar.';
    }

    private function simpanBuku(Request $request, ?int $id): string
    {
        $hasil = $this->validasiBukuManual($request, $id);
        if (! empty($hasil['errors'])) {
            throw ValidationException::withMessages($hasil['errors']);
        }

        return $this->simpanBukuDenganData($request, $hasil['data'], $id);
    }

    private function dataFormBuku(Book $book): array
    {
        return [
            'edit'                => $book,
            'publishers'          => Publisher::orderBy('nama_penerbit')->get(),
            'authors'             => Author::orderBy('nama_penulis')->get(),
            'categories'          => Category::orderBy('nama_kategori')->get(),
            'selectedAuthorIds'   => $book->exists ? $book->authors->pluck('id')->map(fn ($v) => (string) $v)->all() : [],
            'selectedCategoryIds' => $book->exists ? $book->categories->pluck('id')->map(fn ($v) => (string) $v)->all() : [],
        ];
    }

    public function createBuku()
    {
        return view('koleksi.buku-form', $this->dataFormBuku(new Book()));
    }

    public function editBuku(int $id)
    {
        $book = Book::with(['authors', 'categories'])->findOrFail($id);

        return view('koleksi.buku-form', $this->dataFormBuku($book));
    }


   /* ---------- Eksemplar per Buku ---------- */

    public function eksemplarBuku(Request $request, Book $book)
    {
        $book->loadMissing(['publisher', 'authors', 'categories']);

        $peta = $this->petaPrefix();
        $prefix = PrefixBarcode::untukBuku($book->id, $book->judul, (string) $book->isbn, $peta);
        $terakhir = (int) (Eksemplar::where('id_buku', $book->id)
            ->pluck('kode_barcode')
            ->map(fn ($k) => preg_match('/(\d+)$/', $k, $m) ? (int) $m[1] : 0)
            ->max() ?? 0);

        $rows = Eksemplar::with('rak')
            ->withCount('detailPeminjaman as riwayat')
            ->where('id_buku', $book->id)
            ->when($request->q, fn ($q, $s) => $q->where('kode_barcode', 'like', "%{$s}%"))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('koleksi.buku-eksemplar', [
            'book'         => $book,
            'rows'         => $rows,
            'raks'         => Rak::orderBy('kode_rak')->get(),
            'prefixBuku'   => $prefix,
            'nomorBerikut' => $terakhir + 1,
        ]);
    }

    public function storeEksemplarBuku(Request $request, Book $book)
    {
        $data = $request->validate([
            'id_rak'         => ['required', 'exists:rak_buku,id'],
            'kondisi'        => ['required', 'in:Bagus,Rusak,Hilang'],
            'status'         => ['required', 'in:Tersedia,Dipinjam,Perawatan'],
            'jumlah'         => ['nullable', 'integer', 'min:1', 'max:500'],
            'barcode_manual' => ['nullable', 'string'],
        ]);

        $manual = preg_split('/[\s,;]+/', trim((string) ($data['barcode_manual'] ?? '')), -1, PREG_SPLIT_NO_EMPTY);

        if ($manual) {
            if (count($manual) > 500) {
                throw ValidationException::withMessages(['barcode_manual' => 'Maksimal 500 barcode sekali input.']);
            }
            $dobel = array_keys(array_filter(array_count_values($manual), fn ($n) => $n > 1));
            if ($dobel) {
                throw ValidationException::withMessages(['barcode_manual' => 'Barcode dobel di daftar: ' . implode(', ', $dobel)]);
            }
            $ada = Eksemplar::whereIn('kode_barcode', $manual)->pluck('kode_barcode')->all();
            if ($ada) {
                throw ValidationException::withMessages(['barcode_manual' => 'Barcode sudah terdaftar: ' . implode(', ', $ada)]);
            }
            $codes = $manual;
        } else {
            if (empty($data['jumlah'])) {
                throw ValidationException::withMessages(['jumlah' => 'Isi jumlah salinan, atau tempel daftar barcode.']);
            }
            $prefix = PrefixBarcode::untukBuku($book->id, $book->judul, (string) $book->isbn, $this->petaPrefix());
            $terakhir = (int) (Eksemplar::where('id_buku', $book->id)
                ->pluck('kode_barcode')
                ->map(fn ($k) => preg_match('/(\d+)$/', $k, $m) ? (int) $m[1] : 0)
                ->max() ?? 0);

            $codes = [];
            for ($i = 1; $i <= (int) $data['jumlah']; $i++) {
                $codes[] = sprintf('%s%04d', $prefix, $terakhir + $i);
            }
            $ada = Eksemplar::whereIn('kode_barcode', $codes)->pluck('kode_barcode')->all();
            if ($ada) {
                throw ValidationException::withMessages(['jumlah' => 'Barcode sudah terdaftar: ' . implode(', ', $ada)]);
            }
        }

        DB::transaction(function () use ($book, $data, $codes) {
            Eksemplar::insert(array_map(fn ($kode) => [
                'id_buku'      => $book->id,
                'id_rak'       => $data['id_rak'],
                'kode_barcode' => $kode,
                'kondisi'      => $data['kondisi'],
                'status'       => $data['status'],
            ], $codes));
        });

        $book->sinkronStok();

        $n = count($codes);
        $pesan = $n === 1
            ? "Eksemplar {$codes[0]} ditambahkan."
            : "{$n} eksemplar ditambahkan ({$codes[0]} s.d. " . end($codes) . ').';

        return redirect()
            ->route('koleksi.buku.eksemplar', $book->id)
            ->with('ok', $pesan);
    }

    public function updateEksemplarBuku(Request $request, Book $book, Eksemplar$eksemplar)
    {
        abort_unless((int) $eksemplar->id_buku === (int)$book->id, 404);

        $validated = $request->validate([
            'id_rak'  => ['required', 'integer', 'exists:rak_buku,id'],
            'kondisi' => ['required', 'in:Bagus,Rusak,Hilang'],
            'status'  => ['required', 'in:Tersedia,Dipinjam,Perawatan'],
        ]);

        if ($eksemplar->status === 'Dipinjam' &&$validated['status'] !== 'Dipinjam') {
            return back()
                ->withErrors(['status' => 'Status eksemplar yang sedang dipinjam tidak bisa diubah langsung dari sini.'], 'editEksemplar')
                ->withInput();
        }

        $eksemplar->update([
            'id_rak' => $validated['id_rak'] ?? null,
            'kondisi' => $validated['kondisi'],
            'status' => $validated['status'],
        ]);

        if (method_exists($book, 'sinkronStok')) {$book->sinkronStok();
        }

        return redirect()
            ->route('koleksi.buku.eksemplar', $book->id)
            ->with('ok', 'Eksemplar ' . $eksemplar->kode_barcode . ' berhasil diperbarui.');
    }

    public function destroyEksemplarBuku(Book $book, Eksemplar $eksemplar)
    {
        abort_unless((int) $eksemplar->id_buku === (int) $book->id, 404);

        if ($eksemplar->status === 'Dipinjam' || $eksemplar->detailPeminjaman()->exists()) {
            return redirect()
                ->route('koleksi.buku.eksemplar', $book->id)
                ->withErrors(['eksemplar' => "Eksemplar {$eksemplar->kode_barcode} tidak bisa dihapus karena sedang dipinjam atau memiliki riwayat transaksi."]);
        }

        DB::transaction(function () use ($eksemplar, $book) {
            $eksemplar->delete();
            $book->sinkronStok();
        });

        return redirect()
            ->route('koleksi.buku.eksemplar', $book->id)
            ->with('ok', "Eksemplar {$eksemplar->kode_barcode} berhasil dihapus.");
    }


    /* ---------- E-book ---------- */

    private function simpanEbook(Request $request, ?int $id): string
    {
        abort_if($id, 404);

        $request->validate([
            'id_buku' => ['required', 'exists:books,id'],
            'file'    => ['required', 'file', 'mimes:pdf,epub,mobi', 'max:51200'],
        ]);

        $file = $request->file('file');
        Ebook::create([
            'id_buku'     => $request->id_buku,
            'file_ebook'  => $file->store('ebooks', 'public'),
            'format_file' => strtolower($file->getClientOriginalExtension()),
            'ukuran_file' => round($file->getSize() / 1048576, 2),
        ]);

        return 'E-book diunggah.';
    }
}