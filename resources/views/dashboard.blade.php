@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    <div class="ph">
        <div>
            <h2>Dashboard</h2>
            <p class="sub">Ringkasan operasional perpustakaan hari ini</p>
        </div>
        <a class="btn" href="{{ route('transaksi', ['tab' => 'peminjaman']) }}">Buka transaksi</a>
    </div>

    <div class="stats">
        <div class="stat"><span>Peminjaman aktif</span><b>{{ $peminjamanAktif }}</b></div>
        <div class="stat"><span>Judul buku</span><b>{{ $totalBuku }}</b></div>
        <div class="stat"><span>Anggota</span><b>{{ $totalAnggota }}</b></div>
        <div class="stat"><span>Denda belum lunas</span><b>Rp {{ number_format($dendaBelumLunas, 0, ',', '.') }}</b></div>
    </div>

    <div class="cols">
        <div class="panel flush">
            <div class="panel-h">
                <h3>Jatuh tempo terdekat</h3>
            </div>
            @if ($jatuhTempo->isEmpty())
                <div class="empty">Belum ada peminjaman aktif.</div>
            @else
                <div class="tw">
                    <table>
                        <tr>
                            <th>Kode</th>
                            <th>Anggota</th>
                            <th>Item</th>
                            <th>Jatuh tempo</th>
                            <th class="acts"></th>
                        </tr>
                        @foreach ($jatuhTempo as $p)
                            <tr>
                                <td><a
                                        href="{{ route('transaksi', ['tab' => 'peminjaman', 'lihat' => $p->id]) }}">{{ $p->kode_transaksi }}</a>
                                </td>
                                <td>{{ $p->member->user->nama }}</td>
                                <td>{{ $p->item_aktif }}</td>
                                <td>{{ $p->tgl_jatuh_tempo->format('d M Y') }}
                                    @if ($p->tgl_jatuh_tempo->isPast())
                                        <span class="badge bad">terlambat</span>
                                    @elseif($p->tgl_jatuh_tempo->diffInDays(now()) <= 2)
                                        <span class="badge warn">segera</span>
                                    @endif
                                </td>
                                <td class="acts"><a class="btn sm sec"
                                        href="{{ route('transaksi', ['tab' => 'pengembalian', 'peminjaman' => $p->id]) }}">Kembalikan</a>
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif
        </div>

        <div>
            <div class="panel">
                <h3 style="margin-bottom:8px">Eksemplar per kondisi</h3>
                @foreach (['Bagus' => 'ok', 'Rusak' => 'warn', 'Hilang' => 'bad'] as $k => $c)
                    <div class="kv"><span>{{ $k }}</span><span
                            class="badge {{ $c }}">{{ $perKondisi[$k] ?? 0 }}</span></div>
                @endforeach
            </div>
            <div class="panel">
                <h3 style="margin-bottom:8px">Eksemplar per status</h3>
                @foreach (['Tersedia' => 'ok', 'Dipinjam' => 'info', 'Perawatan' => 'warn'] as $k => $c)
                    <div class="kv"><span>{{ $k }}</span><span
                            class="badge {{ $c }}">{{ $perStatus[$k] ?? 0 }}</span></div>
                @endforeach
            </div>
        </div>
    </div>
@endsection
