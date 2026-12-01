<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\Category;
use App\Models\Publisher;
use App\Models\Rak;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Master data (khusus admin): satu halaman dengan empat tab, yaitu Penulis, Penerbit, Kategori, dan Rak. */
class MasterController extends Controller
{
    private function master(string $tab): array
    {
        return [
            'penulis' => [
                'judul' => 'Penulis', 'ket' => 'Daftar penulis buku', 'model' => Author::class,
                'fields' => ['nama_penulis' => 'Nama penulis'],
                'rules' => ['nama_penulis' => ['required', 'max:150']],
            ],
            'penerbit' => [
                'judul' => 'Penerbit', 'ket' => 'Daftar penerbit buku', 'model' => Publisher::class,
                'fields' => ['nama_penerbit' => 'Nama penerbit'],
                'rules' => ['nama_penerbit' => ['required', 'max:150']],
            ],
            'kategori' => [
                'judul' => 'Kategori', 'ket' => 'Kategori atau genre untuk mengelompokkan buku', 'model' => Category::class,
                'fields' => ['nama_kategori' => 'Nama kategori'],
                'rules' => ['nama_kategori' => ['required', 'max:100']],
            ],
            'rak' => [
                'judul' => 'Rak', 'ket' => 'Lokasi penyimpanan fisik buku di perpustakaan', 'model' => Rak::class,
                'fields' => ['kode_rak' => 'Kode rak', 'nama_rak' => 'Nama rak', 'deskripsi_lokasi' => 'Deskripsi lokasi'],
                'rules' => ['kode_rak' => ['required', 'max:100'], 'nama_rak' => ['required', 'max:100'], 'deskripsi_lokasi' => ['nullable']],
            ],
        ][$tab] ?? abort(404);
    }

    public function index(Request $request)
    {
        $tab = $request->query('tab', 'penulis');
        $c = $this->master($tab); // 404 bila tab tidak dikenal

        return view('master', [
            'tab'  => $tab,
            'c'    => $c,
            'rows' => $c['model']::orderBy('id')->paginate(15)->withQueryString(),
        ]);
    }

    public function store(Request $request, string $tab)
    {
        $c = $this->master($tab);
        $c['model']::create($request->validate($this->rules($c, $tab, null)));

        return redirect()->route('master', ['tab' => $tab])->with('ok', $c['judul'].' ditambahkan.');
    }

    public function update(Request $request, string $tab, int $id)
    {
        $c = $this->master($tab);
        $c['model']::findOrFail($id)->update($request->validate($this->rules($c, $tab, $id)));

        return redirect()->route('master', ['tab' => $tab])->with('ok', $c['judul'].' diperbarui.');
    }

    public function destroy(string $tab, int $id)
    {
        $c = $this->master($tab);

        try {
            $c['model']::findOrFail($id)->delete();
        } catch (QueryException $e) {
            // FK ON DELETE RESTRICT (mis. rak masih dipakai eksemplar, kategori masih dipakai buku)
            throw ValidationException::withMessages(['hapus' => $c['judul'].' masih dipakai data lain, tidak bisa dihapus.']);
        }

        return redirect()->route('master', ['tab' => $tab])->with('ok', $c['judul'].' dihapus.');
    }

    private function rules(array $c, string $tab, ?int $id): array
    {
        $rules = $c['rules'];
        if ($tab === 'rak') {
            $rules['kode_rak'][] = Rule::unique('rak_buku', 'kode_rak')->ignore($id);
        }

        return $rules;
    }
}
