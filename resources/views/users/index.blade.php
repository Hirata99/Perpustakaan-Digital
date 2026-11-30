@extends('layouts.app')
@section('title', 'Pengguna')
@section('content')
<h2>Pengguna</h2><p class="sub">Admin · tabel users &amp; roles</p>
<div class="panel"><h3>Tambah pengguna</h3>
<form method="post" action="{{ route('users.store') }}" class="row">@csrf
  <div><label>Nama</label><input name="nama" required></div>
  <div><label>Email</label><input type="email" name="email" required></div>
  <div><label>Password</label><input type="password" name="password" required></div>
  <div><label>Role</label><select name="role_id">@foreach($roles as $r)<option value="{{ $r->id }}">{{ $r->role }}</option>@endforeach</select></div>
  <div><label>Status</label><select name="status"><option>active</option><option>inactive</option></select></div>
  <button>Simpan</button>
</form></div>
<div class="panel tw"><table><tr><th>ID</th><th>Nama</th><th>Email</th><th>Role</th><th>Status</th><th>Login terakhir</th><th></th></tr>
@foreach($users as $x)
<tr><td>{{ $x->id }}</td><td>{{ $x->nama }}</td><td>{{ $x->email }}</td><td>{{ $x->role->role }}</td>
<td><span class="badge {{ $x->status === 'active' ? 'ok' : 'bad' }}">{{ $x->status }}</span></td><td>{{ $x->last_login?->format('d M Y H:i') ?? '—' }}</td>
<td><details><summary>Ubah</summary>
<form method="post" action="{{ route('users.update', $x) }}">@csrf @method('PUT')
 <label>Nama</label><input name="nama" value="{{ $x->nama }}"><label>Email</label><input name="email" value="{{ $x->email }}">
 <label>Password baru (kosongkan bila tidak diubah)</label><input type="password" name="password">
 <label>Role</label><select name="role_id">@foreach($roles as $r)<option value="{{ $r->id }}" @selected($r->id == $x->role_id)>{{ $r->role }}</option>@endforeach</select>
 <label>Status</label><select name="status"><option @selected($x->status=='active')>active</option><option @selected($x->status=='inactive')>inactive</option></select>
 <p><button class="btn sm">Simpan</button></p></form>
<form method="post" action="{{ route('users.destroy', $x) }}" onsubmit="return confirm('Hapus pengguna ini?')">@csrf @method('DELETE')<button class="btn sm bad">Hapus</button></form>
</details></td></tr>
@endforeach</table><div class="pg">{{ $users->links() }}</div></div>
@endsection
