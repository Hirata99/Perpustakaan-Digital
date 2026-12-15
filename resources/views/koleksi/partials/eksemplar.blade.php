{{-- ===================== EKSEMPLAR ===================== --}}
<div class="ph">
  <div>
    <h2>Eksemplar buku</h2>
    <p class="sub">Salinan fisik setiap buku. Centang beberapa baris, lalu klik Ubah atau Hapus di salah satu baris yang tercentang (atau tombol di bawah tabel) untuk menerapkannya ke semua yang dipilih</p>
  </div>
  <button type="button" class="btn" data-open="dlg-eks-baru">+ Tambah eksemplar</button>
</div>

<dialog id="dlg-eks-baru" @if (old('id_buku') && !old('_method')) data-auto @endif>
  <form method="post" action="{{ route('koleksi.store', 'eksemplar') }}" class="dlg">
    @csrf
    <div class="dlg-h">
      <h3>Tambah eksemplar</h3>
      <button type="button" class="x" data-close>×</button>
    </div>

    <div class="dlg-b">
      <div class="fgrid">
        <div class="full">
          <label for="eks-buku">Buku</label>
          <select name="id_buku" id="eks-buku">
            @foreach ($books as $b)
              <option
                value="{{ $b->id }}"
                data-prefix="{{ $prefixBuku[$b->id] ?? '' }}"
                data-mulai="{{ $nomorBerikut[$b->id] ?? 1 }}"
                @selected((string) old('id_buku') === (string) $b->id)
              >
                {{ $labelBuku[$b->id] ?? $b->judul }}
              </option>
            @endforeach
          </select>
          <div class="hint">Buku yang judulnya sama dibedakan oleh edisi, tahun, penerbit, dan ISBN.</div>
        </div>

        <div>
          <label for="eks-rak">Rak</label>
          <select id="eks-rak" name="id_rak">
            @foreach ($raks as $r)
              <option value="{{ $r->id }}" @selected((string) old('id_rak') === (string) $r->id)>
                {{ $r->kode_rak }} — {{ $r->nama_rak }}
              </option>
            @endforeach
          </select>
        </div>

        <div>
          <label for="eks-kondisi">Kondisi</label>
          <select id="eks-kondisi" name="kondisi">
            @foreach (['Bagus', 'Rusak', 'Hilang'] as $k)
              <option value="{{ $k }}" @selected(old('kondisi') === $k)>{{ $k }}</option>
            @endforeach
          </select>
        </div>

        <div>
          <label for="eks-status">Status</label>
          <select id="eks-status" name="status">
            @foreach (['Tersedia', 'Dipinjam', 'Perawatan'] as $k)
              <option value="{{ $k }}" @selected(old('status') === $k)>{{ $k }}</option>
            @endforeach
          </select>
        </div>

        <div class="full" style="border-top:1px solid var(--line);padding-top:16px">
          <b>Barcode</b>
          <div class="hint" style="margin-top:2px">Dibuat otomatis: 3 huruf inisial judul, kode dari ISBN, lalu nomor urut per buku (contoh MPE-K7Q-0001). Atau tempel daftar barcode sendiri.</div>
        </div>

        <div>
          <label for="eks-jumlah">Jumlah salinan</label>
          <input type="number" name="jumlah" id="eks-jumlah" min="1" max="500" value="{{ old('jumlah', 1) }}">
        </div>

        <div style="align-self:end">
          <div class="hint" id="eks-preview" style="margin:0 0 8px"></div>
        </div>

        <div class="full">
          <label for="eks-manual">Atau tempel daftar barcode</label>
          <textarea name="barcode_manual" id="eks-manual" rows="4" placeholder="Satu barcode per baris">{{ old('barcode_manual') }}</textarea>
          <div class="hint">Bila diisi, jumlah di atas diabaikan. Maksimal 500 barcode.</div>
        </div>

        @if ($raks->isEmpty() || $books->isEmpty())
          <div class="full hint">Isi dulu data Buku dan Rak (menu Master) sebelum menambah eksemplar.</div>
        @endif
      </div>
    </div>

    <div class="dlg-f">
      <button type="button" class="btn sec" data-close>Batal</button>
      <button type="submit" class="btn">Simpan eksemplar</button>
    </div>
  </form>
</dialog>

<form class="bar" method="get" action="{{ route('koleksi') }}">
  <input type="hidden" name="tab" value="eksemplar">
  <div class="f">
    <label for="eks-q">Cari eksemplar</label>
    <input id="eks-q" name="q" value="{{ request('q') }}" placeholder="Barcode, judul, atau ISBN">
  </div>
  <button type="submit" class="btn sec">Cari</button>
  @if (request()->filled('q'))
    <a class="btn sec" href="{{ route('koleksi', ['tab' => 'eksemplar']) }}">Reset</a>
  @endif
</form>

@if ($rows->isEmpty())
  <div class="panel flush">
    <div class="empty">Belum ada eksemplar.</div>
  </div>
@else
  @php
    $kondisiBadge = ['Bagus' => 'ok', 'Rusak' => 'warn', 'Hilang' => 'bad'];
    $statusBadge  = ['Tersedia' => 'ok', 'Dipinjam' => 'info', 'Perawatan' => 'warn'];
  @endphp

  <form id="form-eks" method="post" action="{{ route('koleksi.eksemplar.hapus-massal') }}">
    @csrf
    <div class="panel flush">
      <div class="tw">
        <table>
          <thead>
            <tr>
              <th style="width:44px">
                <input type="checkbox" id="eks-semua" aria-label="Pilih semua di halaman ini">
              </th>
              <th>Barcode</th>
              <th>Buku</th>
              <th>Rak</th>
              <th>Kondisi</th>
              <th>Status</th>
              <th class="acts">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($rows as $e)
              <tr>
                <td>
                  <input
                    type="checkbox"
                    class="eks-cek"
                    name="ids[]"
                    value="{{ $e->id }}"
                    data-status="{{ $e->status }}"
                    data-riwayat="{{ $e->riwayat }}"
                    data-kode="{{ $e->kode_barcode }}"
                    data-judul="{{ $e->buku?->judul ?? '-' }}"
                    data-rak="{{ $e->rak?->kode_rak ?? '-' }}"
                    data-kondisi="{{ $e->kondisi }}"
                    aria-label="Pilih {{ $e->kode_barcode }}"
                  >
                </td>
                <td><b>{{ $e->kode_barcode }}</b></td>
                <td>
                  {{ $e->buku?->judul ?? '-' }}<br>
                  <small class="muted">ISBN {{ $e->buku?->isbn ?? '-' }}</small>
                </td>
                <td>{{ $e->rak?->kode_rak ?? '-' }}</td>
                <td>
                  <span class="badge {{ $kondisiBadge[$e->kondisi] ?? '' }}">{{ $e->kondisi }}</span>
                </td>
                <td>
                  <span class="badge {{ $statusBadge[$e->status] ?? '' }}">{{ $e->status }}</span>
                  @if ($e->riwayat > 0)
                    <br><small class="muted">pernah dipinjam {{ $e->riwayat }}×</small>
                  @endif
                </td>
                <td class="acts">
                  <button type="button" class="btn sm sec eks-row-ubah" data-open="dlg-eks-{{ $e->id }}">Ubah</button>
                  <button type="submit" class="btn sm bad eks-row-hapus" form="hapus-eks-{{ $e->id }}">Hapus</button>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <div class="pg">{{ $rows->withQueryString()->links() }}</div>
    </div>
  </form>

  @foreach ($rows as $e)
    <form id="hapus-eks-{{ $e->id }}" method="post" action="{{ route('koleksi.destroy', ['eksemplar', $e->id]) }}" hidden>
      @csrf
      @method('DELETE')
    </form>

    <dialog id="dlg-eks-{{ $e->id }}" class="sm">
      <form
        method="post"
        action="{{ route('koleksi.update', ['eksemplar', $e->id]) }}"
        class="dlg eks-ubah-form"
        data-nama="{{ $e->kode_barcode }} — {{ $e->buku?->judul ?? '-' }}"
      >
        @csrf
        @method('PUT')
        <div class="dlg-h">
          <h3>Ubah eksemplar {{ $e->kode_barcode }}</h3>
          <button type="button" class="x" data-close>×</button>
        </div>

        <div class="dlg-b">
          <div class="fgrid" style="grid-template-columns:1fr">
            <div>
              <label>Rak</label>
              <select name="id_rak" data-label="Rak">
                @foreach ($raks as $r)
                  <option value="{{ $r->id }}" @selected((string) $r->id === (string) $e->id_rak)>
                    {{ $r->kode_rak }} — {{ $r->nama_rak }}
                  </option>
                @endforeach
              </select>
            </div>
            <div>
              <label>Kondisi</label>
              <select name="kondisi" data-label="Kondisi">
                @foreach (['Bagus', 'Rusak', 'Hilang'] as $k)
                  <option value="{{ $k }}" @selected($e->kondisi === $k)>{{ $k }}</option>
                @endforeach
              </select>
            </div>
            <div>
              <label>Status</label>
              <select name="status" data-label="Status">
                @foreach (['Tersedia', 'Dipinjam', 'Perawatan'] as $k)
                  <option value="{{ $k }}" @selected($e->status === $k)>{{ $k }}</option>
                @endforeach
              </select>
            </div>
          </div>
        </div>

        <div class="dlg-f">
          <button type="button" class="btn sec" data-close>Batal</button>
          <button type="submit" class="btn">Simpan</button>
        </div>
      </form>
    </dialog>
  @endforeach

  <dialog id="dlg-eks-massal" class="sm">
    <div class="dlg">
      <div class="dlg-h">
        <h3>Ubah eksemplar terpilih</h3>
        <button type="button" class="x" data-close>×</button>
      </div>
      <div class="dlg-b">
        <p class="sub" id="eks-massal-info" style="margin:0 0 14px"></p>
        <div class="fgrid" style="grid-template-columns:1fr">
          <div>
            <label>Rak</label>
            <select name="id_rak" form="form-eks">
              <option value="">— tidak diubah —</option>
              @foreach ($raks as $r)
                <option value="{{ $r->id }}">{{ $r->kode_rak }} — {{ $r->nama_rak }}</option>
              @endforeach
            </select>
          </div>
          <div>
            <label>Kondisi</label>
            <select name="kondisi" form="form-eks">
              <option value="">— tidak diubah —</option>
              @foreach (['Bagus', 'Rusak', 'Hilang'] as $k)
                <option value="{{ $k }}">{{ $k }}</option>
              @endforeach
            </select>
          </div>
          <div>
            <label>Status</label>
            <select name="status" form="form-eks">
              <option value="">— tidak diubah —</option>
              <option value="Tersedia">Tersedia</option>
              <option value="Perawatan">Perawatan</option>
            </select>
          </div>
          <div class="hint">Isian yang dibiarkan "tidak diubah" tidak akan dimodifikasi. Eksemplar yang sedang dipinjam hanya bisa diubah rak dan kondisinya; statusnya tidak diubah. Status "Dipinjam" diatur lewat transaksi peminjaman.</div>
        </div>
      </div>
      <div class="dlg-f">
        <button type="button" class="btn sec" data-close>Batal</button>
        <button
          type="submit"
          class="btn"
          id="eks-massal-simpan"
          form="form-eks"
          formaction="{{ route('koleksi.eksemplar.ubah-massal') }}"
        >
          Simpan perubahan
        </button>
      </div>
    </div>
  </dialog>
@endif

@push('scripts')
<script>
  (function() {
    var b = document.getElementById('eks-buku'),
      j = document.getElementById('eks-jumlah'),
      pv = document.getElementById('eks-preview'),
      m = document.getElementById('eks-manual');
    if (b && pv) {
      function no(n) {
        return String(n).padStart(4, '0');
      }
      function tampil() {
        var o = b.options[b.selectedIndex];
        if (!o) {
          pv.textContent = '';
          return;
        }
        if (m && m.value.trim()) {
          pv.textContent = 'Memakai daftar barcode yang ditempel.';
          return;
        }
        var n = Math.max(1, parseInt(j && j.value, 10) || 1),
          mulai = parseInt(o.dataset.mulai, 10) || 1,
          p = o.dataset.prefix || '';
        pv.textContent = 'Barcode yang dibuat: ' + p + no(mulai) + (n > 1 ? ' s.d. ' + p + no(mulai + n - 1) : '');
      }
      b.addEventListener('change', tampil);
      if (j) j.addEventListener('input', tampil);
      if (m) m.addEventListener('input', tampil);
      tampil();
    }

    var f = document.getElementById('form-eks');
    if (!f) return;
    var semua = document.getElementById('eks-semua'),
      mi = document.getElementById('eks-massal-info');

    function semuaCek() {
      return [].slice.call(f.querySelectorAll('.eks-cek'));
    }

    function dipilih() {
      return semuaCek().filter(function(c) {
        return c.checked;
      });
    }

    function nama(c) {
      return c.dataset.kode + ' — ' + c.dataset.judul;
    }

    function ringkas(arr, maks) {
      return arr.length > maks ? arr.slice(0, maks).concat(['… dan ' + (arr.length - maks) + ' lainnya']) : arr;
    }

    function pilah(sel) {
      var bisa = [],
        lewat = [];
      sel.forEach(function(c) {
        if (c.dataset.status === 'Dipinjam') lewat.push(c.dataset.kode + ' (sedang dipinjam)');
        else if (+c.dataset.riwayat > 0) lewat.push(c.dataset.kode + ' (pernah dipinjam)');
        else bisa.push(c);
      });
      return { bisa: bisa, lewat: lewat };
    }

    function hitung() {
      var sel = dipilih(),
        n = sel.length,
        k = pilah(sel),
        dipinjam = sel.filter(function(c) {
          return c.dataset.status === 'Dipinjam';
        }).length;

      semuaCek().forEach(function(c) {
        c.closest('tr').classList.toggle('terpilih', c.checked);
      });
      if (semua) {
        semua.checked = semuaCek().length > 0 && n === semuaCek().length;
      }
      if (mi) {
        mi.textContent = n + ' eksemplar akan diubah.' + (dipinjam ? ' ' + dipinjam + ' sedang dipinjam: status-nya tidak akan diubah (rak dan kondisi tetap bisa).' : '');
      }

      [].slice.call(f.querySelectorAll('.eks-row-ubah, .eks-row-hapus')).forEach(function(btn) {
        var massal = btn.closest('tr').querySelector('.eks-cek').checked && n >= 2,
          ubahBtn = btn.classList.contains('eks-row-ubah');
        btn.textContent = massal ? (ubahBtn ? 'Ubah (' + n + ')' : 'Hapus (' + k.bisa.length + ')') : (ubahBtn ? 'Ubah' : 'Hapus');
        btn.title = massal ? (ubahBtn ? 'Ubah ' + n + ' eksemplar yang dicentang' : 'Hapus ' + k.bisa.length + ' eksemplar yang dicentang') : '';
      });
    }

    f.addEventListener('change', function(e) {
      if (e.target.id === 'eks-semua') {
        semuaCek().forEach(function(c) {
          c.checked = e.target.checked;
        });
      }
      if (e.target.id === 'eks-semua' || e.target.classList.contains('eks-cek')) hitung();
    });

    f.addEventListener('click', function(e) {
      var btn = e.target.closest('.eks-row-ubah, .eks-row-hapus');
      if (!btn) return;
      var cek = btn.closest('tr').querySelector('.eks-cek'),
        sel = dipilih(),
        massal = cek.checked && sel.length >= 2;

      if (btn.classList.contains('eks-row-ubah')) {
        if (massal) {
          e.preventDefault();
          e.stopPropagation();
          document.getElementById('dlg-eks-massal').showModal();
        }
        return;
      }

      e.preventDefault();
      if (!massal) {
        konfirmasi({
          judul: 'Hapus eksemplar?',
          baris: [nama(cek), 'Rak ' + cek.dataset.rak + ' · ' + cek.dataset.kondisi + ' · ' + cek.dataset.status],
          catatan: 'Tindakan ini tidak bisa dibatalkan.',
          ya: 'Hapus',
          bahaya: true
        }, function() {
          document.getElementById('hapus-eks-' + cek.value).submit();
        });
        return;
      }

      var k = pilah(sel);
      if (!k.bisa.length) {
        konfirmasi({
          judul: 'Tidak ada yang bisa dihapus',
          baris: ringkas(k.lewat, 10),
          catatan: 'Eksemplar yang sedang atau pernah dipinjam tidak bisa dihapus. Ubah status atau kondisinya (Perawatan / Hilang) agar tidak dipinjam lagi.',
          tanpaYa: true
        });
        return;
      }

      var baris = ['Akan dihapus (' + k.bisa.length + '):'].concat(ringkas(k.bisa.map(nama), 10));
      if (k.lewat.length) baris = baris.concat(['', 'Dilewati (' + k.lewat.length + '):'], ringkas(k.lewat, 10));

      konfirmasi({
        judul: 'Hapus ' + k.bisa.length + ' eksemplar?',
        baris: baris,
        catatan: 'Tindakan ini tidak bisa dibatalkan.',
        ya: 'Hapus ' + k.bisa.length,
        bahaya: true
      }, function() {
        f.submit();
      });
    });

    var simpan = document.getElementById('eks-massal-simpan');
    if (simpan) {
      simpan.addEventListener('click', function(e) {
        e.preventDefault();
        var dlg = document.getElementById('dlg-eks-massal'),
          sel = dipilih(),
          baris = [];

        [['id_rak', 'Rak'], ['kondisi', 'Kondisi'], ['status', 'Status']].forEach(function(x) {
          var s = dlg.querySelector('select[name="' + x[0] + '"]');
          if (s && s.value) baris.push(x[1] + ' → ' + s.options[s.selectedIndex].textContent.trim());
        });

        if (!baris.length) {
          konfirmasi({
            judul: 'Belum ada yang diubah',
            baris: ['Pilih rak, kondisi, atau status yang ingin diubah.'],
            tanpaYa: true
          });
          return;
        }

        var statusSelect = dlg.querySelector('select[name="status"]');
        var dipinjam = sel.filter(function(c) {
          return c.dataset.status === 'Dipinjam';
        }).length;

        konfirmasi({
          judul: 'Ubah ' + sel.length + ' eksemplar?',
          baris: ['Perubahan:'].concat(baris, ['', 'Eksemplar yang diubah:'], ringkas(sel.map(nama), 10)),
          catatan: (dipinjam && statusSelect && statusSelect.value)
            ? dipinjam + ' eksemplar sedang dipinjam: status-nya tidak diubah.'
            : '',
          ya: 'Ya, ubah ' + sel.length
        }, function() {
          f.action = simpan.getAttribute('formaction');
          f.submit();
        });
      });
    }

    document.addEventListener('submit', function(e) {
      var fm = e.target;
      if (!fm.classList || !fm.classList.contains('eks-ubah-form')) return;
      e.preventDefault();
      var perubahan = [];
      [].slice.call(fm.querySelectorAll('select')).forEach(function(s) {
        var asli = [].slice.call(s.options).filter(function(o) {
          return o.defaultSelected;
        })[0];
        var lama = asli ? asli.textContent.trim() : '',
          baru = s.options[s.selectedIndex].textContent.trim();
        if (lama !== baru) perubahan.push(s.dataset.label + ': ' + lama + ' → ' + baru);
      });

      if (!perubahan.length) {
        konfirmasi({
          judul: 'Tidak ada perubahan',
          baris: ['Belum ada isian yang diubah.'],
          tanpaYa: true
        });
        return;
      }

      konfirmasi({
        judul: 'Simpan perubahan?',
        baris: [fm.dataset.nama].concat(perubahan),
        ya: 'Ya, simpan'
      }, function() {
        fm.submit();
      });
    }, true);

    hitung();
  })();
</script>
@endpush