@extends('layouts.app')
@section('title')
    Profil &amp; riwayat
@endsection
@section('content')
    <div class="ph">
        <div>
            <h2>Profil &amp; riwayat saya</h2>
            <p class="sub">Data keanggotaan, riwayat peminjaman, dan denda</p>
        </div>
    </div>
    @if (!$member)
        <div class="panel">Akun Anda belum dihubungkan dengan kartu anggota. Hubungi petugas perpustakaan.</div>
    @else
        <div class="panel">
            <div class="info">
                <div><label>Nama</label>{{ $user->nama }}</div>
                <div><label>No kartu anggota</label>{{ $member->no_kartu_member }}</div>
                <div><label>Email</label>{{ $user->email }}</div>
                <div><label>Telepon</label>{{ $member->no_telp ?? '—' }}</div>
                <div><label>Pinjaman berjalan</label><span class="badge info">{{ $sedangDipinjam }} dari
                        {{ $member->limit_pinjam_buku }} buku</span></div>
            </div>
        </div>

        <div class="panel flush">
            <div class="panel-h">
                <h3>Riwayat peminjaman</h3>
            </div>
            @if ($riwayat->isEmpty())
                <div class="empty">Belum ada riwayat.</div>
            @else
                <div class="tw">
                    <table>
                        <tr>
                            <th>Kode</th>
                            <th>Pinjam</th>
                            <th>Jatuh tempo</th>
                            <th>Buku</th>
                            <th>Status</th>
                        </tr>
                        @foreach ($riwayat as $p)
                            <tr>
                                <td><b>{{ $p->kode_transaksi }}</b></td>
                                <td>{{ $p->tgl_pinjam->format('d M Y') }}</td>
                                <td>{{ $p->tgl_jatuh_tempo->format('d M Y') }}</td>
                                <td>
                                    @foreach ($p->details as $d)
                                        {{ $d->eksemplar->buku->judul }}
                                        <span
                                            class="badge {{ $d->status == 'dipinjam' ? 'warn' : 'ok' }}">{{ $d->status }}</span><br>
                                    @endforeach
                                </td>
                                <td><span
                                        class="badge {{ $p->status == 'aktif' ? 'warn' : 'ok' }}">{{ $p->status }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif
        </div>
        <div class="panel flush">
            <div class="panel-h">
                <h3>Denda saya</h3>
            </div>
            @if ($denda->isEmpty())
                <div class="empty">Tidak ada denda.</div>
            @else
                <div class="tw">
                    <table>
                        <tr>
                            <th>Buku</th>
                            <th>Jenis</th>
                            <th>Denda</th>
                            <th>Dibayar</th>
                            <th>Status</th>
                        </tr>
                        @foreach ($denda as $d)
                            <tr>
                                <td>{{ $d->detailPengembalian->detailPeminjaman->eksemplar->buku->judul }}</td>
                                <td><span class="badge">{{ $d->jenis_denda }}</span></td>
                                <td>Rp {{ number_format($d->jumlah_denda, 0, ',', '.') }}</td>
                                <td>Rp {{ number_format($d->jumlah_dibayar, 0, ',', '.') }}</td>
                                <td><span
                                        class="badge {{ ['Lunas' => 'ok', 'Sebagian' => 'warn', 'Belum Bayar' => 'bad'][$d->status_pembayaran] }}">{{ $d->status_pembayaran }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif
        </div>
    @endif
@endsection
