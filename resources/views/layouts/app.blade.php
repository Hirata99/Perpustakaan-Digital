<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Perpustakaan Digital') · Perpustakaan Digital</title>
    <style>
        :root {
            --bg: #f3f4f8;
            --card: #fff;
            --ink: #1e2433;
            --mut: #6b7280;
            --line: #e6e8ee;
            --pri: #3b5bdb;
            --prid: #304cb8;
            --pril: #eef2ff;
            --bad: #b91c1c;
            --r: 12px
        }

        * {
            box-sizing: border-box
        }

        body {
            margin: 0;
            font: 14px/1.55 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background: var(--bg);
            color: var(--ink)
        }

        a {
            color: var(--pri)
        }

        h2,
        h3 {
            margin: 0
        }

        /* ---------- Navbar ---------- */
        .nav {
            position: sticky;
            top: 0;
            z-index: 50;
            background: #fff;
            border-bottom: 1px solid var(--line)
        }

        .nav-in {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            min-height: 58px;
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap
        }

        .brand {
            font-weight: 700;
            font-size: 16px;
            color: var(--ink);
            text-decoration: none;
            white-space: nowrap;
            padding: 12px 0
        }

        .menu {
            display: flex;
            gap: 2px;
            flex: 1;
            flex-wrap: wrap
        }

        .mi {
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 8px 13px;
            border-radius: 8px;
            color: #4b5563;
            text-decoration: none;
            font: inherit;
            background: none;
            border: 0;
            cursor: pointer
        }

        .mi:hover {
            background: #f3f4f6;
            color: var(--ink)
        }

        .mi.on {
            background: var(--pril);
            color: var(--pri);
            font-weight: 600
        }

        .mi .car {
            font-size: 10px;
            opacity: .7
        }

        .dd {
            position: relative
        }

        .dd-menu {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            min-width: 200px;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 10px;
            box-shadow: 0 12px 32px rgba(16, 24, 40, .14);
            padding: 6px
        }

        .dd:hover .dd-menu,
        .dd.open .dd-menu {
            display: block
        }

        .dd-menu a {
            display: block;
            padding: 9px 12px;
            border-radius: 7px;
            color: var(--ink);
            text-decoration: none
        }

        .dd-menu a:hover {
            background: #f3f4f6
        }

        .dd-menu a.on {
            background: var(--pril);
            color: var(--pri);
            font-weight: 600
        }

        .user {
            display: flex;
            align-items: center;
            gap: 10px;
            white-space: nowrap
        }

        .user .nm {
            font-weight: 600;
            line-height: 1.2
        }

        .user .nm small {
            display: block;
            font-weight: 400;
            color: var(--mut);
            text-transform: capitalize
        }

        .ubtn {
            display: flex;
            align-items: center;
            gap: 10px;
            background: none;
            border: 0;
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 10px;
            font: inherit;
            color: inherit;
            text-align: left
        }

        .ubtn:hover {
            background: #f3f4f6
        }

        .dd-menu.right {
            left: auto;
            right: 0;
            min-width: 190px
        }

        .dd-menu form {
            margin: 0
        }

        .dd-item {
            display: block;
            width: 100%;
            text-align: left;
            padding: 9px 12px;
            border: 0;
            background: none;
            border-radius: 7px;
            font: inherit;
            color: var(--ink);
            cursor: pointer
        }

        .dd-item:hover {
            background: #f3f4f6
        }

        .dd-item.bad {
            color: var(--bad)
        }

        .avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: var(--pril);
            color: var(--pri);
            display: grid;
            place-items: center;
            font-weight: 700
        }

        /* ---------- Halaman ---------- */
        .wrap {
            max-width: 1200px;
            margin: 0 auto;
            padding: 26px 20px 56px
        }

        .ph {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 14px;
            margin-bottom: 20px;
            flex-wrap: wrap
        }

        .ph h2 {
            font-size: 22px;
            line-height: 1.25
        }

        .sub {
            color: var(--mut);
            margin: 3px 0 0
        }

        .panel {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: var(--r);
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 1px 2px rgba(16, 24, 40, .04)
        }

        .panel.flush {
            padding: 0;
            overflow: hidden
        }

        .panel-h {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            padding: 16px 18px;
            border-bottom: 1px solid var(--line)
        }

        .panel-h h3 {
            font-size: 15px
        }

        .panel.flush .pg {
            padding: 12px 18px;
            border-top: 1px solid var(--line)
        }

        .panel.flush .empty {
            padding: 26px 18px;
            text-align: center;
            color: var(--mut)
        }

        .cols {
            display: grid;
            grid-template-columns: minmax(0, 2fr) minmax(260px, 1fr);
            gap: 20px
        }

        .cols2 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 460px), 1fr));
            gap: 20px;
            align-items: start
        }

        .cols2 .panel {
            margin-bottom: 0
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 16px;
            margin-bottom: 20px
        }

        .stat {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: var(--r);
            padding: 16px 18px;
            box-shadow: 0 1px 2px rgba(16, 24, 40, .04)
        }

        .stat span {
            color: var(--mut);
            font-size: 12.5px
        }

        .stat b {
            display: block;
            font-size: 26px;
            line-height: 1.2;
            margin-top: 2px
        }

        .terpilih td {
            background: #f4f6ff
        }

        .kf-isi div {
            padding: 2px 0
        }

        .kf-isi .sp {
            padding: 4px 0
        }

        .kv {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #f0f1f5
        }

        .kv:last-child {
            border: 0
        }

        .info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 14px 20px
        }

        .info label {
            margin-bottom: 1px
        }

        /* ---------- Tabel ---------- */
        .tw {
            overflow-x: auto
        }

        table {
            width: 100%;
            border-collapse: collapse
        }

        th {
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: var(--mut);
            background: #fafbfc;
            text-align: left;
            padding: 11px 16px;
            border-bottom: 1px solid var(--line);
            white-space: nowrap
        }

        td {
            padding: 12px 16px;
            border-bottom: 1px solid #f0f1f5;
            vertical-align: middle
        }

        tr:last-child td {
            border-bottom: 0
        }

        tr:hover td {
            background: #fafbff
        }

        td small,
        .muted {
            color: var(--mut);
            font-size: 12.5px
        }

        td.acts,
        th.acts {
            white-space: nowrap;
            text-align: right
        }

        td.acts form {
            display: inline
        }

        .thumb {
            width: 38px;
            height: 52px;
            border-radius: 5px;
            object-fit: cover;
            background: #e5e7eb;
            display: grid;
            place-items: center;
            font-size: 18px;
            flex-shrink: 0
        }

        .cell {
            display: flex;
            align-items: center;
            gap: 12px
        }

        /* ---------- Form ---------- */
        label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #4b5563;
            margin-bottom: 5px
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 9px 11px;
            border: 1px solid #d5d9e2;
            border-radius: 8px;
            font: inherit;
            background: #fff;
            color: var(--ink)
        }

        input:focus,
        select:focus,
        textarea:focus {
            outline: 2px solid #c7d2fe;
            border-color: var(--pri)
        }

        input[type=checkbox] {
            width: auto
        }

        input[type=file] {
            padding: 7px
        }

        textarea {
            min-height: 84px;
            resize: vertical
        }

        select[multiple] {
            min-height: 120px
        }

        .fgrid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 16px
        }

        .fgrid .full {
            grid-column: 1/-1
        }

        .hint {
            font-size: 12px;
            color: var(--mut);
            margin-top: 4px
        }

        .bar {
            display: flex;
            gap: 12px;
            align-items: flex-end;
            flex-wrap: wrap;
            margin-bottom: 18px
        }

        .bar .f {
            flex: 1;
            min-width: 200px;
            max-width: 340px
        }

        .pay {
            display: flex;
            gap: 6px;
            justify-content: flex-end
        }

        .pay input {
            width: 110px;
            padding: 5px 9px
        }

        /* ---------- Tombol & badge ---------- */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 16px;
            border: 1px solid transparent;
            border-radius: 8px;
            background: var(--pri);
            color: #fff;
            font: inherit;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            line-height: 1.2;
            white-space: nowrap
        }

        .btn:hover {
            background: var(--prid)
        }

        .btn.sec {
            background: #fff;
            color: #374151;
            border-color: #d5d9e2
        }

        .btn.sec:hover {
            background: #f3f4f6
        }

        .btn.danger {
            background: #dc2626
        }

        .btn.danger:hover {
            background: #b91c1c
        }

        .btn.bad {
            background: #fff;
            color: var(--bad);
            border-color: #fecaca
        }

        .btn.bad:hover {
            background: #fef2f2
        }

        .btn.sm {
            padding: 5px 11px;
            font-size: 12.5px
        }

        .btn[disabled] {
            opacity: .5;
            cursor: not-allowed
        }

        .badge {
            display: inline-block;
            padding: 2px 9px;
            border-radius: 99px;
            font-size: 12px;
            font-weight: 600;
            background: #eef0f4;
            color: #4b5563;
            white-space: nowrap
        }

        .badge.ok {
            background: #dcfce7;
            color: #166534
        }

        .badge.warn {
            background: #fef3c7;
            color: #92400e
        }

        .badge.bad {
            background: #fee2e2;
            color: #991b1b
        }

        .badge.info {
            background: var(--pril);
            color: var(--prid)
        }

        .flash {
            padding: 11px 15px;
            border-radius: 9px;
            margin-bottom: 18px;
            border: 1px solid
        }

        .flash.ok {
            background: #f0fdf4;
            color: #166534;
            border-color: #bbf7d0
        }

        .flash.err {
            background: #fef2f2;
            color: #991b1b;
            border-color: #fecaca
        }

        /* ---------- Dialog (form tambah / ubah) ---------- */
        dialog {
            border: 0;
            border-radius: 14px;
            padding: 0;
            width: min(720px, 94vw);
            max-height: 92vh;
            box-shadow: 0 24px 70px rgba(16, 24, 40, .35);
            color: var(--ink)
        }

        dialog.sm {
            width: min(480px, 94vw)
        }

        dialog::backdrop {
            background: rgba(17, 24, 39, .5)
        }

        .dlg {
            display: flex;
            flex-direction: column;
            max-height: 92vh;
            text-align: left
        }

        .dlg-h {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 22px;
            border-bottom: 1px solid var(--line)
        }

        .dlg-h h3 {
            font-size: 16px
        }

        .dlg-b {
            padding: 22px;
            overflow: auto
        }

        .dlg-f {
            padding: 14px 22px;
            border-top: 1px solid var(--line);
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            background: #fafbfc
        }

        .x {
            border: 0;
            background: none;
            font-size: 24px;
            line-height: 1;
            cursor: pointer;
            color: var(--mut);
            text-decoration: none;
            padding: 0 4px
        }

        /* ---------- Daftar centang (pilih banyak tanpa Ctrl) ---------- */
        .chk {
            max-height: 176px;
            overflow: auto;
            border: 1px solid #d5d9e2;
            border-radius: 8px;
            padding: 6px;
            background: #fff
        }

        .chk label {
            display: flex;
            align-items: center;
            gap: 9px;
            font-weight: 400;
            font-size: 14px;
            color: var(--ink);
            padding: 7px 9px;
            border-radius: 6px;
            margin: 0;
            cursor: pointer
        }

        .chk label:hover {
            background: #f3f4f6
        }

        .chk input {
            width: auto;
            margin: 0
        }

        .chk label:has(input:checked) {
            background: var(--pril);
            color: var(--prid);
            font-weight: 600
        }

        /* ---------- Katalog ---------- */
        .cards {
            display: grid;
            gap: 18px;
            grid-template-columns: repeat(auto-fill, minmax(190px, 1fr))
        }

        .book {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: var(--r);
            overflow: hidden;
            text-decoration: none;
            color: inherit;
            display: flex;
            flex-direction: column;
            transition: box-shadow .15s, transform .15s
        }

        .book:hover {
            box-shadow: 0 10px 28px rgba(16, 24, 40, .12);
            transform: translateY(-2px)
        }

        .book .cv {
            aspect-ratio: 3/4;
            background: linear-gradient(135deg, #e0e7ff, #f3f4f6);
            display: grid;
            place-items: center;
            font-size: 42px
        }

        .book .cv img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block
        }

        .book .b {
            padding: 12px 14px 14px;
            display: flex;
            flex-direction: column;
            gap: 6px;
            flex: 1
        }

        .book .b strong {
            line-height: 1.3;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden
        }

        .book .tags {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            margin-top: auto
        }

        .detail {
            display: grid;
            grid-template-columns: 220px minmax(0, 1fr);
            gap: 26px
        }

        .detail .cv {
            aspect-ratio: 3/4;
            border-radius: 10px;
            overflow: hidden;
            background: linear-gradient(135deg, #e0e7ff, #f3f4f6);
            display: grid;
            place-items: center;
            font-size: 60px
        }

        .detail .cv img {
            width: 100%;
            height: 100%;
            object-fit: cover
        }

        /* ---------- Keranjang transaksi ---------- */
        .split {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(300px, 400px);
            gap: 20px;
            align-items: start
        }

        .cart-box {
            background: #f8f9ff;
            border: 1px solid #dfe4fb;
            border-radius: var(--r);
            padding: 18px;
            position: sticky;
            top: 76px
        }

        .cart-box h3 {
            font-size: 15px;
            margin-bottom: 12px
        }

        .cart {
            list-style: none;
            margin: 0;
            padding: 0
        }

        .cart-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border: 1px solid var(--line);
            border-radius: 9px;
            margin-bottom: 8px;
            background: #fff
        }

        .cart-empty {
            text-align: center;
            color: var(--mut);
            padding: 24px 12px;
            border: 1px dashed #cfd5e0;
            border-radius: 10px;
            background: #fff
        }

        .sum {
            margin: 14px 0 0;
            border-top: 1px solid #dfe4fb;
            padding-top: 12px
        }

        .sum .kv {
            border: 0;
            padding: 4px 0
        }

        .sum .tot {
            font-weight: 700;
            font-size: 15px;
            border-top: 1px solid #dfe4fb;
            margin-top: 6px;
            padding-top: 8px
        }

        .over {
            color: var(--bad);
            font-weight: 600
        }

        .selbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 12px 18px;
            border-top: 1px solid var(--line);
            background: #fafbfc;
            flex-wrap: wrap
        }

        /* ---------- Pagination ---------- */
        .pagination {
            display: flex;
            gap: 4px;
            list-style: none;
            padding: 0;
            margin: 0;
            flex-wrap: wrap
        }

        .pagination .page-link {
            display: block;
            padding: 5px 11px;
            border: 1px solid var(--line);
            border-radius: 7px;
            background: #fff;
            color: var(--ink);
            text-decoration: none;
            font-size: 13px
        }

        .pagination .active .page-link {
            background: var(--pri);
            color: #fff;
            border-color: var(--pri)
        }

        .pagination .disabled .page-link {
            color: #9ca3af
        }

        @media(max-width:900px) {

            .cols,
            .split {
                grid-template-columns: 1fr
            }

            .cart-box {
                position: static
            }

            .detail {
                grid-template-columns: 1fr
            }

            .detail .cv {
                max-width: 220px
            }
        }

        @media(max-width:760px) {
            .nav-in {
                gap: 8px
            }

            .menu {
                order: 3;
                width: 100%;
                flex: none
            }

            .dd-menu {
                position: static;
                box-shadow: none;
                border: 0;
                padding: 0 0 0 12px
            }

            .dd:hover .dd-menu {
                display: none
            }

            .dd.open .dd-menu {
                display: block
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>
    <style>
        .flash.flash-auto-hide {
            transition: opacity 0.3s ease, transform 0.3s ease;
        }
        .flash.flash-auto-hide.is-hiding {
            opacity: 0 !important;
            transform: translateY(-4px);
            pointer-events: none;
        }
    </style>
    @php
        $u = auth()->user();
        $role = $u->role->role;
        $staff = in_array($role, ['admin', 'petugas']);
        $both = ['admin', 'petugas'];

        // Satu halaman per grup; tiap tab dibuka lewat ?tab=
        $tabAktif = fn($rute, $tab, $default) => request()->routeIs($rute) && request('tab', $default) === $tab;
        $defPengguna = $role === 'admin' ? 'pengguna' : 'anggota';

        // Grup menu: [label grup, [[label item, url, aktif?, peran yang boleh], ...]]
        $groups = [
            'Pengguna' => [
                [
                    'Pengguna',
                    route('pengguna', ['tab' => 'pengguna']),
                    $tabAktif('pengguna', 'pengguna', $defPengguna),
                    ['admin'],
                ],
                [
                    'Anggota',
                    route('pengguna', ['tab' => 'anggota']),
                    $tabAktif('pengguna', 'anggota', $defPengguna),
                    $both,
                ],
            ],
            'Koleksi' => [
                ['Buku', route('koleksi', ['tab' => 'buku']), $tabAktif('koleksi', 'buku', 'buku'), $both],
                ['E-book', route('koleksi', ['tab' => 'ebook']), $tabAktif('koleksi', 'ebook', 'buku'), $both],
            ],
            'Master' => [
                [
                    'Penulis',
                    route('master', ['tab' => 'penulis']),
                    $tabAktif('master', 'penulis', 'penulis'),
                    ['admin'],
                ],
                [
                    'Penerbit',
                    route('master', ['tab' => 'penerbit']),
                    $tabAktif('master', 'penerbit', 'penulis'),
                    ['admin'],
                ],
                [
                    'Kategori',
                    route('master', ['tab' => 'kategori']),
                    $tabAktif('master', 'kategori', 'penulis'),
                    ['admin'],
                ],
                ['Rak', route('master', ['tab' => 'rak']), $tabAktif('master', 'rak', 'penulis'), ['admin']],
            ],
            'Transaksi' => [
                [
                    'Peminjaman',
                    route('transaksi', ['tab' => 'peminjaman']),
                    $tabAktif('transaksi', 'peminjaman', 'peminjaman'),
                    $both,
                ],
                [
                    'Pengembalian',
                    route('transaksi', ['tab' => 'pengembalian']),
                    $tabAktif('transaksi', 'pengembalian', 'peminjaman'),
                    $both,
                ],
                ['Denda', route('transaksi', ['tab' => 'denda']), $tabAktif('transaksi', 'denda', 'peminjaman'), $both],
            ],
        ];

        // Sisakan item yang boleh dilihat peran ini; buang grup yang kosong
        $menu = [];
        foreach ($groups as $nama => $items) {
            $visible = array_values(array_filter($items, fn($i) => in_array($role, $i[3])));
            if ($visible) {
                $menu[$nama] = $visible;
            }
        }
    @endphp
    <header class="nav">
        <div class="nav-in">
            <a class="brand" href="{{ route('home') }}">📚 Perpustakaan</a>
            <nav class="menu">
                @if ($staff)
                    <a class="mi {{ request()->routeIs('dashboard') ? 'on' : '' }}"
                        href="{{ route('dashboard') }}">Dashboard</a>
                    @foreach ($menu as $nama => $items)
                        @php($aktif = collect($items)->contains(fn($i) => $i[2]))
                        @if (count($items) === 1)
                            <a class="mi {{ $aktif ? 'on' : '' }}" href="{{ $items[0][1] }}">{{ $items[0][0] }}</a>
                        @else
                            <div class="dd">
                                <button type="button" class="mi {{ $aktif ? 'on' : '' }}" data-dd>{{ $nama }}
                                    <span class="car">▼</span></button>
                                <div class="dd-menu">
                                    @foreach ($items as $i)
                                        <a href="{{ $i[1] }}"
                                            class="{{ $i[2] ? 'on' : '' }}">{{ $i[0] }}</a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach
                    <a class="mi {{ request()->routeIs('katalog.*') ? 'on' : '' }}"
                        href="{{ route('katalog.index') }}">Katalog</a>
                @else
                    <a class="mi {{ request()->routeIs('katalog.*') ? 'on' : '' }}"
                        href="{{ route('katalog.index') }}">Katalog buku</a>
                    <a class="mi {{ request()->routeIs('profil.*') ? 'on' : '' }}"
                        href="{{ route('profil.index') }}">Profil &amp; riwayat</a>
                @endif
            </nav>
            <div class="user dd">
                <button type="button" class="ubtn" data-dd>
                    <span class="avatar">{{ strtoupper(mb_substr($u->nama, 0, 1)) }}</span>
                    <span class="nm">{{ $u->nama }}<small>{{ $role }}</small></span>
                    <span class="car" style="font-size:10px;opacity:.7">▼</span>
                </button>
                <div class="dd-menu right">
                    <button type="button" class="dd-item" data-open="dlg-password">Ganti password</button>
                    <form method="post" action="{{ route('logout') }}">@csrf<button
                            class="dd-item bad">Keluar</button></form>
                </div>
            </div>
        </div>
    </header>
    <dialog id="dlg-password" class="sm" @if ($errors->hasBag('password')) data-auto @endif>
        <form method="post" action="{{ route('password.update') }}" class="dlg">@csrf @method('PUT')
            <div class="dlg-h">
                <h3>Ganti password</h3><button type="button" class="x" data-close>×</button>
            </div>
            <div class="dlg-b">
                @if ($errors->hasBag('password'))
                    <div class="flash err">
                        @foreach ($errors->getBag('password')->all() as $e)
                            <div>{{ $e }}</div>
                        @endforeach
                    </div>
                @endif
                <div class="fgrid" style="grid-template-columns:1fr">
                    <div><label>Password saat ini</label><input type="password" name="password_lama"
                            autocomplete="current-password" required></div>
                    <div><label>Password baru</label><input type="password" name="password_baru" minlength="6"
                            autocomplete="new-password" required>
                        <div class="hint">Minimal 6 karakter dan berbeda dari password lama.</div>
                    </div>
                    <div><label>Ulangi password baru</label><input type="password" name="password_baru_confirmation"
                            autocomplete="new-password" required></div>
                    <label style="display:flex;align-items:center;gap:8px;font-weight:400;margin:0"><input
                            type="checkbox" data-showpass style="width:auto"> Tampilkan password</label>
                </div>
            </div>
            <div class="dlg-f"><button type="button" class="btn sec" data-close>Batal</button><button
                    class="btn">Simpan password</button></div>
        </form>
    </dialog>
    <dialog id="dlg-konfirm" class="sm">
        <div class="dlg">
            <div class="dlg-h">
                <h3 id="kf-judul">Konfirmasi</h3><button type="button" class="x" data-close>×</button>
            </div>
            <div class="dlg-b">
                <div id="kf-isi" class="kf-isi"></div>
            </div>
            <div class="dlg-f"><button type="button" class="btn sec" id="kf-batal" data-close>Batal</button><button
                    type="button" class="btn" id="kf-ya">Ya</button></div>
        </div>
    </dialog>

    <main class="wrap">
        @if (session('ok') && !request()->routeIs('koleksi.buku.eksemplar'))
            <div class="flash ok flash-auto-hide">{{ session('ok') }}</div>
        @endif
        @yield('content')
    </main>
    <script>
        window.konfirmasi = function(o, ya) {
            // Pop-up konfirmasi: o = { judul, baris: [teks...], catatan, ya: 'label', bahaya: true, tanpaYa: true }; ya = fungsi bila disetujui
            var dlg = document.getElementById('dlg-konfirm'),
                isi = document.getElementById('kf-isi'),
                btn = document.getElementById('kf-ya');
            document.getElementById('kf-judul').textContent = o.judul || 'Konfirmasi';
            isi.innerHTML = '';
            (o.baris || []).forEach(function(t) {
                var d = document.createElement('div');
                if (t === '') d.className = 'sp';
                d.textContent = t;
                isi.appendChild(d);
            });
            if (o.catatan) {
                var c = document.createElement('div');
                c.className = 'hint';
                c.style.marginTop = '10px';
                c.textContent = o.catatan;
                isi.appendChild(c);
            }
            btn.textContent = o.ya || 'Ya';
            btn.className = 'btn' + (o.bahaya ? ' danger' : '');
            btn.style.display = o.tanpaYa ? 'none' : '';
            document.getElementById('kf-batal').textContent = o.tanpaYa ? 'Tutup' : 'Batal';
            btn.onclick = function() {
                dlg.close();
                if (ya) ya();
            };
            dlg.showModal();
        };
        document.addEventListener('click', function(e) {
            var o = e.target.closest('[data-open]');
            if (o) {
                document.querySelectorAll('.dd.open').forEach(function(x) {
                    x.classList.remove('open');
                });
                document.getElementById(o.dataset.open).showModal();
                return;
            }
            if (e.target.closest('[data-close]')) {
                e.target.closest('dialog').close();
                return;
            }
            if (e.target.tagName === 'DIALOG') {
                e.target.close();
                return;
            }
            var d = e.target.closest('[data-dd]');
            document.querySelectorAll('.dd.open').forEach(function(x) {
                if (!d || x !== d.parentNode) x.classList.remove('open');
            });
            if (d) d.parentNode.classList.toggle('open');
        });
        document.addEventListener('change', function(e) {
            if (!e.target.matches('[data-showpass]')) return;
            e.target.closest('form').querySelectorAll('input[type=password],input[data-pw]').forEach(function(i) {
                i.type = e.target.checked ? 'text' : 'password';
                i.setAttribute('data-pw', '1');
            });
        });
        document.addEventListener('input', function(e) {
            var f = e.target.closest('[data-filter]');
            if (!f) return;
            var q = f.value.toLowerCase();
            f.parentNode.querySelectorAll('.chk label').forEach(function(l) {
                l.style.display = l.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none';
            });
        });
        document.querySelectorAll('dialog[data-auto]').forEach(function(d) {
            d.showModal();
        });

        document.querySelectorAll('.flash.flash-auto-hide').forEach(function(el) {
            setTimeout(function() {
                el.classList.add('is-hiding');
                setTimeout(function() {
                    el.remove();
                }, 300);
            }, 1000);
        });
    </script>
    @stack('scripts')
</body>



</html>
