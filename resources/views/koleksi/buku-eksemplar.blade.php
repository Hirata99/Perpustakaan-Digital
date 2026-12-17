@extends('layouts.app')

@section('title', 'Eksemplar — ' . $book->judul)

@push('styles')
<style>
  dialog.swal-on-top .swal2-container {
    z-index: 2147483647 !important;
  }
</style>
@endpush

@section('content')
  <div class="ph">
    <div>
      <h2>Eksemplar: {{ $book->judul }}</h2>
      <p class="sub">
        ISBN {{ $book->isbn }} · {{ $book->tahun_terbit }} ·
        Stok tersedia / total:
        <span class="badge {{ $book->stok_tersedia > 0 ? 'ok' : 'bad' }}">
          {{ $book->stok_tersedia }} / {{ $book->total_stok }}
        </span>
        · Prefix: <code>{{ $prefixBuku }}</code> (berikutnya <strong>#{{ sprintf('%04d', $nomorBerikut) }}</strong>)
      </p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <button type="button" class="btn" id="btn-buka-modal-eksemplar">+ Tambah Eksemplar</button>
      <a class="btn sec" href="{{ route('koleksi.buku.edit', $book->id) }}">Ubah Buku</a>
      <a class="btn sec" href="{{ route('koleksi', ['tab' => 'buku']) }}">← Kembali ke Buku</a>
    </div>
  </div>

      @if (session('ok'))
    <div class="flash ok flash-auto-hide">{{ session('ok') }}</div>
  @endif
 
  {{-- ===================== PENCARIAN & DAFTAR EKSEMPLAR ===================== --}}
  <form class="bar" method="get" action="{{ route('koleksi.buku.eksemplar', $book->id) }}">
    <div class="f">
      <label for="ek-q">Cari barcode</label>
      <input id="ek-q" name="q" value="{{ request('q') }}" placeholder="Kode barcode eksemplar">
    </div>
    <button type="submit" class="btn sec">Cari</button>
    @if (request()->filled('q'))
      <a class="btn sec" href="{{ route('koleksi.buku.eksemplar', $book->id) }}">Reset</a>
    @endif
  </form>

  <div class="panel flush">
    @if ($rows->isEmpty())
      <div class="empty">Belum ada eksemplar untuk buku ini. Klik <strong>+ Tambah Eksemplar</strong> untuk menambahkan.</div>
    @else
      <div class="tw">
        <table>
          <thead>
            <tr>
              <th>Barcode</th>
              <th>Rak</th>
              <th>Kondisi</th>
              <th>Status</th>
              <th>Riwayat Pinjam</th>
              <th class="acts">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($rows as $row)
              <tr>
                <td><strong>{{ $row->kode_barcode }}</strong></td>
                <td>{{ $row->rak?->kode_rak ?? '—' }}</td>
                <td>{{ $row->kondisi }}</td>
                <td>
                  <span class="badge {{ $row->status === 'Tersedia' ? 'ok' : ($row->status === 'Dipinjam' ? 'warn' : 'bad') }}">
                    {{ $row->status }}
                  </span>
                </td>
                <td>{{ $row->riwayat }}x</td>
                <td class="acts">
                  @if ($row->status === 'Dipinjam' || $row->riwayat > 0)
                    <span class="badge">Terkunci</span>
                  @else
                    <form
                      method="post"
                      action="{{ route('koleksi.buku.eksemplar.destroy', [$book->id, $row->id]) }}"
                      onsubmit="return confirm('Hapus eksemplar {{ $row->kode_barcode }}?')"
                    >
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn sm bad">Hapus</button>
                    </form>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
    <div class="pg">{{ $rows->withQueryString()->links() }}</div>
  </div>

  {{-- ===================== POP-UP TAMBAH EKSEMPLAR ===================== --}}
  <dialog id="dlg-tambah-eksemplar" class="sm swal-on-top" @if ($errors->any()) data-auto @endif>
    <form id="form-tambah-eksemplar" method="post" action="{{ route('koleksi.buku.eksemplar.store', $book->id) }}" class="dlg" novalidate>
      @csrf
      <div class="dlg-h">
        <h3>Tambah Eksemplar — {{ $book->judul }}</h3>
        <button type="button" class="x" data-close>×</button>
      </div>

      <div class="dlg-b">
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px">
          <span class="badge">Prefix: <code style="margin-left:4px">{{ $prefixBuku }}</code></span>
          <span class="badge">Berikutnya: <strong style="margin-left:4px">#{{ sprintf('%04d', $nomorBerikut) }}</strong></span>
        </div>

        <div class="fgrid" style="grid-template-columns:1fr">
          <div class="f">
            <label for="ek-rak">Rak Penyimpanan</label>
            <select id="ek-rak" name="id_rak">
              <option value="">— Pilih rak —</option>
              @foreach ($raks as $r)
                <option value="{{ $r->id }}" @selected((string) old('id_rak') === (string) $r->id)>
                  {{ $r->kode_rak }}{{ $r->lokasi ? ' — ' . $r->lokasi : '' }}
                </option>
              @endforeach
            </select>
            @error('id_rak')
              <div class="hint" style="color:#c0392b;margin-top:4px">{{ $message }}</div>
            @enderror
          </div>

          <div class="f">
            <label for="ek-kondisi">Kondisi Fisik</label>
            <select id="ek-kondisi" name="kondisi">
              @foreach (['Bagus', 'Rusak', 'Hilang'] as $k)
                <option value="{{ $k }}" @selected(old('kondisi', 'Bagus') === $k)>{{ $k }}</option>
              @endforeach
            </select>
            @error('kondisi')
              <div class="hint" style="color:#c0392b;margin-top:4px">{{ $message }}</div>
            @enderror
          </div>

          <div class="f">
            <label for="ek-status">Status Awal</label>
            <select id="ek-status" name="status">
              @foreach (['Tersedia', 'Dipinjam', 'Perawatan'] as $s)
                <option value="{{ $s }}" @selected(old('status', 'Tersedia') === $s)>{{ $s }}</option>
              @endforeach
            </select>
            @error('status')
              <div class="hint" style="color:#c0392b;margin-top:4px">{{ $message }}</div>
            @enderror
          </div>

          <div class="f">
            <label for="ek-jumlah">Jumlah Salinan</label>
            <input
              id="ek-jumlah"
              type="number"
              name="jumlah"
              min="1"
              max="500"
              value="{{ old('jumlah', 1) }}"
              placeholder="1 – 500"
            >
            <div class="hint" id="preview-barcode" style="margin-top:4px">
              Akan membuat: <code>{{ sprintf('%s%04d', $prefixBuku, $nomorBerikut) }}</code>
            </div>
            @error('jumlah')
              <div class="hint" style="color:#c0392b;margin-top:4px">{{ $message }}</div>
            @enderror
          </div>
        </div>
      </div>

      <div class="dlg-f">
        <button type="button" class="btn sec" data-close>Batal</button>
        <button type="submit" class="btn" id="btn-simpan-eksemplar">+ Simpan Eksemplar</button>
      </div>
    </form>
  </dialog>
@endsection

@push('scripts')
<script>
(function () {
  const dlg = document.getElementById('dlg-tambah-eksemplar');
  const openBtn = document.getElementById('btn-buka-modal-eksemplar');
  const form = document.getElementById('form-tambah-eksemplar');
  const jumlahInput = document.getElementById('ek-jumlah');
  const previewEl = document.getElementById('preview-barcode');
  const submitBtn = document.getElementById('btn-simpan-eksemplar');

  if (!dlg || !form || !jumlahInput || !previewEl || !submitBtn) return;

  const prefix = @json($prefixBuku);
  const startNum = @json((int) $nomorBerikut);
  let sedangSubmit = false;

  function pad4(n) {
    return String(n).padStart(4, '0');
  }

  function updatePreview() {
    const raw = parseInt(jumlahInput.value, 10);
    const jml = Number.isFinite(raw) && raw > 0 ? Math.min(raw, 500) : 0;

    if (jml <= 0) {
      previewEl.innerHTML = 'Isi jumlah salinan antara 1 sampai 500.';
      return;
    }

    const firstCode = prefix + pad4(startNum);
    const lastCode = prefix + pad4(startNum + jml - 1);
    previewEl.innerHTML = jml === 1
      ? 'Akan membuat: <code>' + firstCode + '</code>'
      : 'Akan membuat (' + jml + '): <code>' + firstCode + '</code> s.d. <code>' + lastCode + '</code>';
  }

  if (openBtn) {
    openBtn.addEventListener('click', function () {
      updatePreview();
      dlg.showModal();
    });
  }

  jumlahInput.addEventListener('input', updatePreview);

  form.addEventListener('submit', function (e) {
    if (sedangSubmit) {
      e.preventDefault();
      return;
    }

    const raw = parseInt(jumlahInput.value, 10);
    const jml = Number.isFinite(raw) && raw > 0 ? Math.min(raw, 500) : 0;
    const ringkasan = jml + ' eksemplar (' + prefix + pad4(startNum) + (jml > 1 ? ' s.d. ' + prefix + pad4(startNum + jml - 1) : '') + ')';

    function jalankanSubmit() {
      sedangSubmit = true;
      submitBtn.disabled = true;
      submitBtn.textContent = 'Menyimpan...';
      form.submit();
    }

    if (typeof Swal !== 'undefined') {
      e.preventDefault();
      Swal.fire({
        target: dlg,
        title: 'Simpan eksemplar?',
        text: 'Akan menambahkan ' + ringkasan + ' untuk buku ini.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, simpan',
        cancelButtonText: 'Batal'
      }).then(function (res) {
        if (res.isConfirmed) {
          jalankanSubmit();
        }
      });
      return;
    }

    sedangSubmit = true;
    submitBtn.disabled = true;
    submitBtn.textContent = 'Menyimpan...';
  });

  updatePreview();
})();
</script>
@endpush
