@extends('layouts.app')
@section('title')
    Koleksi
@endsection
@section('content')

    {{-- ===================== BUKU ===================== --}}
    @if ($tab === 'buku')
        <div class="ph">
            <div>
                <h2>Buku</h2>
                <p class="sub">Data judul buku beserta penulis, kategori, dan penerbitnya</p>
            </div>
            <button type="button" class="btn" data-open="dlg-buku">+ Tambah buku</button>
        </div>

        <dialog id="dlg-buku" @if ($edit->exists || old('judul')) data-auto @endif>
            <form method="post" enctype="multipart/form-data" class="dlg"
                action="{{ $edit->exists ? route('koleksi.update', ['buku', $edit->id]) : route('koleksi.store', 'buku') }}">
                @csrf @if ($edit->exists)
                    @method('PUT')
                @endif
                <div class="dlg-h">
                    <h3>{{ $edit->exists ? 'Ubah buku' : 'Tambah buku' }}</h3>
                    @if ($edit->exists)
                    <a class="x" href="{{ route('koleksi', ['tab' => 'buku']) }}">×</a>@else<button type="button"
                            class="x" data-close>×</button>
                    @endif
                </div>
                <div class="dlg-b">
                    <div class="fgrid">
                        <div class="full"><label>Judul</label><input name="judul"
                                value="{{ old('judul', $edit->judul) }}" required></div>
                        <div><label>ISBN</label><input name="isbn" value="{{ old('isbn', $edit->isbn) }}" required></div>
                        <div><label>Tahun terbit</label><input type="number" name="tahun_terbit"
                                value="{{ old('tahun_terbit', $edit->tahun_terbit) }}" required></div>
                        <div><label>Penerbit</label><select name="publisher_id">
                                @foreach ($publishers as $p)
                                    <option value="{{ $p->id }}" @selected(old('publisher_id', $edit->publisher_id) == $p->id)>{{ $p->nama_penerbit }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div><label>Jumlah halaman</label><input type="number" name="jumlah_halaman"
                                value="{{ old('jumlah_halaman', $edit->jumlah_halaman) }}" required></div>
                        <div><label>Edisi</label><input name="edisi" value="{{ old('edisi', $edit->edisi) }}"></div>
                        <div><label>Bahasa</label><input name="bahasa" value="{{ old('bahasa', $edit->bahasa) }}"></div>
                        <div><label>Penulis</label>
                            <input type="search" data-filter placeholder="Cari penulis…" style="margin-bottom:6px">
                            <div class="chk">
                                @forelse($authors as $a)
                                    <label><input type="checkbox" name="penulis[]" value="{{ $a->id }}"
                                        @checked(in_array($a->id, old('penulis', $edit->authors->pluck('id')->all())))> {{ $a->nama_penulis }}</label>@empty<span
                                        class="muted" style="padding:8px;display:block">Belum ada penulis. Tambahkan di
                                        menu Master.</span>
                                @endforelse
                            </div>
                            <div class="hint">Klik untuk memilih, boleh lebih dari satu.</div>
                        </div>
                        <div><label>Kategori</label>
                            <input type="search" data-filter placeholder="Cari kategori…" style="margin-bottom:6px">
                            <div class="chk">
                                @forelse($categories as $c)
                                    <label><input type="checkbox" name="kategori[]" value="{{ $c->id }}"
                                        @checked(in_array($c->id, old('kategori', $edit->categories->pluck('id')->all())))> {{ $c->nama_kategori }}</label>@empty<span
                                        class="muted" style="padding:8px;display:block">Belum ada kategori. Tambahkan di
                                        menu Master.</span>
                                @endforelse
                            </div>
                            <div class="hint">Klik untuk memilih, boleh lebih dari satu.</div>
                        </div>
                        <div class="full"><label>Cover</label><input type="file" name="cover" accept="image/*">
                            <div class="hint">Gambar, maksimal 2 MB.@if ($edit->exists)
                                    Kosongkan bila tidak diganti.
                                @endif
                            </div>
                        </div>
                        <div class="full"><label>Sinopsis</label>
                            <textarea name="sinopsis">{{ old('sinopsis', $edit->sinopsis) }}</textarea>
                        </div>
                        @if ($publishers->isEmpty() || $authors->isEmpty() || $categories->isEmpty())
                            <div class="full hint">Isi dulu Penerbit, Penulis, dan Kategori di menu Master sebelum menambah
                                buku.</div>
                        @endif
                    </div>
                </div>
                <div class="dlg-f">
                    @if ($edit->exists)
                    <a class="btn sec" href="{{ route('koleksi', ['tab' => 'buku']) }}">Batal</a>@else<button
                            type="button" class="btn sec" data-close>Batal</button>
                    @endif
                    <button class="btn">Simpan</button>
                </div>
            </form>
        </dialog>

        <form class="bar" method="get"><input type="hidden" name="tab" value="buku">
            <div class="f"><label>Cari buku</label><input name="q" value="{{ request('q') }}"
                    placeholder="Judul atau ISBN"></div>
            <button class="btn sec">Cari</button>
            @if (request('q'))
                <a class="btn sec" href="{{ route('koleksi', ['tab' => 'buku']) }}">Reset</a>
            @endif
        </form>
        <div class="panel flush">
            @if ($books->isEmpty())
                <div class="empty">Belum ada buku.</div>
            @else
                <div class="tw">
                    <table>
                        <tr>
                            <th>Buku</th>
                            <th>Penulis</th>
                            <th>Kategori</th>
                            <th>Penerbit</th>
                            <th>Stok</th>
                            <th class="acts">Aksi</th>
                        </tr>
                        @foreach ($books as $b)
                            <tr>
                                <td>
                                    <div class="cell">
                                        @if ($b->cover_image)
                                            <img class="thumb" src="{{ asset('storage/' . $b->cover_image) }}"
                                            alt="">@else<div class="thumb">📖</div>
                                        @endif
                                        <div><b>{{ $b->judul }}</b><br><small>ISBN {{ $b->isbn }} ·
                                                {{ $b->tahun_terbit }}</small></div>
                                    </div>
                                </td>
                                <td>{{ $b->authors->pluck('nama_penulis')->join(', ') ?: '—' }}</td>
                                <td>
                                    @foreach ($b->categories as $c)
                                        <span class="badge">{{ $c->nama_kategori }}</span>
                                    @endforeach
                                </td>
                                <td>{{ $b->publisher->nama_penerbit }}</td>
                                <td><span class="badge {{ $b->stok_tersedia > 0 ? 'ok' : 'bad' }}">{{ $b->stok_tersedia }}
                                        / {{ $b->total_stok }}</span></td>
                                <td class="acts"><a class="btn sm sec"
                                        href="{{ route('koleksi', ['tab' => 'buku', 'edit' => $b->id]) }}">Ubah</a>
                                    <form method="post" action="{{ route('koleksi.destroy', ['buku', $b->id]) }}"
                                        onsubmit="return confirm('Hapus buku ini?')">@csrf @method('DELETE')<button
                                            class="btn sm bad">Hapus</button></form>
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif
            <div class="pg">{{ $books->links() }}</div>
        </div>

        {{-- ===================== EKSEMPLAR ===================== --}}
    @elseif($tab === 'eksemplar')
        <div class="ph">
            <div>
                <h2>Eksemplar buku</h2>
                <p class="sub">Salinan fisik setiap buku. Centang beberapa baris, lalu klik Ubah atau Hapus di salah
                    satu baris yang tercentang (atau tombol di bawah tabel) untuk menerapkannya ke semua yang dipilih</p>
            </div>
            <button type="button" class="btn" data-open="dlg-eks-baru">+ Tambah eksemplar</button>
        </div>

        <dialog id="dlg-eks-baru" @if (old('id_buku') && !old('_method')) data-auto @endif>
            <form method="post" action="{{ route('koleksi.store', 'eksemplar') }}" class="dlg">@csrf
                <div class="dlg-h">
                    <h3>Tambah eksemplar</h3><button type="button" class="x" data-close>×</button>
                </div>
                <div class="dlg-b">
                    <div class="fgrid">
                        <div class="full"><label>Buku</label>
                            <select name="id_buku" id="eks-buku">
                                @foreach ($books as $b)
                                    <option value="{{ $b->id }}" data-prefix="{{ $prefixBuku[$b->id] ?? '' }}"
                                        data-mulai="{{ $nomorBerikut[$b->id] ?? 1 }}" @selected(old('id_buku') == $b->id)>
                                        {{ $labelBuku[$b->id] ?? $b->judul }}</option>
                                @endforeach
                            </select>
                            <div class="hint">Buku yang judulnya sama dibedakan oleh edisi, tahun, penerbit, dan ISBN.
                            </div>
                        </div>
                        <div><label>Rak</label><select name="id_rak">
                                @foreach ($raks as $r)
                                    <option value="{{ $r->id }}" @selected(old('id_rak') == $r->id)>{{ $r->kode_rak }}
                                        — {{ $r->nama_rak }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div><label>Kondisi</label><select name="kondisi">
                                @foreach (['Bagus', 'Rusak', 'Hilang'] as $k)
                                    <option @selected(old('kondisi') == $k)>{{ $k }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div><label>Status</label><select name="status">
                                @foreach (['Tersedia', 'Dipinjam', 'Perawatan'] as $k)
                                    <option @selected(old('status') == $k)>{{ $k }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="full" style="border-top:1px solid var(--line);padding-top:16px"><b>Barcode</b>
                            <div class="hint" style="margin-top:2px">Dibuat otomatis: 3 huruf inisial judul, kode dari
                                ISBN, lalu nomor urut per buku (contoh MPE-K7Q-0001). Atau tempel daftar barcode sendiri.
                            </div>
                        </div>
                        <div><label>Jumlah salinan</label><input type="number" name="jumlah" id="eks-jumlah"
                                min="1" max="500" value="{{ old('jumlah', 1) }}"></div>
                        <div style="align-self:end">
                            <div class="hint" id="eks-preview" style="margin:0 0 8px"></div>
                        </div>
                        <div class="full"><label>Atau tempel daftar barcode</label>
                            <textarea name="barcode_manual" id="eks-manual" rows="4" placeholder="Satu barcode per baris">{{ old('barcode_manual') }}</textarea>
                            <div class="hint">Bila diisi, jumlah di atas diabaikan. Maksimal 500 barcode.</div>
                        </div>
                        @if ($raks->isEmpty() || $books->isEmpty())
                            <div class="full hint">Isi dulu data Buku dan Rak (menu Master) sebelum menambah eksemplar.
                            </div>
                        @endif
                    </div>
                </div>
                <div class="dlg-f"><button type="button" class="btn sec" data-close>Batal</button><button
                        class="btn">Simpan eksemplar</button></div>
            </form>
        </dialog>

        <form class="bar" method="get"><input type="hidden" name="tab" value="eksemplar">
            <div class="f"><label>Cari eksemplar</label><input name="q" value="{{ request('q') }}"
                    placeholder="Barcode, judul, atau ISBN"></div>
            <button class="btn sec">Cari</button>
            @if (request('q'))
                <a class="btn sec" href="{{ route('koleksi', ['tab' => 'eksemplar']) }}">Reset</a>
            @endif
        </form>
        @if ($rows->isEmpty())
            <div class="panel flush">
                <div class="empty">Belum ada eksemplar.</div>
            </div>
        @else
            <form id="form-eks" method="post" action="{{ route('koleksi.eksemplar.hapus-massal') }}">@csrf
                <div class="panel flush">
                    <div class="tw">
                        <table>
                            <tr>
                                <th style="width:44px"><input type="checkbox" id="eks-semua"
                                        aria-label="Pilih semua di halaman ini"></th>
                                <th>Barcode</th>
                                <th>Buku</th>
                                <th>Rak</th>
                                <th>Kondisi</th>
                                <th>Status</th>
                                <th class="acts">Aksi</th>
                            </tr>
                            @foreach ($rows as $e)
                                <tr>
                                    <td><input type="checkbox" class="eks-cek" name="ids[]"
                                            value="{{ $e->id }}" data-status="{{ $e->status }}"
                                            data-riwayat="{{ $e->riwayat }}" data-kode="{{ $e->kode_barcode }}"
                                            data-judul="{{ $e->buku->judul }}" data-rak="{{ $e->rak->kode_rak }}"
                                            data-kondisi="{{ $e->kondisi }}"
                                            aria-label="Pilih {{ $e->kode_barcode }}"></td>
                                    <td><b>{{ $e->kode_barcode }}</b></td>
                                    <td>{{ $e->buku->judul }}<br><small class="muted">ISBN {{ $e->buku->isbn }}</small>
                                    </td>
                                    <td>{{ $e->rak->kode_rak }}</td>
                                    <td><span
                                            class="badge {{ ['Bagus' => 'ok', 'Rusak' => 'warn', 'Hilang' => 'bad'][$e->kondisi] }}">{{ $e->kondisi }}</span>
                                    </td>
                                    <td><span
                                            class="badge {{ ['Tersedia' => 'ok', 'Dipinjam' => 'info', 'Perawatan' => 'warn'][$e->status] }}">{{ $e->status }}</span>
                                        @if ($e->riwayat > 0)
                                            <br><small class="muted">pernah dipinjam {{ $e->riwayat }}×</small>
                                        @endif
                                    </td>
                                    <td class="acts">
                                        <button type="button" class="btn sm sec eks-row-ubah"
                                            data-open="dlg-eks-{{ $e->id }}">Ubah</button>
                                        <button class="btn sm bad eks-row-hapus"
                                            form="hapus-eks-{{ $e->id }}">Hapus</button>
                                    </td>
                                </tr>
                            @endforeach
                        </table>
                    </div>
                    <div class="pg">{{ $rows->links() }}</div>
                </div>
            </form>

            {{-- Form hapus & dialog ubah per baris diletakkan di luar form massal (form tidak boleh bersarang) --}}
            @foreach ($rows as $e)
                <form id="hapus-eks-{{ $e->id }}" method="post"
                    action="{{ route('koleksi.destroy', ['eksemplar', $e->id]) }}" hidden>@csrf @method('DELETE')</form>
                <dialog id="dlg-eks-{{ $e->id }}" class="sm">
                    <form method="post" action="{{ route('koleksi.update', ['eksemplar', $e->id]) }}"
                        class="dlg eks-ubah-form" data-nama="{{ $e->kode_barcode }} — {{ $e->buku->judul }}">@csrf
                        @method('PUT')
                        <div class="dlg-h">
                            <h3>Ubah eksemplar {{ $e->kode_barcode }}</h3><button type="button" class="x"
                                data-close>×</button>
                        </div>
                        <div class="dlg-b">
                            <div class="fgrid" style="grid-template-columns:1fr">
                                <div><label>Rak</label><select name="id_rak" data-label="Rak">
                                        @foreach ($raks as $r)
                                            <option value="{{ $r->id }}" @selected($r->id == $e->id_rak)>
                                                {{ $r->kode_rak }} — {{ $r->nama_rak }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div><label>Kondisi</label><select name="kondisi" data-label="Kondisi">
                                        @foreach (['Bagus', 'Rusak', 'Hilang'] as $k)
                                            <option @selected($e->kondisi == $k)>{{ $k }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div><label>Status</label><select name="status" data-label="Status">
                                        @foreach (['Tersedia', 'Dipinjam', 'Perawatan'] as $k)
                                            <option @selected($e->status == $k)>{{ $k }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="dlg-f"><button type="button" class="btn sec" data-close>Batal</button><button
                                class="btn">Simpan</button></div>
                    </form>
                </dialog>
            @endforeach

            {{-- Ubah banyak sekaligus: isian memakai atribut form="form-eks" agar ikut terkirim bersama centang di tabel --}}
            <dialog id="dlg-eks-massal" class="sm">
                <div class="dlg">
                    <div class="dlg-h">
                        <h3>Ubah eksemplar terpilih</h3><button type="button" class="x" data-close>×</button>
                    </div>
                    <div class="dlg-b">
                        <p class="sub" id="eks-massal-info" style="margin:0 0 14px"></p>
                        <div class="fgrid" style="grid-template-columns:1fr">
                            <div><label>Rak</label><select name="id_rak" form="form-eks">
                                    <option value="">— tidak diubah —</option>
                                    @foreach ($raks as $r)
                                        <option value="{{ $r->id }}">{{ $r->kode_rak }} — {{ $r->nama_rak }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div><label>Kondisi</label><select name="kondisi" form="form-eks">
                                    <option value="">— tidak diubah —</option>
                                    @foreach (['Bagus', 'Rusak', 'Hilang'] as $k)
                                        <option>{{ $k }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div><label>Status</label><select name="status" form="form-eks">
                                    <option value="">— tidak diubah —</option>
                                    <option>Tersedia</option>
                                    <option>Perawatan</option>
                                </select></div>
                            <div class="hint">Isian yang dibiarkan "tidak diubah" tidak akan dimodifikasi. Eksemplar yang
                                sedang dipinjam hanya bisa diubah rak dan kondisinya; statusnya tidak diubah. Status
                                "Dipinjam" diatur lewat transaksi peminjaman.</div>
                        </div>
                    </div>
                    <div class="dlg-f"><button type="button" class="btn sec" data-close>Batal</button><button
                            class="btn" id="eks-massal-simpan" form="form-eks"
                            formaction="{{ route('koleksi.eksemplar.ubah-massal') }}">Simpan perubahan</button></div>
                </div>
            </dialog>
        @endif

        @push('scripts')
            <script>
                (function() {
                    // Pratinjau barcode yang akan dibuat: awalan buku terpilih + nomor urut berikutnya
                    var b = document.getElementById('eks-buku'),
                        j = document.getElementById('eks-jumlah'),
                        pv = document.getElementById('eks-preview'),
                        m = document.getElementById('eks-manual');
                    if (!b || !pv) return;

                    function no(n) {
                        return String(n).padStart(4, '0');
                    }

                    function tampil() {
                        var o = b.options[b.selectedIndex];
                        if (!o) {
                            pv.textContent = '';
                            return;
                        }
                        if (m && m.value.trim()) {
                            pv.textContent = 'Memakai daftar barcode yang ditempel.';
                            return;
                        }
                        var n = Math.max(1, parseInt(j.value, 10) || 1),
                            mulai = parseInt(o.dataset.mulai, 10) || 1,
                            p = o.dataset.prefix || '';
                        pv.textContent = 'Barcode yang dibuat: ' + p + no(mulai) + (n > 1 ? ' s.d. ' + p + no(mulai + n - 1) :
                            '');
                    }
                    b.addEventListener('change', tampil);
                    j.addEventListener('input', tampil);
                    if (m) m.addEventListener('input', tampil);
                    tampil();
                })();
            </script>
        @endpush

        @push('scripts')
            <script>
                (function() {
                    var f = document.getElementById('form-eks');
                    if (!f) return;
                    var semua = document.getElementById('eks-semua'),
                        mi = document.getElementById('eks-massal-info');

                    function semuaCek() {
                        return [].slice.call(f.querySelectorAll('.eks-cek'));
                    }

                    function dipilih() {
                        return semuaCek().filter(function(c) {
                            return c.checked;
                        });
                    }

                    function nama(c) {
                        return c.dataset.kode + ' — ' + c.dataset.judul;
                    }

                    function ringkas(arr, maks) {
                        return arr.length > maks ? arr.slice(0, maks).concat(['… dan ' + (arr.length - maks) + ' lainnya']) :
                            arr;
                    }
                    // Pisahkan yang bisa dihapus dan yang dilewati (sedang/pernah dipinjam)
                    function pilah(sel) {
                        var bisa = [],
                            lewat = [];
                        sel.forEach(function(c) {
                            if (c.dataset.status === 'Dipinjam') lewat.push(c.dataset.kode + ' (sedang dipinjam)');
                            else if (+c.dataset.riwayat > 0) lewat.push(c.dataset.kode + ' (pernah dipinjam)');
                            else bisa.push(c);
                        });
                        return {
                            bisa: bisa,
                            lewat: lewat
                        };
                    }

                    function hitung() {
                        var sel = dipilih(),
                            n = sel.length,
                            k = pilah(sel),
                            dipinjam = sel.filter(function(c) {
                                return c.dataset.status === 'Dipinjam';
                            }).length;
                        semuaCek().forEach(function(c) {
                            c.closest('tr').classList.toggle('terpilih', c.checked);
                        });
                        semua.checked = semuaCek().length > 0 && n === semuaCek().length;
                        if (mi) mi.textContent = n + ' eksemplar akan diubah.' + (dipinjam ? ' ' + dipinjam +
                            ' sedang dipinjam: status-nya tidak akan diubah (rak dan kondisi tetap bisa).' : '');
                        // Tombol Ubah/Hapus di baris yang tercentang bersama baris lain berlaku untuk semua yang dicentang
                        [].slice.call(f.querySelectorAll('.eks-row-ubah, .eks-row-hapus')).forEach(function(b) {
                            var massal = b.closest('tr').querySelector('.eks-cek').checked && n >= 2,
                                ubahBtn = b.classList.contains('eks-row-ubah');
                            b.textContent = massal ? (ubahBtn ? 'Ubah (' + n + ')' : 'Hapus (' + k.bisa.length + ')') :
                                (ubahBtn ? 'Ubah' : 'Hapus');
                            b.title = massal ? (ubahBtn ? 'Ubah ' + n + ' eksemplar yang dicentang' : 'Hapus ' + k.bisa
                                .length + ' eksemplar yang dicentang') : '';
                        });
                    }

                    f.addEventListener('change', function(e) {
                        if (e.target.id === 'eks-semua') {
                            semuaCek().forEach(function(c) {
                                c.checked = e.target.checked;
                            });
                        }
                        if (e.target.id === 'eks-semua' || e.target.classList.contains('eks-cek')) hitung();
                    });

                    // Tombol Ubah/Hapus per baris
                    f.addEventListener('click', function(e) {
                        var b = e.target.closest('.eks-row-ubah, .eks-row-hapus');
                        if (!b) return;
                        var cek = b.closest('tr').querySelector('.eks-cek'),
                            sel = dipilih();
                        var massal = cek.checked && sel.length >= 2; // baris ini dicentang bersama baris lain

                        if (b.classList.contains('eks-row-ubah')) {
                            if (massal) {
                                e.preventDefault();
                                e.stopPropagation();
                                document.getElementById('dlg-eks-massal').showModal();
                            }
                            return; // satu baris: pop-up ubah milik baris dibuka oleh penangan umum di layout
                        }

                        e.preventDefault(); // semua jalur Hapus melewati pop-up konfirmasi
                        if (!massal) {
                            konfirmasi({
                                judul: 'Hapus eksemplar?',
                                baris: [nama(cek), 'Rak ' + cek.dataset.rak + ' · ' + cek.dataset.kondisi +
                                    ' · ' + cek.dataset.status
                                ],
                                catatan: 'Tindakan ini tidak bisa dibatalkan.',
                                ya: 'Hapus',
                                bahaya: true
                            }, function() {
                                document.getElementById('hapus-eks-' + cek.value).submit();
                            });
                            return;
                        }
                        var k = pilah(sel);
                        if (!k.bisa.length) {
                            konfirmasi({
                                judul: 'Tidak ada yang bisa dihapus',
                                baris: ringkas(k.lewat, 10),
                                catatan: 'Eksemplar yang sedang atau pernah dipinjam tidak bisa dihapus. Ubah status atau kondisinya (Perawatan / Hilang) agar tidak dipinjam lagi.',
                                tanpaYa: true
                            });
                            return;
                        }
                        var baris = ['Akan dihapus (' + k.bisa.length + '):'].concat(ringkas(k.bisa.map(nama), 10));
                        if (k.lewat.length) baris = baris.concat(['', 'Dilewati (' + k.lewat.length + '):'], ringkas(k
                            .lewat, 10));
                        konfirmasi({
                            judul: 'Hapus ' + k.bisa.length + ' eksemplar?',
                            baris: baris,
                            catatan: 'Tindakan ini tidak bisa dibatalkan.',
                            ya: 'Hapus ' + k.bisa.length,
                            bahaya: true
                        }, function() {
                            f.submit();
                        });
                    });

                    // Simpan perubahan banyak eksemplar (dari pop-up "Ubah eksemplar terpilih")
                    var simpan = document.getElementById('eks-massal-simpan');
                    if (simpan) simpan.addEventListener('click', function(e) {
                        e.preventDefault();
                        var dlg = document.getElementById('dlg-eks-massal'),
                            sel = dipilih(),
                            baris = [];
                        [
                            ['id_rak', 'Rak'],
                            ['kondisi', 'Kondisi'],
                            ['status', 'Status']
                        ].forEach(function(x) {
                            var s = dlg.querySelector('select[name="' + x[0] + '"]');
                            if (s.value) baris.push(x[1] + ' → ' + s.options[s.selectedIndex].textContent
                            .trim());
                        });
                        if (!baris.length) {
                            konfirmasi({
                                judul: 'Belum ada yang diubah',
                                baris: ['Pilih rak, kondisi, atau status yang ingin diubah.'],
                                tanpaYa: true
                            });
                            return;
                        }
                        var dipinjam = sel.filter(function(c) {
                            return c.dataset.status === 'Dipinjam';
                        }).length;
                        konfirmasi({
                            judul: 'Ubah ' + sel.length + ' eksemplar?',
                            baris: ['Perubahan:'].concat(baris, ['', 'Eksemplar yang diubah:'], ringkas(sel.map(
                                nama), 10)),
                            catatan: (dipinjam && dlg.querySelector('select[name="status"]').value) ? dipinjam +
                                ' eksemplar sedang dipinjam: status-nya tidak diubah.' : '',
                            ya: 'Ya, ubah ' + sel.length
                        }, function() {
                            f.action = simpan.getAttribute('formaction');
                            f.submit();
                        });
                    });

                    // Simpan perubahan satu eksemplar (pop-up "Ubah eksemplar ...") dengan konfirmasi
                    document.addEventListener('submit', function(e) {
                        var fm = e.target;
                        if (!fm.classList || !fm.classList.contains('eks-ubah-form')) return;
                        e.preventDefault();
                        var perubahan = [];
                        [].slice.call(fm.querySelectorAll('select')).forEach(function(s) {
                            var asli = [].slice.call(s.options).filter(function(o) {
                                return o.defaultSelected;
                            })[0];
                            var lama = asli ? asli.textContent.trim() : '',
                                baru = s.options[s.selectedIndex].textContent.trim();
                            if (lama !== baru) perubahan.push(s.dataset.label + ': ' + lama + ' → ' + baru);
                        });
                        if (!perubahan.length) {
                            konfirmasi({
                                judul: 'Tidak ada perubahan',
                                baris: ['Belum ada isian yang diubah.'],
                                tanpaYa: true
                            });
                            return;
                        }
                        konfirmasi({
                            judul: 'Simpan perubahan?',
                            baris: [fm.dataset.nama].concat(perubahan),
                            ya: 'Ya, simpan'
                        }, function() {
                            fm.submit();
                        });
                    }, true);

                    hitung();
                })();
            </script>
        @endpush

        {{-- ===================== E-BOOK ===================== --}}
    @elseif($tab === 'ebook')
        <div class="ph">
            <div>
                <h2>E-book</h2>
                <p class="sub">File digital (PDF, EPUB, MOBI) yang dikaitkan ke buku induknya</p>
            </div>
            <button type="button" class="btn" data-open="dlg-ebook">+ Unggah e-book</button>
        </div>

        <dialog id="dlg-ebook" class="sm">
            <form method="post" enctype="multipart/form-data" action="{{ route('koleksi.store', 'ebook') }}"
                class="dlg">@csrf
                <div class="dlg-h">
                    <h3>Unggah e-book</h3><button type="button" class="x" data-close>×</button>
                </div>
                <div class="dlg-b">
                    <div class="fgrid" style="grid-template-columns:1fr">
                        <div><label>Buku induk</label><select name="id_buku">
                                @foreach ($books as $b)
                                    <option value="{{ $b->id }}">{{ $b->judul }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div><label>File</label><input type="file" name="file" accept=".pdf,.epub,.mobi" required>
                            <div class="hint">PDF, EPUB, atau MOBI. Maksimal 50 MB.</div>
                        </div>
                    </div>
                </div>
                <div class="dlg-f"><button type="button" class="btn sec" data-close>Batal</button><button
                        class="btn">Unggah</button></div>
            </form>
        </dialog>

        <div class="panel flush">
            @if ($rows->isEmpty())
                <div class="empty">Belum ada e-book.</div>
            @else
                <div class="tw">
                    <table>
                        <tr>
                            <th>Buku</th>
                            <th>Format</th>
                            <th>Ukuran</th>
                            <th>Diunggah</th>
                            <th class="acts">Aksi</th>
                        </tr>
                        @foreach ($rows as $e)
                            <tr>
                                <td><b>{{ $e->buku->judul }}</b></td>
                                <td><span class="badge info">{{ strtoupper($e->format_file) }}</span></td>
                                <td>{{ $e->ukuran_file }} MB</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($e->created_at)->format('d M Y') }}</td>
                                <td class="acts"><a class="btn sm sec"
                                        href="{{ route('ebooks.download', $e) }}">Unduh</a>
                                    <form method="post" action="{{ route('koleksi.destroy', ['ebook', $e->id]) }}"
                                        onsubmit="return confirm('Hapus e-book ini?')">@csrf @method('DELETE')<button
                                            class="btn sm bad">Hapus</button></form>
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif
            <div class="pg">{{ $rows->links() }}</div>
        </div>

    @endif

@endsection
