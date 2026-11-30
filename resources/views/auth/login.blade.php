<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk · Perpustakaan Digital</title>
<style>
body{margin:0;font:14px/1.5 system-ui,sans-serif;background:#f5f6fa;display:grid;place-items:center;min-height:100vh}
.box{background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:26px;width:340px}
h2{margin:0 0 4px}p{color:#6b7280;margin:0 0 16px}label{display:block;font-size:12px;color:#6b7280;margin:10px 0 3px}
input{width:100%;padding:9px 10px;border:1px solid #e5e7eb;border-radius:6px;font:inherit;box-sizing:border-box}
button{margin-top:16px;width:100%;padding:10px;border:0;border-radius:6px;background:#2f5bea;color:#fff;font:inherit;cursor:pointer}
.err{background:#fee2e2;color:#991b1b;padding:8px 10px;border-radius:6px;margin-bottom:10px}
</style></head><body>
<form class="box" method="post" action="{{ route('login') }}">
  @csrf
  <h2>📚 Perpustakaan Digital</h2><p>Masuk sebagai admin, petugas, atau anggota</p>
  @error('email')<div class="err">{{ $message }}</div>@enderror
  <label>Email</label><input type="email" name="email" value="{{ old('email') }}" required autofocus>
  <label>Password</label><input type="password" name="password" required>
  <button>Masuk</button>
</form></body></html>
