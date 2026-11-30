@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<h2>Dashboard</h2><p class="sub">Ringkasan operasional perpustakaan</p>
<div class="grid" style="margin-bottom:16px">
  <div class="stat">Peminjaman aktif<b>{{ $peminjamanAktif }}</b></div>
  <div class="stat">Judul buku<b>{{ $totalBuku }}</b></div>
  <div class="stat">Anggota<b>{{ $totalAnggota }}</b></div>
  <div class="stat">Denda belum lunas<b>Rp {{ number_format($dendaBelumLunas, 0, ',', '.') }}</b></div>
</div>
<div class="panel"><h3>Jatuh tempo terdekat</h3>
<div class="tw"><table><tr><th>Kode</th><th>Anggota</th><th>Item aktif</th><th>Jatuh tempo</th><th></th></tr>
@forelse($jatuhTempo as $p)
<tr><td><a href="{{ route('peminjaman.show', $p) }}">{{ $p->kode_transaksi }}</a></td><td>{{ $p->member->user->nama }}</td><td>{{ $p->item_aktif }}</td>
<td>{{ $p->tgl_jatuh_tempo->format('d M Y') }} @if($p->tgl_jatuh_tempo->isPast())<span class="badge bad">terlambat</span>@elseif($p->tgl_jatuh_tempo->diffInDays(now()) <= 2)<span class="badge warn">segera</span>@endif</td>
<td><a class="btn sm sec" href="{{ route('pengembalian.create', ['peminjaman' => $p->id]) }}">Kembalikan</a></td></tr>
@empty<tr><td colspan="5">Belum ada peminjaman aktif.</td></tr>@endforelse
</table></div></div>
<div class="grid">
  <div class="panel"><h3>Eksemplar per kondisi</h3>@foreach(['Bagus','Rusak','Hilang'] as $k)<div>{{ $k }}: <b>{{ $perKondisi[$k] ?? 0 }}</b></div>@endforeach</div>
  <div class="panel"><h3>Eksemplar per status</h3>@foreach(['Tersedia','Dipinjam','Perawatan'] as $s)<div>{{ $s }}: <b>{{ $perStatus[$s] ?? 0 }}</b></div>@endforeach</div>
</div>
@endsection
