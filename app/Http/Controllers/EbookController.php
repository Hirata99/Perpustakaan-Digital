<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Ebook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EbookController extends Controller
{
    public function index()
    {
        return view('ebooks.index', [
            'rows'  => Ebook::with('buku')->orderByDesc('id')->paginate(15),
            'books' => Book::orderBy('judul')->get(['id', 'judul']),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_buku' => ['required', 'exists:books,id'],
            'file'    => ['required', 'file', 'mimes:pdf,epub,mobi', 'max:51200'],
        ]);

        $file = $request->file('file');
        $path = $file->store('ebooks', 'public');

        Ebook::create([
            'id_buku'     => $request->id_buku,
            'file_ebook'  => $path,
            'format_file' => strtolower($file->getClientOriginalExtension()),
            'ukuran_file' => round($file->getSize() / 1048576, 2), // MB
        ]);

        return back()->with('ok', 'E-book diunggah.');
    }

    public function destroy(Ebook $ebook)
    {
        Storage::disk('public')->delete($ebook->file_ebook);
        $ebook->delete();

        return back()->with('ok', 'E-book dihapus.');
    }

    /** Dipakai anggota & staf dari halaman katalog. */
    public function download(Ebook $ebook)
    {
        abort_unless(Storage::disk('public')->exists($ebook->file_ebook), 404, 'File e-book tidak ditemukan.');

        $nama = str($ebook->buku->judul)->slug().'.'.$ebook->format_file;

        return Storage::disk('public')->download($ebook->file_ebook, $nama);
    }
}
