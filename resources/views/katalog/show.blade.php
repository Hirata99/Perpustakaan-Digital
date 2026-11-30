@extends('layouts.app')
@section('title', $book->judul)
@section('content')
<p><a href="{{ route('katalog.index') }}">← Kembali ke katalog</a></p>
<div class="panel"><h2>{{ $book->judul }}</h2>
<p class="sub">{{ $book->authors->pluck('nama_penulis')->join(', ') }} · {{ $book->publisher->nama_penerbit }} · {{ $book->tahun_terbit }}</p>
<div class="grid" style="margin-bottom:10px">
 <div><label>ISBN</label>{{ $book->isbn }}</div><div><label>Kategori</label>{{ $book->categories->pluck('nama_kategori')->join(', ') }}</div>
 <div><label>Halaman / Bahasa / Edisi</label>{{ $book->jumlah_halaman }} / {{ $book->bahasa ?? '—' }} / {{ $book->edisi ?? '—' }}</div>
 <div><label>Stok</label><b>{{ $book->stok_tersedia }}</b> tersedia dari {{ $book->total_stok }}</div></div>
<p>{{ $book->sinopsis }}</p></div>
<div class="panel tw"><h3>Lokasi eksemplar</h3><table><tr><th>Barcode</th><th>Rak</th><th>Lokasi</th><th>Kondisi</th><th>Status</th></tr>
@forelse($book->eksemplar as $e)<tr><td>{{ $e->kode_barcode }}</td><td>{{ $e->rak->kode_rak }} — {{ $e->rak->nama_rak }}</td><td>{{ $e->rak->deskripsi_lokasi }}</td><td>{{ $e->kondisi }}</td><td>{{ $e->status }}</td></tr>
@empty<tr><td colspan="5">Belum ada eksemplar fisik.</td></tr>@endforelse</table></div>
<div class="panel"><h3>E-book</h3>
@forelse($book->ebooks as $e)<p>{{ strtoupper($e->format_file) }} · {{ $e->ukuran_file }} MB <a class="btn sm" href="{{ route('ebooks.download', $e) }}">Unduh</a></p>
@empty<p class="sub">Tidak tersedia versi e-book.</p>@endforelse</div>
@endsection
