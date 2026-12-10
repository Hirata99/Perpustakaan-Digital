@extends('layouts.app')
@section('title')Pengguna @endsection
@section('content')

{{-- ===================== PENGGUNA ===================== --}}
@if($tab === 'pengguna')
<div class="ph">
    <div>
        <h2>{{ $lihatArsip ? 'Arsip Pengguna' : 'Pengguna' }}</h2>
        <p class="sub">
            {{ $lihatArsip
                ? 'Daftar akun yang telah di-soft-delete dan dapat dipulihkan kembali.'
                : 'Akun yang bisa masuk ke aplikasi: admin, petugas, dan anggota' }}
        </p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        @if($lihatArsip)
            <a class="btn sec" href="{{ route('pengguna', ['tab' => 'pengguna']) }}">← Kembali ke aktif</a>
        @else
           <a class="btn sec" href="{{ route('pengguna', ['tab' => 'pengguna', 'arsip' => 1]) }}">
                <i class="bi bi-archive" aria-hidden="true"></i>
                <span>Arsip</span>
                @if(($jumlahArsip ?? 0) > 0)
                    <span>({{ $jumlahArsip }})</span>
                @endif
            </a>
            <button type="button" class="btn" data-open="dlg-user-baru">+ Tambah pengguna</button>
        @endif
    </div>
</div>

@unless($lihatArsip)
<dialog id="dlg-user-baru" class="sm" @if(old('_form') === 'baru') data-auto @endif>
    <form method="post" action="{{ route('pengguna.user.store') }}" class="dlg">@csrf
        <input type="hidden" name="_form" value="baru">
        <div class="dlg-h">
            <h3>Tambah pengguna</h3><button type="button" class="x" data-close>×</button>
        </div>
        <div class="dlg-b">
            @if(old('_form') === 'baru' && $errors->has('role_id'))
                <div class="flash err" style="margin-bottom:14px">{{ $errors->first('role_id') }}</div>
            @endif
            <div class="fgrid" style="grid-template-columns:1fr">
                <div><label>Nama</label><input name="nama" value="{{ old('nama') }}" required></div>
                <div><label>Email</label><input type="email" name="email" value="{{ old('email') }}" required></div>
                <div><label>Password</label><input type="password" name="password" required>
                    <div class="hint">Minimal 6 karakter.</div>
                </div>
                <div>
                    <label>Role</label>
                    <select name="role_id">
                        @foreach($roles as $r)
                            <option value="{{ $r->id }}" @selected(old('role_id', $petugasRoleId ?? null) == $r->id)>{{ $r->role }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label>Status</label>
                    <select name="status">
                        <option value="active" @selected(old('status', 'active') === 'active')>active</option>
                        <option value="inactive" @selected(old('status') === 'inactive')>inactive</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="dlg-f"><button type="button" class="btn sec" data-close>Batal</button><button class="btn">Simpan</button></div>
    </form>
</dialog>
@endunless

<div class="panel flush">
    <div class="tw">
        @if($lihatArsip)
            <table>
                <tr>
                    <th>Nama</th>
                    <th>Role</th>
                    <th>Dihapus pada</th>
                    <th class="acts">Aksi</th>
                </tr>
                @forelse($users as $t)
                <tr>
                    <td><b>{{ $t->nama }}</b><br><small>{{ $t->email }}</small></td>
                    <td><span class="badge">{{ $t->role?->role ?? '—' }}</span></td>
                    <td>{{ $t->deleted_at?->format('d M Y H:i') ?? '—' }}</td>
                    <td class="acts">
                        <form method="post" action="{{ route('pengguna.user.restore', $t->id) }}"
                              class="js-konfirm-pulihkan"
                              data-nama="{{ $t->nama }}"
                              data-email="{{ $t->email }}"
                              style="display:inline">@csrf
                            <button type="submit" class="btn sm sec">Pulihkan</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="4"><div class="empty">Tidak ada pengguna di arsip.</div></td></tr>
                @endforelse
            </table>
        @else
            <table>
                <tr>
                    <th>Nama</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Login terakhir</th>
                    <th class="acts">Aksi</th>
                </tr>
                @forelse($users as $x)
                <tr>
                    <td><b>{{ $x->nama }}</b><br><small>{{ $x->email }}</small></td>
                    <td><span class="badge info">{{ $x->role?->role ?? '—' }}</span></td>
                    <td><span class="badge {{ $x->status === 'active' ? 'ok' : 'bad' }}">{{ $x->status === 'active' ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td>{{ $x->last_login?->format('d M Y H:i') ?? '—' }}</td>
                    <td class="acts">
                        <button type="button" class="btn sm sec" data-open="dlg-user-{{ $x->id }}">Ubah</button>
                        <form method="post" action="{{ route('pengguna.user.destroy', $x) }}"
                              class="js-konfirm-hapus"
                              data-nama="{{ $x->nama }}"
                              data-email="{{ $x->email }}"
                              style="display:inline">@csrf @method('DELETE')
                            <button type="submit" class="btn sm bad">Hapus</button>
                        </form>
                        <dialog id="dlg-user-{{ $x->id }}" class="sm">
                            <form method="post" action="{{ route('pengguna.user.update', $x) }}" class="dlg js-konfirm-ubah" data-nama="{{ $x->nama }}">@csrf @method('PUT')
                                <div class="dlg-h">
                                    <h3>Ubah pengguna</h3><button type="button" class="x" data-close>×</button>
                                </div>
                                <div class="dlg-b">
                                    <div class="fgrid" style="grid-template-columns:1fr">
                                        <div><label>Nama</label><input name="nama" value="{{ $x->nama }}" required></div>
                                        <div><label>Email</label><input type="email" name="email" value="{{ $x->email }}" required></div>
                                        <div><label>Password baru</label><input type="password" name="password">
                                            <div class="hint">Kosongkan bila tidak diubah.</div>
                                        </div>
                                        <div>
                                            <label>Role</label>
                                            <select name="role_id">
                                                @if($x->role?->role === 'admin')
                                                    <option value="{{ $x->role_id }}" selected>{{ $x->role->role }}</option>
                                                @endif
                                                @foreach($roles as $r)
                                                    <option value="{{ $r->id }}" @selected($r->id == $x->role_id)>{{ $r->role }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label>Status</label>
                                            <select name="status">
                                                <option value="active" @selected($x->status === 'active')>active</option>
                                                <option value="inactive" @selected($x->status === 'inactive')>inactive</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="dlg-f"><button type="button" class="btn sec" data-close>Batal</button><button class="btn">Simpan</button></div>
                            </form>
                        </dialog>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5"><div class="empty">Belum ada data pengguna.</div></td></tr>
                @endforelse
            </table>
        @endif
    </div>
    <div class="pg">{{ $users->links() }}</div>
</div>

@if(isset($trashedUsers) && $trashedUsers->isNotEmpty())
<div class="panel flush" style="margin-top:20px">
    <div class="panel-h">
        <h3>Pengguna terhapus (arsip)</h3>
    </div>
    <div class="tw">
        <table>
            <tr>
                <th>Nama</th>
                <th>Role</th>
                <th>Dihapus pada</th>
                <th class="acts">Aksi</th>
            </tr>
            @foreach($trashedUsers as $t)
            <tr>
                <td><b>{{ $t->nama }}</b><br><small>{{ $t->email }}</small></td>
                <td><span class="badge">{{ $t->role?->role ?? '—' }}</span></td>
                <td>{{ $t->deleted_at?->format('d M Y H:i') ?? '—' }}</td>
                <td class="acts">
                    <form method="post" action="{{ route('pengguna.user.restore', $t->id) }}"
                          class="js-konfirm-pulihkan"
                          data-nama="{{ $t->nama }}"
                          data-email="{{ $t->email }}"
                          style="display:inline">@csrf
                        <button type="submit" class="btn sm sec">Pulihkan</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </table>
    </div>
</div>
@endif

{{-- ===================== ANGGOTA ===================== --}}
@else
<div class="ph">
    <div>
        <h2>Anggota</h2>
        <p class="sub">Kartu anggota dan batas peminjaman setiap akun anggota</p>
    </div>
    @if($akunBebas->isEmpty())
        <button type="button" class="btn" disabled title="Buat akun berperan anggota dulu di menu Pengguna">+ Tambah anggota</button>
    @else
        <button type="button" class="btn" data-open="dlg-anggota-baru">+ Tambah anggota</button>
    @endif
</div>

@if($akunBebas->isEmpty())
    <div class="flash" style="background:#fffbeb;border-color:#fde68a;color:#92400e">Semua akun berperan <b>anggota</b> sudah punya kartu. Untuk menambah anggota, buat akunnya lebih dulu di menu Pengguna (khusus admin).</div>
@endif

@if($akunBebas->isNotEmpty())
<dialog id="dlg-anggota-baru" @if(old('user_id')) data-auto @endif>
    <form method="post" action="{{ route('pengguna.anggota.store') }}" class="dlg">@csrf
        <div class="dlg-h">
            <h3>Tambah anggota</h3><button type="button" class="x" data-close>×</button>
        </div>
        <div class="dlg-b">
            <div class="fgrid">
                <div class="full">
                    <label>Akun pengguna</label>
                    <select name="user_id">
                        @foreach($akunBebas as $a)
                            <option value="{{ $a->id }}">{{ $a->nama }} ({{ $a->email }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="full">
                    <div class="hint" style="margin:0;padding:10px 12px;background:#f3f4f8;border-radius:8px">Nomor kartu anggota (10 angka acak) dibuat otomatis setelah disimpan dan tidak bisa diinput manual.</div>
                </div>
                <div><label>Limit pinjam (buku)</label><input type="number" name="limit_pinjam_buku" value="{{ old('limit_pinjam_buku', 3) }}" min="1"></div>
                <div>
                    <label>Jenis kelamin</label>
                    <select name="jenis_kelamin">
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </select>
                </div>
                <div><label>No telepon</label><input name="no_telp" maxlength="13" value="{{ old('no_telp') }}"></div>
                <div class="full"><label>Alamat</label><textarea name="alamat" required>{{ old('alamat') }}</textarea></div>
            </div>
        </div>
        <div class="dlg-f"><button type="button" class="btn sec" data-close>Batal</button><button class="btn">Simpan</button></div>
    </form>
</dialog>
@endif

<div class="panel flush">
    <div class="tw">
        <table>
            <tr>
                <th>No kartu</th>
                <th>Nama</th>
                <th>L/P</th>
                <th>Telepon</th>
                <th>Limit</th>
                <th>Alamat</th>
                <th class="acts">Aksi</th>
            </tr>
            @foreach($members as $m)
            <tr>
                <td><b>{{ $m->no_kartu_member }}</b></td>
                <td>{{ $m->user?->nama ?? 'Akun terhapus' }}<br><small>{{ $m->user?->email ?? '—' }}</small></td>
                <td>{{ $m->jenis_kelamin }}</td>
                <td>{{ $m->no_telp ?? '—' }}</td>
                <td><span class="badge info">{{ $m->limit_pinjam_buku }} buku</span></td>
                <td style="max-width:260px">{{ \Illuminate\Support\Str::limit($m->alamat, 60) }}</td>
                <td class="acts">
                    <button type="button" class="btn sm sec" data-open="dlg-anggota-{{ $m->id }}">Ubah</button>
                    <form method="post" action="{{ route('pengguna.anggota.destroy', $m) }}" onsubmit="return confirm('Hapus anggota ini?')">@csrf @method('DELETE')<button type="submit" class="btn sm bad">Hapus</button></form>
                    <dialog id="dlg-anggota-{{ $m->id }}">
                        <form method="post" action="{{ route('pengguna.anggota.update', $m) }}" class="dlg">@csrf @method('PUT')
                            <div class="dlg-h">
                                <h3>Ubah anggota: {{ $m->user?->nama ?? '—' }}</h3><button type="button" class="x" data-close>×</button>
                            </div>
                            <div class="dlg-b">
                                <div class="fgrid">
                                    <div><label>No kartu anggota</label><input value="{{ $m->no_kartu_member }}" readonly style="background:#f3f4f6">
                                        <div class="hint">Dibuat otomatis, tidak bisa diubah.</div>
                                    </div>
                                    <div><label>Limit pinjam (buku)</label><input type="number" name="limit_pinjam_buku" value="{{ $m->limit_pinjam_buku }}" min="1"></div>
                                    <div>
                                        <label>Jenis kelamin</label>
                                        <select name="jenis_kelamin">
                                            <option value="L" @selected($m->jenis_kelamin === 'L')>Laki-laki</option>
                                            <option value="P" @selected($m->jenis_kelamin === 'P')>Perempuan</option>
                                        </select>
                                    </div>
                                    <div><label>No telepon</label><input name="no_telp" value="{{ $m->no_telp }}" maxlength="13"></div>
                                    <div class="full"><label>Alamat</label><textarea name="alamat" required>{{ $m->alamat }}</textarea></div>
                                </div>
                            </div>
                            <div class="dlg-f"><button type="button" class="btn sec" data-close>Batal</button><button class="btn">Simpan</button></div>
                        </form>
                    </dialog>
                </td>
            </tr>
            @endforeach
        </table>
    </div>
    <div class="pg">{{ $members->links() }}</div>
</div>
@endif

@endsection

@push('scripts')
<script>
document.addEventListener('submit', function (e) {
  var formHapus = e.target.closest('form.js-konfirm-hapus');
  if (formHapus && !formHapus.dataset.confirmed) {
    e.preventDefault();
    var namaHapus = formHapus.dataset.nama || 'pengguna ini';
    var emailHapus = formHapus.dataset.email || '';
    window.konfirmasi({
      judul: 'Hapus pengguna',
      baris: [
        'Pengguna berikut akan dihapus:',
        '',
        namaHapus + (emailHapus ? ' (' + emailHapus + ')' : '')
      ],
      catatan: 'Data pengguna akan di-soft-delete (arsip) dan bisa dipulihkan kembali.',
      ya: 'Ya, hapus',
      bahaya: true
    }, function () {
      formHapus.dataset.confirmed = '1';
      formHapus.requestSubmit();
    });
    return;
  }

  var formPulihkan = e.target.closest('form.js-konfirm-pulihkan');
  if (formPulihkan && !formPulihkan.dataset.confirmed) {
    e.preventDefault();
    var namaPulih = formPulihkan.dataset.nama || 'pengguna ini';
    var emailPulih = formPulihkan.dataset.email || '';
    window.konfirmasi({
      judul: 'Pulihkan pengguna',
      baris: [
        'Akun berikut akan dipulihkan ke daftar pengguna:',
        '',
        namaPulih + (emailPulih ? ' (' + emailPulih + ')' : '')
      ],
      ya: 'Pulihkan',
      bahaya: false
    }, function () {
      formPulihkan.dataset.confirmed = '1';
      formPulihkan.requestSubmit();
    });
    return;
  }

  var formUbah = e.target.closest('form.js-konfirm-ubah');
  if (formUbah && !formUbah.dataset.confirmed) {
    e.preventDefault();
    var namaUser = formUbah.dataset.nama || 'pengguna';
    window.konfirmasi({
      judul: 'Simpan perubahan pengguna',
      baris: [
        'Simpan perubahan data untuk "' + namaUser + '"?'
      ],
      ya: 'Simpan',
      bahaya: false
    }, function () {
      formUbah.dataset.confirmed = '1';
      formUbah.requestSubmit();
    });
  }
});
</script>
@endpush