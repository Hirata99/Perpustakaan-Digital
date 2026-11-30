@extends('layouts.app')
@section('title', 'Denda')
@section('content')
<h2>Denda</h2><p class="sub">Pencatatan pembayaran · tabel denda</p>
<form class="panel row" method="get"><div><label>Status pembayaran</label><select name="status"><option value="">Semua</option>@foreach(['Belum Bayar','Sebagian','Lunas'] as $s)<option @selected(request('status')==$s)>{{ $s }}</option>@endforeach</select></div><button>Filter</button></form>
<div class="panel tw"><table><tr><th>Anggota</th><th>Buku</th><th>Jenis</th><th>Denda</th><th>Dibayar</th><th>Status</th><th>Keterangan</th><th></th></tr>
@foreach($rows as $d)
@php($dp = $d->detailPengembalian)
<tr><td>{{ $dp->pengembalian->peminjaman->member->user->nama }}</td><td>{{ $dp->detailPeminjaman->eksemplar->buku->judul }}</td><td>{{ $d->jenis_denda }}</td>
<td>Rp {{ number_format($d->jumlah_denda, 0, ',', '.') }}</td><td>Rp {{ number_format($d->jumlah_dibayar, 0, ',', '.') }}</td>
<td><span class="badge {{ ['Lunas'=>'ok','Sebagian'=>'warn','Belum Bayar'=>'bad'][$d->status_pembayaran] }}">{{ $d->status_pembayaran }}</span></td><td>{{ $d->keterangan }}</td>
<td>@if($d->sisa > 0)<form method="post" action="{{ route('denda.bayar', $d) }}" class="row" style="flex-wrap:nowrap">@csrf
<input type="number" name="jumlah" value="{{ (int) $d->sisa }}" min="1" max="{{ (int) $d->sisa }}" style="width:110px"><button class="btn sm">Bayar</button></form>@endif</td></tr>
@endforeach</table><div class="pg">{{ $rows->links() }}</div></div>
@endsection
