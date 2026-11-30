<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;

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
}
