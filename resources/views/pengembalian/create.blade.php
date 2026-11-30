@extends('layouts.app')
@section('title', 'Pengembalian baru')
@section('content')
<h2>Pengembalian baru</h2><p class="sub">Pilih transaksi aktif, tandai item yang kembali, dan periksa kondisinya. Denda dihitung otomatis.</p>
<form class="panel row" method="get" action="{{ route('pengembalian.create') }}">
 <div><label>Transaksi aktif</label><select name="peminjaman">@foreach($aktif as $a)<option value="{{ $a->id }}" @selected($pilih && $pilih->id==$a->id)>{{ $a->kode_transaksi }} — {{ $a->member->user->nama }} (tempo {{ $a->tgl_jatuh_tempo->format('d M') }})</option>@endforeach</select></div>
 <button>Tampilkan item</button></form>
@if($pilih)
<form class="panel tw" method="post" action="{{ route('pengembalian.store') }}">@csrf
<input type="hidden" name="id_peminjaman" value="{{ $pilih->id }}">
<h3>{{ $pilih->kode_transaksi }} · {{ $pilih->member->user->nama }}
@if($pilih->tgl_jatuh_tempo->isPast())<span class="badge bad">terlambat {{ (int) $pilih->tgl_jatuh_tempo->diffInDays(now()->startOfDay()) }} hari</span>@endif</h3>
<table><tr><th></th><th>Barcode</th><th>Buku</th><th>Kondisi saat kembali</th><th>Catatan</th></tr>
@foreach($pilih->details as $d)
<tr><td><input type="checkbox" checked style="width:auto" onchange="document.querySelectorAll('[data-d=&quot;{{ $d->id }}&quot;]').forEach(i=>i.disabled=!this.checked)"></td>
<td>{{ $d->eksemplar->kode_barcode }}</td><td>{{ $d->eksemplar->buku->judul }}</td>
<td><select name="item[{{ $d->id }}][status]" data-d="{{ $d->id }}"><option>Dikembalikan Bagus</option><option>Dikembalikan Rusak</option><option>Dinyatakan Hilang</option></select></td>
<td><input name="item[{{ $d->id }}][catatan]" data-d="{{ $d->id }}"></td></tr>
@endforeach</table>
<p class="sub">Tarif: terlambat Rp {{ number_format(config('perpus.denda_terlambat_per_hari'),0,',','.') }}/hari per item · rusak Rp {{ number_format(config('perpus.denda_rusak'),0,',','.') }} · hilang Rp {{ number_format(config('perpus.denda_hilang'),0,',','.') }}</p>
<button>Simpan pengembalian</button></form>
@endif
@endsection
