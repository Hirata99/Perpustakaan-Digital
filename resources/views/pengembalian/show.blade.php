@extends('layouts.app')
@section('title', $r->kode_pengembalian)
@section('content')
<h2>{{ $r->kode_pengembalian }}</h2><p class="sub">Peminjaman <a href="{{ route('peminjaman.show', $r->peminjaman) }}">{{ $r->peminjaman->kode_transaksi }}</a> · {{ $r->peminjaman->member->user->nama }} · {{ $r->waktu_pengembalian->format('d M Y H:i') }} · petugas {{ $r->petugas->nama }}</p>
<div class="panel tw"><h3>Item dikembalikan</h3><table><tr><th>Barcode</th><th>Buku</th><th>Hasil</th><th>Catatan</th><th>Denda</th></tr>
@foreach($r->details as $d)
<tr><td>{{ $d->detailPeminjaman->eksemplar->kode_barcode }}</td><td>{{ $d->detailPeminjaman->eksemplar->buku->judul }}</td><td>{{ $d->status_penyelesaian }}</td><td>{{ $d->catatan_kondisi }}</td>
<td>@forelse($d->denda as $dn){{ $dn->jenis_denda }}: Rp {{ number_format($dn->jumlah_denda, 0, ',', '.') }}<br>@empty — @endforelse</td></tr>
@endforeach</table>
<p><a class="btn" href="{{ route('denda.index') }}">Ke halaman denda</a></p></div>
@endsection
