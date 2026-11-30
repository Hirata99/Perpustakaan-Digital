@extends('layouts.app')
@section('title', 'Peminjaman baru')
@section('content')
<h2>Transaksi peminjaman baru</h2><p class="sub">Sistem memeriksa limit anggota serta status &amp; kondisi tiap eksemplar.</p>
<form class="panel" method="post" action="{{ route('peminjaman.store') }}">@csrf
<div class="row">
 <div><label>Anggota</label><select name="id_member">@foreach($members as $m)<option value="{{ $m->id }}" @selected(old('id_member')==$m->id)>{{ $m->no_kartu_member }} — {{ $m->user->nama }} (limit {{ $m->limit_pinjam_buku }})</option>@endforeach</select></div>
 <div><label>Lama pinjam (hari)</label><input type="number" name="lama_hari" value="{{ old('lama_hari', $lama) }}" min="1" max="60"></div>
</div>
<p><label>Barcode eksemplar (satu per baris, atau pisahkan dengan koma)</label><textarea name="barcode" rows="5" required>{{ old('barcode') }}</textarea></p>
<button>Simpan peminjaman</button> <a class="btn sec" href="{{ route('peminjaman.index') }}">Batal</a>
</form>
@endsection
