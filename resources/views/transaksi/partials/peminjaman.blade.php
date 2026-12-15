{{-- ===================== PEMINJAMAN ===================== --}}
<div class="ph">
  <div>
    <h2>Peminjaman Buku</h2>
    <p class="sub">
      @if($formBaru)
        Ikuti 3 langkah sederhana: pilih anggota &amp; lama pinjam, pilih buku, lalu simpan.
      @elseif($detail)
        Rincian transaksi peminjaman {{ $detail->kode_transaksi }}.
      @else
        Kelola transaksi peminjaman buku dan pantau status pengembalian.
      @endif
    </p>
  </div>

  @if($formBaru)
    <a class="btn sec" href="{{ route('transaksi', ['tab' => 'peminjaman']) }}">Tutup form</a>
  @elseif(!$detail)
    <a class="btn" href="{{ route('transaksi', ['tab' => 'peminjaman', 'baru' => 1]) }}">+ Peminjaman baru</a>
  @endif
</div>

@if($formBaru)
  @php($bukuTersedia = $tersedia->groupBy('id_buku'))

  <form class="panel" id="form-pinjam" method="post" action="{{ route('transaksi.peminjaman.store') }}">
    @csrf
    <div class="split">
      <div>
        {{-- Langkah 1 --}}
        <div style="border-bottom:1px solid var(--line);padding-bottom:22px;margin-bottom:22px">
          <h3 style="margin-bottom:4px">Langkah 1 · Anggota &amp; Lama Pinjam</h3>
          <p class="sub" style="margin:0 0 14px">Tentukan siapa yang meminjam dan sampai kapan buku harus dikembalikan.</p>

          <div class="fgrid">
            <div class="full">
              <label for="pj-member">Pilih anggota</label>
              <select name="id_member" id="pj-member">
                @foreach($members as $m)
                  @php($sisa = max(0, $m->limit_pinjam_buku - ($dipinjam[$m->id] ?? 0)))
                  <option
                    value="{{ $m->id }}"
                    data-sisa="{{ $sisa }}"
                    @selected((string) old('id_member') === (string) $m->id)
                    @disabled($sisa < 1)
                  >
                    {{ $m->no_kartu_member }} — {{ $m->user->nama }} ({{ $sisa < 1 ? 'Kuota penuh' : 'Sisa kuota '.$sisa.' dari '.$m->limit_pinjam_buku.' buku' }})
                  </option>
                @endforeach
              </select>
              <div class="hint" id="pj-kuota-badge" style="margin-top:6px;font-weight:600"></div>
            </div>

            <div>
              <label for="pj-mulai">Tanggal mulai pinjam</label>
              <input
                type="date"
                name="tgl_pinjam"
                id="pj-mulai"
                value="{{ old('tgl_pinjam', now()->toDateString()) }}"
                min="{{ now()->toDateString() }}"
                required
              >
            </div>

            <div>
              <label for="pj-selesai">Tanggal jatuh tempo (kembali)</label>
              <input
                type="date"
                name="tgl_jatuh_tempo"
                id="pj-selesai"
                value="{{ old('tgl_jatuh_tempo', now()->addDays($lama)->toDateString()) }}"
                min="{{ now()->addDay()->toDateString() }}"
                required
              >
            </div>

            <div class="full">
              <label>Lama pinjam cepat</label>
              <div style="display:flex;gap:8px;flex-wrap:wrap">
                @foreach([3, 7, 14, 30] as $h)
                  <button type="button" class="btn sm sec" data-lama="{{ $h }}">{{ $h }} hari</button>
                @endforeach
              </div>
              <div class="hint" id="pj-rentang" style="margin-top:8px"></div>
            </div>
          </div>
        </div>

        {{-- Langkah 2 --}}
        <div>
          <h3 style="margin-bottom:4px">Langkah 2 · Pilih Buku</h3>
          <p class="sub" style="margin:0 0 14px">Pilih judul buku dan salinannya (barcode), lalu klik tombol tambah ke keranjang.</p>

          @if($tersedia->isEmpty())
            <div class="flash err">Belum ada eksemplar buku yang tersedia. Silakan tambah eksemplar di menu <b>Koleksi → Eksemplar</b>.</div>
          @else
            <div class="fgrid">
              <div class="full">
                <label for="pj-buku">Judul buku</label>
                <select id="pj-buku">
                  @foreach($bukuTersedia as $idBuku => $list)
                    <option value="{{ $idBuku }}" data-total="{{ $list->count() }}" data-judul="{{ $list->first()->buku->judul }}">
                      {{ $list->first()->buku->judul }} ({{ $list->count() }} tersedia)
                    </option>
                  @endforeach
                </select>
              </div>

              <div class="full">
                <label for="pj-eks">Salinan / barcode di rak</label>
                <select id="pj-eks">
                  @foreach($tersedia as $e)
                    <option
                      value="{{ $e->id }}"
                      data-buku="{{ $e->id_buku }}"
                      data-kode="{{ $e->kode_barcode }}"
                      data-judul="{{ $e->buku->judul }}"
                      data-rak="{{ $e->rak->kode_rak }}"
                    >
                      {{ $e->kode_barcode }} · Rak {{ $e->rak->kode_rak }}
                    </option>
                  @endforeach
                </select>
                <div class="hint">Pastikan kode barcode sesuai dengan fisik buku yang diserahkan.</div>
              </div>
            </div>

            <p style="margin:16px 0 0">
              <button type="button" class="btn sec" id="pj-add">+ Masukkan ke keranjang</button>
            </p>
          @endif
        </div>
      </div>

      {{-- Langkah 3: Keranjang --}}
      <div class="cart-box">
        <h3>Langkah 3 · Keranjang Pinjam</h3>
        <div id="pj-empty" class="cart-empty">
          Belum ada buku yang dipilih.<br>
          <small>Pilih buku di sebelah kiri lalu klik <b>+ Masukkan ke keranjang</b>.</small>
        </div>
        <ul id="pj-cart" class="cart"></ul>
        <div id="pj-info" class="hint" style="margin-top:10px"></div>
        <button type="submit" class="btn" id="pj-save" style="width:100%;justify-content:center;margin-top:14px" disabled>Simpan peminjaman</button>
      </div>
    </div>
  </form>

  <script type="application/json" id="pj-init">
    {!! json_encode(array_map('intval', (array) old('eksemplar', []))) !!}
  </script>

  @push('scripts')
  <script>
    (function() {
      var a = document.getElementById('pj-mulai'),
        b = document.getElementById('pj-selesai'),
        info = document.getElementById('pj-rentang');
      if (!a || !b) return;

      function parse(s) {
        var p = s.split('-');
        return new Date(+p[0], +p[1] - 1, +p[2]);
      }

      function z(n) {
        return (n < 10 ? '0' : '') + n;
      }

      function fmt(d) {
        return d.getFullYear() + '-' + z(d.getMonth() + 1) + '-' + z(d.getDate());
      }

      function hari(d) {
        return d.toLocaleDateString('id-ID', {
          weekday: 'long',
          day: 'numeric',
          month: 'long',
          year: 'numeric'
        });
      }

      function selisih() {
        return Math.round((parse(b.value) - parse(a.value)) / 86400000);
      }

      var lama = (a.value && b.value && selisih() >= 1) ? selisih() : 7;

      function batasMin() {
        var d = parse(a.value);
        d.setDate(d.getDate() + 1);
        b.min = fmt(d);
      }

      function tampil() {
        if (!a.value || !b.value) {
          info.textContent = '';
          return;
        }
        var n = selisih();
        info.textContent = 'Durasi: ' + n + ' hari (' + hari(parse(a.value)) + ' s.d. ' + hari(parse(b.value)) + ')';
        info.className = 'hint' + (n < 1 ? ' over' : '');
      }

      function setSelesai(n) {
        var d = parse(a.value);
        d.setDate(d.getDate() + n);
        b.value = fmt(d);
        lama = n;
        tampil();
      }

      a.addEventListener('change', function() {
        if (!a.value) return;
        batasMin();
        setSelesai(lama);
      });

      b.addEventListener('change', function() {
        if (!b.value) return;
        var n = selisih();
        if (n >= 1) lama = n;
        tampil();
      });

      [].slice.call(document.querySelectorAll('[data-lama]')).forEach(function(x) {
        x.addEventListener('click', function() {
          if (a.value) setSelesai(+x.dataset.lama);
        });
      });

      if (a.value) batasMin();
      tampil();
    })();

    (function() {
      var form = document.getElementById('form-pinjam');
      if (!form) return;
      var member = form.querySelector('#pj-member'),
        buku = form.querySelector('#pj-buku'),
        eks = form.querySelector('#pj-eks'),
        add = form.querySelector('#pj-add'),
        list = form.querySelector('#pj-cart'),
        empty = form.querySelector('#pj-empty'),
        info = form.querySelector('#pj-info'),
        save = form.querySelector('#pj-save'),
        kuotaBadge = form.querySelector('#pj-kuota-badge');
      if (!buku || !eks) return;

      var semua = [].slice.call(eks.options);
      var cart = {};

      function sisa() {
        var o = member.options[member.selectedIndex];
        return o ? parseInt(o.dataset.sisa || '0', 10) : 0;
      }

      function ids_penuh() {
        return Object.keys(cart).length >= sisa();
      }

      function isiEksemplar() {
        eks.innerHTML = '';
        semua.forEach(function(o) {
          if (o.dataset.buku === buku.value && !cart[o.value]) eks.appendChild(o);
        });
        if (eks.options.length) eks.selectedIndex = 0;
        eks.disabled = eks.options.length === 0;
      }

      function render() {
        var ids = Object.keys(cart),
          s = sisa();
        list.innerHTML = '';

        ids.forEach(function(id) {
          var c = cart[id],
            li = document.createElement('li');
          li.className = 'cart-item';
          li.innerHTML = '<div><b></b><br><small></small></div><button type="button" class="btn sm bad">Hapus</button><input type="hidden" name="eksemplar[]">';
          li.querySelector('b').textContent = c.judul;
          li.querySelector('small').textContent = 'Barcode ' + c.kode + ' · Rak ' + c.rak;
          li.querySelector('input').value = id;
          li.querySelector('button').onclick = function() {
            delete cart[id];
            render();
          };
          list.appendChild(li);
        });

        empty.style.display = ids.length ? 'none' : '';
        var lebih = ids.length > s;

        if (kuotaBadge) {
          kuotaBadge.textContent = s > 0
            ? 'Anggota ini maksimal bisa meminjam ' + s + ' buku lagi.'
            : 'Anggota ini sudah mencapai batas maksimal peminjaman.';
          kuotaBadge.className = 'hint' + (s <= 0 ? ' over' : '');
        }

        info.className = 'hint' + (lebih ? ' over' : '');
        info.textContent = 'Dipilih: ' + ids.length + ' buku · Sisa kuota: ' + s + (lebih ? ' (kurangi buku di keranjang)' : '');
        save.disabled = ids.length === 0 || lebih;
        if (add) add.disabled = ids.length >= s;

        [].slice.call(buku.options).forEach(function(o) {
          var dipakai = ids.filter(function(i) {
              return cart[i].buku === o.value;
            }).length,
            sisaBuku = parseInt(o.dataset.total, 10) - dipakai;
          o.textContent = o.dataset.judul + ' (' + sisaBuku + ' tersedia)';
          o.disabled = sisaBuku <= 0;
        });

        if (buku.options[buku.selectedIndex] && buku.options[buku.selectedIndex].disabled) {
          for (var k = 0; k < buku.options.length; k++) {
            if (!buku.options[k].disabled) {
              buku.selectedIndex = k;
              break;
            }
          }
        }

        isiEksemplar();
      }

      if (add) {
        add.onclick = function() {
          var o = eks.options[eks.selectedIndex];
          if (!o || ids_penuh()) return;
          cart[o.value] = {
            kode: o.dataset.kode,
            judul: o.dataset.judul,
            rak: o.dataset.rak,
            buku: o.dataset.buku
          };
          render();
        };
      }

      buku.onchange = isiEksemplar;
      member.onchange = render;

      try {
        var initEl = document.getElementById('pj-init');
        if (initEl) {
          JSON.parse(initEl.textContent).forEach(function(id) {
            var o = semua.filter(function(x) {
              return x.value === String(id);
            })[0];
            if (o) {
              cart[o.value] = {
                kode: o.dataset.kode,
                judul: o.dataset.judul,
                rak: o.dataset.rak,
                buku: o.dataset.buku
              };
            }
          });
        }
      } catch (e) {}

      render();
    })();
  </script>
  @endpush

@elseif($detail)
  <div class="panel" id="panel-peminjaman">
    <div class="ph" style="margin-bottom:14px">
      <div>
        <h3 style="font-size:17px">{{ $detail->kode_transaksi }}</h3>
        <p class="sub">Dilayani oleh {{ $detail->petugas->nama }}</p>
      </div>
      <div style="display:flex;gap:8px">
        <a class="btn sm sec" href="{{ route('transaksi', ['tab' => 'peminjaman']) }}">Kembali</a>
      </div>
    </div>

    <div class="info" style="margin-bottom:16px">
      <div><label>Anggota</label>{{ $detail->member->user->nama }} <span class="muted">({{ $detail->member->no_kartu_member }})</span></div>
      <div><label>Tanggal pinjam</label>{{ $detail->tgl_pinjam->format('d M Y') }}</div>
      <div><label>Jatuh tempo</label>{{ $detail->tgl_jatuh_tempo->format('d M Y') }}</div>
      <div><label>Tanggal kembali</label>{{ $detail->tgl_kembali?->format('d M Y') ?? '—' }}</div>
      <div><label>Status</label><span class="badge {{ $detail->status === 'aktif' ? 'warn' : 'ok' }}">{{ $detail->status }}</span></div>
    </div>

    <div class="tw" style="border:1px solid var(--line);border-radius:10px">
      <table>
        <thead>
          <tr>
            <th>Barcode</th>
            <th>Buku</th>
            <th>Status item</th>
            <th>Denda</th>
          </tr>
        </thead>
        <tbody>
          @foreach($detail->details as $d)
            <tr>
              <td><b>{{ $d->eksemplar->kode_barcode }}</b></td>
              <td>{{ $d->eksemplar->buku->judul }}</td>
              <td>
                <span class="badge {{ $d->status === 'dipinjam' ? 'warn' : 'ok' }}">{{ $d->status }}</span>
                @if($d->detailPengembalian)
                  <br><small>{{ $d->detailPengembalian->status_penyelesaian }}</small>
                @endif
              </td>
              <td>
                @forelse($d->detailPengembalian?->denda ?? [] as $dn)
                  {{ $dn->jenis_denda }}: Rp {{ number_format($dn->jumlah_denda, 0, ',', '.') }}
                  <span class="badge {{ ['Lunas' => 'ok', 'Sebagian' => 'warn', 'Belum Bayar' => 'bad'][$dn->status_pembayaran] ?? '' }}">
                    {{ $dn->status_pembayaran }}
                  </span><br>
                @empty
                  —
                @endforelse
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>

@else
  <form class="bar" method="get">
    <input type="hidden" name="tab" value="peminjaman">
    <div class="f">
      <label for="pj-q">Cari</label>
      <input id="pj-q" name="q" value="{{ request('q') }}" placeholder="Kode atau nama anggota">
    </div>
    <div class="f" style="max-width:180px;min-width:150px">
      <label for="pj-status">Status</label>
      <select id="pj-status" name="status">
        <option value="">Semua</option>
        <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
        <option value="selesai" @selected(request('status') === 'selesai')>Selesai</option>
      </select>
    </div>
    <button class="btn sec">Filter</button>
    @if(request()->filled('q') || request()->filled('status'))
      <a class="btn sec" href="{{ route('transaksi', ['tab' => 'peminjaman']) }}">Reset</a>
    @endif
  </form>

  <div class="panel flush">
    @if($rows->isEmpty())
      <div class="empty">Belum ada peminjaman.</div>
    @else
      <div class="tw">
        <table>
          <thead>
            <tr>
              <th>Kode</th>
              <th>Anggota</th>
              <th>Tanggal pinjam</th>
              <th>Jatuh tempo</th>
              <th>Buku</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach($rows as $p)
              <tr>
                <td><b>{{ $p->kode_transaksi }}</b></td>
                <td>{{ $p->member->user->nama }}</td>
                <td>{{ $p->tgl_pinjam->format('d M Y') }}</td>
                <td>{{ $p->tgl_jatuh_tempo->format('d M Y') }}</td>
                <td>{{ $p->details_count }} buku</td>
                <td><span class="badge {{ $p->status === 'aktif' ? 'warn' : 'ok' }}">{{ $p->status }}</span></td>
                <td><a class="btn sm sec" href="{{ route('transaksi', ['tab' => 'peminjaman', 'lihat' => $p->id]) }}">Lihat</a></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
    <div class="pg">{{ $rows->withQueryString()->links() }}</div>
  </div>
@endif