@extends('layouts.app')
@section('title', $p->kode_transaksi)
@section('content')
<div class="top"><div><h2>{{ $p->kode_transaksi }}</h2><p class="sub">Petugas: {{ $p->petugas->nama }}</p></div>
@if($p->status == 'aktif')<a class="btn" href="{{ route('pengembalian.create', ['peminjaman' => $p->id]) }}">Proses pengembalian</a>@endif</div>
<div class="panel grid">
 <div><label>Anggota</label>{{ $p->member->user->nama }} ({{ $p->member->no_kartu_member }})</div>
 <div><label>Tanggal pinjam</label>{{ $p->tgl_pinjam->format('d M Y') }}</div>
 <div><label>Jatuh tempo</label>{{ $p->tgl_jatuh_tempo->format('d M Y') }}</div>
 <div><label>Tanggal kembali</label>{{ $p->tgl_kembali?->format('d M Y') ?? '—' }}</div>
 <div><label>Status</label><span class="badge {{ $p->status=='aktif' ? 'warn' : 'ok' }}">{{ $p->status }}</span></div>
</div>
<div class="panel tw"><h3>Item dipinjam</h3><table><tr><th>Barcode</th><th>Buku</th><th>Status item</th><th>Denda</th></tr>
@foreach($p->details as $d)
<tr><td>{{ $d->eksemplar->kode_barcode }}</td><td>{{ $d->eksemplar->buku->judul }}</td><td>{{ $d->status }}
@if($d->detailPengembalian)<br><span class="sub">{{ $d->detailPengembalian->status_penyelesaian }}</span>@endif</td>
<td>@foreach($d->detailPengembalian?->denda ?? [] as $dn){{ $dn->jenis_denda }}: Rp {{ number_format($dn->jumlah_denda, 0, ',', '.') }} ({{ $dn->status_pembayaran }})<br>@endforeach</td></tr>
@endforeach</table></div>
@endsection
