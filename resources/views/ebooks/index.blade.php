@extends('layouts.app')
@section('title', 'E-book')
@section('content')
<h2>E-book</h2><p class="sub">Admin/Petugas · tabel ebooks (pdf, epub, mobi)</p>
<div class="panel"><h3>Unggah e-book</h3>
<form method="post" enctype="multipart/form-data" action="{{ route('ebooks.store') }}" class="row">@csrf
 <div><label>Buku induk</label><select name="id_buku">@foreach($books as $b)<option value="{{ $b->id }}">{{ $b->judul }}</option>@endforeach</select></div>
 <div><label>File (maks 50 MB)</label><input type="file" name="file" accept=".pdf,.epub,.mobi" required></div>
 <button>Unggah</button></form></div>
<div class="panel tw"><table><tr><th>Buku</th><th>Format</th><th>Ukuran</th><th>Diunggah</th><th></th></tr>
@foreach($rows as $e)
<tr><td>{{ $e->buku->judul }}</td><td>{{ strtoupper($e->format_file) }}</td><td>{{ $e->ukuran_file }} MB</td><td>{{ \Illuminate\Support\Carbon::parse($e->created_at)->format('d M Y') }}</td>
<td><a class="btn sm sec" href="{{ route('ebooks.download', $e) }}">Unduh</a>
<form method="post" action="{{ route('ebooks.destroy', $e) }}" style="display:inline" onsubmit="return confirm('Hapus e-book?')">@csrf @method('DELETE')<button class="btn sm bad">Hapus</button></form></td></tr>
@endforeach</table><div class="pg">{{ $rows->links() }}</div></div>
@endsection
