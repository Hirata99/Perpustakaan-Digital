@extends('layouts.app')
@section('title', 'Katalog buku')
@section('content')
<h2>Katalog buku</h2><p class="sub">Cari berdasarkan judul, ISBN, penulis, atau kategori</p>
<form class="panel row" method="get">
 <div><label>Kata kunci</label><input name="q" value="{{ request('q') }}"></div>
 <div><label>Kategori</label><select name="kategori"><option value="">Semua</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('kategori')==$c->id)>{{ $c->nama_kategori }}</option>@endforeach</select></div>
 <button>Cari</button></form>
<div class="cards">
@forelse($books as $b)
<a class="book" href="{{ route('katalog.show', $b) }}">
 <div class="cv">@if($b->cover_image)<img src="{{ asset('storage/'.$b->cover_image) }}" alt="">@else 📖 @endif</div>
 <div class="b"><b>{{ $b->judul }}</b><div class="sub">{{ $b->authors->pluck('nama_penulis')->join(', ') }}</div>
 <span class="badge {{ $b->stok_tersedia > 0 ? 'ok' : 'bad' }}">{{ $b->stok_tersedia > 0 ? $b->stok_tersedia.' tersedia' : 'Habis' }}</span>
 @if($b->ebooks_count)<span class="badge">E-book</span>@endif</div></a>
@empty<p>Tidak ada buku yang cocok.</p>@endforelse
</div><div class="pg">{{ $books->links() }}</div>
@endsection
