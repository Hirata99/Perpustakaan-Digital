@extends('layouts.app')
@section('title')Pengguna @endsection
@section('content')

@php
    $isArsip = !empty($lihatArsip);
    $bukaModalBaru = $errors->any() && (old('_form') === 'baru' || !old('_form'));
@endphp

@push('styles')
<style>
.swal2-container {
  z-index: 2147483647 !important;
}
#dlg-user-baru .field-err,
.dlg .field-err {
  color: #dc2626 !important;
  font-size: 12px !important;
  font-weight: 500;
  margin-top: 4px;
  display: block;
}
.req-star {
  color: #dc2626 !important;
  font-weight: 700;
  margin-left: 2px;
}
</style>
@endpush

{{-- ===================== PENGGUNA ===================== --}}
<div class="ph">
    <div>
        <h2>{{ $isArsip ? 'Arsip Pengguna' : 'Pengguna' }}</h2>
        <p class="sub">
            {{ $isArsip
                ? 'Daftar akun petugas dan anggota yang telah di-soft-delete dan dapat dipulihkan kembali.'
                : 'Akun yang dikelola di halaman ini: petugas dan anggota' }}
        </p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        @if($isArsip)
            <a class="btn sec" href="{{ route('pengguna') }}">← Kembali ke aktif</a>
        @else
            <a class="btn sec" href="{{ route('pengguna', ['arsip' => 1]) }}">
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

@unless($isArsip)
<dialog id="dlg-user-baru" class="sm" @if($bukaModalBaru) data-auto @endif>
    <form method="post" action="{{ route('pengguna.user.store') }}" class="dlg js-konfirm-tambah-user" novalidate>@csrf
        <input type="hidden" name="_form" value="baru">
        <div class="dlg-h">
            <h3>Tambah pengguna</h3><button type="button" class="x" data-close>×</button>
        </div>
        <div class="dlg-b">
            <div class="fgrid" style="grid-template-columns:1fr">
                <div>
                    <label>Nama <span class="req-star" style="color:#dc2626 !important">*</span></label>
                    <input name="nama" value="{{ old('nama') }}">
                    @error('nama')
                        <div class="field-err" style="color:#dc2626 !important;font-size:12px !important;font-weight:500;margin-top:4px;display:block">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label>Email <span class="req-star" style="color:#dc2626 !important">*</span></label>
                    <input type="email" name="email" value="{{ old('email') }}">
                    @error('email')
                        <div class="field-err" style="color:#dc2626 !important;font-size:12px !important;font-weight:500;margin-top:4px;display:block">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label>Password <span class="req-star" style="color:#dc2626 !important">*</span></label>
                    <input type="password" name="password">
                    <div class="hint">Minimal 6 karakter.</div>
                    @error('password')
                        <div class="field-err" style="color:#dc2626 !important;font-size:12px !important;font-weight:500;margin-top:4px;display:block">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label>Role <span class="req-star" style="color:#dc2626 !important">*</span></label>
                    <select id="baru-role-id" name="role_id">
                        @foreach($roles as $r)
                            <option value="{{ $r->id }}" data-role="{{ $r->role }}" @selected(old('role_id', $petugasRoleId ?? null) == $r->id)>{{ $r->role }}</option>
                        @endforeach
                    </select>
                    @error('role_id')
                        <div class="field-err" style="color:#dc2626 !important;font-size:12px !important;font-weight:500;margin-top:4px;display:block">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label>Status <span class="req-star" style="color:#dc2626 !important">*</span></label>
                    <select name="status">
                        <option value="active" @selected(old('status', 'active') === 'active')>active</option>
                        <option value="inactive" @selected(old('status') === 'inactive')>inactive</option>
                    </select>
                    @error('status')
                        <div class="field-err" style="color:#dc2626 !important;font-size:12px !important;font-weight:500;margin-top:4px;display:block">{{ $message }}</div>
                    @enderror
                </div>

                <div id="wrap-field-anggota" style="display:none;border-top:1px solid #e5e7eb;padding-top:12px;margin-top:4px">
                    <div class="hint" style="margin:0 0 10px;padding:10px 12px;background:#f3f4f8;border-radius:8px">
                        Nomor anggota 10 angka acak dibuat otomatis oleh sistem saat disimpan.
                    </div>
                    <div class="fgrid">
                        <div>
                            <label>Limit pinjam (buku) <span class="req-star" style="color:#dc2626 !important">*</span></label>
                            <input type="number" name="limit_pinjam_buku" value="{{ old('limit_pinjam_buku', 3) }}" min="1">
                            @error('limit_pinjam_buku')
                                <div class="field-err" style="color:#dc2626 !important;font-size:12px !important;font-weight:500;margin-top:4px;display:block">{{ $message }}</div>
                            @enderror
                        </div>
                        <div>
                            <label>Jenis kelamin</label>
                            <select name="jenis_kelamin">
                                <option value="L" @selected(old('jenis_kelamin', 'L') === 'L')>Laki-laki</option>
                                <option value="P" @selected(old('jenis_kelamin') === 'P')>Perempuan</option>
                            </select>
                            @error('jenis_kelamin')
                                <div class="field-err" style="color:#dc2626 !important;font-size:12px !important;font-weight:500;margin-top:4px;display:block">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="full">
                            <label>No telepon</label>
                            <input name="no_telp" maxlength="13" value="{{ old('no_telp') }}">
                            @error('no_telp')
                                <div class="field-err" style="color:#dc2626 !important;font-size:12px !important;font-weight:500;margin-top:4px;display:block">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="full">
                            <label>Alamat <span class="req-star" style="color:#dc2626 !important">*</span></label>
                            <textarea name="alamat">{{ old('alamat') }}</textarea>
                            @error('alamat')
                                <div class="field-err" style="color:#dc2626 !important;font-size:12px !important;font-weight:500;margin-top:4px;display:block">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="dlg-f"><button type="button" class="btn sec" data-close>Batal</button><button type="submit" class="btn">Simpan</button></div>
    </form>
</dialog>
@endunless

<div class="panel flush">
    <div class="tw">
        @if($isArsip)
            <table>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Role</th>
                        <th>Dihapus pada</th>
                        <th class="acts">Aksi</th>
                    </tr>
                </thead>
                <tbody>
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
                </tbody>
            </table>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Nomor anggota</th>
                        <th>Login terakhir</th>
                        <th class="acts">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $x)
                    <tr>
                        <td><b>{{ $x->nama }}</b><br><small>{{ $x->email }}</small></td>
                        <td><span class="badge info">{{ $x->role?->role ?? '—' }}</span></td>
                        <td><span class="badge {{ $x->status === 'active' ? 'ok' : 'bad' }}">{{ $x->status === 'active' ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td>{{ $x->member?->no_kartu_member ?? '—' }}</td>
                        <td>{{ $x->last_login?->format('d M Y H:i') ?? '—' }}</td>
                        <td class="acts">
                            <button type="button" class="btn sm sec" data-open="dlg-user-{{ $x->id }}" title="Ubah Pengguna" aria-label="Ubah Pengguna">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form method="post" action="{{ route('pengguna.user.destroy', $x) }}"
                                  class="js-konfirm-hapus"
                                  data-nama="{{ $x->nama }}"
                                  data-email="{{ $x->email }}"
                                  style="display:inline">@csrf @method('DELETE')
                                <button type="submit" class="btn sm bad" title="Arsipkan Pengguna" aria-label="Arsipkan Pengguna">
                                    <i class="bi bi-archive"></i>
                                </button>
                            </form>
                            <dialog id="dlg-user-{{ $x->id }}" class="sm">
                                <form method="post" action="{{ route('pengguna.user.update', $x) }}" class="dlg js-konfirm-ubah" data-nama="{{ $x->nama }}" novalidate>@csrf @method('PUT')
                                    <div class="dlg-h">
                                        <h3>Ubah pengguna</h3><button type="button" class="x" data-close>×</button>
                                    </div>
                                    <div class="dlg-b">
                                        <div class="fgrid" style="grid-template-columns:1fr">
                                            <div><label>Nama <span class="req-star" style="color:#dc2626 !important">*</span></label><input name="nama" value="{{ $x->nama }}"></div>
                                            <div><label>Email <span class="req-star" style="color:#dc2626 !important">*</span></label><input type="email" name="email" value="{{ $x->email }}"></div>
                                            <div><label>Password baru</label><input type="password" name="password">
                                                <div class="hint">Kosongkan bila tidak diubah.</div>
                                            </div>
                                            <div>
                                                <label>Role <span class="req-star" style="color:#dc2626 !important">*</span></label>
                                                <select name="role_id">
                                                    @foreach($roles as $r)
                                                        <option value="{{ $r->id }}" @selected($r->id == $x->role_id)>{{ $r->role }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label>Status <span class="req-star" style="color:#dc2626 !important">*</span></label>
                                                <select name="status">
                                                    <option value="active" @selected($x->status === 'active')>active</option>
                                                    <option value="inactive" @selected($x->status === 'inactive')>inactive</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="dlg-f"><button type="button" class="btn sec" data-close>Batal</button><button type="submit" class="btn">Simpan</button></div>
                                </form>
                            </dialog>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6"><div class="empty">Belum ada data pengguna.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        @endif
    </div>
    <div class="pg">{{ $users->withQueryString()->links() }}</div>
</div>

@endsection

@push('scripts')
<script>
(function () {
  var roleSelect = document.getElementById('baru-role-id');
  var wrapAnggota = document.getElementById('wrap-field-anggota');

  function toggleFieldAnggota() {
    if (!roleSelect || !wrapAnggota) return;
    var opt = roleSelect.options[roleSelect.selectedIndex];
    var namaRole = opt ? (opt.getAttribute('data-role') || '').toLowerCase() : '';
    var adaErrorAnggota = !!wrapAnggota.querySelector('.field-err');
    wrapAnggota.style.display = (namaRole === 'anggota' || adaErrorAnggota) ? '' : 'none';
  }

  if (roleSelect) {
    roleSelect.addEventListener('change', toggleFieldAnggota);
    toggleFieldAnggota();
  }

  document.addEventListener('DOMContentLoaded', function () {
    var dlgBaru = document.getElementById('dlg-user-baru');
    if (dlgBaru && dlgBaru.hasAttribute('data-auto') && typeof dlgBaru.showModal === 'function' && !dlgBaru.open) {
      dlgBaru.showModal();
    }
    toggleFieldAnggota();
  });

  function tampilkanKonfirmasiSwal(formEl, opsi, onKonfirm) {
    if (typeof Swal !== 'undefined') {
      var dialogInduk = formEl.closest('dialog');
      var cfg = {
        title: opsi.judul,
        text: opsi.teks,
        icon: opsi.ikon || 'question',
        showCancelButton: true,
        confirmButtonText: opsi.ya || 'Ya',
        cancelButtonText: opsi.batal || 'Batal'
      };
      if (opsi.bahaya) {
        cfg.confirmButtonColor = '#c0392b';
      }
      if (dialogInduk && dialogInduk.open) {
        cfg.target = dialogInduk;
      }

      Swal.fire(cfg).then(function (res) {
        if (res.isConfirmed) {
          onKonfirm();
        }
      });
      return true;
    }

    if (typeof window.konfirmasi === 'function') {
      window.konfirmasi({
        judul: opsi.judul,
        baris: [opsi.teks],
        catatan: opsi.catatan,
        ya: opsi.ya || 'Ya',
        bahaya: !!opsi.bahaya
      }, onKonfirm);
      return true;
    }

    return false;
  }

  document.addEventListener('submit', function (e) {
    var formTambahUser = e.target.closest('form.js-konfirm-tambah-user');
    if (formTambahUser && !formTambahUser.dataset.confirmed) {
      e.preventDefault();

      var inputNama = formTambahUser.querySelector('input[name="nama"]');
      var inputEmail = formTambahUser.querySelector('input[name="email"]');
      var namaVal = inputNama ? inputNama.value.trim() : '';
      var emailVal = inputEmail ? inputEmail.value.trim() : '';
      var optRole = roleSelect ? roleSelect.options[roleSelect.selectedIndex] : null;
      var roleText = optRole ? optRole.textContent.trim() : '';
      var roleSlug = optRole ? (optRole.getAttribute('data-role') || '').toLowerCase() : '';
      var isAnggota = roleSlug === 'anggota';

      var teksKonfirmasi = 'Tambahkan pengguna "' + (namaVal || 'baru') + '"' +
        (emailVal ? ' (' + emailVal + ')' : '') +
        (roleText ? ' dengan role ' + roleText : '') +
        (isAnggota ? '? Nomor anggota 10 angka acak akan dibuat otomatis.' : '?');

      var lanjut = function () {
        formTambahUser.dataset.confirmed = '1';
        formTambahUser.requestSubmit();
      };

      if (!tampilkanKonfirmasiSwal(formTambahUser, {
        judul: 'Simpan pengguna baru?',
        teks: teksKonfirmasi,
        ikon: 'question',
        ya: 'Ya, simpan',
        batal: 'Batal'
      }, lanjut)) {
        if (window.confirm(teksKonfirmasi)) {
          lanjut();
        }
      }
      return;
    }

    var formHapus = e.target.closest('form.js-konfirm-hapus');
    if (formHapus && !formHapus.dataset.confirmed) {
      e.preventDefault();
      var namaHapus = formHapus.dataset.nama || 'pengguna ini';
      var emailHapus = formHapus.dataset.email || '';
      var teksHapus = 'Arsipkan pengguna "' + namaHapus + '"' + (emailHapus ? ' (' + emailHapus + ')' : '') + '?';

      var lanjutHapus = function () {
        formHapus.dataset.confirmed = '1';
        formHapus.requestSubmit();
      };

      if (!tampilkanKonfirmasiSwal(formHapus, {
        judul: 'Arsipkan pengguna?',
        teks: teksHapus,
        catatan: 'Akun akan dipindahkan ke arsip (soft-delete) dan bisa dipulihkan kembali.',
        ikon: 'warning',
        ya: 'Ya, arsipkan',
        batal: 'Batal',
        bahaya: true
      }, lanjutHapus)) {
        if (window.confirm(teksHapus)) {
          lanjutHapus();
        }
      }
      return;
    }

    var formPulihkan = e.target.closest('form.js-konfirm-pulihkan');
    if (formPulihkan && !formPulihkan.dataset.confirmed) {
      e.preventDefault();
      var namaPulih = formPulihkan.dataset.nama || 'pengguna ini';
      var emailPulih = formPulihkan.dataset.email || '';
      var teksPulih = 'Pulihkan akun "' + namaPulih + '"' + (emailPulih ? ' (' + emailPulih + ')' : '') + '?';

      var lanjutPulih = function () {
        formPulihkan.dataset.confirmed = '1';
        formPulihkan.requestSubmit();
      };

      if (!tampilkanKonfirmasiSwal(formPulihkan, {
        judul: 'Pulihkan pengguna?',
        teks: teksPulih,
        ikon: 'question',
        ya: 'Pulihkan',
        batal: 'Batal'
      }, lanjutPulih)) {
        if (window.confirm(teksPulih)) {
          lanjutPulih();
        }
      }
      return;
    }

    var formUbah = e.target.closest('form.js-konfirm-ubah');
    if (formUbah && !formUbah.dataset.confirmed) {
      e.preventDefault();
      var namaUser = formUbah.dataset.nama || 'pengguna';
      var teksUbah = 'Simpan perubahan data untuk "' + namaUser + '"?';

      var lanjutUbah = function () {
        formUbah.dataset.confirmed = '1';
        formUbah.requestSubmit();
      };

      if (!tampilkanKonfirmasiSwal(formUbah, {
        judul: 'Simpan perubahan?',
        teks: teksUbah,
        ikon: 'question',
        ya: 'Simpan',
        batal: 'Batal'
      }, lanjutUbah)) {
        if (window.confirm(teksUbah)) {
          lanjutUbah();
        }
      }
    }
  });
})();
</script>
@endpush
