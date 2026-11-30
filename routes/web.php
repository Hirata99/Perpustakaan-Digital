<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DendaController;
use App\Http\Controllers\EbookController;
use App\Http\Controllers\EksemplarController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\PengembalianController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Setelah login: anggota ke katalog, admin/petugas ke dashboard
    Route::get('/', fn () => redirect()->route(auth()->user()->hasRole('anggota') ? 'katalog.index' : 'dashboard'))->name('home');

    // Semua peran
    Route::get('/katalog', [KatalogController::class, 'index'])->name('katalog.index');
    Route::get('/katalog/{book}', [KatalogController::class, 'show'])->name('katalog.show');
    Route::get('/ebook/{ebook}/unduh', [EbookController::class, 'download'])->name('ebooks.download');

    // Anggota
    Route::get('/profil', [ProfilController::class, 'index'])->middleware('role:anggota')->name('profil.index');

    // Admin & Petugas
    Route::middleware('role:admin,petugas')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::resource('members', MemberController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('books', BookController::class)->except('show');
        Route::resource('eksemplar', EksemplarController::class)->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['eksemplar' => 'eksemplar']);
        Route::resource('ebooks', EbookController::class)->only(['index', 'store', 'destroy']);

        Route::resource('peminjaman', PeminjamanController::class)->only(['index', 'create', 'store', 'show'])
            ->parameters(['peminjaman' => 'peminjaman']);
        Route::resource('pengembalian', PengembalianController::class)->only(['index', 'create', 'store', 'show'])
            ->parameters(['pengembalian' => 'pengembalian']);
        Route::get('/denda', [DendaController::class, 'index'])->name('denda.index');
        Route::post('/denda/{denda}/bayar', [DendaController::class, 'bayar'])->name('denda.bayar');
    });

    // Admin saja
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::prefix('master/{type}')->whereIn('type', ['authors', 'publishers', 'categories', 'rak'])->group(function () {
            Route::get('/', [MasterController::class, 'index'])->name('master.index');
            Route::post('/', [MasterController::class, 'store'])->name('master.store');
            Route::put('/{id}', [MasterController::class, 'update'])->name('master.update');
            Route::delete('/{id}', [MasterController::class, 'destroy'])->name('master.destroy');
        });
    });
});
