@extends('layouts.app')
@section('title', $book->exists ? 'Ubah buku' : 'Buku baru')
@section('content')
<h2>{{ $book->exists ? 'Ubah buku' : 'Buku baru' }}</h2>
<form class="panel" method="post" enctype="multipart/form-data" action="{{ $book->exists ? route('books.update', $book) : route('books.store') }}">
@csrf @if($book->exists) @method('PUT') @endif
<div class="grid">
 <div><label>Judul</label><input name="judul" value="{{ old('judul', $book->judul) }}" required></div>
 <div><label>ISBN</label><input name="isbn" value="{{ old('isbn', $book->isbn) }}" required></div>
 <div><label>Tahun terbit</label><input type="number" name="tahun_terbit" value="{{ old('tahun_terbit', $book->tahun_terbit) }}" required></div>
 <div><label>Penerbit</label><select name="publisher_id">@foreach($publishers as $p)<option value="{{ $p->id }}" @selected(old('publisher_id', $book->publisher_id) == $p->id)>{{ $p->nama_penerbit }}</option>@endforeach</select></div>
 <div><label>Edisi</label><input name="edisi" value="{{ old('edisi', $book->edisi) }}"></div>
 <div><label>Jumlah halaman</label><input type="number" name="jumlah_halaman" value="{{ old('jumlah_halaman', $book->jumlah_halaman) }}" required></div>
 <div><label>Bahasa</label><input name="bahasa" value="{{ old('bahasa', $book->bahasa) }}"></div>
 <div><label>Cover (gambar, maks 2 MB)</label><input type="file" name="cover" accept="image/*"></div>
 <div><label>Penulis (tahan Ctrl untuk pilih lebih dari satu)</label>
  <select name="penulis[]" multiple>@foreach($authors as $a)<option value="{{ $a->id }}" @selected(in_array($a->id, old('penulis', $book->authors->pluck('id')->all())))>{{ $a->nama_penulis }}</option>@endforeach</select></div>
 <div><label>Kategori (tahan Ctrl untuk pilih lebih dari satu)</label>
  <select name="kategori[]" multiple>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(in_array($c->id, old('kategori', $book->categories->pluck('id')->all())))>{{ $c->nama_kategori }}</option>@endforeach</select></div>
</div>
<p><label>Sinopsis</label><textarea name="sinopsis">{{ old('sinopsis', $book->sinopsis) }}</textarea></p>
<button>Simpan</button> <a class="btn sec" href="{{ route('books.index') }}">Batal</a>
</form>
@endsection
