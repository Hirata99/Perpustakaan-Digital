@extends('layouts.app')
@section('title')Pengguna @endsection
@section('content')

{{-- ===================== PENGGUNA ===================== --}}
@if($tab === 'pengguna')
<div class="ph"><div><h2>Pengguna</h2><p class="sub">Akun yang bisa masuk ke aplikasi: admin, petugas, dan anggota</p></div>
 <button type="button" class="btn" data-open="dlg-user-baru">+ Tambah pengguna</button></div>

<dialog id="dlg-user-baru" class="sm" @if(old('nama') && ! old('_edit')) data-auto @endif>
<form method="post" action="{{ route('pengguna.user.store') }}" class="dlg">@csrf
 <div class="dlg-h"><h3>Tambah pengguna</h3><button type="button" class="x" data-close>×</button></div>
 <div class="dlg-b"><div class="fgrid" style="grid-template-columns:1fr">
  <div><label>Nama</label><input name="nama" value="{{ old('nama') }}" required></div>
  <div><label>Email</label><input type="email" name="email" value="{{ old('email') }}" required></div>
  <div><label>Password</label><input type="password" name="password" required><div class="hint">Minimal 6 karakter.</div></div>
  <div><label>Role</label><select name="role_id">@foreach($roles as $r)<option value="{{ $r->id }}">{{ $r->role }}</option>@endforeach</select></div>
  <div><label>Status</label><select name="status"><option>active</option><option>inactive</option></select></div>
 </div></div>
 <div class="dlg-f"><button type="button" class="btn sec" data-close>Batal</button><button class="btn">Simpan</button></div>
</form></dialog>

<div class="panel flush"><div class="tw"><table>
<tr><th>Nama</th><th>Role</th><th>Status</th><th>Login terakhir</th><th class="acts">Aksi</th></tr>
@foreach($users as $x)
<tr><td><b>{{ $x->nama }}</b><br><small>{{ $x->email }}</small></td>
<td><span class="badge info">{{ $x->role->role }}</span></td>
<td><span class="badge {{ $x->status === 'active' ? 'ok' : 'bad' }}">{{ $x->status === 'active' ? 'Aktif' : 'Nonaktif' }}</span></td>
<td>{{ $x->last_login?->format('d M Y H:i') ?? '—' }}</td>
<td class="acts">
 <button type="button" class="btn sm sec" data-open="dlg-user-{{ $x->id }}">Ubah</button>
 <form method="post" action="{{ route('pengguna.user.destroy', $x) }}" onsubmit="return confirm('Hapus pengguna ini?')">@csrf @method('DELETE')<button class="btn sm bad">Hapus</button></form>
 <dialog id="dlg-user-{{ $x->id }}" class="sm">
 <form method="post" action="{{ route('pengguna.user.update', $x) }}" class="dlg">@csrf @method('PUT')
  <div class="dlg-h"><h3>Ubah pengguna</h3><button type="button" class="x" data-close>×</button></div>
  <div class="dlg-b"><div class="fgrid" style="grid-template-columns:1fr">
   <div><label>Nama</label><input name="nama" value="{{ $x->nama }}" required></div>
   <div><label>Email</label><input type="email" name="email" value="{{ $x->email }}" required></div>
   <div><label>Password baru</label><input type="password" name="password"><div class="hint">Kosongkan bila tidak diubah.</div></div>
   <div><label>Role</label><select name="role_id">@foreach($roles as $r)<option value="{{ $r->id }}" @selected($r->id == $x->role_id)>{{ $r->role }}</option>@endforeach</select></div>
   <div><label>Status</label><select name="status"><option value="active" @selected($x->status=='active')>active</option><option value="inactive" @selected($x->status=='inactive')>inactive</option></select></div>
  </div></div>
  <div class="dlg-f"><button type="button" class="btn sec" data-close>Batal</button><button class="btn">Simpan</button></div>
 </form></dialog>
</td></tr>
@endforeach</table></div><div class="pg">{{ $users->links() }}</div></div>

{{-- ===================== ANGGOTA ===================== --}}
@else
<div class="ph"><div><h2>Anggota</h2><p class="sub">Kartu anggota dan batas peminjaman setiap akun anggota</p></div>
 @if($akunBebas->isEmpty())<button type="button" class="btn" disabled title="Buat akun berperan anggota dulu di menu Pengguna">+ Tambah anggota</button>
 @else<button type="button" class="btn" data-open="dlg-anggota-baru">+ Tambah anggota</button>@endif</div>
@if($akunBebas->isEmpty())<div class="flash" style="background:#fffbeb;border-color:#fde68a;color:#92400e">Semua akun berperan <b>anggota</b> sudah punya kartu. Untuk menambah anggota, buat akunnya lebih dulu di menu Pengguna (khusus admin).</div>@endif

@if($akunBebas->isNotEmpty())
<dialog id="dlg-anggota-baru" @if(old('user_id')) data-auto @endif>
<form method="post" action="{{ route('pengguna.anggota.store') }}" class="dlg">@csrf
 <div class="dlg-h"><h3>Tambah anggota</h3><button type="button" class="x" data-close>×</button></div>
 <div class="dlg-b"><div class="fgrid">
  <div class="full"><label>Akun pengguna</label><select name="user_id">@foreach($akunBebas as $a)<option value="{{ $a->id }}">{{ $a->nama }} ({{ $a->email }})</option>@endforeach</select></div>
  <div class="full"><div class="hint" style="margin:0;padding:10px 12px;background:#f3f4f8;border-radius:8px">Nomor kartu anggota (10 angka acak) dibuat otomatis setelah disimpan dan tidak bisa diinput manual.</div></div>
  <div><label>Limit pinjam (buku)</label><input type="number" name="limit_pinjam_buku" value="{{ old('limit_pinjam_buku', 3) }}" min="1"></div>
  <div><label>Jenis kelamin</label><select name="jenis_kelamin"><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></div>
  <div><label>No telepon</label><input name="no_telp" maxlength="13" value="{{ old('no_telp') }}"></div>
  <div class="full"><label>Alamat</label><textarea name="alamat" required>{{ old('alamat') }}</textarea></div>
 </div></div>
 <div class="dlg-f"><button type="button" class="btn sec" data-close>Batal</button><button class="btn">Simpan</button></div>
</form></dialog>
@endif

<div class="panel flush"><div class="tw"><table>
<tr><th>No kartu</th><th>Nama</th><th>L/P</th><th>Telepon</th><th>Limit</th><th>Alamat</th><th class="acts">Aksi</th></tr>
@foreach($members as $m)
<tr><td><b>{{ $m->no_kartu_member }}</b></td><td>{{ $m->user->nama }}<br><small>{{ $m->user->email }}</small></td><td>{{ $m->jenis_kelamin }}</td><td>{{ $m->no_telp ?? '—' }}</td>
<td><span class="badge info">{{ $m->limit_pinjam_buku }} buku</span></td><td style="max-width:260px">{{ \Illuminate\Support\Str::limit($m->alamat, 60) }}</td>
<td class="acts">
 <button type="button" class="btn sm sec" data-open="dlg-anggota-{{ $m->id }}">Ubah</button>
 <form method="post" action="{{ route('pengguna.anggota.destroy', $m) }}" onsubmit="return confirm('Hapus anggota ini?')">@csrf @method('DELETE')<button class="btn sm bad">Hapus</button></form>
 <dialog id="dlg-anggota-{{ $m->id }}">
 <form method="post" action="{{ route('pengguna.anggota.update', $m) }}" class="dlg">@csrf @method('PUT')
  <div class="dlg-h"><h3>Ubah anggota: {{ $m->user->nama }}</h3><button type="button" class="x" data-close>×</button></div>
  <div class="dlg-b"><div class="fgrid">
   <div><label>No kartu anggota</label><input value="{{ $m->no_kartu_member }}" readonly style="background:#f3f4f6"><div class="hint">Dibuat otomatis, tidak bisa diubah.</div></div>
   <div><label>Limit pinjam (buku)</label><input type="number" name="limit_pinjam_buku" value="{{ $m->limit_pinjam_buku }}" min="1"></div>
   <div><label>Jenis kelamin</label><select name="jenis_kelamin"><option value="L" @selected($m->jenis_kelamin=='L')>Laki-laki</option><option value="P" @selected($m->jenis_kelamin=='P')>Perempuan</option></select></div>
   <div><label>No telepon</label><input name="no_telp" value="{{ $m->no_telp }}" maxlength="13"></div>
   <div class="full"><label>Alamat</label><textarea name="alamat" required>{{ $m->alamat }}</textarea></div>
  </div></div>
  <div class="dlg-f"><button type="button" class="btn sec" data-close>Batal</button><button class="btn">Simpan</button></div>
 </form></dialog>
</td></tr>
@endforeach</table></div><div class="pg">{{ $members->links() }}</div></div>
@endif

@endsection
