{{-- ===================== PENGEMBALIAN ===================== --}}
@if($pilih)
  {{-- TAMPILAN KHUSUS: HANYA FORM PENGEMBALIAN --}}
  @php
    $hari = (int) max(0, round($pilih->tgl_jatuh_tempo->copy()->startOfDay()->diffInDays(now()->startOfDay(), false)));
    $tarifTelat = (int) config('perpus.denda_terlambat_per_hari', 0);
    $tarifRusak = (int) config('perpus.denda_rusak', 0);
    $tarifHilang = (int) config('perpus.denda_hilang', 0);
  @endphp

  <div class="ph">
    <div>
      <h2>Form Pengembalian</h2>
      <p class="sub">
        Transaksi <b>{{ $pilih->kode_transaksi }}</b> · Anggota: <b>{{ $pilih->member->user->nama }}</b>
      </p>
    </div>
    <a class="btn sec" href="{{ route('transaksi', ['tab' => 'pengembalian']) }}">Batal / Kembali</a>
  </div>

  <form
    class="split"
    id="form-kembali"
    method="post"
    action="{{ route('transaksi.pengembalian.store') }}"
    data-hari="{{ $hari }}"
    data-tarif="{{ $tarifTelat }}"
    data-rusak="{{ $tarifRusak }}"
    data-hilang="{{ $tarifHilang }}"
  >
    @csrf
    <input type="hidden" name="id_peminjaman" value="{{ $pilih->id }}">

    <div class="panel flush" style="margin-bottom:0">
      <div class="panel-h">
        <div>
          <h3 style="margin:0">Daftar Buku yang Dipinjam</h3>
          <small class="muted">
            Tanggal pinjam: {{ $pilih->tgl_pinjam->translatedFormat('d M Y') }} · Jatuh tempo: {{ $pilih->tgl_jatuh_tempo->translatedFormat('d M Y') }}
          </small>
        </div>
        @if($hari > 0)
          <span class="badge bad">Terlambat {{ $hari }} hari</span>
        @else
          <span class="badge ok">Tepat waktu</span>
        @endif
      </div>

      <div class="tw">
        <table>
          <thead>
            <tr>
              <th style="width:44px"><input type="checkbox" id="kb-semua" checked aria-label="Pilih semua buku"></th>
              <th>Buku</th>
              <th>Kondisi saat kembali</th>
              <th>Catatan kondisi</th>
            </tr>
          </thead>
          <tbody>
            @foreach($pilih->details as $d)
              <tr data-row>
                <td><input type="checkbox" class="kb-cek" checked aria-label="Ikut dikembalikan"></td>
                <td>
                  <b>{{ $d->eksemplar->buku->judul }}</b><br>
                  <small class="muted">{{ $d->eksemplar->kode_barcode }}</small>
                </td>
                <td>
                  <select class="kb-status" name="item[{{ $d->id }}][status]" style="min-width:185px" aria-label="Kondisi saat kembali">
                    <option value="Dikembalikan Bagus">Dikembalikan Bagus</option>
                    <option value="Dikembalikan Rusak">Dikembalikan Rusak</option>
                    <option value="Dinyatakan Hilang">Dinyatakan Hilang</option>
                  </select>
                </td>
                <td>
                  <div style="display:flex;flex-direction:column;gap:6px;min-width:190px">
                    <select class="kb-cat-preset" disabled aria-label="Preset catatan kondisi">
                      <option value="">— tanpa catatan —</option>
                      @foreach(['Sampul rusak', 'Halaman sobek', 'Halaman dicoret', 'Terkena air', 'Tidak dikembalikan / hilang', 'Lainnya'] as $c)
                        <option value="{{ $c }}">{{ $c }}</option>
                      @endforeach
                    </select>
                    <input type="text" class="kb-cat-input" name="item[{{ $d->id }}][catatan]" placeholder="Catatan tambahan..." maxlength="255" disabled aria-label="Catatan tambahan">
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>

    <div class="cart-box">
      <h3>Ringkasan Pengembalian</h3>
      <div class="kv"><span>Anggota</span><b>{{ $pilih->member->user->nama }}</b></div>
      <div class="kv"><span>Buku dikembalikan</span><b id="kb-n">0 buku</b></div>
      <div class="kv"><span>Jatuh tempo</span><span>{{ $pilih->tgl_jatuh_tempo->translatedFormat('d M Y') }}</span></div>

      <div class="sum">
        <div class="kv">
          <span>
            Denda terlambat
            @if($hari > 0)
              <br><small class="muted">{{ $hari }} hari × Rp {{ number_format($tarifTelat, 0, ',', '.') }}</small>
            @endif
          </span>
          <span id="kb-late">Rp 0</span>
        </div>
        <div class="kv"><span>Denda rusak</span><span id="kb-rusak">Rp 0</span></div>
        <div class="kv"><span>Denda hilang</span><span id="kb-hilang">Rp 0</span></div>
        <div class="kv tot"><span>Perkiraan total denda</span><span id="kb-total">Rp 0</span></div>
      </div>

      <p class="hint" style="margin-top:10px">Denda dicatat otomatis saat disimpan.</p>
      <button type="submit" class="btn" id="kb-save" style="width:100%;justify-content:center;margin-top:14px">Simpan pengembalian</button>
    </div>
  </form>

  @push('scripts')
  <script>
    (function() {
      var form = document.getElementById('form-kembali');
      if (!form) return;

      var hari = +form.dataset.hari || 0,
        tarif = +form.dataset.tarif || 0,
        rusakRate = +form.dataset.rusak || 0,
        hilangRate = +form.dataset.hilang || 0;

      var kbs = form.querySelector('#kb-semua'),
        ceks = [].slice.call(form.querySelectorAll('.kb-cek'));

      function rupiah(n) {
        return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
      }

      function hitung() {
        var n = 0,
          late = 0,
          rusak = 0,
          hilang = 0;

        ceks.forEach(function(c) {
          var tr = c.closest('tr'),
            sel = tr.querySelector('.kb-status'),
            preset = tr.querySelector('.kb-cat-preset'),
            inp = tr.querySelector('.kb-cat-input');

          var aktifRow = c.checked;
          var butuhCatatan = aktifRow && sel.value !== 'Dikembalikan Bagus';

          sel.disabled = !aktifRow;
          if (preset) {
            preset.disabled = !butuhCatatan;
            if (!butuhCatatan) preset.value = '';
          }
          if (inp) {
            inp.disabled = !butuhCatatan;
            if (!butuhCatatan) inp.value = '';
          }

          if (!aktifRow) return;
          n++;

          if (sel.value !== 'Dinyatakan Hilang' && hari > 0) late += hari * tarif;
          if (sel.value === 'Dikembalikan Rusak') rusak += rusakRate;
          if (sel.value === 'Dinyatakan Hilang') hilang += hilangRate;
        });

        document.getElementById('kb-n').textContent = n + ' buku';
        document.getElementById('kb-late').textContent = rupiah(late);
        document.getElementById('kb-rusak').textContent = rupiah(rusak);
        document.getElementById('kb-hilang').textContent = rupiah(hilang);
        document.getElementById('kb-total').textContent = rupiah(late + rusak + hilang);
        document.getElementById('kb-save').disabled = n === 0;
      }

      if (kbs) {
        kbs.addEventListener('change', function() {
          ceks.forEach(function(c) {
            c.checked = kbs.checked;
          });
          hitung();
        });
      }

      ceks.forEach(function(c) {
        var tr = c.closest('tr'),
          sel = tr.querySelector('.kb-status'),
          preset = tr.querySelector('.kb-cat-preset'),
          inp = tr.querySelector('.kb-cat-input');

        c.addEventListener('change', function() {
          if (kbs) {
            kbs.checked = ceks.every(function(x) {
              return x.checked;
            });
          }
          hitung();
        });

        if (sel) {
          sel.addEventListener('change', function() {
            if (sel.value === 'Dinyatakan Hilang' && preset && inp && !inp.value) {
              preset.value = 'Tidak dikembalikan / hilang';
              inp.value = 'Tidak dikembalikan / hilang';
            }
            hitung();
          });
        }

        if (preset && inp) {
          preset.addEventListener('change', function() {
            if (preset.value && preset.value !== 'Lainnya') {
              inp.value = preset.value;
            } else if (preset.value === 'Lainnya') {
              inp.value = '';
              inp.focus();
            }
          });
        }
      });

      hitung();
    })();
  </script>
  @endpush

@else
  {{-- TAMPILAN AWAL: SELURUH DATA YANG SEDANG DIPINJAM + RIWAYAT --}}
  <div class="ph">
    <div>
      <h2>Pengembalian Buku</h2>
      <p class="sub">Daftar seluruh transaksi yang sedang dipinjam. Ketik nama anggota untuk mencari, lalu klik <b>Kembalikan</b>.</p>
    </div>
  </div>

  <div class="panel flush" style="margin-bottom:20px">
    <div class="panel-h" style="gap:12px;flex-wrap:wrap">
      <div>
        <h3 style="margin:0">Sedang Dipinjam ({{ $aktif->count() }})</h3>
        <small class="muted">Seluruh transaksi peminjaman aktif</small>
      </div>
      <div style="min-width:260px">
        <input type="text" id="kb-cari-nama" placeholder="Cari nama anggota..." autocomplete="off" aria-label="Cari nama anggota">
      </div>
    </div>

    @if($aktif->isEmpty())
      <div class="empty">Tidak ada buku yang sedang dipinjam.</div>
    @else
      <div class="tw">
        <table id="kb-tabel-aktif">
          <thead>
            <tr>
              <th>Kode</th>
              <th>Anggota</th>
              <th>Tanggal pinjam</th>
              <th>Jatuh tempo</th>
              <th>Dipinjam</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach($aktif as $a)
              @php($terlambat = $a->tgl_jatuh_tempo->copy()->startOfDay()->isPast())
              <tr data-nama="{{ mb_strtolower($a->member->user->nama) }}">
                <td><b>{{ $a->kode_transaksi }}</b></td>
                <td>{{ $a->member->user->nama }}</td>
                <td>{{ $a->tgl_pinjam->translatedFormat('d M Y') }}</td>
                <td>{{ $a->tgl_jatuh_tempo->translatedFormat('d M Y') }}</td>
                <td>{{ $a->item_aktif }} buku</td>
                <td>
                  @if($terlambat)
                    <span class="badge bad">Terlambat</span>
                  @else
                    <span class="badge warn">Aktif</span>
                  @endif
                </td>
                <td>
                  <a class="btn sm" href="{{ route('transaksi', ['tab' => 'pengembalian', 'peminjaman' => $a->id]) }}">Kembalikan</a>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <div id="kb-kosong-cari" class="empty" style="display:none">Tidak ada data yang sedang dipinjam untuk nama tersebut.</div>
    @endif
  </div>

  <div class="panel flush">
    <div class="panel-h">
      <h3 style="margin:0">Riwayat Pengembalian</h3>
    </div>
    @if($rows->isEmpty())
      <div class="empty">Belum ada pengembalian.</div>
    @else
      <div class="tw">
        <table>
          <thead>
            <tr>
              <th>Kode</th>
              <th>Anggota</th>
              <th>Waktu</th>
              <th>Item</th>
              <th>Petugas</th>
            </tr>
          </thead>
          <tbody>
            @foreach($rows as $k)
              <tr>
                <td><a href="{{ route('transaksi', ['tab' => 'pengembalian', 'lihat' => $k->id]) }}"><b>{{ $k->kode_pengembalian }}</b></a></td>
                <td>{{ $k->peminjaman->member->user->nama }}</td>
                <td>{{ $k->waktu_pengembalian->translatedFormat('d M Y, H:i') }}</td>
                <td>{{ $k->details_count }} buku</td>
                <td>{{ $k->petugas->nama }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
    <div class="pg">{{ $rows->withQueryString()->links() }}</div>
  </div>

  @push('scripts')
  <script>
    (function() {
      var inputCari = document.getElementById('kb-cari-nama'),
        tabel = document.getElementById('kb-tabel-aktif'),
        kosong = document.getElementById('kb-kosong-cari');
      if (!inputCari || !tabel) return;

      var baris = [].slice.call(tabel.querySelectorAll('tbody tr'));
      inputCari.addEventListener('input', function() {
        var kata = inputCari.value.trim().toLowerCase();
        var tampil = 0;
        baris.forEach(function(tr) {
          var cocok = !kata || (tr.dataset.nama || '').indexOf(kata) !== -1;
          tr.style.display = cocok ? '' : 'none';
          if (cocok) tampil++;
        });
        tabel.parentElement.style.display = tampil > 0 ? '' : 'none';
        if (kosong) kosong.style.display = tampil === 0 ? '' : 'none';
      });
    })();
  </script>
  @endpush
@endif