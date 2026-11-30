<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MemberController extends Controller
{
    public function index()
    {
        // Akun berperan anggota yang belum punya profil member
        $akunBebas = User::whereHas('role', fn ($q) => $q->where('role', 'anggota'))
            ->whereDoesntHave('member')->orderBy('nama')->get();

        return view('members.index', [
            'members'   => Member::with('user')->orderBy('id')->paginate(15),
            'akunBebas' => $akunBebas,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id'           => ['required', 'exists:users,id', Rule::unique('members', 'user_id')],
            'no_kartu_member'   => ['required', 'max:10', Rule::unique('members', 'no_kartu_member')],
            'limit_pinjam_buku' => ['required', 'integer', 'min:1'],
            'jenis_kelamin'     => ['required', 'in:L,P'],
            'no_telp'           => ['nullable', 'max:13'],
            'alamat'            => ['required'],
        ]);
        Member::create($data);

        return back()->with('ok', 'Anggota ditambahkan.');
    }

    public function update(Request $request, Member $member)
    {
        $data = $request->validate([
            'no_kartu_member'   => ['required', 'max:10', Rule::unique('members', 'no_kartu_member')->ignore($member->id)],
            'limit_pinjam_buku' => ['required', 'integer', 'min:1'],
            'jenis_kelamin'     => ['required', 'in:L,P'],
            'no_telp'           => ['nullable', 'max:13'],
            'alamat'            => ['required'],
        ]);
        $member->update($data);

        return back()->with('ok', 'Anggota diperbarui.');
    }

    public function destroy(Member $member)
    {
        $member->delete(); // soft delete

        return back()->with('ok', 'Anggota dihapus.');
    }
}
