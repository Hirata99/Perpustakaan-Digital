@extends('layouts.app')

@section('title', 'Eksemplar — ' . $book->judul)

@section('content')
  <style>
    dialog.swal-on-top .swal2-container {
      z-index: 2147483647 !important;
    }
  </style>

  <div class="ph">
    <div>
      <h2><i class="bi bi-upc-scan"></i> Eksemplar: {{ $book->judul }}</h2>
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
      <div class="empty">Belum ada eksemplar untuk buku ini. Klik <strong>Tambah Eksemplar</strong> untuk menambahkan.</div>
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
                <td>
                  @if ($row->rak)
                    {{ $row->rak->kode_rak }}{{ $row->rak->nama_rak ? ' — ' . $row->rak->nama_rak : '' }}
                  @else
                    —
                  @endif
                </td>
                <td>{{ $row->kondisi }}</td>
                <td>
                  <span class="badge {{ $row->status === 'Tersedia' ? 'ok' : ($row->status === 'Dipinjam' ? 'warn' : 'bad') }}">
                    {{ $row->status }}
                  </span>
                </td>
                <td>{{ $row->riwayat }}x</td>
                <td class="acts">
                  <div style="display:inline-flex;gap:6px;align-items:center;justify-content:flex-end;white-space:nowrap">
                    <button
                      type="button"
                      class="btn sm sec btn-edit-eksemplar"
                      data-url="{{ route('koleksi.buku.eksemplar.update', [$book->id, $row->id]) }}"
                      data-barcode="{{ $row->kode_barcode }}"
                      data-rak="{{ $row->id_rak ?? '' }}"
                      data-kondisi="{{ $row->kondisi }}"
                      data-status="{{ $row->status }}"
                      title="Edit Eksemplar"
                      aria-label="Edit Eksemplar"
                      style="width:36px;height:36px;padding:0;display:inline-flex;align-items:center;justify-content:center;font-size:1.15rem"
                    >
                      <i class="bi bi-pencil"></i>
                    </button>

                    @if ($row->status === 'Dipinjam' || $row->riwayat > 0)
                      <span class="badge">Terkunci</span>
                    @else
                      <form
                        method="post"
                        action="{{ route('koleksi.buku.eksemplar.destroy', [$book->id, $row->id]) }}"
                        class="form-hapus-eksemplar"
                        data-barcode="{{ $row->kode_barcode }}"
                        style="margin:0;display:inline-flex"
                      >
                        @csrf
                        @method('DELETE')
                        <button
                          type="submit"
                          class="btn sm bad"
                          title="Hapus Eksemplar"
                          aria-label="Hapus Eksemplar"
                          style="width:36px;height:36px;padding:0;display:inline-flex;align-items:center;justify-content:center;font-size:1.15rem"
                        >
                          <i class="bi bi-trash"></i>
                        </button>
                      </form>
                    @endif
                  </div>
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
  <dialog id="dlg-tambah-eksemplar" class="sm swal-on-top" @if ($errors->any() && !$errors->hasBag('editEksemplar')) data-auto @endif>
    <form id="form-tambah-eksemplar" method="post" action="{{ route('koleksi.buku.eksemplar.store', $book->id) }}" class="dlg" novalidate>
      @csrf
      <div class="dlg-h">
        <h3>Tambah Eksemplar — {{ $book->judul }}</h3>
        <button type="button" class="x" data-close aria-label="Tutup">✕</button>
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
                  {{ $r->kode_rak }}{{ $r->nama_rak ? ' — ' . $r->nama_rak : '' }}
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
        <button type="submit" class="btn" id="btn-simpan-eksemplar">Simpan Eksemplar</button>
      </div>
    </form>
  </dialog>

  {{-- ===================== POP-UP EDIT EKSEMPLAR ===================== --}}
  <dialog id="dlg-edit-eksemplar" class="sm swal-on-top" @if ($errors->hasBag('editEksemplar')) data-auto @endif>
    <form id="form-edit-eksemplar" method="post" action="{{ old('_edit_action', '') }}" class="dlg" novalidate>
      @csrf
      @method('PUT')
      <input type="hidden" name="_edit_action" id="edit-ek-action" value="{{ old('_edit_action', '') }}">
      <input type="hidden" name="_edit_barcode" id="edit-ek-barcode-hidden" value="{{ old('_edit_barcode', '') }}">

      <div class="dlg-h">
        <h3>Edit Eksemplar <span id="edit-ek-judul-kode">{{ old('_edit_barcode') ? '— ' . old('_edit_barcode') : '' }}</span></h3>
        <button type="button" class="x" data-close aria-label="Tutup">✕</button>
      </div>

      <div class="dlg-b">
        <div class="fgrid" style="grid-template-columns:1fr">
          <div class="f">
            <label for="edit-ek-rak">Rak Penyimpanan</label>
            <select id="edit-ek-rak" name="id_rak">
              <option value="">— Pilih rak —</option>
              @foreach ($raks as $r)
                <option value="{{ $r->id }}" @selected((string) old('id_rak') === (string) $r->id)>
                  {{ $r->kode_rak }}{{ $r->nama_rak ? ' — ' . $r->nama_rak : '' }}
                </option>
              @endforeach
            </select>
            @error('id_rak', 'editEksemplar')
              <div class="hint" style="color:#c0392b;margin-top:4px">{{ $message }}</div>
            @enderror
          </div>

          <div class="f">
            <label for="edit-ek-kondisi">Kondisi Fisik</label>
            <select id="edit-ek-kondisi" name="kondisi">
              @foreach (['Bagus', 'Rusak', 'Hilang'] as $k)
                <option value="{{ $k }}" @selected(old('kondisi') === $k)>{{ $k }}</option>
              @endforeach
            </select>
            @error('kondisi', 'editEksemplar')
              <div class="hint" style="color:#c0392b;margin-top:4px">{{ $message }}</div>
            @enderror
          </div>

          <div class="f">
            <label for="edit-ek-status">Status</label>
            <select id="edit-ek-status" name="status">
              @foreach (['Tersedia', 'Dipinjam', 'Perawatan'] as $s)
                <option value="{{ $s }}" @selected(old('status') === $s)>{{ $s }}</option>
              @endforeach
            </select>
            @error('status', 'editEksemplar')
              <div class="hint" style="color:#c0392b;margin-top:4px">{{ $message }}</div>
            @enderror
          </div>
        </div>
      </div>

      <div class="dlg-f">
        <button type="button" class="btn sec" data-close>Batal</button>
        <button type="submit" class="btn" id="btn-update-eksemplar">Perbarui Eksemplar</button>
      </div>
    </form>
  </dialog>
@endsection

@push('scripts')
<script>
(function () {
  // ===== AUTO-HIDE NOTIFIKASI 1 DETIK =====
  document.querySelectorAll('.flash-auto-hide').forEach(function (el) {
    setTimeout(function () {
      el.style.transition = 'opacity 0.25s ease';
      el.style.opacity = '0';
      setTimeout(function () {
        el.remove();
      }, 250);
    }, 1000);
  });

  // ===== TAMBAH EKSEMPLAR =====
  const dlg = document.getElementById('dlg-tambah-eksemplar');
  const openBtn = document.getElementById('btn-buka-modal-eksemplar');
  const form = document.getElementById('form-tambah-eksemplar');
  const jumlahInput = document.getElementById('ek-jumlah');
  const previewEl = document.getElementById('preview-barcode');
  const submitBtn = document.getElementById('btn-simpan-eksemplar');

  if (dlg && form && jumlahInput && previewEl && submitBtn) {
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
  }

  // ===== EDIT EKSEMPLAR =====
  const dlgEdit = document.getElementById('dlg-edit-eksemplar');
  const formEdit = document.getElementById('form-edit-eksemplar');
  const editActionInput = document.getElementById('edit-ek-action');
  const editBarcodeHidden = document.getElementById('edit-ek-barcode-hidden');
  const editJudulKode = document.getElementById('edit-ek-judul-kode');
  const editRak = document.getElementById('edit-ek-rak');
  const editKondisi = document.getElementById('edit-ek-kondisi');
  const editStatus = document.getElementById('edit-ek-status');
  const updateBtn = document.getElementById('btn-update-eksemplar');

  if (dlgEdit && formEdit && editRak && editKondisi && editStatus && updateBtn) {
    let sedangUpdate = false;

    document.querySelectorAll('.btn-edit-eksemplar').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const url = btn.dataset.url || '';
        const barcode = btn.dataset.barcode || '';
        const rak = btn.dataset.rak || '';
        const kondisi = btn.dataset.kondisi || 'Bagus';
        const status = btn.dataset.status || 'Tersedia';

        formEdit.action = url;
        if (editActionInput) editActionInput.value = url;
        if (editBarcodeHidden) editBarcodeHidden.value = barcode;
        if (editJudulKode) editJudulKode.textContent = barcode ? '— ' + barcode : '';

        editRak.value = rak;
        editKondisi.value = kondisi;
        editStatus.value = status;

        dlgEdit.showModal();
      });
    });

    formEdit.addEventListener('submit', function (e) {
      if (sedangUpdate) {
        e.preventDefault();
        return;
      }

      const barcode = editBarcodeHidden ? editBarcodeHidden.value : '';

      function jalankanUpdate() {
        sedangUpdate = true;
        updateBtn.disabled = true;
        updateBtn.textContent = 'Memperbarui...';
        formEdit.submit();
      }

      if (typeof Swal !== 'undefined') {
        e.preventDefault();
        Swal.fire({
          target: dlgEdit,
          title: 'Perbarui eksemplar?',
          text: 'Simpan perubahan data untuk eksemplar ' + (barcode || 'ini') + '.',
          icon: 'question',
          showCancelButton: true,
          confirmButtonText: 'Ya, perbarui',
          cancelButtonText: 'Batal'
        }).then(function (res) {
          if (res.isConfirmed) {
            jalankanUpdate();
          }
        });
        return;
      }

      sedangUpdate = true;
      updateBtn.disabled = true;
      updateBtn.textContent = 'Memperbarui...';
    });
  }

  // ===== HAPUS EKSEMPLAR (SWEETALERT2) =====
  document.querySelectorAll('.form-hapus-eksemplar').forEach(function (formHapus) {
    let sedangHapus = false;

    formHapus.addEventListener('submit', function (e) {
      if (sedangHapus) {
        e.preventDefault();
        return;
      }

      const barcode = formHapus.dataset.barcode || 'eksemplar ini';
      const btnHapus = formHapus.querySelector('button[type="submit"]');

      function jalankanHapus() {
        sedangHapus = true;
        if (btnHapus) {
          btnHapus.disabled = true;
          btnHapus.innerHTML = '<i class="bi bi-hourglass-split"></i>';
        }
        formHapus.submit();
      }

      if (typeof Swal !== 'undefined') {
        e.preventDefault();
        Swal.fire({
          title: 'Hapus eksemplar?',
          text: 'Eksemplar ' + barcode + ' akan dihapus secara permanen.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#c0392b',
          confirmButtonText: 'Ya, hapus',
          cancelButtonText: 'Batal'
        }).then(function (res) {
          if (res.isConfirmed) {
            jalankanHapus();
          }
        });
        return;
      }

      if (!window.confirm('Hapus eksemplar ' + barcode + '?')) {
        e.preventDefault();
        return;
      }

      sedangHapus = true;
      if (btnHapus) {
        btnHapus.disabled = true;
        btnHapus.innerHTML = '<i class="bi bi-hourglass-split"></i>';
      }
    });
  });

  // ===== AUTO OPEN MODAL JIKA ADA ERROR VALIDASI =====
  document.querySelectorAll('dialog[data-auto]').forEach(function (d) {
    if (typeof d.showModal === 'function' && !d.open) {
      d.showModal();
    }
  });

  // ===== TUTUP MODAL VIA [data-close] =====
  document.querySelectorAll('dialog [data-close]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const parentDlg = btn.closest('dialog');
      if (parentDlg && typeof parentDlg.close === 'function') {
        parentDlg.close();
      }
    });
  });
})();
</script>
@endpush
