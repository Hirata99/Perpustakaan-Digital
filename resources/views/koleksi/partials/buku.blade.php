{{-- ===================== BUKU ===================== --}}
<div class="ph">
  <div>
    <h2>Buku</h2>
    <p class="sub">Data judul buku beserta penulis, kategori, dan penerbitnya</p>
  </div>
  <button type="button" class="btn" data-open="dlg-buku">+ Tambah buku</button>
</div>

<dialog id="dlg-buku" @if ($edit->exists || old('judul')) data-auto @endif>
  <form
    method="post"
    enctype="multipart/form-data"
    class="dlg"
    action="{{ $edit->exists ? route('koleksi.update', ['buku', $edit->id]) : route('koleksi.store', 'buku') }}"
  >
    @csrf
    @if ($edit->exists)
      @method('PUT')
    @endif

    <div class="dlg-h">
      <h3>{{ $edit->exists ? 'Ubah buku' : 'Tambah buku' }}</h3>
      @if ($edit->exists)
        <a class="x" href="{{ route('koleksi', ['tab' => 'buku']) }}">×</a>
      @else
        <button type="button" class="x" data-close>×</button>
      @endif
    </div>

    <div class="dlg-b">
      <div class="fgrid">
        <div class="full">
          <label for="bk-judul">Judul</label>
          <input id="bk-judul" name="judul" value="{{ old('judul', $edit->judul) }}">
        </div>

        <div>
          <label for="bk-isbn">ISBN</label>
          <input id="bk-isbn" name="isbn" value="{{ old('isbn', $edit->isbn) }}">
        </div>

        <div>
          <label for="bk-tahun">Tahun terbit</label>
          <input id="bk-tahun" type="number" name="tahun_terbit" value="{{ old('tahun_terbit', $edit->tahun_terbit) }}">
        </div>

        <div>
          <label for="bk-penerbit">Penerbit</label>
          <select id="bk-penerbit" name="publisher_id">
            @foreach ($publishers as $p)
              <option value="{{ $p->id }}" @selected((string) old('publisher_id', $edit->publisher_id) === (string) $p->id)>
                {{ $p->nama_penerbit }}
              </option>
            @endforeach
          </select>
        </div>

        <div>
          <label for="bk-halaman">Jumlah halaman</label>
          <input id="bk-halaman" type="number" name="jumlah_halaman" value="{{ old('jumlah_halaman', $edit->jumlah_halaman) }}">
        </div>

        <div>
          <label for="bk-edisi">Edisi</label>
          <input id="bk-edisi" name="edisi" value="{{ old('edisi', $edit->edisi) }}">
        </div>

        <div>
          <label for="bk-bahasa">Bahasa</label>
          <input id="bk-bahasa" name="bahasa" value="{{ old('bahasa', $edit->bahasa) }}">
        </div>

        <div>
          <label>Penulis</label>
          <input type="search" data-filter placeholder="Cari penulis…" style="margin-bottom:6px" aria-label="Cari penulis">
          <div class="chk">
            @php($selectedAuthors = collect(old('penulis', $edit->authors->pluck('id')->all()))->map(fn ($v) => (string) $v)->all())
            @forelse($authors as $a)
              <label>
                <input
                  type="checkbox"
                  name="penulis[]"
                  value="{{ $a->id }}"
                  @checked(in_array((string) $a->id, $selectedAuthors, true))
                >
                {{ $a->nama_penulis }}
              </label>
            @empty
              <span class="muted" style="padding:8px;display:block">Belum ada penulis. Tambahkan di menu Master.</span>
            @endforelse
          </div>
          <div class="hint">Klik untuk memilih, boleh lebih dari satu.</div>
        </div>

        <div>
          <label>Kategori</label>
          <input type="search" data-filter placeholder="Cari kategori…" style="margin-bottom:6px" aria-label="Cari kategori">
          <div class="chk">
            @php($selectedCategories = collect(old('kategori', $edit->categories->pluck('id')->all()))->map(fn ($v) => (string) $v)->all())
            @forelse($categories as $c)
              <label>
                <input
                  type="checkbox"
                  name="kategori[]"
                  value="{{ $c->id }}"
                  @checked(in_array((string) $c->id, $selectedCategories, true))
                >
                {{ $c->nama_kategori }}
              </label>
            @empty
              <span class="muted" style="padding:8px;display:block">Belum ada kategori. Tambahkan di menu Master.</span>
            @endforelse
          </div>
          <div class="hint">Klik untuk memilih, boleh lebih dari satu.</div>
        </div>

        <div class="full">
          <label for="bk-cover">Cover</label>
          <input id="bk-cover" type="file" name="cover" accept="image/*">
          <div class="hint">
            Gambar, maksimal 2 MB.@if ($edit->exists) Kosongkan bila tidak diganti.@endif
          </div>
        </div>

        <div class="full">
          <label for="bk-sinopsis">Sinopsis</label>
          <textarea id="bk-sinopsis" name="sinopsis">{{ old('sinopsis', $edit->sinopsis) }}</textarea>
        </div>

        @if ($publishers->isEmpty() || $authors->isEmpty() || $categories->isEmpty())
          <div class="full hint">Isi dulu Penerbit, Penulis, dan Kategori di menu Master sebelum menambah buku.</div>
        @endif
      </div>
    </div>

    <div class="dlg-f">
      @if ($edit->exists)
        <a class="btn sec" href="{{ route('koleksi', ['tab' => 'buku']) }}">Batal</a>
      @else
        <button type="button" class="btn sec" data-close>Batal</button>
      @endif
      <button type="submit" class="btn">Simpan</button>
    </div>
  </form>
</dialog>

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
                <a class="btn sm sec" href="{{ route('koleksi', ['tab' => 'buku', 'edit' => $b->id]) }}">Ubah</a>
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