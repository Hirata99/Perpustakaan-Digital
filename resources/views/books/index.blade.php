@extends('layouts.app')
@section('title', 'Buku')
@section('content')
<div class="top"><div><h2>Buku</h2><p class="sub">Admin/Petugas · books, buku_penulis, buku_kategori</p></div><a class="btn" href="{{ route('books.create') }}">+ Buku baru</a></div>
<form class="panel row" method="get"><div><label>Cari judul / ISBN</label><input name="q" value="{{ request('q') }}"></div><button>Cari</button></form>
<div class="panel tw"><table><tr><th>Judul</th><th>ISBN</th><th>Penulis</th><th>Kategori</th><th>Penerbit</th><th>Stok</th><th></th></tr>
@foreach($books as $b)
<tr><td>{{ $b->judul }}<br><span class="sub">{{ $b->tahun_terbit }}</span></td><td>{{ $b->isbn }}</td>
<td>{{ $b->authors->pluck('nama_penulis')->join(', ') }}</td><td>{{ $b->categories->pluck('nama_kategori')->join(', ') }}</td>
<td>{{ $b->publisher->nama_penerbit }}</td><td>{{ $b->stok_tersedia }} / {{ $b->total_stok }}</td>
<td><a class="btn sm sec" href="{{ route('books.edit', $b) }}">Ubah</a>
<form method="post" action="{{ route('books.destroy', $b) }}" style="display:inline" onsubmit="return confirm('Hapus buku ini?')">@csrf @method('DELETE')<button class="btn sm bad">Hapus</button></form></td></tr>
@endforeach</table><div class="pg">{{ $books->links() }}</div></div>
@endsection
