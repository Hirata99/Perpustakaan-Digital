<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use App\Models\Ebook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class KatalogController extends Controller
{
    public function index(Request $request)
    {
        $books = Book::with(['authors', 'categories', 'publisher'])->withCount('ebooks')
            ->when($request->q, function ($q, $s) {
                $q->where(fn ($w) => $w->where('judul', 'like', "%$s%")
                    ->orWhere('isbn', 'like', "%$s%")
                    ->orWhereHas('authors', fn ($a) => $a->where('nama_penulis', 'like', "%$s%")));
            })
            ->when($request->kategori, fn ($q, $k) => $q->whereHas('categories', fn ($c) => $c->where('categories.id', $k)))
            ->orderBy('judul')->paginate(12)->withQueryString();

        return view('katalog.index', [
            'books'      => $books,
            'categories' => Category::orderBy('nama_kategori')->get(),
        ]);
    }

    public function show(Book $book)
    {
        $book->load(['authors', 'categories', 'publisher', 'ebooks', 'eksemplar.rak']);

        return view('katalog.show', compact('book'));
    }

    /** Unduh e-book (semua peran yang sudah login). */
    public function unduh(Ebook $ebook)
    {
        abort_unless(Storage::disk('public')->exists($ebook->file_ebook), 404, 'File e-book tidak ditemukan.');

        return Storage::disk('public')->download($ebook->file_ebook, str($ebook->buku->judul)->slug().'.'.$ebook->format_file);
    }
}
