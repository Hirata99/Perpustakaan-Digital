<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk · Perpustakaan Digital</title>
<style>
*{box-sizing:border-box}
body{margin:0;font:14px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:linear-gradient(135deg,#eef2ff,#f3f4f8 55%);display:grid;place-items:center;min-height:100vh;padding:20px;color:#1e2433}
.box{background:#fff;border:1px solid #e6e8ee;border-radius:16px;padding:32px;width:min(400px,100%);box-shadow:0 16px 48px rgba(16,24,40,.1)}
.logo{font-size:34px;margin-bottom:6px}h2{margin:0 0 4px;font-size:21px}p{color:#6b7280;margin:0 0 22px}
label{display:block;font-size:12px;font-weight:600;color:#4b5563;margin:14px 0 5px}
input{width:100%;padding:10px 12px;border:1px solid #d5d9e2;border-radius:8px;font:inherit}
input:focus{outline:2px solid #c7d2fe;border-color:#3b5bdb}
button{margin-top:22px;width:100%;padding:11px;border:0;border-radius:8px;background:#3b5bdb;color:#fff;font:inherit;font-weight:600;cursor:pointer}
button:hover{background:#304cb8}
.err{background:#fef2f2;color:#991b1b;border:1px solid #fecaca;padding:9px 12px;border-radius:8px;margin-bottom:6px}
</style></head><body>
<form class="box" method="post" action="{{ route('login') }}">
  @csrf
  <div class="logo">📚</div><h2>Perpustakaan Digital</h2><p>Masuk untuk melanjutkan</p>
  @error('email')<div class="err">{{ $message }}</div>@enderror
  <label>Email</label><input type="email" name="email" value="{{ old('email') }}" required autofocus>
  <label>Password</label><input type="password" name="password" required>
  <button>Masuk</button>
</form></body></html>
