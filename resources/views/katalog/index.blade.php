@extends('layouts.app')
@section('title')
    Katalog buku
@endsection
@section('content')
    <div class="ph">
        <div>
            <h2>Katalog buku</h2>
            <p class="sub">Cari berdasarkan judul, ISBN, penulis, atau kategori</p>
        </div>
    </div>
    <form class="bar" method="get">
        <div class="f"><label>Kata kunci</label><input name="q" value="{{ request('q') }}"
                placeholder="Judul, ISBN, atau penulis"></div>
        <div class="f" style="max-width:240px;min-width:170px"><label>Kategori</label><select name="kategori">
                <option value="">Semua kategori</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}" @selected(request('kategori') == $c->id)>{{ $c->nama_kategori }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn">Cari</button>
        @if (request('q') || request('kategori'))
            <a class="btn sec" href="{{ route('katalog.index') }}">Reset</a>
        @endif
    </form>
    @if ($books->isEmpty())
        <div class="panel" style="text-align:center;color:var(--mut)">Tidak ada buku yang cocok.</div>
    @else
        <div class="cards">
            @foreach ($books as $b)
                <a class="book" href="{{ route('katalog.show', $b) }}">
                    <div class="cv">
                        @if ($b->cover_image)
                            <img src="{{ asset('storage/' . $b->cover_image) }}" alt="">
                        @else
                            📖
                        @endif
                    </div>
                    <div class="b"><strong>{{ $b->judul }}</strong>
                        <span class="muted">{{ $b->authors->pluck('nama_penulis')->join(', ') ?: '—' }}</span>
                        <div class="tags"><span
                                class="badge {{ $b->stok_tersedia > 0 ? 'ok' : 'bad' }}">{{ $b->stok_tersedia > 0 ? $b->stok_tersedia . ' tersedia' : 'Habis' }}</span>
                            @if ($b->ebooks_count)
                                <span class="badge info">E-book</span>
                            @endif
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
        <div class="pg">{{ $books->links() }}</div>
    @endif
@endsection
