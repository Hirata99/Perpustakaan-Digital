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
            return view('pengguna', [
                'tab'   => $tab,
                'users' => User::with('role')->orderBy('id')->paginate(15)->withQueryString(),
                'roles' => Role::all(),
            ]);
        }

        return view('pengguna', [
            'tab'       => $tab,
            'members'   => Member::with('user')->orderBy('id')->paginate(15)->withQueryString(),
            // Akun berperan anggota yang belum punya kartu
            'akunBebas' => User::whereHas('role', fn ($q) => $q->where('role', 'anggota'))
                ->whereDoesntHave('member')->orderBy('nama')->get(),
        ]);
    }

    /* ---------- Pengguna (admin) ---------- */

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'nama'     => ['required', 'max:100'],
            'email'    => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'password' => ['required', 'min:6'],
            'role_id'  => ['required', 'exists:roles,id'],
            'status'   => ['required', 'in:active,inactive'],
        ]);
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
        $user->update($data);

        return $this->kembali('pengguna', 'Pengguna diperbarui.');
    }

    public function destroyUser(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->withErrors(['hapus' => 'Tidak bisa menghapus akun yang sedang dipakai.']);
        }
        $user->delete(); // soft delete

        return $this->kembali('pengguna', 'Pengguna dihapus.');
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

    private function kembali(string $tab, string $pesan)
    {
        return redirect()->route('pengguna', ['tab' => $tab])->with('ok', $pesan);
    }
}
