@extends('layouts.app')

@section('title')Transaksi @endsection

@section('content')

{{-- ===================== PEMINJAMAN ===================== --}}
@if($tab === 'peminjaman')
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
<form class="panel" id="form-pinjam" method="post" action="{{ route('transaksi.peminjaman.store') }}">@csrf
  <div class="split">
    <div>
      {{-- Langkah 1 --}}
      <div style="border-bottom:1px solid var(--line);padding-bottom:22px;margin-bottom:22px">
        <h3 style="margin-bottom:4px">Langkah 1 · Anggota &amp; Lama Pinjam</h3>
        <p class="sub" style="margin:0 0 14px">Tentukan siapa yang meminjam dan sampai kapan buku harus dikembalikan.</p>

        <div class="fgrid">
          <div class="full">
            <label>Pilih anggota</label>
            <select name="id_member" id="pj-member">
              @foreach($members as $m)
              @php($sisa = max(0, $m->limit_pinjam_buku - ($dipinjam[$m->id] ?? 0)))
              <option value="{{ $m->id }}" data-sisa="{{ $sisa }}" @selected(old('id_member')==$m->id) @disabled($sisa < 1)>
                  {{ $m->no_kartu_member }} — {{ $m->user->nama }} ({{ $sisa < 1 ? 'Kuota penuh' : 'Sisa kuota '.$sisa.' dari '.$m->limit_pinjam_buku.' buku' }})
              </option>
              @endforeach
            </select>
            <div class="hint" id="pj-kuota-badge" style="margin-top:6px;font-weight:600"></div>
          </div>

          <div>
            <label>Tanggal mulai pinjam</label>
            <input type="date" name="tgl_pinjam" id="pj-mulai" value="{{ old('tgl_pinjam', now()->toDateString()) }}" min="{{ now()->toDateString() }}" required>
          </div>

          <div>
            <label>Tanggal jatuh tempo (kembali)</label>
            <input type="date" name="tgl_jatuh_tempo" id="pj-selesai" value="{{ old('tgl_jatuh_tempo', now()->addDays($lama)->toDateString()) }}" min="{{ now()->addDay()->toDateString() }}" required>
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
            <label>Judul buku</label>
            <select id="pj-buku">
              @foreach($bukuTersedia as $idBuku => $list)
              <option value="{{ $idBuku }}" data-total="{{ $list->count() }}" data-judul="{{ $list->first()->buku->judul }}">
                {{ $list->first()->buku->judul }} ({{ $list->count() }} tersedia)
              </option>
              @endforeach
            </select>
          </div>

          <div class="full">
            <label>Salinan / barcode di rak</label>
            <select id="pj-eks">
              @foreach($tersedia as $e)
              <option value="{{ $e->id }}" data-buku="{{ $e->id_buku }}" data-kode="{{ $e->kode_barcode }}" data-judul="{{ $e->buku->judul }}" data-rak="{{ $e->rak->kode_rak }}">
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
      <button class="btn" id="pj-save" style="width:100%;justify-content:center;margin-top:14px" disabled>Simpan peminjaman</button>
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
    if (!buku) return;
    var semua = [].slice.call(eks.options);
    var cart = {};

    function sisa() {
      var o = member.options[member.selectedIndex];
      return o ? parseInt(o.dataset.sisa || '0', 10) : 0;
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
        kuotaBadge.textContent = s > 0 ?
          'Anggota ini maksimal bisa meminjam ' + s + ' buku lagi.' :
          'Anggota ini sudah mencapai batas maksimal peminjaman.';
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

    if (add) add.onclick = function() {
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

    function ids_penuh() {
      return Object.keys(cart).length >= sisa();
    }
    buku.onchange = isiEksemplar;
    member.onchange = render;

    try {
      JSON.parse(document.getElementById('pj-init').textContent).forEach(function(id) {
        var o = semua.filter(function(x) {
          return x.value === String(id);
        })[0];
        if (o) cart[o.value] = {
          kode: o.dataset.kode,
          judul: o.dataset.judul,
          rak: o.dataset.rak,
          buku: o.dataset.buku
        };
      });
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
    <div><label>Status</label><span class="badge {{ $detail->status=='aktif' ? 'warn' : 'ok' }}">{{ $detail->status }}</span></div>
  </div>
  <div class="tw" style="border:1px solid var(--line);border-radius:10px">
    <table>
      <tr>
        <th>Barcode</th>
        <th>Buku</th>
        <th>Status item</th>
        <th>Denda</th>
      </tr>
      @foreach($detail->details as $d)
      <tr>
        <td><b>{{ $d->eksemplar->kode_barcode }}</b></td>
        <td>{{ $d->eksemplar->buku->judul }}</td>
        <td><span class="badge {{ $d->status=='dipinjam' ? 'warn' : 'ok' }}">{{ $d->status }}</span>@if($d->detailPengembalian)<br><small>{{ $d->detailPengembalian->status_penyelesaian }}</small>@endif</td>
        <td>@forelse($d->detailPengembalian?->denda ?? [] as $dn){{ $dn->jenis_denda }}: Rp {{ number_format($dn->jumlah_denda, 0, ',', '.') }} <span class="badge {{ ['Lunas'=>'ok','Sebagian'=>'warn','Belum Bayar'=>'bad'][$dn->status_pembayaran] }}">{{ $dn->status_pembayaran }}</span><br>@empty — @endforelse</td>
      </tr>
      @endforeach
    </table>
  </div>
</div>

@else
<form class="bar" method="get"><input type="hidden" name="tab" value="peminjaman">
  <div class="f"><label>Cari</label><input name="q" value="{{ request('q') }}" placeholder="Kode atau nama anggota"></div>
  <div class="f" style="max-width:180px;min-width:150px"><label>Status</label><select name="status">
      <option value="">Semua</option>
      <option value="aktif" @selected(request('status')=='aktif' )>Aktif</option>
      <option value="selesai" @selected(request('status')=='selesai' )>Selesai</option>
    </select></div>
  <button class="btn sec">Filter</button>@if(request('q') || request('status'))<a class="btn sec" href="{{ route('transaksi', ['tab' => 'peminjaman']) }}">Reset</a>@endif
</form>

<div class="panel flush">
  @if($rows->isEmpty())<div class="empty">Belum ada peminjaman.</div>@else
  <div class="tw">
    <table>
      <tr>
        <th>Kode</th>
        <th>Anggota</th>
        <th>Tanggal pinjam</th>
        <th>Jatuh tempo</th>
        <th>Buku</th>
        <th>Status</th>
        <th>Aksi</th>
      </tr>
      @foreach($rows as $p)
      <tr>
        <td><b>{{ $p->kode_transaksi }}</b></td>
        <td>{{ $p->member->user->nama }}</td>
        <td>{{ $p->tgl_pinjam->format('d M Y') }}</td>
        <td>{{ $p->tgl_jatuh_tempo->format('d M Y') }}</td>
        <td>{{ $p->details_count }} buku</td>
        <td><span class="badge {{ $p->status=='aktif' ? 'warn' : 'ok' }}">{{ $p->status }}</span></td>
        <td><a class="btn sm sec" href="{{ route('transaksi', ['tab' => 'peminjaman', 'lihat' => $p->id]) }}">Lihat</a></td>
      </tr>
      @endforeach
    </table>
  </div>@endif
  <div class="pg">{{ $rows->links() }}</div>
</div>
@endif

{{-- ===================== PENGEMBALIAN ===================== --}}
@elseif($tab === 'pengembalian')

@if($pilih)
{{-- TAMPILAN KHUSUS: HANYA FORM PENGEMBALIAN --}}
@php($hari = (int) max(0, $pilih->tgl_jatuh_tempo->copy()->startOfDay()->diffInDays(now()->startOfDay(), false)))
@php($tarifTelat = (int) config('perpus.denda_terlambat_per_hari', 0))

<div class="ph">
  <div>
    <h2>Form Pengembalian</h2>
    <p class="sub">
      Transaksi <b>{{ $pilih->kode_transaksi }}</b> · Anggota: <b>{{ $pilih->member->user->nama }}</b>
    </p>
  </div>
  <a class="btn sec" href="{{ route('transaksi', ['tab' => 'pengembalian']) }}">Batal / Kembali</a>
</div>

<form class="split" id="form-kembali" method="post" action="{{ route('transaksi.pengembalian.store') }}"
  data-hari="{{ $hari }}" data-tarif="{{ $tarifTelat }}" data-rusak="{{ (int) config('perpus.denda_rusak', 0) }}" data-hilang="{{ (int) config('perpus.denda_hilang', 0) }}">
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
        <tr>
          <th style="width:44px"><input type="checkbox" id="kb-semua" checked aria-label="Pilih semua buku"></th>
          <th>Buku</th>
          <th>Kondisi saat kembali</th>
          <th>Catatan kondisi</th>
        </tr>
        @foreach($pilih->details as $d)
        <tr data-row>
          <td><input type="checkbox" class="kb-cek" checked aria-label="Ikut dikembalikan"></td>
          <td><b>{{ $d->eksemplar->buku->judul }}</b><br><small class="muted">{{ $d->eksemplar->kode_barcode }}</small></td>
          <td>
            <select class="kb-status" name="item[{{ $d->id }}][status]" style="min-width:185px">
              <option value="Dikembalikan Bagus">Dikembalikan Bagus</option>
              <option value="Dikembalikan Rusak">Dikembalikan Rusak</option>
              <option value="Dinyatakan Hilang">Dinyatakan Hilang</option>
            </select>
          </td>
          <td>
            <div style="display:flex;flex-direction:column;gap:6px;min-width:190px">
              <select class="kb-cat-preset" disabled>
                <option value="">— tanpa catatan —</option>
                @foreach(['Sampul rusak','Halaman sobek','Halaman dicoret','Terkena air','Tidak dikembalikan / hilang','Lainnya'] as $c)
                  <option value="{{ $c }}">{{ $c }}</option>
                @endforeach
              </select>
              <input type="text" class="kb-cat-input" name="item[{{ $d->id }}][catatan]" placeholder="Catatan tambahan..." maxlength="255" disabled>
            </div>
          </td>
        </tr>
        @endforeach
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
    <button class="btn" id="kb-save" style="width:100%;justify-content:center;margin-top:14px">Simpan pengembalian</button>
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
      return 'Rp ' + n.toLocaleString('id-ID');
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
        <tr>
          <th>Kode</th>
          <th>Anggota</th>
          <th>Waktu</th>
          <th>Item</th>
          <th>Petugas</th>
        </tr>
        @foreach($rows as $k)
        <tr>
          <td><a href="{{ route('transaksi', ['tab' => 'pengembalian', 'lihat' => $k->id]) }}"><b>{{ $k->kode_pengembalian }}</b></a></td>
          <td>{{ $k->peminjaman->member->user->nama }}</td>
          <td>{{ $k->waktu_pengembalian->translatedFormat('d M Y, H:i') }}</td>
          <td>{{ $k->details_count }} buku</td>
          <td>{{ $k->petugas->nama }}</td>
        </tr>
        @endforeach
      </table>
    </div>
  @endif
  <div class="pg">{{ $rows->links() }}</div>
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

{{-- ===================== DENDA ===================== --}}
@else
<div class="ph">
  <div>
    <h2>Denda &amp; Pembayaran</h2>
    <p class="sub">Daftar denda karena keterlambatan, kerusakan, atau kehilangan buku. Centang beberapa denda untuk dilunasi sekaligus, atau bayar sebagian (cicil) per denda.</p>
  </div>
</div>

<div class="stats">
  <div class="stat">
    <span>Belum lunas</span>
    <b>{{ $belumN }} denda</b>
  </div>
  <div class="stat">
    <span>Total sisa denda</span>
    <b>Rp {{ number_format($belumTotal, 0, ',', '.') }}</b>
  </div>
</div>

<form class="bar" method="get" action="{{ route('transaksi') }}">
  <input type="hidden" name="tab" value="denda">

  <div class="f">
    <label for="filter-anggota">Filter anggota</label>
    <select id="filter-anggota" name="anggota">
      <option value="">Semua anggota</option>
      @foreach($anggota as $a)
        <option value="{{ $a->id }}" @selected(request('anggota') == $a->id)>
          {{ $a->no_kartu_member }} — {{ $a->user?->nama ?? '-' }}
        </option>
      @endforeach
    </select>
  </div>

  <div class="f" style="max-width:180px;min-width:150px">
    <label for="filter-status">Status denda</label>
    <select id="filter-status" name="status">
      <option value="">Semua</option>
      <option value="Belum Bayar" @selected(request('status') === 'Belum Bayar')>Belum Bayar</option>
      <option value="Sebagian" @selected(request('status') === 'Sebagian')>Sebagian</option>
      <option value="Lunas" @selected(request('status') === 'Lunas')>Lunas</option>
    </select>
  </div>

  <button type="submit" class="btn sec">Filter</button>

  @if(request()->filled('anggota') || request()->filled('status'))
    <a class="btn sec" href="{{ route('transaksi', ['tab' => 'denda']) }}">Reset</a>
  @endif
</form>

@if($rows->isEmpty())
  <div class="panel flush">
    <div class="empty">Belum ada denda.</div>
  </div>
@else
  @php
    $jenisBadge  = ['Terlambat' => 'warn', 'Rusak' => 'bad', 'Hilang' => 'bad'];
    $statusBadge = ['Lunas' => 'ok', 'Sebagian' => 'warn', 'Belum Bayar' => 'bad'];
  @endphp

  <form id="form-denda" method="post" action="{{ route('transaksi.denda.bayar-banyak') }}">
    @csrf
    <div class="panel flush">
      <div class="tw">
        <table>
          <thead>
            <tr>
              <th style="width:44px">
                <input type="checkbox" id="dn-semua" aria-label="Pilih semua yang belum lunas">
              </th>
              <th>Anggota</th>
              <th>Buku</th>
              <th>Jenis</th>
              <th>Total denda</th>
              <th>Dibayar</th>
              <th>Sisa</th>
              <th>Status</th>
              <th class="acts">Bayar sebagian</th>
            </tr>
          </thead>
          <tbody>
            @foreach($rows as $d)
              @php
                $memberD = $d->detailPengembalian?->pengembalian?->peminjaman?->member;
                $bukuD   = $d->detailPengembalian?->detailPeminjaman?->eksemplar?->buku;
                $sisaInt = (int) $d->sisa;
              @endphp
              <tr>
                <td>
                  <input
                    type="checkbox"
                    class="dn-cek"
                    name="ids[]"
                    value="{{ $d->id }}"
                    data-sisa="{{ $sisaInt }}"
                    @disabled($d->status_pembayaran === 'Lunas')
                    aria-label="Pilih denda {{ $d->jenis_denda }}"
                  >
                </td>
                <td>
                  <b>{{ $memberD?->user?->nama ?? '-' }}</b><br>
                  <small>{{ $memberD?->no_kartu_member ?? '-' }}</small>
                </td>
                <td>{{ $bukuD?->judul ?? '-' }}</td>
                <td>
                  <span class="badge {{ $jenisBadge[$d->jenis_denda] ?? '' }}">
                    {{ $d->jenis_denda }}
                  </span>
                  @if($d->keterangan)
                    <br><small>{{ $d->keterangan }}</small>
                  @endif
                </td>
                <td>Rp {{ number_format($d->jumlah_denda, 0, ',', '.') }}</td>
                <td>Rp {{ number_format($d->jumlah_dibayar, 0, ',', '.') }}</td>
                <td><b>Rp {{ number_format($d->sisa, 0, ',', '.') }}</b></td>
                <td>
                  <span class="badge {{ $statusBadge[$d->status_pembayaran] ?? '' }}">
                    {{ $d->status_pembayaran }}
                  </span>
                </td>
                <td class="acts">
                  @if($d->status_pembayaran !== 'Lunas' && $sisaInt > 0)
                    <div class="pay">
                      <input
                        type="number"
                        class="cicil-nominal"
                        min="1"
                        max="{{ $sisaInt }}"
                        placeholder="Nominal"
                        aria-label="Nominal cicilan denda"
                      >
                      <button
                        type="button"
                        class="btn sm sec btn-cicil"
                        data-url="{{ route('transaksi.denda.bayar', $d) }}"
                      >
                        Bayar
                      </button>
                    </div>
                  @else
                    —
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <div class="selbar">
        <div>
          <span id="dn-info" class="muted">Centang denda yang ingin dilunasi sekaligus.</span>
        </div>
        <button type="submit" class="btn" id="dn-btn" disabled>
          Lunasi terpilih (<span id="dn-tot">Rp 0</span>)
        </button>
      </div>

      <div class="pg">
        {{ $rows->withQueryString()->links() }}
      </div>
    </div>
  </form>

  {{-- Form tersembunyi khusus bayar sebagian agar tidak bersarang dengan #form-denda --}}
  <form id="form-cicil" method="post" style="display:none;">
    @csrf
    <input type="hidden" name="jumlah" id="cicil-jumlah">
  </form>

  @push('scripts')
  <script>
    (function () {
      var form = document.getElementById('form-denda');
      if (!form) return;

      var dns = form.querySelector('#dn-semua');
      var ceks = Array.prototype.slice.call(form.querySelectorAll('.dn-cek:not([disabled])'));
      var totEl = document.getElementById('dn-tot');
      var btnEl = document.getElementById('dn-btn');
      var infoEl = document.getElementById('dn-info');

      function rupiah(n) {
        return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
      }

      function hitung() {
        var n = 0;
        var tot = 0;

        ceks.forEach(function (c) {
          if (c.checked) {
            n++;
            tot += parseInt(c.dataset.sisa, 10) || 0;
          }
        });

        totEl.textContent = rupiah(tot);
        btnEl.disabled = (n === 0);
        infoEl.textContent = n > 0
          ? n + ' denda terpilih (total ' + rupiah(tot) + ')'
          : 'Centang denda yang ingin dilunasi sekaligus.';
      }

      if (dns) {
        dns.addEventListener('change', function () {
          ceks.forEach(function (c) {
            c.checked = dns.checked;
          });
          hitung();
        });
      }

      ceks.forEach(function (c) {
        c.addEventListener('change', function () {
          if (dns) {
            dns.checked = ceks.length > 0 && ceks.every(function (x) {
              return x.checked;
            });
          }
          hitung();
        });
      });

      // Handler bayar sebagian (cicil) tanpa nested <form>
      var formCicil = document.getElementById('form-cicil');
      var inputCicil = document.getElementById('cicil-jumlah');

      form.querySelectorAll('.btn-cicil').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var row = btn.closest('tr');
          var inp = row ? row.querySelector('.cicil-nominal') : null;
          if (!inp) return;

          var val = parseInt(inp.value, 10);
          var min = parseInt(inp.min, 10) || 1;
          var max = parseInt(inp.max, 10) || val;

          if (!val || val < min) {
            inp.focus();
            alert('Masukkan nominal minimal ' + rupiah(min) + '.');
            return;
          }
          if (val > max) {
            inp.focus();
            alert('Nominal tidak boleh melebihi sisa denda (' + rupiah(max) + ').');
            return;
          }

          formCicil.action = btn.dataset.url;
          inputCicil.value = val;
          formCicil.submit();
        });
      });

      hitung();
    })();
  </script>
  @endpush
@endif

@endif

@endsection