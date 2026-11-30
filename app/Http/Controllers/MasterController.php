<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\Category;
use App\Models\Publisher;
use App\Models\Rak;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;

/** CRUD generik untuk Penulis, Penerbit, Kategori, dan Rak. */
class MasterController extends Controller
{
    private function config(string $type): array
    {
        return [
            'authors' => [
                'judul' => 'Penulis', 'model' => Author::class,
                'fields' => ['nama_penulis' => ['Nama penulis', 'text']],
                'rules' => ['nama_penulis' => ['required', 'max:150']],
            ],
            'publishers' => [
                'judul' => 'Penerbit', 'model' => Publisher::class,
                'fields' => ['nama_penerbit' => ['Nama penerbit', 'text']],
                'rules' => ['nama_penerbit' => ['required', 'max:150']],
            ],
            'categories' => [
                'judul' => 'Kategori', 'model' => Category::class,
                'fields' => ['nama_kategori' => ['Nama kategori', 'text']],
                'rules' => ['nama_kategori' => ['required', 'max:100']],
            ],
            'rak' => [
                'judul' => 'Rak', 'model' => Rak::class,
                'fields' => [
                    'kode_rak' => ['Kode rak', 'text'],
                    'nama_rak' => ['Nama rak', 'text'],
                    'deskripsi_lokasi' => ['Deskripsi lokasi', 'text'],
                ],
                'rules' => [
                    'kode_rak' => ['required', 'max:100'],
                    'nama_rak' => ['required', 'max:100'],
                    'deskripsi_lokasi' => ['nullable'],
                ],
            ],
        ][$type] ?? abort(404);
    }

    public function index(string $type)
    {
        $c = $this->config($type);

        return view('master.index', [
            'type' => $type, 'c' => $c,
            'rows' => $c['model']::orderBy('id')->paginate(15),
        ]);
    }

    public function store(Request $request, string $type)
    {
        $c = $this->config($type);
        $data = $request->validate($c['rules']);
        if ($type === 'rak') {
            $request->validate(['kode_rak' => 'unique:rak_buku,kode_rak']);
        }
        $c['model']::create($data);

        return back()->with('ok', $c['judul'].' ditambahkan.');
    }

    public function update(Request $request, string $type, int $id)
    {
        $c = $this->config($type);
        $data = $request->validate($c['rules']);
        if ($type === 'rak') {
            $request->validate(['kode_rak' => 'unique:rak_buku,kode_rak,'.$id]);
        }
        $c['model']::findOrFail($id)->update($data);

        return back()->with('ok', $c['judul'].' diperbarui.');
    }

    public function destroy(string $type, int $id)
    {
        $c = $this->config($type);
        try {
            $c['model']::findOrFail($id)->delete();
        } catch (QueryException $e) {
            // FK ON DELETE RESTRICT (mis. rak masih dipakai eksemplar, kategori masih dipakai buku)
            return back()->withErrors(['hapus' => $c['judul'].' masih dipakai data lain, tidak bisa dihapus.']);
        }

        return back()->with('ok', $c['judul'].' dihapus.');
    }
}
