<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PenggunaController extends Controller
{
    private const ROLE_TERKELOLA = ['petugas', 'anggota'];

        public function index(Request $request)
    {
        $petugasRoleId = Role::where('role', 'petugas')->value('id');
        $lihatArsip = $request->boolean('arsip');

        $filterRole = fn ($q) => $q->whereHas('role', fn ($r) => $r->whereIn('role', self::ROLE_TERKELOLA));

        $users = $lihatArsip
            ? User::onlyTrashed()
                ->with(['role', 'member'])
                ->where($filterRole)
                ->latest('deleted_at')
                ->paginate(15, ['*'], 'users_page')
                ->withQueryString()
            : User::with(['role', 'member'])
                ->where($filterRole)
                ->orderBy('id')
                ->paginate(15, ['*'], 'users_page')
                ->withQueryString();

        return view('pengguna', [
            'lihatArsip'     => $lihatArsip,
            'users'          => $users,
            'jumlahArsip'    => User::onlyTrashed()->where($filterRole)->count(),
            'roles'          => Role::whereIn('role', self::ROLE_TERKELOLA)->get(),
            'petugasRoleId'  => $petugasRoleId,
            'calonNoAnggota' => Member::buatNoKartu(),
        ]);
    }

    public function storeUser(Request $request)
{
    $petugasRoleId = Role::where('role', 'petugas')->value('id');

    if (! $request->filled('role_id') && $petugasRoleId) {
        $request->merge(['role_id' => $petugasRoleId]);
    }

    $selectedRole = Role::find($request->input('role_id'));
    $request->merge(['_role_slug' => $selectedRole?->role ?? '']);

    $data =$request->validate([
        'nama'              => ['required', 'max:100'],
        'email'             => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
        'password'          => ['required', 'min:6'],
        'role_id'           => [
            'required',
            Rule::exists('roles', 'id')->whereIn('role', self::ROLE_TERKELOLA),
        ],
        'status'            => ['required', 'in:active,inactive'],
        'limit_pinjam_buku' => ['required_if:_role_slug,anggota', 'nullable', 'integer', 'min:1'],
        'jenis_kelamin'     => ['nullable', 'in:L,P'],
        'no_telp'           => ['nullable', 'max:13'],
        'alamat'            => ['required_if:_role_slug,anggota', 'nullable', 'string'],
    ], [
        'nama.required'                  => 'Nama wajib diisi.',
        'nama.max'                       => 'Nama maksimal 100 karakter.',
        'email.required'                 => 'Email wajib diisi.',
        'email.email'                    => 'Format email tidak valid.',
        'email.max'                      => 'Email maksimal 150 karakter.',
        'email.unique'                   => 'Email sudah terdaftar. Gunakan email lain atau cek di menu Arsip bila akun pernah dihapus.',
        'password.required'              => 'Password wajib diisi.',
        'password.min'                   => 'Password minimal 6 karakter.',
        'role_id.required'               => 'Role wajib dipilih.',
        'role_id.exists'                 => 'Role yang dipilih tidak valid.',
        'status.required'                => 'Status wajib dipilih.',
        'status.in'                      => 'Status harus active atau inactive.',
        'limit_pinjam_buku.required_if'  => 'Limit pinjam buku wajib diisi untuk role anggota.',
        'limit_pinjam_buku.integer'      => 'Limit pinjam buku harus berupa angka bulat.',
        'limit_pinjam_buku.min'          => 'Limit pinjam buku minimal 1.',
        'jenis_kelamin.in'               => 'Jenis kelamin tidak valid.',
        'no_telp.max'                    => 'Nomor telepon maksimal 13 karakter.',
        'alamat.required_if'             => 'Alamat wajib diisi untuk pengguna dengan role anggota.',
    ]);

    $isAnggota = ($selectedRole?->role === 'anggota');
    $noKartu = null;

    DB::transaction(function () use ($data, $isAnggota, &$noKartu) {
        $user = User::create([
            'nama'     => $data['nama'],
            'email'    => $data['email'],
            'password' => $data['password'],
            'role_id'  => $data['role_id'],
            'status'   => $data['status'],
        ]);

        if ($isAnggota) {
            $noKartu = Member::buatNoKartu();

            Member::create([
                'user_id'           => $user->id,
                'no_kartu_member'   => $noKartu,
                'limit_pinjam_buku' => $data['limit_pinjam_buku'] ?? 3,
                'jenis_kelamin'     => $data['jenis_kelamin'] ?? 'L',
                'no_telp'           => $data['no_telp'] ?? null,
                'alamat'            => $data['alamat'],
            ]);
        }
    });

    $pesan = $noKartu
        ? 'Pengguna ditambahkan. Nomor anggota: ' . $noKartu . '.'
        : 'Pengguna ditambahkan.';

    return $this->kembali($pesan);
}




    public function updateUser(Request $request, User $user)
    {
        $data = $request->validate([
            'nama'     => ['required', 'max:100'],
            'email'    => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'min:6'],
            'role_id'  => [
                'required',
                Rule::exists('roles', 'id')->whereIn('role', self::ROLE_TERKELOLA),
            ],
            'status'   => ['required', 'in:active,inactive'],
        ]);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return $this->kembali('Pengguna diperbarui.');
    }

    public function destroyUser(User $user)
    {
        if ($user->id === auth()->id() || $user->hasRole('admin')) {
            return back()->with('error', 'Akun admin atau akun yang sedang digunakan tidak bisa dihapus.');
        }

        // Soft delete data member terkait jika akun ini punya kartu anggota
        $user->member()->delete();

        // Soft delete akun user (mengisi kolom deleted_at)
        $user->delete();

        return $this->kembali('Pengguna berhasil dihapus.');
    }

    public function restoreUser(int $id)
    {
        $user = User::withTrashed()->findOrFail($id);

        if ($user->hasRole('admin')) {
            return back()->with('error', 'Akun admin tidak dikelola di menu ini.');
        }

        if (! $user->trashed()) {
            return $this->kembali('Pengguna memang sudah aktif.');
        }

        $user->restore();

        if (method_exists($user, 'member')) {
            $user->member()->withTrashed()->restore();
        }

        return $this->kembali('Pengguna berhasil dipulihkan.', ['arsip' => 1]);
    }

    /* ---------- Anggota ---------- */

    public function updateAnggota(Request $request, Member $member)
    {
        $data = $request->validate([
            'limit_pinjam_buku' => ['required', 'integer', 'min:1'],
            'jenis_kelamin'     => ['required', 'in:L,P'],
            'no_telp'           => ['nullable', 'max:13'],
            'alamat'            => ['required'],
        ]);
        $member->update($data);

        return $this->kembali('Anggota diperbarui.');
    }

    public function destroyAnggota(Member $member)
    {
        $member->delete();

        return $this->kembali('Anggota dihapus.');
    }

    private function kembali(string $pesan, array $query = [])
    {
        return redirect()->route('pengguna', $query)->with('ok', $pesan);
    }
}
