<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** Ganti password akun yang sedang login (semua peran). Formnya berupa pop-up di layout. */
class PasswordController extends Controller
{
    public function update(Request $request)
    {
        // Error disimpan di bag "password" supaya tampil di dalam pop-up, bukan di form lain
        $data = $request->validateWithBag('password', [
            'password_lama' => ['required', 'current_password'],
            'password_baru' => ['required', 'min:6', 'confirmed', 'different:password_lama'],
        ], [
            'password_lama.required'         => 'Isi password saat ini.',
            'password_lama.current_password' => 'Password saat ini salah.',
            'password_baru.required'         => 'Isi password baru.',
            'password_baru.min'              => 'Password baru minimal 6 karakter.',
            'password_baru.confirmed'        => 'Konfirmasi password baru tidak sama.',
            'password_baru.different'        => 'Password baru tidak boleh sama dengan password lama.',
        ]);

        // Model User sudah men-hash kolom password otomatis (cast "hashed")
        $request->user()->update(['password' => $data['password_baru']]);
        $request->session()->regenerate();

        return back()->with('ok', 'Password berhasil diganti.');
    }
}
