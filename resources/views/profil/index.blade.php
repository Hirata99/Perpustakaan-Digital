@extends('layouts.app')
@section('title', 'Profil & riwayat')
@section('content')
<h2>Profil &amp; riwayat saya</h2>
@if(! $member)
<div class="panel">Akun Anda belum dihubungkan dengan kartu anggota. Hubungi petugas perpustakaan.</div>
@else
<div class="panel grid"><div><label>Nama</label>{{ $user->nama }}</div><div><label>No kartu</label>{{ $member->no_kartu_member }}</div>
 <div><label>Email</label>{{ $user->email }}</div><div><label>Telp</label>{{ $member->no_telp ?? '—' }}</div>
 <div><label>Limit pinjam</label>{{ $sedangDipinjam }} dari {{ $member->limit_pinjam_buku }} buku</div></div>
<div class="panel tw"><h3>Riwayat peminjaman</h3><table><tr><th>Kode</th><th>Pinjam</th><th>Jatuh tempo</th><th>Buku</th><th>Status</th></tr>
@forelse($riwayat as $p)
<tr><td>{{ $p->kode_transaksi }}</td><td>{{ $p->tgl_pinjam->format('d M Y') }}</td><td>{{ $p->tgl_jatuh_tempo->format('d M Y') }}</td>
<td>@foreach($p->details as $d){{ $d->eksemplar->buku->judul }} <span class="badge {{ $d->status=='dipinjam' ? 'warn' : 'ok' }}">{{ $d->status }}</span><br>@endforeach</td>
<td><span class="badge {{ $p->status=='aktif' ? 'warn' : 'ok' }}">{{ $p->status }}</span></td></tr>
@empty<tr><td colspan="5">Belum ada riwayat.</td></tr>@endforelse</table></div>
<div class="panel tw"><h3>Denda saya</h3><table><tr><th>Buku</th><th>Jenis</th><th>Denda</th><th>Dibayar</th><th>Status</th></tr>
@forelse($denda as $d)
<tr><td>{{ $d->detailPengembalian->detailPeminjaman->eksemplar->buku->judul }}</td><td>{{ $d->jenis_denda }}</td><td>Rp {{ number_format($d->jumlah_denda,0,',','.') }}</td><td>Rp {{ number_format($d->jumlah_dibayar,0,',','.') }}</td>
<td><span class="badge {{ ['Lunas'=>'ok','Sebagian'=>'warn','Belum Bayar'=>'bad'][$d->status_pembayaran] }}">{{ $d->status_pembayaran }}</span></td></tr>
@empty<tr><td colspan="5">Tidak ada denda.</td></tr>@endforelse</table></div>
@endif
@endsection
