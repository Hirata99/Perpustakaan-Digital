@extends('layouts.app')
@section('title')
    {{ $book->judul }}
@endsection
@section('content')
    <p style="margin:0 0 14px">
        <a href="{{ route('katalog.index') }}">← Kembali ke katalog</a>
    </p>
    <div class="panel detail">
        <div class="cv">
            @if ($book->cover_image)
                <img src="{{ asset('storage/' . $book->cover_image) }}" alt="">
            @else
                📖
            @endif
        </div>
        <div>
            <h2 style="font-size:24px">{{ $book->judul }}</h2>
            <p class="sub" style="margin-bottom:16px">{{ $book->authors->pluck('nama_penulis')->join(', ') ?: '—' }} ·
                {{ $book->publisher->nama_penerbit }} · {{ $book->tahun_terbit }}</p>
            <div style="margin-bottom:16px">
                @foreach ($book->categories as $c)
                    <span class="badge info">{{ $c->nama_kategori }}</span>
                @endforeach
                <span
                    class="badge {{ $book->stok_tersedia > 0 ? 'ok' : 'bad' }}">{{ $book->stok_tersedia > 0 ? $book->stok_tersedia . ' dari ' . $book->total_stok . ' tersedia' : 'Stok habis' }}</span>
            </div>
            <div class="info" style="margin-bottom:18px">
                <div><label>ISBN</label>{{ $book->isbn }}</div>
                <div><label>Halaman</label>{{ $book->jumlah_halaman }}</div>
                <div><label>Bahasa</label>{{ $book->bahasa ?? '—' }}</div>
                <div><label>Edisi</label>{{ $book->edisi ?? '—' }}</div>
            </div>
            @if ($book->sinopsis)
                <label>Sinopsis</label>
                <p style="margin:0">{{ $book->sinopsis }}</p>
            @endif
        </div>
    </div>

    <div class="panel flush">
        <div class="panel-h">
            <h3>Lokasi eksemplar</h3>
        </div>
        @if ($book->eksemplar->isEmpty())
            <div class="empty">Belum ada eksemplar fisik.</div>
        @else
            <div class="tw">
                <table>
                    <tr>
                        <th>Barcode</th>
                        <th>Rak</th>
                        <th>Lokasi</th>
                        <th>Kondisi</th>
                        <th>Status</th>
                    </tr>
                    @foreach ($book->eksemplar as $e)
                        <tr>
                            <td><b>{{ $e->kode_barcode }}</b></td>
                            <td>{{ $e->rak->kode_rak }} — {{ $e->rak->nama_rak }}</td>
                            <td>{{ $e->rak->deskripsi_lokasi ?: '—' }}</td>
                            <td><span
                                    class="badge {{ ['Bagus' => 'ok', 'Rusak' => 'warn', 'Hilang' => 'bad'][$e->kondisi] }}">{{ $e->kondisi }}</span>
                            </td>
                            <td><span
                                    class="badge {{ ['Tersedia' => 'ok', 'Dipinjam' => 'info', 'Perawatan' => 'warn'][$e->status] }}">{{ $e->status }}</span>
                            </td>
                        </tr>
                    @endforeach
                </table>
            </div>
        @endif
    </div>
    <div class="panel flush">
        <div class="panel-h">
            <h3>E-book</h3>
        </div>
        @if ($book->ebooks->isEmpty())
            <div class="empty">Tidak tersedia versi e-book.</div>
        @else
            <div class="tw">
                <table>
                    @foreach ($book->ebooks as $e)
                        <tr>
                            <td><span class="badge info">{{ strtoupper($e->format_file) }}</span>
                                &nbsp;{{ $e->ukuran_file }} MB</td>
                            <td class="acts"><a class="btn sm" href="{{ route('ebooks.download', $e) }}">Unduh</a></td>
                        </tr>
                    @endforeach
                </table>
            </div>
        @endif
    </div>
@endsection
