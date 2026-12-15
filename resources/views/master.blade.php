@extends('layouts.app')
@section('title')
    {{ $c['judul'] }}
@endsection
@section('content')
    @php($pertama = array_key_first($c['fields']))
    <div class="ph">
        <div>
            <h2>{{ $c['judul'] }}</h2>
            <p class="sub">{{ $c['ket'] }}</p>
        </div>
        <button type="button" class="btn" data-open="dlg-baru">+ Tambah {{ strtolower($c['judul']) }}</button>
    </div>

    <dialog id="dlg-baru" class="sm" @if (old($pertama)) data-auto @endif>
        <form method="post" action="{{ route('master.store', $tab) }}" class="dlg">@csrf
            <div class="dlg-h">
                <h3>Tambah {{ strtolower($c['judul']) }}</h3><button type="button" class="x" data-close>×</button>
            </div>
            <div class="dlg-b">
                <div class="fgrid" style="grid-template-columns:1fr">
                    @foreach ($c['fields'] as $name => $label)
                        <div><label>{{ $label }}</label><input name="{{ $name }}" value="{{ old($name) }}"
                                {{ $name === 'deskripsi_lokasi' ? '' : 'required' }}></div>
                    @endforeach
                </div>
            </div>
            <div class="dlg-f"><button type="button" class="btn sec" data-close>Batal</button><button
                    class="btn">Simpan</button></div>
        </form>
    </dialog>

    <div class="panel flush">
        @if ($rows->isEmpty())
            <div class="empty">Belum ada data {{ strtolower($c['judul']) }}.</div>
        @else
            <div class="tw">
                <table>
                    <tr>
                        <th style="width:70px">ID</th>
                        @foreach ($c['fields'] as $label)
                            <th>{{ $label }}</th>
                        @endforeach
                        <th class="acts">
                            Aksi</th>
                    </tr>
                    @foreach ($rows as $r)
                        <tr>
                            <td class="muted">{{ $r->id }}</td>
                            @foreach ($c['fields'] as $name => $label)
                                <td>{!! $loop->first ? '<b>' . e($r->$name) . '</b>' : e($r->$name ?: '—') !!}</td>
                            @endforeach
                            <td class="acts">
                                <button type="button" class="btn sm sec" data-open="dlg-{{ $r->id }}">Ubah</button>
                                <form method="post" action="{{ route('master.destroy', [$tab, $r->id]) }}"
                                    onsubmit="return confirm('Hapus data ini?')">@csrf @method('DELETE')<button
                                        class="btn sm bad">Hapus</button></form>
                                <dialog id="dlg-{{ $r->id }}" class="sm">
                                    <form method="post" action="{{ route('master.update', [$tab, $r->id]) }}"
                                        class="dlg">@csrf @method('PUT')
                                        <div class="dlg-h">
                                            <h3>Ubah {{ strtolower($c['judul']) }}</h3><button type="button"
                                                class="x" data-close>×</button>
                                        </div>
                                        <div class="dlg-b">
                                            <div class="fgrid" style="grid-template-columns:1fr">
                                                @foreach ($c['fields'] as $name => $label)
                                                    <div><label>{{ $label }}</label><input
                                                            name="{{ $name }}" value="{{ $r->$name }}"></div>
                                                @endforeach
                                            </div>
                                        </div>
                                        <div class="dlg-f"><button type="button" class="btn sec"
                                                data-close>Batal</button><button class="btn">Simpan</button></div>
                                    </form>
                                </dialog>
                            </td>
                        </tr>
                    @endforeach
                </table>
            </div>
        @endif
        <div class="pg">{{ $rows->links() }}</div>
    </div>
@endsection
