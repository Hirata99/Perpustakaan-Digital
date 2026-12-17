<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\KoleksiController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\TransaksiController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Setelah login: anggota ke katalog, admin/petugas ke dashboard
    Route::get('/', fn () => redirect()->route(auth()->user()->hasRole('anggota') ? 'katalog.index' : 'dashboard'))->name('home');

    // Semua peran yang terautentikasi
    Route::put('/password', [PasswordController::class, 'update'])->middleware('throttle:6,1')->name('password.update');
    Route::get('/katalog', [KatalogController::class, 'index'])->name('katalog.index');
    Route::get('/katalog/{book}', [KatalogController::class, 'show'])->name('katalog.show');
    Route::get('/ebook/{ebook}/unduh', [KatalogController::class, 'unduh'])->name('ebooks.download');

    // Anggota
    Route::get('/profil', [ProfilController::class, 'index'])->middleware('role:anggota')->name('profil.index');

    // Admin & Petugas
    Route::middleware('role:admin,petugas')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Pengguna: anggota
        Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna');
        Route::post('/pengguna/anggota', [PenggunaController::class, 'storeAnggota'])->name('pengguna.anggota.store');
        Route::put('/pengguna/anggota/{member}', [PenggunaController::class, 'updateAnggota'])->name('pengguna.anggota.update');
        Route::delete('/pengguna/anggota/{member}', [PenggunaController::class, 'destroyAnggota'])->name('pengguna.anggota.destroy');

        // Koleksi: buku, eksemplar per buku, e-book
        Route::get('/koleksi', [KoleksiController::class, 'index'])->name('koleksi');
        Route::get('/koleksi/buku/tambah', [KoleksiController::class, 'createBuku'])->name('koleksi.buku.create');
        Route::get('/koleksi/buku/{id}/ubah', [KoleksiController::class, 'editBuku'])->whereNumber('id')->name('koleksi.buku.edit');

        // Eksemplar khusus per buku
        Route::get('/koleksi/buku/{book}/eksemplar', [KoleksiController::class, 'eksemplarBuku'])
            ->whereNumber('book')
            ->name('koleksi.buku.eksemplar');
        Route::post('/koleksi/buku/{book}/eksemplar', [KoleksiController::class, 'storeEksemplarBuku'])
            ->whereNumber('book')
            ->name('koleksi.buku.eksemplar.store');
        Route::put('/koleksi/buku/{book}/eksemplar/{eksemplar}', [KoleksiController::class, 'updateEksemplarBuku'])
            ->name('koleksi.buku.eksemplar.update');
        Route::delete('/koleksi/buku/{book}/eksemplar/{eksemplar}', [KoleksiController::class, 'destroyEksemplarBuku'])
            ->whereNumber(['book', 'eksemplar'])
            ->name('koleksi.buku.eksemplar.destroy');

        Route::prefix('/koleksi/{tab}')->whereIn('tab', ['buku', 'ebook'])->group(function () {
            Route::post('/', [KoleksiController::class, 'store'])->name('koleksi.store');
            Route::put('/{id}', [KoleksiController::class, 'update'])->whereNumber('id')->name('koleksi.update');
            Route::delete('/{id}', [KoleksiController::class, 'destroy'])->whereNumber('id')->name('koleksi.destroy');
        });

        // Transaksi: peminjaman, pengembalian, denda
        Route::controller(TransaksiController::class)->prefix('transaksi')->group(function () {
            Route::get('/', 'index')->name('transaksi');
            Route::post('/peminjaman', 'storePeminjaman')->name('transaksi.peminjaman.store');
            Route::post('/pengembalian', 'storePengembalian')->name('transaksi.pengembalian.store');
            Route::post('/denda/bayar', 'bayarDendaBanyak')->name('transaksi.denda.bayar-banyak');
            Route::post('/denda/{denda}/bayar', 'bayarDenda')->name('transaksi.denda.bayar');
        });
    });

    // Admin saja: kelola akun pengguna dan master data
    Route::middleware('role:admin')->group(function () {
        Route::get('/master', [MasterController::class, 'index'])->name('master');
        Route::prefix('/master/{tab}')->whereIn('tab', ['penulis', 'penerbit', 'kategori', 'rak'])->group(function () {
            Route::post('/', [MasterController::class, 'store'])->name('master.store');
            Route::put('/{id}', [MasterController::class, 'update'])->whereNumber('id')->name('master.update');
            Route::delete('/{id}', [MasterController::class, 'destroy'])->whereNumber('id')->name('master.destroy');
        });

        Route::post('/pengguna/user', [PenggunaController::class, 'storeUser'])->name('pengguna.user.store');
        Route::put('/pengguna/user/{user}', [PenggunaController::class, 'updateUser'])->name('pengguna.user.update');
        Route::delete('/pengguna/user/{user}', [PenggunaController::class, 'destroyUser'])->name('pengguna.user.destroy');
        Route::post('/pengguna/user/{id}/restore', [PenggunaController::class, 'restoreUser'])->whereNumber('id')->name('pengguna.user.restore');
    });
});
