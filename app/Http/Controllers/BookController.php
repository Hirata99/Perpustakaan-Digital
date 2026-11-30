<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Publisher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class BookController extends Controller
{
    private function rules(?int $id = null): array
    {
        return [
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
        ];
    }

    public function index(Request $request)
    {
        $books = Book::with(['publisher', 'authors', 'categories'])
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('judul', 'like', "%$s%")->orWhere('isbn', 'like', "%$s%")))
            ->orderBy('judul')->paginate(12)->withQueryString();

        return view('books.index', compact('books'));
    }

    public function create()
    {
        return view('books.form', $this->options() + ['book' => new Book()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());

        DB::transaction(function () use ($request, $data) {
            $book = Book::create($this->bookData($request, $data) + ['cover_image' => '']);
            $book->authors()->sync($data['penulis']);
            $book->categories()->sync($data['kategori']);
        });

        return redirect()->route('books.index')->with('ok', 'Buku ditambahkan. Tambahkan eksemplar di menu Eksemplar.');
    }

    public function edit(Book $book)
    {
        $book->load(['authors', 'categories']);

        return view('books.form', $this->options() + ['book' => $book]);
    }

    public function update(Request $request, Book $book)
    {
        $data = $request->validate($this->rules($book->id));

        DB::transaction(function () use ($request, $data, $book) {
            $payload = $this->bookData($request, $data);
            if (isset($payload['cover_image']) && $book->cover_image) {
                Storage::disk('public')->delete($book->cover_image);
            }
            $book->update($payload);
            $book->authors()->sync($data['penulis']);
            $book->categories()->sync($data['kategori']);
        });

        return redirect()->route('books.index')->with('ok', 'Buku diperbarui.');
    }

    public function destroy(Book $book)
    {
        $book->delete(); // soft delete

        return back()->with('ok', 'Buku dihapus.');
    }

    private function bookData(Request $request, array $data): array
    {
        $payload = collect($data)->only([
            'judul', 'isbn', 'tahun_terbit', 'publisher_id', 'edisi', 'jumlah_halaman', 'bahasa', 'sinopsis',
        ])->all();

        if ($request->hasFile('cover')) {
            $payload['cover_image'] = $request->file('cover')->store('covers', 'public');
        }

        return $payload;
    }

    private function options(): array
    {
        return [
            'publishers' => Publisher::orderBy('nama_penerbit')->get(),
            'authors'    => Author::orderBy('nama_penulis')->get(),
            'categories' => Category::orderBy('nama_kategori')->get(),
        ];
    }
}
