{{-- ===================== E-BOOK ===================== --}}
<div class="ph">
  <div>
    <h2>E-book</h2>
    <p class="sub">File digital (PDF, EPUB, MOBI) yang dikaitkan ke buku induknya</p>
  </div>
  <button type="button" class="btn" data-open="dlg-ebook">+ Unggah e-book</button>
</div>

<dialog id="dlg-ebook" class="sm">
  <form method="post" enctype="multipart/form-data" action="{{ route('koleksi.store', 'ebook') }}" class="dlg">
    @csrf
    <div class="dlg-h">
      <h3>Unggah e-book</h3>
      <button type="button" class="x" data-close>×</button>
    </div>

    <div class="dlg-b">
      <div class="fgrid" style="grid-template-columns:1fr">
        <div>
          <label for="eb-buku">Buku induk</label>
          <select id="eb-buku" name="id_buku">
            @foreach ($books as $b)
              <option value="{{ $b->id }}">{{ $b->judul }}</option>
            @endforeach
          </select>
        </div>

        <div>
          <label for="eb-file">File</label>
          <input id="eb-file" type="file" name="file" accept=".pdf,.epub,.mobi" required>
          <div class="hint">PDF, EPUB, atau MOBI. Maksimal 50 MB.</div>
        </div>
      </div>
    </div>

    <div class="dlg-f">
      <button type="button" class="btn sec" data-close>Batal</button>
      <button type="submit" class="btn">Unggah</button>
    </div>
  </form>
</dialog>

<div class="panel flush">
  @if ($rows->isEmpty())
    <div class="empty">Belum ada e-book.</div>
  @else
    <div class="tw">
      <table>
        <thead>
          <tr>
            <th>Buku</th>
            <th>Format</th>
            <th>Ukuran</th>
            <th>Diunggah</th>
            <th class="acts">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($rows as $e)
            <tr>
              <td><b>{{ $e->buku?->judul ?? '-' }}</b></td>
              <td><span class="badge info">{{ strtoupper($e->format_file) }}</span></td>
              <td>{{ $e->ukuran_file }} MB</td>
              <td>{{ optional($e->created_at)->format('d M Y') ?? '—' }}</td>
              <td class="acts">
                <a class="btn sm sec" href="{{ route('ebooks.download', $e) }}">Unduh</a>
                <form
                  method="post"
                  action="{{ route('koleksi.destroy', ['ebook', $e->id]) }}"
                  onsubmit="return confirm('Hapus e-book ini?')"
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
  <div class="pg">{{ $rows->withQueryString()->links() }}</div>
</div>