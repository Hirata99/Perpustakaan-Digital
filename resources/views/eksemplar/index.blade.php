@extends('layouts.app')
@section('title', 'Eksemplar')
@section('content')
<h2>Eksemplar buku</h2><p class="sub">Salinan fisik per barcode · tabel eksemplar_buku</p>
<div class="panel"><h3>Tambah eksemplar</h3>
<form method="post" action="{{ route('eksemplar.store') }}" class="row">@csrf
 <div><label>Buku</label><select name="id_buku">@foreach($books as $b)<option value="{{ $b->id }}">{{ $b->judul }}</option>@endforeach</select></div>
 <div><label>Rak</label><select name="id_rak">@foreach($raks as $r)<option value="{{ $r->id }}">{{ $r->kode_rak }} — {{ $r->nama_rak }}</option>@endforeach</select></div>
 <div><label>Kode barcode</label><input name="kode_barcode" required></div>
 <div><label>Kondisi</label><select name="kondisi"><option>Bagus</option><option>Rusak</option><option>Hilang</option></select></div>
 <div><label>Status</label><select name="status"><option>Tersedia</option><option>Dipinjam</option><option>Perawatan</option></select></div>
 <button>Simpan</button></form>
@if($raks->isEmpty() || $books->isEmpty())<p class="sub">Isi dulu data Buku dan Rak sebelum menambah eksemplar.</p>@endif</div>
<form class="panel row" method="get"><div><label>Cari barcode / judul</label><input name="q" value="{{ request('q') }}"></div><button>Cari</button></form>
<div class="panel tw"><table><tr><th>Barcode</th><th>Buku</th><th>Rak</th><th>Kondisi</th><th>Status</th><th></th></tr>
@foreach($rows as $e)
<tr><td>{{ $e->kode_barcode }}</td><td>{{ $e->buku->judul }}</td><td>{{ $e->rak->kode_rak }}</td>
<td><span class="badge {{ ['Bagus'=>'ok','Rusak'=>'warn','Hilang'=>'bad'][$e->kondisi] }}">{{ $e->kondisi }}</span></td><td>{{ $e->status }}</td>
<td><details><summary>Ubah</summary>
<form method="post" action="{{ route('eksemplar.update', $e) }}">@csrf @method('PUT')
 <label>Rak</label><select name="id_rak">@foreach($raks as $r)<option value="{{ $r->id }}" @selected($r->id==$e->id_rak)>{{ $r->kode_rak }}</option>@endforeach</select>
 <label>Kondisi</label><select name="kondisi">@foreach(['Bagus','Rusak','Hilang'] as $k)<option @selected($e->kondisi==$k)>{{ $k }}</option>@endforeach</select>
 <label>Status</label><select name="status">@foreach(['Tersedia','Dipinjam','Perawatan'] as $k)<option @selected($e->status==$k)>{{ $k }}</option>@endforeach</select>
 <p><button class="btn sm">Simpan</button></p></form>
<form method="post" action="{{ route('eksemplar.destroy', $e) }}" onsubmit="return confirm('Hapus eksemplar?')">@csrf @method('DELETE')<button class="btn sm bad">Hapus</button></form>
</details></td></tr>
@endforeach</table><div class="pg">{{ $rows->links() }}</div></div>
@endsection
