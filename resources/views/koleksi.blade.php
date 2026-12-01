@extends('layouts.app')
@section('title')Koleksi @endsection
@section('content')

{{-- ===================== BUKU ===================== --}}
@if($tab === 'buku')
<div class="ph"><div><h2>Buku</h2><p class="sub">Data judul buku beserta penulis, kategori, dan penerbitnya</p></div>
 <button type="button" class="btn" data-open="dlg-buku">+ Tambah buku</button></div>

<dialog id="dlg-buku" @if($edit->exists || old('judul')) data-auto @endif>
<form method="post" enctype="multipart/form-data" class="dlg"
      action="{{ $edit->exists ? route('koleksi.update', ['buku', $edit->id]) : route('koleksi.store', 'buku') }}">
@csrf @if($edit->exists) @method('PUT') @endif
 <div class="dlg-h"><h3>{{ $edit->exists ? 'Ubah buku' : 'Tambah buku' }}</h3>
  @if($edit->exists)<a class="x" href="{{ route('koleksi', ['tab' => 'buku']) }}">×</a>@else<button type="button" class="x" data-close>×</button>@endif</div>
 <div class="dlg-b"><div class="fgrid">
  <div class="full"><label>Judul</label><input name="judul" value="{{ old('judul', $edit->judul) }}" required></div>
  <div><label>ISBN</label><input name="isbn" value="{{ old('isbn', $edit->isbn) }}" required></div>
  <div><label>Tahun terbit</label><input type="number" name="tahun_terbit" value="{{ old('tahun_terbit', $edit->tahun_terbit) }}" required></div>
  <div><label>Penerbit</label><select name="publisher_id">@foreach($publishers as $p)<option value="{{ $p->id }}" @selected(old('publisher_id', $edit->publisher_id) == $p->id)>{{ $p->nama_penerbit }}</option>@endforeach</select></div>
  <div><label>Jumlah halaman</label><input type="number" name="jumlah_halaman" value="{{ old('jumlah_halaman', $edit->jumlah_halaman) }}" required></div>
  <div><label>Edisi</label><input name="edisi" value="{{ old('edisi', $edit->edisi) }}"></div>
  <div><label>Bahasa</label><input name="bahasa" value="{{ old('bahasa', $edit->bahasa) }}"></div>
  <div><label>Penulis</label>
   <input type="search" data-filter placeholder="Cari penulis…" style="margin-bottom:6px">
   <div class="chk">@forelse($authors as $a)<label><input type="checkbox" name="penulis[]" value="{{ $a->id }}" @checked(in_array($a->id, old('penulis', $edit->authors->pluck('id')->all())))> {{ $a->nama_penulis }}</label>@empty<span class="muted" style="padding:8px;display:block">Belum ada penulis. Tambahkan di menu Master.</span>@endforelse</div>
   <div class="hint">Klik untuk memilih, boleh lebih dari satu.</div></div>
  <div><label>Kategori</label>
   <input type="search" data-filter placeholder="Cari kategori…" style="margin-bottom:6px">
   <div class="chk">@forelse($categories as $c)<label><input type="checkbox" name="kategori[]" value="{{ $c->id }}" @checked(in_array($c->id, old('kategori', $edit->categories->pluck('id')->all())))> {{ $c->nama_kategori }}</label>@empty<span class="muted" style="padding:8px;display:block">Belum ada kategori. Tambahkan di menu Master.</span>@endforelse</div>
   <div class="hint">Klik untuk memilih, boleh lebih dari satu.</div></div>
  <div class="full"><label>Cover</label><input type="file" name="cover" accept="image/*"><div class="hint">Gambar, maksimal 2 MB.@if($edit->exists) Kosongkan bila tidak diganti.@endif</div></div>
  <div class="full"><label>Sinopsis</label><textarea name="sinopsis">{{ old('sinopsis', $edit->sinopsis) }}</textarea></div>
  @if($publishers->isEmpty() || $authors->isEmpty() || $categories->isEmpty())<div class="full hint">Isi dulu Penerbit, Penulis, dan Kategori di menu Master sebelum menambah buku.</div>@endif
 </div></div>
 <div class="dlg-f">
  @if($edit->exists)<a class="btn sec" href="{{ route('koleksi', ['tab' => 'buku']) }}">Batal</a>@else<button type="button" class="btn sec" data-close>Batal</button>@endif
  <button class="btn">Simpan</button></div>
</form></dialog>

<form class="bar" method="get"><input type="hidden" name="tab" value="buku">
 <div class="f"><label>Cari buku</label><input name="q" value="{{ request('q') }}" placeholder="Judul atau ISBN"></div>
 <button class="btn sec">Cari</button>@if(request('q'))<a class="btn sec" href="{{ route('koleksi', ['tab' => 'buku']) }}">Reset</a>@endif</form>

<div class="panel flush">
@if($books->isEmpty())<div class="empty">Belum ada buku.</div>@else
<div class="tw"><table><tr><th>Buku</th><th>Penulis</th><th>Kategori</th><th>Penerbit</th><th>Stok</th><th class="acts">Aksi</th></tr>
@foreach($books as $b)
<tr><td><div class="cell">
  @if($b->cover_image)<img class="thumb" src="{{ asset('storage/'.$b->cover_image) }}" alt="">@else<div class="thumb">📖</div>@endif
  <div><b>{{ $b->judul }}</b><br><small>ISBN {{ $b->isbn }} · {{ $b->tahun_terbit }}</small></div></div></td>
<td>{{ $b->authors->pluck('nama_penulis')->join(', ') ?: '—' }}</td>
<td>@foreach($b->categories as $c)<span class="badge">{{ $c->nama_kategori }}</span> @endforeach</td>
<td>{{ $b->publisher->nama_penerbit }}</td>
<td><span class="badge {{ $b->stok_tersedia > 0 ? 'ok' : 'bad' }}">{{ $b->stok_tersedia }} / {{ $b->total_stok }}</span></td>
<td class="acts"><a class="btn sm sec" href="{{ route('koleksi', ['tab' => 'buku', 'edit' => $b->id]) }}">Ubah</a>
<form method="post" action="{{ route('koleksi.destroy', ['buku', $b->id]) }}" onsubmit="return confirm('Hapus buku ini?')">@csrf @method('DELETE')<button class="btn sm bad">Hapus</button></form></td></tr>
@endforeach</table></div>@endif
<div class="pg">{{ $books->links() }}</div></div>

{{-- ===================== EKSEMPLAR ===================== --}}
@elseif($tab === 'eksemplar')
<div class="ph"><div><h2>Eksemplar buku</h2><p class="sub">Salinan fisik setiap buku. Tambah banyak sekaligus dengan barcode otomatis atau daftar barcode</p></div>
 <button type="button" class="btn" data-open="dlg-eks-baru">+ Tambah eksemplar</button></div>

<dialog id="dlg-eks-baru" @if(old('id_buku') && ! old('_method')) data-auto @endif>
<form method="post" action="{{ route('koleksi.store', 'eksemplar') }}" class="dlg">@csrf
 <div class="dlg-h"><h3>Tambah eksemplar</h3><button type="button" class="x" data-close>×</button></div>
 <div class="dlg-b"><div class="fgrid">
  <div class="full"><label>Buku</label><select name="id_buku" id="eks-buku">@foreach($books as $b)<option value="{{ $b->id }}" data-prefix="{{ \App\Models\Book::inisial($b->judul) }}-" @selected(old('id_buku')==$b->id)>{{ $b->judul }}</option>@endforeach</select></div>
  <div><label>Rak</label><select name="id_rak">@foreach($raks as $r)<option value="{{ $r->id }}" @selected(old('id_rak')==$r->id)>{{ $r->kode_rak }} — {{ $r->nama_rak }}</option>@endforeach</select></div>
  <div><label>Kondisi</label><select name="kondisi">@foreach(['Bagus','Rusak','Hilang'] as $k)<option @selected(old('kondisi')==$k)>{{ $k }}</option>@endforeach</select></div>
  <div><label>Status</label><select name="status">@foreach(['Tersedia','Dipinjam','Perawatan'] as $k)<option @selected(old('status')==$k)>{{ $k }}</option>@endforeach</select></div>
  <div class="full" style="border-top:1px solid var(--line);padding-top:16px"><b>Barcode</b>
   <div class="hint" style="margin-top:2px">Pilih salah satu: buat otomatis, atau tempel daftar barcode sendiri.</div></div>
  <div><label>Jumlah salinan</label><input type="number" name="jumlah" min="1" max="500" value="{{ old('jumlah', 1) }}"></div>
  <div><label>Awalan barcode</label><input name="prefix" id="eks-prefix" maxlength="20" data-edit="{{ old('prefix') !== null ? 1 : 0 }}" value="{{ old('prefix', $books->isNotEmpty() ? \App\Models\Book::inisial($books->first()->judul).'-' : '') }}">
   <div class="hint">Otomatis dari inisial judul buku (Merah Putih → MP-), boleh diubah. Contoh jumlah 3 menghasilkan MP-0001, MP-0002, MP-0003; nomor melanjutkan yang sudah ada.</div></div>
  <div class="full"><label>Atau tempel daftar barcode</label><textarea name="barcode_manual" rows="4" placeholder="Satu barcode per baris">{{ old('barcode_manual') }}</textarea>
   <div class="hint">Bila diisi, jumlah dan awalan di atas diabaikan. Maksimal 500 barcode.</div></div>
  @if($raks->isEmpty() || $books->isEmpty())<div class="full hint">Isi dulu data Buku dan Rak (menu Master) sebelum menambah eksemplar.</div>@endif
 </div></div>
 <div class="dlg-f"><button type="button" class="btn sec" data-close>Batal</button><button class="btn">Simpan eksemplar</button></div>
</form></dialog>

<form class="bar" method="get"><input type="hidden" name="tab" value="eksemplar">
 <div class="f"><label>Cari eksemplar</label><input name="q" value="{{ request('q') }}" placeholder="Barcode atau judul"></div>
 <button class="btn sec">Cari</button>@if(request('q'))<a class="btn sec" href="{{ route('koleksi', ['tab' => 'eksemplar']) }}">Reset</a>@endif</form>

<div class="panel flush">
@if($rows->isEmpty())<div class="empty">Belum ada eksemplar.</div>@else
<div class="tw"><table><tr><th>Barcode</th><th>Buku</th><th>Rak</th><th>Kondisi</th><th>Status</th><th class="acts">Aksi</th></tr>
@foreach($rows as $e)
<tr><td><b>{{ $e->kode_barcode }}</b></td><td>{{ $e->buku->judul }}</td><td>{{ $e->rak->kode_rak }}</td>
<td><span class="badge {{ ['Bagus'=>'ok','Rusak'=>'warn','Hilang'=>'bad'][$e->kondisi] }}">{{ $e->kondisi }}</span></td>
<td><span class="badge {{ ['Tersedia'=>'ok','Dipinjam'=>'info','Perawatan'=>'warn'][$e->status] }}">{{ $e->status }}</span></td>
<td class="acts">
 <button type="button" class="btn sm sec" data-open="dlg-eks-{{ $e->id }}">Ubah</button>
 <form method="post" action="{{ route('koleksi.destroy', ['eksemplar', $e->id]) }}" onsubmit="return confirm('Hapus eksemplar ini?')">@csrf @method('DELETE')<button class="btn sm bad">Hapus</button></form>
 <dialog id="dlg-eks-{{ $e->id }}" class="sm">
 <form method="post" action="{{ route('koleksi.update', ['eksemplar', $e->id]) }}" class="dlg">@csrf @method('PUT')
  <div class="dlg-h"><h3>Ubah eksemplar {{ $e->kode_barcode }}</h3><button type="button" class="x" data-close>×</button></div>
  <div class="dlg-b"><div class="fgrid" style="grid-template-columns:1fr">
   <div><label>Rak</label><select name="id_rak">@foreach($raks as $r)<option value="{{ $r->id }}" @selected($r->id==$e->id_rak)>{{ $r->kode_rak }} — {{ $r->nama_rak }}</option>@endforeach</select></div>
   <div><label>Kondisi</label><select name="kondisi">@foreach(['Bagus','Rusak','Hilang'] as $k)<option @selected($e->kondisi==$k)>{{ $k }}</option>@endforeach</select></div>
   <div><label>Status</label><select name="status">@foreach(['Tersedia','Dipinjam','Perawatan'] as $k)<option @selected($e->status==$k)>{{ $k }}</option>@endforeach</select></div>
  </div></div>
  <div class="dlg-f"><button type="button" class="btn sec" data-close>Batal</button><button class="btn">Simpan</button></div>
 </form></dialog>
</td></tr>
@endforeach</table></div>@endif
<div class="pg">{{ $rows->links() }}</div></div>

@push('scripts')
<script>
(function () {
  var b = document.getElementById('eks-buku'), p = document.getElementById('eks-prefix');
  if (!b || !p) return;
  var diubah = p.dataset.edit === '1';
  p.addEventListener('input', function () { diubah = true; });
  function isi() { if (diubah) return; var o = b.options[b.selectedIndex]; if (o) p.value = o.dataset.prefix || ''; }
  b.addEventListener('change', function () { diubah = false; isi(); });
  isi();
})();
</script>
@endpush

{{-- ===================== E-BOOK ===================== --}}
@elseif($tab === 'ebook')
<div class="ph"><div><h2>E-book</h2><p class="sub">File digital (PDF, EPUB, MOBI) yang dikaitkan ke buku induknya</p></div>
 <button type="button" class="btn" data-open="dlg-ebook">+ Unggah e-book</button></div>

<dialog id="dlg-ebook" class="sm">
<form method="post" enctype="multipart/form-data" action="{{ route('koleksi.store', 'ebook') }}" class="dlg">@csrf
 <div class="dlg-h"><h3>Unggah e-book</h3><button type="button" class="x" data-close>×</button></div>
 <div class="dlg-b"><div class="fgrid" style="grid-template-columns:1fr">
  <div><label>Buku induk</label><select name="id_buku">@foreach($books as $b)<option value="{{ $b->id }}">{{ $b->judul }}</option>@endforeach</select></div>
  <div><label>File</label><input type="file" name="file" accept=".pdf,.epub,.mobi" required><div class="hint">PDF, EPUB, atau MOBI. Maksimal 50 MB.</div></div>
 </div></div>
 <div class="dlg-f"><button type="button" class="btn sec" data-close>Batal</button><button class="btn">Unggah</button></div>
</form></dialog>

<div class="panel flush">
@if($rows->isEmpty())<div class="empty">Belum ada e-book.</div>@else
<div class="tw"><table><tr><th>Buku</th><th>Format</th><th>Ukuran</th><th>Diunggah</th><th class="acts">Aksi</th></tr>
@foreach($rows as $e)
<tr><td><b>{{ $e->buku->judul }}</b></td><td><span class="badge info">{{ strtoupper($e->format_file) }}</span></td><td>{{ $e->ukuran_file }} MB</td>
<td>{{ \Illuminate\Support\Carbon::parse($e->created_at)->format('d M Y') }}</td>
<td class="acts"><a class="btn sm sec" href="{{ route('ebooks.download', $e) }}">Unduh</a>
<form method="post" action="{{ route('koleksi.destroy', ['ebook', $e->id]) }}" onsubmit="return confirm('Hapus e-book ini?')">@csrf @method('DELETE')<button class="btn sm bad">Hapus</button></form></td></tr>
@endforeach</table></div>@endif
<div class="pg">{{ $rows->links() }}</div></div>

@endif

@endsection
