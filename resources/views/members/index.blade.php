@extends('layouts.app')
@section('title', 'Anggota')
@section('content')
<h2>Anggota</h2><p class="sub">Admin/Petugas · tabel members</p>
<div class="panel"><h3>Tambah anggota</h3>
@if($akunBebas->isEmpty())<p class="sub">Tidak ada akun berperan <b>anggota</b> yang belum punya kartu. Buat akunnya dulu di menu Pengguna (khusus admin).</p>@else
<form method="post" action="{{ route('members.store') }}">@csrf
<div class="row">
 <div><label>Akun pengguna</label><select name="user_id">@foreach($akunBebas as $a)<option value="{{ $a->id }}">{{ $a->nama }} ({{ $a->email }})</option>@endforeach</select></div>
 <div><label>No kartu (maks 10)</label><input name="no_kartu_member" maxlength="10" required></div>
 <div><label>Limit pinjam</label><input type="number" name="limit_pinjam_buku" value="3" min="1"></div>
 <div><label>Jenis kelamin</label><select name="jenis_kelamin"><option>L</option><option>P</option></select></div>
 <div><label>No telp</label><input name="no_telp" maxlength="13"></div>
</div>
<p><label>Alamat</label><textarea name="alamat" required></textarea></p><button>Simpan</button></form>@endif
</div>
<div class="panel tw"><table><tr><th>No kartu</th><th>Nama</th><th>L/P</th><th>Telp</th><th>Limit</th><th>Alamat</th><th></th></tr>
@foreach($members as $m)
<tr><td>{{ $m->no_kartu_member }}</td><td>{{ $m->user->nama }}</td><td>{{ $m->jenis_kelamin }}</td><td>{{ $m->no_telp }}</td><td>{{ $m->limit_pinjam_buku }}</td><td>{{ $m->alamat }}</td>
<td><details><summary>Ubah</summary>
<form method="post" action="{{ route('members.update', $m) }}">@csrf @method('PUT')
 <label>No kartu</label><input name="no_kartu_member" value="{{ $m->no_kartu_member }}" maxlength="10">
 <label>Limit pinjam</label><input type="number" name="limit_pinjam_buku" value="{{ $m->limit_pinjam_buku }}" min="1">
 <label>Jenis kelamin</label><select name="jenis_kelamin"><option @selected($m->jenis_kelamin=='L')>L</option><option @selected($m->jenis_kelamin=='P')>P</option></select>
 <label>No telp</label><input name="no_telp" value="{{ $m->no_telp }}" maxlength="13"><label>Alamat</label><textarea name="alamat">{{ $m->alamat }}</textarea>
 <p><button class="btn sm">Simpan</button></p></form>
<form method="post" action="{{ route('members.destroy', $m) }}" onsubmit="return confirm('Hapus anggota ini?')">@csrf @method('DELETE')<button class="btn sm bad">Hapus</button></form>
</details></td></tr>
@endforeach</table><div class="pg">{{ $members->links() }}</div></div>
@endsection
