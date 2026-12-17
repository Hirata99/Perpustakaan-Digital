{{-- ===================== BUKU ===================== --}}
<div class="ph">
  <div>
    <h2>Buku</h2>
    <p class="sub">Data judul buku beserta penulis, kategori, dan penerbitnya</p>
  </div>
  <a class="btn" href="{{ route('koleksi.buku.create') }}">+ Tambah buku</a>
</div>

<form class="bar" method="get" action="{{ route('koleksi') }}">
  <input type="hidden" name="tab" value="buku">
  <div class="f">
    <label for="bk-q">Cari buku</label>
    <input id="bk-q" name="q" value="{{ request('q') }}" placeholder="Judul atau ISBN">
  </div>
  <button type="submit" class="btn sec">Cari</button>
  @if (request()->filled('q'))
    <a class="btn sec" href="{{ route('koleksi', ['tab' => 'buku']) }}">Reset</a>
  @endif
</form>

<div class="panel flush">
  @if ($books->isEmpty())
    <div class="empty">Belum ada buku.</div>
  @else
    <div class="tw">
      <table>
        <thead>
          <tr>
            <th>Buku</th>
            <th>Penulis</th>
            <th>Kategori</th>
            <th>Penerbit</th>
            <th>Stok</th>
            <th class="acts">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($books as $b)
            <tr>
              <td>
                <div class="cell">
                  @if ($b->cover_image)
                    <img class="thumb" src="{{ asset('storage/' . $b->cover_image) }}" alt="Cover {{ $b->judul }}">
                  @else
                    <div class="thumb">📖</div>
                  @endif
                  <div>
                    <b>{{ $b->judul }}</b><br>
                    <small>ISBN {{ $b->isbn }} · {{ $b->tahun_terbit }}</small>
                  </div>
                </div>
              </td>
              <td>{{ $b->authors->pluck('nama_penulis')->join(', ') ?: '—' }}</td>
              <td>
                @foreach ($b->categories as $c)
                  <span class="badge">{{ $c->nama_kategori }}</span>
                @endforeach
              </td>
              <td>{{ $b->publisher?->nama_penerbit ?? '—' }}</td>
              <td>
                <span class="badge {{ $b->stok_tersedia > 0 ? 'ok' : 'bad' }}">
                  {{ $b->stok_tersedia }} / {{ $b->total_stok }}
                </span>
              </td>
              <td class="acts">
                <a class="btn sm sec" href="{{ route('koleksi.buku.eksemplar', $b->id) }}">Lihat Eksemplar</a>
                <a class="btn sm sec" href="{{ route('koleksi.buku.edit', $b->id) }}">Ubah</a>
                <form
                  method="post"
                  action="{{ route('koleksi.destroy', ['buku', $b->id]) }}"
                  onsubmit="return confirm('Hapus buku ini?')"
                >
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn sm bad">Hapus</button>
                </form>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
  <div class="pg">{{ $books->withQueryString()->links() }}</div>
</div>
