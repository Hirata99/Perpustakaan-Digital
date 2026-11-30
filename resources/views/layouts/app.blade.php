<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Perpustakaan Digital')</title>
<style>
:root{--bg:#f5f6fa;--card:#fff;--ink:#1f2430;--mut:#6b7280;--line:#e5e7eb;--pri:#2f5bea;--ok:#16a34a;--warn:#d97706;--bad:#dc2626}
*{box-sizing:border-box}body{margin:0;font:14px/1.5 system-ui,sans-serif;background:var(--bg);color:var(--ink);display:flex;min-height:100vh}
aside{width:220px;background:#111827;color:#d1d5db;padding:16px 12px;flex-shrink:0}
aside h1{font-size:16px;color:#fff;margin:0 0 14px}aside h4{font-size:11px;text-transform:uppercase;color:#6b7280;margin:14px 0 4px}
aside a{display:block;color:#d1d5db;text-decoration:none;padding:6px 8px;border-radius:6px}aside a:hover,aside a.on{background:#1f2937;color:#fff}
main{flex:1;padding:22px;min-width:0}
.top{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px}
h2{margin:0 0 4px;font-size:20px}h3{margin:0 0 10px;font-size:15px}.sub{color:var(--mut);margin:0 0 14px}
.panel{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:16px;margin-bottom:16px}
.grid{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(200px,1fr))}
.stat{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:14px}.stat b{display:block;font-size:22px}
label{display:block;font-size:12px;color:var(--mut);margin-bottom:3px}
input,select,textarea{width:100%;padding:8px 10px;border:1px solid var(--line);border-radius:6px;font:inherit;background:#fff}
textarea{min-height:70px}select[multiple]{min-height:110px}
button,.btn{display:inline-block;padding:8px 14px;border:0;border-radius:6px;background:var(--pri);color:#fff;font:inherit;cursor:pointer;text-decoration:none}
.btn.sec{background:#e5e7eb;color:var(--ink)}.btn.bad{background:var(--bad)}.btn.sm{padding:4px 9px;font-size:12px}
table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:8px 10px;border-bottom:1px solid var(--line);vertical-align:top}
th{font-size:12px;color:var(--mut);text-transform:uppercase}.tw{overflow-x:auto}
.badge{display:inline-block;padding:2px 8px;border-radius:99px;font-size:12px;background:#e5e7eb}
.badge.ok{background:#dcfce7;color:#166534}.badge.warn{background:#fef3c7;color:#92400e}.badge.bad{background:#fee2e2;color:#991b1b}
.flash{padding:10px 14px;border-radius:8px;margin-bottom:14px}.flash.ok{background:#dcfce7;color:#166534}.flash.err{background:#fee2e2;color:#991b1b}
.row{display:flex;gap:8px;align-items:end;flex-wrap:wrap}.row>div{flex:1;min-width:140px}
details summary{cursor:pointer;color:var(--pri)}details form{margin-top:8px;padding:10px;background:#f9fafb;border-radius:8px}
.cards{display:grid;gap:14px;grid-template-columns:repeat(auto-fill,minmax(190px,1fr))}
.book{background:var(--card);border:1px solid var(--line);border-radius:10px;overflow:hidden;text-decoration:none;color:inherit;display:block}
.book .cv{height:150px;background:#e5e7eb;display:flex;align-items:center;justify-content:center;font-size:38px}.book .cv img{width:100%;height:100%;object-fit:cover}
.book div.b{padding:10px}.pg{margin-top:12px}.pagination{display:flex;gap:4px;list-style:none;padding:0;margin:0;flex-wrap:wrap}.pagination .page-link,.pagination span.page-link{display:block;padding:5px 10px;border:1px solid var(--line);border-radius:6px;background:#fff;color:var(--ink);text-decoration:none}.pagination .active .page-link{background:var(--pri);color:#fff;border-color:var(--pri)}.pagination .disabled .page-link{color:#9ca3af}
@media(max-width:760px){body{flex-direction:column}aside{width:auto}}
</style>
</head>
<body>
@php($u = auth()->user())
<aside>
  <h1>📚 Perpustakaan</h1>
  @if($u->hasRole('admin','petugas'))
    <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'on' : '' }}">Dashboard</a>
    <h4>Pengguna</h4>
    @if($u->hasRole('admin'))<a href="{{ route('users.index') }}">Pengguna</a>@endif
    <a href="{{ route('members.index') }}">Anggota</a>
    <h4>Koleksi</h4>
    <a href="{{ route('books.index') }}">Buku</a>
    @if($u->hasRole('admin'))
      <a href="{{ route('master.index','authors') }}">Penulis</a>
      <a href="{{ route('master.index','publishers') }}">Penerbit</a>
      <a href="{{ route('master.index','categories') }}">Kategori</a>
      <a href="{{ route('master.index','rak') }}">Rak</a>
    @endif
    <a href="{{ route('eksemplar.index') }}">Eksemplar</a>
    <a href="{{ route('ebooks.index') }}">E-book</a>
    <h4>Transaksi</h4>
    <a href="{{ route('peminjaman.index') }}">Peminjaman</a>
    <a href="{{ route('pengembalian.index') }}">Pengembalian</a>
    <a href="{{ route('denda.index') }}">Denda</a>
    <h4>Katalog</h4>
    <a href="{{ route('katalog.index') }}">Lihat katalog</a>
  @else
    <a href="{{ route('katalog.index') }}">Katalog buku</a>
    <a href="{{ route('profil.index') }}">Profil &amp; riwayat</a>
  @endif
</aside>
<main>
  <div class="top">
    <div><b>{{ $u->nama }}</b> <span class="badge">{{ $u->role->role }}</span></div>
    <form method="post" action="{{ route('logout') }}">@csrf<button class="sec btn sm">Keluar</button></form>
  </div>
  @if(session('ok'))<div class="flash ok">{{ session('ok') }}</div>@endif
  @if($errors->any())<div class="flash err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
  @yield('content')
</main>
</body>
</html>
