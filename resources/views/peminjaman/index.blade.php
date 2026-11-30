@extends('layouts.app')
@section('title', 'Peminjaman')
@section('content')
<div class="top"><div><h2>Peminjaman</h2><p class="sub">Tabel peminjaman &amp; detail_peminjaman</p></div><a class="btn" href="{{ route('peminjaman.create') }}">+ Transaksi baru</a></div>
<form class="panel row" method="get"><div><label>Cari kode / nama anggota</label><input name="q" value="{{ request('q') }}"></div>
<div><label>Status</label><select name="status"><option value="">Semua</option><option value="aktif" @selected(request('status')=='aktif')>aktif</option><option value="selesai" @selected(request('status')=='selesai')>selesai</option></select></div><button>Filter</button></form>
<div class="panel tw"><table><tr><th>Kode</th><th>Anggota</th><th>Pinjam</th><th>Jatuh tempo</th><th>Item</th><th>Status</th></tr>
@foreach($rows as $p)
<tr><td><a href="{{ route('peminjaman.show', $p) }}">{{ $p->kode_transaksi }}</a></td><td>{{ $p->member->user->nama }}</td>
<td>{{ $p->tgl_pinjam->format('d M Y') }}</td><td>{{ $p->tgl_jatuh_tempo->format('d M Y') }}</td><td>{{ $p->details_count }}</td>
<td><span class="badge {{ $p->status=='aktif' ? 'warn' : 'ok' }}">{{ $p->status }}</span></td></tr>
@endforeach</table><div class="pg">{{ $rows->links() }}</div></div>
@endsection
