@extends('layouts.app')

@section('title', $edit->exists ? 'Ubah Buku — ' . $edit->judul : 'Tambah Buku Baru')

@section('content')
  @php
    $pesanValidasi = session('pesan_validasi', []);

    $authorSource = old('penulis', $selectedAuthorIds ?? ($edit->exists ? $edit->authors->pluck('id')->all() : []));
    $selectedAuthors = collect(is_array($authorSource) ? $authorSource : [])
        ->map(fn ($v) => (string) $v)
        ->all();

    $categorySource = old('kategori', $selectedCategoryIds ?? ($edit->exists ? $edit->categories->pluck('id')->all() : []));
    $selectedCategories = collect(is_array($categorySource) ? $categorySource : [])
        ->map(fn ($v) => (string) $v)
        ->all();

    $selectedPublisher = (string) old('publisher_id', $edit->publisher_id);
  @endphp

  <style>
    .bk-wrap { max-width: 1160px; margin: 0 auto; }
    .bk-top { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px; margin-bottom: 18px; }
    .bk-crumb { font-size: 12px; color: var(--muted, #64748b); margin-bottom: 4px; }
    .bk-title { margin: 0; font-size: 22px; font-weight: 700; letter-spacing: -0.02em; }
    .bk-sub { margin: 4px 0 0; font-size: 13.5px; color: var(--muted, #64748b); }
    .bk-layout { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 20px; align-items: start; }
    @media (max-width: 920px) { .bk-layout { grid-template-columns: 1fr; } }
    .bk-main { display: flex; flex-direction: column; gap: 18px; }
    .bk-card { background: var(--card, #ffffff); border: 1px solid var(--line, #e2e8f0); border-radius: 14px; padding: 20px 22px; box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04); }
    .bk-card-head { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; padding-bottom: 12px; margin-bottom: 16px; border-bottom: 1px solid var(--line, #e2e8f0); }
    .bk-card-head h3 { margin: 0; font-size: 15.5px; font-weight: 650; }
    .bk-card-head span { font-size: 12px; color: var(--muted, #64748b); }
    .bk-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 16px; }
    @media (max-width: 640px) { .bk-grid-2 { grid-template-columns: 1fr; } }
    .bk-span-2 { grid-column: 1 / -1; }
    .bk-field label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; }
    .bk-field input[type="text"],
    .bk-field input[type="number"],
    .bk-field input[type="search"],
    .bk-field select,
    .bk-field textarea {
      width: 100%; box-sizing: border-box; border-radius: 9px;
      border: 1px solid var(--line, #cbd5e1); background: var(--input-bg, #ffffff);
      color: inherit; font-size: 14px; padding: 9px 12px;
      transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .bk-field input:focus, .bk-field select:focus, .bk-field textarea:focus {
      outline: none; border-color: var(--accent, #2563eb);
      box-shadow: 0 0 0 3px color-mix(in srgb, var(--accent, #2563eb) 16%, transparent);
    }
    .bk-field textarea { min-height: 112px; resize: vertical; line-height: 1.5; }
    .bk-err { margin-top: 5px; font-size: 12.5px; font-weight: 500; color: #dc2626; }
    .bk-help { margin-top: 5px; font-size: 12px; color: var(--muted, #64748b); }
    .bk-checklist { max-height: 185px; overflow-y: auto; border: 1px solid var(--line, #e2e8f0); border-radius: 10px; padding: 6px; display: flex; flex-direction: column; gap: 2px; background: color-mix(in srgb, var(--card, #ffffff) 96%, #f8fafc); }
    .bk-check-item { display: flex !important; align-items: center; gap: 8px; padding: 6px 8px; margin: 0 !important; border-radius: 7px; font-weight: 500 !important; font-size: 13.5px !important; cursor: pointer; }
    .bk-check-item:hover { background: color-mix(in srgb, var(--accent, #2563eb) 8%, transparent); }
    .bk-check-item input[type="checkbox"] { width: 15px; height: 15px; margin: 0; accent-color: var(--accent, #2563eb); }
    .bk-side { position: sticky; top: 20px; display: flex; flex-direction: column; gap: 16px; }
    .bk-cover-box { border: 1.5px dashed var(--line, #cbd5e1); border-radius: 12px; padding: 14px; text-align: center; background: color-mix(in srgb, var(--card, #ffffff) 95%, #f8fafc); }
    .bk-cover-preview { width: 100%; max-height: 220px; object-fit: cover; border-radius: 9px; border: 1px solid var(--line, #e2e8f0); margin-bottom: 10px; }
    .bk-cover-placeholder { height: 150px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px; color: var(--muted, #64748b); font-size: 13px; }
    .bk-meta-row { display: flex; justify-content: space-between; align-items: center; font-size: 13px; padding: 7px 0; border-bottom: 1px dashed var(--line, #e2e8f0); }
    .bk-meta-row:last-child { border-bottom: 0; padding-bottom: 0; }
    .bk-actions { display: flex; flex-direction: column; gap: 8px; margin-top: 14px; }
    .bk-actions .btn { width: 100%; justify-content: center; text-align: center; }
  </style>

  <div class="bk-wrap">
    <div class="bk-top">
      <div>
        <div class="bk-crumb">Koleksi / Buku / {{ $edit->exists ? 'Ubah #' . $edit->id : 'Tambah' }}</div>
        <h2 class="bk-title">{{ $edit->exists ? 'Ubah Data Buku' : 'Tambah Buku Baru' }}</h2>
        <p class="bk-sub">
          {{ $edit->exists
              ? 'Perbarui informasi bibliografi, relasi penulis & kategori, serta sampul buku.'
              : 'Lengkapi detail buku baru untuk ditambahkan ke katalog perpustakaan.' }}
        </p>
      </div>
      <a class="btn sec" href="{{ route('koleksi', ['tab' => 'buku']) }}">← Kembali ke Daftar</a>
    </div>

    <form
      id="form-buku"
      method="post"
      enctype="multipart/form-data"
      novalidate
      action="{{ $edit->exists ? route('koleksi.update', ['buku', $edit->id]) : route('koleksi.store', 'buku') }}"
    >
      @csrf
      @if ($edit->exists)
        @method('PUT')
      @endif

      <div class="bk-layout">
        <div class="bk-main">
          <section class="bk-card">
            <div class="bk-card-head">
              <h3>Informasi Utama</h3>
              <span>Wajib diisi</span>
            </div>

            <div class="bk-grid-2">
              <div class="bk-field bk-span-2">
                <label for="bk-judul">Judul Buku *</label>
                <input id="bk-judul" type="text" name="judul" value="{{ old('judul', $edit->judul) }}" placeholder="Masukkan judul lengkap buku">
                @if (! empty($pesanValidasi['judul']))
                  <div class="bk-err">{{ $pesanValidasi['judul'] }}</div>
                @endif
              </div>

              <div class="bk-field">
                <label for="bk-isbn">ISBN *</label>
                <input
                  id="bk-isbn"
                  type="text"
                  name="isbn"
                  maxlength="13"
                  value="{{ old('isbn', $edit->isbn) }}"
                  placeholder="Maks. 13 karakter (angka & -)"
                  oninput="filterIsbn(this)"
                >
                @if (! empty($pesanValidasi['isbn']))
                  <div class="bk-err">{{ $pesanValidasi['isbn'] }}</div>
                @endif
              </div>

              <div class="bk-field">
                <label for="bk-penerbit">Penerbit *</label>
                <select id="bk-penerbit" name="publisher_id">
                  <option value="" @selected($selectedPublisher === '')>— Pilih penerbit —</option>
                  @foreach ($publishers as $p)
                    <option value="{{ $p->id }}" @selected($selectedPublisher === (string) $p->id)>
                      {{ $p->nama_penerbit }}
                    </option>
                  @endforeach
                </select>
                @if (! empty($pesanValidasi['publisher_id']))
                  <div class="bk-err">{{ $pesanValidasi['publisher_id'] }}</div>
                @endif
              </div>
            </div>
          </section>

          <section class="bk-card">
            <div class="bk-card-head">
              <h3>Spesifikasi Terbitan</h3>
              <span>Detail fisik &amp; edisi</span>
            </div>

            <div class="bk-grid-2">
              <div class="bk-field">
                <label for="bk-tahun">Tahun Terbit *</label>
                <input id="bk-tahun" type="number" name="tahun_terbit" value="{{ old('tahun_terbit', $edit->tahun_terbit) }}" placeholder="{{ date('Y') }}">
                @if (! empty($pesanValidasi['tahun_terbit']))
                  <div class="bk-err">{{ $pesanValidasi['tahun_terbit'] }}</div>
                @endif
              </div>

              <div class="bk-field">
                <label for="bk-halaman">Jumlah Halaman *</label>
                <input id="bk-halaman" type="number" name="jumlah_halaman" value="{{ old('jumlah_halaman', $edit->jumlah_halaman) }}" placeholder="Contoh: 256">
                @if (! empty($pesanValidasi['jumlah_halaman']))
                  <div class="bk-err">{{ $pesanValidasi['jumlah_halaman'] }}</div>
                @endif
              </div>

              <div class="bk-field">
                <label for="bk-edisi">Edisi</label>
                <input id="bk-edisi" type="text" name="edisi" value="{{ old('edisi', $edit->edisi) }}" placeholder="Contoh: Cetakan ke-1 / Edisi 2">
                @if (! empty($pesanValidasi['edisi']))
                  <div class="bk-err">{{ $pesanValidasi['edisi'] }}</div>
                @endif
              </div>

              <div class="bk-field">
                <label for="bk-bahasa">Bahasa</label>
                <input id="bk-bahasa" type="text" name="bahasa" value="{{ old('bahasa', $edit->bahasa) }}" placeholder="Contoh: Indonesia">
                @if (! empty($pesanValidasi['bahasa']))
                  <div class="bk-err">{{ $pesanValidasi['bahasa'] }}</div>
                @endif
              </div>
            </div>
          </section>

          <section class="bk-card">
            <div class="bk-card-head">
              <h3>Penulis &amp; Kategori</h3>
              <span>Wajib pilih minimal 1</span>
            </div>

            <div class="bk-grid-2">
              <div class="bk-field">
                <label for="filter-penulis">Penulis *</label>
                <input id="filter-penulis" type="search" placeholder="Ketik nama penulis untuk memfilter…" oninput="filterChecklist(this, 'list-penulis')">
                <div id="list-penulis" class="bk-checklist" style="margin-top:8px">
                  @forelse ($authors as $a)
                    <label class="bk-check-item" data-nama="{{ strtolower($a->nama_penulis ?? '') }}">
                      <input type="checkbox" name="penulis[]" value="{{ $a->id }}" @checked(in_array((string) $a->id, $selectedAuthors, true))>
                      <span>{{ $a->nama_penulis }}</span>
                    </label>
                  @empty
                    <div class="bk-help" style="padding:8px">Belum ada data penulis. Tambah dulu di menu Master.</div>
                  @endforelse
                  <div class="bk-help" data-kosong style="display:none;padding:8px">Tidak ada penulis yang cocok.</div>
                </div>
                @if (! empty($pesanValidasi['penulis']))
                  <div class="bk-err">{{ $pesanValidasi['penulis'] }}</div>
                @endif
              </div>

              <div class="bk-field">
                <label for="filter-kategori">Kategori *</label>
                <input id="filter-kategori" type="search" placeholder="Ketik nama kategori untuk memfilter…" oninput="filterChecklist(this, 'list-kategori')">
                <div id="list-kategori" class="bk-checklist" style="margin-top:8px">
                  @forelse ($categories as $c)
                    <label class="bk-check-item" data-nama="{{ strtolower($c->nama_kategori ?? '') }}">
                      <input type="checkbox" name="kategori[]" value="{{ $c->id }}" @checked(in_array((string) $c->id, $selectedCategories, true))>
                      <span>{{ $c->nama_kategori }}</span>
                    </label>
                  @empty
                    <div class="bk-help" style="padding:8px">Belum ada data kategori. Tambah dulu di menu Master.</div>
                  @endforelse
                  <div class="bk-help" data-kosong style="display:none;padding:8px">Tidak ada kategori yang cocok.</div>
                </div>
                @if (! empty($pesanValidasi['kategori']))
                  <div class="bk-err">{{ $pesanValidasi['kategori'] }}</div>
                @endif
              </div>
            </div>
          </section>

          <section class="bk-card">
            <div class="bk-card-head">
              <h3>Sinopsis</h3>
              <span>Ringkasan isi buku</span>
            </div>

            <div class="bk-field">
              <label for="bk-sinopsis">Deskripsi / Sinopsis</label>
              <textarea id="bk-sinopsis" name="sinopsis" placeholder="Tuliskan ringkasan singkat mengenai topik atau isi buku...">{{ old('sinopsis', $edit->sinopsis) }}</textarea>
              @if (! empty($pesanValidasi['sinopsis']))
                <div class="bk-err">{{ $pesanValidasi['sinopsis'] }}</div>
              @endif
            </div>
          </section>
        </div>

        <aside class="bk-side">
          <div class="bk-card">
            <div class="bk-card-head">
              <h3>Sampul Buku</h3>
              <span>Maks. 2 MB</span>
            </div>

            <div class="bk-cover-box">
              @if ($edit->exists && $edit->cover_image)
                <img id="bk-cover-img" class="bk-cover-preview" src="{{ asset('storage/' . $edit->cover_image) }}" alt="Cover {{ $edit->judul }}">
              @else
                <img id="bk-cover-img" class="bk-cover-preview" src="" alt="Preview cover" style="display:none">
                <div id="bk-cover-empty" class="bk-cover-placeholder">
                  <strong>Belum ada sampul</strong>
                  <span>JPG, PNG, atau WebP</span>
                </div>
              @endif
            </div>

            <div class="bk-field" style="margin-top:12px">
              <label for="bk-cover">{{ $edit->exists ? 'Ganti File Sampul' : 'Unggah File Sampul' }}</label>
              <input id="bk-cover" type="file" name="cover" accept="image/*" style="font-size:12.5px">
              <div class="bk-help">
                @if ($edit->exists)
                  Kosongkan bila tetap memakai sampul saat ini.
                @else
                  Disarankan rasio potret agar serasi di katalog.
                @endif
              </div>
              @if (! empty($pesanValidasi['cover']))
                <div class="bk-err">{{ $pesanValidasi['cover'] }}</div>
              @endif
            </div>
          </div>

          <div class="bk-card">
            <div class="bk-card-head">
              <h3>Ringkasan</h3>
              <span>{{ $edit->exists ? 'Mode Ubah' : 'Mode Tambah' }}</span>
            </div>

            <div class="bk-meta-row">
              <span>Status Data</span>
              <strong>{{ $edit->exists ? 'Tersimpan' : 'Draf Baru' }}</strong>
            </div>
            @if ($edit->exists)
              <div class="bk-meta-row">
                <span>Stok Fisik</span>
                <strong>{{ $edit->stok_tersedia ?? 0 }} / {{ $edit->total_stok ?? 0 }}</strong>
              </div>
            @endif
            <div class="bk-meta-row">
              <span>Master Data</span>
              <strong>{{ $publishers->count() }} P · {{ $authors->count() }} Pn · {{ $categories->count() }} K</strong>
            </div>

            <div class="bk-actions">
              <button type="submit" class="btn">
                {{ $edit->exists ? 'Simpan Perubahan' : 'Simpan Buku' }}
              </button>
              <a class="btn sec" href="{{ route('koleksi', ['tab' => 'buku']) }}">Batal</a>
            </div>
          </div>
        </aside>
      </div>
    </form>
  </div>

  <script>
    (function () {
      var formBuku = document.getElementById('form-buku');
      if (!formBuku) return;

      var formBerubah = false;
      var sedangSubmit = false;
      var tombolSubmit = formBuku.querySelector('button[type="submit"]');
      var teksAsliTombol = tombolSubmit ? tombolSubmit.textContent : '';

      formBuku.addEventListener('input', function (e) {
        if (e.target && (e.target.id === 'filter-penulis' || e.target.id === 'filter-kategori')) {
          return;
        }
        formBerubah = true;
      });

      formBuku.addEventListener('change', function (e) {
        if (e.target && (e.target.id === 'filter-penulis' || e.target.id === 'filter-kategori')) {
          return;
        }
        formBerubah = true;
      });

      formBuku.addEventListener('submit', function (e) {
        // Jika sudah dalam proses kirim, blokir pengiriman kedua dan seterusnya
        if (sedangSubmit) {
          e.preventDefault();
          return;
        }

        sedangSubmit = true;
        formBerubah = false;

        if (tombolSubmit) {
          tombolSubmit.disabled = true;
          tombolSubmit.textContent = 'Menyimpan...';
          tombolSubmit.style.opacity = '0.7';
          tombolSubmit.style.cursor = 'not-allowed';
        }
      });

      // Jika halaman dikembalikan dari bfcache browser (mis. klik Back)
      window.addEventListener('pageshow', function (e) {
        if (e.persisted) {
          sedangSubmit = false;
          if (tombolSubmit) {
            tombolSubmit.disabled = false;
            tombolSubmit.textContent = teksAsliTombol;
            tombolSubmit.style.opacity = '';
            tombolSubmit.style.cursor = '';
          }
        }
      });

      window.addEventListener('beforeunload', function (e) {
        if (formBerubah && !sedangSubmit) {
          e.preventDefault();
          e.returnValue = '';
        }
      });
    })();

    (function () {
      var formBuku = document.getElementById('form-buku');
      if (!formBuku) return;

      var formBerubah = false;
      var sedangSubmit = false;

      // Tandai form sudah diubah saat pengguna mengetik atau memilih input/checkbox/file
      formBuku.addEventListener('input', function (e) {
        // Abaikan kotak pencarian filter penulis & kategori
        if (e.target && (e.target.id === 'filter-penulis' || e.target.id === 'filter-kategori')) {
          return;
        }
        formBerubah = true;
      });

      formBuku.addEventListener('change', function (e) {
        if (e.target && (e.target.id === 'filter-penulis' || e.target.id === 'filter-kategori')) {
          return;
        }
        formBerubah = true;
      });

      // Matikan peringatan saat form resmi disubmit
      formBuku.addEventListener('submit', function () {
        sedangSubmit = true;
      });

      // Munculkan konfirmasi bawaan browser jika halaman di-refresh / ditutup
      window.addEventListener('beforeunload', function (e) {
        if (formBerubah && !sedangSubmit) {
          e.preventDefault();
          e.returnValue = '';
        }
      });
    })();

    function filterIsbn(el) {
      var bersih = (el.value || '').replace(/[^0-9-]/g, '').slice(0, 13);
      if (el.value !== bersih) {
        el.value = bersih;
      }
    }

    (function () {
      var formBuku = document.getElementById('form-buku');
      if (!formBuku) return;

      var formBerubah = false;
      var sedangSubmit = false;
      var tombolSubmit = formBuku.querySelector('button[type="submit"]');
      var teksAsliTombol = tombolSubmit ? tombolSubmit.textContent : '';
      var isEdit = @json($edit->exists);

      function kunciTombolSubmit() {
        sedangSubmit = true;
        formBerubah = false;
        if (tombolSubmit) {
          tombolSubmit.disabled = true;
          tombolSubmit.textContent = 'Menyimpan...';
          tombolSubmit.style.opacity = '0.7';
          tombolSubmit.style.cursor = 'not-allowed';
        }
      }

      function bukaKunciTombolSubmit() {
        sedangSubmit = false;
        if (tombolSubmit) {
          tombolSubmit.disabled = false;
          tombolSubmit.textContent = teksAsliTombol;
          tombolSubmit.style.opacity = '';
          tombolSubmit.style.cursor = '';
        }
      }

      formBuku.addEventListener('input', function (e) {
        if (e.target && (e.target.id === 'filter-penulis' || e.target.id === 'filter-kategori')) {
          return;
        }
        formBerubah = true;
      });

      formBuku.addEventListener('change', function (e) {
        if (e.target && (e.target.id === 'filter-penulis' || e.target.id === 'filter-kategori')) {
          return;
        }
        formBerubah = true;
      });

      formBuku.addEventListener('submit', function (e) {
        if (sedangSubmit) {
          e.preventDefault();
          return;
        }

        // Jika SweetAlert2 tersedia, tahan submit dulu lalu minta konfirmasi
        if (typeof Swal !== 'undefined') {
          e.preventDefault();

          var judulInput = document.getElementById('bk-judul');
          var judulBuku = judulInput ? judulInput.value.trim() : '';

          Swal.fire({
            title: isEdit ? 'Simpan perubahan buku?' : 'Simpan buku baru?',
            html: judulBuku
              ? 'Data buku <strong>' + judulBuku.replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</strong> akan disimpan ke koleksi.'
              : 'Pastikan seluruh data buku sudah benar sebelum disimpan.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: isEdit ? 'Ya, perbarui' : 'Ya, simpan',
            cancelButtonText: 'Batal',
            reverseButtons: true,
            focusCancel: true
          }).then(function (result) {
            if (result.isConfirmed) {
              kunciTombolSubmit();
              formBuku.submit();
            }
          });

          return;
        }

        // Fallback jika SweetAlert2 belum termuat
        kunciTombolSubmit();
      });

      window.addEventListener('pageshow', function (e) {
        if (e.persisted) {
          bukaKunciTombolSubmit();
        }
      });

      window.addEventListener('beforeunload', function (e) {
        if (formBerubah && !sedangSubmit) {
          e.preventDefault();
          e.returnValue = '';
        }
      });
    })();

    function filterChecklist(inputEl, listId) {
      var list = document.getElementById(listId);
      if (!list) return;

      var q = (inputEl.value || '').trim().toLowerCase();
      var items = list.querySelectorAll('label.bk-check-item');
      var kosongEl = list.querySelector('[data-kosong]');
      var tampil = 0;

      items.forEach(function (item) {
        var nama = item.getAttribute('data-nama') || item.textContent || '';
        var cocok = q === '' || nama.toLowerCase().indexOf(q) !== -1;
        item.style.setProperty('display', cocok ? 'flex' : 'none', 'important');
        if (cocok) tampil++;
      });

      if (kosongEl) {
        kosongEl.style.display = tampil === 0 ? '' : 'none';
      }
    }

    (function () {
      var inputCover = document.getElementById('bk-cover');
      var previewImg = document.getElementById('bk-cover-img');
      var emptyBox = document.getElementById('bk-cover-empty');

      if (inputCover && previewImg) {
        inputCover.addEventListener('change', function () {
          var file = this.files && this.files[0];
          if (!file) return;

          var reader = new FileReader();
          reader.onload = function (e) {
            previewImg.src = e.target.result;
            previewImg.style.display = 'block';
            if (emptyBox) emptyBox.style.display = 'none';
          };
          reader.readAsDataURL(file);
        });
      }
    })();
  </script>
@endsection