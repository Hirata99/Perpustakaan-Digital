@extends('layouts.app')
@section('title', $c['judul'])
@section('content')
<h2>{{ $c['judul'] }}</h2><p class="sub">Admin · master data koleksi</p>
<div class="panel"><h3>Tambah {{ strtolower($c['judul']) }}</h3>
<form method="post" action="{{ route('master.store', $type) }}" class="row">@csrf
@foreach($c['fields'] as $name => [$label])<div><label>{{ $label }}</label><input name="{{ $name }}" required></div>@endforeach
<button>Simpan</button></form></div>
<div class="panel tw"><table><tr><th>ID</th>@foreach($c['fields'] as [$label])<th>{{ $label }}</th>@endforeach<th></th></tr>
@foreach($rows as $r)
<tr><td>{{ $r->id }}</td>@foreach($c['fields'] as $name => $f)<td>{{ $r->$name }}</td>@endforeach
<td><details><summary>Ubah</summary>
<form method="post" action="{{ route('master.update', [$type, $r->id]) }}">@csrf @method('PUT')
@foreach($c['fields'] as $name => [$label])<label>{{ $label }}</label><input name="{{ $name }}" value="{{ $r->$name }}">@endforeach
<p><button class="btn sm">Simpan</button></p></form>
<form method="post" action="{{ route('master.destroy', [$type, $r->id]) }}" onsubmit="return confirm('Hapus data ini?')">@csrf @method('DELETE')<button class="btn sm bad">Hapus</button></form>
</details></td></tr>
@endforeach</table><div class="pg">{{ $rows->links() }}</div></div>
@endsection
