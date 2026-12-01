@extends('layouts.app')
@section('title')Transaksi @endsection
@section('content')

{{-- ===================== PEMINJAMAN ===================== --}}
@if($tab === 'peminjaman')
<div class="ph"><div><h2>Peminjaman</h2><p class="sub">Pilih anggota, lalu masukkan buku yang dipinjam ke keranjang. Satu transaksi bisa berisi banyak buku.</p></div>
 @if($formBaru)<a class="btn sec" href="{{ route('transaksi', ['tab' => 'peminjaman']) }}">Tutup form</a>
 @else<a class="btn" href="{{ route('transaksi', ['tab' => 'peminjaman', 'baru' => 1]) }}">+ Peminjaman baru</a>@endif</div>

@if($formBaru)
@php($bukuTersedia = $tersedia->groupBy('id_buku'))
<form class="panel" id="form-pinjam" method="post" action="{{ route('transaksi.peminjaman.store') }}">@csrf
 <div class="split">
  <div>
   <h3 style="margin-bottom:14px">1. Anggota</h3>
   <div class="fgrid" style="margin-bottom:26px">
    <div class="full"><label>Anggota peminjam</label>
     <select name="id_member" id="pj-member">
      @foreach($members as $m)
       @php($sisa = max(0, $m->limit_pinjam_buku - ($dipinjam[$m->id] ?? 0)))
       <option value="{{ $m->id }}" data-sisa="{{ $sisa }}" @selected(old('id_member') == $m->id) @disabled($sisa < 1)>{{ $m->no_kartu_member }} — {{ $m->user->nama }} ({{ $sisa < 1 ? 'kuota penuh' : 'sisa kuota '.$sisa.' dari '.$m->limit_pinjam_buku }})</option>
      @endforeach
     </select></div>
    <div><label>Mulai pinjam</label><input type="date" name="tgl_pinjam" id="pj-mulai" value="{{ old('tgl_pinjam', now()->toDateString()) }}" min="{{ now()->toDateString() }}" required></div>
    <div><label>Selesai / batas kembali</label><input type="date" name="tgl_jatuh_tempo" id="pj-selesai" value="{{ old('tgl_jatuh_tempo', now()->addDays($lama)->toDateString()) }}" min="{{ now()->addDay()->toDateString() }}" required></div>
    <div class="full"><label>Pilih cepat lama pinjam</label>
     <div style="display:flex;gap:8px;flex-wrap:wrap">@foreach([3, 7, 14, 30] as $h)<button type="button" class="btn sm sec" data-lama="{{ $h }}">{{ $h }} hari</button>@endforeach</div>
     <div class="hint" id="pj-rentang" style="margin-top:8px"></div></div>
   </div>

   <h3 style="margin-bottom:4px">2. Pilih buku</h3>
   <p class="sub" style="margin:0 0 14px">Pilih judul, cek salinan (barcode) yang diambil, lalu tambahkan ke keranjang. Ulangi untuk buku lain.</p>
   @if($tersedia->isEmpty())
    <div class="flash err">Tidak ada eksemplar yang tersedia untuk dipinjam. Tambahkan eksemplar di Koleksi → Eksemplar.</div>
   @else
   <div class="fgrid">
    <div class="full"><label>Buku</label>
     <select id="pj-buku">
      @foreach($bukuTersedia as $idBuku => $list)<option value="{{ $idBuku }}" data-total="{{ $list->count() }}" data-judul="{{ $list->first()->buku->judul }}">{{ $list->first()->buku->judul }} ({{ $list->count() }} tersedia)</option>@endforeach
     </select></div>
    <div class="full"><label>Eksemplar (barcode · rak)</label>
     <select id="pj-eks">
      @foreach($tersedia as $e)<option value="{{ $e->id }}" data-buku="{{ $e->id_buku }}" data-kode="{{ $e->kode_barcode }}" data-judul="{{ $e->buku->judul }}" data-rak="{{ $e->rak->kode_rak }}">{{ $e->kode_barcode }} · Rak {{ $e->rak->kode_rak }}</option>@endforeach
     </select></div>
   </div>
   <p style="margin:16px 0 0"><button type="button" class="btn sec" id="pj-add">+ Tambah ke keranjang</button></p>
   @endif
  </div>

  <div class="cart-box">
   <h3>Keranjang peminjaman</h3>
   <div id="pj-empty" class="cart-empty">Keranjang masih kosong.<br><small>Tambahkan buku dari panel di kiri.</small></div>
   <ul id="pj-cart" class="cart"></ul>
   <div id="pj-info" class="hint" style="margin-top:10px"></div>
   <button class="btn" id="pj-save" style="width:100%;justify-content:center;margin-top:14px" disabled>Simpan peminjaman</button>
  </div>
 </div>
</form>
<script type="application/json" id="pj-init">{!! json_encode(array_map('intval', (array) old('eksemplar', []))) !!}</script>
@push('scripts')
<script>
(function () {
  // Rentang tanggal pinjam: mulai & selesai, lengkap dengan nama hari
  var a = document.getElementById('pj-mulai'), b = document.getElementById('pj-selesai'), info = document.getElementById('pj-rentang');
  if (!a || !b) return;
  function parse(s) { var p = s.split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); }
  function z(n) { return (n < 10 ? '0' : '') + n; }
  function fmt(d) { return d.getFullYear() + '-' + z(d.getMonth() + 1) + '-' + z(d.getDate()); }
  function hari(d) { return d.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }); }
  function selisih() { return Math.round((parse(b.value) - parse(a.value)) / 86400000); }
  var lama = (a.value && b.value && selisih() >= 1) ? selisih() : 7;
  function batasMin() { var d = parse(a.value); d.setDate(d.getDate() + 1); b.min = fmt(d); }
  function tampil() {
    if (!a.value || !b.value) { info.textContent = ''; return; }
    var n = selisih();
    info.textContent = 'Mulai ' + hari(parse(a.value)) + ' · selesai ' + hari(parse(b.value)) + ' · ' + n + ' hari';
    info.className = 'hint' + (n < 1 ? ' over' : '');
  }
  function setSelesai(n) { var d = parse(a.value); d.setDate(d.getDate() + n); b.value = fmt(d); lama = n; tampil(); }
  a.addEventListener('change', function () { if (!a.value) return; batasMin(); setSelesai(lama); });
  b.addEventListener('change', function () { if (!b.value) return; var n = selisih(); if (n >= 1) lama = n; tampil(); });
  [].slice.call(document.querySelectorAll('[data-lama]')).forEach(function (x) {
    x.addEventListener('click', function () { if (a.value) setSelesai(+x.dataset.lama); });
  });
  if (a.value) batasMin();
  tampil();
})();
(function () {
  var form = document.getElementById('form-pinjam');
  if (!form) return;
  var member = form.querySelector('#pj-member'), buku = form.querySelector('#pj-buku'), eks = form.querySelector('#pj-eks'),
      add = form.querySelector('#pj-add'), list = form.querySelector('#pj-cart'), empty = form.querySelector('#pj-empty'),
      info = form.querySelector('#pj-info'), save = form.querySelector('#pj-save');
  if (!buku) return;
  var semua = [].slice.call(eks.options);   // simpan semua pilihan eksemplar
  var cart = {};                            // id eksemplar -> data

  function sisa() { var o = member.options[member.selectedIndex]; return o ? parseInt(o.dataset.sisa || '0', 10) : 0; }

  function isiEksemplar() {
    eks.innerHTML = '';
    semua.forEach(function (o) { if (o.dataset.buku === buku.value && !cart[o.value]) eks.appendChild(o); });
    if (eks.options.length) eks.selectedIndex = 0;   // selalu mulai dari eksemplar pertama
    eks.disabled = eks.options.length === 0;
  }

  function render() {
    var ids = Object.keys(cart), s = sisa();
    list.innerHTML = '';
    ids.forEach(function (id) {
      var c = cart[id], li = document.createElement('li'); li.className = 'cart-item';
      li.innerHTML = '<div><b></b><br><small></small></div><button type="button" class="btn sm bad">Hapus</button><input type="hidden" name="eksemplar[]">';
      li.querySelector('b').textContent = c.judul;
      li.querySelector('small').textContent = c.kode + ' · Rak ' + c.rak;
      li.querySelector('input').value = id;
      li.querySelector('button').onclick = function () { delete cart[id]; render(); };
      list.appendChild(li);
    });
    empty.style.display = ids.length ? 'none' : '';
    var lebih = ids.length > s;
    info.className = 'hint' + (lebih ? ' over' : '');
    info.textContent = ids.length + ' buku di keranjang · sisa kuota anggota ' + s + (lebih ? ' (melebihi kuota, kurangi isi keranjang)' : '');
    save.disabled = ids.length === 0 || lebih;
    if (add) add.disabled = ids.length >= s;
    [].slice.call(buku.options).forEach(function (o) {
      var dipakai = ids.filter(function (i) { return cart[i].buku === o.value; }).length, sisaBuku = parseInt(o.dataset.total, 10) - dipakai;
      o.textContent = o.dataset.judul + ' (' + sisaBuku + ' tersedia)'; o.disabled = sisaBuku <= 0;
    });
    if (buku.options[buku.selectedIndex] && buku.options[buku.selectedIndex].disabled) {
      for (var k = 0; k < buku.options.length; k++) { if (!buku.options[k].disabled) { buku.selectedIndex = k; break; } }
    }
    isiEksemplar();
  }

  if (add) add.onclick = function () {
    var o = eks.options[eks.selectedIndex];
    if (!o || ids_penuh()) return;
    cart[o.value] = { kode: o.dataset.kode, judul: o.dataset.judul, rak: o.dataset.rak, buku: o.dataset.buku };
    render();
  };
  function ids_penuh() { return Object.keys(cart).length >= sisa(); }
  buku.onchange = isiEksemplar;
  member.onchange = render;

  // pulihkan keranjang bila form kembali dengan error
  try { JSON.parse(document.getElementById('pj-init').textContent).forEach(function (id) {
    var o = semua.filter(function (x) { return x.value === String(id); })[0];
    if (o) cart[o.value] = { kode: o.dataset.kode, judul: o.dataset.judul, rak: o.dataset.rak, buku: o.dataset.buku };
  }); } catch (e) {}
  render();
})();
</script>
@endpush
@endif

@if($detail)
<div class="panel"><div class="ph" style="margin-bottom:14px"><div><h3 style="font-size:17px">{{ $detail->kode_transaksi }}</h3><p class="sub">Dilayani oleh {{ $detail->petugas->nama }}</p></div>
 <div style="display:flex;gap:8px">@if($detail->status == 'aktif')<a class="btn sm" href="{{ route('transaksi', ['tab' => 'pengembalian', 'peminjaman' => $detail->id]) }}">Proses pengembalian</a>@endif
 <a class="btn sm sec" href="{{ route('transaksi', ['tab' => 'peminjaman']) }}">Tutup</a></div></div>
 <div class="info" style="margin-bottom:16px">
  <div><label>Anggota</label>{{ $detail->member->user->nama }} <span class="muted">({{ $detail->member->no_kartu_member }})</span></div>
  <div><label>Tanggal pinjam</label>{{ $detail->tgl_pinjam->format('d M Y') }}</div>
  <div><label>Jatuh tempo</label>{{ $detail->tgl_jatuh_tempo->format('d M Y') }}</div>
  <div><label>Tanggal kembali</label>{{ $detail->tgl_kembali?->format('d M Y') ?? '—' }}</div>
  <div><label>Status</label><span class="badge {{ $detail->status=='aktif' ? 'warn' : 'ok' }}">{{ $detail->status }}</span></div></div>
 <div class="tw" style="border:1px solid var(--line);border-radius:10px"><table><tr><th>Barcode</th><th>Buku</th><th>Status item</th><th>Denda</th></tr>
 @foreach($detail->details as $d)
 <tr><td><b>{{ $d->eksemplar->kode_barcode }}</b></td><td>{{ $d->eksemplar->buku->judul }}</td>
 <td><span class="badge {{ $d->status=='dipinjam' ? 'warn' : 'ok' }}">{{ $d->status }}</span>@if($d->detailPengembalian)<br><small>{{ $d->detailPengembalian->status_penyelesaian }}</small>@endif</td>
 <td>@forelse($d->detailPengembalian?->denda ?? [] as $dn){{ $dn->jenis_denda }}: Rp {{ number_format($dn->jumlah_denda, 0, ',', '.') }} <span class="badge {{ ['Lunas'=>'ok','Sebagian'=>'warn','Belum Bayar'=>'bad'][$dn->status_pembayaran] }}">{{ $dn->status_pembayaran }}</span><br>@empty — @endforelse</td></tr>
 @endforeach</table></div></div>
@endif

<form class="bar" method="get"><input type="hidden" name="tab" value="peminjaman">
 <div class="f"><label>Cari</label><input name="q" value="{{ request('q') }}" placeholder="Kode atau nama anggota"></div>
 <div class="f" style="max-width:180px;min-width:150px"><label>Status</label><select name="status"><option value="">Semua</option><option value="aktif" @selected(request('status')=='aktif')>Aktif</option><option value="selesai" @selected(request('status')=='selesai')>Selesai</option></select></div>
 <button class="btn sec">Filter</button>@if(request('q') || request('status'))<a class="btn sec" href="{{ route('transaksi', ['tab' => 'peminjaman']) }}">Reset</a>@endif</form>

<div class="panel flush">
@if($rows->isEmpty())<div class="empty">Belum ada peminjaman.</div>@else
<div class="tw"><table><tr><th>Kode</th><th>Anggota</th><th>Tanggal pinjam</th><th>Jatuh tempo</th><th>Buku</th><th>Status</th></tr>
@foreach($rows as $p)
<tr><td><a href="{{ route('transaksi', ['tab' => 'peminjaman', 'lihat' => $p->id]) }}"><b>{{ $p->kode_transaksi }}</b></a></td><td>{{ $p->member->user->nama }}</td>
<td>{{ $p->tgl_pinjam->format('d M Y') }}</td><td>{{ $p->tgl_jatuh_tempo->format('d M Y') }}</td><td>{{ $p->details_count }} buku</td>
<td><span class="badge {{ $p->status=='aktif' ? 'warn' : 'ok' }}">{{ $p->status }}</span></td></tr>
@endforeach</table></div>@endif
<div class="pg">{{ $rows->links() }}</div></div>

{{-- ===================== PENGEMBALIAN ===================== --}}
@elseif($tab === 'pengembalian')
<div class="ph"><div><h2>Pengembalian</h2><p class="sub">Pilih anggota dan transaksinya, tandai buku yang kembali beserta kondisinya. Perkiraan denda langsung terlihat sebelum disimpan.</p></div></div>

@if($detail)
<div class="panel"><div class="ph" style="margin-bottom:14px"><div><h3 style="font-size:17px">{{ $detail->kode_pengembalian }}</h3>
 <p class="sub">Peminjaman {{ $detail->peminjaman->kode_transaksi }} · {{ $detail->peminjaman->member->user->nama }} · {{ $detail->waktu_pengembalian->format('d M Y H:i') }} · petugas {{ $detail->petugas->nama }}</p></div>
 <div style="display:flex;gap:8px"><a class="btn sm" href="{{ route('transaksi', ['tab' => 'denda', 'anggota' => $detail->peminjaman->id_member]) }}">Lihat denda anggota</a><a class="btn sm sec" href="{{ route('transaksi', ['tab' => 'pengembalian']) }}">Tutup</a></div></div>
 <div class="tw" style="border:1px solid var(--line);border-radius:10px"><table><tr><th>Barcode</th><th>Buku</th><th>Hasil</th><th>Catatan</th><th>Denda</th></tr>
 @foreach($detail->details as $d)
 <tr><td><b>{{ $d->detailPeminjaman->eksemplar->kode_barcode }}</b></td><td>{{ $d->detailPeminjaman->eksemplar->buku->judul }}</td>
 <td><span class="badge {{ ['Dikembalikan Bagus'=>'ok','Dikembalikan Rusak'=>'warn','Dinyatakan Hilang'=>'bad'][$d->status_penyelesaian] }}">{{ $d->status_penyelesaian }}</span></td><td>{{ $d->catatan_kondisi ?: '—' }}</td>
 <td>@forelse($d->denda as $dn){{ $dn->jenis_denda }}: Rp {{ number_format($dn->jumlah_denda, 0, ',', '.') }}<br>@empty — @endforelse</td></tr>
 @endforeach</table></div></div>
@endif

@php($perAnggota = $aktif->groupBy('id_member'))
<form class="panel bar" method="get" action="{{ route('transaksi') }}" style="margin-bottom:20px"><input type="hidden" name="tab" value="pengembalian">
 <div class="f"><label>1. Anggota</label>
  <select id="kb-member" @disabled($aktif->isEmpty())>
   @foreach($perAnggota as $idm => $daftar)<option value="{{ $idm }}" @selected($pilih && $pilih->id_member == $idm)>{{ $daftar->first()->member->no_kartu_member }} — {{ $daftar->first()->member->user->nama }} ({{ $daftar->count() }} transaksi aktif)</option>@endforeach
  </select></div>
 <div class="f" style="max-width:420px"><label>2. Transaksi peminjaman</label>
  <select name="peminjaman" id="kb-pinjam" @disabled($aktif->isEmpty())>
   @foreach($aktif as $a)<option value="{{ $a->id }}" data-member="{{ $a->id_member }}" @selected($pilih && $pilih->id == $a->id)>{{ $a->kode_transaksi }} — {{ $a->item_aktif }} buku · tempo {{ $a->tgl_jatuh_tempo->format('d M') }}{{ $a->tgl_jatuh_tempo->isPast() ? ' (terlambat)' : '' }}</option>@endforeach
  </select></div>
 <button class="btn" @disabled($aktif->isEmpty())>Tampilkan buku</button>
 @if($aktif->isEmpty())<span class="muted">Tidak ada peminjaman aktif.</span>@endif</form>

@if($pilih)
@php($hari = (int) max(0, $pilih->tgl_jatuh_tempo->copy()->startOfDay()->diffInDays(now()->startOfDay(), false)))
<form class="split" id="form-kembali" method="post" action="{{ route('transaksi.pengembalian.store') }}" style="margin-bottom:20px"
      data-hari="{{ $hari }}" data-tarif="{{ config('perpus.denda_terlambat_per_hari') }}" data-rusak="{{ config('perpus.denda_rusak') }}" data-hilang="{{ config('perpus.denda_hilang') }}">@csrf
 <input type="hidden" name="id_peminjaman" value="{{ $pilih->id }}">
 <div class="panel flush" style="margin-bottom:0">
  <div class="panel-h"><h3>{{ $pilih->kode_transaksi }} · {{ $pilih->member->user->nama }}</h3>
   @if($hari > 0)<span class="badge bad">Terlambat {{ $hari }} hari</span>@else<span class="badge ok">Belum jatuh tempo</span>@endif</div>
  <div class="tw"><table><tr><th style="width:44px"><input type="checkbox" id="kb-semua" checked aria-label="Pilih semua"></th><th>Buku</th><th>Kondisi saat kembali</th><th>Catatan kondisi</th></tr>
  @foreach($pilih->details as $d)
  <tr data-row><td><input type="checkbox" class="kb-cek" checked aria-label="Ikut dikembalikan"></td>
   <td><b>{{ $d->eksemplar->buku->judul }}</b><br><small>{{ $d->eksemplar->kode_barcode }}</small></td>
   <td><select class="kb-status" name="item[{{ $d->id }}][status]" style="min-width:185px"><option>Dikembalikan Bagus</option><option>Dikembalikan Rusak</option><option>Dinyatakan Hilang</option></select></td>
   <td><select class="kb-cat" name="item[{{ $d->id }}][catatan]" style="min-width:180px" disabled><option value="">— tanpa catatan —</option>@foreach(['Sampul rusak','Halaman sobek','Halaman dicoret','Terkena air','Tidak dikembalikan / hilang','Lainnya'] as $c)<option>{{ $c }}</option>@endforeach</select></td></tr>
  @endforeach</table></div>
 </div>
 <div class="cart-box">
  <h3>Ringkasan pengembalian</h3>
  <div class="kv"><span>Buku dikembalikan</span><b id="kb-n">0</b></div>
  <div class="sum">
   <div class="kv"><span>Denda terlambat @if($hari > 0)<small>({{ $hari }} hari)</small>@endif</span><span id="kb-late">Rp 0</span></div>
   <div class="kv"><span>Denda rusak</span><span id="kb-rusak">Rp 0</span></div>
   <div class="kv"><span>Denda hilang</span><span id="kb-hilang">Rp 0</span></div>
   <div class="kv tot"><span>Perkiraan total denda</span><span id="kb-total">Rp 0</span></div>
  </div>
  <p class="hint">Denda dicatat otomatis saat disimpan dan dibayar di tab Denda.</p>
  <button class="btn" id="kb-save" style="width:100%;justify-content:center" disabled>Simpan pengembalian</button>
 </div>
</form>
@endif

<div class="panel flush"><div class="panel-h"><h3>Riwayat pengembalian</h3></div>
@if($rows->isEmpty())<div class="empty">Belum ada pengembalian.</div>@else
<div class="tw"><table><tr><th>Kode</th><th>Peminjaman</th><th>Anggota</th><th>Waktu</th><th>Buku</th><th>Petugas</th></tr>
@foreach($rows as $r)
<tr><td><a href="{{ route('transaksi', ['tab' => 'pengembalian', 'lihat' => $r->id]) }}"><b>{{ $r->kode_pengembalian }}</b></a></td><td>{{ $r->peminjaman->kode_transaksi }}</td><td>{{ $r->peminjaman->member->user->nama }}</td>
<td>{{ $r->waktu_pengembalian->format('d M Y H:i') }}</td><td>{{ $r->details_count }} buku</td><td>{{ $r->petugas->nama }}</td></tr>
@endforeach</table></div>@endif
<div class="pg">{{ $rows->links() }}</div></div>

@push('scripts')
<script>
(function () {
  // Anggota -> transaksi (pilihan transaksi menyesuaikan anggota)
  var m = document.getElementById('kb-member'), p = document.getElementById('kb-pinjam');
  if (m && p) {
    var semuaP = [].slice.call(p.options), awal = p.value;
    function isiTransaksi(pilihAwal) {
      p.innerHTML = '';
      semuaP.forEach(function (o) { if (o.dataset.member === m.value) p.appendChild(o); });
      if (pilihAwal) p.value = pilihAwal;
    }
    m.onchange = function () { isiTransaksi(null); };
    isiTransaksi(awal);
  }

  // Ringkasan & perkiraan denda
  var f = document.getElementById('form-kembali');
  if (!f) return;
  var hari = +f.dataset.hari, tarif = +f.dataset.tarif, rusakRp = +f.dataset.rusak, hilangRp = +f.dataset.hilang;
  function rp(n) { return 'Rp ' + String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
  function hitung() {
    var n = 0, late = 0, rusak = 0, hilang = 0, semua = true;
    [].slice.call(f.querySelectorAll('tr[data-row]')).forEach(function (tr) {
      var cek = tr.querySelector('.kb-cek'), st = tr.querySelector('.kb-status'), cat = tr.querySelector('.kb-cat');
      st.disabled = !cek.checked; cat.disabled = !cek.checked || st.value === 'Dikembalikan Bagus';
      if (!cek.checked) { semua = false; return; }
      n++;
      if (st.value === 'Dinyatakan Hilang') { hilang += hilangRp; }
      else { late += hari * tarif; if (st.value === 'Dikembalikan Rusak') rusak += rusakRp; }
    });
    document.getElementById('kb-n').textContent = n + ' buku';
    document.getElementById('kb-late').textContent = rp(late);
    document.getElementById('kb-rusak').textContent = rp(rusak);
    document.getElementById('kb-hilang').textContent = rp(hilang);
    document.getElementById('kb-total').textContent = rp(late + rusak + hilang);
    document.getElementById('kb-save').disabled = n === 0;
    document.getElementById('kb-semua').checked = semua;
  }
  f.addEventListener('change', function (e) {
    if (e.target.id === 'kb-semua') { [].slice.call(f.querySelectorAll('.kb-cek')).forEach(function (c) { c.checked = e.target.checked; }); }
    hitung();
  });
  hitung();
})();
</script>
@endpush

{{-- ===================== DENDA ===================== --}}
@else
<div class="ph"><div><h2>Denda</h2><p class="sub">Centang beberapa denda lalu lunasi sekaligus, atau catat pembayaran sebagian per denda.</p></div></div>
<div class="stats" style="grid-template-columns:repeat(auto-fit,minmax(240px,320px))">
 <div class="stat"><span>Belum dibayar</span><b>Rp {{ number_format($belumTotal, 0, ',', '.') }}</b></div>
 <div class="stat"><span>Jumlah denda berjalan</span><b>{{ $belumN }}</b></div>
</div>

<form class="bar" method="get"><input type="hidden" name="tab" value="denda">
 <div class="f" style="max-width:300px"><label>Anggota</label><select name="anggota"><option value="">Semua anggota</option>@foreach($anggota as $a)<option value="{{ $a->id }}" @selected(request('anggota')==$a->id)>{{ $a->user->nama }}</option>@endforeach</select></div>
 <div class="f" style="max-width:220px;min-width:170px"><label>Status pembayaran</label><select name="status"><option value="">Semua</option>@foreach(['Belum Bayar','Sebagian','Lunas'] as $s)<option @selected(request('status')==$s)>{{ $s }}</option>@endforeach</select></div>
 <button class="btn sec">Filter</button>@if(request('status') || request('anggota'))<a class="btn sec" href="{{ route('transaksi', ['tab' => 'denda']) }}">Reset</a>@endif</form>

<form id="form-denda" method="post" action="{{ route('transaksi.denda.bayar-banyak') }}">@csrf
<div class="panel flush" style="margin-bottom:20px">
@if($rows->isEmpty())<div class="empty">Tidak ada data denda.</div>@else
<div class="tw"><table><tr><th style="width:44px"><input type="checkbox" id="dn-semua" aria-label="Pilih semua"></th><th>Anggota</th><th>Buku</th><th>Jenis</th><th>Denda</th><th>Sisa</th><th>Status</th><th class="acts">Cicil</th></tr>
@foreach($rows as $d)
@php($dp = $d->detailPengembalian)
<tr><td>@if($d->sisa > 0)<input type="checkbox" class="dn-cek" name="ids[]" value="{{ $d->id }}" data-sisa="{{ (int) $d->sisa }}" aria-label="Pilih denda">@endif</td>
<td>{{ $dp->pengembalian->peminjaman->member->user->nama }}</td>
<td>{{ $dp->detailPeminjaman->eksemplar->buku->judul }}@if($d->keterangan)<br><small>{{ $d->keterangan }}</small>@endif</td>
<td><span class="badge">{{ $d->jenis_denda }}</span></td>
<td>Rp {{ number_format($d->jumlah_denda, 0, ',', '.') }}@if($d->jumlah_dibayar > 0)<br><small>dibayar Rp {{ number_format($d->jumlah_dibayar, 0, ',', '.') }}</small>@endif</td>
<td><b>Rp {{ number_format($d->sisa, 0, ',', '.') }}</b></td>
<td><span class="badge {{ ['Lunas'=>'ok','Sebagian'=>'warn','Belum Bayar'=>'bad'][$d->status_pembayaran] }}">{{ $d->status_pembayaran }}</span></td>
<td class="acts">@if($d->sisa > 0)<button type="button" class="btn sm sec" data-open="dlg-bayar-{{ $d->id }}">Bayar sebagian</button>@else<span class="muted">—</span>@endif</td></tr>
@endforeach</table></div>
<div class="selbar"><span id="dn-info" class="muted">Belum ada denda yang dipilih.</span><button class="btn" id="dn-save" disabled>Lunasi yang dipilih</button></div>
@endif
<div class="pg">{{ $rows->links() }}</div></div>
</form>

@foreach($rows as $d)
@if($d->sisa > 0)
<dialog id="dlg-bayar-{{ $d->id }}" class="sm">
<form method="post" action="{{ route('transaksi.denda.bayar', $d) }}" class="dlg">@csrf
 <div class="dlg-h"><h3>Bayar sebagian</h3><button type="button" class="x" data-close>×</button></div>
 <div class="dlg-b"><div class="fgrid" style="grid-template-columns:1fr">
  <div><label>Sisa denda</label><b>Rp {{ number_format($d->sisa, 0, ',', '.') }}</b> <span class="muted">· {{ $d->jenis_denda }} · {{ $d->detailPengembalian->pengembalian->peminjaman->member->user->nama }}</span></div>
  <div><label>Jumlah dibayar (Rp)</label><input type="number" name="jumlah" value="{{ (int) $d->sisa }}" min="1" max="{{ (int) $d->sisa }}" required></div>
 </div></div>
 <div class="dlg-f"><button type="button" class="btn sec" data-close>Batal</button><button class="btn">Catat pembayaran</button></div>
</form></dialog>
@endif
@endforeach

@push('scripts')
<script>
(function () {
  var f = document.getElementById('form-denda'); if (!f) return;
  var info = document.getElementById('dn-info'), save = document.getElementById('dn-save'), semua = document.getElementById('dn-semua');
  if (!info) return;
  function rp(n) { return 'Rp ' + String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
  function hitung() {
    var ceks = [].slice.call(f.querySelectorAll('.dn-cek')), n = 0, total = 0;
    ceks.forEach(function (c) { if (c.checked) { n++; total += +c.dataset.sisa; } });
    info.textContent = n ? n + ' denda dipilih · total ' + rp(total) : 'Belum ada denda yang dipilih.';
    save.disabled = n === 0;
    if (semua) semua.checked = ceks.length > 0 && n === ceks.length;
  }
  f.addEventListener('change', function (e) {
    if (e.target.id === 'dn-semua') { [].slice.call(f.querySelectorAll('.dn-cek')).forEach(function (c) { c.checked = e.target.checked; }); }
    hitung();
  });
  hitung();
})();
</script>
@endpush
@endif

@endsection
