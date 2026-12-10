<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Satu halaman, dua tab: Pengguna (admin) dan Anggota (admin & petugas). */
class PenggunaController extends Controller
{
    public function index(Request $request)
    {
        $admin = auth()->user()->hasRole('admin');
        $tab = $request->query('tab', $admin ? 'pengguna' : 'anggota');
        abort_unless(in_array($tab, ['pengguna', 'anggota'], true), 404);
        abort_if($tab === 'pengguna' && ! $admin, 403, 'Hanya admin yang boleh mengelola pengguna.');

        if ($tab === 'pengguna') {
        $petugasRoleId = Role::where('role', 'petugas')->value('id');
        $lihatArsip = $request->boolean('arsip');

        return view('pengguna', [
            'tab'           => $tab,
            'lihatArsip'    => $lihatArsip,
            'users'         => $lihatArsip
                ? User::onlyTrashed()->with('role')->latest('deleted_at')->paginate(15)->withQueryString()
                : User::with('role')->orderBy('id')->paginate(15)->withQueryString(),
            'jumlahArsip'   => User::onlyTrashed()->count(),
            'roles'         => Role::where('role', '!=', 'admin')->get(),
            'petugasRoleId' => $petugasRoleId,
        ]);
    }

        return view('pengguna', [
            'tab'       => $tab,
            'members'   => Member::with('user')
                ->whereHas('user')
                ->orderBy('id')
                ->paginate(15)
                ->withQueryString(),
            'akunBebas' => User::whereHas('role', fn ($q) => $q->where('role', 'anggota'))
                ->whereDoesntHave('member')->orderBy('nama')->get(),
        ]);
    }

    /* ---------- Pengguna (admin) ---------- */

    public function storeUser(Request $request)
    {
        $petugasRoleId = Role::where('role', 'petugas')->value('id');

        if (! $request->filled('role_id') && $petugasRoleId) {
            $request->merge(['role_id' => $petugasRoleId]);
        }

        $data = $request->validate([
            'nama'     => ['required', 'max:100'],
            'email'    => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'password' => ['required', 'min:6'],
            'role_id'  => ['required', 'exists:roles,id'],
            'status'   => ['required', 'in:active,inactive'],
        ]);

        // Admin hanya boleh ada 1: tolak dengan pesan yang jelas, jangan diam-diam diubah jadi petugas
        $selectedRole = Role::find($data['role_id']);
        if ($selectedRole?->role === 'admin'
            && User::whereHas('role', fn ($q) => $q->where('role', 'admin'))->exists()) {
            return back()
                ->withErrors(['role_id' => 'Akun admin hanya boleh ada 1.'])
                ->withInput($request->except('password'));
        }

        User::create($data);

        return $this->kembali('pengguna', 'Pengguna ditambahkan.');
    }

    public function updateUser(Request $request, User $user)
    {
        $data = $request->validate([
            'nama'     => ['required', 'max:100'],
            'email'    => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'min:6'],
            'role_id'  => ['required', 'exists:roles,id'],
            'status'   => ['required', 'in:active,inactive'],
        ]);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $selectedRole = Role::find($data['role_id']);
        $currentIsAdmin = $user->role?->role === 'admin';

        // 1. Cegah lebih dari 1 admin
        if ($selectedRole?->role === 'admin' && ! $currentIsAdmin) {
            $adminExists = User::whereHas('role', fn ($q) => $q->where('role', 'admin'))
                ->where('id', '!=', $user->id)
                ->exists();

            if ($adminExists) {
                return back()->withErrors(['role_id' => 'Akun admin hanya boleh ada 1.'])->withInput();
            }
        }

        // 2. Cegah admin terakhir diturunkan rolenya
        if ($currentIsAdmin && $selectedRole?->role !== 'admin') {
            $otherAdminCount = User::whereHas('role', fn ($q) => $q->where('role', 'admin'))
                ->where('id', '!=', $user->id)
                ->count();

            if ($otherAdminCount === 0) {
                return back()->withErrors(['role_id' => 'Minimal harus ada 1 akun admin aktif/terdaftar.'])->withInput();
            }
        }

        $user->update($data);

        return $this->kembali('pengguna', 'Pengguna diperbarui.');
    }

    /* ---------- Anggota (admin & petugas) ---------- */

    public function storeAnggota(Request $request)
    {
        $data = $request->validate([
            'user_id'           => ['required', 'exists:users,id', Rule::unique('members', 'user_id')],
            'limit_pinjam_buku' => ['required', 'integer', 'min:1'],
            'jenis_kelamin'     => ['required', 'in:L,P'],
            'no_telp'           => ['nullable', 'max:13'],
            'alamat'            => ['required'],
        ]);

        // Nomor kartu SELALU dibuat sistem (10 angka acak); isian apa pun dari form diabaikan
        $anggota = Member::create(array_merge($data, ['no_kartu_member' => Member::buatNoKartu()]));

        return $this->kembali('anggota', 'Anggota ditambahkan. Nomor kartu: '.$anggota->no_kartu_member.'.');
    }

    public function updateAnggota(Request $request, Member $member)
    {
        // Nomor kartu tidak bisa diubah (tidak ada di aturan, sehingga kiriman apa pun diabaikan)
        $data = $request->validate([
            'limit_pinjam_buku' => ['required', 'integer', 'min:1'],
            'jenis_kelamin'     => ['required', 'in:L,P'],
            'no_telp'           => ['nullable', 'max:13'],
            'alamat'            => ['required'],
        ]);
        $member->update($data);

        return $this->kembali('anggota', 'Anggota diperbarui.');
    }

    public function destroyAnggota(Member $member)
    {
        $member->delete(); // soft delete

        return $this->kembali('anggota', 'Anggota dihapus.');
    }

    public function destroyUser(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Akun yang sedang digunakan tidak bisa dihapus.');
        }

        if ($user->hasRole('admin')) {
            $adminCount = User::where('role_id', $user->role_id)->count();
            if ($adminCount <= 1) {
                return back()->with('error', 'Admin utama tidak bisa dihapus karena harus ada minimal 1 admin.');
            }
        }

        // Hapus data member terkait jika akun ini punya kartu anggota
        $user->member()->delete();

        // Soft delete akun user (mengisi kolom deleted_at)
        $user->delete();

        return $this->kembali('pengguna', 'Pengguna berhasil dihapus.');
    }

    public function restoreUser(int $id)
    {
        $user = User::withTrashed()->findOrFail($id);

        if (! $user->trashed()) {
            return $this->kembali('pengguna', 'Pengguna memang sudah aktif.');
        }

        // Jika role user adalah admin, pastikan belum ada admin lain yang aktif
        if ($user->hasRole('admin')) {
            $adminExists = User::whereHas('role', fn ($q) => $q->where('role', 'admin'))->exists();
            if ($adminExists) {
                return back()->withErrors(['role_id' => 'Akun admin hanya boleh ada 1. Data admin lama tidak bisa dipulihkan saat admin lain sudah ada.']);
            }
        }

        $user->restore();

        // Pulihkan juga data member terkait jika model Member memakai SoftDeletes
        if (method_exists($user, 'member')) {
            $user->member()->withTrashed()->restore();
        }

        return $this->kembali('pengguna', 'Pengguna berhasil dipulihkan.');
    }

    private function kembali(string $tab, string $pesan)
    {
        return redirect()->route('pengguna', ['tab' => $tab])->with('ok', $pesan);
    }
}
