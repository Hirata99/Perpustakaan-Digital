@extends('layouts.app')
@section('title', 'Pengembalian')
@section('content')
<div class="top"><div><h2>Pengembalian</h2><p class="sub">Tabel pengembalian &amp; detail_pengembalian</p></div><a class="btn" href="{{ route('pengembalian.create') }}">+ Pengembalian baru</a></div>
<div class="panel tw"><table><tr><th>Kode</th><th>Peminjaman</th><th>Anggota</th><th>Waktu</th><th>Item</th><th>Petugas</th></tr>
@foreach($rows as $r)
<tr><td><a href="{{ route('pengembalian.show', $r) }}">{{ $r->kode_pengembalian }}</a></td><td>{{ $r->peminjaman->kode_transaksi }}</td><td>{{ $r->peminjaman->member->user->nama }}</td>
<td>{{ $r->waktu_pengembalian->format('d M Y H:i') }}</td><td>{{ $r->details_count }}</td><td>{{ $r->petugas->nama }}</td></tr>
@endforeach</table><div class="pg">{{ $rows->links() }}</div></div>
@endsection
